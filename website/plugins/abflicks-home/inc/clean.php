<?php
// Keeps the film database's name and links off public pages, sends streaming buttons to the service itself,
// and gives series saved as "tmdb-tv-123" a readable address. The film records are not changed.
defined( 'ABSPATH' ) || exit;

// The service's own address for a film. Without the service's exact film number, its search for the title is the closest.
function abflicks_service_link( $service, $title ) {
	$k = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $service ) );
	$q = rawurlencode( trim( preg_replace( '/\s*\(\d{4}\)\s*$/', '', html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) ) );
	foreach ( array(
		'netflix'     => 'https://www.netflix.com/search?q=' . $q,
		'primevideo'  => 'https://www.primevideo.com/search/?phrase=' . $q,
		'hotstar'     => 'https://www.hotstar.com/in/explore?search_query=' . $q,
		'zee5'        => 'https://www.zee5.com/search?q=' . $q,
		'sonyliv'     => 'https://www.sonyliv.com/',
		'sunnxt'      => 'https://www.sunnxt.com/',
		'aha'         => 'https://www.aha.video/',
		'etvwin'      => 'https://www.etvwin.com/',
		'mxplayer'    => 'https://www.mxplayer.in/',
		'lionsgate'   => 'https://lionsgateplay.com/',
		'youtube'     => 'https://www.youtube.com/results?search_query=' . $q,
		'appletv'     => 'https://tv.apple.com/in/search?term=' . $q,
		'googleplay'  => 'https://play.google.com/store/search?c=movies&q=' . $q,
	) as $name => $url ) {
		if ( false !== strpos( $k, $name ) ) {
			return $url;
		}
	}
	return '';
}

function abflicks_clean_words( $t ) {
	return preg_replace(
		array( '/\s*\b(?:Image|Photo|Poster|Picture)s?:\s*TMDB\b\.?/i', '/\s*(?:Film|Series|Show|Movie)? ?data provided by TMDB\.?/i', '/\s*Streaming availability in India is checked against TMDB\.?/i', '/\bTMDB listed no supported streaming provider in India on\b/', '/\bTMDB (?=votes?\b|audience\b|Audience\b|score\b|rating\b)/', '/\s*\b(?:from|by|on|via|against|at) TMDB\b/', '/\bTMDB\b/' ),
		array( '', '', '', 'No streaming service in India was listed on', '', '', 'Film database' ),
		$t
	);
}

// The site's earlier name becomes ABFlicks in what people see and hear. Email addresses, social links,
// file addresses and the code that looks for the old picture address are left alone.
function abflicks_name( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'tfi' ) ) {
		return $html;
	}
	$parts = preg_split( '#(<(?:script|style)\b.*?</(?:script|style)>|<[a-z!/](?:[^>"\']|"[^"]*"|\'[^\']*\')*>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	$word = '#(?<![\w@/.\\\\-])tfi ?buzz ?zone(?![\w@\\\\]|\.com|-[a-z])#i';
	$swap = function ( $t ) use ( $word ) {
		return preg_replace_callback( $word, function ( $m ) {
			return strtoupper( $m[0] ) === $m[0] ? 'ABFLICKS' : 'ABFlicks';
		}, $t );
	};
	foreach ( $parts as $i => $p ) {
		if ( false === stripos( $p, 'tfi' ) ) {
			continue;
		}
		if ( 0 === $i % 2 ) { // Text. The old web address, where it is written out, becomes this one.
			$new = $swap( preg_replace( '#(?<![\w@/.-])(?:www\.)?tfibuzzzone\.com(?![\w/])#i', 'abflicks.com', $p ) );
		} elseif ( preg_match( '#^<(?:script|style)\b#i', $p ) ) { // Labels that code writes on the page: exact capitals only.
			$new = preg_replace( array( '#(?<![\w@/.\\\\-])TFIBuzzZone(?![\w@\\\\.-])#', '#(["\'])TFIBUZZZONE(?=\s+/|["\'])#', '#(["\'>])TFIBUZZ<span>ZONE</span>#', '#(::before\{content:)"TFIBUZZ"#', '#(\.wp-block-site-title a::after\{content:)"ZONE"#' ), array( 'ABFlicks', '${1}ABFLICKS', '${1}AB<span>Flicks</span>', '${1}"AB"', '${1}"Flicks"' ), $p );
		} else {
			$new = preg_replace_callback( '#(\s(?:alt|title|aria-label|content|placeholder)=)("[^"]*"|\'[^\']*\')#i', function ( $m ) use ( $swap ) {
				return $m[1] . $swap( preg_replace( '#(?<![\w@/.-])tfibuzzzone\.com(?![\w/])#i', 'abflicks.com', $m[2] ) );
			}, $p );
		}
		$parts[ $i ] = is_string( $new ) ? $new : $p;
	}
	$out = preg_replace( '#\bTFIBuzz(<span\b[^>]*>)Zone</span>#i', 'AB${1}Flicks</span>', implode( '', $parts ) ); // The logo is written in two colours.
	return is_string( $out ) ? $out : $html;
}

// The new logo on the site's older pages: computer bar, phone bar, side menu and footer.
function abflicks_brand( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'class="tfbz-' ) ) {
		return $html;
	}
	$small = str_replace( '<svg ', '<svg class="abfl" ', abflicks_logo() );
	$big   = str_replace( '<svg ', '<svg class="abfl abfl-big" ', abflicks_logo( true ) );
	$out   = preg_replace_callback( '#(<a\b[^>]*\bclass="tfbz-(?:desktop-)?brand"[^>]*>)(.{0,900}?)</a>#s', function ( $m ) use ( $small ) {
		return $m[1] . $small . '</a>';
	}, $html );
	$out   = is_string( $out ) ? preg_replace_callback( '#(<p class="wp-block-site-title"><a\b)([^>]*>)[^<]*</a>#', function ( $m ) use ( $big ) {
		return $m[1] . ' aria-label="ABFlicks home"' . $m[2] . $big . '</a>';
	}, $out ) : null;
	if ( ! is_string( $out ) ) {
		return $html;
	}
	$out = str_replace( "br.innerHTML='AB<span>Flicks</span>'", "br.setAttribute('aria-label','ABFlicks home');br.innerHTML='" . $small . "'", $out );
	$css = '<style id="abfl-css">svg.abfl{display:block!important;width:auto!important;height:32px!important;max-width:none!important;fill:#fff!important;stroke:none!important;margin:0!important}svg.abfl-big{height:64px!important}.tfbz-brand-mark{display:none!important}html body .publication-footer .wp-block-site-title a::before,html body .publication-footer .wp-block-site-title a::after{content:none!important}</style>';
	$at  = strripos( $out, '</body>' );
	return false === $at ? $out : substr_replace( $out, $css . '</body>', $at, 7 );
}

// Works on a finished page. If anything goes wrong the page is sent as it was.
function abflicks_clean( $html, $title = '' ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'tmdb' ) && false === stripos( $html, 'themoviedb' ) ) {
		return $html;
	}
	// "Studio release & TMDB verified": the joining word goes with the link.
	$html  = preg_replace( '#\s*(?:&amp;|&\#0?38;|&|\band\b|,|\||·)\s*<a\b[^>]*\bhref=["\']https?://(?:www\.)?themoviedb\.org[^>]*>[^<]*\bTMDB\b[^<]*</a>#i', '', $html ) ?? $html;
	$parts = preg_split( '#(<(?:script|style|textarea)\b.*?</(?:script|style|textarea)>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	foreach ( $parts as $i => $p ) {
		if ( $i % 2 ) { // Data for search engines is the only script that is read as text.
			$new = false !== strpos( substr( $p, 0, 60 ), 'ld+json' ) ? preg_replace( '#,?"https?:(?:\\\\?/){2}(?:www\.)?themoviedb\.org[^"]*"#', '', abflicks_clean_words( $p ) ) : $p;
			// Taking a link out must leave valid data, or it stays.
			$parts[ $i ] = $new === $p || ! is_string( $new ) || null === json_decode( trim( abflicks_script_body( $new ) ) ) ? $p : $new;
			continue;
		}
		$p2 = preg_replace_callback( '#<a\b[^>]*\bhref=["\']https?://(?:www\.)?themoviedb\.org[^"\']*["\'][^>]*>(.*?)</a>#is', function ( $m ) use ( $title ) {
			$to = abflicks_service_link( wp_strip_all_tags( $m[1] ), $title );
			if ( $to ) {
				return preg_replace( '#(\bhref=["\'])https?://(?:www\.)?themoviedb\.org[^"\']*#i', '${1}' . esc_url( $to ), $m[0], 1 );
			}
			return preg_match( '/listing|source|tmdb|database/i', wp_strip_all_tags( $m[1] ) ) ? '' : '<span>' . $m[1] . '</span>';
		}, $p );
		$p2 = is_string( $p2 ) ? preg_replace( '/(\bdata-image-(?:caption|description)=")[^"]*\bTMDB\b[^"]*"/', '${1}"', $p2 ) : null; // Shown when a picture is enlarged.
		$p2 = is_string( $p2 ) ? preg_replace_callback( '/>[^<]*\bTMDB\b[^<]*|\b(?:alt|title|aria-label|content)="[^"]*\bTMDB\b[^"]*"/', function ( $m ) {
			return abflicks_clean_words( $m[0] );
		}, $p2 ) : null;
		$parts[ $i ] = is_string( $p2 ) ? $p2 : $p;
	}
	return implode( '', $parts );
}

function abflicks_script_body( $script ) {
	return preg_replace( '#^<script\b[^>]*>|</script>$#i', '', $script );
}

/* Readable addresses: /movies/tmdb-tv-344424/ is shown, and answers, as /movies/kiska-kasoor-2026/ */

function abflicks_addresses() {
	static $map = null;
	if ( null === $map ) {
		$map = get_option( 'abflicks_addresses' );
		$map = is_array( $map ) ? $map : abflicks_addresses_build();
	}
	return $map;
}

function abflicks_addresses_build() {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_results( "SELECT ID, post_name, post_title FROM $wpdb->posts WHERE post_type = 'tfbz_movie' AND post_status = 'publish' AND post_name LIKE 'tmdb-%' ORDER BY ID LIMIT 2000" ) as $p ) { // phpcs:ignore WordPress.DB -- saved.
		$nice = sanitize_title( $p->post_title );
		$nice = preg_match( '/^[a-z][a-z0-9-]*$/', $nice ) ? $nice : 'series-' . (int) $p->ID; // Titles in other scripts make unreadable addresses.
		if ( isset( $out[ $nice ] ) || $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = 'tfbz_movie' AND post_name = %s LIMIT 1", $nice ) ) ) { // phpcs:ignore WordPress.DB
			$nice .= '-series-' . (int) $p->ID;
		}
		$out[ $nice ] = $p->post_name;
	}
	update_option( 'abflicks_addresses', $out, true );
	return $out;
}
// News feeds are not pages, so the writer's name is changed on its own there.
foreach ( array( 'the_content_feed', 'the_excerpt_rss', 'the_title_rss' ) as $abflicks_f ) {
	add_filter( $abflicks_f, function ( $t ) {
		return abflicks_clean_words( abflicks_clean( abflicks_name( $t ) ) ); // Summaries are plain words.
	}, 99 );
}
add_filter( 'the_author', function ( $n ) {
	return is_feed() ? abflicks_name( $n ) : $n;
} );

add_action( 'abflicks_home_refresh', 'abflicks_addresses_build', 5 );
add_action( 'save_post_tfbz_movie', function ( $id, $post ) {
	if ( 0 === strpos( $post->post_name, 'tmdb-' ) ) {
		abflicks_addresses_build();
	}
}, 10, 2 );

add_filter( 'post_type_link', function ( $url, $post ) {
	if ( 'tfbz_movie' === $post->post_type && 0 === strpos( $post->post_name, 'tmdb-' ) ) {
		$nice = array_search( $post->post_name, abflicks_addresses(), true );
		return $nice ? str_replace( '/' . $post->post_name, '/' . $nice, $url ) : $url;
	}
	return $url;
}, 10, 2 );

add_filter( 'request', function ( $q ) {
	$name = $q['tfbz_movie'] ?? '';
	if ( is_string( $name ) && '' !== $name && isset( abflicks_addresses()[ $name ] ) ) {
		$real = abflicks_addresses()[ $name ];
		if ( ! get_page_by_path( $name, OBJECT, 'tfbz_movie' ) ) {
			$q['tfbz_movie'] = $real;
			$q['name']       = $real;
		}
	}
	return $q;
} );

// The old address moves people, and search engines, to the new one.
add_action( 'template_redirect', function () {
	$p = is_singular( 'tfbz_movie' ) ? get_queried_object() : null;
	if ( ! $p || 0 !== strpos( $p->post_name, 'tmdb-' ) || is_feed() || is_embed() || 'publish' !== $p->post_status ) {
		return;
	}
	$here = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security -- compared only.
	$to   = get_permalink( $p );
	if ( basename( $here ) === $p->post_name && basename( (string) wp_parse_url( $to, PHP_URL_PATH ) ) !== $p->post_name ) {
		$ask = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY ); // phpcs:ignore WordPress.Security
		wp_safe_redirect( $to . ( '' !== $ask ? '?' . $ask : '' ), 301 );
		exit;
	}
}, -1 );

// Every other page of the site. If the data licence credit is put back on the About page, it stays there.
add_action( 'template_redirect', function () {
	if ( is_feed() || is_embed() || is_customize_preview() ) {
		return;
	}
	$title = is_singular( 'tfbz_movie' ) ? get_the_title( get_queried_object_id() ) : '';
	$about = is_page( 'about' );
	ob_start( function ( $html ) use ( $title, $about ) {
		$html = abflicks_brand( abflicks_name( $html ) );
		return $about ? $html : abflicks_clean( $html, $title );
	} );
}, 1 );
