<?php
// What public pages need and the private link must not have: search engine details and visitor stats.
defined( 'ABSPATH' ) || exit;

function abflicks_public_home_head( $home, $img, $icon ) {
	$about = 'Telugu cinema news, release dates, new films on streaming, what is in cinemas now, and critic ratings.';
	$graph = array(
		array( '@type' => 'Organization', '@id' => $home . '#organization', 'name' => 'ABFlicks', 'url' => $home, 'logo' => array( '@type' => 'ImageObject', 'url' => $icon ) ),
		array( '@type' => 'WebSite', '@id' => $home . '#website', 'name' => 'ABFlicks', 'url' => $home, 'description' => $about, 'publisher' => array( '@id' => $home . '#organization' ), 'potentialAction' => array( '@type' => 'SearchAction', 'target' => array( '@type' => 'EntryPoint', 'urlTemplate' => $home . '?s={search_term_string}' ), 'query-input' => 'required name=search_term_string' ) ),
	);
	?>
<title>ABFlicks - Telugu cinema news, box office and reviews</title>
<meta name="robots" content="max-image-preview:large">
<link rel="canonical" href="<?php echo esc_url( $home ); ?>">
<meta name="description" content="<?php echo esc_attr( $about ); ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="ABFlicks">
<meta property="og:title" content="ABFlicks">
<meta property="og:description" content="<?php echo esc_attr( $about ); ?>">
<meta property="og:url" content="<?php echo esc_url( $home ); ?>">
<meta property="og:image" content="<?php echo esc_url( $img . 'share.jpg' ); ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Varanasi, an upcoming film by S. S. Rajamouli">
<meta name="twitter:card" content="summary_large_image">
<link rel="alternate" type="application/rss+xml" title="ABFlicks" href="<?php echo esc_url( get_feed_link() ); ?>">
<script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_HEX_TAG ); ?></script>
	<?php
}

// Counted the same way as on the rest of the site. Logged-in users are not counted.
function abflicks_public_stats( $post ) {
	$blog = class_exists( 'Jetpack_Options' ) ? (int) Jetpack_Options::get_option( 'id' ) : 0;
	if ( ! $blog || is_user_logged_in() ) {
		return;
	}
	$view = array( 'v' => 'ext', 'blog' => (string) $blog, 'post' => (string) (int) $post, 'tz' => (string) get_option( 'gmt_offset' ), 'srv' => wp_parse_url( home_url( '/' ), PHP_URL_HOST ), 'hp' => 'atomic', 'ac' => '2', 'amp' => '0', 'j' => '1:' . ( defined( 'JETPACK__VERSION' ) ? JETPACK__VERSION : '0' ) );
	?>
<script>_stq = window._stq || [];_stq.push(["view", <?php echo wp_json_encode( $view, JSON_HEX_TAG ); ?>]);_stq.push(["clickTrackerInit", "<?php echo (int) $blog; ?>", "<?php echo (int) $post; ?>"]);</script>
<script defer src="https://stats.wp.com/e-<?php echo esc_attr( gmdate( 'oW' ) ); ?>.js"></script>
	<?php
}
