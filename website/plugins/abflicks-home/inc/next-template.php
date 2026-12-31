<?php
// The new homepage design, built from design/roles.md. Open to everyone since version 1.5.0.
defined( 'ABSPATH' ) || exit;
$home  = home_url( '/' );
$img   = ABFLICKS_HOME_URL . 'assets/img/';
$hero  = array_values( array_filter( abflicks_home_hero(), function ( $h ) {
	return 'baahubali' !== $h['id']; // Its picture is too small to be sharp at this size.
} ) );
$rich  = empty( $pass['colours'] );
if ( $rich ) { // Each picture's strongest colour, worked out by inc/colour.php.
	$tones = array( 'varanasi' => '124,81,31', 'kalki' => '131,79,14', 'pushpa' => '162,48,45', 'salaar' => '60,69,79' );
	foreach ( $hero as $i => $h ) {
		$hero[ $i ]['c'] = $tones[ $h['id'] ] ?? $h['c'];
	}
}
$looks = abflicks_next_looks();
$pics  = array(); // Every poster used, so its shape can be measured for next time.
$svg   = array(
	'plus' => '<svg class="n" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><svg class="y" viewBox="0 0 24 24"><path d="m5 13 5 5 9-11"/></svg>',
	'play' => '<svg class="f" viewBox="0 0 24 24"><path d="M6 4v16l14-8z"/></svg>',
	'x'    => '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>',
	'find' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>',
	'more' => '<svg class="ch" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>',
);

// Whole heading is the link, so there is one large thing to tap.
$n_head = function ( $title, $link = '', $id = '' ) use ( $svg ) {
	$t = esc_html( $title );
	echo '<section class="s"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><h2>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $t . $svg['more'] . '</a>' : $t ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput
};
$n_look = function ( $url ) use ( $looks, &$pics ) {
	if ( ! $url ) {
		return '';
	}
	$pics[] = $url;
	return isset( $looks[ $url ] ) ? ' style="--r:' . (float) $looks[ $url ][0] . ';--c:' . esc_attr( $looks[ $url ][1] ) . '"' : ' data-new';
};
$n_img = function ( $x, $width ) {
	echo '<span class="alt" aria-hidden="true">' . esc_html( $x['title'] ) . '</span>';
	if ( $x['img'] ) {
		echo '<img src="' . esc_url( abflicks_home_img( $x['img'], $width ) ) . '" alt="" loading="lazy" decoding="sync">';
	}
};
// data-* values feed Search and My List.
$n_data = function ( $x, $note, $pic = '' ) {
	return sprintf( ' data-l="%s" data-t="%s" data-m="%s" data-i="%s"', esc_url( $x['link'] ), esc_attr( $x['title'] ), esc_attr( $note ), esc_url( $pic ? $pic : abflicks_home_img( $x['img'], 320 ) ) );
};
$n_poster = function ( $x, $cap = '', $rank = 0 ) use ( $n_look, $n_img, $n_data ) {
	printf( '<a class="film po%s" href="%s" aria-label="%s"%s><span class="pic"%s>', $cap ? ' cap' : '', esc_url( $x['link'] ), esc_attr( ( $rank ? $rank . '. ' : '' ) . $x['title'] . ( $cap ? ', ' . $cap : '' ) ), $n_data( $x, $x['note'] ?? '' ), $n_look( $x['img'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	$n_img( $x, 320 );
	echo '<i class="sh"></i>' . ( $rank ? '<b class="rk">' . (int) $rank . '</b>' : '' ) . ( $cap ? '<small>' . esc_html( $cap ) . '</small>' : '' ) . '</span></a>';
};
$n_genre = function ( $x ) use ( $n_look, $n_img ) {
	printf( '<a class="po gen" href="%s"><span class="pic"%s>', esc_url( $x['link'] ), $n_look( $x['img'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	$n_img( array( 'title' => '', 'img' => $x['img'] ), 320 );
	echo '<i class="sh"></i><b>' . esc_html( $x['title'] ) . '</b></span></a>';
};
$n_big = function ( $x ) use ( $n_look, $n_img, $n_data ) {
	$when = abflicks_home_day( $x['date'], 'j F Y' );
	$days = (int) ( new DateTimeImmutable( abflicks_home_today() ) )->diff( new DateTimeImmutable( $x['date'] ) )->days;
	printf( '<a class="film ft" href="%s"%s><span class="pic"%s>', esc_url( $x['link'] ), $n_data( $x, $when ), $n_look( $x['img'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	$n_img( $x, 1080 );
	printf( '<i class="sh"></i><span class="cd"><span><b>%s</b><small>%s</small></span>%s</span></span></a>', esc_html( $x['title'] ), esc_html( $when ), abflicks_days( $days ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- numbers and fixed words.
};
$n_story = function ( $x ) {
	printf( '<a class="wd" href="%s"><span class="pic"><img src="%s" alt="" loading="lazy" decoding="sync"></span><h3>%s</h3><time>%s</time></a>', esc_url( $x['link'] ), esc_url( abflicks_home_img( $x['img'], 720 ) ), esc_html( $x['title'] ), esc_html( $x['note'] ) );
};
$n_trailer = function ( $x ) use ( $svg ) {
	printf( '<a class="wd tl tr" href="%s" data-y="%s" rel="noopener" aria-label="%s"><span class="pic"><img src="%s" alt="" loading="lazy" decoding="sync"><i class="sh"></i><span class="pl">%s<b>%s</b></span></span></a>', esc_url( 'https://www.youtube.com/watch?v=' . $x['y'] ), esc_attr( $x['y'] ), esc_attr( $x['title'] . ' trailer' ), esc_url( abflicks_home_img( $x['img'], 720 ) ), $svg['play'], esc_html( $x['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
};
$n_star = function ( $x ) {
	$at = '';
	$w  = 320;
	if ( isset( $x['face'] ) ) {
		list( $cx, $cy, $size ) = $x['face'];
		$w  = (int) min( 1000, ceil( 290 / $size / 40 ) * 40 );
		$at = sprintf( ' style="position:absolute;height:auto;max-width:none;width:%.1F%%;left:%.1F%%;top:%.1F%%"', 100 / $size, -100 * max( 0, $cx - $size / 2 ) / $size, -100 * max( 0, $cy - $size / 2 ) / $size );
	}
	printf( '<a class="st" href="%s"><span class="pic"><img src="%s" alt="" loading="lazy" decoding="sync"%s></span><b>%s</b></a>', esc_url( $x['link'] ), esc_url( abflicks_home_img( $x['img'], $w ) ), $at, esc_html( $x['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- numbers only.
};
$n_slide = function ( $h, $i ) use ( $hero, $img, $svg, $n_data ) {
	$tag = $i ? 'h2' : 'h1';
	$x   = array( 'title' => $h['t'], 'link' => home_url( $h['l'] ), 'img' => '' );
	printf( '<div class="slide film" role="group" aria-label="%s" data-c="%s"%s>', esc_attr( ( $i + 1 ) . ' of ' . count( $hero ) . ': ' . $h['t'] ), esc_attr( $h['c'] ), $n_data( $x, $h['m'], $img . 'hero-' . $h['id'] . '.webp' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	printf( '<a href="%1$s"><%2$s class="tt"><span class="tt-%3$s">%4$s</span>%5$s</%2$s></a><p>%6$s</p><div class="acts"><a class="go tr" data-y="%7$s" href="https://www.youtube.com/watch?v=%7$s" rel="noopener">%8$s%9$s</a><button class="ic save" aria-pressed="false" aria-label="Save %10$s to My List">%11$s</button></div></div>', esc_url( $x['link'] ), $tag, esc_attr( $h['id'] ), esc_html( $h['t'] ), $h['n'] ? '<small>' . esc_html( $h['n'] ) . '</small>' : '', esc_html( $h['m'] ), esc_attr( $h['y'] ), $svg['play'], esc_html( $h['v'] ), esc_attr( $h['t'] ), $svg['plus'] ); // phpcs:ignore WordPress.Security.EscapeOutput
};
$n_letters = implode( '', array_unique( str_split( implode( '', array_column( $hero, 't' ) ) ) ) );
$n_icon    = abflicks_icon( 512 );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>><head><meta charset="utf-8">
<?php if ( $preview ) : ?>
<title>ABFlicks - new homepage preview</title>
<meta name="robots" content="noindex,nofollow">
	<?php
else :
	abflicks_public_home_head( $home, $img, $n_icon );
endif;
?>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#291c12">
<meta name="apple-mobile-web-app-title" content="ABFlicks">
<?php abflicks_icon_links(); ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400..800&amp;display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Michroma&amp;family=Rye&amp;family=Yatra+One&amp;display=swap&amp;text=<?php echo rawurlencode( $n_letters ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/next.css?ver=' . ABFLICKS_HOME_VERSION ); ?>">
<?php $n_lit = 'yes' === get_option( 'abflicks_home_effects', 'yes' ); // Depth, light, grain and poster glow. ?>
<?php if ( $n_lit ) : ?><link rel="stylesheet" href="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/lit.css?ver=' . ABFLICKS_HOME_VERSION ); ?>"><?php endif; ?>
<style>@view-transition{navigation:auto}</style>
<?php abflicks_home_early( $preview ); ?>
</head><body class="nx<?php echo $rich ? ' rich' : ''; ?>">
<?php
$n_always = $preview && '1' === ( $_GET['welcome'] ?? '' ); // phpcs:ignore WordPress.Security -- compared only.
if ( $n_always || ( ! $preview && 'yes' === get_option( 'abflicks_home_welcome', 'yes' ) ) ) {
	require_once ABFLICKS_HOME_DIR . 'inc/welcome.php';
	abflicks_welcome( $pass, $home, $n_always );
}
?>
<header id="top"><a class="logo" href="#top" aria-label="ABFlicks home"><?php echo abflicks_logo(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a>
<nav aria-label="Main"><a href="#cinemas">Cinemas</a><a href="#news">News</a><a href="#dates">Dates</a><a href="#ott">Streaming</a><button class="openlist">My List</button></nav>
<button class="find opensearch"><?php echo $svg['find']; ?><span>Search</span></button></header>
<main>
<div id="hero" role="region" aria-roledescription="carousel" aria-label="Featured films"><div id="arts"><?php foreach ( $hero as $i => $h ) : ?><div class="art a-<?php echo esc_attr( $h['id'] ); ?>"<?php echo $i ? '' : ' style="opacity:1"'; ?>><img src="<?php echo esc_url( $img . 'hero-' . $h['id'] . '.webp' ); ?>" alt=""<?php echo $i ? '' : ' fetchpriority="high"'; ?>></div><?php endforeach; ?></div><div class="shade"></div>
<div id="track" tabindex="0" aria-label="Featured films, use left and right arrow keys"><?php foreach ( $hero as $i => $h ) { $n_slide( $h, $i ); } ?></div>
<div id="dots"><?php foreach ( $hero as $h ) : ?><button aria-label="Show <?php echo esc_attr( $h['t'] ); ?>"><i></i></button><?php endforeach; ?></div>
<button class="ic arr" id="prev" aria-label="Previous film"><svg viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></svg></button><button class="ic arr" id="next" aria-label="Next film"><svg viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></svg></button></div>
<?php
// Fewer than the smallest number in the rules: the row is left out, never shown half empty.
$n_row = function ( $id, $title, $link, $rows, $min, $max, $show, $class = '' ) use ( $n_head ) {
	$rows = array_slice( array_values( $rows ), 0, $max );
	if ( count( $rows ) < $min ) {
		return;
	}
	$n_head( $title, $link, $id );
	echo '<div class="row ' . esc_attr( $class ) . '">';
	foreach ( $rows as $i => $x ) {
		$show( $x, $i );
	}
	echo '</div></section>';
};
$n_row( 'cinemas', 'In cinemas, Hyderabad', 'https://in.bookmyshow.com/explore/movies-hyderabad', $abf['cinemas'], 4, 12, function ( $x ) use ( $n_poster ) {
	$n_poster( $x, $x['note'] );
}, 'sm' );
$n_row( 'news', 'Latest news', $home . 'blog/', $next['news'], 2, 8, $n_story, 'wi' );
$n_row( 'top-rated', 'Top rated by critics', $home . 'reviews/', $next['top'], 5, 10, function ( $x, $i ) use ( $n_poster ) {
	$n_poster( $x, $x['note'], $i + 1 );
}, 'sm' );
$n_row( 'dates', 'Counting down', $home . 'coming-soon/', $abf['soon'], 1, 6, $n_big, 'fe' );
$n_row( 'ott', 'New on streaming', $home . 'streaming-now/', $abf['ott'], 4, 12, function ( $x ) use ( $n_poster ) {
	$n_poster( $x, trim( explode( '·', $x['note'] )[0] ) );
}, 'sm' );
$n_row( 'stars', 'Stars', $home . 'people/', $next['stars'], 4, 14, $n_star, 'pe' );
?>
<section class="dir" id="director"><img src="<?php echo esc_url( $img . 'rajamouli.webp' ); ?>" alt="" loading="lazy" decoding="sync"><div><p>Director in focus</p><h2>S. S. Rajamouli</h2><p>From Baahubali and RRR to Varanasi in 2027.</p><a class="go" href="<?php echo esc_url( $home ); ?>film-director/s-s-rajamouli/"><?php echo $abf['rajamouli'] > 1 ? 'See all ' . (int) $abf['rajamouli'] . ' films' : 'See the films'; ?></a></div></section>
<?php
$n_row( 'essential', 'Essential Telugu films', $home . 'movies/', $abf['essential'], 4, 14, function ( $x ) use ( $n_poster ) {
	$n_poster( $x );
}, 'sm' );
$n_row( 'trailers', 'Trailers', '', $next['trailers'], 2, 8, $n_trailer, 'wi' );
$n_row( 'genres', 'Browse by genre', '', $next['genres'], 4, 8, $n_genre, 'sm' );
$n_head( 'Browse by year', '', 'years' );
?>
<div class="row yr"><?php for ( $y = (int) substr( abflicks_home_today(), 0, 4 ) + 1; $y >= 2015; $y-- ) : ?><a href="<?php echo esc_url( $home . "film-year/$y/" ); ?>"><?php echo (int) $y; ?></a><?php endfor; ?></div></section>
</main>
<footer><a class="logo" href="#top" aria-label="ABFlicks, back to top"><?php echo abflicks_logo( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a><p>Telugu cinema news, box office and reviews.</p><?php abflicks_foot( $home ); ?><?php echo $preview ? '<p>Private preview. Please do not share this link.</p>' : ''; ?></footer>
<nav class="nav" aria-label="Quick navigation"><div class="pill"><a href="#top" aria-current="true"><svg class="f" viewBox="0 0 24 24"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></svg>Home</a><a href="#dates"><svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path d="M4 10h16M8 3v4M16 3v4"/></svg>Dates</a><button class="openlist"><svg viewBox="0 0 24 24"><path d="M6 4h12v17l-6-4-6 4z"/></svg>My List</button></div><button class="round opensearch" aria-label="Search"><?php echo $svg['find']; ?></button></nav>
<dialog id="dsearch" aria-label="Search"><div class="top"><input id="q" type="search" placeholder="Search films" aria-label="Search films" autocomplete="off"><button class="ic close" aria-label="Close"><?php echo $svg['x']; ?></button></div><div id="hits"></div></dialog>
<dialog id="dlist" aria-label="My List"><div class="top"><h2>My List</h2><button class="ic close" aria-label="Close"><?php echo $svg['x']; ?></button></div><div id="saved"></div></dialog>
<dialog id="dplay" aria-label="Trailer"><button class="ic close" aria-label="Close trailer"><?php echo $svg['x']; ?></button><div></div><a href="#" rel="noopener">Open in YouTube</a></dialog>
<script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/home.js?ver=' . ABFLICKS_HOME_VERSION ); ?>" data-home="<?php echo esc_url( $home ); ?>" data-find="<?php echo esc_url( rest_url( 'wp/v2/search' ) ); ?>"<?php echo $pass ? ' data-pass="' . esc_attr( http_build_query( $pass ) ) . '"' : ''; ?>></script>
<script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/next.js?ver=' . ABFLICKS_HOME_VERSION ); ?>"></script>
<?php if ( $n_lit ) : ?><script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/lit.js?ver=' . ABFLICKS_HOME_VERSION ); ?>" defer></script><?php endif; ?>
<?php
$preview || abflicks_public_stats( get_option( 'page_on_front' ) );
?>
</body></html>
