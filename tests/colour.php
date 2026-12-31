<?php // Film colours: strong but always readable, and safe with bad pictures. Run: php tests/colour.php
define( 'ABSPATH', 'x' );
$R = dirname( __DIR__ ); require "$R/website/plugins/abflicks-home/inc/colour.php";
$fail = 0; $t = function ( $n, $ok, $x = '' ) use ( &$fail ) { $fail |= ! $ok; echo $ok ? 'ok   ' : 'FAIL ', $n, ' ', $x, "\n"; };
$lum = fn( $c ) => array_sum( array_map( fn( $v, $k ) => $k * ( ( $v /= 255 ) <= .04045 ? $v / 12.92 : ( ( $v + .055 ) / 1.055 ) ** 2.4 ), $c, array( .2126, .7152, .0722 ) ) );
$con = fn( $a, $b ) => ( max( $lum( $a ), $lum( $b ) ) + .05 ) / ( min( $lum( $a ), $lum( $b ) ) + .05 );
$img = function ( $r, $g, $b ) { $i = imagecreatetruecolor( 60, 90 ); imagefill( $i, 0, 0, imagecolorallocate( $i, $r, $g, $b ) ); ob_start(); imagepng( $i ); return ob_get_clean(); };
$hue = fn( $s ) => abflicks_colour_lch( ...explode( ',', $s ) )[2];
// Text sits on the page shade, or on the glow, which is never more than half strength over that shade (.48 in film.css, .4 in next.css).
$low = 99; $lows = 99;
$try = function ( $bytes ) use ( &$low, &$lows, $con ) { $c = explode( ',', abflicks_colour_tint( $bytes ) ); $low = min( $low, $con( array_map( fn( $v ) => $v * ( .5 + .5 * .42 ), $c ), array( 217, 213, 208 ) ) ); $lows = min( $lows, $con( array_map( fn( $v ) => $v * .42, $c ), array( 170, 166, 161 ) ) ); };
foreach ( array( 0, 60, 130, 200, 255 ) as $r ) foreach ( array( 0, 60, 130, 200, 255 ) as $g ) foreach ( array( 0, 60, 130, 200, 255 ) as $b ) $try( $img( $r, $g, $b ) );
$t( 'main text readable on the glow, 125 colours (4.5 or more)', $low >= 4.5, round( $low, 2 ) );
$t( 'grey text readable on the page shade (4.5 or more)', $lows >= 4.5, round( $lows, 2 ) );
$t( 'red poster gives red', ( $h = $hue( abflicks_colour_pick( $img( 200, 30, 30 ) ) ) ) < 40 || $h > 345, round( $h ) );
$t( 'sea green poster gives green', abs( $hue( abflicks_colour_pick( $img( 40, 150, 130 ) ) ) - 178 ) < 20 );
$t( 'blue poster gives blue', abs( $hue( abflicks_colour_pick( $img( 30, 60, 190 ) ) ) - 265 ) < 20 );
$t( 'gold does not turn olive', $hue( abflicks_colour_pick( $img( 200, 160, 30 ) ) ) < 82 );
$p = explode( ',', abflicks_colour_pick( $img( 120, 120, 120 ) ) ); $t( 'grey poster stays neutral', max( $p ) - min( $p ) < 8, implode( ',', $p ) );
foreach ( array( 'empty' => '', 'not a picture' => '<html>404</html>', 'cut short' => substr( $img( 200, 30, 30 ), 0, 40 ) ) as $n => $b ) $t( "$n: no colour, no error", '' === abflicks_colour_tint( $b ) );
$s = file_get_contents( "$R/website/plugins/abflicks-home/inc/next-template.php" );
foreach ( array( 'varanasi', 'kalki', 'pushpa', 'salaar' ) as $h ) { $f = glob( "$R/website/plugins/abflicks-home/assets/{,*/}hero-$h.webp", GLOB_BRACE )[0]; $c = abflicks_colour_tint( file_get_contents( $f ) ); if ( in_array( '--write', $argv, true ) ) $s = preg_replace( "/('$h' => ')\\d+,\\d+,\\d+'/", "\${1}$c'", $s ); $t( "slide $h matches its picture", false !== strpos( $s, "'$h' => '$c'" ), $c ); }
if ( in_array( '--write', $argv, true ) ) file_put_contents( "$R/website/plugins/abflicks-home/inc/next-template.php", $s );
exit( $fail );
