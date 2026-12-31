<?php
defined( 'ABSPATH' ) || exit;
$view = tfbz_discovery_view();
$title = tfbz_discovery_title();
$endpoint = rest_url( 'tfbz-catalog/v1/discovery/' . $view );
if ( 'genre' === $view ) {
	$endpoint = add_query_arg( 'genre', get_query_var( 'tfbz_genre' ), $endpoint );
}
$block_theme = wp_is_block_theme();
$classic_header = ! $block_theme && locate_template( 'header.php' );
if ( $classic_header ) :
	get_header();
else :
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();
if ( $block_theme ) {
	block_template_part( 'header' );
}
endif;
?>
<main class="tbz-hub" id="tbz-hub" data-view="<?php echo esc_attr( $view ); ?>" data-endpoint="<?php echo esc_url( $endpoint ); ?>">
	<nav class="tbz-hub-nav" aria-label="Browse the catalogue">
		<a href="<?php echo esc_url( home_url( '/ratings/' ) ); ?>">Ratings</a>
		<a href="<?php echo esc_url( home_url( '/top-250/' ) ); ?>">Top 250</a>
		<details class="tbz-genres">
			<summary>Browse by Genre</summary>
			<div><?php tfbz_discovery_genre_links(); ?></div>
		</details>
	</nav>
	<h1><?php echo esc_html( $title ); ?></h1>
	<?php if ( 'genres' === $view ) : ?>
		<div class="tbz-genre-index"><?php tfbz_discovery_genre_links(); ?></div>
	<?php else : ?>
		<?php if ( 'top-250' === $view ) : ?>
			<p class="tbz-muted">Ranked using verified critic reviews and eligible fan votes, weighted by sample size.</p>
		<?php endif; ?>
		<div class="tbz-hub-tabs" role="group" aria-label="Title filters"></div>
		<div class="tbz-hub-platforms" role="group" aria-label="Streaming platforms"></div>
		<div class="tbz-hub-tools"></div>
		<p class="tbz-hub-status" aria-live="polite">Loading titles…</p>
		<ul class="tbz-hub-grid" aria-label="<?php echo esc_attr( $title ); ?>"></ul>
		<button type="button" class="tbz-hub-more" hidden>Show more</button>
		<noscript>Enable JavaScript to browse this catalogue.</noscript>
	<?php endif; ?>
</main>
<?php
if ( $classic_header && locate_template( 'footer.php' ) ) :
	get_footer();
else :
if ( $block_theme ) {
	block_template_part( 'footer' );
}
wp_footer();
?>
</body>
</html>
<?php endif; ?>
