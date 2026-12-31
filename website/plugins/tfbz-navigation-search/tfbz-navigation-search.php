<?php
/**
 * Plugin Name: TFIBuzzZone Navigation and Search
 * Description: Previews mobile shortcuts and grouped site search in the Homepage UX Draft.
 * Version: 1.0.2
 */

defined( 'ABSPATH' ) || exit;

const TFBZ_NAVIGATION_DRAFT = 9137;

function tfbz_navigation_draft_search(): bool {
	return is_search() && isset( $_GET['tfbz_search_preview'] ) &&
		is_string( $_GET['tfbz_search_preview'] ) &&
		(string) TFBZ_NAVIGATION_DRAFT === wp_unslash( $_GET['tfbz_search_preview'] ) &&
		'draft' === get_post_status( TFBZ_NAVIGATION_DRAFT ) &&
		current_user_can( 'edit_post', TFBZ_NAVIGATION_DRAFT );
}

add_action( 'wp_enqueue_scripts', function () {
	$is_draft = is_page( TFBZ_NAVIGATION_DRAFT ) &&
		'draft' === get_post_status( TFBZ_NAVIGATION_DRAFT ) &&
		current_user_can( 'edit_post', TFBZ_NAVIGATION_DRAFT );
	if ( ! $is_draft && ! tfbz_navigation_draft_search() ) {
		return;
	}
	wp_enqueue_style( 'tfbz-navigation-search', plugins_url( 'interface.css', __FILE__ ), array(), '1.0.2' );
	wp_enqueue_script( 'tfbz-navigation-search', plugins_url( 'navigation.js', __FILE__ ), array(), '1.0.2', true );
	wp_add_inline_script( 'tfbz-navigation-search', 'window.tfbzNavigationDraft = ' . TFBZ_NAVIGATION_DRAFT . ';', 'before' );
} );

add_filter( 'pre_render_block', function ( $pre_render, array $block ) {
	if ( null !== $pre_render || ! tfbz_navigation_draft_search() || 'core/query' !== $block['blockName'] ||
		0 !== ( $block['attrs']['queryId'] ?? null ) || empty( $block['attrs']['query']['inherit'] ) ) {
		return $pre_render;
	}

	return tfbz_grouped_search_results();
}, 10, 2 );

add_filter( 'render_block_core/paragraph', function ( string $content ): string {
	if ( tfbz_navigation_draft_search() && 'Cinema, criticism and the context behind the headlines.' === trim( wp_strip_all_tags( $content ) ) ) {
		return '';
	}

	return $content;
} );

function tfbz_grouped_search_url( string $term, string $group, int $page = 1 ): string {
	$args = array( 's' => $term, 'tfbz_search_preview' => TFBZ_NAVIGATION_DRAFT );
	if ( 'all' !== $group ) {
		$args['tfbz_result_type'] = $group;
	}
	if ( $page > 1 ) {
		$args['tfbz_result_page'] = $page;
	}

	return add_query_arg( $args, home_url( '/' ) );
}

function tfbz_search_result_meta( WP_Post $result ): string {
	if ( 'post' === $result->post_type ) {
		$categories = get_the_category( $result->ID );
		$date       = get_the_date( '', $result );
		return $categories ? $categories[0]->name . ' · ' . $date : $date;
	}

	if ( 'tfbz_movie' === $result->post_type ) {
		$title = get_the_title( $result );
		$date  = get_post_meta( $result->ID, 'tfbz_release_date', true );
		return ! preg_match( '/\([12][0-9]{3}\)\s*$/', $title ) && preg_match( '/^[12][0-9]{3}-/', (string) $date )
			? substr( $date, 0, 4 )
			: 'Film';
	}

	return 'Person';
}

function tfbz_grouped_search_results(): string {
	$groups = array(
		'films'  => array( 'Films', 'tfbz_movie' ),
		'people' => array( 'People', 'tfbz_person' ),
		'news'   => array( 'News', 'post' ),
	);
	$term   = get_search_query( false );
	$group  = isset( $_GET['tfbz_result_type'] ) && is_string( $_GET['tfbz_result_type'] )
		? sanitize_key( wp_unslash( $_GET['tfbz_result_type'] ) )
		: 'all';
	$group  = isset( $groups[ $group ] ) ? $group : 'all';
	$page   = 'all' !== $group && isset( $_GET['tfbz_result_page'] ) && is_string( $_GET['tfbz_result_page'] )
		? max( 1, min( 1000, absint( $_GET['tfbz_result_page'] ) ) )
		: 1;

	ob_start();
	?>
	<div class="tfbz-search-results">
		<form role="search" aria-label="Search the site again" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="tfbz-results-query">Search films, people and news</label>
			<input type="hidden" name="tfbz_search_preview" value="<?php echo esc_attr( TFBZ_NAVIGATION_DRAFT ); ?>">
			<input type="search" id="tfbz-results-query" name="s" required value="<?php echo esc_attr( $term ); ?>">
			<button type="submit">Search</button>
		</form>
		<nav class="tfbz-result-types" aria-label="Filter search results">
			<?php foreach ( array( 'all' => array( 'All' ) ) + $groups as $key => $type ) : ?>
				<a href="<?php echo esc_url( tfbz_grouped_search_url( $term, $key ) ); ?>"<?php echo $group === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $type[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		$visible = 'all' === $group ? $groups : array( $group => $groups[ $group ] );
		$has_results = false;
		foreach ( $visible as $key => list( $label, $post_type ) ) {
			if ( '' === trim( $term ) ) {
				break;
			}
			$args = array(
				's'                   => $term,
				'post_type'           => $post_type,
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 'all' === $group ? 4 : 16,
				'paged'               => $page,
				'ignore_sticky_posts' => true,
			);
			if ( 'news' !== $key ) {
				$args['search_columns'] = array( 'post_title' );
			}
			$results = new WP_Query( $args );
			if ( ! $results->posts ) {
				continue;
			}
			$has_results = true;
			?>
			<section class="tfbz-result-group" aria-labelledby="tfbz-result-<?php echo esc_attr( $key ); ?>">
				<h2 id="tfbz-result-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></h2>
				<ul class="tfbz-result-list">
					<?php foreach ( $results->posts as $result ) : ?>
						<li>
							<a class="tfbz-result-card" href="<?php echo esc_url( get_permalink( $result ) ); ?>">
								<?php
								$thumb = get_the_post_thumbnail( $result, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );
								if ( ! $thumb && 'films' === $key ) {
									$poster = get_post_meta( $result->ID, 'tfbz_poster_url', true );
									if ( is_string( $poster ) && esc_url( $poster, array( 'https' ) ) ) {
										$thumb = sprintf( '<img src="%s" alt="" loading="lazy" decoding="async">', esc_url( $poster, array( 'https' ) ) );
									}
								}
								?>
								<span class="tfbz-result-image" aria-hidden="true"><?php echo $thumb; ?></span>
								<span class="tfbz-result-copy">
									<strong><?php echo esc_html( get_the_title( $result ) ); ?></strong>
									<small><?php echo esc_html( tfbz_search_result_meta( $result ) ); ?></small>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( 'all' === $group && $results->max_num_pages > 1 ) : ?>
					<a class="tfbz-result-more" href="<?php echo esc_url( tfbz_grouped_search_url( $term, $key ) ); ?>"><?php printf( 'View all %s', esc_html( strtolower( $label ) ) ); ?></a>
				<?php elseif ( 'all' !== $group && $results->max_num_pages > 1 ) : ?>
					<nav class="tfbz-result-pages" aria-label="<?php echo esc_attr( $label . ' result pages' ); ?>">
						<?php if ( $page > 1 ) : ?>
							<a href="<?php echo esc_url( tfbz_grouped_search_url( $term, $key, $page - 1 ) ); ?>">Previous</a>
						<?php endif; ?>
						<span><?php printf( 'Page %s of %s', esc_html( number_format_i18n( $page ) ), esc_html( number_format_i18n( $results->max_num_pages ) ) ); ?></span>
						<?php if ( $page < $results->max_num_pages ) : ?>
							<a href="<?php echo esc_url( tfbz_grouped_search_url( $term, $key, $page + 1 ) ); ?>">Next</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			</section>
			<?php
		}

		if ( ! $has_results ) :
			?>
			<p class="tfbz-results-empty"><?php echo 'all' === $group ? 'No results found. Try a film title, a name, or a shorter search.' : 'No results in this category.'; ?></p>
			<?php if ( 'all' !== $group ) : ?>
				<a class="tfbz-result-more" href="<?php echo esc_url( tfbz_grouped_search_url( $term, 'all' ) ); ?>">See all results</a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
