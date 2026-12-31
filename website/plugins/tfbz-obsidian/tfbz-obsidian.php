<?php
/**
 * Plugin Name: TFIBuzzZone Obsidian
 * Description: The Theater Obsidian visual system for the existing TFIBuzzZone templates.
 * Version: 0.3.0
 * Requires PHP: 7.4
 */

namespace TFIBuzzZone\Obsidian;

defined('ABSPATH') || exit;

add_filter('body_class', static function (array $classes): array {
    $classes[] = 'tfbz-obsidian';
    return $classes;
});

add_action('wp_enqueue_scripts', static function (): void {
    $base = plugin_dir_url(__FILE__) . 'assets/';
    wp_enqueue_style('tfbz-obsidian', $base . 'obsidian.css', [], '0.3.0');
    wp_enqueue_script('tfbz-obsidian', $base . 'obsidian.js', [], '0.3.0', !is_front_page());

    // Keep the existing launcher and lazy loading. The presentation build is
    // paired with the production player engine it was tested against.
    $assets = wp_json_encode([
        'playerUrl' => $base . 'player/player.js?ver=0.3.0',
        'cssUrl' => $base . 'player/player.css?ver=0.3.0',
    ], JSON_HEX_TAG | JSON_HEX_AMP);
    wp_add_inline_script('tbz-player-launcher', '
        (() => {
            const config = window.tbzPlayerConfig;
            if (!config || typeof config.playerUrl !== "string") return;
            const current = new URL(config.playerUrl, location.href);
            if (current.origin !== location.origin ||
                !current.pathname.endsWith("/tbz-player/assets/player.js") ||
                current.searchParams.get("ver") !== "1.4.9") return;
            Object.assign(config, ' . $assets . ');
        })();
    ', 'before');
}, 100);
