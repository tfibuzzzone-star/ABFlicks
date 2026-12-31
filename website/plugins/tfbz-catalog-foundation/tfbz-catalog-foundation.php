<?php
/**
 * Plugin Name: TFIBuzzZone Catalog Foundation
 * Description: Extends the existing TFIBuzzZone Movie and People post types with film-year/cast/director taxonomies, searchable film catalog and structured reporting records without replacing Film Universe.
 * Version: 1.0.3
 * Author: TFIBuzzZone
 * Requires PHP: 7.4
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'TFBZ_CAT_VERSION', '1.0.3' );

/** Preserve the existing Film Universe CPT and its Genre/Language taxonomies. */
function tfbz_cat_register_taxonomies() {
    if ( ! post_type_exists( 'tfbz_movie' ) ) { return; }
    $defs = array(
        'tfbz_film_year'     => array( 'name' => 'Release Years', 'singular' => 'Release Year', 'rest' => 'film_years', 'rewrite' => 'film-year', 'hierarchical' => true ),
        'tfbz_film_actor'    => array( 'name' => 'Actors', 'singular' => 'Actor', 'rest' => 'film_actors', 'rewrite' => 'film-actor', 'hierarchical' => false ),
        'tfbz_film_director' => array( 'name' => 'Directors', 'singular' => 'Director', 'rest' => 'film_directors', 'rewrite' => 'film-director', 'hierarchical' => false ),
    );
    foreach ( $defs as $slug => $d ) {
        if ( taxonomy_exists( $slug ) ) { register_taxonomy_for_object_type( $slug, 'tfbz_movie' ); continue; }
        register_taxonomy( $slug, array( 'tfbz_movie' ), array(
            'labels' => array( 'name' => $d['name'], 'singular_name' => $d['singular'] ),
            'public' => true, 'publicly_queryable' => true, 'show_ui' => true,
            'show_admin_column' => true, 'show_in_rest' => true,
            'hierarchical' => $d['hierarchical'], 'rest_base' => $d['rest'],
            'rewrite' => array( 'slug' => $d['rewrite'], 'with_front' => false ),
        ) );
    }
}
add_action( 'init', 'tfbz_cat_register_taxonomies', 40 );

function tfbz_cat_valid_iso_date( $raw ) {
    if ( ! is_string( $raw ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m ) ) { return false; }
    return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}
function tfbz_cat_year_from_date( $raw ) {
    return tfbz_cat_valid_iso_date( $raw ) ? substr( $raw, 0, 4 ) : '';
}
function tfbz_cat_credit_type( $role ) {
    $s = strtolower( trim( (string) $role ) );
    if ( preg_match( '/\b(?:actor|actress|cast|cameo|lead|supporting role)\b/', $s ) ) { return 'actor'; }
    if ( preg_match( '/\bdirector\b/', $s ) && ! preg_match( '/\b(?:music|art|casting|assistant|associate|stunt|second unit|photography)\s+director\b|\bdirector\s+of\b/', $s ) ) { return 'director'; }
    return '';
}
function tfbz_cat_sync_movie_terms( $post_id ) {
    $post_id = (int) $post_id;
    if ( ! $post_id || get_post_type( $post_id ) !== 'tfbz_movie' ) { return; }
    $year = tfbz_cat_year_from_date( (string) get_post_meta( $post_id, 'tfbz_release_date', true ) );
    if ( $year && taxonomy_exists( 'tfbz_film_year' ) ) {
        wp_set_object_terms( $post_id, array( $year ), 'tfbz_film_year', false );
    }
    $raw = get_post_meta( $post_id, 'tfbz_credits', true );
    if ( is_string( $raw ) ) { $raw = json_decode( $raw, true ); }
    if ( ! is_array( $raw ) ) { return; }
    $actors = array(); $directors = array();
    foreach ( $raw as $credit ) {
        if ( ! is_array( $credit ) || empty( $credit['person_id'] ) ) { continue; }
        $person = get_post( (int) $credit['person_id'] );
        if ( ! $person || $person->post_type !== 'tfbz_person' ) { continue; }
        $kind = tfbz_cat_credit_type( $credit['role'] ?? '' );
        if ( $kind === 'actor' ) { $actors[] = $person->post_title; }
        if ( $kind === 'director' ) { $directors[] = $person->post_title; }
    }
    if ( $actors && taxonomy_exists( 'tfbz_film_actor' ) ) {
        wp_set_object_terms( $post_id, array_values( array_unique( $actors ) ), 'tfbz_film_actor', false );
    }
    if ( $directors && taxonomy_exists( 'tfbz_film_director' ) ) {
        wp_set_object_terms( $post_id, array_values( array_unique( $directors ) ), 'tfbz_film_director', false );
    }
}
add_action( 'save_post_tfbz_movie', function( $post_id, $post, $update ) {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
    tfbz_cat_sync_movie_terms( $post_id );
}, 90, 3 );

/** Sync on meta edits as well as post saves; Film Universe may save credits after save_post. */
function tfbz_cat_meta_changed( $meta_id, $object_id, $meta_key, $meta_value ) {
    if ( ( $meta_key === 'tfbz_release_date' || $meta_key === 'tfbz_credits' ) && get_post_type( $object_id ) === 'tfbz_movie' ) {
        tfbz_cat_sync_movie_terms( $object_id );
    }
}
add_action( 'added_post_meta', 'tfbz_cat_meta_changed', 25, 4 );
add_action( 'updated_post_meta', 'tfbz_cat_meta_changed', 25, 4 );

/** One-time safe migration of *existing* movies. Never creates new films. */
function tfbz_cat_backfill_existing_movies() {
    if ( get_option( 'tfbz_catalog_backfill_100' ) ) { return; }
    if ( ! post_type_exists( 'tfbz_movie' ) || ! taxonomy_exists( 'tfbz_film_year' ) ) { return; }
    $ids = get_posts( array( 'post_type' => 'tfbz_movie', 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'fields' => 'ids', 'posts_per_page' => 300, 'no_found_rows' => true ) );
    foreach ( $ids as $id ) { tfbz_cat_sync_movie_terms( (int) $id ); }
    // If film collection grows beyond 300, a future batch upgrade can process the rest.
    update_option( 'tfbz_catalog_backfill_100', array( 'at' => gmdate( 'c' ), 'processed' => count( $ids ), 'complete' => count( $ids ) < 300 ), false );
}
add_action( 'init', 'tfbz_cat_backfill_existing_movies', 99 );

function tfbz_cat_filter_select( $id, $name, $label, $taxonomy, $selected ) {
    if ( ! taxonomy_exists( $taxonomy ) ) { return ''; }
    $terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 200 ) );
    if ( is_wp_error( $terms ) ) { $terms = array(); }
    if ( $taxonomy === 'tfbz_film_year' ) { usort( $terms, function( $a, $b ) { return strcmp( $b->name, $a->name ); } ); }
    $out = '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">All ' . esc_html( $label ) . '</option>';
    foreach ( $terms as $term ) {
        $out .= '<option value="' . esc_attr( $term->slug ) . '"' . selected( $selected, $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
    }
    return $out . '</select>';
}
function tfbz_cat_catalog_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'per_page' => 12 ), $atts, 'tfbz_movie_catalog' );
    $per_page = min( 36, max( 1, (int) $atts['per_page'] ) );
    $map = array(
        'tfbz_year' => 'tfbz_film_year', 'tfbz_language' => 'tfbz_film_language',
        'tfbz_genre' => 'tfbz_film_genre', 'tfbz_actor' => 'tfbz_film_actor', 'tfbz_director' => 'tfbz_film_director',
    );
    $chosen = array(); $tax_query = array( 'relation' => 'AND' );
    foreach ( $map as $param => $taxonomy ) {
        $chosen[$param] = isset( $_GET[$param] ) && is_scalar( $_GET[$param] ) ? sanitize_title( wp_unslash( $_GET[$param] ) ) : '';
        if ( $chosen[$param] && taxonomy_exists( $taxonomy ) ) { $tax_query[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => array( $chosen[$param] ) ); }
    }
    $q = isset( $_GET['tfbz_q'] ) && is_scalar( $_GET['tfbz_q'] ) ? sanitize_text_field( wp_unslash( $_GET['tfbz_q'] ) ) : '';
    $q = substr( $q, 0, 120 );
    $release_raw=isset($_GET['tfbz_release']) ? $_GET['tfbz_release'] : (isset($_GET['release'])?$_GET['release']:'');
    $release=(is_scalar($release_raw)&&in_array(sanitize_key(wp_unslash($release_raw)),array('upcoming','released'),true))?sanitize_key(wp_unslash($release_raw)):'';
    $page = isset( $_GET['tfbz_page'] ) ? min( 1000, max( 1, absint( $_GET['tfbz_page'] ) ) ) : 1;
    $args = array( 'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'posts_per_page' => $per_page, 'paged' => $page, 's' => $q, 'orderby' => 'title', 'order' => 'ASC' );
    if ( count( $tax_query ) > 1 ) { $args['tax_query'] = $tax_query; }
    if ( $release ) { $args['meta_query'] = array( array( 'key' => 'tfbz_release_status', 'value' => $release ) ); }
    $args['tfbz_newest'] = true; $args['orderby'] = 'title'; unset( $args['order'] ); if ( ! function_exists( 'tfbz_cat_newest_clauses' ) ) { function tfbz_cat_newest_clauses( $c, $wq ) { if ( ! $wq->get( 'tfbz_newest' ) ) { return $c; } global $wpdb; $c['join'] .= " LEFT JOIN {$wpdb->postmeta} tfbz_rd ON ( tfbz_rd.post_id = {$wpdb->posts}.ID AND tfbz_rd.meta_key = 'tfbz_release_date' )"; $c['orderby'] = "( tfbz_rd.meta_value IS NULL OR tfbz_rd.meta_value = '' ) ASC, tfbz_rd.meta_value DESC, {$wpdb->posts}.post_title ASC"; return $c; } add_filter( 'posts_clauses', 'tfbz_cat_newest_clauses', 10, 2 ); } // TFIBuzzZone: newest first, undated last (30 Nov 2026)
    $results = new WP_Query( $args );
    $target = get_permalink( get_queried_object_id() );
    if ( ! $target ) { $target = home_url( '/movies/' ); }
    $out = '<section class="tfbz-cat" aria-label="Browse the movie database"><h2 class="tfbz-cat-heading">Explore films</h2>';
    $out .= '<form class="tfbz-cat-form" action="' . esc_url( $target ) . '" method="get" role="search">';
    $out .= '<div class="tfbz-cat-field tfbz-cat-wide"><label for="tfbz-cat-q">Movie title or keyword</label><input id="tfbz-cat-q" name="tfbz_q" type="search" maxlength="120" value="' . esc_attr( $q ) . '" placeholder="Search movies"/></div>';
    $out .= '<div class="tfbz-cat-field">' . tfbz_cat_filter_select( 'tfbz-cat-year', 'tfbz_year', 'Year', 'tfbz_film_year', $chosen['tfbz_year'] ) . '</div>';
    $out .= '<div class="tfbz-cat-field">' . tfbz_cat_filter_select( 'tfbz-cat-language', 'tfbz_language', 'Language', 'tfbz_film_language', $chosen['tfbz_language'] ) . '</div>';
    $out .= '<div class="tfbz-cat-field">' . tfbz_cat_filter_select( 'tfbz-cat-genre', 'tfbz_genre', 'Genre', 'tfbz_film_genre', $chosen['tfbz_genre'] ) . '</div>';
    $out .= '<div class="tfbz-cat-field">' . tfbz_cat_filter_select( 'tfbz-cat-actor', 'tfbz_actor', 'Actor', 'tfbz_film_actor', $chosen['tfbz_actor'] ) . '</div>';
    $out .= '<div class="tfbz-cat-field">' . tfbz_cat_filter_select( 'tfbz-cat-director', 'tfbz_director', 'Director', 'tfbz_film_director', $chosen['tfbz_director'] ) . '</div>';
    $out .= '<div class="tfbz-cat-field"><label for="tfbz-cat-release">Release status</label><select id="tfbz-cat-release" name="tfbz_release"><option value="">All statuses</option><option value="released"' . selected( $release, 'released', false ) . '>Released</option><option value="upcoming"' . selected( $release, 'upcoming', false ) . '>Upcoming</option></select></div>';
    $out .= '<div class="tfbz-cat-controls"><button type="submit">Search films</button><a href="' . esc_url( $target ) . '">Clear filters</a></div></form>';
    $out .= '<p class="tfbz-cat-summary">' . esc_html( number_format_i18n( (int) $results->found_posts ) ) . ' film(s) found</p>';
    if ( ! $results->have_posts() ) {
        $out .= '<p class="tfbz-cat-empty">No movies match those filters. Try a different year or remove a filter.</p>';
    } else {
        $out .= '<div class="tfbz-cat-grid">';
        while ( $results->have_posts() ) { $results->the_post();
            $id = get_the_ID(); $date = (string) get_post_meta( $id, 'tfbz_release_date', true );
            $year = tfbz_cat_year_from_date( $date );
            $poster = get_the_post_thumbnail( $id, 'medium_large', array( 'loading' => 'lazy', 'alt' => get_the_title() ) );
            $genre = get_the_terms( $id, 'tfbz_film_genre' );
            $genres = ! is_wp_error( $genre ) && $genre ? implode( ' · ', array_map( function($t){ return $t->name; }, $genre ) ) : '';
            $out .= '<article class="tfbz-cat-card"><a href="' . esc_url( get_permalink() ) . '" class="tfbz-cat-card-link">';
            $out .= $poster ? '<div class="tfbz-cat-poster">' . $poster . '</div>' : '<div class="tfbz-cat-poster tfbz-cat-no-poster" aria-hidden="true"><span class="tfbz-cat-faux-brand">TFIBUZZZONE <b>✦</b> FILM ARCHIVE</span><strong class="tfbz-cat-faux-name">' . esc_html( get_the_title() ) . '</strong><span class="tfbz-cat-faux-year">' . esc_html( $year ) . '</span></div>';
            $out .= '<div class="tfbz-cat-card-copy"><h3>' . esc_html( get_the_title() ) . '</h3><p>' . esc_html( trim( $year . ( $genres ? ' · ' . $genres : '' ) ) ) . '</p></div></a></article>';
        }
        wp_reset_postdata(); $out .= '</div>';
    }
    if ( $results->max_num_pages > 1 ) {
        $params = array_filter( array_merge( $chosen, array( 'tfbz_q' => $q, 'tfbz_release' => $release ) ) );
        $out .= '<nav class="tfbz-cat-pager" aria-label="Movie results pages">';
        for ( $p = max( 1, $page - 2 ); $p <= min( $results->max_num_pages, $page + 2 ); $p++ ) {
            $url = add_query_arg( array_merge( $params, array( 'tfbz_page' => $p ) ), $target );
            $out .= '<a ' . ( $p === $page ? 'aria-current="page" ' : '' ) . 'href="' . esc_url( $url ) . '">' . esc_html( (string) $p ) . '</a>';
        }
        $out .= '</nav>';
    }
    return $out . '</section>';
}
add_shortcode( 'tfbz_movie_catalog', 'tfbz_cat_catalog_shortcode' );

function tfbz_cat_years_shortcode() {
    $terms = get_terms( array( 'taxonomy' => 'tfbz_film_year', 'hide_empty' => true, 'number' => 100 ) );
    if ( is_wp_error( $terms ) || ! $terms ) { return '<p>Year-wise listings will appear as movies are added.</p>'; }
    usort( $terms, function($a,$b){ return strcmp($b->name,$a->name); } );
    $url = home_url( '/movies/' );
    $out = '<nav class="tfbz-cat-years" aria-label="Browse films by release year"><h2>Movies by year</h2><div class="tfbz-cat-years-grid">';
    foreach ( $terms as $term ) { $out .= '<a href="' . esc_url( add_query_arg( 'tfbz_year', $term->slug, $url ) ) . '">' . esc_html( $term->name ) . '<span>' . esc_html( number_format_i18n( $term->count ) ) . ' films</span></a>'; }
    return $out . '</div></nav>';
}
add_shortcode( 'tfbz_movie_years', 'tfbz_cat_years_shortcode' );

function tfbz_cat_enqueue_styles() {
    if ( is_admin() ) { return; }
    wp_enqueue_style( 'tfbz-catalog', plugin_dir_url( __FILE__ ) . 'catalog.css', array(), TFBZ_CAT_VERSION );
}
add_action( 'wp_enqueue_scripts', 'tfbz_cat_enqueue_styles' );

function tfbz_cat_admin_notice() {
    if ( ! current_user_can( 'edit_posts' ) || ! isset( $_GET['post_type'] ) || sanitize_key( wp_unslash( $_GET['post_type'] ) ) !== 'tfbz_movie' ) { return; }
    echo '<div class="notice notice-info"><p>TFIBuzzZone Catalog Foundation: Year, Actor and Director terms are automatically derived from each movie’s existing release date and linked People credits. Keep using the existing Movie fields; no duplicate data entry is needed.</p></div>';
}
add_action( 'admin_notices', 'tfbz_cat_admin_notice' );
