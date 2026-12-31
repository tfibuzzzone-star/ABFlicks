<?php
// The app icon (Silver Horizon), drawn by design/brand/make.py. The tab sizes have a thicker curve.
defined( 'ABSPATH' ) || exit;

function abflicks_icon( $size ) {
	$size = (int) $size;
	$file = $size <= 64 ? 'tab-32' : ( 180 === $size ? 'home-180' : ( $size <= 192 ? 'tab-192' : 'home-512' ) );
	return ABFLICKS_HOME_URL . "assets/icon/$file.png?v=2"; // Raise v when the pictures change.
}

// Late, so it wins over the icon set by the ABFlicks Mobile plugin.
add_filter( 'get_site_icon_url', function ( $url, $size = 512 ) {
	return abflicks_icon( $size );
}, 9999, 2 );

function abflicks_icon_links() {
	foreach ( array( 32, 192 ) as $s ) {
		echo '<link rel="icon" type="image/png" sizes="' . (int) $s . 'x' . (int) $s . '" href="' . esc_url( abflicks_icon( $s ) ) . '">';
	}
	echo '<link rel="apple-touch-icon" href="' . esc_url( abflicks_icon( 180 ) ) . '">' . "\n";
}
