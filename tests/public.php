<?php // What visitors and search engines get. Run with the test site on: php tests/public.php
$_SERVER['HTTP_HOST'] = '127.0.0.1:8090'; $R = dirname( __DIR__ ); require "$R/.local/wp/wp-load.php"; kses_remove_filters();
$key = trim( file_get_contents( "$R/.local/key" ) ); $B = 'http://127.0.0.1:8090'; $bad = 0;
$get = function ( $u, $m = 'GET' ) use ( $B ) { $h = @file_get_contents( $B . $u, false, stream_context_create( array( 'http' => array( 'method' => $m, 'ignore_errors' => true, 'timeout' => 20, 'follow_location' => 0 ) ) ) ); return array( (string) $h, implode( "\n", $http_response_header ) ); };
$t = function ( $n, $ok, $x = '' ) use ( &$bad ) { $bad |= ! $ok; echo $ok ? 'ok   ' : 'FAIL ', $n, $ok ? '' : " $x", "\n"; };
$home = fn( $h ) => false !== strpos( $h, '<body class="nx' ); $film = fn( $h ) => false !== strpos( $h, '<body class="fp' ); $first = fn( $h ) => false !== strpos( $h, 'id="newsbox"' );
$clean = fn( $h, $r ) => ! preg_match( '/noindex|private preview|homepage preview|abflicks_home=preview|data-pass|key=/i', $h ) && ! preg_match( '/noindex|no-store|no-cache|Referrer-Policy/i', $r );
$json = function ( $h ) { preg_match_all( '#<script type="application/ld\+json">(.*?)</script>#s', $h, $m ); foreach ( $m[1] as $j ) if ( null === json_decode( $j ) ) return false; return count( $m[1] ) > 0; };
list( $h, $r ) = $get( '/' );
$t( 'visitors get the new homepage', $home( $h ) && 200 === (int) substr( $r, 9, 3 ) ); $t( 'homepage: no trace of the preview, can be cached and indexed', $clean( $h, $r ) );
$t( 'homepage: title, canonical, share picture, feed', strpos( $h, '<title>ABFlicks - Telugu cinema news' ) && strpos( $h, 'rel="canonical" href="' . $B . '/"' ) && strpos( $h, 'share.jpg' ) && strpos( $h, 'application/rss+xml' ) ); $t( 'homepage: search engine data is valid', $json( $h ) ); $t( 'homepage: one title', 1 === substr_count( $h, '<title>' ) );
$t( 'homepage: campaign links work too', $home( $get( '/?utm_source=x&fbclid=1' )[0] ) ); $t( 'homepage: other instructions keep normal behaviour', ! $home( $get( '/?s=rrr' )[0] ) && ! $home( $get( '/?x=1' )[0] ) );
list( $h, $r ) = $get( '/movies/rrr-2022/' );
$t( 'visitors get the new film page', $film( $h ) && 200 === (int) substr( $r, 9, 3 ) ); $t( 'film: no trace of the preview, can be cached and indexed', $clean( $h, $r ) );
$t( 'film: title, canonical, description', strpos( $h, '<title>RRR (2022) - ABFlicks</title>' ) && strpos( $h, 'rel="canonical" href="' . $B . '/movies/rrr-2022/"' ) && strpos( $h, 'name="description" content="In 1920s' ) ); $t( 'film: search engine data is valid', $json( $h ) && strpos( $h, '"BreadcrumbList"' ) && strpos( $h, '"Movie"' ) );
$t( 'film: links to the homepage rows exist', ( function () use ( $h, $get ) { $n = $get( '/' )[0]; preg_match_all( '~href="[^"]*8090/#([\w-]+)"~', $h, $m ); foreach ( array_unique( $m[1] ) as $a ) if ( ! strpos( $n, "id=\"$a\"" ) ) { echo "  no row: $a\n"; } return count( $m[1] ) > 3; } )() );
$t( 'film: address without the last slash is corrected, not copied', ! $film( ( $x = $get( '/movies/rrr-2022' ) )[0] ) && 301 === (int) substr( $x[1], 9, 3 ), substr( $x[1], 0, 40 ) );
$t( 'film: feed, embed, comment pages and other instructions keep normal behaviour', ! $film( $get( '/movies/rrr-2022/feed/' )[0] ) && ! $film( $get( '/movies/rrr-2022/embed/' )[0] ) && ! $film( $get( '/movies/rrr-2022/?replytocom=1' )[0] ) );
$t( 'film: a missing film is still "not found"', 404 === (int) substr( $get( '/movies/no-such-film/' )[1], 9, 3 ) ); $t( 'normal pages are untouched', ! $film( $h2 = $get( '/?p=1' )[0] ) && ! $home( $h2 ) );
$mk = fn( $a ) => wp_insert_post( $a + array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'post_content' => '<p>Secret story</p>' ) );
$p = $mk( array( 'post_title' => 'Locked', 'post_name' => 'locked-x', 'post_password' => 'zz' ) ); $q = $mk( array( 'post_title' => 'Draft', 'post_name' => 'draft-x', 'post_status' => 'draft' ) );
$t( 'locked and draft films stay hidden', ! $film( $a = $get( '/movies/locked-x/' )[0] ) && ! strpos( $a, 'Secret story' ) && ! strpos( $get( "/?post_type=tfbz_movie&p=$q" )[0], 'Secret story' ) ); wp_delete_post( $p, true ); wp_delete_post( $q, true );
$pv = $get( "/?abflicks_home=preview&key=$key" ); $t( 'private link still works and stays out of search', $home( $pv[0] ) && stripos( $pv[1], 'noindex' ) && stripos( $pv[1], 'no-store' ) ); $t( 'wrong key gives nothing special', ! $home( $get( '/?abflicks_home=preview&key=abc' )[0] ) );
update_option( 'abflicks_home_live', 'no' ); $t( 'tick box off: old homepage and old film pages return', ! $home( $a = $get( '/' )[0] ) && ! $first( $a ) && ! $film( $get( '/movies/rrr-2022/' )[0] ) ); delete_option( 'abflicks_home_live' );
$t( 'tick box on: new pages return', $home( $get( '/' )[0] ) && $film( $get( '/movies/rrr-2022/' )[0] ) );
// Break the new homepage on purpose: a wrong kind of value where the rows should be.
$s = get_option( 'abflicks_next_rows' ); $w = $s; $w['news'] = 'broken'; update_option( 'abflicks_next_rows', $w, false ); $x = $get( '/' ); $t( 'new homepage fails: the first version stands in, whole', $first( $x[0] ) && ! $home( $x[0] ) && 1 === substr_count( $x[0], '<!DOCTYPE' ) && strpos( $x[0], '</html>' ) ); update_option( 'abflicks_next_rows', $s, false );
$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%abflicks_film%'" ); update_option( 'stub_filmboom', 1 ); $x = $get( '/movies/rrr-2022/' ); $t( 'film plugin fails: no half page', ! $film( $x[0] ) && substr_count( $x[0], '<!DOCTYPE' ) < 2 ); delete_option( 'stub_filmboom' );
// Visitor count.
require_once "$R/website/plugins/abflicks-home/inc/public.php"; if ( ! class_exists( 'Jetpack_Options' ) ) { class Jetpack_Options { static function get_option( $k ) { return 258869191; } } }
ob_start(); abflicks_public_stats( 226 ); $s = ob_get_clean(); $t( 'visits are counted, once, for the right page', 1 === substr_count( $s, '"view"' ) && strpos( $s, '"post":"226"' ) && strpos( $s, 'stats.wp.com/e-' ) ); wp_set_current_user( 1 ); ob_start(); abflicks_public_stats( 226 ); $t( 'the owner is not counted', '' === ob_get_clean() );
exit( $bad );
