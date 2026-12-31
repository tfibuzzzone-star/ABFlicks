<?php // The feed for the iPhone app. Run with the test site on: php tests/app.php
$_SERVER['HTTP_HOST'] = '127.0.0.1:8090'; $R = dirname( __DIR__ ); $B = 'http://127.0.0.1:8090'; $bad = 0; $key = trim( (string) @file_get_contents( "$R/.local/key" ) );
$t = function ( $n, $ok, $x = '' ) use ( &$bad ) { $bad |= ! $ok; echo $ok ? 'ok   ' : 'FAIL ', $n, $ok ? '' : " $x", "\n"; };
$get = function ( $u, $m = 'GET' ) use ( $B ) { $h = @file_get_contents( $B . $u, false, stream_context_create( array( 'http' => array( 'method' => $m, 'ignore_errors' => true, 'timeout' => 30, 'follow_location' => 0 ) ) ) ); return array( (int) substr( $http_response_header[0], 9, 3 ), implode( "\n", $http_response_header ), (string) $h, json_decode( (string) $h, true ) ); };
$h = $get( '/?abflicks_app=home' ); $d = $h[3]; file_put_contents( "$R/ios/Core/Tests/CoreTests/Fixtures/home.json", $h[2] );
$t( 'home: valid answer, may be cached, kept out of search engines', 200 === $h[0] && is_array( $d ) && 1 === $d['v'] && strpos( $h[1], 'max-age=300' ) && strpos( $h[1], 'noindex' ) );
$t( 'home: every row is a plain list', ! array_filter( array( 'hero', 'cinemas', 'soon', 'streaming', 'top', 'news', 'essential' ), fn( $r ) => ! isset( $d[ $r ] ) || ! array_is_list( $d[ $r ] ) || ! $d[ $r ] ) );
$all = array_merge( ...array_values( array_filter( $d, 'is_array' ) ) );
$t( 'home: every card has a title and a link', ! array_filter( $all, fn( $c ) => '' === $c['title'] || ! preg_match( '#^https?://#', $c['link'] ) ) );
$t( 'home: ticket pages are not marked as films, film pages are', ! array_filter( $all, fn( $c ) => $c['film'] !== (bool) preg_match( '#(8090|abflicks\.com)/movies/[^/]+/$#', $c['link'] ) ) );
$t( 'home: countdown dates are today or later', ! array_filter( $d['soon'], fn( $c ) => $c['date'] < $d['today'] ) );
$f = $get( '/movies/rrr-2022/?abflicks_app=film' ); $x = $f[3]; file_put_contents( "$R/ios/Core/Tests/CoreTests/Fixtures/film.json", $f[2] );
$t( 'film: title, date, length, scores', 200 === $f[0] && 'RRR' === $x['title'] && '2022-03-25' === $x['date'] && 182 === $x['runtime'] && 3.42 === $x['scores'][0]['value'] );
$t( 'film: where to watch goes to the service', $x['watch'] && ! array_filter( $x['watch'], fn( $w ) => $w['link'] && ! preg_match( '#^https://#', $w['link'] ) ) );
$t( 'film: reviews and people', count( $x['reviews'] ) > 3 && count( $x['people'] ) > 3 );
$s = $get( '/?abflicks_app=search&q=r' ); file_put_contents( "$R/ios/Core/Tests/CoreTests/Fixtures/search.json", $s[2] );
$t( 'search: finds films, best match first', 200 === $s[0] && $s[3]['films'] && 0 === stripos( $s[3]['films'][0]['title'], 'r' ) );
require "$R/.local/wp/wp-load.php"; $made = array(); // Made for this test and removed again.
foreach ( array( 'Zqx (2020)' => '2020-01-01', 'Zqx: Behind (2025)' => '2025-01-01', 'Zqxak (2026)' => '2026-01-01', 'My Zqx (2026)' => '2026-02-01' ) as $n => $day ) { $made[] = $i = wp_insert_post( array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'post_title' => $n ) ); update_post_meta( $i, 'tfbz_original_language', 'Telugu' ); update_post_meta( $i, 'tfbz_release_date', $day ); }
$got = array_column( $get( '/?abflicks_app=search&q=zqx' )[3]['films'], 'title' ); foreach ( $made as $i ) wp_delete_post( $i, true ); delete_transient( 'abflicks_app_s2_' . md5( 'zqx' ) );
$t( 'search: exact name, then whole words, then letters, then the rest', array( 'Zqx', 'Zqx: Behind', 'Zqxak', 'My Zqx' ) === $got, implode( ' | ', $got ) );
$t( 'search: signs that mean something to a database are plain text', array() === $get( '/?abflicks_app=search&q=%25' )[3]['films'] && 200 === $get( '/?abflicks_app=search&q=' . rawurlencode( "'\" OR 1=1 --\\" ) )[0] );
$t( 'search: empty, very long and odd questions are safe', array() === $get( '/?abflicks_app=search' )[3]['films'] && 200 === $get( '/?abflicks_app=search&q=' . str_repeat( 'a', 3000 ) )[0] && array() === $get( '/?abflicks_app=search&q[]=x' )[3]['films'] );
$t( 'no film: clear "not found", never saved', 404 === $get( '/?abflicks_app=film' )[0] && 404 === ( $n = $get( '/movies/no-such-film/?abflicks_app=film' ) )[0] && strpos( $n[1], 'no-store' ) );
$t( 'other values and other methods get the normal site', null === $get( '/?abflicks_app=x' )[3] && null === $get( '/?abflicks_app=home', 'POST' )[3] );
$t( 'nothing private, no film database links', ! preg_match( '#themoviedb|tmdb\.org#i', $h[2] . $f[2] . $s[2] ) && ( '' === $key || false === strpos( $h[2] . $f[2] . $s[2], $key ) ) );
$t( 'normal pages are unchanged', false !== strpos( $get( '/' )[2], '<body class="nx' ) && false !== strpos( $get( '/movies/rrr-2022/' )[2], '<body class="fp' ) );
exit( $bad );
