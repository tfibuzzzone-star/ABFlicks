<?php
// The film page. $f holds the film, $preview is true on the private link, $pass holds the private link's parameters.
defined( 'ABSPATH' ) || exit;
$home  = home_url( '/' );
$to    = add_query_arg( $pass, $home );
$today = abflicks_home_today();
$soon  = $f['date'] && $f['date'] > $today;
$days  = $soon ? (int) ( new DateTimeImmutable( $today ) )->diff( new DateTimeImmutable( $f['date'] ) )->days : 0;
$year  = substr( $f['date'], 0, 4 );
$long  = $f['runtime'] ? ( $f['runtime'] >= 60 ? intdiv( $f['runtime'], 60 ) . 'h ' . ( $f['runtime'] % 60 ) . 'm' : $f['runtime'] . 'm' ) : '';
$gen   = array_slice( array_column( $f['genres'], 'name' ), 0, 2 );
$facts = array_filter( array( $soon ? abflicks_home_day( $f['date'], 'j M Y' ) : $year, $f['seasons'] ? $f['seasons'] . ( 1 === $f['seasons'] ? ' season' : ' seasons' ) : $long, $f['lang'], $gen ? '' : $f['age'], implode( ', ', $gen ) ) );
$post_ = $f['poster'] ? abflicks_home_img( $f['poster'], 900 ) : '';
$small = $f['poster'] ? abflicks_home_img( $f['poster'], 400 ) : '';
$wide  = $f['backdrop'] ? abflicks_home_img( $f['backdrop'], 1600 ) : '';
$about = $f['story'] ? $f['story'][0] : $f['title'] . ': release date, cast, reviews and where to watch.';
$about = strlen( $about ) > 200 ? preg_replace( '/\s+\S*$/u', '', wp_html_excerpt( $about, 180 ) ) . '…' : $about;
$name  = $f['title'] . ( $year ? " ($year)" : '' );
$own   = $f['still'] ? $f['still'] : $f['backdrop'];
$pics  = array_values( array_filter( array( $own ? abflicks_home_img( $own, 1000 ) : '', 'https://i.ytimg.com/vi/' . $f['trailer'] . '/maxresdefault.jpg', 'https://i.ytimg.com/vi/' . $f['trailer'] . '/hqdefault.jpg', $post_ ) ) );
$watch = null;
foreach ( $f['providers'] as $i => $p ) { // Only a checked link opens the exact film. The rest open the service, searching for it.
	if ( ! $p['direct'] ) {
		$f['providers'][ $i ]['link'] = abflicks_service_link( $p['name'], $f['title'] );
	}
}
$rich  = $f['rich'] && empty( $pass['colours'] );
foreach ( $f['providers'] as $p ) {
	if ( $p['direct'] ) {
		$watch = $p;
		break;
	}
}
$svg  = array(
	'play'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4v16l14-8z"/></svg>',
	'back'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>',
	'share' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 7l4-4 4 4M6 11H5v9h14v-9h-1"/></svg>',
	'x'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
	'find'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>',
);
$row  = function ( $title, $films, $link = '' ) {
	if ( ! $films ) {
		return;
	}
	echo '<section class="s"><div class="hd"><h2>' . esc_html( $title ) . '</h2>' . ( $link ? '<a href="' . esc_url( $link ) . '">See all</a>' : '' ) . '</div><div class="row">';
	foreach ( $films as $x ) {
		$i = abflicks_home_img( $x['img'], 400 );
		printf( '<a class="card film" href="%1$s" data-l="%1$s" data-t="%2$s" data-m="%3$s" data-i="%4$s"><span class="pic"><span class="alt" aria-hidden="true">%2$s</span><img src="%4$s" alt="" loading="lazy"></span><b>%2$s</b><small>%3$s</small></a>', esc_url( $x['link'] ), esc_attr( $x['title'] ), esc_attr( $x['note'] ), esc_url( $i ) );
	}
	echo '</div></section>';
};
$crore = function ( $n ) {
	return '₹' . rtrim( rtrim( number_format( $n, 2 ), '0' ), '.' ) . ' crore';
};
// A long list of names shows the first four. The rest open with a tap, with or without scripts.
$short = function ( $v ) {
	$n = preg_match( '/[()]/', $v ) ? array() : explode( ', ', $v );
	if ( count( $n ) < 7 ) {
		return esc_html( $v );
	}
	return '<details><summary>' . esc_html( implode( ', ', array_slice( $n, 0, 4 ) ) ) . '<span class="n"> <u>and ' . ( count( $n ) - 4 ) . ' more</u></span></summary>' . esc_html( implode( ', ', array_slice( $n, 4 ) ) ) . '</details>';
};
$stats = array();
if ( $soon ) {
	$stats[] = array( 1 === $days ? 'Tomorrow' : number_format( $days ), 1 === $days ? 'In cinemas' : 'days to go' );
}
if ( $f['critic'] ) {
	$stats[] = array( number_format( $f['critic'], 2 ), 'Critics, out of 5' );
}
if ( $f['tmdb'] && $f['votes'] >= 10 ) { // Fewer votes than this say little; the number is still in the small print.
	$stats[] = array( number_format( $f['tmdb'], 2 ), 'Audience, out of 5' );
}
if ( $f['fans'] ) {
	$stats[] = array( number_format( $f['fans'], 2 ), 'Readers, out of 5' );
}
if ( $f['money'] ) {
	$k       = key( $f['money']['rows'] );
	$stats[] = array( str_replace( ' crore', ' cr', $crore( $f['money']['rows'][ $k ] ) ), $k );
}
// The language note only covers premieres, so it is shown with its date and never in place of a live listing.
$note = '';
if ( preg_match( '/^(.*?)\s*[(—-]\s*(?:premiere platforms;\s*)?(?:Reloaded version\s*\()?checked (\d+ \w+ \d{4})\)$/u', $f['ott_note'], $m ) && ! preg_match( '/not yet|cinemas/i', $m[1] ) ) {
	$note = $m[1];
	$seen = $m[2];
}
$ld = array_filter( array(
	'@context'      => 'https://schema.org',
	'@type'         => $f['tv'] ? 'TVSeries' : 'Movie',
	'name'          => $f['title'],
	'url'           => $f['link'],
	'image'         => $f['poster'],
	'description'   => $f['story'] ? $f['story'][0] : '',
	'inLanguage'    => $f['lang'],
	'genre'         => array_column( $f['genres'], 'name' ),
	$f['tv'] ? 'startDate' : 'datePublished' => $f['date'],
	'duration'      => $f['runtime'] ? 'PT' . $f['runtime'] . 'M' : '',
	'director'      => array(),
	'actor'         => array(),
) );
foreach ( $f['people'] as $p ) {
	$ld[ false !== stripos( $p['role'], 'director' ) ? 'director' : ( preg_match( '/producer|writer|music|editor|cinemat/i', $p['role'] ) ? 'contributor' : 'actor' ) ][] = array( '@type' => 'Person', 'name' => $p['name'] );
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>><head><meta charset="utf-8">
<title><?php echo esc_html( $name ); ?> - ABFlicks</title>
<?php if ( $preview ) : ?>
<meta name="robots" content="noindex,nofollow">
<?php else : ?>
<meta name="robots" content="max-image-preview:large">
<link rel="canonical" href="<?php echo esc_url( $f['link'] ); ?>">
<?php endif; ?>
<meta name="description" content="<?php echo esc_attr( $about ); ?>">
<meta property="og:type" content="<?php echo $f['tv'] ? 'video.tv_show' : 'video.movie'; ?>">
<meta property="og:site_name" content="ABFlicks">
<meta property="og:title" content="<?php echo esc_attr( $name ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $about ); ?>">
<meta property="og:url" content="<?php echo esc_url( $f['link'] ); ?>">
<?php if ( $wide || $post_ ) : ?>
<meta property="og:image" content="<?php echo esc_url( $wide ? $wide : $post_ ); ?>">
<?php endif; ?>
<meta name="twitter:card" content="<?php echo $wide ? 'summary_large_image' : 'summary'; ?>">
<?php abflicks_icon_links(); ?>
<script type="application/ld+json"><?php echo wp_json_encode( $ld, JSON_HEX_TAG ); ?></script>
<script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home ), array( '@type' => 'ListItem', 'position' => 2, 'name' => $f['title'], 'item' => $f['link'] ) ) ), JSON_HEX_TAG ); ?></script>
<meta property="og:image:alt" content="<?php echo esc_attr( $f['title'] . ' artwork' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b0b0d">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&amp;display=swap">
<link rel="stylesheet" href="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/home.css?ver=' . ABFLICKS_HOME_VERSION ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/film.css?ver=' . ABFLICKS_HOME_VERSION ); ?>">
<style>@view-transition{navigation:auto}</style>
<noscript><style>.story p{display:block!important}</style></noscript>
<?php
abflicks_home_early( $preview );
?>
<meta name="abflicks-updated" content="<?php echo esc_attr( gmdate( 'Y-m-d\TH:i:s\Z', $f['at'] ) ); ?>">
</head><body class="fp<?php echo $rich ? ' rich' : ''; ?>" style="--tint:<?php echo esc_attr( $rich ? $f['rich'] : $f['tint'] ); ?>">
<header id="top"><button class="ic back" data-back="<?php echo esc_url( $to ); ?>" aria-label="Back"><?php echo $svg['back']; ?></button><a class="logo" href="<?php echo esc_url( $to ); ?>" aria-label="ABFlicks home"><?php echo abflicks_logo(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a>
<nav aria-label="Main"><a href="<?php echo esc_url( $to ); ?>#news">News</a><a href="<?php echo esc_url( $to ); ?>#dates">Dates</a><a href="<?php echo esc_url( $to ); ?>#ott">Streaming</a><a href="<?php echo esc_url( $to ); ?>#cinemas">Cinemas</a><a href="<?php echo esc_url( $to ); ?>#top-rated">Ratings</a><button class="openlist" style="font-weight:600;padding:0">My List</button></nav>
<button class="find opensearch"><?php echo $svg['find']; ?>Search</button><button class="ic share" hidden aria-label="Share"><?php echo $svg['share']; ?></button></header>
<main>
<div class="fh<?php echo $wide ? ' wide' : ''; echo $post_ ? '' : ' bare'; ?>"><?php if ( $post_ && ! $wide ) : ?><img class="blur" src="<?php echo esc_url( $small ); ?>" alt=""><?php endif; ?>
<?php if ( $post_ ) : ?><picture class="key"><?php if ( $wide ) : ?><source media="(min-width:860px)" srcset="<?php echo esc_url( $wide ); ?>"><?php endif; ?><img src="<?php echo esc_url( $post_ ); ?>" alt="" fetchpriority="high"></picture><?php endif; ?>
<div class="ft film" data-l="<?php echo esc_url( $f['link'] ); ?>" data-t="<?php echo esc_attr( $f['title'] ); ?>" data-m="<?php echo esc_attr( $year ); ?>" data-i="<?php echo esc_url( $small ); ?>">
<h1<?php echo strlen( $f['title'] ) > 22 ? ' class="lg"' : ''; ?>><?php echo esc_html( $f['title'] ); ?></h1>
<p><?php echo esc_html( implode( ' · ', $facts ) ); ?></p>
<div class="acts"><?php if ( $watch ) : ?><a class="go" href="<?php echo esc_url( $watch['link'] ); ?>" rel="noopener" aria-label="<?php echo esc_attr( 'Watch on ' . $watch['name'] ); ?>"><?php echo $svg['play'] . esc_html( $watch['name'] ); ?></a><?php endif; ?>
<?php if ( $f['trailer'] ) : ?><a class="go tr<?php echo $watch ? ' alt2' : ''; ?>" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $f['trailer'] ); ?>" data-y="<?php echo esc_attr( $f['trailer'] ); ?>" rel="noopener"><?php echo $watch ? '' : $svg['play']; ?>Trailer</a><?php endif; ?>
<button class="ic save" aria-pressed="false" aria-label="Save <?php echo esc_attr( $f['title'] ); ?> to My List"><svg class="n" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><svg class="y" viewBox="0 0 24 24"><path d="m5 13 5 5 9-11"/></svg></button></div>
<?php if ( $f['story'] ) : ?><div class="story"><?php foreach ( $f['story'] as $p ) : ?><p id="plot"><?php echo esc_html( $p ); ?></p><?php endforeach; ?><button class="more" hidden aria-expanded="false" aria-controls="plot">More</button></div><?php endif; ?>
</div></div>
<?php if ( $stats ) : ?><dl class="stats"><?php foreach ( $stats as $s ) : ?><div><dd><?php echo esc_html( $s[0] ); ?></dd><dt><?php echo esc_html( $s[1] ); ?></dt></div><?php endforeach; ?></dl><?php endif; ?>
<?php if ( $f['trailer'] ) : // Our own picture first, then YouTube's. The poster is the last resort. ?><section class="s" id="trailer"><div class="hd"><h2>Trailer</h2></div><a class="tcard tr" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $f['trailer'] ); ?>" data-y="<?php echo esc_attr( $f['trailer'] ); ?>" rel="noopener" aria-label="<?php echo esc_attr( 'Play the ' . $f['title'] . ' trailer' ); ?>"><img src="<?php echo esc_url( $pics[0] ); ?>" data-next="<?php echo esc_attr( implode( ' ', array_map( 'esc_url_raw', array_slice( $pics, 1 ) ) ) ); ?>" alt="" decoding="sync" referrerpolicy="no-referrer"><span><?php echo $svg['play']; ?></span></a></section><?php endif; ?>
<?php if ( $f['providers'] || $note || ! $soon ) : ?><section class="s" id="watch"><div class="hd"><h2>Where to watch</h2></div><div class="in">
<?php if ( $f['providers'] ) : ?><div class="prov"><?php foreach ( $f['providers'] as $p ) : $tag = $p['link'] ? 'a' : 'div'; ?><<?php echo $tag . ( $p['link'] ? ' href="' . esc_url( $p['link'] ) . '" rel="noopener"' : '' ); ?>><b><?php echo esc_html( $p['name'] ); ?></b><small><?php echo esc_html( $p['direct'] ? 'Watch now' . ( $p['note'] ? ' in ' . $p['note'] : '' ) : ( $p['link'] ? 'Open ' . $p['name'] : 'Available in India' ) ); ?></small></<?php echo $tag; ?>><?php endforeach; ?></div>
<?php elseif ( $f['ott'] > $today ) : ?><p>Streaming from <?php echo esc_html( abflicks_home_day( $f['ott'], 'j F Y' ) ); ?>.</p><?php elseif ( ! $note ) : ?><p>No streaming service in India is listed for this <?php echo $f['tv'] ? 'series' : 'film'; ?> yet.</p><?php endif; ?>
<?php if ( $note ) : ?><p>By language: <?php echo esc_html( $note ); ?>. Checked <?php echo esc_html( $seen ); ?>.</p><?php endif; ?>
<?php if ( $f['listing'] ) : ?><p><a href="<?php echo esc_url( $f['listing'] ); ?>" rel="noopener">See cinema listings</a></p><?php endif; ?>
</div></section><?php endif; ?>
<?php if ( $f['reviews'] ) : $n = count( $f['reviews'] ); ?><section class="s" id="reviews"><div class="hd"><h2>What critics say</h2><span><?php echo esc_html( $n . ( 1 === $n ? ' review' : ' reviews' ) ); ?></span></div>
<?php if ( ! $f['critic'] ) : ?><p class="lone">An overall critic score appears once there are 5 verified reviews.</p><?php endif; ?>
<div class="row"><?php foreach ( $f['reviews'] as $r ) : ?><a class="rev" href="<?php echo esc_url( $r['link'] ); ?>" rel="noopener"><?php if ( $r['score'] ) : ?><span class="score"><?php echo esc_html( rtrim( rtrim( number_format( $r['score'], 2 ), '0' ), '.' ) ); ?><em>/ 5</em></span><i style="--w:<?php echo (int) round( $r['score'] * 20 ); ?>%"></i><?php endif; ?><b><?php echo esc_html( $r['outlet'] ); ?></b><small><?php echo esc_html( $r['author'] ? $r['author'] : abflicks_home_day( $r['date'], 'j M Y' ) ); ?></small></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if ( $f['people'] ) : ?><section class="s" id="cast"><div class="hd"><h2>Cast and crew</h2></div><div class="row stars"><?php foreach ( $f['people'] as $p ) : $t = $p['link'] ? 'a' : 'div'; ?><<?php echo $t . ( $p['link'] ? ' href="' . esc_url( $p['link'] ) . '"' : '' ); ?>><span class="f"><?php echo esc_html( implode( '', array_slice( preg_split( '//u', $p['name'], -1, PREG_SPLIT_NO_EMPTY ), 0, 1 ) ) ); if ( $p['img'] ) : ?><img src="<?php echo esc_url( abflicks_home_img( $p['img'], 260 ) ); ?>" alt="" loading="lazy"><?php endif; ?></span><b><?php echo esc_html( $p['name'] ); ?></b><small><?php echo esc_html( $p['role'] ); ?></small></<?php echo $t; ?>><?php endforeach; ?></div></section><?php endif; ?>
<?php if ( $f['money'] ) : $b = $f['money']; ?><section class="s" id="boxoffice"><div class="hd"><h2>Box office</h2></div><div class="in"><dl class="facts"><?php foreach ( $b['rows'] as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $crore( $v ) ); ?></dd></div><?php endforeach; ?></dl><p><?php echo esc_html( $b['scope'] ); ?> <?php if ( $b['source'] ) : ?>Source: <?php echo $b['link'] ? '<a href="' . esc_url( $b['link'] ) . '" rel="noopener">' . esc_html( $b['source'] ) . '</a>' : esc_html( $b['source'] ); ?>.<?php endif; ?></p></div></section><?php endif; ?>
<?php if ( $f['news'] ) : ?><section class="s"><div class="hd"><h2>In the news</h2></div><div class="in list"><?php foreach ( $f['news'] as $x ) : ?><a href="<?php echo esc_url( $x['link'] ); ?>"><span class="p"><?php if ( $x['img'] || $small ) : ?><img src="<?php echo esc_url( $x['img'] ? abflicks_home_img( $x['img'], 320 ) : $small ); ?>" alt="" loading="lazy"><?php endif; ?></span><span><h3><?php echo esc_html( $x['title'] ); ?></h3><time><?php echo esc_html( $x['note'] ); ?></time></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php
$row( 'More from ' . $f['by_name'], $f['by'], $f['by_link'] );
$row( 'You might also like', $f['like'], $f['genres'][0]['link'] ?? '' );
$more = array_filter( array( $f['tv'] ? 'First aired' : 'In cinemas' => abflicks_home_day( $f['date'], 'j F Y' ), 'Streaming from' => $f['ott'] !== $f['date'] ? abflicks_home_day( $f['ott'], 'j F Y' ) : '', 'Running time' => $long, 'Language' => $f['lang'], 'Age rating' => $f['age'] ) );
foreach ( $f['lines'] as $k => $v ) {
	if ( in_array( $k, array( 'Cast', 'Selected cast' ), true ) && ! preg_match( '/[():;]| as /', $v ) ) { // Leave out anyone already shown in the cast row.
		$v = implode( ', ', array_diff( preg_split( '/,\s*(?:and\s+)?|\s+and\s+/u', $v, -1, PREG_SPLIT_NO_EMPTY ), array_column( $f['people'], 'name' ) ) );
		if ( '' === $v ) {
			continue;
		}
	}
	$more[ in_array( $k, array( 'Cast', 'Selected cast' ), true ) && $f['people'] ? 'Also in the cast' : $k ] = $v;
}
if ( $more || $f['genres'] ) :
	?>
<section class="s" id="details"><div class="hd"><h2>Details</h2></div><div class="in"><dl class="facts"><?php foreach ( $more as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo $short( $v ); ?></dd></div><?php endforeach; ?></dl><?php if ( $f['genres'] ) : ?><div class="years"><?php foreach ( $f['genres'] as $g ) : ?><a href="<?php echo esc_url( $g['link'] ); ?>"><?php echo esc_html( $g['name'] ); ?></a><?php endforeach; ?></div><?php endif; ?></div></section>
<?php endif; ?>
<p class="fine"><?php if ( $f['source'] && false === strpos( $f['source'], 'themoviedb.org' ) ) : $h = preg_replace( '/^www\./', '', (string) wp_parse_url( $f['source'], PHP_URL_HOST ) ); ?>Film details from <a href="<?php echo esc_url( $f['source'] ); ?>" rel="noopener"><?php echo esc_html( false !== strpos( $h, 'wikipedia' ) ? 'Wikipedia' : $h ); ?></a>. <?php endif; ?><?php if ( $f['votes'] && $f['tmdb'] ) : ?>Audience score: <?php echo esc_html( number_format( $f['tmdb'], 2 ) . ' out of 5, from ' . number_format( $f['votes'] ) . ( 1 === $f['votes'] ? ' vote' : ' votes' ) ); ?>. <?php endif; ?><?php if ( $f['wikidata'] ) : ?>Extra credits from <a href="<?php echo esc_url( $f['wikidata'] ); ?>" rel="noopener">Wikidata</a>. <?php endif; ?>Artwork is shown to identify the film and belongs to its rights holders.</p>
</main>
<footer><a class="logo" href="<?php echo esc_url( $to ); ?>" aria-label="ABFlicks home"><?php echo abflicks_logo( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed drawing. ?></a><p>Telugu cinema news, box office and reviews.</p><?php abflicks_foot( $home ); ?><?php if ( $preview ) : ?><p>Private preview. Please do not share this link.</p><?php endif; ?></footer>
<nav class="nav" aria-label="Quick navigation"><div class="pill"><a href="<?php echo esc_url( $to ); ?>"><svg viewBox="0 0 24 24"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></svg>Home</a><a href="<?php echo esc_url( $to ); ?>#dates"><svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path d="M4 10h16M8 3v4M16 3v4"/></svg>Dates</a><button class="openlist"><svg viewBox="0 0 24 24"><path d="M6 4h12v17l-6-4-6 4z"/></svg>My List</button></div><button class="round opensearch" aria-label="Search"><?php echo $svg['find']; ?></button></nav>
<dialog id="dsearch" aria-label="Search"><div class="top"><input id="q" type="search" placeholder="Search films" aria-label="Search films" autocomplete="off"><button class="ic close" aria-label="Close"><?php echo $svg['x']; ?></button></div><div id="hits"></div></dialog>
<dialog id="dlist" aria-label="My List"><div class="top"><h2>My List</h2><button class="ic close" aria-label="Close"><?php echo $svg['x']; ?></button></div><div id="saved"></div></dialog>
<dialog id="dplay" aria-label="Trailer"><button class="ic close" aria-label="Close trailer"><?php echo $svg['x']; ?></button><div></div><a href="#" rel="noopener">Open in YouTube</a></dialog>
<script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/home.js?ver=' . ABFLICKS_HOME_VERSION ); ?>" data-home="<?php echo esc_url( $home ); ?>" data-find="<?php echo esc_url( rest_url( 'wp/v2/search' ) ); ?>"<?php echo $pass ? ' data-pass="' . esc_attr( http_build_query( $pass ) ) . '"' : ''; ?>></script>
<script src="<?php echo esc_url( ABFLICKS_HOME_URL . 'assets/film.js?ver=' . ABFLICKS_HOME_VERSION ); ?>"></script>
<?php $preview || abflicks_public_stats( $f['id'] ); ?>
</body></html>
