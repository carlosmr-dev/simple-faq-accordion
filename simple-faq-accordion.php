<?php
/**
 * Plugin Name: Simple FAQ Accordion
 * Description: Create and display frequently asked questions on your website with a shortcode.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-faq-accordion
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_faq;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // Bundled Spanish translations also work in standalone ZIP installs.
    load_plugin_textdomain( 'simple-faq-accordion', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 0 );

const TYPE = 'cmr_faq';
const TOPIC = 'cmr_faq_topic';

function register_content() {
    register_post_type( TYPE, array(
        'labels' => array( 'name' => __('FAQs', 'simple-faq-accordion'), 'singular_name' => __('Question', 'simple-faq-accordion'), 'add_new_item' => __('Question', 'simple-faq-accordion') ),
        'public' => false, 'show_ui' => true, 'show_in_rest' => false,
        'has_archive' => false, 'rewrite' => false,
        'menu_icon' => 'dashicons-editor-help',
        'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
    ) );
    register_taxonomy( TOPIC, TYPE, array(
        'label' => __('Groups', 'simple-faq-accordion'), 'hierarchical' => true, 'show_admin_column' => true,
        'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'rewrite' => false,
    ) );
}
add_action( 'init', __NAMESPACE__ . '\\register_content' );


function param( $key ) {
    // Public, read-only pagination and filters. No changes are made from query parameters.
    return isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : '';
}

add_shortcode( 'cmr_faqs', static function ( $atts ) {
    static $busy = false;
    if ( $busy ) return '';
    $busy = true;
    $page = max( 1, absint( param( 'cmr_faq_page' ) ) );
    $topic = sanitize_title( $atts['topic'] ?? '' );
    $args = array(
        'post_type' => TYPE, 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => min( 50, max( 1, absint( $atts['limit'] ?? 12 ) ) ), 'paged' => $page,
        'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
    );
    $html = '<section class="cmr-faq">';

    if ( $topic ) $args['tax_query'] = array( array( 'taxonomy' => TOPIC, 'field' => 'slug', 'terms' => $topic ) );

    $list = new \WP_Query( $args );

    if ( ! $list->posts ) $html .= '<p>' . esc_html( __('No results.', 'simple-faq-accordion') ) . '</p>';
    foreach ( $list->posts as $item ) {
        $id = $item->ID;
        $title = esc_html( get_the_title( $id ) );
        $html .= '<details style="padding-block:1em;border-bottom:1px solid currentColor"><summary style="cursor:pointer">' . $title . '</summary>' . wp_kses_post( wpautop( $item->post_content ) ) . '</details>';
    }
    if ( $page > 1 ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_faq_page', $page - 1 ) ) . '">' . esc_html( __('Previous', 'simple-faq-accordion') ) . '</a> ';
    if ( $page < $list->max_num_pages ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_faq_page', $page + 1 ) ) . '">' . esc_html( __('Next', 'simple-faq-accordion') ) . '</a>';
    $busy = false;
    return $html . '</section>';
} );
