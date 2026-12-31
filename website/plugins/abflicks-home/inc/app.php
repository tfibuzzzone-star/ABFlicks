<?php
// The feed for the iPhone app: read only, and only what the public pages already show.
// /?abflicks_app=home, /?abflicks_app=search&q=rrr, and any film page with ?abflicks_app=film
defined( 'ABSPATH' ) || exit;

define( 'ABFLICKS_APP_FEED', 1 ); // Raise only when an older app could no longer read the answer.

// A film on this site opens inside the app. Anything else, such as a ticket page, opens as a web link.
function abflicks_app_is_film( $link ) {
	$own = wp_parse_url( home_url(), PHP_URL_HOST );
	$p   = wp_parse_url( (string) $link );
	return in_array( $p['host'] ?? '', array( $own, 'abflicks.com' ), true ) && (bool) preg_match( '#^/movies/[^/]+/$#', $p['path'] ?? '' );
}

function abflicks_app_card( $x, $width = 480 ) {
	return array(
		'title' => (string) ( $x['title'] ?? '' ),
		'note'  => (string) ( $x['note'] ?? '' ),
		'image' => empty( $x['img'] ) ? '' : abflicks_home_img( $x['img'], $width ),
		'link'  => (string) ( $x['link'] ?? '' ),
		'date'  => (string) ( $x['date'] ?? '' ),
		'film'  => abflicks_app_is_film( $x['link'] ?? '' ),
	);
}

function abflicks_app_cards( $rows, $width = 480 ) {
	$out = array();
	foreach ( is_array( $rows ) ? $rows : array() as $x ) {
		$c = abflicks_app_card( $x, $width );
		if ( '' !== $c['title'] && '' !== $c['link'] ) {
			$out[] = $c;
		}
	}
	return $out;
}

function abflicks_app_home() {
	require_once ABFLICKS_HOME_DIR . 'inc/next.php';
	$d    = abflicks_home_data();
	$n    = abflicks_next_data();
	$hero = array();
	foreach ( abflicks_home_hero() as $h ) {
		$link = home_url( $h['l'] );
		$date = '';
		foreach ( $d['soon'] as $s ) { // A film that is still to come opens its own film page, with its exact date.
			if ( abflicks_home_key( $s['title'] ) === abflicks_home_key( $h['t'] ) ) {
				$link = $s['link'];
				$date = $s['date'];
			}
		}
		if ( 'baahubali' === $h['id'] ) {
			continue; // Its picture is too small to be sharp at this size.
		}
		$hero[] = array( 'id' => $h['id'], 'title' => trim( $h['t'] . ' ' . $h['n'] ), 'note' => $h['m'], 'image' => ABFLICKS_HOME_URL . 'assets/img/hero-' . $h['id'] . '.webp', 'link' => $link, 'date' => $date, 'film' => abflicks_app_is_film( $link ), 'video' => $h['y'], 'action' => $h['v'], 'tint' => $h['c'] );
	}
	return array(
		'v'         => ABFLICKS_APP_FEED,
		'today'     => abflicks_home_today(),
		'hero'      => $hero,
		'cinemas'   => abflicks_app_cards( $d['cinemas'] ),
		'soon'      => abflicks_app_cards( $d['soon'], 720 ),
		'streaming' => abflicks_app_cards( $d['ott'] ),
		'top'       => abflicks_app_cards( $n['top'] ),
		'news'      => abflicks_app_cards( $n['news'], 720 ),
		'essential' => abflicks_app_cards( $d['essential'] ),
	);
}

function abflicks_app_film( $post ) {
	require_once ABFLICKS_HOME_DIR . 'inc/film.php';
	$f     = abflicks_film_data( $post );
	$watch = array();
	foreach ( $f['providers'] as $p ) {
		$to      = $p['direct'] ? $p['link'] : abflicks_service_link( $p['name'], $f['title'] );
		$watch[] = array( 'name' => $p['name'], 'note' => (string) $p['note'], 'link' => (string) $to );
	}
	$scores = array();
	if ( $f['critic'] ) {
		$scores[] = array( 'value' => round( $f['critic'], 2 ), 'label' => 'Critics' );
	}
	if ( $f['tmdb'] && $f['votes'] >= 10 ) { // The same rule as the film page.
		$scores[] = array( 'value' => round( $f['tmdb'], 2 ), 'label' => 'Audience' );
	}
	if ( $f['fans'] ) {
		$scores[] = array( 'value' => round( $f['fans'], 2 ), 'label' => 'Readers' );
	}
	return array(
		'v'        => ABFLICKS_APP_FEED,
		'title'    => $f['title'],
		'link'     => $f['link'],
		'date'     => $f['date'],
		'ott_date' => $f['ott'],
		'runtime'  => $f['runtime'],
		'language' => 'te' === $f['lang'] ? 'Telugu' : $f['lang'],
		'age'      => $f['age'],
		'poster'   => $f['poster'] ? abflicks_home_img( $f['poster'], 720 ) : '',
		'backdrop' => $f['backdrop'] ? abflicks_home_img( $f['backdrop'], 1080 ) : '',
		'tint'     => $f['rich'] ? $f['rich'] : (string) $f['tint'],
		'trailer'  => $f['trailer'],
		'story'    => $f['story'],
		'genres'   => array_values( array_column( $f['genres'], 'name' ) ),
		'scores'   => $scores,
		'reviews'  => array_map( function ( $r ) {
			return array( 'outlet' => (string) $r['outlet'], 'author' => (string) $r['author'], 'score' => (float) $r['score'], 'link' => (string) $r['link'] );
		}, array_values( $f['reviews'] ) ),
		'watch'    => $watch,
		'people'   => array_map( function ( $p ) {
			return array( 'name' => $p['name'], 'role' => $p['role'], 'image' => $p['img'] ? abflicks_home_img( $p['img'], 240 ) : '' );
		}, $f['people'] ),
		'like'     => abflicks_app_cards( array_merge( $f['by'], $f['like'] ) ),
	);
}

// Telugu films whose name contains the words. The exact name comes first, then names that start
// with the whole words, then names that start with the letters, then newer films.
function abflicks_app_search( $q ) {
	global $wpdb;
	$q = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( $q ) ) );
	$q = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 60 ) : substr( $q, 0, 60 );
	if ( '' === $q ) {
		return array( 'v' => ABFLICKS_APP_FEED, 'films' => array() );
	}
	$key = 'abflicks_app_s2_' . md5( strtolower( $q ) );
	$out = get_transient( $key );
	if ( ! is_array( $out ) ) {
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta l ON l.post_id = p.ID AND l.meta_key = 'tfbz_original_language' AND l.meta_value IN ('Telugu','te') LEFT JOIN $wpdb->postmeta d ON d.post_id = p.ID AND d.meta_key = 'tfbz_release_date' WHERE p.post_type = 'tfbz_movie' AND p.post_status = 'publish' AND p.post_password = '' AND p.post_name <> '' AND INSTR( LOWER( p.post_title ), LOWER( %s ) ) > 0 GROUP BY p.ID ORDER BY MAX(CASE WHEN LOWER( p.post_title ) = LOWER( %s ) OR LOWER( p.post_title ) LIKE LOWER( %s ) THEN 3 WHEN INSTR( LOWER( p.post_title ), LOWER( %s ) ) = 1 THEN CASE WHEN SUBSTR( p.post_title, CHAR_LENGTH( %s ) + 1, 1 ) IN (' ', ':', '-', ',', '.', '!', '?') THEN 2 ELSE 1 END ELSE 0 END) DESC, MAX(d.meta_value) DESC LIMIT 24", $q, $q, $wpdb->esc_like( $q ) . ' (____)', $q, $q ) ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( $ids as $id ) {
			$date  = (string) get_post_meta( $id, 'tfbz_release_date', true );
			$out[] = abflicks_app_card( array( 'title' => abflicks_home_title( get_the_title( $id ) ), 'note' => substr( $date, 0, 4 ), 'img' => abflicks_home_poster( (int) $id ), 'link' => get_permalink( $id ), 'date' => abflicks_home_is_date( $date ) ? $date : '' ) );
		}
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
	}
	return array( 'v' => ABFLICKS_APP_FEED, 'films' => $out );
}

add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only.
	$ask = isset( $_GET['abflicks_app'] ) && is_string( $_GET['abflicks_app'] ) ? $_GET['abflicks_app'] : ''; // phpcs:ignore WordPress.Security -- compared only.
	if ( ! in_array( $ask, array( 'home', 'film', 'search' ), true ) || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	$code = 200;
	try {
		require_once ABFLICKS_HOME_DIR . 'inc/data.php';
		if ( 'film' === $ask ) {
			$post = is_singular( 'tfbz_movie' ) ? get_queried_object() : null;
			$open = $post && 'publish' === $post->post_status && ! $post->post_password;
			$code = $open ? 200 : 404;
			$out  = $open ? abflicks_app_film( $post ) : array( 'v' => ABFLICKS_APP_FEED, 'error' => 'not_found' );
		} elseif ( 'search' === $ask ) {
			$out = abflicks_app_search( isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? wp_unslash( $_GET['q'] ) : '' ); // phpcs:ignore WordPress.Security -- cleaned in the function.
		} else {
			$out = abflicks_app_home();
		}
	} catch ( Throwable $e ) {
		error_log( 'ABFlicks app feed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$code = 500;
		$out  = array( 'v' => ABFLICKS_APP_FEED, 'error' => 'try_again' );
	}
	// phpcs:enable
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: ' . ( 200 === $code ? 'public, max-age=300' : 'no-store' ) );
	wp_send_json( $out, $code, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}, 0 );
