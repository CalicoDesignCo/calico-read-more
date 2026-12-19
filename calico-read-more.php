<?php
/**
 * Plugin Name: Calico Read More for Elementor
 * Description: Add a responsive word limit and an expandable button to the Elementor Text Editor.
 * Version: 1.0.1
 * Requires at least: 6.2
 * Update URI: https://github.com/CalicoDesignCo/calico-read-more
 * Author: Calico Design Co.
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * License: GPL-2.0-or-later
 */
namespace Calico\ReadMore;

use Elementor\Controls_Manager as C;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/updater.php';
\Calico_Read_More_Updater::register( __FILE__ );

add_action( 'elementor/element/text-editor/section_editor/after_section_end', function ( $w ) {
    $w->start_controls_section( 'crm_content', [ 'label' => 'Read More' ] );
    $w->add_control( 'crm_enable', [ 'label' => 'Enable Read More', 'type' => C::SWITCHER, 'default' => '' ] );
    $w->start_controls_tabs( 'crm_options', [ 'condition' => [ 'crm_enable' => 'yes' ] ] );
    $w->start_controls_tab( 'crm_text', [ 'label' => 'Text' ] );
    $w->add_responsive_control( 'crm_limit', [
        'label' => 'Word Limit', 'type' => C::NUMBER, 'default' => 70, 'min' => 1, 'step' => 1,
        'selectors' => [ '{{WRAPPER}} .crm-expand' => '--crm-limit: {{VALUE}};' ],
        'render_type' => 'template',
    ] );
    $w->add_control( 'crm_dots', [ 'label' => 'Ellipsis', 'type' => C::SWITCHER, 'default' => 'yes' ] );
    foreach ( [ 'more' => 'Read More', 'less' => 'Read Less' ] as $key => $label ) {
        $w->add_control( 'crm_' . $key, [ 'label' => $label . ' Label', 'type' => C::TEXT, 'default' => $label ] );
    }
    $w->add_control( 'crm_speed', [ 'label' => 'Animation (ms)', 'type' => C::NUMBER, 'min' => 0, 'max' => 1500, 'default' => 250 ] );
    $w->end_controls_tab();
    $w->start_controls_tab( 'crm_icons', [ 'label' => 'Icons' ] );
    foreach ( [ 'closed' => 'plus', 'open' => 'minus', 'end' => 'chevron-right' ] as $key => $icon ) {
        $w->add_control( 'crm_' . $key, [
            'label' => [ 'closed' => 'Collapsed', 'open' => 'Expanded', 'end' => 'Trailing Icon' ][ $key ],
            'type' => C::ICONS, 'default' => [ 'value' => 'fas fa-' . $icon, 'library' => 'fa-solid' ],
        ] );
    }
    $w->add_control( 'crm_position', [ 'label' => 'State Icon Position', 'type' => C::SELECT, 'default' => 'before',
        'options' => [ 'before' => 'Before', 'after' => 'After' ] ] );
    $w->end_controls_tab();
    $w->end_controls_tabs();
    $w->end_controls_section();
} );

add_action( 'elementor/element/text-editor/section_style/after_section_end', function ( $w ) {
    $w->start_controls_section( 'crm_style', [ 'label' => 'Read More Button', 'tab' => C::TAB_STYLE, 'condition' => [ 'crm_enable' => 'yes' ] ] );
    $b = '{{WRAPPER}} .crm-expand button.crm-toggle';
    $w->add_responsive_control( 'crm_width', [ 'label' => 'Width', 'type' => C::SELECT, 'default' => '100%',
        'options' => [ 'auto' => 'Inline', '100%' => 'Full Width' ], 'selectors' => [ $b => 'width: {{VALUE}};' ] ] );
    $w->add_responsive_control( 'crm_align', [ 'label' => 'Alignment', 'type' => C::SELECT, 'default' => 'flex-start',
        'options' => [ 'flex-start' => 'Start', 'center' => 'Center', 'flex-end' => 'End' ],
        'selectors' => [ '{{WRAPPER}} .crm-actions' => 'justify-content: {{VALUE}};', $b . ' .crm-main' => 'justify-content: {{VALUE}};' ] ] );
    $w->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'crm_font', 'selector' => $b ] );
    $w->start_controls_tabs( 'crm_states' );
    foreach ( [ 'normal' => $b, 'hover' => $b . ':is(:hover,:focus-visible)' ] as $state => $selector ) {
        $w->start_controls_tab( 'crm_tab_' . $state, [ 'label' => ucfirst( $state ) ] );
        foreach ( [ 'color' => 'Text', 'background-color' => 'Background', 'border-color' => 'Border', '--crm-icon' => 'Icons' ] as $prop => $name ) {
            $w->add_control( 'crm_' . $state . '_' . strtolower( $name ), [ 'label' => $name . ' Color', 'type' => C::COLOR,
                'selectors' => [ $selector => $prop . ': {{VALUE}};' ] ] );
        }
        $w->end_controls_tab();
    }
    $w->end_controls_tabs();
    $w->add_group_control( Group_Control_Border::get_type(), [ 'name' => 'crm_border', 'selector' => $b, 'exclude' => [ 'color' ] ] );
    foreach ( [ 'padding' => 'Padding', 'border-radius' => 'Radius', 'margin' => 'Margin' ] as $prop => $label ) {
        $w->add_responsive_control( 'crm_' . strtolower( $label ), [ 'label' => $label, 'type' => C::DIMENSIONS, 'size_units' => [ 'px', 'em', '%' ],
            'selectors' => [ $b => $prop . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
    }
    foreach ( [ 'size' => 'Icon Size', 'gap' => 'Icon Spacing' ] as $key => $label ) {
        $w->add_responsive_control( 'crm_icon_' . $key, [ 'label' => $label, 'type' => C::SLIDER, 'size_units' => [ 'px', 'em' ],
            'selectors' => [ $b => '--crm-' . $key . ': {{SIZE}}{{UNIT}};' ] ] );
    }
    $w->end_controls_section();
} );

add_action( 'elementor/frontend/after_enqueue_styles', function () {
    wp_enqueue_style( 'calico-read-more', plugins_url( 'toggle.css', __FILE__ ), [], '1.0.1' );
} );
add_action( 'elementor/frontend/after_enqueue_scripts', function () {
    wp_enqueue_script( 'calico-read-more', plugins_url( 'toggle.js', __FILE__ ), [], '1.0.1', true );
} );

// Share the same structure between PHP output and Elementor's client-side editor template.
function markup( $content, $s = null ) {
    $editor = null === $s;
    $attr = static function ( $key, $fallback ) use ( $editor, $s ) {
        if ( $editor ) {
            return '{{ settings.crm_' . $key . ' == null || settings.crm_' . $key . ' === "" ? "' . $fallback . '" : settings.crm_' . $key . ' }}';
        }
        $value = $s[ 'crm_' . $key ] ?? '';
        return esc_attr( '' === trim( (string) $value ) ? $fallback : $value );
    };
    $icon = static function ( $key ) use ( $editor, $s ) {
        if ( $editor ) {
            return '<# if (settings.crm_' . $key . ' && settings.crm_' . $key . '.value) { const crmIcon = elementor.helpers.renderIcon(view,settings.crm_' . $key . ',{"aria-hidden":true},"i","object"); if (crmIcon) { #>{{{ crmIcon.value }}}<# } } #>';
        }
        ob_start();
        if ( ! empty( $s[ 'crm_' . $key ]['value'] ) ) {
            Icons_Manager::render_icon( $s[ 'crm_' . $key ], [ 'aria-hidden' => 'true' ] );
        }
        return ob_get_clean();
    };
    return '<div class="crm-expand" data-limit="' . $attr( 'limit', '70' ) . '" data-dots="' . $attr( 'dots', '' ) . '" data-speed="' . $attr( 'speed', '250' ) . '">'
        . '<div class="crm-body"><div class="crm-full">' . $content . '</div></div>'
        . '<div class="crm-actions" hidden><button type="button" class="crm-toggle" aria-expanded="false">'
        . '<span class="crm-main" data-position="' . $attr( 'position', 'before' ) . '">'
        . '<span class="crm-icon crm-closed" aria-hidden="true">' . $icon( 'closed' ) . '</span>'
        . '<span class="crm-icon crm-open" aria-hidden="true">' . $icon( 'open' ) . '</span>'
        . '<span class="crm-closed">' . $attr( 'more', 'Read More' ) . '</span><span class="crm-open">' . $attr( 'less', 'Read Less' ) . '</span>'
        . '</span><span class="crm-icon crm-end" aria-hidden="true">' . $icon( 'end' ) . '</span></button></div></div>';
}

add_filter( 'elementor/widget/render_content', function ( $content, $widget ) {
    if ( 'text-editor' !== $widget->get_name() || 'yes' !== $widget->get_settings_for_display( 'crm_enable' ) ) {
        return $content;
    }
    return markup( $content, $widget->get_settings_for_display() );
}, 10, 2 );

add_filter( 'elementor/widget/print_template', function ( $template, $widget ) {
    if ( 'text-editor' !== $widget->get_name() || ! trim( $template ) ) {
        return $template;
    }
    return '<# if (settings.crm_enable === "yes") { #>' . markup( $template ) . '<# } else { #>' . $template . '<# } #>';
}, 10, 2 );
