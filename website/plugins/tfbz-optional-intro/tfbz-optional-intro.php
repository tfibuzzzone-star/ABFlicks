<?php
/**
 * Plugin Name: TFIBuzzZone Optional Cinema Intro
 * Description: Makes the Cinema Studio intro opt-in on the TFIBuzzZone homepage.
 * Version: 1.0.1
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) {
		return;
	}
	wp_enqueue_style( 'tfbz-optional-intro', plugins_url( 'intro.css', __FILE__ ), array(), '1.0.1' );
	wp_enqueue_script( 'tfbz-optional-intro', plugins_url( 'intro.js', __FILE__ ), array(), '1.0.1', true );
} );

function tfbz_remove_intro_autostart( string $footer ): string {
	// Cinema Studio prints this initializer inline, separate from its artwork and styles.
	$legacy_initializer = '~<script>\s*\(function\(\)\{\s*var gate=document\.getElementById\(\x27tfbz-theatre-gate\x27\);if\(!gate\)return;(?:(?!</script>).)*</script>~s';
	return preg_replace( $legacy_initializer, '', $footer, 1 ) ?? $footer;
}

add_action( 'wp_footer', function () {
	if ( ! is_front_page() ) {
		return;
	}

	ob_start( 'tfbz_remove_intro_autostart' );
	$buffer_level = ob_get_level();
	add_action( 'wp_footer', function () use ( $buffer_level ) {
		if ( $buffer_level === ob_get_level() ) {
			ob_end_flush();
		}
	}, PHP_INT_MAX );
}, PHP_INT_MIN );
