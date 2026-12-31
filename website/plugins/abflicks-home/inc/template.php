<?php
defined( 'ABSPATH' ) || exit;
$home = home_url( '/' );
$img  = ABFLICKS_HOME_URL . 'assets/img/';
$hero = abflicks_home_hero();

// data-* values feed Search and My List.
$abf_data = function ( $x, $img = '' ) {
	printf( ' data-l="%s" data-t="%s" data-m="%s" data-i="%s"', esc_url( $x['link'] ), esc_attr( $x['title'] ), esc_attr( $x['note'] ?? '' ), esc_url( $img ? $img : abflicks_home_img( $x['img'], 400 ) ) );
};
$abf_pic = function ( $x, $width = 400 ) {
	echo '<span class="alt" aria-hidden="true">' . esc_html( $x['title'] ) . '</span>';
	if ( $x['img'] ) {
		echo '<img src="' . esc_url( abflicks_home_img( $x['img'], $width ) ) . '" alt="" loading="lazy">';
	}
};
$abf_card = function ( $x ) use ( $abf_data, $abf_pic ) {
	echo '<a class="card film" href="' . esc_url( $x['link'] ) . '"';
	$abf_data( $x );
	echo '><span class="pic">';
	$abf_pic( $x );
	echo '</span><b>' . esc_html( $x['title'] ) . '</b><small>' . esc_html( $x['note'] ) . '</small></a>';
};
$abf_big = function ( $x ) use ( $abf_data, $abf_pic ) {
	$x['note'] = abflicks_home_day( $x['date'], 'j M Y' );
	$days      = (int) ( new DateTimeImmutable( abflicks_home_today() ) )->diff( new DateTimeImmutable( $x['date'] ) )->days;
	echo '<a class="big film" href="' . esc_url( $x['link'] ) . '"';
	$abf_data( $x );
	echo '>';
	$abf_pic( $x, 720 );
	echo '<span class="cd"><span><b>' . esc_html( $x['title'] ) . '</b><small>' . esc_html( $x['note'] ) . '</small></span>' . abflicks_days( $days ) . '</span></a>';
};
$abf_crit = function ( $x ) use ( $abf_data, $abf_pic ) {
	echo '<a class="crit film" href="' . esc_url( $x['link'] ) . '"';
	$abf_data( $x );
	echo '><span class="pic">';
	$abf_pic( $x );
	printf( '</span><span><span class="score">%s<em>/ 5</em></span><i style="--w:%d%%"></i><b>%s</b><small>%s</small></span></a>', esc_html( number_format( $x['score'], 2 ) ), (int) round( max( 0, min( 5, $x['score'] ) ) * 20 ), esc_html( $x['title'] ), esc_html( $x['note'] ) );
};
$abf_star = function ( $x ) {
	printf( '<a href="%s"><span class="f"><img src="%s" alt="" loading="lazy"></span><b>%s</b><small>%s</small></a>', esc_url( $x['link'] ), esc_url( $x['img'] ), esc_html( $x['title'] ), esc_html( $x['note'] ) );
};
$abf_news = function ( $rows ) {
	foreach ( $rows as $i => $x ) {
		echo 1 === $i ? '<div class="list">' : '';
		printf( $i ? '<a href="%1$s"><span class="p"><img src="%2$s" alt="" loading="lazy"></span><span><h3>%3$s</h3><time>%4$s</time></span></a>' : '<a class="lead" href="%1$s"><span class="p"><img src="%2$s" alt=""></span><h3>%3$s</h3><time>%4$s</time></a>', esc_url( $x['link'] ), esc_url( abflicks_home_img( $x['img'], $i ? 320 : 1000 ) ), esc_html( $x['title'] ), esc_html( $x['note'] ) );
	}
	echo count( $rows ) > 1 ? '</div>' : '';
};
$abf_slide = function ( $h, $i ) use ( $abf_data, $img, $hero ) {
	$tag = $i ? 'h2' : 'h1';
	$x   = array( 'title' => $h['t'], 'link' => home_url( $h['l'] ), 'img' => $img . 'hero-' . $h['id'] . '.webp', 'note' => $h['m'] );
	printf( '<div class="slide film" role="group" aria-label="%s" data-c="%s"', esc_attr( ( $i + 1 ) . ' of ' . count( $hero ) . ': ' . $h['t'] ), esc_attr( $h['c'] ) );
	$abf_data( $x );
	printf( '><a href="%1$s"><%2$s class="tt"><span class="tt-%3$s">%4$s</span>%5$s</%2$s></a><p>%6$s</p><div class="acts"><a class="go" href="%7$s" rel="noopener"><svg viewBox="0 0 24 24"><path d="M6 4v16l14-8z"/></svg>%8$s</a><button class="ic save" aria-pressed="false" aria-label="Save %9$s to My List"><svg class="n" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><svg class="y" viewBox="0 0 24 24"><path d="m5 13 5 5 9-11"/></svg></button></div></div>', esc_url( $x['link'] ), $tag, esc_attr( $h['id'] ), esc_html( $h['t'] ), $h['n'] ? '<small>' . esc_html( $h['n'] ) . '</small>' : '', esc_html( $h['m'] ), esc_url( 'https://www.youtube.com/watch?v=' . $h['y'] ), esc_html( $h['v'] ), esc_attr( $h['t'] ) );
};
?><!DOCTYPE html>
<html <?php language_attributes(); ?>><head><meta charset="utf-8">
<title>ABFlicks - Telugu cinema news, box office and reviews</title>
<?php
$abf_about = 'Telugu cinema news, release dates, new films on streaming, what is in cinemas now, and critic ratings.';
$abf_icon  = abflicks_icon( 512 );
$abf_share = $img . 'share.jpg';
if ( $preview ) :
	?>
<meta name="robots" content="noindex,nofollow">
<?php else : ?>
<meta name="robots" content="max-image-preview:large">
<link rel="canonical" href="<?php echo esc_url( $home ); ?>">
<?php endif; ?>
<meta name="description" content="<?php echo esc_attr( $abf_about ); ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="ABFlicks">
<meta property="og:title" content="ABFlicks">
<meta property="og:description" content="<?php echo esc_attr( $abf_about ); ?>">
<meta property="og:url" content="<?php echo esc_url( $home ); ?>">
<meta property="og:image" content="<?php echo esc_url( $abf_share ); ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Varanasi, an upcoming film by S. S. Rajamouli">
<meta name="twitter:card" content="summary_large_image">
<link rel="alternate" type="application/rss+xml" title="ABFlicks" href="<?php echo esc_url( get_feed_link() ); ?>">
<?php abflicks_icon_links(); ?>
<meta name="apple-mobile-web-app-title" content="ABFlicks">
<script type="application/ld+json"><?php
echo wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array(
	array( '@type' => 'Organization', '@id' => $home . '#organization', 'name' => 'ABFlicks', 'url' => $home, 'logo' => array( '@type' => 'ImageObject', 'url' => $abf_icon ) ),
	array( '@type' => 'WebSite', '@id' => $home . '#website', 'name' => 'ABFlicks', 'url' => $home, 'description' => $abf_about, 'publisher' => array( '@id' => $home . '#organization' ), 'potentialAction' => array( '@type' => 'SearchAction', 'target' => array( '@type' => 'EntryPoint', 'urlTemplate' => $home . '?s={search_term_string}' ), 'query-input' => 'required name=search_term_string' ) ),
) ), JSON_HEX_TAG );
?></script>
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b0b0d">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Cinzel:wght@800&amp;family=Figtree:wght@400;500;600;700;800&amp;family=Michroma&amp;family=Rye&amp;family=Yatra+One&amp;display=swap">
<link rel="stylesheet" href="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/home.css?ver=' . ABFLICKS_HOME_VERSION ); ?>">
<?php if ( $preview ) : ?>
<style>@view-transition{navigation:auto}.going{pointer-events:none}.going .pic::before,.big.going::before{content:"";position:absolute;z-index:2;inset:0;margin:auto;width:34px;height:34px;border-radius:50%;border:3px solid rgba(255,255,255,.3);border-top-color:#fff;animation:spin .8s linear infinite}.going img{filter:brightness(.55)}@keyframes spin{to{transform:rotate(1turn)}}</style>
<?php abflicks_home_early(); endif; ?>
<meta name="abflicks-updated" content="<?php echo esc_attr( gmdate( 'Y-m-d\TH:i:s\Z', $abf['at'] ) ); ?>">
</head><body>
<header id="top"><a class="logo" href="#top" aria-label="ABFlicks home"><?php echo abflicks_logo(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a>
<nav aria-label="Main"><a href="#news">News</a><a href="#dates">Dates</a><a href="#ott">Streaming</a><a href="#cinemas">Cinemas</a><a href="#critics">Ratings</a><button class="openlist" style="font-weight:600;padding:0">My List</button></nav>
<button class="find opensearch"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Search</button></header>
<main>
<div id="hero" role="region" aria-roledescription="carousel" aria-label="Featured films"><div class="wash"></div><div id="arts"><?php foreach ( $hero as $i => $h ) : ?><div class="art"<?php echo $i ? '' : ' style="opacity:1"'; ?>><img src="<?php echo esc_url( $img . 'hero-' . $h['id'] . '.webp' ); ?>" alt=""<?php echo $i ? '' : ' fetchpriority="high"'; ?>></div><?php endforeach; ?></div><div id="track" tabindex="0" aria-label="Featured films, use left and right arrow keys"><?php foreach ( $hero as $i => $h ) { $abf_slide( $h, $i ); } ?></div><div id="dots"><?php foreach ( $hero as $h ) : ?><button aria-label="Show <?php echo esc_attr( $h['t'] ); ?>"><i></i></button><?php endforeach; ?></div>
<button class="ic arr" id="prev" aria-label="Previous film"><svg viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></svg></button><button class="ic arr" id="next" aria-label="Next film"><svg viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></svg></button></div>
<?php if ( $abf['news'] ) : ?><section class="s" id="news"><div class="hd"><h2>Latest in Telugu cinema</h2><a href="<?php echo esc_url( $home ); ?>blog/">All stories</a></div><div class="news" id="newsbox"><?php $abf_news( $abf['news'] ); ?></div></section><?php endif; ?>
<?php if ( $abf['soon'] ) : ?><section class="s" id="dates"><div class="hd"><h2>Counting down</h2><a href="<?php echo esc_url( $home ); ?>coming-soon/">All dates</a></div><div class="row" id="r-up"><?php foreach ( $abf['soon'] as $x ) { $abf_big( $x ); } ?></div></section><?php endif; ?>
<?php if ( $abf['ott'] ) : ?><section class="s" id="ott"><div class="hd"><h2>New on streaming</h2><a href="<?php echo esc_url( $home ); ?>streaming-now/">See all</a></div><div class="row" id="r-ott"><?php foreach ( $abf['ott'] as $x ) { $abf_card( $x ); } ?></div></section><?php endif; ?>
<?php if ( $abf['cinemas'] ) : ?><section class="s" id="cinemas"><div class="hd"><h2>In cinemas, Hyderabad</h2><a rel="noopener" href="https://in.bookmyshow.com/explore/movies-hyderabad">Showtimes</a></div><div class="row" id="r-cin"><?php foreach ( $abf['cinemas'] as $x ) { $abf_card( $x ); } ?></div></section><?php endif; ?>
<div class="focus"><div class="in"><img src="<?php echo esc_url( $img . 'rajamouli.webp' ); ?>" alt="S. S. Rajamouli" loading="lazy"><div class="t"><h2>S. S. Rajamouli</h2><p>From Baahubali and RRR to Varanasi in 2027.</p><a class="go" href="<?php echo esc_url( $home ); ?>film-director/s-s-rajamouli/"><?php echo $abf['rajamouli'] ? 'See all ' . (int) $abf['rajamouli'] . ' films' : 'See the films'; ?></a></div></div></div>
<?php if ( $abf['critics'] ) : ?><section class="s" id="critics"><div class="hd"><h2>What critics say</h2><a href="<?php echo esc_url( $home ); ?>reviews/">All ratings</a></div><div class="row" id="r-crit"><?php foreach ( $abf['critics'] as $x ) { $abf_crit( $x ); } ?></div></section><?php endif; ?>
<?php if ( $abf['essential'] ) : ?><section class="s"><div class="hd"><h2>Essential Telugu films</h2><a href="<?php echo esc_url( $home ); ?>movies/">See all</a></div><div class="row" id="r-ess"><?php foreach ( $abf['essential'] as $x ) { $abf_card( $x ); } ?></div></section><?php endif; ?>
<?php if ( $abf['stars'] ) : ?><section class="s"><div class="hd"><h2>Stars</h2><a href="<?php echo esc_url( $home ); ?>people/">See all</a></div><div class="row stars" id="r-star"><?php foreach ( $abf['stars'] as $x ) { $abf_star( $x ); } ?></div></section><?php endif; ?>
<section class="s"><div class="hd"><h2>Browse by year</h2></div><div class="years"><?php for ( $y = (int) substr( abflicks_home_today(), 0, 4 ) + 1; $y >= 2015; $y-- ) : ?><a href="<?php echo esc_url( $home . "film-year/$y/" ); ?>"><?php echo (int) $y; ?></a><?php endfor; ?></div></section>
</main>
<footer><a class="logo" href="#top" aria-label="ABFlicks, back to top"><?php echo abflicks_logo( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a><p>Telugu cinema news, box office and reviews.</p><?php abflicks_foot( $home ); ?><p><?php echo $preview ? 'Private preview. Please do not share this link.' : '&copy; ' . esc_html( substr( abflicks_home_today(), 0, 4 ) ) . ' ABFlicks. All rights reserved.'; ?></p></footer>
<nav class="nav" aria-label="Quick navigation"><div class="pill"><a href="#top" aria-current="true"><svg viewBox="0 0 24 24"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></svg>Home</a><a href="#dates"><svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path d="M4 10h16M8 3v4M16 3v4"/></svg>Dates</a><button class="openlist"><svg viewBox="0 0 24 24"><path d="M6 4h12v17l-6-4-6 4z"/></svg>My List</button></div><button class="round opensearch" aria-label="Search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button></nav>
<dialog id="dsearch" aria-label="Search"><div class="top"><input id="q" type="search" placeholder="Search films" aria-label="Search films" autocomplete="off"><button class="ic close" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div><div id="hits"></div></dialog>
<dialog id="dlist" aria-label="My List"><div class="top"><h2>My List</h2><button class="ic close" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div><div id="saved"></div></dialog>
<script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/home.js?ver=' . ABFLICKS_HOME_VERSION ); ?>" data-home="<?php echo esc_url( $home ); ?>"<?php echo $pass ? ' data-pass="' . esc_attr( http_build_query( $pass ) ) . '"' : ''; ?>></script>
<?php
// Visitor stats, counted the same way as on the previous homepage. Logged-in users are not counted.
$abf_blog = class_exists( 'Jetpack_Options' ) ? (int) Jetpack_Options::get_option( 'id' ) : 0;
if ( ! $preview && $abf_blog && ! is_user_logged_in() ) :
	$abf_view = array( 'v' => 'ext', 'blog' => (string) $abf_blog, 'post' => (string) get_option( 'page_on_front' ), 'tz' => (string) get_option( 'gmt_offset' ), 'srv' => wp_parse_url( $home, PHP_URL_HOST ), 'hp' => 'atomic', 'ac' => '2', 'amp' => '0', 'j' => '1:' . ( defined( 'JETPACK__VERSION' ) ? JETPACK__VERSION : '0' ) );
	?>
<script>_stq = window._stq || [];_stq.push(["view", <?php echo wp_json_encode( $abf_view, JSON_HEX_TAG ); ?>]);_stq.push(["clickTrackerInit", "<?php echo (int) $abf_blog; ?>", "<?php echo (int) get_option( 'page_on_front' ); ?>"]);</script>
<script defer src="https://stats.wp.com/e-<?php echo esc_attr( gmdate( 'oW' ) ); ?>.js"></script>
<?php endif; ?>
</body></html>
