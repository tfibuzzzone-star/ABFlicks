<?php
/**
 * Plugin Name: TFIBuzzZone Movie Grid Standard
 * Description: Sets 30 records per page for movie-only taxonomy archives and movie archive/search, without changing news pagination.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query()) return;
    $movie_tax = array('tfbz_film_language','tfbz_film_genre','tfbz_film_year','tfbz_film_actor','tfbz_film_director');
    $is_movie_search = $q->is_search() && ($q->get('post_type') === 'tfbz_movie' || $q->get('post_type') === array('tfbz_movie'));
    if ($q->is_tax($movie_tax) || $q->is_post_type_archive('tfbz_movie') || $is_movie_search) {
        $q->set('post_type', 'tfbz_movie');
        $q->set('posts_per_page', 30);
        $q->set('posts_per_archive_page', 30);
        $q->set('nopaging', false);
    }
}, 99);
