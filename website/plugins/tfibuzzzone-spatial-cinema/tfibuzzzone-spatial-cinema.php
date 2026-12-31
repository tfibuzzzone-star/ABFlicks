<?php
/**
 * Plugin Name: TFIBuzzZone Spatial Cinema
 * Description: Desktop homepage presentation for TFIBuzzZone's existing cinema shelves.
 * Version: 0.4.0
 * Requires PHP: 7.4
 */

namespace TFIBuzzZone\SpatialCinema;

defined('ABSPATH') || exit;

function enabled(): bool {
    return is_front_page() && !is_feed();
}

add_filter('body_class', static function (array $classes): array {
    if (enabled()) {
        $classes[] = 'tfbz-spatial-stage';
    }
    return $classes;
});

add_action('wp_head', static function (): void {
    if (!enabled()) {
        return;
    }

    // These rules must be available before the browser parses the hero markup.
    echo '<style id="tfbz-spatial-critical">';
    readfile(__DIR__ . '/assets/desktop.css');
    echo '</style>';
    wp_print_inline_script_tag(file_get_contents(__DIR__ . '/assets/capture-ratings.js'), [
        'id' => 'tfbz-spatial-capture-ratings',
    ]);
}, 99);

add_action('wp_enqueue_scripts', static function (): void {
    if (!enabled()) {
        return;
    }

    wp_enqueue_script(
        'tfbz-spatial-cinema',
        plugins_url('assets/spatial.js', __FILE__),
        [],
        '0.4.0',
        true
    );
});

add_action('wp_footer', static function (): void {
    if (!enabled()) {
        return;
    }

    wp_print_inline_script_tag(wp_json_encode(
        upcoming_films(),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '[]', ['id' => 'tfbz-spatial-upcoming', 'type' => 'application/json']);
}, 5);

/** Read the same published movie records used by the central catalog. */
function upcoming_films(): array {
    $today = current_time('Y-m-d');
    $films = get_posts([
        'post_type'              => 'tfbz_movie',
        'post_status'            => 'publish',
        'posts_per_page'         => 36,
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
        'suppress_filters'       => false,
        'orderby'                => ['release' => 'ASC', 'ID' => 'ASC'],
        'meta_query'             => [
            'release' => [
                'key' => 'tfbz_release_date',
                'value' => $today,
                'compare' => '>=',
                'type' => 'DATE',
            ],
            ['key' => 'tfbz_release_status', 'value' => 'upcoming'],
            ['key' => 'tfbz_original_language', 'value' => 'Telugu'],
        ],
    ]);

    $result = [];
    foreach ($films as $film) {
        $date = (string) get_post_meta($film->ID, 'tfbz_release_date', true);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < $today) {
            continue;
        }

        $release_source = esc_url_raw((string) get_post_meta($film->ID, 'tfbz_source_url', true), ['https']);
        if (wp_parse_url($release_source, PHP_URL_SCHEME) !== 'https'
            || !wp_parse_url($release_source, PHP_URL_HOST)) {
            continue;
        }

        $attachment = wp_get_attachment_image_src(get_post_thumbnail_id($film), 'full');
        $valid_attachment = $attachment && $attachment[1] >= 340 && $attachment[2] >= 500
            && $attachment[1] / $attachment[2] >= .54 && $attachment[1] / $attachment[2] <= .78;
        $source = $valid_attachment ? $attachment[0] : get_post_meta($film->ID, 'tfbz_poster_url', true);
        $source = esc_url_raw((string) $source, ['https']);
        $host = wp_parse_url($source, PHP_URL_HOST);
        $path = (string) wp_parse_url($source, PHP_URL_PATH);
        $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);

        // Local media and actual TMDB poster renditions. Trailer thumbnails and
        // generic stock artwork do not qualify as theatrical key art.
        if (!$source || !preg_match('/\.(?:avif|webp|png|jpe?g)$/i', $path)
            || preg_match('/placeholder|blank|spacer|default/i', $path)
            || !($host === $site_host || ($host === 'image.tmdb.org'
                && preg_match('~^/t/p/(?:w500|w780|original)/~', $path)))) {
            continue;
        }

        $result[] = [
            'url' => get_permalink($film),
            'title' => wp_strip_all_tags(get_the_title($film)),
            'poster' => $source,
            'date' => $date,
        ];
    }

    return $result;
}
