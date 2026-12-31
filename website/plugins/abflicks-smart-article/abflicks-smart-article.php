<?php
/**
 * Plugin Name: ABFlicks Smart Article
 * Description: Adds the smart circles to articles whose content contains the "abw" block. Every other page is left alone. Turn it off to return those articles to plain text.
 * Version: 1.0.1
 * Author: ABFlicks
 *
 * This one file was written again on 31 December 2026: the live site does not hand out PHP code.
 * The style, script, pictures and "eyes" files beside it are the live ones. See README.md.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	$post = is_singular( 'post' ) ? get_queried_object() : null;
	if ( ! $post instanceof WP_Post || ! preg_match( '/class="abw["\s]/', $post->post_content ) ) {
		return;
	}
	foreach ( array( 'css', 'js' ) as $kind ) {
		$file = "smart.$kind";
		$url  = plugins_url( $file, __FILE__ );
		$ver  = (string) filemtime( __DIR__ . "/$file" );
		if ( 'css' === $kind ) {
			wp_enqueue_style( 'abflicks-smart-article', $url, array(), $ver );
		} else {
			wp_enqueue_script( 'abflicks-smart-article', $url, array(), $ver, true );
		}
	}
} );
