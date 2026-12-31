<?php
/**
 * Plugin Name: TFIBuzzZone Breadcrumb Navigation
 * Description: Responsive, accessible, automatic Home › Parent › Current navigation for TFIBuzzZone pages and stories.
 * Version: 1.1.1
 * Author: TFIBuzzZone
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tfbz_breadcrumbs_render( $page_id = 0 ) {
    $page_id = absint( $page_id );
    if ( ! $page_id ) { $page_id = get_queried_object_id() ? absint( get_queried_object_id() ) : absint( get_the_ID() ); }
    $page = get_post( $page_id );
    if ( ! $page || ! in_array( $page->post_type, array( 'page', 'post' ), true ) || 'publish' !== $page->post_status ) { return ''; }

    $front_id = absint( get_option( 'page_on_front', 0 ) );
    if ( ( $front_id && $page_id === $front_id ) || 'home' === $page->post_name && 'page' === $page->post_type ) { return ''; }
    $crumbs = array();
    $crumbs[] = array( 'name' => 'TFIBuzzZone', 'url' => home_url( '/' ) );

    if ( 'page' === $page->post_type ) {
        $ancestors = array_reverse( get_post_ancestors( $page ) );
        foreach ( $ancestors as $ancestor_id ) {
            $ancestor = get_post( $ancestor_id );
            if ( $ancestor && 'publish' === $ancestor->post_status ) {
                $crumbs[] = array( 'name' => wp_strip_all_tags( get_the_title( $ancestor_id ) ), 'url' => get_permalink( $ancestor_id ) );
            }
        }
    } else {
        // Individual news posts conceptually belong under the site's Blog listing.
        $blog = get_page_by_path( 'blog' );
        if ( $blog && 'publish' === $blog->post_status ) {
            $crumbs[] = array( 'name' => 'Blog', 'url' => get_permalink( $blog ) );
        }
    }

    $name = wp_strip_all_tags( get_the_title( $page ) );
    if ( 64 === $page_id ) { $name = 'Aakasamlo Oka Tara'; }
    $crumbs[] = array( 'name' => $name, 'url' => '' );

    $out = '<nav class="tfbz-breadcrumbs" aria-label="Page breadcrumb navigation"><ol class="tfbz-breadcrumbs__items">';
    $count = count( $crumbs );
    foreach ( $crumbs as $index => $crumb ) {
        if ( $index ) { $out .= '<li class="tfbz-breadcrumbs__separator" aria-hidden="true">›</li>'; }
        if ( ! empty( $crumb['url'] ) && $index < $count - 1 ) {
            $out .= '<li><a class="tfbz-breadcrumbs__link" href="' . esc_url( $crumb['url'] ) . '">' . esc_html( $crumb['name'] ) . '</a></li>';
        } else {
            $out .= '<li aria-current="page"><span class="tfbz-breadcrumbs__current">' . esc_html( $crumb['name'] ) . '</span></li>';
        }
    }
    $out .= '</ol></nav>';
    return $out;
}

add_shortcode( 'tfbz_breadcrumbs', function( $atts ) {
    $atts = shortcode_atts( array( 'page_id' => '0' ), $atts, 'tfbz_breadcrumbs' );
    return tfbz_breadcrumbs_render( $atts['page_id'] );
} );

// Breadcrumbs are rendered through the shared header template part, not via the_content.
// This avoids duplicated trails on nested pages and works with Gutenberg block templates.

add_action( 'wp_head', function() {
    echo '<style id="tfbz-breadcrumb-nav-css">'
    . '.newsroom-header .wp-block-site-title a{color:inherit!important;text-decoration:underline!important;text-decoration-color:#D4AF37!important;text-underline-offset:5px!important;text-decoration-thickness:1px!important}.newsroom-header .wp-block-site-title a:hover{color:#F2C76F!important}.tfbz-breadcrumbs{box-sizing:border-box;margin:0!important;padding:13px clamp(18px,4.5vw,64px)!important;background:#101116;color:#ccc2b4;border-bottom:1px solid #332f2c;font-family:inherit;line-height:1.5}'
    . '.tfbz-breadcrumbs__items{box-sizing:border-box;display:flex;align-items:center;flex-wrap:wrap;gap:5px 10px;list-style:none!important;max-width:1180px;margin:0 auto!important;padding:0!important;font-size:clamp(12px,1.7vw,15px);letter-spacing:.025em}'
    . '.tfbz-breadcrumbs__items li{list-style:none!important;min-width:0;margin:0!important;padding:0!important}'
    . '.tfbz-breadcrumbs__link{color:#e8be75!important;text-decoration:underline!important;text-decoration-color:#d4af37!important;text-underline-offset:4px!important;text-decoration-thickness:1px!important;font-weight:600;overflow-wrap:anywhere}'
    . '.tfbz-breadcrumbs__link:hover,.tfbz-breadcrumbs__link:focus{color:#fff6e5!important;text-decoration-thickness:2px!important}'
    . '.tfbz-breadcrumbs__current{color:#f2f0ea;font-weight:700;overflow-wrap:anywhere}'
    . '.tfbz-breadcrumbs__separator{color:#827b72!important;font-size:18px}'
    . '.tfbz-breadcrumbs a:focus-visible{outline:2px solid #ddb66c;outline-offset:3px;border-radius:2px}'
    . '@media(max-width:500px){.tfbz-breadcrumbs{padding:13px 18px!important}.tfbz-breadcrumbs__items{gap:4px 8px;font-size:12px}}'
    . '</style>';
}, 20 );
