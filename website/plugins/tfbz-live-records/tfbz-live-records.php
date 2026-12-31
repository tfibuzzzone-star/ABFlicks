<?php
/**
 * Plugin Name: TFIBuzzZone Live Reporting
 * Description: Source-record displays and hourly publisher RSS review staging.
 * Version: 1.1.0
 */
namespace TFBZLive;
defined('ABSPATH') || exit;

const FEED = 'https://www.123telugu.com/category/reviews/telugu-movie-reviews/feed';
const EVENT = 'tfbz_live_review_intake';
register_activation_hook(__FILE__, function () {
    if (!wp_next_scheduled(EVENT)) wp_schedule_event(time()+10, 'hourly', EVENT);
});
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook(EVENT); });
add_action(EVENT, __NAMESPACE__ . '\\intake');
function intake() {
    if (!post_type_exists('tfbz_critic_review')) return;
    if (!add_option('tfbz_live_running', time(), '', false)) {
        if ((int)get_option('tfbz_live_running') < time()-600) delete_option('tfbz_live_running');
        return;
    }
    try {
        require_once ABSPATH . WPINC . '/feed.php';
        $cache = function($duration,$url){ return $url === FEED ? HOUR_IN_SECONDS : $duration; };
        add_filter('wp_feed_cache_transient_lifetime',$cache,10,2);
        $feed = fetch_feed(FEED);
        remove_filter('wp_feed_cache_transient_lifetime',$cache,10);
        $log = ['checked'=>gmdate('c'),'seen'=>0,'staged'=>0,'status'=>'ok'];
        if (is_wp_error($feed)) { $log['status']='RSS could not be read'; update_option('tfbz_live_log',$log,false); return; }
        $catalog = [];
        foreach (get_posts(['post_type'=>'tfbz_movie','numberposts'=>-1]) as $movie) {
            $key = sanitize_title(preg_replace('/\s*\(\d{4}\)\s*$/','',$movie->post_title));
            $catalog[$key][] = $movie->ID;
        }
        foreach ($feed->get_items(0,50) as $item) {
            $log['seen']++;
            $url=$item->get_permalink();
            if (wp_parse_url($url,PHP_URL_HOST)!=='www.123telugu.com' || strpos((string)wp_parse_url($url,PHP_URL_PATH),'/reviews/')!==0) continue;
            $title=html_entity_decode($item->get_title(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (!preg_match('/^Review\s*:\s*(.+?)\s+[–—-]\s+/iu',$title,$m)) continue;
            $ids=$catalog[sanitize_title($m[1])] ?? [];
            if (count($ids)!==1) continue;
            $movie=(int)$ids[0];
            $stamp=$item->get_date('U');
            $date=$stamp ? wp_date('Y-m-d',(int)$stamp,new \DateTimeZone('Asia/Kolkata')) : '';
            $release=get_post_meta($movie,'tfbz_release_date',true);
            if (!$release || !$date || abs(strtotime($release)-strtotime($date))>45*DAY_IN_SECONDS) continue;
            $body=html_entity_decode(wp_strip_all_tags($item->get_content()),ENT_QUOTES|ENT_HTML5,'UTF-8');
            preg_match_all('~123telugu\.com\s+Rating\s*:\s*([0-5](?:\.\d+)?)\s*/\s*5\b~iu',$body,$scores);
            $values=array_unique(array_map('floatval',$scores[1]));
            if (count($values)!==1 || reset($values)>5) continue;
            $score=reset($values);
            $prior=get_posts(['post_type'=>'tfbz_critic_review','post_status'=>['publish','draft','pending','private','trash'],'numberposts'=>-1,'meta_key'=>'tfbz_review_source_url','meta_value'=>$url]);
            $known=false;
            foreach ($prior as $p) if ((int)get_post_meta($p->ID,'tfbz_review_movie_id',true)===$movie && (float)get_post_meta($p->ID,'tfbz_review_score_5',true)===$score) $known=true;
            if ($known) continue;
            $id=wp_insert_post(['post_type'=>'tfbz_critic_review','post_status'=>'draft','post_title'=>get_the_title($movie).' — 123telugu critic review','post_content'=>'Publisher RSS candidate. Check the original review before publication.','meta_input'=>[
                'tfbz_review_movie_id'=>$movie,'tfbz_review_critic'=>'123telugu Team','tfbz_review_publisher'=>'123telugu','tfbz_review_source_url'=>esc_url_raw($url),'tfbz_review_date'=>$date,'tfbz_review_original_rating'=>$score.'/5','tfbz_review_score_5'=>$score,'tfbz_review_status'=>'pending','_tfbz_live_discovered'=>gmdate('c')
            ]],true);
            if (!is_wp_error($id)) $log['staged']++;
        }
        update_option('tfbz_live_log',$log,false);
    } finally { delete_option('tfbz_live_running'); }
}
function records($type,$key,$movie) {
    $args=['post_type'=>$type,'post_status'=>'publish','numberposts'=>-1,'orderby'=>['modified'=>'DESC','ID'=>'DESC']];
    if ($movie) { $args['meta_key']=$key; $args['meta_value']=$movie; }
    return get_posts($args);
}
function field($id,$key) {return get_post_meta($id,$key,true);}
function source($url,$name) {return '<a href="'.esc_url($url,['http','https']).'">'.esc_html($name).'</a>';}
function updated($id) {
    $stamp=max((int)get_post_modified_time('U',true,$id),(int)field($id,'_tfbz_live_changed'));
    return esc_html(gmdate('Y-m-d H:i:s',$stamp)).' UTC';
}
function collections($movie=0) {
    $rows='';
    foreach (records('tfbz_bo_report','tfbz_record_movie_id',$movie) as $r) {
        $id=$r->ID;
        $m=(int)field($id,'tfbz_record_movie_id');
        $url=field($id,'tfbz_record_source_url'); $pub=field($id,'tfbz_record_publisher');
        if (!$m || get_post_status($m)!=='publish' || !$pub || !esc_url($url,['https','http']) || field($id,'tfbz_record_currency')!=='INR' || field($id,'tfbz_record_kind')!=='cumulative' || !in_array(field($id,'tfbz_record_status'),['estimate','verified','reported','confirmed'],true)) continue;
        $rows.='<tr><th scope="row">'.source(get_permalink($m),get_the_title($m)).'</th>';
        foreach (['worldwide_gross','india_gross','india_net','overseas_gross'] as $key) {
            $n=field($id,'tfbz_record_'.$key);
            $rows.='<td>'.(is_numeric($n) && $n>0 ? number_format_i18n($n,2) : 'Pending').'</td>';
        }
        $rows.='<td>'.source($url,$pub).'<br>'.esc_html(field($id,'tfbz_record_status')).'</td><td>'.updated($id).'</td></tr>';
        $note=field($id,'tfbz_record_note');
        if ($note) $rows.='<tr><td colspan="7"><details><summary>Reporting scope</summary>'.esc_html($note).'</details></td></tr>';
    }
    if (!$rows) return '';
    return '<section class="tfbz-live-bo"><h2>Sourced box office</h2><p>Cumulative collections in ₹ crore. Each row retains its publisher’s reporting scope.</p><div class="tfbz-qa-table" style="overflow-x:auto"><table><thead><tr><th>Film</th><th>Worldwide gross</th><th>India gross</th><th>India net</th><th>Overseas gross</th><th>Source</th><th>Record updated</th></tr></thead><tbody>'.$rows.'</tbody></table></div></section>';
}
function critics($movie) {
    $seen=[]; $total=0; $rows='';
    foreach (records('tfbz_critic_review','tfbz_review_movie_id',$movie) as $r) {
        $id=$r->ID; $url=field($id,'tfbz_review_source_url'); $pub=field($id,'tfbz_review_publisher');
        $score=field($id,'tfbz_review_score_5'); $original=field($id,'tfbz_review_original_rating'); $by=field($id,'tfbz_review_critic');
        $key=strtolower(trim($pub.'|'.$by));
        if (!$url || !$pub || !$original || !is_numeric($score) || $score<0 || $score>5 || field($id,'tfbz_review_status')!=='verified' || isset($seen[$url]) || isset($seen[$key])) continue;
        $seen[$url]=$seen[$key]=true; $total+=$score;
        $rows.='<li>'.source($url,$pub).' · '.esc_html($by).' · <strong>'.esc_html($original).'</strong> · '.esc_html(field($id,'tfbz_review_date')).' · Record updated '.updated($id).'</li>';
    }
    if (!$rows) return '';
    $count=substr_count($rows,'<li>');
    $value=$count>=5 ? number_format_i18n(2*$total/$count,2).' / 10' : 'Pending';
    return '<section class="tfbz-meter-critic" id="critic-sample"><h2>Critic Meter</h2><p style="color:#edc879"><strong>'.$value.'</strong></p><p>'.(int)$count.' verified '.($count<5?'review(s). Five independent numeric reviews are required for the meter.':'reviews. Each original review has equal weight on a ten-point scale.').'</p><ul>'.$rows.'</ul></section>';
}
function audience($movie) {
    if (!function_exists('tfbz_records_reader_stats') || !function_exists('tfbz_records_table')) return '';
    $s=tfbz_records_reader_stats($movie);
    $count=(int)($s['votes']??0);
    $summary='Pending · No TFIBuzzZone reader votes yet.';
    if ($count>0 && isset($s['average'])) {
        global $wpdb;
        $table=tfbz_records_table();
        $last=$wpdb->get_var($wpdb->prepare("SELECT MAX(changed_at) FROM {$table} WHERE movie_id=%d",$movie));
        $summary=number_format_i18n(2*(float)$s['average'],2).' / 10 · '.$count.' reader votes'.($last?' · Last vote '.$last.' UTC':'');
    }
    return '<section class="tfbz-live-audience"><h2>Audience Meter</h2><p style="color:#8fcaff"><strong>'.esc_html($summary).'</strong></p><p>Source: TFIBuzzZone reader ratings. External platforms are tracked separately.</p></section>';
}
add_shortcode('tfbz_live_audience',function($a){return audience(absint($a['movie']??get_the_ID()));});
add_shortcode('tfbz_live_collections',function($a){return collections(absint($a['movie']??0)) ?: '<p>Collections pending a sourced report.</p>';});
add_shortcode('tfbz_live_critics',function($a){return critics(absint($a['movie']??get_the_ID())) ?: '<p>Critic Meter · Pending verified reviews.</p>';});
add_filter('the_content',function($content){
    if (!is_singular('tfbz_movie') || !in_the_loop() || !is_main_query()) return $content;
    if (strpos($content,'tfbz-live-bo')===false && strpos($content,'tfbz-sourced-boxoffice')===false) $content.=collections(get_the_ID());
    if (strpos($content,'id="critic-sample"')===false && strpos($content,'tfbz-rating-verification')===false) $content.=critics(get_the_ID());
    if (strpos($content,'tfbz-live-audience')===false) $content.=audience(get_the_ID());
    return $content;
},15);
function changed($meta_id,$id,$key) {
    if (strpos($key,'tfbz_review_')!==0 && strpos($key,'tfbz_record_')!==0) return;
    if (!in_array(get_post_type($id),['tfbz_bo_report','tfbz_critic_review'],true)) return;
    update_post_meta($id,'_tfbz_live_changed',time());
    clean_post_cache($id);
    $movie=(int)(field($id,'tfbz_record_movie_id') ?: field($id,'tfbz_review_movie_id'));
    foreach (array_filter([$movie,11,13]) as $page) clean_post_cache($page);
}
foreach (['added_post_meta','updated_post_meta','deleted_post_meta'] as $hook) add_action($hook,__NAMESPACE__.'\\changed',10,3);
add_shortcode('tfbz_live_sync_status',function(){
    if (!current_user_can('manage_options')) return '';
    $log=get_option('tfbz_live_log',[]);
    $next=wp_next_scheduled(EVENT);
    $events=[];
    foreach (_get_cron_array() as $time=>$hooks) foreach (array_keys($hooks) as $hook) {
        if (preg_match('/tfbz|tfibz/i',$hook) && !isset($events[$hook])) $events[$hook]=gmdate('c',$time);
    }
    return '<p>'.esc_html(wp_json_encode(['last'=>$log,'next_utc'=>$next?gmdate('c',$next):null,'site_events'=>$events])).'</p>';
});
