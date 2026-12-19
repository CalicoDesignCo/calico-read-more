(() => {
    'use strict';
    const widgets = new Map();
    let sequence = 0;

    // Map a whitespace-delimited word boundary back to the original DOM, including
    // words split across inline tags and adjacent paragraphs with no whitespace.
    function excerpt(full, limit, dots) {
        const pieces = [];
        let text = '';
        function collect(node) {
            if (node.nodeType === 3) {
                pieces.push({node, start: text.length});
                text += node.data;
                return;
            }
            if (node.nodeType !== 1 || node.matches('script,style,template,noscript,[hidden]')) return;
            const block = node.matches('p,div,li,br,hr,blockquote,h1,h2,h3,h4,h5,h6,td,th,pre,section,figure');
            if (block) text += ' ';
            node.childNodes.forEach(collect);
            if (block) text += ' ';
        }
        full.childNodes.forEach(collect);
        let end = 0, count = 0;
        for (const match of text.matchAll(/\S+/gu)) {
            if (++count > limit) break;
            end = match.index + match[0].length;
        }
        if (count <= limit) return null;
        const last = pieces.reverse().find(item => item.start < end);
        const range = document.createRange();
        range.selectNodeContents(full);
        range.setEnd(last.node, end - last.start);
        const preview = document.createElement('div');
        preview.className = 'crm-preview';
        preview.append(range.cloneContents());
        preview.querySelectorAll('script,style,template,noscript,iframe,object,embed,form,input,select,textarea,button,audio,video').forEach(el => el.remove());
        preview.querySelectorAll('[id]').forEach(el => el.removeAttribute('id'));
        preview.querySelectorAll('.elementor-inline-editing,[contenteditable]').forEach(el => {
            el.classList.remove('elementor-inline-editing');
            el.removeAttribute('contenteditable');
            el.removeAttribute('data-elementor-setting-key');
        });
        if (dots) {
            let target = preview;
            while (target.lastElementChild && target.lastChild === target.lastElementChild &&
                target.lastElementChild.matches('div,p,ul,ol,li,blockquote,h1,h2,h3,h4,h5,h6,section')) {
                target = target.lastElementChild;
            }
            target.append('…');
        }
        return preview;
    }

    function mount(root) {
        if (widgets.has(root)) return;
        const body = root.querySelector(':scope > .crm-body');
        const full = body?.firstElementChild;
        const actions = root.querySelector(':scope > .crm-actions');
        const button = actions?.querySelector('button.crm-toggle');
        if (!full || !button) return;
        body.id = 'calico-read-more-' + ++sequence;
        button.setAttribute('aria-controls', body.id);
        let previous, preview, animation;
        function refresh(force = false) {
            const limit = Math.max(1, parseInt(getComputedStyle(root).getPropertyValue('--crm-limit'),10) ||
                parseInt(root.dataset.limit,10) || 70);
            if (!force && limit === previous) return;
            previous = limit;
            const next = excerpt(full, limit, root.dataset.dots === 'yes');
            const open = button.getAttribute('aria-expanded') === 'true' && !!next;
            preview?.remove();
            preview = next;
            if (preview) {
                preview.hidden = open;
                body.append(preview);
            }
            full.hidden = !!preview && !open;
            actions.hidden = !preview;
            button.setAttribute('aria-expanded', String(open));
        }
        button.addEventListener('click', () => {
            if (!preview) return;
            const opening = full.hidden;
            const before = body.getBoundingClientRect().height;
            animation?.cancel();
            full.hidden = !opening;
            preview.hidden = opening;
            button.setAttribute('aria-expanded', String(opening));
            const after = body.getBoundingClientRect().height;
            const duration = Math.min(1500, Number(root.dataset.speed));
            if (body.animate && duration > 0 && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                animation = body.animate([{height:before+'px',overflow:'hidden'}, {height:after+'px',overflow:'hidden'}],
                    {duration,easing:'ease-in-out'});
            }
            if (!opening && body.getBoundingClientRect().top < 0) root.scrollIntoView({block:'start'});
        });
        refresh();
        const observer = new MutationObserver(() => refresh(true));
        observer.observe(full,{subtree:true,childList:true,characterData:true});
        widgets.set(root,{refresh,observer});
    }
    function scan(scope) {
        scope.querySelectorAll('.crm-expand').forEach(mount);
        widgets.forEach(({observer},root) => {
            if (!root.isConnected) {
                observer.disconnect();
                widgets.delete(root);
            }
        });
    }
    function init() {
        scan(document);
        let queued = false;
        window.addEventListener('resize', () => {
            if (queued || !widgets.size) return;
            queued = true;
            requestAnimationFrame(() => {
                queued = false;
                widgets.forEach(widget => widget.refresh());
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init);
    else init();
    if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', () => {
        window.elementorFrontend.hooks.addAction('frontend/element_ready/text-editor.default', scope => scan(scope[0]));
    });
})();
