<?php
/**
 * Plugin Name: TFIBuzzZone Homepage
 * Description: Image selection and cinematic presentation for the TFIBuzzZone static homepage.
 * Version: 1.2.5
 * Requires PHP: 8.4
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/media.php';
require_once __DIR__ . '/posters.php';
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/refinement.php';

function tfbz_home_is_front(): bool {
	if ( ! is_front_page() || ! is_singular( 'page' ) || ! class_exists( Dom\HTMLDocument::class ) ) {
		return false;
	}
	return str_contains( get_queried_object()->post_content, 'id="tfbzdh"' );
}

function tfbz_home_separate_shelves(): bool {
	return tfbz_home_is_front() && str_contains( get_queried_object()->post_content, 'class="dh-sec tfbz-ott-shelf"' );
}

add_filter( 'body_class', static function ( array $classes ): array {
	if ( tfbz_home_is_front() ) {
		$classes[] = 'tfbz-cinematic-home';
		if ( tfbz_home_separate_shelves() ) {
			$classes[] = 'tfbz-separate-shelves';
		}
	}
	return $classes;
} );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! tfbz_home_is_front() ) {
		return;
	}
	wp_enqueue_style( 'tfbz-homepage', plugins_url( 'home.css', __FILE__ ), array( 'tfbz-home-legacy' ), '1.2.5' );
	if ( tfbz_home_separate_shelves() ) {
		wp_enqueue_style( 'tfbz-homepage-refinement', plugins_url( 'refinement.css', __FILE__ ), array( 'tfbz-homepage' ), '1.2.5' );
	}
	wp_enqueue_script( 'tfbz-homepage', plugins_url( 'home.js', __FILE__ ), array(), '1.2.5', array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

add_filter( 'render_block_core/html', 'tfbz_home_render_html' );
add_filter( 'render_block_core/query', 'tfbz_home_render_stories', 10, 2 );
add_filter( 'render_block_core/post-content', 'tfbz_home_place_sections' );
add_filter( 'render_block_core/template-part', 'tfbz_home_render_header', 10, 2 );
add_action( 'shutdown', 'tfbz_home_schedule_images' );
add_action( 'tfbz_home_sample_images', 'tfbz_home_sample_images' );
add_action( 'shutdown', 'tfbz_home_schedule_posters' );
add_action( 'tfbz_home_resize_posters', 'tfbz_home_resize_posters' );

// Core typography filters can encode JS operators in the legacy HTML blocks.
add_action( 'wp', static function (): void {
	if ( tfbz_home_is_front() ) {
		wp_register_style( 'tfbz-home-legacy', false );
		add_filter( 'run_wptexturize', '__return_false' );
		// Reset the cached flag before the block template applies formatting again.
		wptexturize( 'homepage', true );
	}
} );

add_filter( 'jetpack_photon_skip_image', static function ( $skip, $src, $tag ) {
	return $skip || ( is_string( $tag ) && str_contains( $tag, 'data-tfbz-original' ) );
}, 10, 3 );

// Use the crop-aware width hints instead of the lazy image's element width.
add_filter( 'wp_content_img_tag', static function ( string $image ): string {
	if ( ! str_contains( $image, 'data-tfbz-fallback-src=' ) ) {
		return $image;
	}
	return str_replace( 'sizes="auto, ', 'sizes="', $image );
} );
