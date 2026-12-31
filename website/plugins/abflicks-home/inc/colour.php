<?php
// Picks a film's colour from its poster: the strongest colour in it, not an average of all of them, which turns brown.
// Works in OKLCH, where the same lightness looks equally light in every colour.
defined( 'ABSPATH' ) || exit;

function abflicks_colour_lch( $r, $g, $b ) {
	list( $r, $g, $b ) = array_map( function ( $v ) {
		$v /= 255;
		return $v <= .04045 ? $v / 12.92 : pow( ( $v + .055 ) / 1.055, 2.4 );
	}, array( $r, $g, $b ) );
	$l = pow( .4122214708 * $r + .5363325363 * $g + .0514459929 * $b, 1 / 3 );
	$m = pow( .2119034982 * $r + .6806995451 * $g + .1073969566 * $b, 1 / 3 );
	$s = pow( .0883024619 * $r + .2817188376 * $g + .6299787005 * $b, 1 / 3 );
	$a = 1.9779984951 * $l - 2.428592205 * $m + .4505937099 * $s;
	$q = .0259040371 * $l + .7827717662 * $m - .808675766 * $s;
	return array( .2104542553 * $l + .793617785 * $m - .0040720468 * $s, hypot( $a, $q ), fmod( rad2deg( atan2( $q, $a ) ) + 360, 360 ) );
}

function abflicks_colour_rgb( $light, $c, $h ) {
	for ( ; ; $c -= .004 ) { // Less strength until the screen can show it.
		$a = $c * cos( deg2rad( $h ) );
		$q = $c * sin( deg2rad( $h ) );
		$l = pow( $light + .3963377774 * $a + .2158037573 * $q, 3 );
		$m = pow( $light - .1055613458 * $a - .0638541728 * $q, 3 );
		$s = pow( $light - .0894841775 * $a - 1.291485548 * $q, 3 );
		$o = array( 4.0767416621 * $l - 3.3077115913 * $m + .2309699292 * $s, -1.2684380046 * $l + 2.6097574011 * $m - .3413193965 * $s, -.0041960863 * $l - .7034186147 * $m + 1.707614701 * $s );
		if ( $c <= .004 || ( min( $o ) >= -.0005 && max( $o ) <= 1 ) ) {
			break;
		}
	}
	return array_map( function ( $v ) {
		$v = max( 0, min( 1, $v ) );
		return (int) round( 255 * ( $v <= .0031308 ? 12.92 * $v : 1.055 * pow( $v, 1 / 2.4 ) - .055 ) );
	}, $o );
}

// The page shade is 42% of the tint, so the tint is worked back from it. The brighter tint is used for the glow.
function abflicks_colour_tint( $bytes ) {
	$c = abflicks_colour_pick( $bytes );
	return '' === $c ? '' : implode( ',', array_map( function ( $v ) {
		return min( 255, (int) round( $v / .42 ) );
	}, explode( ',', $c ) ) );
}

// Takes picture data, gives the dark page colour (the shade under the text) as "r,g,b", or '' if the picture cannot be read.
function abflicks_colour_pick( $bytes ) {
	$im = $bytes && function_exists( 'imagecreatefromstring' ) ? @imagecreatefromstring( $bytes ) : false; // phpcs:ignore
	if ( ! $im ) {
		return '';
	}
	$n  = 40;
	$sm = imagecreatetruecolor( $n, $n );
	imagecopyresampled( $sm, $im, 0, 0, 0, 0, $n, $n, imagesx( $im ), imagesy( $im ) );
	$bin = array_fill( 0, 36, 0 );
	$px  = array();
	$all = 0;
	for ( $i = 0; $i < $n * $n; $i++ ) {
		$c = imagecolorat( $sm, $i % $n, intdiv( $i, $n ) );
		$p = abflicks_colour_lch( $c >> 16 & 255, $c >> 8 & 255, $c & 255 );
		$all += $p[1];
		if ( $p[1] < .025 || $p[0] < .16 || $p[0] > .95 ) {
			continue; // Greys, near-black and near-white have no colour to give.
		}
		// Skin sits here in every poster, so it counts for less unless the colour is stronger than skin.
		$k    = pow( $p[1], 1.5 ) * ( $p[2] > 35 && $p[2] < 72 && $p[1] < .13 ? .45 : 1 );
		$px[] = array( $p[1], $p[2], $k );
		$bin[ (int) ( $p[2] / 10 ) % 36 ] += $k;
	}
	$best = 0;
	$top  = -1;
	foreach ( $bin as $i => $v ) {
		$v += .7 * ( $bin[ ( $i + 1 ) % 36 ] + $bin[ ( $i + 35 ) % 36 ] );
		if ( $v > $top ) {
			$top  = $v;
			$best = $i * 10 + 5;
		}
	}
	$x = 0;
	$y = 0;
	$w = 0;
	$s = 0;
	foreach ( $px as $p ) {
		if ( abs( fmod( $p[1] - $best + 540, 360 ) - 180 ) <= 18 ) {
			$x += $p[2] * cos( deg2rad( $p[1] ) );
			$y += $p[2] * sin( deg2rad( $p[1] ) );
			$s += $p[2] * $p[0];
			$w += $p[2];
		}
	}
	if ( ! $w ) {
		return implode( ',', abflicks_colour_rgb( .255, .006, 270 ) ); // A black and white poster stays neutral.
	}
	// A poster with little colour gets a quiet page. A colourful one gets a rich page.
	$c = min( .074, $s / $w * .72 ) * min( 1, .35 + $all / ( $n * $n ) / .05 );
	$h = fmod( rad2deg( atan2( $y, $x ) ) + 360, 360 );
	$h = $h > 66 && $h < 112 ? 66 + ( $h - 66 ) * .3 : $h; // Dark yellow looks olive, so golds lean warm.
	return implode( ',', abflicks_colour_rgb( .215 + .055 * min( 1, $c / .04 ), $c, $h ) );
}
