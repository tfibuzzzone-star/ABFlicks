<?php

/**
 * Resolve a planned site path to the permalink recorded during content import.
 * WordPress may choose a different slug when a page with that slug exists.
 *
 * @param string $path Planned site-relative path.
 * @return string Resolved URL, or a site URL fallback before import.
 */
function theme_site_url($path) {
  $state = get_option('generated_content_' . get_stylesheet(), array());
  return $state['routes'][$path] ?? home_url($path);
}
/**
 * Resolve both Navigation block attributes and their rendered HTML links.
 * Keeping these in sync preserves block validity in the editor.
 *
 * @param string $content Serialized native block markup.
 * @return string Markup with imported permalinks.
 */
function dsl_resolve_site_links($content) {
  $state=get_option('generated_content_'.get_stylesheet(),array());
  foreach (($state['routes'] ?? array()) as $path=>$url) {
    $content=str_replace(array('href="'.esc_attr($path).'"','"url":'.wp_json_encode($path,JSON_UNESCAPED_SLASHES)),array('href="'.esc_url($url).'"','"url":'.wp_json_encode($url,JSON_UNESCAPED_SLASHES)),$content);
  }
  return $content;
}
// Apply the route map to this theme's templates in both editor and frontend APIs.
add_filter('get_block_template',function($template){if($template && ($template->theme ?? '')===get_stylesheet())$template->content=dsl_resolve_site_links($template->content);return $template;});
add_filter('get_block_templates',function($templates){foreach($templates as $template)if(($template->theme ?? '')===get_stylesheet())$template->content=dsl_resolve_site_links($template->content);return $templates;});
