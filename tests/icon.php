<?php // The app icon. Run with the test site on: php tests/icon.php
$bad = 0; $t = function ( $n, $v ) use ( &$bad ) { echo $v ? 'ok    ' : 'FAIL  ', $n, "\n"; $bad |= ! $v; }; $B = 'http://127.0.0.1:8090/';
foreach ( array( 'homepage' => '', 'film page' => 'movies/rrr-2022/' ) as $n => $u ) {
	$h = file_get_contents( $B . $u );
	$t( "$n: tab icon, once", 1 === preg_match_all( '#<link rel="icon"[^>]*sizes="32x32"[^>]*/icon/tab-32\.png#', $h ) ); $t( "$n: iPhone icon, once", 1 === preg_match_all( '#rel="apple-touch-icon"[^>]*/icon/home-180\.png#', $h ) && 1 === substr_count( $h, 'apple-touch-icon' ) );
	$t( "$n: old icon gone", false === strpos( $h, 'abflicks-mobile/icon' ) );
}
$t( 'publisher logo for search engines', (bool) preg_match( '#"logo":\{[^}]*home-512\.png#', file_get_contents( $B ) ) );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8090'; require dirname( __DIR__ ) . '/.local/wp/wp-load.php'; ob_start(); wp_site_icon(); $w = ob_get_clean();
$t( 'older pages: tab and iPhone icons', false !== strpos( $w, 'tab-32.png' ) && (bool) preg_match( '#apple-touch-icon"[^>]*home-180\.png#', $w ) ); $t( 'feed icon', false !== strpos( get_site_icon_url( 32 ), 'tab-32.png' ) );
foreach ( array( 'tab-32' => 32, 'tab-192' => 192, 'home-180' => 180, 'home-512' => 512 ) as $f => $s ) { $i = getimagesize( dirname( __DIR__ ) . "/website/plugins/abflicks-home/assets/icon/$f.png" ); $t( "$f is the right size", $i[0] === $s && $i[1] === $s ); }
exit( $bad );
