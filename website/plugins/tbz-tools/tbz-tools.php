<?php
/**
 * Plugin Name: TFIBuzzZone Tools
 * Description: Adds the Tools page and the browser-based TBZ Scanner.
 * Version: 0.1.0
 */
defined('ABSPATH') || exit;

register_activation_hook(__FILE__, static function () {
    if (!get_page_by_path('tools', OBJECT, 'page')) {
        wp_insert_post([
            'post_type' => 'page',
            'post_title' => 'Tools',
            'post_name' => 'tools',
            'post_content' => '[tbz_scanner]',
            'post_status' => 'draft',
        ]);
    }
});

add_shortcode('tbz_scanner', static function () {
    $base = plugin_dir_url(__FILE__) . 'assets/';
    wp_enqueue_style('tbz-scanner', $base . 'scanner.css', [], '0.1.0');
    wp_enqueue_script('tbz-scanner', $base . 'scanner.js', [], '0.1.0', true);
    $base = esc_url($base);
    ob_start();
    include __DIR__ . '/scanner-view.php';
    return ob_get_clean();
});
