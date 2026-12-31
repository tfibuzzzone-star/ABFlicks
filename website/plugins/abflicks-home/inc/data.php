<?php
defined( 'ABSPATH' ) || exit;

function abflicks_home_today() {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kolkata' ) ) )->format( 'Y-m-d' );
}

function abflicks_home_is_date( $d ) {
	return is_string( $d ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $d, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}

function abflicks_home_day( $d, $format = 'j M' ) {
	return abflicks_home_is_date( $d ) ? ( new DateTimeImmutable( $d ) )->format( $format ) : '';
}

// "RRR (2022)" becomes "RRR".
function abflicks_home_title( $t ) {
	return trim( preg_replace( '/\s*\(\d{4}\)\s*$/', '', html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) ) );
}

function abflicks_home_key( $t ) {
	return preg_replace( '/[^\p{L}\p{N}]+/u', '', function_exists( 'mb_strtolower' ) ? mb_strtolower( abflicks_home_title( $t ), 'UTF-8' ) : strtolower( abflicks_home_title( $t ) ) );
}

function abflicks_home_poster( $id, $given = '' ) {
	static $map = null;
	if ( null === $map ) {
		$map = require ABFLICKS_HOME_DIR . 'inc/posters.php';
	}
	if ( $given ) {
		return $given;
	}
	if ( ! $id ) {
		return '';
	}
	$img = get_the_post_thumbnail_url( $id, 'medium_large' );
	if ( $img ) {
		return $img;
	}
	$slug = get_post_field( 'post_name', $id );
	if ( isset( $map[ $slug ] ) ) {
		return wp_upload_dir()['baseurl'] . '/' . $map[ $slug ];
	}
	$url = (string) get_post_meta( $id, 'tfbz_poster_url', true );
	return preg_match( '#//(i\.ytimg|img\.youtube)\.com/#', $url ) ? '' : $url; // Video stills crop badly as posters.
}

// Calls one of the site's own feeds inside WordPress. Any failure gives an empty row, never a broken page.
function abflicks_home_feed( $route ) {
	try {
		$res = rest_do_request( new WP_REST_Request( 'GET', $route ) );
		if ( $res->is_error() ) {
			return array();
		}
		$data = json_decode( wp_json_encode( $res->get_data() ), true );
		return is_array( $data ) ? array_values( array_filter( $data, 'is_array' ) ) : array();
	} catch ( Throwable $e ) {
		return array();
	}
}

function abflicks_home_films( $slugs ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'post_name__in' => $slugs, 'orderby' => 'post_name__in', 'numberposts' => count( $slugs ) ) ) as $p ) {
		$date  = (string) get_post_meta( $p->ID, 'tfbz_release_date', true );
		$out[] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => abflicks_home_poster( $p->ID ), 'date' => abflicks_home_is_date( $date ) ? $date : '', 'note' => substr( $date, 0, 4 ), 'id' => $p->ID );
	}
	return $out;
}

function abflicks_home_cinema_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
		$c = array_pad( array_map( 'trim', explode( '|', $line ) ), 5, '' );
		if ( '' === $c[0] || ! abflicks_home_is_date( $c[1] ) ) {
			continue;
		}
		$end = abflicks_home_is_date( $c[2] ) ? $c[2] : ( new DateTimeImmutable( $c[1] ) )->modify( '+27 days' )->format( 'Y-m-d' );
		$out[] = array( 'title' => $c[0], 'start' => $c[1], 'end' => $end, 'link' => $c[3], 'img' => $c[4] );
	}
	return $out;
}

function abflicks_home_is_telugu( $x ) {
	$l = array_merge( (array) ( $x['languages'] ?? array() ), array( $x['original_language'] ?? '' ) );
	return (bool) array_intersect( array( 'Telugu', 'te' ), $l );
}

// Asks for an image at the size it is shown, using the site's own image service (Jetpack).
function abflicks_home_img( $url, $width ) {
	$p    = wp_parse_url( (string) $url );
	$host = $p['host'] ?? '';
	$own  = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! isset( $p['path'] ) ) {
		return $url;
	}
	if ( 'i0.wp.com' === $host ) {
		$path = $p['path'];
	} elseif ( $host === $own && false !== strpos( $p['path'], '/wp-content/uploads/' ) && false !== strpos( $host, '.' ) && ! filter_var( $host, FILTER_VALIDATE_IP ) ) {
		$path = '/' . $host . $p['path'];
	} else {
		return $url;
	}
	return 'https://i0.wp.com' . $path . '?w=' . (int) $width . '&quality=75&ssl=1';
}

// Visitors always get the saved rows at once. If those are over 5 minutes old, a background job makes new ones.
function abflicks_home_data() {
	$data = get_option( 'abflicks_home_rows' );
	if ( ! is_array( $data ) || ABFLICKS_HOME_ROWS !== ( $data['v'] ?? 0 ) ) {
		$data = abflicks_home_refresh();
	} elseif ( time() - $data['at'] > 5 * MINUTE_IN_SECONDS ) {
		abflicks_home_queue();
	}
	// Dates are checked on every visit, so saved rows can never show an ended film or a past countdown.
	$today           = abflicks_home_today();
	$data['soon']    = array_slice( array_filter( $data['soon'], function ( $f ) use ( $today ) {
		return $f['date'] >= $today;
	} ), 0, 8 );
	$data['cinemas'] = array_filter( $data['cinemas'], function ( $f ) use ( $today ) {
		return ( $f['start'] ?? '' ) <= $today && ( $f['end'] ?? '9999' ) >= $today;
	} );
	return $data;
}

function abflicks_home_refresh() {
	$old  = get_option( 'abflicks_home_rows' );
	$data = abflicks_home_build();
	// A feed that is briefly down must not empty a row that was fine before.
	foreach ( array( 'news', 'ott', 'critics', 'essential' ) as $row ) {
		if ( ! $data[ $row ] && ! empty( $old[ $row ] ) && ABFLICKS_HOME_ROWS === ( $old['v'] ?? 0 ) ) {
			$data[ $row ] = $old[ $row ];
		}
	}
	$data['v']  = ABFLICKS_HOME_ROWS;
	$data['at'] = time();
	update_option( 'abflicks_home_rows', $data, false );
	return $data;
}

function abflicks_home_build() {
	$today = abflicks_home_today();
	$data  = array( 'news' => array(), 'soon' => array(), 'ott' => array(), 'cinemas' => array(), 'critics' => array() );

	foreach ( get_posts( array( 'numberposts' => 5, 'post_status' => 'publish', 'meta_key' => '_thumbnail_id' ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$data['news'][] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => (string) get_the_post_thumbnail_url( $p, $data['news'] ? 'medium' : 'large' ), 'note' => get_the_date( 'j M', $p ) );
	}

	// Countdown: chosen films first, then the next dated Telugu films that have a poster.
	$soon = abflicks_home_films( array( 'january-12-vidudala-2027', 'kaaka-2027' ) );
	$next = get_posts( array(
		'post_type'   => 'tfbz_movie',
		'post_status' => 'publish',
		'numberposts' => 40,
		'meta_key'    => 'tfbz_release_date', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'     => 'meta_value',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => 'tfbz_release_date', 'value' => $today, 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	foreach ( $next as $p ) {
		if ( in_array( get_post_meta( $p->ID, 'tfbz_original_language', true ), array( 'Telugu', 'te' ), true ) ) {
			$soon[] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => abflicks_home_poster( $p->ID ), 'date' => (string) get_post_meta( $p->ID, 'tfbz_release_date', true ), 'id' => $p->ID );
		}
	}
	$seen = array();
	foreach ( $soon as $f ) {
		if ( isset( $seen[ $f['id'] ] ) || ! $f['img'] || '' === get_post_field( 'post_name', $f['id'] ) || ! abflicks_home_is_date( $f['date'] ) || $f['date'] < $today || count( $data['soon'] ) >= 12 ) {
			continue;
		}
		$seen[ $f['id'] ] = 1;
		$data['soon'][]   = $f;
	}
	usort( $data['soon'], function ( $a, $b ) {
		return strcmp( $a['date'], $b['date'] );
	} );

	$names = array( 'netflix' => 'Netflix', 'prime-video' => 'Prime Video', 'jiohotstar' => 'JioHotstar', 'aha' => 'aha', 'zee5' => 'ZEE5', 'sonyliv' => 'SonyLIV', 'sun-nxt' => 'Sun NXT', 'sunnxt' => 'Sun NXT', 'etv-win' => 'ETV Win' );
	$ott   = array_filter( abflicks_home_feed( '/tfbz-catalog/v1/ott-catalog' ), function ( $x ) use ( $today ) {
		return abflicks_home_is_telugu( $x ) && abflicks_home_is_date( $x['ott_release_date'] ?? '' ) && $x['ott_release_date'] <= $today;
	} );
	usort( $ott, function ( $a, $b ) {
		return strcmp( $b['ott_release_date'], $a['ott_release_date'] );
	} );
	foreach ( $ott as $x ) {
		$img = abflicks_home_poster( (int) ( $x['id'] ?? 0 ), $x['poster'] ?? '' );
		if ( ! $img || count( $data['ott'] ) >= 12 ) {
			continue;
		}
		$by            = $x['ott_platforms'][0] ?? '';
		$data['ott'][] = array( 'title' => abflicks_home_title( $x['title'] ?? '' ), 'link' => $x['link'] ?? '', 'img' => $img, 'note' => implode( ' · ', array_filter( array( $names[ $by ] ?? ucwords( str_replace( '-', ' ', $by ) ), abflicks_home_day( $x['ott_release_date'] ) ) ) ) );
	}

	$ratings = abflicks_home_feed( '/tfbz-catalog/v1/discovery/ratings' );
	$byname  = array();
	foreach ( $ratings as $x ) {
		$byname[ abflicks_home_key( $x['title'] ?? '' ) ] = $x;
	}

	// In cinemas: the editable list first, then anything the site's own feed marks as showing.
	$have = array();
	$rows = abflicks_home_cinema_lines( get_option( 'abflicks_home_cinemas', require ABFLICKS_HOME_DIR . 'inc/defaults.php' ) );
	usort( $rows, function ( $a, $b ) {
		return strcmp( $b['start'], $a['start'] );
	} );
	foreach ( $rows as $r ) {
		$k          = abflicks_home_key( $r['title'] );
		$have[ $k ] = 1;
		if ( $r['end'] < $today ) {
			continue;
		}
		$x = $byname[ $k ] ?? array();
		$data['cinemas'][] = array( 'title' => $r['title'], 'link' => $x['link'] ?? $r['link'], 'img' => abflicks_home_poster( (int) ( $x['id'] ?? 0 ), $r['img'] ? $r['img'] : ( $x['poster'] ?? '' ) ), 'note' => 'Since ' . abflicks_home_day( $r['start'] ), 'start' => $r['start'], 'end' => $r['end'] );
	}
	foreach ( $ratings as $x ) {
		if ( in_array( 'in-cinemas', (array) ( $x['statuses'] ?? array() ), true ) && empty( $x['ott_platforms'] ) && ! isset( $have[ abflicks_home_key( $x['title'] ?? '' ) ] ) ) {
			$data['cinemas'][] = array( 'title' => abflicks_home_title( $x['title'] ?? '' ), 'link' => $x['link'] ?? '', 'img' => abflicks_home_poster( (int) ( $x['id'] ?? 0 ), $x['poster'] ?? '' ), 'note' => 'Since ' . abflicks_home_day( $x['release'] ?? '' ) );
		}
	}

	$crit = array_filter( $ratings, function ( $x ) {
		return abflicks_home_is_telugu( $x ) && is_numeric( $x['critic'] ?? null ) && ( $x['critic_count'] ?? 0 ) >= 5;
	} );
	usort( $crit, function ( $a, $b ) {
		return array( $b['critic_count'], $b['critic'] ) <=> array( $a['critic_count'], $a['critic'] );
	} );
	foreach ( array_slice( $crit, 0, 8 ) as $x ) {
		$data['critics'][] = array( 'title' => abflicks_home_title( $x['title'] ?? '' ), 'link' => $x['link'] ?? '', 'img' => abflicks_home_poster( (int) ( $x['id'] ?? 0 ), $x['poster'] ?? '' ), 'score' => (float) $x['critic'], 'note' => (int) $x['critic_count'] . ' critics' );
	}

	$data['essential'] = abflicks_home_films( array( 'mahanati-2018', 'rangasthalam-2018', 'sita-ramam-2022', 'rrr-2022', 'jersey-2019', 'dasara-2023', 'hi-nanna-2023', 'devara-part-1-2024', 'lucky-baskhar-2024', 'hanu-man-2024', 'court-state-vs-a-nobody-2025', 'ala-vaikunthapurramuloo-2020' ) );
	$data['stars']     = array();
	foreach ( array( 'prabhas' => array( 'Prabhas', 'p-prabhas' ), 'naga-chaitanya' => array( 'Naga Chaitanya', 'p-chaitanya' ), 'nani' => array( 'Nani', 'p-nani' ), 'shruti-haasan' => array( 'Shruti Haasan', 'p-shruti' ) ) as $slug => $s ) {
		$t               = get_term_by( 'slug', $slug, 'tfbz_film_actor' );
		$data['stars'][] = array( 'title' => $s[0], 'link' => home_url( "/film-actor/$slug/" ), 'img' => ABFLICKS_HOME_URL . "assets/img/{$s[1]}.webp", 'note' => $t && $t->count ? sprintf( _n( '%d film', '%d films', $t->count ), $t->count ) : '' );
	}
	$t                 = get_term_by( 'slug', 's-s-rajamouli', 'tfbz_film_director' );
	$data['rajamouli'] = $t ? (int) $t->count : 0;

	return $data;
}

function abflicks_home_hero() {
	return array(
		array( 'id' => 'varanasi', 't' => 'Varanasi', 'n' => '', 'm' => '2027 · S. S. Rajamouli · Mahesh Babu', 'l' => '/varanasi/', 'y' => 'Bep_O4420yo', 'v' => 'Watch glimpse', 'c' => '101,69,45' ),
		array( 'id' => 'kalki', 't' => 'Kalki', 'n' => '2898 AD', 'm' => '2024 · Nag Ashwin · Prabhas', 'l' => '/movies/kalki-2898-ad-2024/', 'y' => '-rTzyZZGJ84', 'v' => 'Watch trailer', 'c' => '74,72,64' ),
		array( 'id' => 'pushpa', 't' => 'Pushpa 2', 'n' => 'The Rule', 'm' => '2024 · Sukumar · Allu Arjun', 'l' => '/movies/pushpa-2-the-rule-2024/', 'y' => 'g3JUbgOHgdw', 'v' => 'Watch trailer', 'c' => '72,24,38' ),
		array( 'id' => 'baahubali', 't' => 'Baahubali 2', 'n' => 'The Conclusion', 'm' => '2017 · S. S. Rajamouli · Prabhas', 'l' => '/movies/baahubali-2-the-conclusion-2017/', 'y' => 'qD-6d8Wo3do', 'v' => 'Watch trailer', 'c' => '79,60,38' ),
		array( 'id' => 'salaar', 't' => 'SALAAR', 'n' => 'Part 1: Ceasefire', 'm' => '2023 · Prashanth Neel · Prabhas', 'l' => '/movies/salaar-part-1-ceasefire-2023/', 'y' => '4GPvYMKtrtI', 'v' => 'Watch trailer', 'c' => '52,54,60' ),
	);
}
