<?php
/**
 * Plugin Name: TFIBuzzZone Film Reporting Panels
 * Description: Displays attributed cumulative reports for the current film and refreshes the film and collection caches when source records change.
 * Version: 1.7.0
 */
defined('ABSPATH') || exit;

function tfbz_film_reporting_panel($attributes) {
    $id = absint($attributes['movie'] ?? get_the_ID());
    if (get_post_type($id) !== 'tfbz_movie') return '';
    $rows = get_posts([
        'post_type' => 'tfbz_bo_report', 'post_status' => 'publish',
        'posts_per_page' => -1, 'orderby' => 'modified', 'order' => 'DESC',
        'meta_query' => [
            ['key' => 'tfbz_record_movie_id', 'value' => $id],
            ['key' => 'tfbz_record_kind', 'value' => 'cumulative'],
            ['key' => 'tfbz_record_status', 'value' => ['estimate','verified'], 'compare' => 'IN'],
        ],
    ]);
    $html = '';
    foreach ($rows as $row) {
        $get = static function($field) use ($row) { return get_post_meta($row->ID, 'tfbz_record_' . $field, true); };
        if (!$get('publisher') || !$get('source_url') || $get('currency') !== 'INR') continue;
        $figures = [];
        foreach (['worldwide_gross'=>'Worldwide gross','india_gross'=>'India gross','india_net'=>'India net','overseas_gross'=>'Overseas gross'] as $key=>$label) {
            $amount = $get($key);
            if (is_numeric($amount) && (float)$amount > 0) $figures[] = esc_html($label) . ' ₹' . number_format_i18n((float)$amount, 2) . ' crore';
        }
        if (!$figures) continue;
        $html .= '<p>' . implode(' · ', $figures) . '</p><p><a href="' . esc_url($get('source_url')) . '">' . esc_html($get('publisher')) . '</a> · ' . esc_html($get('status')) . ' · Record updated ' . esc_html(get_post_modified_time('Y-m-d H:i', true, $row)) . ' UTC</p><p>' . esc_html($get('note')) . '</p>';
    }
    return '<section><h2>Box office</h2>' . ($html ?: '<p>No sourced cumulative gross has been published for this film.</p>') . '</section>';
}
add_shortcode('tfbz_film_reporting', 'tfbz_film_reporting_panel');

function tfbz_refresh_reporting_views($post_id) {
    $type = get_post_type($post_id);
    if (!in_array($type, ['tfbz_bo_report','tfbz_critic_review'], true)) return;
    $key = $type === 'tfbz_bo_report' ? 'tfbz_record_movie_id' : 'tfbz_review_movie_id';
    $movie = absint(get_post_meta($post_id, $key, true));
    if ($movie) clean_post_cache($movie);
    $hub = get_page_by_path($type === 'tfbz_bo_report' ? 'box-office' : 'reviews');
    if ($hub) clean_post_cache($hub->ID);
}
add_action('wp_after_insert_post', 'tfbz_refresh_reporting_views');
add_action('rest_after_insert_tfbz_bo_report', static function($post){ tfbz_refresh_reporting_views($post->ID); });
add_action('rest_after_insert_tfbz_critic_review', static function($post){ tfbz_refresh_reporting_views($post->ID); });

function tfbz_reporting_health() {
    if (!current_user_can('manage_options')) return '';
    global $shortcode_tags, $wp_query, $wp_the_query, $post;
    $out = ['cron'=>[], 'shortcodes'=>[], 'sample'=>[]];
    foreach (_get_cron_array() as $time=>$hooks) foreach ($hooks as $hook=>$events) {
        if (preg_match('/tfbz|tfibz/i', $hook)) $out['cron'][$hook] = gmdate('c', $time);
    }
    foreach ($shortcode_tags as $tag=>$cb) if (preg_match('/tfbz|tfibz/i', $tag)) $out['shortcodes'][]=$tag;
    $prior = [$wp_query,$wp_the_query,$post];
    try {
        $wp_query = $wp_the_query = new WP_Query(['post_type'=>'tfbz_movie','p'=>394]);
        if ($wp_query->have_posts()) {
            $wp_query->the_post();
            $html=apply_filters('the_content',$post->post_content);
            preg_match_all('/<(?:section|article|div|h[1-3])\b[^>]{0,220}(?:id|class)="[^"]*(?:meter|rating|boxoffice|box-office|signal|media|poster|hero|section|review)[^"]*"[^>]*>/i',$html,$parts);
            $out['sample']=array_slice(array_unique($parts[0]),0,100);
        }
    } finally { [$wp_query,$wp_the_query,$post]=$prior; if ($post) setup_postdata($post); }
    return '<pre>'.esc_html(wp_json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre>';
}
add_shortcode('tfbz_reporting_health','tfbz_reporting_health');

function tfbz_film_ratings_panel($id) {
    $critics = do_shortcode('[tfbz_live_critics movie="'.absint($id).'"]');
    if (strpos($critics,'Pending verified reviews') !== false) {
        $critics = '<h3>Critic Meter</h3><p>Awaiting the first verified numerical review. The meter opens at five independent reviews.</p>';
    }
    $reader = do_shortcode('[tfbz_live_audience movie="'.absint($id).'"]');
    if (stripos($reader,'No TFIBuzzZone reader votes') !== false) {
        $reader = '<h3>TFIBuzzZone Audience Meter</h3><p>No approved reader ratings yet. Reader submissions are closed while moderation is prepared.</p>';
    }
    $detail = get_post_meta($id,'tfbz_audience_sources',true);
    $external = '';
    if (strpos($detail,'Times of India users:') === 0 && preg_match('~https://timesofindia\.indiatimes\.com/[^\s]+~',$detail,$url)) {
        $external='<p><strong>External audience</strong> · '.esc_html(trim(str_replace($url[0],'',$detail))).' <a href="'.esc_url($url[0]).'">View publisher ratings</a></p>';
    } elseif ($page=absint(get_post_meta($id,'tfbz_rating_page_id',true))) {
        if (get_post_status($page)==='publish') $external='<p><a href="'.esc_url(get_permalink($page)).'">External platform scores and source dates</a></p>';
    }
    return '<div class="tfbzfu-ratinggrid"><article class="tfbzfu-ratingcard tfbzfu-ratingcard--critics">'.$critics.'</article><article class="tfbzfu-ratingcard tfbzfu-ratingcard--audience">'.$reader.$external.'</article></div>';
}

function tfbz_reconcile_movie_profile($html) {
    if (strpos($html,'tfbzfu-ratings-heading')===false || strpos($html,'tfbz-record-panels')!==false) return $html;
    $id = get_the_ID();
    if (get_post_type($id)!=='tfbz_movie') return $html;
    $panels = [
        'ratings'=>['tfbzfu-ratings-heading','Critic and audience ratings',tfbz_film_ratings_panel($id)],
        'boxoffice'=>['tfbzfu-bo-heading','The theatrical run',tfbz_film_reporting_panel(['movie'=>$id])]
    ];
    $shares=json_decode(get_post_meta($id,'tfbz_distribution_reports',true),true);
    if(is_array($shares)) foreach($shares as $share){
        if(empty($share['source'])||empty($share['publisher'])||!is_numeric($share['share_crore']??null))continue;
        $panels['boxoffice'][2].='<p>Original-run worldwide distributor share · ₹'.esc_html(number_format_i18n($share['share_crore'],2)).' crore · <a href="'.esc_url($share['source']).'">'.esc_html($share['publisher']).'</a></p>';
    }
    if(get_post_meta($id,'tfbz_release_status',true)==='upcoming'){
        $panels['boxoffice'][2]=str_replace('No sourced cumulative gross has been published for this film.','Theatrical gross will appear after release when a sourced report is available.',$panels['boxoffice'][2]);
    }
    $producer=get_post_meta($id,'tfbz_official_media_page',true);
    if($producer && !get_post_meta($id,'tfbz_trailer_url',true)){
        $html=str_replace('Trailer link will be added when an authoritative official upload is verified.','An official trailer upload is awaiting verification. <a href="'.esc_url($producer).'">Visit the production company’s film page</a>.',$html);
    }
    $page=absint(get_post_meta($id,'tfbz_boxoffice_page_id',true));
    if ($page && get_post_status($page)==='publish') $panels['boxoffice'][2].='<p><a href="'.esc_url(get_permalink($page)).'">Day-wise coverage and territories</a></p>';
    foreach ($panels as $anchor=>$panel) {
        if (!preg_match('~<section\b[^>]*\bid="'. $anchor .'"[^>]*>~i',$html,$match,PREG_OFFSET_CAPTURE)) continue;
        $start=$match[0][1]; $body=$start+strlen($match[0][0]); $depth=1; $offset=$body;
        while ($depth && preg_match('~</?section\b[^>]*>~i',$html,$tag,PREG_OFFSET_CAPTURE,$offset)) {
            $depth += substr($tag[0][0],0,2)==='</' ? -1 : 1;
            $offset=$tag[0][1]+strlen($tag[0][0]);
        }
        if ($depth) continue;
        $replacement=$match[0][0].'<div class="tfbzfu-sectionhead tfbz-record-panels"><h2 id="'.$panel[0].'">'.$panel[1].'</h2></div>'.$panel[2].'</section>';
        $html=substr_replace($html,$replacement,$start,$offset-$start);
    }
    return str_replace('Box office and ratings: Pending.','',$html);
}
add_filter('the_content','tfbz_reconcile_movie_profile',PHP_INT_MAX);
add_filter('do_shortcode_tag',static function($html,$tag){return $tag==='tfbz_movie_profile' ? tfbz_reconcile_movie_profile($html) : $html;},99,2);

function tfbz_reporting_sample_tests() {
    if (!current_user_can('manage_options')) return '';
    global $wp_query,$wp_the_query,$post,$wpdb;
    $out=[];
    $prior=[$wp_query,$wp_the_query,$post];
    try {
        foreach ([394,226,622,617,569] as $id) {
            $wp_query=$wp_the_query=new WP_Query(['post_type'=>'tfbz_movie','p'=>$id]);
            if (!$wp_query->have_posts()) continue;
            $wp_query->the_post();
            $html=apply_filters('the_content',$post->post_content);
            $item=['film'=>get_the_title(),'poster'=>false,'trailer'=>false];
            $poster=get_post_meta($id,'tfbz_poster_url',true);
            $trailer=get_post_meta($id,'tfbz_trailer_url',true);
            $item['poster']=$poster && strpos($html,wp_parse_url($poster,PHP_URL_PATH))!==false;
            preg_match_all('~<img[^>]*>~i',$html,$imgs);
            $item['image_tags']=array_slice($imgs[0],0,2);
            $item['external_score']=strpos($html,'External audience')!==false;
            $item['reader_status']=strpos($html,'No approved reader ratings')!==false;
            $item['trailer']=$trailer && strpos($html,substr($trailer,-11))!==false;
            foreach (['ratings','boxoffice'] as $area) {
                preg_match('~<section\b[^>]*id="'.$area.'"[^>]*>(.*?)</section>~s',$html,$m);
                $item[$area]=substr(trim(preg_replace('/\s+/',' ',wp_strip_all_tags(str_replace('>','> ',$m[1]??'')))),0,680);
            }
            $out['samples'][]=$item;
        }
    } finally { [$wp_query,$wp_the_query,$post]=$prior; if($post)setup_postdata($post); }
    $keys=$wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'tfbz%last%' OR option_name LIKE 'tfbz%sync%' OR option_name LIKE 'tfbz%feed%'");
    foreach ($keys as $k) {
        $v=get_option($k);
        if (is_array($v)) {
            $out['source health'][$k]=array_filter($v,static function($val,$key){
                return is_scalar($val) && preg_match('/^(status|checked|updated|updated_at|last_run|time|finished|seen|staged|imported|inserted|skipped|valid|errors|count|processed|matched|source_count|records)$/i',$key);
            },ARRAY_FILTER_USE_BOTH);
            $out['fields'][$k]=array_slice(array_keys($v),0,25);
        } elseif (is_string($v) && preg_match('/^\d{4}-\d\d-\d\d/',$v)) $out['source health'][$k]=$v;
    }
    return '<pre>'.esc_html(wp_json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)).'</pre>';
}
add_shortcode('tfbz_reporting_tests','tfbz_reporting_sample_tests');

function tfbz_reporting_sources_health(){
    if (!current_user_can('manage_options')) return '';
    global $shortcode_tags;
    $out=[];
    $log=get_option('tfbz_source_sync_log',[]);
    foreach (array_slice($log,0,4) as $row) if(is_array($row)) {
        $out['latest imports'][]=array_filter($row,static function($v,$k){return is_scalar($v) && !preg_match('/url|token|key|secret|auth/i',$k);},ARRAY_FILTER_USE_BOTH);
    }
    $out['approved batch']=get_option('tfbz_approved_intake_last',[]);
    $films=get_posts(['post_type'=>'tfbz_movie','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids']);
    $out['catalog']=['films'=>count($films),'posters'=>0,'videos'=>0,'missing_video'=>[]];
    foreach($films as $id){
        if(get_post_thumbnail_id($id) && get_post_meta($id,'tfbz_poster_url',true))$out['catalog']['posters']++;
        if(get_post_meta($id,'tfbz_trailer_url',true))$out['catalog']['videos']++;
        else $out['catalog']['missing_video'][]=get_the_title($id);
    }
    $out['approved inputs']=[];
    foreach(get_posts(['post_type'=>'tfbz_source_batch','post_status'=>'private','numberposts'=>5]) as $item)
        $out['approved inputs'][get_the_title($item)]=get_post_meta($item->ID,'_tfbz_inbox_result',true);
    $probe=get_transient('tfbz_film_provider_probe');
    if(false===$probe){
        $probe=[];
        foreach([394,226,622,134] as $id){
            $url=get_post_meta($id,'tfbz_trailer_url',true);
            if(!$url)continue;
            $response=wp_safe_remote_get('https://www.youtube.com/oembed?format=json&url='.rawurlencode($url),['timeout'=>4]);
            if(!is_wp_error($response)){
                $video=json_decode(wp_remote_retrieve_body($response),true);
                $probe[get_the_title($id)]=['http'=>wp_remote_retrieve_response_code($response),'video'=>$video['title']??'','channel'=>$video['author_name']??''];
            }
        }
        $url='https://boxofficewala.in/chart-widget/'.(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d').'/';
        $res=wp_safe_remote_get($url,['timeout'=>5]);
        $probe['publisher chart']=is_wp_error($res)?['error'=>$res->get_error_code()]:['http'=>wp_remote_retrieve_response_code($res),'title'=>preg_match('~<title[^>]*>(.*?)</title>~is',wp_remote_retrieve_body($res),$match)?wp_strip_all_tags($match[1]):''];
        set_transient('tfbz_film_provider_probe',$probe,HOUR_IN_SECONDS);
    }
    $out['provider checks']=$probe;
    $out['review intake']=get_option('tfbz_free_feed_last',[]);
    return '<pre>'.esc_html(wp_json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre>';
}
add_shortcode('tfbz_reporting_sources_health','tfbz_reporting_sources_health');
require_once __DIR__.'/intake.php';

add_action('init', static function(){
    foreach(['tfbz_distribution_reports','tfbz_official_media_page'] as $key){
        register_post_meta('tfbz_movie',$key,['type'=>'string','single'=>true,'show_in_rest'=>true,
            'auth_callback'=>static function($allowed,$meta,$id){return current_user_can('edit_post',$id);},
            'sanitize_callback'=>$key==='tfbz_official_media_page'?'esc_url_raw':'sanitize_text_field']);
    }
});
