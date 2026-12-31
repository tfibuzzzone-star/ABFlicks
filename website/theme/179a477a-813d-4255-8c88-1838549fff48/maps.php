<?php
add_action('after_setup_theme', function () {
    if (!class_exists('Jetpack_Options') || get_option('studio_map_token_initialized')) return;
    if (Jetpack_Options::get_option('mapbox_api_key')) {
        update_option('studio_map_token_initialized', true);
        return;
    }
    $config = json_decode(file_get_contents(__DIR__.'/maps.json'), true);
    $token = $config['publicToken'] ?? '';
    if (is_string($token) && preg_match('/^pk\.[A-Za-z0-9_.-]+$/', $token)) {
        Jetpack_Options::update_option('mapbox_api_key', $token);
        update_option('studio_map_token_initialized', true);
    }
});
add_filter('render_block_jetpack/map', function ($content, $block) {
    $a = $block['attrs'] ?? array();
    if (!in_array('studio-map', explode(' ', $a['className'] ?? ''), true)) return $content;
    $key = class_exists('Jetpack_Mapbox_Helper') ? Jetpack_Mapbox_Helper::get_access_token() : array();
    if (!empty($key['key']) && !empty($a['points'])) return $content;
    $address = $a['address'] ?? '';
    if (!$address) return $content;
    $title = $a['points'][0]['title'] ?? $a['metadata']['name'] ?? $address;
    $label = $a['metadata']['studioDirectionsLabel'] ?? __('Get directions', 'studio-site');
    $url = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address);
    $height = max(200, min(800, intval($a['mapHeight'] ?? 400)));
    return '<div class="wp-block-jetpack-map studio-map studio-map-address" style="box-sizing:border-box;width:100%;min-width:0;min-height:'.$height.'px;padding:1.5rem;border:1px solid currentColor;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center"><strong>'.esc_html($title).'</strong><p>'.esc_html($address).'</p><a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.esc_html($label).'</a></div>';
}, 10, 2);
