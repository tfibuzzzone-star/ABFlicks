<?php
/**
 * Import the bundled starter content explicitly with WP-CLI.
 *
 * Run this file after activating the theme. It creates pages, posts, terms,
 * and featured images, then connects Reading settings and navigation.
 * Completed imports are identified per theme so repeat runs preserve edits.
 * A starter page that a new site received and nobody changed is moved aside when a new page
 * needs its address, so the new page does not get a numbered address.
 * Theme activation itself never imports content.
 */

if (!defined('ABSPATH')) { throw new RuntimeException('Run this file through WP-CLI eval-file.'); }
$directory = __DIR__;
if (get_stylesheet() !== basename($directory)) { throw new RuntimeException('Activate this theme before importing its starter content.'); }
$manifest = json_decode(file_get_contents($directory . '/content.json'), true, 32, JSON_THROW_ON_ERROR);
$key = 'generated_content_' . basename($directory);
$ids = array();
$created = array();
$contents = array();
$incomplete = array();
$generated_meta = array('_wpcom_ai_generated_post' => '1');
// Preserve content metadata during synchronization.
add_filter('jetpack_sync_post_meta_whitelist', static function ($keys) {
  if (!in_array('_wpcom_ai_generated_post', $keys, true)) $keys[] = '_wpcom_ai_generated_post';
  return $keys;
});
// Create declared categories, including archives with no sample articles.
foreach ($manifest['categories'] ?? array() as $category) {
  $term=term_exists($category['slug'],'category');
  if (!$term) $term=wp_insert_term($category['title'],'category',array('slug'=>$category['slug']));
  if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
}

// Bundled images go into the media library once, so pages keep them when the theme changes
// and the owner can find, reuse and edit them. Each copy records its file and contents, so a
// retry reuses it and a regenerated file gets a new copy. An image that cannot be added keeps
// its theme file URL and stays in the warnings until a rerun adds it.
$media_warnings = array_column((get_option($key) ?: array())['warnings'] ?? array(), null, 'file');
$media = array();
$media_attachment = static function ($relative, $alt = '', $parent = 0) use (&$media, &$media_warnings, $directory, $generated_meta) {
  if (!array_key_exists($relative, $media)) {
    $media[$relative] = 0;
    $file = $directory.'/'.$relative;
    if (!preg_match('~^assets/[a-zA-Z0-9][a-zA-Z0-9._-]*\.(jpg|jpeg|png|webp|avif|gif)$~D', $relative) || !is_file($file)) return 0;
    $source = basename($directory).':'.$relative.':'.md5_file($file);
    $found = get_posts(array('post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_generated_content_source','meta_value'=>$source,'numberposts'=>1,'fields'=>'ids'));
    if ($found) {
      $media[$relative] = (int)$found[0];
    } else {
      require_once ABSPATH.'wp-admin/includes/image.php';
      require_once ABSPATH.'wp-admin/includes/file.php';
      require_once ABSPATH.'wp-admin/includes/media.php';
      $tmp = wp_tempnam($relative);
      // Let WordPress encode PNG photographs and their sizes as WebP when supported.
      // An explicit host format mapping takes precedence. Originals remain available.
      $output_format = static function ($formats) { return $formats + array('image/png'=>'image/webp'); };
      $webp = wp_image_editor_supports(array('mime_type'=>'image/webp'));
      if ($webp) add_filter('image_editor_output_format', $output_format);
      try {
        $attachment = $tmp && copy($file, $tmp)
          ? media_handle_sideload(array('name'=>basename($relative),'tmp_name'=>$tmp),$parent,$alt !== '' ? $alt : null,array('meta_input'=>$generated_meta+array('_generated_content_source'=>$source)))
          : new WP_Error('copy_failed', 'Could not copy the file for upload.');
      } finally {
        if ($webp) remove_filter('image_editor_output_format', $output_format);
      }
      if (is_wp_error($attachment)) {
        if ($tmp) wp_delete_file($tmp);
        $media_warnings[$relative] = array('file'=>$relative,'disposition'=>'kept the theme file URL: '.$attachment->get_error_message());
        if (class_exists('WP_CLI')) WP_CLI::warning($relative.' was not added to the media library: '.$attachment->get_error_message());
        return 0;
      }
      $media[$relative] = $attachment;
    }
    unset($media_warnings[$relative]);
  }
  $id = $media[$relative];
  if ($id && $alt !== '' && get_post_meta($id,'_wp_attachment_image_alt',true) === '') update_post_meta($id,'_wp_attachment_image_alt',$alt);
  return $id;
};

// Starter pages that WordPress and hosting providers put on a new site. A page is a starter
// page only when all of these are true, so a page that the owner wrote is never moved:
// - its text is exactly a known starter text (core's Sample Page, or a host's About page);
// - it was never changed after it was published;
// - it dates from the creation of the site: at most one minute from the first post of the site.
$starter_slugs = array_unique(array('sample-page', __('sample-page'), 'about'));
$starter_text = static function ($html) {
  $text = html_entity_decode(wp_strip_all_tags((string) $html), ENT_QUOTES, 'UTF-8');
  $text = str_replace(array("\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}"), array("'", "'", '"', '"'), $text);
  return trim(preg_replace('/\s+/u', ' ', $text));
};
$sample_page_text = static function ($translate) {
  return implode(' ', array(
    $translate("This is an example page. It's different from a blog post because it will stay in one place and will show up in your site navigation (in most themes). Most people start with an About page that introduces them to potential site visitors. It might say something like this:"),
    $translate("Hi there! I'm a bike messenger by day, aspiring actor by night, and this is my website. I live in Los Angeles, have a great dog named Jack, and I like pi&#241;a coladas. (And gettin' caught in the rain.)"),
    $translate('...or something like this:'),
    $translate('The XYZ Doohickey Company was founded in 1971, and has been providing quality doohickeys to the public ever since. Located in Gotham City, XYZ employs over 2,000 people and does all kinds of awesome things for the Gotham community.'),
    sprintf($translate('As a new WordPress user, you should go to <a href="%s">your dashboard</a> to delete this page and create new pages for your content. Have fun!'), ''),
  ));
};
$starter_texts = array_map($starter_text, array(
  $sample_page_text('__'),
  $sample_page_text(static function ($text) { return $text; }),
  "This is an example of a page. Unlike posts, which are displayed on your blog's front page in the order they're published, pages are better suited for more timeless content that you want to be easily accessible, like your About or Contact information. Click the Edit link to make changes to this page or add another page.",
));
$site_created = $GLOBALS['wpdb']->get_var("SELECT post_date_gmt FROM {$GLOBALS['wpdb']->posts} ORDER BY ID ASC LIMIT 1");
// Each starter page that an import moved or tried to move, by ID, so that a host can show it.
$starter_moves = array_column((get_option($key) ?: array())['starter_pages'] ?? array(), null, 'id');

// Create missing content; WordPress chooses unique slugs where necessary.
foreach ($manifest['items'] as $item) {
  $identity = basename($directory) . ':' . $item['type'] . ':' . $item['slug'];
  $existing = get_posts(array('post_type'=>$item['type'],'post_status'=>array_keys(get_post_stati()),'meta_key'=>'_generated_content_identity','meta_value'=>$identity,'numberposts'=>1));
  if ($existing && get_post_meta($existing[0]->ID,'_generated_content_ready',true)) { $ids[$item['type'].':'.$item['slug']]=$existing[0]->ID; continue; }
  // WordPress chooses a unique slug if another site's content already exists.
  // The imported route map below keeps every new link attached to its own page.
  $content = $item['content'];
  $item_failed = false;
  // Bundled content uses ordinary theme-relative asset paths until import.
  foreach (glob($directory . '/assets/*') as $asset) {
    if (!is_file($asset)) continue;
    $relative = 'assets/' . rawurlencode(basename($asset));
    $tokens = array('src="'.$relative.'"', '"url":'.wp_json_encode($relative, JSON_UNESCAPED_SLASHES));
    if (strpos($content, $tokens[0]) === false && strpos($content, $tokens[1]) === false) continue;
    $alt = '';
    $img = new WP_HTML_Tag_Processor($content);
    while ($img->next_tag('img')) if ($img->get_attribute('src') === $relative) { $alt = trim((string)$img->get_attribute('alt')); break; }
    $attachment = $media_attachment('assets/' . basename($asset), $alt);
    $item_failed = $item_failed || isset($media_warnings['assets/' . basename($asset)]);
    // Record the library item on the image, cover and media & text blocks that show it, the way
    // the editor saves them, so they open as library images rather than external URLs.
    if ($attachment) $content = preg_replace_callback('~<!-- wp:(image|cover|media-text)(?: (\{(?:(?!-->).)*?\}))? -->(.*?)(?=<!-- /?wp:)~s', static function ($block) use ($relative, $attachment) {
      $attrs = ($block[2] ?? '') !== '' ? json_decode($block[2], true) : array();
      $key = $block[1] === 'media-text' ? 'mediaId' : 'id';
      if (!is_array($attrs) || !empty($attrs[$key])) return $block[0];
      $img = new WP_HTML_Tag_Processor($block[3]);
      do { if (!$img->next_tag('img')) return $block[0]; } while ($img->get_attribute('src') !== $relative);
      $img->add_class('wp-image-'.$attachment);
      if ($block[1] === 'media-text') $img->add_class('size-'.($attrs['mediaSizeSlug'] ?? 'full'));
      $size = $attrs[$block[1] === 'media-text' ? 'mediaSizeSlug' : 'sizeSlug'] ?? 'full';
      $size_url = wp_get_attachment_image_url($attachment, $size);
      if ($size_url) $img->set_attribute('src', $size_url);
      // Only the id goes in; the authored attributes keep their exact text.
      $insert = '"'.$key.'":'.$attachment.($block[1] === 'media-text' && !isset($attrs['mediaType']) ? ',"mediaType":"image"' : '');
      $comment = $attrs === array() ? '{'.$insert.'}' : '{'.$insert.','.substr($block[2], 1);
      if ($size_url && $block[1] === 'cover') $comment = str_replace('"url":'.wp_json_encode($relative, JSON_UNESCAPED_SLASHES), '"url":'.wp_json_encode($size_url, JSON_UNESCAPED_SLASHES), $comment);
      return '<!-- wp:'.$block[1].' '.$comment.' -->'.$img->get_updated_html();
    }, $content);
    $url = $attachment ? wp_get_attachment_url($attachment) : get_theme_file_uri($relative);
    $content = str_replace($tokens, array('src="'.esc_url($url).'"', '"url":'.wp_json_encode($url, JSON_UNESCAPED_SLASHES)), $content);
  }
  // A planned date later than now would schedule the post instead of publishing it.
  $date = isset($item['date']) ? min($item['date'].' 12:00:00', current_time('mysql')) : current_time('mysql');
  // A starter page can hold the address that this page needs. Move it aside so the new page
  // takes that address: to the trash, or to a draft at another address when the trash is off.
  // A starter page that is the front or posts page, or that has child pages, stays, and
  // WordPress gives the new page a numbered address.
  $held = null;
  $held_status = '';
  if (!$existing && $item['type']==='page' && in_array($item['slug'], $starter_slugs, true)) {
    $held = get_page_by_path($item['slug'], OBJECT, 'page');
    if (!$held || $held->post_status !== 'publish' || $held->post_modified_gmt !== $held->post_date_gmt
      || !$site_created || abs(strtotime($held->post_date_gmt) - strtotime($site_created)) > 60
      || !in_array($starter_text($held->post_content), $starter_texts, true)
      || get_post_meta($held->ID, '_generated_content_identity', true)
      || in_array($held->ID, array((int)get_option('page_on_front'), (int)get_option('page_for_posts')), true)
      || get_posts(array('post_type'=>'page','post_parent'=>$held->ID,'post_status'=>'any','numberposts'=>1,'fields'=>'ids'))) {
      $held = null;
    } else {
      $held_status = EMPTY_TRASH_DAYS ? 'trash' : 'draft';
      $moved = EMPTY_TRASH_DAYS
        ? wp_trash_post($held->ID)
        : wp_update_post(array('ID'=>$held->ID,'post_status'=>'draft','post_name'=>$item['slug'].'-sample'));
      if (!$moved) {
        $starter_moves[$held->ID] = array('id'=>$held->ID,'title'=>$held->post_title,'address'=>'/'.$item['slug'].'/','status'=>'publish','disposition'=>'kept: the page could not be moved, so the new page has a numbered address');
        if (class_exists('WP_CLI')) WP_CLI::warning('The '.$item['slug'].' page could not be moved aside, so the new page has a numbered address.');
        $held = null;
      }
    }
  }
  // Put a moved starter page back where it was.
  $restore_held = static function () use (&$held, $item) {
    if (!$held) return;
    if (get_post_status($held->ID) === 'trash') {
      add_filter('wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3);
      wp_untrash_post($held->ID);
      remove_filter('wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10);
    } else {
      wp_update_post(array('ID'=>$held->ID,'post_status'=>'publish','post_name'=>$item['slug']));
    }
    $held = null;
  };
  $id = $existing ? $existing[0]->ID : wp_insert_post(wp_slash(array('post_type'=>$item['type'],'post_author'=>get_current_user_id() ?: (int)(get_users(array('role'=>'administrator','number'=>1,'fields'=>'ID'))[0]??0),'post_status'=>'publish','post_name'=>$item['slug'],'post_title'=>$item['title'],'post_content'=>$content,'post_excerpt'=>$item['excerpt'] ?? '', 'post_date'=>$date,'meta_input'=>array('_generated_content_identity'=>$identity,'_wp_page_template'=>$item['type']==='page'?'page-no-title':'default')+$generated_meta)), true);
  if (is_wp_error($id)) { $restore_held(); throw new RuntimeException($id->get_error_message()); }
  if ($held) {
    if (get_post_field('post_name', $id) === $item['slug']) {
      $starter_moves[$held->ID] = array('id'=>$held->ID,'title'=>$held->post_title,'address'=>'/'.$item['slug'].'/','status'=>$held_status,'disposition'=>$held_status === 'trash' ? 'moved to the trash' : 'unpublished as a draft at /'.$item['slug'].'-sample/');
      if (class_exists('WP_CLI')) WP_CLI::log('The starter page at /'.$item['slug'].'/ was moved aside: '.$starter_moves[$held->ID]['disposition'].'.');
    } else {
      // Another post holds the address, so the move gives nothing: the starter page goes back.
      $restore_held();
    }
  }
  $ids[$item['type'].':'.$item['slug']]=$id;
  $created[]=$id;
  $contents[$id]=$content;

  // Attach the article's category and optional tags using native taxonomies.
  if (isset($item['category'])) {
    $term=term_exists($item['category'],'category');
    if (!$term) $term=wp_insert_term(ucwords(str_replace('-',' ',$item['category'])),'category',array('slug'=>$item['category']));
    if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
    wp_set_post_terms($id,array((int)$term['term_id']),'category');
  }
  if (!empty($item['tags'])) {
    $terms=array();
    foreach($item['tags'] as $tag) {
      $term=term_exists($tag,'post_tag');
      if(!$term)$term=wp_insert_term(ucwords(str_replace('-',' ',$tag)),'post_tag',array('slug'=>$tag));
      if(is_wp_error($term))throw new RuntimeException($term->get_error_message());
      $terms[]=(int)$term['term_id'];
    }
    wp_set_post_terms($id,$terms,'post_tag');
  }

  // Featured images come from the same media library copies as the content images.
  if (!empty($item['featuredImage']) && !has_post_thumbnail($id)) {
    $attachment=$media_attachment($item['featuredImage'],'',$id);
    if ($attachment) set_post_thumbnail($id,$attachment);
    $item_failed = $item_failed || isset($media_warnings[$item['featuredImage']]);
  }
  // An item with an image that failed stays unfinished, so a rerun retries it.
  if ($item_failed) $incomplete[$id]=true;
}

// Connect the static homepage and optional posts page through Reading settings.
update_option('show_on_front','page');
update_option('page_on_front',$ids['page:'.$manifest['frontPage']]);
update_option('page_for_posts',$manifest['postsPage'] ? $ids['page:'.$manifest['postsPage']] : 0);
update_option('blogname',$manifest['brandName'] ?? $manifest['title']);
update_option('posts_per_page',$manifest['postsPerPage']);
if (!get_option('permalink_structure')) update_option('permalink_structure','/posts/%postname%/');
flush_rewrite_rules();

// Record real permalinks, including slugs chosen to avoid existing content.
$routes=array('/'=>home_url('/'));
foreach ($manifest['categories'] ?? array() as $category) {
  $term=get_term_by('slug',$category['slug'],'category');
  if ($term) { $url=get_term_link($term); if (!is_wp_error($url)) $routes['/category/'.$category['slug'].'/']=$url; }
}
foreach ($manifest['items'] as $item) {
  if ($item['type']==='page' && $item['slug']==='home') continue;
  $path=$item['type']==='post'?'/posts/'.$item['slug'].'/':'/'.$item['slug'].'/';
  $routes[$path]=get_permalink($ids[$item['type'].':'.$item['slug']]);
  foreach(array('category'=>isset($item['category'])?array($item['category']):array(),'post_tag'=>$item['tags']??array()) as $taxonomy=>$slugs)foreach($slugs as $term_slug) {
    $term=get_term_by('slug',$term_slug,$taxonomy);
    if($term){$url=get_term_link($term);if(!is_wp_error($url))$routes['/'.($taxonomy==='post_tag'?'tag':'category').'/'.$term_slug.'/']=$url;}
  }
}
// Resolve links only in newly imported content, then mark each item complete.
foreach ($created as $id) {
  $body=$contents[$id];
  foreach($routes as $path=>$url) $body=str_replace(array('href="'.esc_attr($path).'"','"url":'.wp_json_encode($path,JSON_UNESCAPED_SLASHES)),array('href="'.esc_url($url).'"','"url":'.wp_json_encode($url,JSON_UNESCAPED_SLASHES)),$body);
  if (!empty($block_ids)) $body=strtr($body,$block_ids);
  $updated=wp_update_post(wp_slash(array('ID'=>$id,'post_content'=>$body)),true);
  if (is_wp_error($updated)) throw new RuntimeException($updated->get_error_message());
  if (empty($incomplete[$id])) update_post_meta($id,'_generated_content_ready',true);
}
// Publish the completed import only after every item is ready; retries recover partial imports.
update_option($key,array('ids'=>$ids,'routes'=>$routes,'warnings'=>array_values($media_warnings),'starter_pages'=>array_values($starter_moves)),false);

// WordPress's starter post would sit among the generated ones. Trash it, with its sample comment,
// once the import that adds posts completes, while it is untouched and the only other post.
// It is ID 1 with the default slug; with trash disabled wp_trash_post() deletes for good, so leave it.
$starter = get_post(1);
if (
  EMPTY_TRASH_DAYS && array_filter($created, static fn($id) => get_post_type($id) === 'post')
  && $starter && $starter->post_status === 'publish' && $starter->post_modified_gmt === $starter->post_date_gmt
  && in_array($starter->post_name, array('hello-world', sanitize_title(_x('hello-world', 'Default post slug'))), true)
) {
  $others = get_posts(array('post_type'=>'post','post_status'=>'any','numberposts'=>2,'fields'=>'ids','meta_key'=>'_generated_content_identity','meta_compare'=>'NOT EXISTS'));
  if (count($others) === 1 && (int) $others[0] === 1) wp_trash_post(1);
}

// Import branding once. Keep a logo/icon the owner chose, including on repeated imports.
// One this importer set and the owner has since cleared stays cleared.
$branding = get_option($key . '_branding', array());
foreach (array('siteLogo' => 'custom_logo', 'siteIcon' => 'site_icon') as $field => $setting) {
    $relative = $manifest[$field] ?? '';
    if (!preg_match('~^assets/[a-zA-Z0-9][a-zA-Z0-9._-]*\.(png|jpg|jpeg|webp|avif|gif)$~D', $relative)
        || !is_file($directory . '/' . $relative)) {
        continue;
    }
    $current = (int) ($setting === 'custom_logo' ? get_theme_mod('custom_logo') : get_option('site_icon'));
    if ($current ? $current !== (int) ($branding[$field] ?? 0) : !empty($branding[$field . 'Applied'])) {
        continue;
    }
    $attachment = (int) ($branding[$field] ?? 0);
    if (!$attachment || !get_post($attachment) || get_post_status($attachment) === 'trash') {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        $tmp = wp_tempnam();
        if (!$tmp || !copy($directory . '/' . $relative, $tmp)) {
            if ($tmp && is_file($tmp)) {
                unlink($tmp);
            }
            continue;
        }
        $attachment = media_handle_sideload(
            array('name' => basename($relative), 'tmp_name' => $tmp),
            0,
            $field === 'siteLogo' ? $manifest['brandName'] : 'Site icon',
            array('meta_input' => $generated_meta)
        );
        if (is_wp_error($attachment)) {
            if (is_file($tmp)) {
                unlink($tmp);
            }
            continue;
        }
        $branding[$field] = $attachment;
        update_option($key . '_branding', $branding, false);
    }
    if ($setting === 'custom_logo') {
        set_theme_mod('custom_logo', $attachment);
    } else {
        update_option('site_icon', $attachment);
    }
    $branding[$field . 'Applied'] = true;
    update_option($key . '_branding', $branding, false);
}
