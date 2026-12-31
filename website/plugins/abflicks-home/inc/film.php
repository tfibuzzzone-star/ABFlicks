<?php
// Everything a film page shows, read from the site's own film record and saved for quick opening.
defined( 'ABSPATH' ) || exit;
require_once ABFLICKS_HOME_DIR . 'inc/data.php';

function abflicks_film_key( $id ) {
	return 'abflicks_film_' . (int) $id;
}

// Saved details open at once. They are rebuilt when the film is edited, or after half an hour.
function abflicks_film_data( $post ) {
	$d = get_transient( abflicks_film_key( $post->ID ) );
	if ( ! is_array( $d ) || ABFLICKS_FILM_SHAPE !== ( $d['v'] ?? 0 ) || $d['modified'] !== $post->post_modified_gmt ) {
		$d = abflicks_film_refresh( $post );
	}
	return $d;
}

function abflicks_film_refresh( $post ) {
	$d = abflicks_film_build( $post );
	set_transient( abflicks_film_key( $post->ID ), $d, WEEK_IN_SECONDS );
	return $d;
}

// Called after the page has been sent, so nobody waits for it.
function abflicks_film_freshen( $post, $d ) {
	$lock = abflicks_film_key( $post->ID ) . '_busy';
	if ( time() - $d['at'] < 30 * MINUTE_IN_SECONDS || get_transient( $lock ) || ! function_exists( 'fastcgi_finish_request' ) && time() - $d['at'] < DAY_IN_SECONDS ) {
		return;
	}
	set_transient( $lock, 1, MINUTE_IN_SECONDS );
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	try {
		abflicks_film_refresh( $post );
	} catch ( Throwable $e ) {
		error_log( 'ABFlicks film refresh: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
}

function abflicks_film_dom( $html ) {
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div>' . preg_replace( '#<(script|style|svg)\b.*?</\1>#is', '', (string) $html ) . '</div>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	return new DOMXPath( $doc );
}

function abflicks_film_text( $node ) {
	return $node ? trim( preg_replace( '/\s+/u', ' ', $node->textContent ) ) : '';
}

function abflicks_film_class( $c ) {
	return "contains(concat(' ',normalize-space(@class),' '),' $c ')";
}

// The film's content exactly as the site's own film plugins fill it in.
function abflicks_film_rendered() {
	rewind_posts();
	$html = '';
	while ( have_posts() ) {
		the_post();
		$html .= do_blocks( '<!-- wp:post-content /-->' );
	}
	rewind_posts();
	return $html;
}

function abflicks_film_pairs( $x, $where ) {
	$out = array();
	foreach ( $x->query( $where . '//dt' ) as $dt ) {
		$dd = $x->query( 'following-sibling::dd[1]', $dt )->item( 0 );
		if ( $dd ) {
			$out[ abflicks_film_text( $dt ) ] = abflicks_film_text( $dd );
		}
	}
	return $out;
}

function abflicks_film_score( $text ) {
	return preg_match( '#^(\d+(?:\.\d+)?)\s*/\s*5\b#', (string) $text, $m ) && $m[1] <= 5 ? (float) $m[1] : 0;
}

function abflicks_film_reviews( $x ) {
	$out = array();
	$add = function ( $outlet, $author, $score, $date, $link ) use ( &$out ) {
		$k = abflicks_home_key( $outlet );
		if ( '' === $k || ! preg_match( '#^https?://#', $link ) || isset( $out[ $k ] ) ) {
			return;
		}
		// "AP7AM Team" or "Cine Sarkar Editorial Desk" adds nothing to the name of the publication.
		if ( 0 === strpos( abflicks_home_key( $author ), $k ) ) {
			$author = '';
		}
		$out[ $k ] = array( 'outlet' => $outlet, 'author' => $author, 'score' => $score, 'date' => abflicks_home_is_date( $date ) ? $date : '', 'link' => $link );
	};
	foreach ( $x->query( "(//section[@id='critic-sample'])[1]//li | //section[@aria-labelledby='tbz-title-ratings']//li | //section[" . abflicks_film_class( 'tfbz-directory-meter' ) . ']//li' ) as $li ) {
		$a = $x->query( './/a[@href]', $li )->item( 0 );
		if ( ! $a ) {
			continue;
		}
		$text  = abflicks_film_text( $li );
		$name  = array_map( 'trim', explode( '·', abflicks_film_text( $a ) ) );
		$parts = array_map( 'trim', explode( '·', $text ) );
		$score = preg_match( '#(\d+(?:\.\d+)?)\s*/\s*5\b#', substr( $text, strlen( abflicks_film_text( $a ) ) ), $m ) ? (float) $m[1] : 0;
		$who   = $name[1] ?? ( isset( $parts[2] ) && ! preg_match( '#^\d#', $parts[1] ) ? $parts[1] : '' );
		$add( $name[0], $who, $score, preg_match( '/\b\d{4}-\d\d-\d\d\b/', $text, $m ) ? $m[0] : '', $a->getAttribute( 'href' ) );
	}
	return array_values( $out );
}

function abflicks_film_providers( $x, $raw ) {
	$out = array();
	foreach ( $raw->query( '//*[' . abflicks_film_class( 'tfbz-verified-watch' ) . ']//a[@data-provider]' ) as $a ) {
		$n = trim( $a->getAttribute( 'data-provider' ) );
		$k = abflicks_home_key( $n );
		if ( '' !== $k && preg_match( '#^https?://#', $a->getAttribute( 'href' ) ) ) {
			$out[ $k ] = array( 'name' => $n, 'link' => $a->getAttribute( 'href' ), 'direct' => true, 'note' => trim( $a->getAttribute( 'data-audio' ) ) );
		}
	}
	foreach ( $x->query( "//section[@aria-labelledby='tbz-title-watch']//a[@href][contains(.,'availability')]" ) as $a ) {
		$icon = $x->query( './/span', $a )->item( 0 );
		$n    = trim( preg_replace( '/\s*availability$/i', '', trim( substr( abflicks_film_text( $a ), strlen( abflicks_film_text( $icon ) ) ) ) ) );
		$k    = abflicks_home_key( $n );
		if ( '' !== $k && ! isset( $out[ $k ] ) && preg_match( '#^https?://#', $a->getAttribute( 'href' ) ) ) {
			$out[ $k ] = array( 'name' => $n, 'link' => $a->getAttribute( 'href' ), 'direct' => false, 'note' => '' );
		}
	}
	return array_values( $out );
}

function abflicks_film_money( $x ) {
	$row = $x->query( '(//section[' . abflicks_film_class( 'tfbz-live-bo' ) . ']//table)[1]' )->item( 0 );
	if ( ! $row ) {
		return array();
	}
	$heads = array();
	foreach ( $x->query( './/thead//th', $row ) as $h ) {
		$heads[] = abflicks_film_text( $h );
	}
	$out = array( 'rows' => array(), 'source' => '', 'link' => '', 'scope' => '', 'updated' => '' );
	foreach ( $x->query( '(.//tbody/tr)[1]/*', $row ) as $i => $c ) {
		$h = $heads[ $i ] ?? '';
		$t = abflicks_film_text( $c );
		if ( preg_match( '/gross|net/i', $h ) && is_numeric( str_replace( ',', '', $t ) ) ) {
			$out['rows'][ $h ] = (float) str_replace( ',', '', $t );
		} elseif ( 'Source' === $h ) {
			$a             = $x->query( './/a[@href]', $c )->item( 0 );
			$out['source'] = $a ? abflicks_film_text( $a ) : $t;
			$out['link']   = $a ? $a->getAttribute( 'href' ) : '';
		} elseif ( 'Record updated' === $h ) {
			$out['updated'] = substr( $t, 0, 10 );
		}
	}
	$note = $x->query( './/details', $row )->item( 0 );
	if ( $note ) {
		$out['scope'] = trim( preg_replace( '/^Reporting scope\s*/', '', abflicks_film_text( $note ) ) );
	}
	return $out['rows'] ? $out : array();
}

// The trailer's picture, if it was already uploaded for a news story. Those files are named after the video.
function abflicks_film_still( $video ) {
	global $wpdb;
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 1", '%/youtube-' . $wpdb->esc_like( $video ) . '.%' ) ); // phpcs:ignore WordPress.DB -- saved with the film.
	return $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
}

// The first real paragraph. Later ones on this site are notices or a shorter version of the same story.
function abflicks_film_story( $x ) {
	foreach ( $x->query( '//p' ) as $p ) {
		$t = abflicks_film_text( $p );
		if ( strlen( $t ) >= 60 && ! preg_match( '/credit-reference|verified-watch/', $p->getAttribute( 'class' ) ) && ! preg_match( '/^(Cast|Crew|Director|Producer|Music|Box office|Sources?)\b\s*:?.{0,3}[A-Z]|^(Film data|Metadata source|Current streaming|Collections|Where to watch|Score available|Critic|External|Reader voting|Release date|Upcoming release|Watch the official)|verified review|awaiting verification/', $t ) ) {
			return array( $t );
		}
	}
	return array();
}

// "Music", "Producer" and similar lines that are written in the film's text.
function abflicks_film_lines( $x ) {
	$out = array();
	foreach ( $x->query( '//p/strong' ) as $s ) {
		$k = rtrim( abflicks_film_text( $s ), ': ' );
		$v = $s->nextSibling && XML_TEXT_NODE === $s->nextSibling->nodeType ? trim( preg_replace( '/\s+/u', ' ', $s->nextSibling->textContent ), " .\t\n" ) : '';
		if ( 'Crew' === $k && preg_match_all( '/([A-Z][a-z]+(?:[ ,]+[a-z]+)*): (.+?)(?=\. [A-Z][a-z]+(?:[ ,]+[a-z]+)*: |$)/u', $v, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $c ) {
				$out[ $c[1] ] = $c[2];
			}
			continue;
		}
		if ( '' !== $v && preg_match( '/^(Cast|Selected cast|Crew|Director|Producer|Music|Editor|Screenwriter|Writer|Cinematography|Cinematographer|Production)s?$/', $k ) ) {
			$out[ $k ] = $v;
		}
	}
	return $out;
}

function abflicks_film_people( $id ) {
	$rows = json_decode( (string) get_post_meta( $id, 'tfbz_credits', true ), true );
	$out  = array();
	$ids  = array_filter( array_map( 'intval', array_column( is_array( $rows ) ? $rows : array(), 'person_id' ) ) );
	if ( $ids ) {
		_prime_post_caches( array_unique( $ids ), false, true );
	}
	foreach ( is_array( $rows ) ? $rows : array() as $r ) {
		$p = get_post( (int) ( $r['person_id'] ?? 0 ) );
		if ( ! $p || 'publish' !== $p->post_status || 'tfbz_person' !== $p->post_type ) {
			continue;
		}
		// Some records say "Lead actor · Krishna", a few with the dot saved as the letters u00b7.
		$part = array_map( 'trim', explode( '·', preg_replace( '/\\\\?u00b7/i', '·', (string) ( $r['role'] ?? '' ) ), 2 ) );
		$role = $part[0];
		$char = trim( (string) ( $r['character'] ?? '' ) );
		$char = '' !== $char ? $char : ( $part[1] ?? '' );
		$role = '' !== $char ? $char : ( preg_match( '/^(Lead actor|Cast)$/i', $role ) ? 'Actor' : $role );
		if ( isset( $out[ $p->ID ] ) ) {
			if ( false === strpos( $out[ $p->ID ]['role'], $role ) ) {
				$out[ $p->ID ]['role'] .= ', ' . lcfirst( $role );
			}
			continue;
		}
		$out[ $p->ID ] = array( 'name' => abflicks_home_title( $p->post_title ), 'role' => $role, 'link' => $p->post_name ? get_permalink( $p ) : '', 'img' => (string) get_the_post_thumbnail_url( $p->ID, 'medium_large' ) );
	}
	return array_values( $out );
}

function abflicks_film_more( $id, $tax, $limit = 12 ) {
	$out = array();
	$q   = array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'post__not_in' => array( $id ), 'numberposts' => 24, 'tax_query' => $tax, 'meta_key' => 'tfbz_release_date', 'meta_type' => 'DATE', 'orderby' => 'meta_value', 'order' => 'DESC', 'meta_query' => array( array( 'key' => 'tfbz_release_date', 'value' => abflicks_home_today(), 'compare' => '<=' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- saved for half an hour.
	foreach ( get_posts( $q ) as $p ) {
		$img = abflicks_home_poster( $p->ID );
		if ( $img ) {
			$out[ $p->ID ] = array( 'title' => abflicks_home_title( $p->post_title ), 'link' => get_permalink( $p ), 'img' => $img, 'note' => substr( (string) get_post_meta( $p->ID, 'tfbz_release_date', true ), 0, 4 ) );
		}
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

function abflicks_film_terms( $id, $tax ) {
	$t = taxonomy_exists( $tax ) ? get_the_terms( $id, $tax ) : false;
	return is_array( $t ) ? array_values( $t ) : array();
}

// A small copy of the poster to read colours from: the file on the site, else the image service.
function abflicks_film_bytes( $attachment, $poster ) {
	$meta = $attachment ? wp_get_attachment_metadata( $attachment ) : false;
	$file = $attachment ? get_attached_file( $attachment ) : '';
	if ( $file && isset( $meta['sizes']['thumbnail']['file'] ) ) {
		$small = dirname( $file ) . '/' . $meta['sizes']['thumbnail']['file'];
		$file  = is_readable( $small ) ? $small : $file; // Small copies are often listed but made by the image service instead.
	}
	$bytes = $file && is_readable( $file ) && filesize( $file ) < 2 * MB_IN_BYTES ? file_get_contents( $file ) : ''; // phpcs:ignore
	if ( ! $bytes ) {
		$url   = abflicks_home_img( $attachment ? (string) wp_get_attachment_image_url( $attachment, 'full' ) : (string) $poster, 160 );
		$res   = 0 === strpos( $url, 'https://i0.wp.com/' ) ? wp_remote_get( $url, array( 'timeout' => 3 ) ) : null;
		$bytes = $res && 200 === wp_remote_retrieve_response_code( $res ) ? wp_remote_retrieve_body( $res ) : '';
	}
	return (string) $bytes;
}

// The first version of the colour: the poster's average. Kept so the two can be compared.
function abflicks_film_tint( $bytes ) {
	$none = '72,68,78';
	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		return $none;
	}
	$im = $bytes ? @imagecreatefromstring( $bytes ) : false; // phpcs:ignore
	if ( ! $im ) {
		return $none;
	}
	$sm = imagecreatetruecolor( 24, 24 );
	imagecopyresampled( $sm, $im, 0, 0, 0, 0, 24, 24, imagesx( $im ), imagesy( $im ) );
	$sum = array( 0, 0, 0 );
	$w   = 0;
	for ( $i = 0; $i < 576; $i++ ) {
		$c  = imagecolorat( $sm, $i % 24, intdiv( $i, 24 ) );
		$px = array( $c >> 16 & 255, $c >> 8 & 255, $c & 255 );
		$k  = ( max( $px ) - min( $px ) ) * max( $px ) / 255 + 1;
		$w += $k;
		foreach ( $px as $n => $v ) {
			$sum[ $n ] += $v * $k;
		}
	}
	$rgb = array_map( function ( $v ) use ( $w ) {
		return $v / $w;
	}, $sum );
	$f = 98 / max( 1, max( $rgb ) );
	return implode( ',', array_map( function ( $v ) use ( $f ) {
		return (int) round( $v * $f );
	}, $rgb ) );
}

function abflicks_film_build( $post ) {
	$id   = $post->ID;
	$meta = function ( $k ) use ( $id ) {
		return trim( (string) get_post_meta( $id, $k, true ) );
	};
	$x    = abflicks_film_dom( abflicks_film_rendered() );
	$raw  = abflicks_film_dom( $post->post_content );
	$info = abflicks_film_pairs( $x, "//section[@aria-labelledby='tbz-title-details']" );
	$rate = abflicks_film_pairs( $x, "//section[@aria-labelledby='tbz-title-ratings']" );
	$req  = new WP_REST_Request( 'GET', '/wp/v2/tfbz-movies/' . $id );
	$req->set_param( '_fields', 'backdrop_attachment_id,media_type' );
	$rest = rest_do_request( $req );
	$rest = $rest->is_error() ? array() : (array) $rest->get_data();

	$story = abflicks_film_story( $raw );
	if ( ! $story ) {
		$p     = $x->query( "//section[@aria-labelledby='tbz-title-details']/p" )->item( 0 );
		$story = array_filter( array( $p ? abflicks_film_text( $p ) : trim( wp_strip_all_tags( $post->post_excerpt ) ) ) );
	}
	$news = array();
	foreach ( $x->query( '//section[' . abflicks_film_class( 'tfbz-related-news' ) . ']//a[@href]' ) as $a ) {
		$n = url_to_postid( $a->getAttribute( 'href' ) );
		if ( $n && 'publish' === get_post_status( $n ) ) {
			$news[] = array( 'title' => html_entity_decode( get_the_title( $n ), ENT_QUOTES, 'UTF-8' ), 'link' => get_permalink( $n ), 'img' => (string) get_the_post_thumbnail_url( $n, 'medium_large' ), 'note' => get_the_date( 'j M Y', $n ) );
		}
	}
	$dirs   = abflicks_film_terms( $id, 'tfbz_film_director' );
	$genres = abflicks_film_terms( $id, 'tfbz_film_genre' );
	$by     = $dirs ? abflicks_film_more( $id, array( array( 'taxonomy' => 'tfbz_film_director', 'terms' => $dirs[0]->term_id ) ) ) : array();
	$like   = array();
	if ( $genres ) {
		$g    = wp_list_pluck( $genres, 'term_id' );
		$like = abflicks_film_more( $id, array( array( 'taxonomy' => 'tfbz_film_genre', 'terms' => array_slice( $g, 0, 2 ), 'operator' => 'AND' ) ) );
		$like = count( $like ) > 3 ? $like : $like + abflicks_film_more( $id, array( array( 'taxonomy' => 'tfbz_film_genre', 'terms' => $g ) ) );
	}
	$seat    = $x->query( "//section[@aria-labelledby='tbz-title-watch']//a[starts-with(@href,'https://')][contains(.,'title listings')]" )->item( 0 );
	$wiki    = $raw->query( "//a[starts-with(@href,'https://www.wikidata.org/')]" )->item( 0 );
	$play    = $x->query( '//a[@data-tbz-play]' )->item( 0 );
	$trailer = $meta( 'tfbz_trailer_url' );
	$trailer = preg_match( '#(?:youtu\.be/|[?&]v=|/embed/|/shorts/)([\w-]{11})#', $trailer, $m ) ? $m[1] : '';
	$tmdb    = $rate['TMDB Audience'] ?? '';
	$back    = (int) ( $rest['backdrop_attachment_id'] ?? 0 );
	$thumb   = (int) get_post_thumbnail_id( $id );
	$date    = $meta( 'tfbz_release_date' );
	$first   = $info['First aired'] ?? '';
	require_once ABFLICKS_HOME_DIR . 'inc/colour.php';
	$look    = abflicks_film_bytes( $thumb, abflicks_home_poster( $id ) );
	return array(
		'v'         => ABFLICKS_FILM_SHAPE,
		'at'        => time(),
		'modified'  => $post->post_modified_gmt,
		'id'        => $id,
		'found'     => array_keys( $rate ) || array_keys( $info ),
		'title'     => abflicks_home_title( $post->post_title ),
		'link'      => get_permalink( $post ),
		'tv'        => 'tv' === ( $rest['media_type'] ?? '' ) || '' !== $first,
		'date'      => abflicks_home_is_date( $date ) ? $date : ( abflicks_home_is_date( $first ) ? $first : '' ),
		'ott'       => abflicks_home_is_date( $info['OTT date'] ?? '' ) ? $info['OTT date'] : '',
		'runtime'   => (int) $meta( 'tfbz_runtime' ),
		'seasons'   => (int) ( $info['Seasons'] ?? 0 ),
		'lang'      => $meta( 'tfbz_original_language' ),
		'age'       => $meta( 'tfbz_age_rating' ),
		'trailer'   => $trailer,
		'still'     => $trailer ? abflicks_film_still( $trailer ) : '',
		'stream'    => $play ? trim( $play->getAttribute( 'data-tbz-stream' ) ) : '',
		'poster'    => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'full' ) : abflicks_home_poster( $id ),
		'backdrop'  => $back ? (string) wp_get_attachment_image_url( $back, 'full' ) : '',
		'tint'      => abflicks_film_tint( $thumb ? $look : '' ),
		'rich'      => abflicks_colour_tint( $look ),
		'story'     => array_values( $story ),
		'genres'    => array_map( function ( $t ) {
			$l = get_term_link( $t );
			return array( 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'link' => is_string( $l ) ? $l : '' );
		}, $genres ),
		'critic'    => abflicks_film_score( $rate['Critic Score'] ?? '' ),
		'fans'      => abflicks_film_score( $rate['Fan Score'] ?? '' ),
		'tmdb'      => abflicks_film_score( $tmdb ),
		'votes'     => preg_match( '/·\s*([\d,]+)/u', $tmdb, $m ) ? (int) str_replace( ',', '', $m[1] ) : 0,
		'reviews'   => abflicks_film_reviews( $x ),
		'providers' => abflicks_film_providers( $x, $raw ),
		'listing'   => $seat ? $seat->getAttribute( 'href' ) : '',
		'wikidata'  => $wiki ? $wiki->getAttribute( 'href' ) : '',
		'ott_note'  => $meta( 'tfbz_ott_status' ),
		'money'     => abflicks_film_money( $x ),
		'people'    => abflicks_film_people( $id ),
		'lines'     => abflicks_film_lines( $raw ),
		'news'      => array_slice( $news, 0, 5 ),
		'by'        => array_values( $by ),
		'by_name'   => $dirs ? html_entity_decode( $dirs[0]->name, ENT_QUOTES, 'UTF-8' ) : '',
		'by_link'   => $dirs && is_string( get_term_link( $dirs[0] ) ) ? get_term_link( $dirs[0] ) : '',
		'like'      => array_values( array_diff_key( $like, $by ) ),
		'source'    => esc_url_raw( $meta( 'tfbz_source_url' ) ),
	);
}
