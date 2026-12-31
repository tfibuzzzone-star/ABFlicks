<?php
/**
 * Plugin Name: Tfibuzzzone — The Global Cinema Edit Content
 * Description: Installs the site's starter content on activation.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) { exit; }
register_activation_hook(__FILE__, static function () {
    require get_theme_file_path('import-content.php');
});
add_filter('jetpack_sync_post_meta_whitelist', static function ($keys) {
    if (!in_array('_wpcom_ai_generated_post', $keys, true)) {
        $keys[] = '_wpcom_ai_generated_post';
    }
    return $keys;
});
