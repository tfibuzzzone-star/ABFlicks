<?php
/*
Plugin Name: ABFlicks Mobile
Description: ABFlicks identity, safe areas and mobile navigation.
Version: 1.0.0
*/
defined('ABSPATH') || exit;
add_filter('get_site_icon_url', static function ($url) {
    return is_admin() ? $url : plugins_url('icon.png', __FILE__);
}, 99);
add_action('wp_head', static function () {
    echo '<meta name="apple-mobile-web-app-title" content="ABFlicks">';
    echo '<style id="abflicks-design">';
    readfile(__DIR__ . '/mobile.css');
    echo '</style>';
}, 999);
add_action('wp_footer', static function () {
    echo '<script id="abflicks-app">';
    readfile(__DIR__ . '/mobile.js');
    echo '</script>';
}, 999);
