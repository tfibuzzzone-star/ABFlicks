<?php
/**
 * Plugin Name: ABFlicks Home
 * Description: The ABFlicks homepage and film pages. Turn this plugin off, or untick it under Settings > ABFlicks Home, to bring back the previous ones.
 * Version: 1.9.0
 * Author: ABFlicks
 * Requires PHP: 7.4
 */
defined( 'ABSPATH' ) || exit;

define( 'ABFLICKS_HOME_VERSION', '1.9.0' );
// Private link: only a fingerprint of the key is kept here, and the link stops working after 7 days.
define( 'ABFLICKS_HOME_KEY_HASH', '30477b55fc2d4211fa15cdff824415aa316a598f147dcd1ea1da12c1575fef4b' );
define( 'ABFLICKS_HOME_KEY_UNTIL', 1798632125 );
define( 'ABFLICKS_HOME_ROWS', 1 ); // Raise only when the shape of the saved rows changes.
define( 'ABFLICKS_FILM_SHAPE', 4 ); // The same, for saved film details.
define( 'ABFLICKS_HOME_DIR', plugin_dir_path( __FILE__ ) );
define( 'ABFLICKS_HOME_URL', plugin_dir_url( __FILE__ ) );

function abflicks_home_preview_url() {
	return add_query_arg( 'abflicks_home', 'preview', home_url( '/' ) );
}

// Runs the refresh in the background, never while a visitor waits.
function abflicks_home_queue() {
	if ( ! wp_next_scheduled( 'abflicks_home_refresh' ) ) {
		wp_schedule_single_event( time() - 1, 'abflicks_home_refresh' );
	}
	spawn_cron();
}
add_action( 'abflicks_home_refresh', function () {
	require_once ABFLICKS_HOME_DIR . 'inc/data.php';
	abflicks_home_refresh();
	require_once ABFLICKS_HOME_DIR . 'inc/next.php';
	abflicks_next_refresh();
} );

// New stories and edits to the cinema list appear without waiting for the next refresh.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'post' === $post->post_type && $new !== $old && in_array( 'publish', array( $new, $old ), true ) && ! wp_next_scheduled( 'abflicks_home_refresh' ) ) {
		wp_schedule_single_event( time() + 30, 'abflicks_home_refresh' );
	}
}, 10, 3 );
add_action( 'update_option_abflicks_home_cinemas', 'abflicks_home_queue', 10, 0 );
add_action( 'add_option_abflicks_home_cinemas', 'abflicks_home_queue', 10, 0 );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'abflicks_home_refresh' );
} );

function abflicks_home_can_view() {
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return '' !== $key && time() < ABFLICKS_HOME_KEY_UNTIL && hash_equals( ABFLICKS_HOME_KEY_HASH, hash( 'sha256', $key ) );
}

// True for a plain visit. Links with other instructions in them keep their normal behaviour.
function abflicks_home_is_public_visit() {
	if ( 'yes' !== get_option( 'abflicks_home_live', 'yes' ) || is_paged() || is_feed() || is_embed() || is_customize_preview() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
		return false;
	}
	foreach ( array_keys( $_GET ) as $k ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! preg_match( '/^(utm_\w+|fbclid|gclid|igshid|igsh|ref|nc)$/', (string) $k ) ) {
			return false;
		}
	}
	return true;
}

// The film being visited, or null. An address that differs from the film's own is left for WordPress to correct.
function abflicks_home_public_film() {
	$p = is_singular( 'tfbz_movie' ) && ! get_query_var( 'page' ) && ! get_query_var( 'cpage' ) ? get_queried_object() : null;
	if ( ! $p || 'publish' !== $p->post_status || post_password_required( $p ) ) {
		return null;
	}
	$here = rawurldecode( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security -- compared only.
	return rawurldecode( (string) wp_parse_url( get_permalink( $p ), PHP_URL_PATH ) ) === $here ? $p : null;
}

// The browser starts loading a film as soon as a finger touches it.
function abflicks_home_early( $preview = true ) {
	$which = $preview ? '{"selector_matches":"a[href*=\"abflicks_home=preview\"]"}' : '{"href_matches":"/movies/*/"}';
	echo '<script type="speculationrules">{"prefetch":[{"where":' . $which . ',"eagerness":"conservative"}]}</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text.
}

require_once ABFLICKS_HOME_DIR . 'inc/clean.php';
require_once ABFLICKS_HOME_DIR . 'inc/logo.php';
require_once ABFLICKS_HOME_DIR . 'inc/icon.php';
require_once ABFLICKS_HOME_DIR . 'inc/words.php';
require_once ABFLICKS_HOME_DIR . 'inc/app.php';

add_action( 'template_redirect', function () {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view.
	$preview = isset( $_GET['abflicks_home'] ) && 'preview' === $_GET['abflicks_home'] && abflicks_home_can_view();
	if ( ! $preview && ! abflicks_home_is_public_visit() ) {
		return;
	}
	if ( $preview ) {
		$film = is_singular( 'tfbz_movie' ) && ! post_password_required() ? get_queried_object() : null;
	} else {
		$film = abflicks_home_public_film();
		if ( ! $film && ! is_front_page() ) {
			return;
		}
	}
	require_once ABFLICKS_HOME_DIR . 'inc/public.php';
	$pass = array();
	if ( $preview ) {
		$pass['abflicks_home'] = 'preview';
		if ( isset( $_GET['key'] ) && is_string( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$pass['key'] = sanitize_key( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( 'before' === ( $_GET['colours'] ?? '' ) ) { // phpcs:ignore WordPress.Security -- compared only. Shows the first colours, to compare.
			$pass['colours'] = 'before';
		}
	}
	// Built in full before anything is sent. If it fails, the previous page is shown instead.
	$level = ob_get_level();
	ob_start();
	try {
		if ( $film ) {
			require_once ABFLICKS_HOME_DIR . 'inc/film.php';
			$f = abflicks_film_data( $film );
			if ( $f['stream'] ) { // Films that play on the site need the current page's player.
				ob_end_clean();
				return;
			}
			require ABFLICKS_HOME_DIR . 'inc/film-template.php';
		} else {
			require_once ABFLICKS_HOME_DIR . 'inc/data.php';
			$abf = abflicks_home_data();
			try {
				require_once ABFLICKS_HOME_DIR . 'inc/next.php';
				$next = abflicks_next_data();
				require ABFLICKS_HOME_DIR . 'inc/next-template.php';
			} catch ( Throwable $e ) { // The first version of the homepage stands in if the new one fails.
				error_log( 'ABFlicks Home, new design: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				while ( ob_get_level() > $level ) {
					ob_end_clean();
				}
				unset( $next );
				ob_start();
				require ABFLICKS_HOME_DIR . 'inc/template.php';
			}
		}
		$page = abflicks_clean( abflicks_name( ob_get_clean() ), $film ? $film->post_title : '' );
	} catch ( Throwable $e ) {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
		error_log( 'ABFlicks Home: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return;
	}
	if ( $preview ) {
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		if ( function_exists( 'batcache_cancel' ) ) {
			batcache_cancel();
		}
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' ); // Keeps the private link out of other sites' logs.
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
	status_header( 200 );
	echo $page; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
	if ( $film ) {
		abflicks_film_freshen( $film, $f );
	} elseif ( isset( $next ) ) {
		abflicks_next_freshen( $next, $pics );
	}
	exit;
}, 0 );

if ( is_admin() ) {
	require_once ABFLICKS_HOME_DIR . 'inc/settings.php';
}
