<?php // The earlier site name is shown as ABFlicks everywhere; emails, links and code keep working. Test site on: php tests/name.php
$_SERVER['HTTP_HOST'] = '127.0.0.1:8090'; $R = dirname( __DIR__ ); require "$R/.local/wp/wp-load.php"; kses_remove_filters(); $B = 'http://127.0.0.1:8090'; $bad = 0;
$t = function ( $n, $ok, $x = '' ) use ( &$bad ) { $bad |= ! $ok; echo $ok ? 'ok   ' : 'FAIL ', $n, $ok ? '' : " $x", "\n"; }; $is = fn( $n, $in, $out ) => $t( $n, $out === abflicks_name( $in ), abflicks_name( $in ) );
$is( 'text', '<p>TFIBuzzZone’s own. TFIBuzzZone. © 2026 Tfibuzzzone.</p>', '<p>ABFlicks’s own. ABFlicks. © 2026 ABFlicks.</p>' );
$is( 'capitals stay capitals', '<b>TFIBUZZZONE / RATINGS</b>', '<b>ABFLICKS / RATINGS</b>' ); $is( 'spaced name', '<b>TFI Buzz Zone</b>', '<b>ABFlicks</b>' );
$is( 'logo in two colours', '<a aria-label="TFIBuzzZone home">TFIBUZZ<span>ZONE</span></a>', '<a aria-label="ABFlicks home">AB<span>Flicks</span></a>' );
$is( 'written web address', '<a href="https://abflicks.com">tfibuzzzone.com</a>', '<a href="https://abflicks.com">abflicks.com</a>' );
foreach ( array( 'email' => '<a href="mailto:admin@tfibuzzzone.com">admin@tfibuzzzone.com</a> tfibuzzzone@gmail.com', 'social links' => '<a href="https://x.com/TFIBUZZZONE">X</a>', 'file address' => '<img src="https://i0.wp.com/tfibuzzzone.com/wp-content/a.jpg">', 'page address' => '<a href="/tfibuzzzone-desktop-homepage/">x</a>', 'what someone typed' => '<input value="tfibuzzzone">', 'code' => '<script>/tfibuzzzone/i.test(a);b="https://i0.wp.com/tfibuzzzone.com"+c;u="https://x.com/TFIBUZZZONE"</script>', 'plain page' => '<p>abc</p>' ) as $n => $h ) $is( "$n left alone", $h, $h );
$is( 'labels written by code', "<script>a='About TFIBuzzZone';b.innerHTML='TFIBUZZ<span>ZONE</span>';</script>", "<script>a='About ABFlicks';b.innerHTML='AB<span>Flicks</span>';</script>" );
$is( 'labels written by styles', '<style>.x::before{content:"TFIBUZZZONE  /  NEWSROOM"}</style>', '<style>.x::before{content:"ABFLICKS  /  NEWSROOM"}</style>' );
$i = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'TFIBuzzZone Terms', 'post_name' => 'name-test', 'post_content' => '<p>TFIBuzzZone runs this. admin@tfibuzzzone.com</p>' ) ); $h = file_get_contents( "$B/name-test/" ); wp_delete_post( $i, true );
$t( 'a real page', strpos( $h, 'ABFlicks runs this. admin@tfibuzzzone.com' ) && strpos( $h, '<title>ABFlicks Terms' ) );
exit( $bad );
