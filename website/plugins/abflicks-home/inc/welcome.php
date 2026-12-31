<?php
// The welcome screen over the homepage, once for each new visitor. It waits in a template, so its pictures load only when it is shown.
// To see it again, add &welcome=1 to the private link. People arriving from a search page, and search engines, go straight to the homepage.
defined( 'ABSPATH' ) || exit;

function abflicks_welcome( $pass, $home, $always = false ) {
	$up    = 'https://i0.wp.com/abflicks.com/wp-content/uploads/';
	$front = array( '2026/11/thandel-2025-poster.jpg', '2026/11/mahanati-2018-poster.jpg', '2026/11/rrr-2022-poster.jpg', '2026/11/pushpa-the-rise-2021-poster.jpg', '2026/11/sita-ramam-2022-poster.jpg' );
	$back  = array( '2026/11/rangasthalam-2018-poster.jpg', '2026/11/jersey-2019-poster.jpg', '2026/11/dasara-2023-poster.jpg', '2026/11/hi-nanna-2023-poster.jpg', '2026/12/mysaa-2026-poster.jpg', '2026/12/reality-2026-poster.jpg', '2026/12/dark-chocolate-2026-poster.jpg', '2026/12/happy-journey-2026-poster.jpg' );
	$pic   = function ( $f, $w ) use ( $up ) {
		return '<img src="' . esc_url( "$up$f?w=$w&quality=75&ssl=1" ) . '" alt="" decoding="async">';
	};
	?>
<template id="hello-t"><div id="hello" role="dialog" aria-modal="true" aria-label="Welcome to ABFlicks"><div class="ht"><div class="hw"><?php
	foreach ( array_merge( $back, array_reverse( $back ) ) as $f ) {
		echo $pic( $f, 240 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	?></div><div class="hf"><?php
	foreach ( $front as $f ) {
		echo $pic( $f, 480 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	?></div></div>
<div class="hm"><p class="logo"><?php echo abflicks_logo( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?><span class="vh">ABFlicks</span></p><h2>Telugu cinema lives here</h2><p>In cinemas, on OTT, box office, reviews and news. All in one place.</p></div>
<div class="ha"><a class="hgo" href="<?php echo esc_url( add_query_arg( $pass, $home ) ); ?>">Start exploring</a><a class="hsee" href="<?php echo esc_url( add_query_arg( $pass, $home ) ); ?>#ott">See what’s streaming now</a></div></div>
</template>
<script<?php echo $always ? ' data-always' : ''; ?>>{const s=document.currentScript,r=document.documentElement;let show='always'in s.dataset;
if(!show)try{show=!localStorage.getItem('abf_hello')&&!/bot|crawl|spider|slurp|lighthouse/i.test(navigator.userAgent)&&!location.hash&&!/(^|\.)(google|bing|duckduckgo|yahoo|ecosia|yandex)\./.test(document.referrer?new URL(document.referrer).hostname:'');localStorage.setItem('abf_hello','1')}catch(e){show=false}
if(show){document.body.append(document.getElementById('hello-t').content.cloneNode(true));const h=document.getElementById('hello'),others=()=>[...document.body.children].filter(e=>e!=h&&!/^(SCRIPT|TEMPLATE)$/.test(e.tagName));let gone=false;r.style.overflow='hidden';
const lock=()=>{if(!gone){others().forEach(e=>e.inert=true);h.querySelector('.hgo').focus({preventScroll:true,focusVisible:false})}};document.addEventListener('DOMContentLoaded',lock);
const go=e=>{if(gone)return;if(e)e.preventDefault();gone=true;const to=e&&e.currentTarget.classList.contains('hsee')&&document.getElementById('ott');others().forEach(x=>x.inert=false);r.style.overflow='';if(/[?&]welcome=/.test(location.search))history.replaceState(null,'',h.querySelector('.hgo').href);if(to)to.scrollIntoView({behavior:'instant'});
h.classList.add('bye');matchMedia('(prefers-reduced-motion:reduce)').matches?h.remove():setTimeout(()=>h.remove(),520);const f=to||document.querySelector('header .logo');if(f){f.setAttribute('tabindex','-1');f.focus({preventScroll:true})}};
h.querySelectorAll('a').forEach(a=>a.addEventListener('click',go));addEventListener('keydown',e=>{if('Escape'==e.key)go()})}}</script>
	<?php
}
