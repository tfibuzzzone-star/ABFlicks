<?php
defined( 'ABSPATH' ) || exit;

function tfbz_discovery_rewrites(): void {
	add_rewrite_rule( '^(ratings|top-250)/?$', 'index.php?post_type=tfbz_movie&tfbz_discovery=$matches[1]', 'top' );
	add_rewrite_rule( '^genre/([^/]+)/?$', 'index.php?post_type=tfbz_movie&tfbz_discovery=genre&tfbz_genre=$matches[1]', 'top' );
	add_rewrite_rule( '^genre/?$', 'index.php?post_type=tfbz_movie&tfbz_discovery=genres', 'top' );
}
add_action( 'init', 'tfbz_discovery_rewrites', 20 );
add_action( 'admin_init', static function () {
	if ( current_user_can( 'manage_options' ) && '1' !== get_option( 'tfbz_discovery_routes' ) ) {
		flush_rewrite_rules( false );
		update_option( 'tfbz_discovery_routes', '1', false );
	}
} );
add_filter( 'query_vars', static function ( $vars ) {
	return array_merge( $vars, array( 'tfbz_discovery', 'tfbz_genre' ) );
} );

function tfbz_discovery_view(): string {
	global $wp;
	// Accept only the owned paths, including when a public query variable is supplied elsewhere.
	$path = $wp->request ?? '';
	$view = get_query_var( 'tfbz_discovery' );
	if ( in_array( $view, array( 'ratings', 'top-250' ), true ) && $path === $view ) {
		return $view;
	}
	if ( 'genres' === $view && 'genre' === $path ) {
		return $view;
	}
	if ( 'genre' === $view && preg_match( '~^genre/[^/]+$~D', $path ) && tfbz_discovery_term( get_query_var( 'tfbz_genre' ) ) ) {
		return $view;
	}
	return '';
}

add_action( 'pre_get_posts', static function ( $query ) {
	global $wp;
	$path = $wp->request ?? '';
	if ( $query->is_main_query() && ! is_admin() && $query->get( 'tfbz_discovery' ) &&
		preg_match( '~^(?:ratings|top-250|genre(?:/[^/]+)?)$~D', $path ) ) {
		$query->set( 'post__in', array( 0 ) );
		$query->set( 'no_found_rows', true );
	}
} );

add_filter( 'pre_handle_404', static function ( $pre, $query ) {
	if ( tfbz_discovery_view() ) {
		status_header( 200 );
		return true;
	}
	if ( 'genre' === $query->get( 'tfbz_discovery' ) && 0 === strpos( $GLOBALS['wp']->request ?? '', 'genre/' ) ) {
		$query->set_404();
		status_header( 404 );
		return true;
	}
	return $pre;
}, 10, 2 );

add_filter( 'redirect_canonical', static function ( $url ) {
	return tfbz_discovery_view() ? false : $url;
} );

add_action( 'template_redirect', static function () {
	global $wp;
	// A single-segment title alias yields to any existing page, post, archive, redirect or owned route.
	if ( ! is_404() || ! preg_match( '~^[^/]+$~D', $wp->request ?? '' ) ||
		in_array( $wp->request, array( 'ratings', 'top-250', 'genre', 'streaming', 'streaming-now' ), true ) ) {
		return;
	}
	$slug = sanitize_title_for_query( $wp->request );
	$matches = get_posts( array(
		'name' => $slug, 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 2,
	) );
	if ( 1 === count( $matches ) && $matches[0]->post_name === $slug ) {
		wp_safe_redirect( get_permalink( $matches[0] ), 301 );
		exit;
	}
}, 20 );

add_filter( 'template_include', static function ( $template ) {
	return tfbz_discovery_view() ? __DIR__ . '/discovery-template.php' : $template;
} );

function tfbz_discovery_genres(): array {
	$terms = get_terms( array( 'taxonomy' => 'tfbz_film_genre', 'hide_empty' => true ) );
	return is_array( $terms ) ? $terms : array();
}

function tfbz_discovery_genre_url( $term ): string {
	return home_url( user_trailingslashit( '/genre/' . $term->slug ) );
}

function tfbz_discovery_title(): string {
	$view = tfbz_discovery_view();
	if ( 'genre' === $view ) {
		return tfbz_discovery_term( get_query_var( 'tfbz_genre' ) )->name;
	}
	return array( 'ratings' => 'Critic & Fan Ratings', 'top-250' => 'Top 250', 'genres' => 'Browse by Genre' )[ $view ] ?? '';
}

add_filter( 'document_title_parts', static function ( $parts ) {
	$title = tfbz_discovery_title();
	if ( $title ) {
		$parts['title'] = $title;
	}
	return $parts;
} );

add_action( 'wp_enqueue_scripts', static function () {
	if ( ! tfbz_discovery_view() && ! is_singular( 'tfbz_movie' ) ) {
		return;
	}
	wp_enqueue_style( 'tfbz-discovery', plugins_url( 'discovery.css', __FILE__ ), array(), '1.3.0' );
	wp_enqueue_script( 'tfbz-discovery', plugins_url( 'discovery.js', __FILE__ ), array(), '1.3.5', true );
	if ( is_singular( 'tfbz_movie' ) ) {
		$id = (int) get_queried_object_id();
		if ( tfbz_title_has_status_panel( $id ) ) {
			wp_enqueue_script( 'tfbz-title-watch', plugins_url( 'title-watch.js', __FILE__ ), array(), '1.3.5', true );
		}
	}
} );

function tfbz_discovery_genre_links(): void {
	foreach ( tfbz_discovery_genres() as $term ) {
		printf( '<a href="%s">%s</a>', esc_url( tfbz_discovery_genre_url( $term ) ), esc_html( $term->name ) );
	}
}

add_action( 'wp_enqueue_scripts', static function () {
	if ( ! is_page( array( 'in-cinemas', 'coming-soon' ) ) || is_front_page() ) {
		return;
	}
	wp_enqueue_script( 'tfbz-release-title-links', plugins_url( 'release-links.js', __FILE__ ), array(), '1.3.3', true );
	wp_add_inline_script( 'tfbz-release-title-links', 'window.tfbzReleaseLinks = ' . wp_json_encode( array(
		'endpoint' => rest_url( 'tfbz-catalog/v1/title-links' ),
	) ) . ';', 'before' );
} );
