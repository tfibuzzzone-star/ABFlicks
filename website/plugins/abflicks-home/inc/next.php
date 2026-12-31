<?php
// Rows for the new homepage design. Private link only: the public homepage does not use this file.
defined( 'ABSPATH' ) || exit;
require_once ABFLICKS_HOME_DIR . 'inc/data.php';

define( 'ABFLICKS_NEXT_SHAPE', 2 );

function abflicks_next_data() {
	$d = get_option( 'abflicks_next_rows' );
	if ( ! is_array( $d ) || ABFLICKS_NEXT_SHAPE !== ( $d['v'] ?? 0 ) ) {
		$d = abflicks_next_refresh();
	}
	return $d;
}

function abflicks_next_refresh() {
	$d = array( 'v' => ABFLICKS_NEXT_SHAPE, 'at' => time() );
	foreach ( array( 'news', 'top', 'trailers', 'genres', 'stars' ) as $row ) {
		try {
			$d[ $row ] = call_user_func( 'abflicks_next_' . $row );
		} catch ( Throwable $e ) { // One bad row must not take the page down.
			$d[ $row ] = array();
			error_log( "ABFlicks new home, $row: " . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
	update_option( 'abflicks_next_rows', $d, false );
	return $d;
}

// Runs after the page has been sent, so nobody waits for it.
function abflicks_next_freshen( $d, $pictures ) {
	if ( get_transient( 'abflicks_next_busy' ) || ! function_exists( 'fastcgi_finish_request' ) ) {
		return;
	}
	$old  = time() - $d['at'] > 15 * MINUTE_IN_SECONDS;
	$todo = array_diff_key( array_flip( $pictures ), abflicks_next_looks() );
	if ( ! $old && ! $todo ) {
		return;
	}
	set_transient( 'abflicks_next_busy', 1, MINUTE_IN_SECONDS );
	fastcgi_finish_request();
	if ( $old ) {
		abflicks_next_refresh();
	}
	abflicks_next_look_at( array_keys( $todo ) );
	delete_transient( 'abflicks_next_busy' );
}

function abflicks_next_news() {
	$out = array();
	foreach ( get_posts( array( 'numberposts' => 8, 'post_status' => 'publish', 'meta_key' => '_thumbnail_id' ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$out[] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => (string) get_the_post_thumbnail_url( $p, 'full' ), 'note' => get_the_date( 'j M', $p ) );
	}
	return $out;
}

// Average of the site's own verified critic reviews. Telugu films, 3 critics or more, 2.5 out of 5 or better.
function abflicks_next_top() {
	$sum = array();
	foreach ( get_posts( array( 'post_type' => 'tfbz_critic_review', 'post_status' => 'publish', 'numberposts' => 2000, 'fields' => 'ids' ) ) as $r ) {
		$film  = (int) get_post_meta( $r, 'tfbz_review_movie_id', true );
		$score = (float) get_post_meta( $r, 'tfbz_review_score_5', true );
		if ( $film && $score > 0 && $score <= 5 && 'verified' === get_post_meta( $r, 'tfbz_review_status', true ) ) {
			$sum[ $film ][] = $score;
		}
	}
	$out = array();
	foreach ( $sum as $id => $s ) {
		$p = get_post( $id );
		if ( count( $s ) < 3 || array_sum( $s ) / count( $s ) < 2.5 || ! $p || 'publish' !== $p->post_status || '' === $p->post_name || ! in_array( get_post_meta( $id, 'tfbz_original_language', true ), array( 'Telugu', 'te' ), true ) ) {
			continue;
		}
		$score = array_sum( $s ) / count( $s );
		$out[] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => abflicks_home_poster( $id ), 'score' => $score, 'n' => count( $s ), 'note' => number_format( $score, 1 ) . ' / 5', 'id' => $id );
	}
	usort( $out, function ( $a, $b ) {
		return array( $b['score'], $b['n'] ) <=> array( $a['score'], $a['n'] );
	} );
	return array_slice( $out, 0, 10 );
}

// Films with a trailer and a real wide picture on this site. No stretched posters.
function abflicks_next_trailers() {
	global $wpdb;
	$films = array();
	foreach ( get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'numberposts' => 60, 'meta_key' => 'tfbz_release_date', 'orderby' => 'meta_value', 'order' => 'DESC', 'meta_query' => array( array( 'key' => 'tfbz_trailer_url', 'value' => 'youtu', 'compare' => 'LIKE' ) ) ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- saved.
		if ( '' !== $p->post_name && preg_match( '#(?:youtu\.be/|[?&]v=|/embed/|/shorts/)([\w-]{11})#', (string) get_post_meta( $p->ID, 'tfbz_trailer_url', true ), $m ) && in_array( get_post_meta( $p->ID, 'tfbz_original_language', true ), array( 'Telugu', 'te' ), true ) ) {
			$films[ $p->ID ] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'y' => $m[1], 'note' => substr( (string) get_post_meta( $p->ID, 'tfbz_release_date', true ), 0, 4 ) );
		}
	}
	if ( ! $films ) {
		return array();
	}
	$req = new WP_REST_Request( 'GET', '/wp/v2/tfbz-movies' );
	$req->set_query_params( array( 'include' => array_keys( $films ), 'per_page' => 100, '_fields' => 'id,backdrop_attachment_id' ) );
	$res  = rest_do_request( $req );
	$wide = $res->is_error() ? array() : array_column( (array) $res->get_data(), 'backdrop_attachment_id', 'id' );
	$own  = array(); // Trailer stills already uploaded for news stories are named after the video.
	foreach ( (array) $wpdb->get_results( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value LIKE '%/youtube-%' LIMIT 5000" ) as $r ) { // phpcs:ignore WordPress.DB
		if ( preg_match( '#/youtube-([\w-]{11})\.#', $r->meta_value, $m ) ) {
			$own[ $m[1] ] = (int) $r->post_id;
		}
	}
	$out = array();
	foreach ( $films as $id => $f ) {
		$pic = (int) ( $wide[ $id ] ?? 0 );
		$pic = $pic ? $pic : ( $own[ $f['y'] ] ?? 0 );
		$url = $pic ? (string) wp_get_attachment_image_url( $pic, 'full' ) : '';
		if ( $url && count( $out ) < 8 ) {
			$out[] = $f + array( 'img' => $url );
		}
	}
	return $out;
}

// Each genre shows a film people know, and no film is used twice.
function abflicks_next_genres() {
	$terms = taxonomy_exists( 'tfbz_film_genre' ) ? get_terms( array( 'taxonomy' => 'tfbz_film_genre', 'orderby' => 'count', 'order' => 'DESC', 'number' => 8, 'hide_empty' => true ) ) : array();
	$known = array( 'pushpa-2-the-rule-2024', 'salaar-part-1-ceasefire-2023', 'baahubali-2-the-conclusion-2017', 'kalki-2898-ad-2024', 'mahanati-2018', 'jersey-2019', 'sita-ramam-2022', 'hi-nanna-2023', 'ala-vaikunthapurramuloo-2020', 'tillu-square-2024', 'f2-fun-and-frustration-2019', 'jathi-ratnalu-2021', 'lucky-baskhar-2024', 'hanu-man-2024', 'rangasthalam-2018', 'dasara-2023', 'devara-part-1-2024', 'court-state-vs-a-nobody-2025', 'rrr-2022', 'saripodhaa-sanivaaram-2024' );
	$out   = array();
	$used  = array();
	foreach ( is_array( $terms ) ? array_reverse( $terms ) : array() as $t ) { // Smallest genre picks first: it has the fewest films to choose from.
		$q    = array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'numberposts' => 12, 'post__not_in' => $used, 'tax_query' => array( array( 'taxonomy' => 'tfbz_film_genre', 'terms' => $t->term_id ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- saved.
		$list = get_posts( $q + array( 'post_name__in' => $known, 'orderby' => 'post_name__in' ) );
		foreach ( $list ? $list : get_posts( $q ) as $p ) {
			$img = abflicks_home_poster( $p->ID );
			if ( $img && false === strpos( $img, 'cdn.district.in' ) ) { // Ticket-site posters can change or vanish.
				$used[] = $p->ID;
				$out[]  = array( 'title' => $t->name, 'link' => get_term_link( $t ), 'img' => $img, 'count' => $t->count );
				break;
			}
		}
	}
	return array_reverse( $out );
}

// Where the face is in each photo: centre across, centre down and width of the crop, as parts of the photo's width.
// Only photos checked by eye are listed, so a full-length or watermarked photo is never shown by accident.
function abflicks_next_faces() {
	return array(
		'Vishwak Sen'      => array( .225, .185, .37 ),
		'Varun Tej'        => array( .51, .4, .8 ),
		'Chiranjeevi'      => array( .44, .34, .4 ),
		'Venkatesh'        => array( .475, .265, .45 ),
		'Nivetha Pethuraj' => array( .525, .35, .7 ),
		'Kiran Abbavaram'  => array( .55, .3, .6 ),
	);
}

// The four stars on the current homepage, then the busiest actors with a checked photo.
function abflicks_next_stars() {
	global $wpdb;
	$out   = array();
	$base  = abflicks_home_data()['stars'];
	$have  = array_column( $base, 'title' );
	$terms = taxonomy_exists( 'tfbz_film_actor' ) ? get_terms( array( 'taxonomy' => 'tfbz_film_actor', 'orderby' => 'count', 'order' => 'DESC', 'number' => 80, 'hide_empty' => true ) ) : array();
	$terms = is_array( $terms ) ? $terms : array();
	$photo = array();
	$faces = abflicks_next_faces();
	if ( $terms ) {
		$names = wp_list_pluck( $terms, 'name' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' AND m.meta_value > 0 WHERE p.post_type = 'tfbz_person' AND p.post_status = 'publish' AND p.post_title IN (" . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', $names ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $r ) {
			$photo[ $r->post_title ] = (string) get_the_post_thumbnail_url( (int) $r->ID, 'full' );
		}
	}
	foreach ( $terms as $t ) {
		if ( ! empty( $photo[ $t->name ] ) && isset( $faces[ $t->name ] ) && ! in_array( $t->name, $have, true ) ) {
			$out[] = array( 'title' => $t->name, 'link' => get_term_link( $t ), 'img' => $photo[ $t->name ], 'face' => $faces[ $t->name ] );
		}
	}
	return array_slice( array_merge( $base, $out ), 0, 14 );
}

// Shape and foot colour of each poster, so its last strip can melt into the card instead of being cut.
function abflicks_next_looks() {
	$l = get_option( 'abflicks_next_looks' );
	return is_array( $l ) ? $l : array();
}

function abflicks_next_look_at( $urls ) {
	$looks = abflicks_next_looks();
	$until = microtime( true ) + 25;
	foreach ( $urls as $url ) {
		if ( microtime( true ) > $until || ! function_exists( 'imagecreatefromstring' ) ) {
			break;
		}
		$small = abflicks_home_img( $url, 60 );
		if ( 0 !== strpos( $small, 'https://i0.wp.com/' ) ) {
			continue; // Pictures on other sites are measured in the visitor's browser.
		}
		$res = wp_remote_get( $small, array( 'timeout' => 4 ) );
		$im  = 200 === wp_remote_retrieve_response_code( $res ) ? @imagecreatefromstring( wp_remote_retrieve_body( $res ) ) : false; // phpcs:ignore
		if ( ! $im ) {
			continue; // Tried again next time. Until then the visitor's browser reads the shape.
		}
		$w   = imagesx( $im );
		$h   = imagesy( $im );
		$sum = array( 0, 0, 0 );
		$n   = 0;
		for ( $y = (int) ( $h * .93 ); $y < $h; $y++ ) {
			for ( $x = 0; $x < $w; $x += 2 ) {
				$c      = imagecolorsforindex( $im, imagecolorat( $im, $x, $y ) );
				$sum[0] += $c['red'];
				$sum[1] += $c['green'];
				$sum[2] += $c['blue'];
				$n++;
			}
		}
		$rgb = array_map( function ( $v ) use ( $n ) {
			return $v / max( 1, $n );
		}, $sum );
		$f             = min( 1, 70 / max( 1, max( $rgb ) ) ); // Always dark enough for a white caption.
		$looks[ $url ] = array( round( $w / max( 1, $h ), 3 ), implode( ',', array_map( function ( $v ) use ( $f ) {
			return (int) round( $v * $f );
		}, $rgb ) ) );
	}
	update_option( 'abflicks_next_looks', array_slice( $looks, -400, null, true ), false );
}
