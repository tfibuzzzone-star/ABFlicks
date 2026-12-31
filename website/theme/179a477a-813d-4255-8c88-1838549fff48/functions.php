<?php
/**
 * Theme setup and shared presentation for Tfibuzzzone — Telugu Cinema. Global Spotlight..
 *
 * Global styles and presets live in theme.json. The stylesheets below supply
 * bundled fonts, native block presentation, and site-specific treatments.
 *
 * @package 179a477a-813d-4255-8c88-1838549fff48
 */

// Preserve the punctuation and text glyphs authored in the block editor.
add_filter('run_wptexturize', '__return_false');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

/**
 * Expose the shared surface treatments and reusable sections in the inserter.
 */
add_action('init', function () {
  register_block_style('core/list', array(
    'name' => 'checkmark-list',
    'label' => 'Checkmark',
    'inline_style' => 'ul.is-style-checkmark-list{list-style-type:"\\2713"}ul.is-style-checkmark-list li{padding-inline-start:1ch}',
  ));
  register_block_style('core/button', array('name' => 'link', 'label' => 'Text link'));
  // Reusable typography is defined in theme.json and editable in Styles.
  register_block_style('core/paragraph', array('name' => 'eyebrow', 'label' => __('Eyebrow', '179a477a-813d-4255-8c88-1838549fff48')));
  register_block_style('core/paragraph', array('name' => 'lead', 'label' => __('Lead', '179a477a-813d-4255-8c88-1838549fff48')));
  register_block_style('core/paragraph', array('name' => 'caption', 'label' => __('Caption', '179a477a-813d-4255-8c88-1838549fff48')));
  register_block_style('core/heading', array('name' => 'display', 'label' => __('Display', '179a477a-813d-4255-8c88-1838549fff48')));
  register_block_style('core/heading', array('name' => 'editorial', 'label' => __('Editorial', '179a477a-813d-4255-8c88-1838549fff48')));
  $surfaces = array(
    'default' => 'Default surface',
    'muted' => 'Muted surface',
    'contrast' => 'Contrast surface',
  );
  foreach ($surfaces as $name => $label) {
    register_block_style('core/group', array('name' => $name, 'label' => $label));
  }
  register_block_pattern_category('179a477a-813d-4255-8c88-1838549fff48-sections', array(
    'label' => 'Tfibuzzzone — Telugu Cinema. Global Spotlight. — Sections',
  ));
});

/**
 * Load the same styles in the editor that visitors see on the site.
 */
add_action('after_setup_theme', function () {
  add_theme_support('editor-styles');
  add_editor_style(array('native.css', 'fonts.css', 'design.css'));
});

/**
 * Load native presentation first, then fonts and the site's visual treatments.
 * File modification times refresh browser caches after a stylesheet is edited.
 */
add_action('wp_enqueue_scripts', function () {
  wp_enqueue_script('studio-navigation', get_theme_file_uri('navigation.js'), array(), filemtime(get_theme_file_path('navigation.js')), true);
  foreach (array('native', 'fonts', 'design') as $name) {
    wp_enqueue_style(
      'dsl-' . $name,
      get_theme_file_uri($name . '.css'),
      array(),
      filemtime(get_theme_file_path($name . '.css'))
    );
  }
});

// Keep all blocks in inserted, unsynced patterns available for layout editing.
add_filter('block_editor_settings_all', function ($settings, $context) {
  $settings['disableContentOnlyForUnsyncedPatterns'] = true;
  // Show the homepage with its header and footer unless the user chose otherwise.
  if (
    !empty($context->post) &&
    $context->post->post_type === 'page' &&
    get_option('show_on_front') === 'page' &&
    (int) $context->post->ID === (int) get_option('page_on_front')
  ) {
    $settings['defaultRenderingMode'] = 'template-locked';
  }
  return $settings;
}, 10, 2);

// Remove serializer line breaks between tags inside Groups, keeping
// inline spacing consistent with the original composition.
add_filter('render_block_core/group', function ($content) {
  return preg_replace('/>[^\S\r\n]*[\r\n]\s*</', '><', $content);
});

require_once __DIR__ . '/site-links.php';
require_once __DIR__ . '/maps.php';
if (is_file(__DIR__ . '/fonts.php')) require_once __DIR__ . '/fonts.php';
