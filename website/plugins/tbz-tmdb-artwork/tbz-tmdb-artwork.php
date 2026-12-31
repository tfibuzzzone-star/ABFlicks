<?php
/**
 * Plugin Name: TBZ TMDB Artwork
 * Description: Gives every film page its own TMDB poster and backdrop, in background batches, using the site's existing TMDB connection. Never replaces existing art and never borrows another film's image.
 * Version: 0.8.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'TBZ_ART_TOKEN', 'REMOVED-SET-YOUR-OWN-TOKEN' );
const TBZ_ART_STATE = 'tbzart_state';
const TBZ_ART_HOOK  = 'tbzart_batch';
const TBZ_ART_BG    = '_tbzart_backdrop_url';

function tbz_art_ok( $r ) { return hash_equals( TBZ_ART_TOKEN, (string) $r->get_param( 'k' ) ); }

add_filter( 'cron_schedules', function ( $s ) {
	$s['tbzart_minute'] = array( 'interval' => 60, 'display' => 'Every minute (TBZ artwork)' );
	return $s;
} );
add_action( 'init', function () {
	$st = get_option( TBZ_ART_STATE, array() );
	if ( ! empty( $st['started'] ) && empty( $st['finished'] ) && ! wp_next_scheduled( TBZ_ART_HOOK ) ) {
		wp_schedule_event( time() + 30, 'tbzart_minute', TBZ_ART_HOOK );
	}
} );
register_deactivation_hook( __FILE__, function () { wp_clear_scheduled_hook( TBZ_ART_HOOK ); } );
add_action( TBZ_ART_HOOK, 'tbz_art_batch' );

function tbz_art_tmdb_id( int $id ): array {
	$type = (string) get_post_meta( $id, 'media_type', true ) === 'tv' ? 'tv' : 'movie';
	foreach ( array( '_tfbz_tmdb_movie_id', 'tmdb_id', 'tfbz_tmdb_id', '_tfbz_tmdb_id' ) as $k ) {
		$v = (int) get_post_meta( $id, $k, true );
		if ( $v > 0 ) { return array( $v, $type ); }
	}
	$src = (string) get_post_meta( $id, 'tfbz_source_url', true );
	if ( preg_match( '~themoviedb\.org/(movie|tv)/(\d+)~i', $src, $m ) ) { return array( (int) $m[2], strtolower( $m[1] ) ); }
	return array( 0, $type );
}

function tbz_art_sideload( string $url, int $post_id, string $alt, string $name ): int {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 30 );
	if ( is_wp_error( $tmp ) ) { return 0; }
	$file = array( 'name' => sanitize_file_name( $name ), 'tmp_name' => $tmp );
	$att = media_handle_sideload( $file, $post_id, $alt );
	if ( is_wp_error( $att ) ) { @unlink( $tmp ); return 0; }
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	wp_update_post( array( 'ID' => $att, 'post_excerpt' => 'Image: TMDB' ) );
	update_post_meta( $att, '_tbzart_source', $url );
	return (int) $att;
}

function tbz_art_pick( array $list, array $langs ): string {
	foreach ( $langs as $l ) {
		foreach ( $list as $img ) {
			if ( ( $img['iso_639_1'] ?? null ) === $l && ! empty( $img['file_path'] ) ) { return $img['file_path']; }
		}
	}
	return '';
}

function tbz_art_one( WP_Post $p, string $token ): string {
	$id = $p->ID;
	$has_poster = (bool) get_post_thumbnail_id( $id ) || '' !== (string) get_post_meta( $id, 'tfbz_poster_url', true );
	$has_bg = '' !== (string) get_post_meta( $id, TBZ_ART_BG, true );
	if ( $has_poster && $has_bg ) { return 'already'; }
	list( $tmdb, $type ) = tbz_art_tmdb_id( $id );
	if ( ! $tmdb ) { return 'no_tmdb_id'; }
	$d = tfbz_tmdb_request( $token, "$type/$tmdb", array( 'append_to_response' => 'images', 'include_image_language' => 'te,en,null' ) );
	if ( is_string( $d ) ) { return 'tmdb_' . $d; }
	$title = trim( preg_replace( '/\s*\(\d{4}\)\s*$/u', '', get_the_title( $p ) ) );
	$poster = tbz_art_pick( $d['images']['posters'] ?? array(), array( 'te', 'en' ) ) ?: (string) ( $d['poster_path'] ?? '' );
	$bg = tbz_art_pick( $d['images']['backdrops'] ?? array(), array( null ) ) ?: (string) ( $d['backdrop_path'] ?? '' );
	$did = array();
	if ( ! $has_poster && $poster ) {
		$att = tbz_art_sideload( 'https://image.tmdb.org/t/p/w780' . $poster, $id, $title . ' poster', $p->post_name . '-poster.jpg' );
		if ( $att ) {
			set_post_thumbnail( $id, $att );
			update_post_meta( $id, 'tfbz_poster_url', wp_get_attachment_image_url( $att, 'large' ) ?: wp_get_attachment_url( $att ) );
			$did[] = 'poster';
		}
	}
	if ( ! $has_bg && $bg ) {
		$att = tbz_art_sideload( 'https://image.tmdb.org/t/p/w1280' . $bg, $id, $title . ' backdrop', $p->post_name . '-backdrop.jpg' );
		if ( $att ) {
			update_post_meta( $id, '_tbzart_backdrop_id', $att );
			update_post_meta( $id, TBZ_ART_BG, wp_get_attachment_url( $att ) );
			$did[] = 'backdrop';
		}
	}
	if ( ! $did ) { return ( $poster || $bg ) ? 'download_failed' : 'tmdb_has_no_art'; }
	clean_post_cache( $id );
	return implode( '+', $did );
}

function tbz_art_batch( int $max = 10 ): array {
	if ( get_transient( 'tbzart_lock' ) ) { return array( 'locked' => true ); }
	set_transient( 'tbzart_lock', 1, 120 );
	$token = (string) get_option( 'tfbz_tmdb_read_token', '' );
	$st = wp_parse_args( get_option( TBZ_ART_STATE, array() ), array( 'cursor' => 0, 'seen' => 0, 'counts' => array(), 'log' => array(), 'finished' => false ) );
	if ( ! $token || ! function_exists( 'tfbz_tmdb_request' ) ) {
		delete_transient( 'tbzart_lock' );
		return array( 'error' => 'TMDB connection unavailable' );
	}
	$start = time();
	$ids = get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'orderby' => 'ID', 'order' => 'ASC', 'numberposts' => $max, 'fields' => 'ids', 'suppress_filters' => false,
		'tbzart_after' => (int) $st['cursor'] ) );
	foreach ( $ids as $id ) {
		if ( time() - $start > 45 ) { break; }
		$res = tbz_art_one( get_post( $id ), $token );
		if ( 'tmdb_rate_limited' === $res ) { break; }
		$st['cursor'] = $id; $st['seen']++;
		$st['counts'][ $res ] = ( $st['counts'][ $res ] ?? 0 ) + 1;
		if ( ! in_array( $res, array( 'already' ), true ) ) { $st['log'][] = $id . ':' . $res; $st['log'] = array_slice( $st['log'], -60 ); }
	}
	if ( ! $ids ) { $st['finished'] = true; wp_clear_scheduled_hook( TBZ_ART_HOOK ); }
	$st['updated'] = gmdate( 'c' );
	update_option( TBZ_ART_STATE, $st, false );
	delete_transient( 'tbzart_lock' );
	return $st;
}
add_filter( 'posts_where', function ( $where, $q ) {
	$after = (int) $q->get( 'tbzart_after' );
	if ( $after > 0 ) { global $wpdb; $where .= $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", $after ); }
	return $where;
}, 10, 2 );


/* ---------- Strict TMDB matching for films with no TMDB ID ---------- */
const TBZ_MATCH_STATE = 'tbzart_match_state';
function tbz_art_norm( string $t ): string {
	$t = html_entity_decode( $t, ENT_QUOTES, 'UTF-8' );
	$t = strtolower( remove_accents( $t ) );
	return preg_replace( '/[^a-z0-9]+/', '', $t );
}
function tbz_art_film_year( WP_Post $p ): int {
	if ( preg_match( '/\((\d{4})\)\s*$/', $p->post_title, $m ) ) { return (int) $m[1]; }
	$d = (string) get_post_meta( $p->ID, 'tfbz_release_date', true );
	return preg_match( '/^(\d{4})-/', $d, $m ) ? (int) $m[1] : 0;
}
function tbz_art_id_in_use( int $tmdb ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'tfbz_movie' AND p.post_status IN ('publish','draft','private','future') WHERE pm.meta_key IN ('_tfbz_tmdb_movie_id','tmdb_id','tfbz_tmdb_id','_tfbz_tmdb_id') AND pm.meta_value = %s LIMIT 1", (string) $tmdb ) );
}
function tbz_art_match_one( WP_Post $p, string $token ): array {
	$title = trim( preg_replace( '/\s*\(\d{4}\)\s*$/u', '', html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) );
	$year = tbz_art_film_year( $p );
	$n = tbz_art_norm( $title );
	if ( ! $n || ! $year ) { return array( 'result' => 'no_title_or_year' ); }
	$cands = array();
	foreach ( array( array( 'primary_release_year' => $year ), array() ) as $extra ) {
		$r = tfbz_tmdb_request( $token, 'search/movie', array( 'query' => $title, 'include_adult' => 'false' ) + $extra );
		if ( is_string( $r ) ) { return array( 'result' => 'tmdb_' . $r ); }
		foreach ( $r['results'] ?? array() as $m ) {
			$y = (int) substr( (string) ( $m['release_date'] ?? '' ), 0, 4 );
			$same = tbz_art_norm( (string) ( $m['title'] ?? '' ) ) === $n || tbz_art_norm( (string) ( $m['original_title'] ?? '' ) ) === $n;
			$exact = ( $y === $year );
			$near = $y && abs( $y - $year ) <= 1 && 'te' === ( $m['original_language'] ?? '' );
			if ( $same && ( $exact || ( ! $extra && $near ) ) ) { $cands[ (int) $m['id'] ] = $m; }
		}
		if ( $cands ) { break; }
	}
	$te = array_filter( $cands, static fn( $m ) => 'te' === ( $m['original_language'] ?? '' ) );
	if ( $te ) { $cands = $te; }
	if ( 1 !== count( $cands ) ) { return array( 'result' => $cands ? 'ambiguous' : 'no_match', 'n' => count( $cands ) ); }
	$m = reset( $cands );
	$used = tbz_art_id_in_use( (int) $m['id'] );
	if ( $used && $used !== $p->ID ) { return array( 'result' => 'tmdb_id_used_by_' . $used ); }
	return array( 'result' => 'match', 'tmdb' => (int) $m['id'], 'tmdb_title' => (string) $m['title'], 'date' => (string) ( $m['release_date'] ?? '' ), 'lang' => (string) ( $m['original_language'] ?? '' ) );
}
function tbz_art_match_batch( int $max, bool $apply ): array {
	if ( get_transient( 'tbzart_mlock' ) ) { return array( 'locked' => true ); }
	set_transient( 'tbzart_mlock', 1, 120 );
	$token = (string) get_option( 'tfbz_tmdb_read_token', '' );
	$key = $apply ? 'apply' : 'dry';
	$all = get_option( TBZ_MATCH_STATE, array() );
	$st = wp_parse_args( $all[ $key ] ?? array(), array( 'queue' => null, 'pos' => 0, 'counts' => array(), 'rows' => array() ) );
	if ( null === $st['queue'] ) {
		$q = array();
		foreach ( get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) ) as $id ) {
			if ( ! tbz_art_tmdb_id( $id )[0] ) { $q[] = $id; }
		}
		$st['queue'] = $q;
	}
	$start = time();
	while ( $st['pos'] < count( $st['queue'] ) && $max-- > 0 && time() - $start < 40 ) {
		$id = (int) $st['queue'][ $st['pos'] ];
		$p = get_post( $id );
		$r = $p ? tbz_art_match_one( $p, $token ) : array( 'result' => 'gone' );
		if ( 'tmdb_rate_limited' === $r['result'] ) { break; }
		if ( 'match' === $r['result'] && in_array( $id, array( 1123, 1181, 1358, 1434, 1739, 1678, 1934 ), true ) ) { $r['result'] = 'held_for_review'; }
		if ( $apply && 'match' === $r['result'] ) {
			update_post_meta( $id, '_tfbz_tmdb_movie_id', $r['tmdb'] );
			update_post_meta( $id, '_tbzart_match_evidence', 'Exact title + release year (' . $r['date'] . ', ' . $r['lang'] . ')' );
			$r['art'] = tbz_art_one( $p, $token );
		}
		$st['counts'][ $r['result'] ] = ( $st['counts'][ $r['result'] ] ?? 0 ) + 1;
		$st['rows'][] = array( $id, $p ? $p->post_title : '' ) + array( 2 => $r );
		$st['pos']++;
	}
	$st['done'] = $st['pos'] >= count( $st['queue'] );
	$all[ $key ] = $st;
	update_option( TBZ_MATCH_STATE, $all, false );
	delete_transient( 'tbzart_mlock' );
	return array( 'pos' => $st['pos'], 'total' => count( $st['queue'] ), 'counts' => $st['counts'], 'done' => $st['done'] );
}


/* ---------- Polish v1: one header everywhere, cleaner film hero ---------- */
function tbz_polish_on(): bool { return 'off' !== get_option( 'tbzart_polish', 'on' ); }

add_filter( 'render_block', function ( $html, $block ) {
	if ( ! tbz_polish_on() || 'core/template-part' !== ( $block['blockName'] ?? '' ) || 'header' !== ( $block['attrs']['slug'] ?? '' ) ) { return $html; }
	$map = array(
		'<a class="tfbz-desktop-brand" href="/" aria-label="TFIBuzzZone home">TFIBUZZ<span>ZONE</span></a>' =>
			'<a class="tfbz-desktop-brand" href="/" aria-label="TFIBuzzZone home"><svg class="tfbz-brand-mark" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true"><circle cx="10" cy="10" r="9.5" fill="none" stroke="#f4cf78"/><path d="M8 6.2v7.6L14 10z" fill="#f4cf78"/></svg>TFIBuzz<span>Zone</span></a>',
		"<a href=\"/in-cinemas/\">In Cinemas</a>\n    <a href=\"/streaming-now/\">Streaming</a>\n    <a href=\"/coming-soon/\">Upcoming</a>\n    <a href=\"/reviews/\">Reviews &amp; Ratings</a>\n    <a href=\"/box-office/\">Box Office</a>\n    <a href=\"/blog/\">News</a>" =>
			"<a href=\"/movies/\">Movies</a>\n    <a href=\"/streaming-now/\">Streaming</a>\n    <a href=\"/in-cinemas/\">In Cinemas</a>\n    <a href=\"/coming-soon/\">Upcoming</a>\n    <a href=\"/box-office/\">Box Office</a>\n    <a href=\"/reviews/\">Reviews &amp; Ratings</a>\n    <a href=\"/blog/\">News</a>\n    <a href=\"/people/\">People</a>",
		'<span>My list</span><span class="tfbz-desktop-count"' => '<span>My List</span><span class="tfbz-desktop-count"',
	);
	foreach ( $map as $from => $to ) {
		if ( 1 === substr_count( $html, $from ) ) { $html = str_replace( $from, $to, $html ); }
	}
	$links = '<a href="/movies/">Movies</a><a href="/streaming-now/">Streaming</a><a href="/in-cinemas/">In Cinemas</a><a href="/coming-soon/">Upcoming</a><a href="/box-office/">Box Office</a><a href="/reviews/">Reviews &amp; Ratings</a><a href="/blog/">News</a><a href="/people/">People</a>';
	$html = preg_replace( '~(<nav class="tfbz-desktop-links"[^>]*>)(?:(?!</nav>).)*?In Cinemas(?:(?!</nav>).)*(</nav>)~s', '$1' . $links . '$2', $html, 1 );
	$html = preg_replace( '~(<a href="https://tfibuzzzone\.com/" class="tfbz-brand" aria-label="TFIBuzzZone home">)TFIBUZZ<span>ZONE</span>~', '$1<svg class="tfbz-brand-mark" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true"><circle cx="10" cy="10" r="9.5" fill="none" stroke="#f4cf78"/><path d="M8 6.2v7.6L14 10z" fill="#f4cf78"/></svg>TFIBuzz<span>Zone</span>', $html, 1 );
	$html = preg_replace( '~<span>My list</span>(\s*<span class="tfbz-desktop-count")~', '<span>My List</span>$1', $html, 1 );
	$css = '<style id="tfbz-header-unify-v1">@media (min-width:1024px){html body .tfbz-site-header .tfbz-desktop-brand{display:inline-flex;align-items:center;gap:0;font-size:22px;font-weight:700;letter-spacing:0;text-transform:none;color:#f5f6f8!important}html body .tfbz-site-header .tfbz-desktop-brand span{color:#f5a623}html body .tfbz-site-header .tfbz-brand-mark{flex:none;margin-right:10px}}@media (max-width:1023px){html body .tfbz-site-header .tfbz-brand-band .tfbz-brand{display:inline-flex!important;align-items:center;font-weight:700!important;letter-spacing:0!important}html body .tfbz-site-header .tfbz-brand span{color:#f5a623!important}html body .tfbz-site-header .tfbz-brand .tfbz-brand-mark{flex:none;margin-right:8px}}</style>';
	return $html . $css;
}, 20, 2 );

add_action( 'wp_head', function () {
	if ( ! tbz_polish_on() || ! is_singular( 'tfbz_movie' ) ) { return; }
	?>
<style id="tbz-film-polish-v1">
/* Designed fallback when a film has no poster */
#tfbz-homepage-movie-app .catalog-poster-fallback{position:relative;display:flex!important;flex-direction:column!important;justify-content:flex-end!important;gap:10px;width:100%;height:100%;min-height:100%;padding:22px 20px;box-sizing:border-box;border-radius:inherit;overflow:hidden;text-align:left;color:#f5f6f8;font-size:clamp(18px,1.6vw,24px);font-weight:800;line-height:1.15;letter-spacing:-.01em;align-items:flex-start!important;text-align:left!important;background:radial-gradient(120% 80% at 20% 0%,rgba(245,166,35,.28),transparent 60%),radial-gradient(100% 70% at 100% 100%,rgba(244,207,120,.16),transparent 55%),linear-gradient(160deg,#1b1f2a 0%,#0e1016 100%)}
#tfbz-homepage-movie-app .catalog-poster-fallback::before{content:"";position:absolute;inset:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.035) 0 2px,transparent 2px 14px);pointer-events:none}
#tfbz-homepage-movie-app .catalog-poster-fallback::after{content:"TFIBuzzZone";position:absolute;top:20px;left:20px;font-size:11px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#f4cf78;opacity:.85}
/* Hero actions: one primary, one secondary, the rest as icons */
#tfbz-homepage-movie-app .hero-actions{align-items:center}
#tfbz-homepage-movie-app .hero-actions .action.primary{order:1}
#tfbz-homepage-movie-app .hero-actions .tbz-trailer-play{order:2;font-size:0!important}
#tfbz-homepage-movie-app .hero-actions .tbz-trailer-play::after{content:"\25B6\00A0\00A0Trailer";font-size:15px}
#tfbz-homepage-movie-app .hero-actions button.action.glass{order:3;font-size:0!important;width:48px;min-width:48px;height:48px;padding:0!important;justify-content:center;border-radius:50%!important;gap:0}
#tfbz-homepage-movie-app .hero-actions button.action.glass svg{width:18px;height:18px;margin:0}
#tfbz-homepage-movie-app .hero-actions .hero-share{order:4;border-radius:50%!important;width:48px;min-width:48px;height:48px}
#tfbz-homepage-movie-app [data-tbz-hidden]{display:none!important}
#tfbz-homepage-movie-app .hero-scores[data-tbz-hidden] + .hero-actions{margin-top:24px}
#where-to-watch .tbz-detail section[data-tfbz-watch]{display:block;padding:0;margin:0}
#where-to-watch .tbz-detail h2#tbz-title-watch{font-size:clamp(26px,3vw,32px)!important;line-height:1.15!important;margin:0 0 6px!important;letter-spacing:-.01em;font-weight:700}
#where-to-watch .tbz-detail h2#tbz-title-watch::after{content:"Streaming in India, checked against TMDB.";display:block;margin-top:8px;font-size:15px;font-weight:400;letter-spacing:0;color:#a9afbb}
#where-to-watch .tbz-detail p{color:#c7ccd6;font-size:15px;margin:14px 0 0}
#where-to-watch .tbz-detail p a{color:#f4cf78}
#where-to-watch .tbz-detail .tbz-hub-nav{display:grid;gap:12px;margin-top:22px}
#where-to-watch .tbz-detail .tbz-hub-nav>a,#where-to-watch .tbz-detail .tbz-hub-nav>span{display:flex!important;align-items:center;gap:14px;min-height:64px;padding:12px 16px;border:1px solid rgba(255,255,255,.1)!important;border-radius:14px!important;background:rgba(255,255,255,.035)!important;color:#f5f6f8!important;font-size:17px!important;font-weight:600;text-decoration:none!important;box-shadow:none!important;width:auto!important}
#where-to-watch .tbz-detail .tbz-hub-nav>a:hover{border-color:rgba(244,207,120,.55)!important;background:rgba(244,207,120,.06)!important}
#where-to-watch .tbz-detail .tbz-hub-nav>a::after{content:"Check \2197";margin-left:auto;padding:9px 16px;border-radius:999px;background:#f4cf78;color:#14161b;font-size:14px;font-weight:700;white-space:nowrap}
#where-to-watch .tbz-detail .tbz-hub-icon{display:inline-grid!important;place-items:center;width:42px;height:42px;flex:none;border-radius:10px!important;background:#1d2029!important;border:1px solid rgba(255,255,255,.08);color:#f4cf78!important;font-size:14px!important;font-weight:800}
#where-to-watch .tbz-detail section[data-tfbz-watch]::after{content:"Streaming data from JustWatch via TMDB. Availability can change; check the service before subscribing.";display:block;margin-top:18px;font-size:13px;color:#8a909c}
#tfbz-homepage-movie-app .hero-backdrop img:not([src]),#tfbz-homepage-movie-app .hero-backdrop img[src=""]{display:none!important}
@media (max-width:767px){
  #tfbz-homepage-movie-app .hero-actions{flex-wrap:wrap;gap:10px}
  #tfbz-homepage-movie-app .hero-actions .action.primary{flex:1 1 100%;justify-content:center}
  #tfbz-homepage-movie-app .catalog-poster-fallback::after{font-size:8px;letter-spacing:.12em;top:12px;left:12px}
  #tfbz-homepage-movie-app .catalog-poster-fallback{padding:14px 12px}
  #tfbz-homepage-movie-app .hero-actions .tbz-trailer-play{flex:1 1 auto;justify-content:center}
  #tfbz-homepage-movie-app .hero-actions button.action.glass,#tfbz-homepage-movie-app .hero-actions .hero-share{width:46px;min-width:46px;height:46px}
}
#tfbz-homepage-movie-app .hero-scores > [data-tbz-hidden] + .hero-score{border-left:0!important;padding-left:0!important;margin-left:0!important}
#tfbz-homepage-movie-app .hero-scores > .hero-score:first-child + .hero-score.critic{}
</style>
<?php
} );

add_action( 'wp_footer', function () {
	if ( ! tbz_polish_on() || ! is_singular( 'tfbz_movie' ) ) { return; }
	?>
<script id="tbz-film-polish-v1-js">
(function(){
  var here = location.origin + location.pathname;
  function apply(){
    var app = document.getElementById('tfbz-homepage-movie-app'); if(!app) return;
    var acts = app.querySelector('.hero-actions');
    if (acts) {
      var play = acts.querySelector('a.action.glass[href]');
      if (play && /Play/.test(play.textContent)) {
        var h = play.getAttribute('href') || '';
        var self = !h || h.split('?')[0].split('#')[0].replace(/\/$/,'') === here.replace(/\/$/,'');
        if (self) { play.setAttribute('data-tbz-hidden',''); }
        else {
          play.classList.add('tbz-trailer-play'); play.setAttribute('aria-label', 'Watch trailer');
          acts.querySelectorAll('a.action.glass[href="#trailer"]').forEach(function(t){ t.setAttribute('data-tbz-hidden',''); });
        }
      }
      acts.querySelectorAll('button.action.glass').forEach(function(b){
        var t = b.textContent.trim(); if (t && !b.getAttribute('aria-label')) { b.setAttribute('aria-label', t); b.setAttribute('title', t); }
      });
    }
    var scores = app.querySelector('.hero-scores');
    if (scores) {
      var shown = 0;
      scores.querySelectorAll('a.hero-score').forEach(function(a){
        var v = (a.querySelector('strong') || {}).textContent || '';
        if (/^(Not rated|Pending)$/i.test(v.trim())) { if (!a.hasAttribute('data-tbz-hidden')) a.setAttribute('data-tbz-hidden',''); }
        else { if (a.hasAttribute('data-tbz-hidden')) a.removeAttribute('data-tbz-hidden'); shown++; }
      });
      if (!shown) { if (!scores.hasAttribute('data-tbz-hidden')) scores.setAttribute('data-tbz-hidden',''); }
      else if (scores.hasAttribute('data-tbz-hidden')) scores.removeAttribute('data-tbz-hidden');
    }
  }
  apply();
  var app = document.getElementById('tfbz-homepage-movie-app');
  if (app && window.MutationObserver) { var t; new MutationObserver(function(){ clearTimeout(t); t = setTimeout(apply, 50); }).observe(app, {childList:true, subtree:true, characterData:true}); }
  document.addEventListener('DOMContentLoaded', apply);
})();
</script>
<?php
}, 99 );

/* Page background: use the film's own backdrop instead of repeating its poster. */
add_filter( 'render_block_core/group', function ( $html ) {
	if ( ! is_singular( 'tfbz_movie' ) ) { return $html; }
	$id = get_queried_object_id();
	$bg = (string) get_post_meta( $id, TBZ_ART_BG, true );
	if ( ! $bg ) { return $html; }
	$slug = wp_json_encode( get_post_field( 'post_name', $id ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	$pos = strpos( $html, 'catalogFilms[' . $slug . '] = ' );
	if ( false === $pos ) { return $html; }
	$val = wp_json_encode( esc_url_raw( $bg ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	$head = substr( $html, 0, $pos );
	$tail = substr( $html, $pos );
	$tail = preg_replace( '/"backdrop":"[^"]*"/', '"backdrop":' . str_replace( '\\', '\\\\', $val ), $tail, 1 );
	return $head . $tail;
}, 31 );


/* Where to Watch: show the site's own stored India streaming record (from TMDB / JustWatch) on the film page. */
function tbz_ott_providers_for( $id ) {
	if ( ! function_exists( 'tfbz_ott_record' ) ) { return array(); }
	$rec = tfbz_ott_record( (int) $id );
	$title = preg_replace( '/\s*\(\d{4}\)\s*$/u', '', get_the_title( $id ) );
	$q = rawurlencode( $title );
	$map = array(
		'netflix'     => array( 'Netflix', 'netflix', 'https://www.netflix.com/search?q=' . $q ),
		'prime-video' => array( 'Prime Video', 'prime', 'https://www.primevideo.com/search/?phrase=' . $q ),
		'jiohotstar'  => array( 'JioHotstar', 'jio', 'https://www.hotstar.com/in/explore?search_query=' . $q ),
		'aha'         => array( 'aha', 'aha', 'https://www.aha.video/' ),
		'zee5'        => array( 'ZEE5', 'zee', 'https://www.zee5.com/search?q=' . $q ),
		'sun-nxt'     => array( 'Sun NXT', 'sun', 'https://www.sunnxt.com/' ),
		'sonyliv'     => array( 'Sony LIV', 'sony', 'https://www.sonyliv.com/' ),
		'etv-win'     => array( 'ETV Win', 'airtel', 'https://www.etvwin.com/' ),
	);
	$premiere = '';
	if ( ! empty( $rec['ott_release_date'] ) ) {
		$premiere = wp_date( 'j F Y', strtotime( $rec['ott_release_date'] . ' 12:00:00' ) );
	}
	$out = array();
	foreach ( (array) ( $rec['ott_platforms'] ?? array() ) as $key ) {
		if ( ! isset( $map[ $key ] ) ) { continue; }
		list( $name, $brand, $href ) = $map[ $key ];
		$out[] = array( 'provider' => $name, 'brand' => $brand, 'audio' => array(), 'subtitles' => array(),
			'status' => 'Streaming', 'premiere' => $premiere, 'href' => $href, 'direct' => false );
	}
	return $out;
}

add_filter( 'render_block_core/group', function ( $html ) {
	if ( ! is_singular( 'tfbz_movie' ) ) { return $html; }
	$id = get_queried_object_id();
	$slug = wp_json_encode( get_post_field( 'post_name', $id ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	$pos = strpos( $html, 'catalogFilms[' . $slug . '] = ' );
	if ( false === $pos ) { return $html; }
	$providers = tbz_ott_providers_for( $id );
	if ( ! $providers ) { return $html; }
	$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
	$head = substr( $html, 0, $pos );
	$tail = substr( $html, $pos );
	$tail = preg_replace( '/"providers":\[\]/', str_replace( array( '\\', '$' ), array( '\\\\', '\$' ), '"providers":' . wp_json_encode( $providers, $flags ) ), $tail, 1 );
	$credit = wp_json_encode( array( 'Streaming availability in India: JustWatch, via TMDB', 'https://www.justwatch.com/in' ), $flags );
	$tail = preg_replace( '/"detailSources":\[/', '"detailSources":[' . str_replace( array( '\\', '$' ), array( '\\\\', '\$' ), $credit ) . ( false === strpos( $tail, '"detailSources":[]' ) ? ',' : '' ), $tail, 1 );
	return $head . $tail;
}, 32 );

/* Batch runner for the Central Catalog's own streaming importer (normally admin-only). */
function tbz_ott_run( $cursor, $n, $apply ) {
	$file = WP_PLUGIN_DIR . '/tfbz-central-catalog/streaming-backfill.php';
	if ( ! function_exists( 'tfbz_ott_backfill_plan' ) && file_exists( $file ) ) { require_once $file; }
	foreach ( array( 'tfbz_ott_backfill_plan', 'tfbz_ott_backfill_apply', 'tfbz_catalog_tmdb', 'tfbz_tmdb_audience_observation', 'tfbz_catalog_official_trailer', 'tfbz_discovery_day', 'tfbz_catalog_lock' ) as $fn ) {
		if ( ! function_exists( $fn ) ) { return array( 'error' => 'missing ' . $fn ); }
	}
	global $wpdb;
	$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type='tfbz_movie' AND post_status='publish' AND post_password='' AND ID > %d ORDER BY ID ASC LIMIT %d", $cursor, $n ) ) );
	$groups = array( 'movie' => array(), 'tv' => array() );
	$skipped = 0;
	foreach ( $ids as $id ) {
		if ( ! tfbz_catalog_external_id( $id ) ) { $skipped++; continue; }
		$groups[ tfbz_catalog_kind( $id ) ][] = $id;
	}
	$res = array( 'scanned' => count( $ids ), 'no_tmdb_id' => $skipped, 'changes' => 0, 'applied' => 0, 'failed' => array(), 'with_streaming' => 0, 'platforms' => array() );
	foreach ( $groups as $kind => $g ) {
		if ( ! $g ) { continue; }
		$plan = tfbz_ott_backfill_plan( $kind, 1, count( $g ), $g );
		$res['changes'] += count( $plan['changes'] );
		foreach ( $plan['failed_ids'] as $f ) { $res['failed'][ $f ] = 'tmdb_failed'; }
		foreach ( $plan['source_errors'] as $f => $e ) { $res['failed'][ $f ] = $e; }
		foreach ( $plan['verified_platforms'] as $pid => $pl ) {
			if ( $pl ) { $res['with_streaming']++; }
			foreach ( $pl as $k ) { $res['platforms'][ $k ] = ( $res['platforms'][ $k ] ?? 0 ) + 1; }
		}
		if ( $apply && $plan['changes'] ) {
			$a = tfbz_ott_backfill_apply( $plan );
			$res['applied'] += count( $a['applied_ids'] );
			foreach ( $a['failed_ids'] as $f => $e ) { $res['failed'][ $f ] = $e; }
		}
	}
	$res['next'] = $ids ? end( $ids ) : 0;
	$res['done'] = count( $ids ) < $n;
	return $res;
}


/* Daily streaming re-check: every day ~03:15 IST, re-run the catalog's own importer over all films, 30 per minute. */
define( 'TBZ_OTT_WEEKLY', 'tbzott_daily' );
define( 'TBZ_OTT_TICK', 'tbzott_tick' );
add_filter( 'cron_schedules', function ( $s ) {
	$s['tbzott_minute'] = array( 'interval' => 60, 'display' => 'Every minute (TBZ streaming)' );
	return $s;
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( TBZ_OTT_WEEKLY ) ) {
		$tz = new DateTimeZone( 'Asia/Kolkata' );
		$next = new DateTimeImmutable( 'today 03:15', $tz );
		if ( $next->getTimestamp() < time() ) { $next = $next->modify( '+1 day' ); }
		wp_schedule_event( $next->getTimestamp(), 'daily', TBZ_OTT_WEEKLY );
	}
	if ( wp_next_scheduled( 'tbzott_weekly' ) ) { wp_clear_scheduled_hook( 'tbzott_weekly' );
	}
} );
function tbz_ott_weekly_start() {
	update_option( 'tbzott_state', array( 'cursor' => 0, 'started' => time(), 'running' => true, 'totals' => array(), 'failed' => 0 ), false );
	if ( ! wp_next_scheduled( TBZ_OTT_TICK ) ) { wp_schedule_event( time() + 30, 'tbzott_minute', TBZ_OTT_TICK ); }
}
add_action( TBZ_OTT_WEEKLY, 'tbz_ott_weekly_start' );
add_action( TBZ_OTT_TICK, function () {
	$st = get_option( 'tbzott_state', array() );
	if ( empty( $st['running'] ) ) { wp_clear_scheduled_hook( TBZ_OTT_TICK ); return; }
	if ( get_transient( 'tbzott_lock' ) ) { return; }
	set_transient( 'tbzott_lock', 1, 170 );
	$r = tbz_ott_run( (int) $st['cursor'], 30, true );
	delete_transient( 'tbzott_lock' );
	if ( isset( $r['error'] ) ) { $st['running'] = false; $st['error'] = $r['error']; update_option( 'tbzott_state', $st, false ); wp_clear_scheduled_hook( TBZ_OTT_TICK ); return; }
	foreach ( array( 'scanned', 'no_tmdb_id', 'changes', 'applied', 'with_streaming' ) as $k ) { $st['totals'][ $k ] = ( $st['totals'][ $k ] ?? 0 ) + $r[ $k ]; }
	$st['failed'] += count( $r['failed'] );
	$st['cursor'] = $r['next'];
	if ( $r['done'] ) {
		$st['running'] = false; $st['finished'] = time();
		update_option( 'tbzott_last', $st, false );
		wp_clear_scheduled_hook( TBZ_OTT_TICK );
	}
	update_option( 'tbzott_state', $st, false );
} );


/* ---------- Second-pass matcher: different spellings / subtitles, with language, year and people checks ---------- */
function tbz_m2_words( string $t ): array {
	$t = strtolower( remove_accents( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) ) );
	$w = preg_split( '/[^a-z0-9]+/', $t, -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_diff( $w, array( 'the', 'a', 'an', 'part', '1', 'i' ) ) );
}
function tbz_m2_title_score( string $site, string $tm ): float {
	$a = tbz_art_norm( $site ); $b = tbz_art_norm( $tm );
	if ( ! $a || ! $b ) { return 0; }
	if ( $a === $b ) { return 1; }
	$wa = tbz_m2_words( $site ); $wb = tbz_m2_words( $tm );
	if ( $wa && $wb && implode( '', $wa ) === implode( '', $wb ) ) { return 0.97; }
	if ( $wa && ! array_diff( $wa, $wb ) && strlen( $a ) >= 4 ) { return 0.9; } // every site word appears in TMDB title (subtitle added)
	if ( $wb && ! array_diff( $wb, $wa ) && strlen( $b ) >= 4 ) { return 0.88; }
	similar_text( $a, $b, $pct );
	return $pct / 100;
}
function tbz_m2_site_people( int $id ): array {
	$out = array();
	$credits = json_decode( (string) get_post_meta( $id, 'tfbz_credits', true ), true );
	foreach ( is_array( $credits ) ? $credits : array() as $c ) {
		$pid = (int) ( $c['person_id'] ?? 0 );
		if ( $pid ) { $out[] = tbz_art_norm( get_the_title( $pid ) ); }
	}
	foreach ( array( 'tfbz_director', 'director', 'tfbz_cast' ) as $k ) {
		foreach ( preg_split( '/[,;|]+/', (string) get_post_meta( $id, $k, true ), -1, PREG_SPLIT_NO_EMPTY ) as $n ) { $out[] = tbz_art_norm( $n ); }
	}
	return array_values( array_unique( array_filter( $out, static fn( $x ) => strlen( $x ) >= 5 ) ) );
}
function tbz_m2_one( WP_Post $p, string $token ): array {
	$title = trim( preg_replace( '/\s*\(\d{4}\)\s*$/u', '', html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) );
	$year = tbz_art_film_year( $p );
	if ( ! $title || ! $year ) { return array( 'result' => 'no_title_or_year' ); }
	$lang = function_exists( 'tfbz_catalog_language_code' ) ? (string) tfbz_catalog_language_code( $p->ID ) : '';
	$lang = $lang ?: 'te';
	$queries = array_unique( array_filter( array(
		$title,
		trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $title ) ),
		trim( preg_split( '/\s*[:\x{2013}\x{2014}]\s*|\s+-\s+/u', $title )[0] ),
	) ) );
	$cands = array();
	foreach ( $queries as $q ) {
		$r = tfbz_tmdb_request( $token, 'search/movie', array( 'query' => $q, 'include_adult' => 'false' ) );
		if ( is_string( $r ) ) { return array( 'result' => 'tmdb_' . $r ); }
		foreach ( $r['results'] ?? array() as $m ) {
			$y = (int) substr( (string) ( $m['release_date'] ?? '' ), 0, 4 );
			if ( ! $y || abs( $y - $year ) > 1 || $lang !== ( $m['original_language'] ?? '' ) ) { continue; }
			$score = max( tbz_m2_title_score( $title, (string) ( $m['title'] ?? '' ) ), tbz_m2_title_score( $title, (string) ( $m['original_title'] ?? '' ) ) );
			if ( $score >= 0.75 ) { $m['_score'] = $score; $m['_y'] = $y; $cands[ (int) $m['id'] ] = $m; }
		}
	}
	$people = tbz_m2_site_people( $p->ID );
	$cross = false;
	if ( ! $cands && $people ) {
		foreach ( $queries as $q ) {
			$r = tfbz_tmdb_request( $token, 'search/movie', array( 'query' => $q, 'include_adult' => 'false' ) );
			if ( is_string( $r ) ) { return array( 'result' => 'tmdb_' . $r ); }
			foreach ( $r['results'] ?? array() as $m ) {
				$y = (int) substr( (string) ( $m['release_date'] ?? '' ), 0, 4 );
				if ( ! $y || abs( $y - $year ) > 1 || ! in_array( $m['original_language'] ?? '', array( 'te', 'ta', 'hi', 'ml', 'kn' ), true ) ) { continue; }
				$score = max( tbz_m2_title_score( $title, (string) ( $m['title'] ?? '' ) ), tbz_m2_title_score( $title, (string) ( $m['original_title'] ?? '' ) ) );
				if ( $score >= 0.88 ) { $m['_score'] = $score; $m['_y'] = $y; $cands[ (int) $m['id'] ] = $m; }
			}
		}
		$cross = true;
	}
	if ( ! $cands ) { return array( 'result' => 'no_match' ); }
	foreach ( $cands as $cid => &$m ) {
		$m['_people'] = 0;
		if ( $people ) {
			$c = tfbz_tmdb_request( $token, "movie/$cid/credits", array() );
			if ( is_array( $c ) ) {
				$names = array();
				foreach ( array_slice( $c['cast'] ?? array(), 0, 15 ) as $x ) { $names[] = tbz_art_norm( (string) $x['name'] ); }
				foreach ( $c['crew'] ?? array() as $x ) { if ( in_array( $x['job'] ?? '', array( 'Director', 'Producer', 'Original Music Composer' ), true ) ) { $names[] = tbz_art_norm( (string) $x['name'] ); } }
				$m['_people'] = count( array_intersect( $people, $names ) );
			}
		}
	}
	unset( $m );
	$withPeople = array_filter( $cands, static fn( $m ) => $m['_people'] > 0 );
	$pick = null; $why = '';
	if ( 1 === count( $withPeople ) ) {
		$pick = reset( $withPeople ); $why = $cross ? 'people (listed under ' . $pick['original_language'] . ')' : 'people';
	} elseif ( $cross ) {
		$pick = null;
	} elseif ( 1 === count( $cands ) ) {
		$m = reset( $cands );
		if ( ! $people && $m['_score'] >= 0.88 && $m['_y'] === $year ) { $pick = $m; $why = 'title+year'; }
		elseif ( $people && $m['_score'] >= 0.97 && $m['_y'] === $year ) { $pick = $m; $why = 'title+year (people differ)'; }
	}
	$sum = array_map( static fn( $m ) => array( (int) $m['id'], (string) $m['title'], (string) $m['release_date'], round( $m['_score'], 2 ), $m['_people'] ), array_values( $cands ) );
	if ( ! $pick ) { return array( 'result' => count( $cands ) > 1 ? 'ambiguous' : 'review', 'cands' => $sum, 'site_people' => count( $people ) ); }
	$used = tbz_art_id_in_use( (int) $pick['id'] );
	if ( $used && $used !== $p->ID ) { return array( 'result' => 'tmdb_id_used_by_' . $used, 'cands' => $sum ); }
	return array( 'result' => 'match', 'why' => $why, 'tmdb' => (int) $pick['id'], 'tmdb_title' => (string) $pick['title'], 'date' => (string) $pick['release_date'], 'score' => round( $pick['_score'], 2 ), 'people' => $pick['_people'] );
}
function tbz_m2_batch( int $max, bool $apply, array $skip ): array {
	if ( get_transient( 'tbzart_m2lock' ) ) { return array( 'locked' => true ); }
	set_transient( 'tbzart_m2lock', 1, 120 );
	$token = (string) get_option( 'tfbz_tmdb_read_token', '' );
	$key = $apply ? 'apply' : 'dry';
	$all = get_option( 'tbzart_m2_state', array() );
	$st = wp_parse_args( $all[ $key ] ?? array(), array( 'queue' => null, 'pos' => 0, 'counts' => array(), 'rows' => array() ) );
	if ( null === $st['queue'] ) {
		$q = array();
		foreach ( get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) ) as $id ) {
			if ( ! tbz_art_tmdb_id( $id )[0] && 'tv' !== get_post_meta( $id, 'media_type', true ) ) { $q[] = $id; }
		}
		$st['queue'] = $q;
	}
	$start = time();
	while ( $st['pos'] < count( $st['queue'] ) && $max-- > 0 && time() - $start < 40 ) {
		$id = (int) $st['queue'][ $st['pos'] ];
		$p = get_post( $id );
		$r = $p ? tbz_m2_one( $p, $token ) : array( 'result' => 'gone' );
		if ( 'tmdb_rate_limited' === $r['result'] ) { break; }
		$force = array( 2013 => 811945, 1383 => 1196322 );
		if ( isset( $force[ $id ] ) && in_array( $force[ $id ], array_column( $r['cands'] ?? array(), 0 ), true ) && ! tbz_art_id_in_use( $force[ $id ] ) ) {
			foreach ( $r['cands'] as $c ) { if ( $c[0] === $force[ $id ] ) { $r = array( 'result' => 'match', 'why' => 'checked by hand', 'tmdb' => $c[0], 'tmdb_title' => $c[1], 'date' => $c[2], 'score' => $c[3], 'people' => $c[4] ); } }
		}
		if ( 'match' === $r['result'] && ( in_array( $id, array( 1123, 1181, 1358, 1434, 1739, 1678, 1934 ), true ) || in_array( $id, $skip, true ) ) ) { $r['result'] = 'held_for_review'; }
		if ( $apply && 'match' === $r['result'] ) {
			update_post_meta( $id, '_tfbz_tmdb_movie_id', $r['tmdb'] );
			update_post_meta( $id, '_tbzart_match_evidence', 'Second pass: ' . $r['why'] . ' (' . $r['tmdb_title'] . ', ' . $r['date'] . ', title score ' . $r['score'] . ')' );
			$r['art'] = tbz_art_one( $p, $token );
		}
		$st['counts'][ $r['result'] ] = ( $st['counts'][ $r['result'] ] ?? 0 ) + 1;
		$st['rows'][] = array( $id, $p ? $p->post_title : '', $r );
		$st['pos']++;
	}
	$st['done'] = $st['pos'] >= count( $st['queue'] );
	$all[ $key ] = $st;
	update_option( 'tbzart_m2_state', $all, false );
	delete_transient( 'tbzart_m2lock' );
	return array( 'pos' => $st['pos'], 'total' => count( $st['queue'] ), 'counts' => $st['counts'], 'done' => $st['done'] );
}


/* ---------- Duplicate film pages: merged pages become drafts and their address 301-redirects to the kept page ---------- */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) { return; }
	$map = get_option( 'tbz_merge_map', array() );
	if ( ! $map ) { return; }
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '~^movies/([^/]+)$~', $path, $m ) || empty( $map[ $m[1] ] ) ) { return; }
	$to = get_permalink( (int) $map[ $m[1] ] );
	if ( $to && 'publish' === get_post_status( (int) $map[ $m[1] ] ) ) { wp_safe_redirect( $to, 301, 'TFIBuzzZone' ); exit; }
}, 1 );
function tbz_merge_pairs( array $pairs, bool $apply ): array {
	$map = get_option( 'tbz_merge_map', array() );
	$out = array();
	foreach ( $pairs as list( $old, $keep ) ) {
		$o = get_post( $old ); $k = get_post( $keep );
		$row = array( 'old' => $old, 'keep' => $keep );
		if ( ! $o || ! $k || 'tfbz_movie' !== $o->post_type || 'tfbz_movie' !== $k->post_type ) { $out[] = $row + array( 'result' => 'missing' ); continue; }
		if ( 'publish' !== $k->post_status ) { $out[] = $row + array( 'result' => 'keep_not_published' ); continue; }
		if ( 'publish' !== $o->post_status ) { $out[] = $row + array( 'result' => 'already_' . $o->post_status ); continue; }
		$row += array( 'old_title' => $o->post_title, 'keep_title' => $k->post_title, 'old_slug' => $o->post_name, 'keep_url' => get_permalink( $keep ) );
		$copied = array();
		if ( ! has_post_thumbnail( $keep ) && has_post_thumbnail( $old ) ) { $copied[] = 'poster'; }
		if ( '' === trim( $k->post_excerpt ) && '' !== trim( $o->post_excerpt ) ) { $copied[] = 'excerpt'; }
		$row['copy'] = $copied;
		if ( $apply ) {
			if ( in_array( 'poster', $copied, true ) ) {
				set_post_thumbnail( $keep, get_post_thumbnail_id( $old ) );
				if ( ! get_post_meta( $keep, 'tfbz_poster_url', true ) ) { update_post_meta( $keep, 'tfbz_poster_url', get_post_meta( $old, 'tfbz_poster_url', true ) ); }
			}
			if ( in_array( 'excerpt', $copied, true ) ) { wp_update_post( array( 'ID' => $keep, 'post_excerpt' => $o->post_excerpt ) ); }
			update_post_meta( $old, '_tbz_merged_into', $keep );
			$map[ $o->post_name ] = $keep;
			update_option( 'tbz_merge_map', $map, false );
			$u = wp_update_post( array( 'ID' => $old, 'post_status' => 'draft' ), true );
			$row['result'] = is_wp_error( $u ) ? 'draft_failed' : 'merged';
			clean_post_cache( $keep );
		} else {
			$row['result'] = 'ready';
		}
		$out[] = $row;
	}
	return $out;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tbzart/v1', '/merge', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) {
			$pairs = array();
			foreach ( explode( ',', (string) $r->get_param( 'pairs' ) ) as $pp ) { $x = array_map( 'intval', explode( ':', $pp ) ); if ( 2 === count( $x ) && $x[0] && $x[1] ) { $pairs[] = $x; } }
			return tbz_merge_pairs( $pairs, '1' === (string) $r->get_param( 'apply' ) ); } ) );
	register_rest_route( 'tbzart/v1', '/match2', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { @set_time_limit( 120 );
			$skip = array_map( 'intval', array_filter( explode( ',', (string) $r->get_param( 'skip' ) ) ) );
			if ( '1' === (string) $r->get_param( 'reset' ) ) { $all = get_option( 'tbzart_m2_state', array() ); unset( $all[ '1' === (string) $r->get_param( 'apply' ) ? 'apply' : 'dry' ] ); update_option( 'tbzart_m2_state', $all, false ); return array( 'reset' => true ); }
			return tbz_m2_batch( max( 1, min( 40, (int) ( $r->get_param( 'n' ) ?: 15 ) ) ), '1' === (string) $r->get_param( 'apply' ), $skip ); } ) );
	register_rest_route( 'tbzart/v1', '/match2rows', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { $all = get_option( 'tbzart_m2_state', array() ); return $all[ '1' === (string) $r->get_param( 'apply' ) ? 'apply' : 'dry' ]['rows'] ?? array(); } ) );
	register_rest_route( 'tbzart/v1', '/ottweekly', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) {
			if ( '1' === (string) $r->get_param( 'start' ) ) { tbz_ott_weekly_start(); }
			return array( 'next_daily' => wp_next_scheduled( TBZ_OTT_WEEKLY ) ? wp_date( 'D j M Y H:i T', wp_next_scheduled( TBZ_OTT_WEEKLY ), new DateTimeZone( 'Asia/Kolkata' ) ) : null,
				'tick_scheduled' => (bool) wp_next_scheduled( TBZ_OTT_TICK ), 'state' => get_option( 'tbzott_state' ), 'last' => get_option( 'tbzott_last' ) );
		} ) );
	register_rest_route( 'tbzart/v1', '/ott', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { @set_time_limit( 120 ); return tbz_ott_run( (int) $r->get_param( 'cursor' ), max( 1, min( 40, (int) ( $r->get_param( 'n' ) ?: 20 ) ) ), '1' === (string) $r->get_param( 'apply' ) ); } ) );
	register_rest_route( 'tbzart/v1', '/status', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function () { $s = get_option( TBZ_ART_STATE, array() ); $s['next_run'] = wp_next_scheduled( TBZ_ART_HOOK ); return $s; } ) );
	register_rest_route( 'tbzart/v1', '/start', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function () { $s = get_option( TBZ_ART_STATE, array() ); $s['started'] = true; update_option( TBZ_ART_STATE, $s, false ); return $s; } ) );
	register_rest_route( 'tbzart/v1', '/match', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { return tbz_art_match_batch( max( 1, min( 25, (int) $r->get_param( 'n' ) ?: 10 ) ), '1' === (string) $r->get_param( 'apply' ) ); } ) );
	register_rest_route( 'tbzart/v1', '/matchrows', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { $a = get_option( TBZ_MATCH_STATE, array() ); return $a[ '1' === (string) $r->get_param( 'apply' ) ? 'apply' : 'dry' ]['rows'] ?? array(); } ) );
	register_rest_route( 'tbzart/v1', '/layout', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) {
			$k = 'tfbz_existing_catalog_kalki_layout';
			$before = get_option( $k, '(unset)' );
			$set = (string) $r->get_param( 'set' );
			if ( in_array( $set, array( 'yes', 'no' ), true ) ) {
				if ( false === get_option( 'tbzart_layout_before' ) ) { update_option( 'tbzart_layout_before', (string) $before, false ); }
				update_option( $k, $set, false );
				if ( function_exists( 'wpcom_vip_purge_edge_cache_for_url' ) ) { /* no-op */ }
			}
			return array( 'before' => $before, 'now' => get_option( $k, '(unset)' ), 'original' => get_option( 'tbzart_layout_before', '(not recorded)' ) );
		} ) );
	register_rest_route( 'tbzart/v1', '/polish', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { $v = (string) $r->get_param( 'set' ); if ( in_array( $v, array( 'on', 'off' ), true ) ) { update_option( 'tbzart_polish', $v, false ); } return array( 'polish' => get_option( 'tbzart_polish', 'on' ) ); } ) );
	register_rest_route( 'tbzart/v1', '/run', array( 'methods' => 'GET', 'permission_callback' => 'tbz_art_ok',
		'callback' => function ( $r ) { return tbz_art_batch( max( 1, min( 15, (int) $r->get_param( 'n' ) ?: 5 ) ) ); } ) );
} );
