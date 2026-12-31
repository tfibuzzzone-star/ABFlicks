<?php
/**
 * Plugin Name: TFIBuzzZone Linked Critic Reviews
 * Description: Links catalog review records to the private critic directory and imports editor-verified critic scores through private WordPress batches.
 * Version: 1.0.0
 */
namespace TFBZ\LinkedCritics;
defined('ABSPATH') || exit;

function key_text($value) {
    $s = html_entity_decode(wp_strip_all_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
}
function host($url) {
    return preg_replace('/^www\./i', '', strtolower((string)wp_parse_url($url, PHP_URL_HOST)));
}
function directory() {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = array();
    $page = get_post(859);
    if (!$page || $page->post_status !== 'private') return $cache;
    preg_match_all('~<tr\b[^>]*>(.*?)</tr>~is', $page->post_content, $rows);
    foreach ($rows[1] as $row) {
        preg_match_all('~<td\b[^>]*>(.*?)</td>~is', $row, $c);
        if (count($c[1]) < 6) continue;
        list($id,$name,$publisher,$type,$link,$records) = $c[1];
        $id = trim(wp_strip_all_tags($id));
        if (!preg_match('/^C[0-9]+$/D', $id) || !preg_match('~href=["\x27]([^"\x27]+)~i', $link, $url)) continue;
        preg_match_all('/\d+/',wp_strip_all_tags($records),$ids);
        $cache[$id] = array('name'=>wp_strip_all_tags(html_entity_decode($name,ENT_QUOTES,'UTF-8')),'publisher'=>wp_strip_all_tags(html_entity_decode($publisher,ENT_QUOTES,'UTF-8')),'host'=>host($url[1]),'records'=>array_map('intval',$ids[0]));
    }
    return $cache;
}
function find_identity($id) {
    $registry = directory();
    $author = key_text(get_post_meta($id,'tfbz_review_critic',true));
    $source = host(get_post_meta($id,'tfbz_review_source_url',true));
    $matches = array();
    foreach ($registry as $cid=>$entry) {
        if (in_array($id,$entry['records'],true)) return $cid;
        if ($source && $source === $entry['host'] && $author && $author === key_text($entry['name'])) $matches[] = $cid;
    }
    return count($matches) === 1 ? $matches[0] : '';
}
function link_record($id) {
    $cid = find_identity($id);
    if ($cid && get_post_meta($id,'tfbz_review_critic_id',true) !== $cid) update_post_meta($id,'tfbz_review_critic_id',$cid);
}
function register_fields() {
    register_post_meta('tfbz_critic_review','tfbz_review_critic_id',array('type'=>'string','single'=>true,'show_in_rest'=>true,'sanitize_callback'=>'sanitize_text_field','auth_callback'=>function(){return current_user_can('manage_options');}));
    $caps = array_fill_keys(array('edit_post','read_post','delete_post','edit_posts','edit_others_posts','delete_posts','publish_posts','read_private_posts','create_posts'), 'manage_options');
    register_post_type('tfbz_critic_batch',array('label'=>'Directory critic batches','public'=>false,'show_ui'=>true,'show_in_rest'=>true,'supports'=>array('title','editor','custom-fields'),'capabilities'=>$caps,'map_meta_cap'=>false));
    register_post_meta('tfbz_critic_batch','tfbz_critic_batch_result',array('type'=>'string','single'=>true,'show_in_rest'=>true,'auth_callback'=>function(){return current_user_can('manage_options');}));
}
add_action('init',__NAMESPACE__.'\\register_fields',20);
add_action('rest_after_insert_tfbz_critic_review',function($post){link_record($post->ID);},30);
add_action('save_post_tfbz_critic_review',function($id){link_record($id);},30);
function check_line($row,$registry) {
    if (!is_array($row)) return 'Invalid row';
    foreach (array('film','critic_id','source','date','original','verified') as $key) if (!isset($row[$key])) return 'Missing '.$key;
    if ($row['verified'] !== true) return 'Requires editor verification';
    $movie = get_post(absint($row['film']));
    if (!$movie || $movie->post_type !== 'tfbz_movie' || $movie->post_status !== 'publish') return 'Unknown published movie';
    if (!is_string($row['critic_id']) || !isset($registry[$row['critic_id']])) return 'Unknown directory identity';
    if (!is_string($row['source']) || !wp_http_validate_url($row['source']) || wp_parse_url($row['source'],PHP_URL_SCHEME)!=='https' || host($row['source'])!==$registry[$row['critic_id']]['host']) return 'Source must match directory evidence host';
    if (!is_string($row['date']) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$row['date'],$d) || !checkdate((int)$d[2],(int)$d[3],(int)$d[1])) return 'Invalid publication date';
    if (!is_string($row['original']) || !preg_match('~^\s*(\d+(?:\.\d+)?)\s*/\s*(\d+(?:\.\d+)?)\s*$~D',$row['original'],$rating) || (float)$rating[2]<=0 || (float)$rating[1]>(float)$rating[2]) return 'Expected original numeric score and scale';
    return 5*(float)$rating[1]/(float)$rating[2];
}
function import_line($row,$registry) {
    $score = check_line($row,$registry);
    if (is_string($score)) return array('error'=>$score);
    $film = absint($row['film']); $cid = $row['critic_id']; $who = $registry[$cid];
    $ids = get_posts(array('post_type'=>'tfbz_critic_review','post_status'=>array('publish','private','draft','pending','future'),'numberposts'=>-1,'fields'=>'ids','meta_key'=>'tfbz_review_movie_id','meta_value'=>$film));
    foreach ($ids as $id) {
        $old_url = get_post_meta($id,'tfbz_review_source_url',true);
        $old_cid = get_post_meta($id,'tfbz_review_critic_id',true) ?: find_identity($id);
        if ($old_cid !== $cid && $old_url !== $row['source']) continue;
        if ($old_cid !== $cid || $old_url !== $row['source']) return array('conflict'=>$id);
        if (get_post_status($id)!=='publish' || get_post_meta($id,'tfbz_review_status',true)!=='verified' || abs((float)get_post_meta($id,'tfbz_review_score_5',true)-$score)>0.00001 || get_post_meta($id,'tfbz_review_date',true)!==$row['date']) return array('conflict'=>$id);
        link_record($id);
        return array('existing'=>$id);
    }
    $label=html_entity_decode(get_the_title($film),ENT_QUOTES,'UTF-8');
    $meta=array('tfbz_review_movie_id'=>$film,'tfbz_review_critic_id'=>$cid,'tfbz_review_critic'=>$who['name'],'tfbz_review_publisher'=>$who['publisher'],'tfbz_review_source_url'=>$row['source'],'tfbz_review_date'=>$row['date'],'tfbz_review_original_rating'=>trim($row['original']),'tfbz_review_score_5'=>$score,'tfbz_review_status'=>'verified');
    $body='<!-- wp:paragraph --><p>'.esc_html($who['name']).' · '.esc_html($row['original']).' · <a href="'.esc_url($row['source']).'">'.esc_html($who['publisher'].' · '.$row['date']).'</a></p><!-- /wp:paragraph -->';
    $id=wp_insert_post(wp_slash(array('post_type'=>'tfbz_critic_review','post_status'=>'publish','post_title'=>$label.' — '.$who['publisher'].' critic review','post_name'=>'tfbz-critic-'.$film.'-'.strtolower($cid),'post_content'=>$body,'meta_input'=>$meta)),true);
    return is_wp_error($id)?array('error'=>$id->get_error_message()):array('created'=>$id);
}
function run_batch($id) {
    $post=get_post($id);
    if (!$post || $post->post_type!=='tfbz_critic_batch' || $post->post_status!=='private') return;
    global $wpdb;
    $lock='tfbz_linked_critics_'.$wpdb->blogid;
    if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$lock))!==1) {
        if (!wp_next_scheduled('tfbz_linked_batch_retry',array($id))) wp_schedule_single_event(time()+30,'tfbz_linked_batch_retry',array($id));
        return;
    }
    try {
        $rows=json_decode($post->post_content,true);
        $result=array();
        if (!is_array($rows) || !$rows || !isset($rows[0]) || count($rows)>100) $result[]=array('error'=>'Expected 1 to 100 JSON rows');
        else foreach ($rows as $row) $result[]=import_line($row,directory());
        update_post_meta($id,'tfbz_critic_batch_result',wp_slash(wp_json_encode($result)));
    } finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock)); }
}
add_action('save_post_tfbz_critic_batch',__NAMESPACE__.'\\run_batch',30);
add_action('tfbz_linked_batch_retry',__NAMESPACE__.'\\run_batch');
function refresh_links() {
    $page=1;
    do {
        $ids=get_posts(array('post_type'=>'tfbz_critic_review','post_status'=>'publish','numberposts'=>100,'paged'=>$page++,'fields'=>'ids','orderby'=>'ID','order'=>'ASC'));
        foreach ($ids as $id) link_record($id);
    } while (count($ids)===100);
}
add_action('tfbz_refresh_critic_directory_links',__NAMESPACE__.'\\refresh_links');
register_activation_hook(__FILE__,function(){
    if (!wp_next_scheduled('tfbz_refresh_critic_directory_links')) wp_schedule_event(time()+5,'hourly','tfbz_refresh_critic_directory_links');
    refresh_links();
});
register_deactivation_hook(__FILE__,function(){
    wp_clear_scheduled_hook('tfbz_refresh_critic_directory_links');
    wp_unschedule_hook('tfbz_linked_batch_retry');
});
if (file_exists(__DIR__.'/meter.php')) require_once __DIR__.'/meter.php';
