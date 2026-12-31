<?php
// The new logo on older pages. Run: php tests/brand.php
define( 'ABSPATH', 'x' ); function add_filter() {} function add_action() {}
require 'website/plugins/abflicks-home/inc/logo.php'; require 'website/plugins/abflicks-home/inc/clean.php';
$bad = 0; $ok = function ( $n, $v ) use ( &$bad ) { echo $v ? 'ok    ' : 'FAIL  ', $n, "\n"; $bad |= ! $v; };
$bar = '<a class="tfbz-desktop-brand" href="/" aria-label="ABFlicks home"><svg class="tfbz-brand-mark"><path/></svg>AB<span>Flicks</span></a>'; $ph = '<a href="/" class="tfbz-brand" aria-label="ABFlicks home">AB<span>Flicks</span></a>'; $ft = '<p class="wp-block-site-title"><a href="/" rel="home">ABFlicks</a></p>'; $js = "<script>br.innerHTML='AB<span>Flicks</span>';</script>";
$in = "<body>$bar$ph$js$ft<a class=\"tfbz-brand-cta\" href=\"/x\">Read</a><p>ABFlicks news</p></body>"; $o = abflicks_brand( $in );
$ok( 'computer bar', (bool) preg_match( '#desktop-brand"[^>]*><svg class="abfl"#', $o ) ); $ok( 'phone bar', (bool) preg_match( '#"tfbz-brand"[^>]*><svg class="abfl"#', $o ) );
$ok( 'footer, with a name for screen readers', (bool) preg_match( '#site-title"><a aria-label="ABFlicks home"[^>]*><svg class="abfl abfl-big"#', $o ) ); $ok( 'side menu', false !== strpos( $o, "br.innerHTML='<svg class=\"abfl\"" ) );
$ok( 'side menu script stays whole', 0 === substr_count( abflicks_logo(), "'" ) && false === strpos( abflicks_logo(), "\n" ) ); $ok( 'button and story text untouched', false !== strpos( $o, '<a class="tfbz-brand-cta" href="/x">Read</a><p>ABFlicks news</p>' ) );
$ok( 'styles added once', 1 === substr_count( $o, 'id="abfl-css"' ) ); $ok( 'other pages untouched', '<body><p>Hi</p></body>' === abflicks_brand( '<body><p>Hi</p></body>' ) ); $ok( 'bad input returned as is', null === abflicks_brand( null ) );
exit( $bad );
