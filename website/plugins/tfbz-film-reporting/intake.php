<?php
defined('ABSPATH') || exit;
add_action('init',static function(){
    register_post_type('tfbz_source_batch',[
        'label'=>'Approved source batches','public'=>false,'show_ui'=>true,'show_in_rest'=>true,
        'publicly_queryable'=>false,'exclude_from_search'=>true,'supports'=>['title','editor','revisions'],
        'capability_type'=>'page','map_meta_cap'=>true,'capabilities'=>['create_posts'=>'manage_options','edit_posts'=>'manage_options','publish_posts'=>'manage_options'],
    ]);
});
function tfbz_queue_source_batch($id,$post){
    if ($post->post_type==='tfbz_source_batch' && $post->post_status==='private' && !wp_next_scheduled('tfbz_process_source_inbox')) {
        wp_schedule_single_event(time()+3,'tfbz_process_source_inbox');
    }
}
add_action('wp_after_insert_post','tfbz_queue_source_batch',10,2);
add_action('tfbz_source_sync_hourly','tfbz_process_source_inbox',30);
add_action('tfbz_process_source_inbox','tfbz_process_source_inbox');
function tfbz_process_source_inbox(){
    global $wpdb;
    $lock='tfbz_source_inbox_'.get_current_blog_id();
    if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$lock))!==1) return;
    try {
        $batches=get_posts(['post_type'=>'tfbz_source_batch','post_status'=>'private','posts_per_page'=>-1,'order'=>'ASC','orderby'=>'date']);
        foreach ($batches as $batch){
            if(!user_can($batch->post_author,'manage_options')) continue;
            $signature=hash('sha256',$batch->post_content);
            if(get_post_meta($batch->ID,'_tfbz_processed_hash',true)===$signature)continue;
            $rows=json_decode($batch->post_content,true);
            $summary=['utc'=>gmdate('c'),'batch'=>$batch->ID,'applied'=>0,'unchanged'=>0,'rejected'=>0];
            if(!is_array($rows)||!$rows||count($rows)!==1){$summary['rejected']++;}else{
                foreach($rows as $row){
                    $result=tfbz_apply_approved_source($row);
                    $summary[$result]++;
                }
            }
            update_post_meta($batch->ID,'_tfbz_inbox_result',$summary);
            update_option('tfbz_approved_intake_last',$summary,false);
            if(!$summary['rejected'])update_post_meta($batch->ID,'_tfbz_processed_hash',$signature);
        }
    } finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock)); }
}
function tfbz_apply_approved_source($row){
    if(!is_array($row))return 'rejected';
    $film=absint($row['film']??0);
    $url=esc_url_raw($row['source']??'');
    $day=$row['checked']??'';
    $kind=$row['kind']??'';
    $source_title=sanitize_text_field($row['source_film']??'');
    $source_year=absint($row['source_year']??0);
    $canonical=get_post_field('post_title',$film);
    if(!$source_title || !$source_year || strcasecmp($canonical,$source_title.' ('.$source_year.')')!==0)return 'rejected';
    if(get_post_type($film)!=='tfbz_movie'||get_post_status($film)!=='publish'||!preg_match('/^\d{4}-\d\d-\d\d$/D',$day)||$day>current_time('Y-m-d')||!wp_http_validate_url($url)||wp_parse_url($url,PHP_URL_SCHEME)!=='https')return 'rejected';
    $host=strtolower(wp_parse_url($url,PHP_URL_HOST));
    if($kind==='review'){
        if($host!=='timesofindia.indiatimes.com'||strpos($url,'/movie-review/')===false)return 'rejected';
        foreach(['critic','audience'] as $k)if(!isset($row[$k])||!is_numeric($row[$k])||$row[$k]<0||$row[$k]>5)return 'rejected';
        if(!isset($row['votes'])||!is_int($row['votes'])||$row['votes']<1)return 'rejected';
        $type='tfbz_critic_review'; $publisher='The Times of India'; $movie_key='tfbz_review_movie_id'; $url_key='tfbz_review_source_url';
        $meta=[$movie_key=>$film,$url_key=>$url,'tfbz_review_publisher'=>$publisher,'tfbz_review_critic'=>sanitize_text_field($row['critic_name']??'The Times of India'),'tfbz_review_original_rating'=>$row['critic'].'/5','tfbz_review_score_5'=>$row['critic'],'tfbz_review_status'=>'verified'];
        if(!empty($row['review_date']) && preg_match('/^\d{4}-\d\d-\d\d$/D',$row['review_date'])) $meta['tfbz_review_date']=$row['review_date'];
        $audience='Times of India users: '.$row['audience'].'/5 from '.number_format_i18n($row['votes']).' ratings, source snapshot checked '.$day.'. '.$url;
        $copy='Critic rating: '.$row['critic'].'/5. External reader scores are tracked separately.';
    }elseif($kind==='collection'){
        if(!in_array($host,['www.sacnilk.com','sacnilk.com'],true))return 'rejected';
        $type='tfbz_bo_report';$publisher='Sacnilk';$movie_key='tfbz_record_movie_id';$url_key='tfbz_record_source_url';
        $meta=[$movie_key=>$film,$url_key=>$url,'tfbz_record_date'=>$day,'tfbz_record_kind'=>'cumulative','tfbz_record_market'=>'worldwide','tfbz_record_currency'=>'INR','tfbz_record_publisher'=>$publisher,'tfbz_record_status'=>'estimate','tfbz_record_note'=>'Cumulative trade estimates in INR crore. Source snapshot checked '.$day.'. The reporting end date is unspecified.'];
        if(!empty($row['period'])) $meta['tfbz_record_note']='Cumulative trade estimates in INR crore. '.sanitize_text_field($row['period']).' Source checked '.$day.'.';
        foreach(['worldwide_gross','india_gross','overseas_gross','india_net'] as $k){
            if(!isset($row[$k])||!is_numeric($row[$k])||$row[$k]<0)return 'rejected';
            $meta['tfbz_record_'.$k]=$row[$k];
        }
        if(abs($row['worldwide_gross']-$row['india_gross']-$row['overseas_gross'])>0.03||$row['india_net']>$row['india_gross'])return 'rejected';
        $copy='Worldwide gross ₹'.$row['worldwide_gross'].' crore. India gross ₹'.$row['india_gross'].' crore, India net ₹'.$row['india_net'].' crore and overseas gross ₹'.$row['overseas_gross'].' crore.';
    }else return 'rejected';
    $existing=get_posts(['post_type'=>$type,'post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>$movie_key,'value'=>$film],['key'=>$url_key,'value'=>$url]]]);
    $signature=hash('sha256',wp_json_encode($row));
    $id=$existing? $existing[0]:0;
    if($id && get_post_meta($id,'_tfbz_input_signature',true)===$signature)return 'unchanged';
    if($id && !get_post_meta($id,'_tfbz_input_signature',true))return 'unchanged';
    if($id && get_post_meta($id,'_tfbz_input_date',true)>$day)return 'unchanged';
    $meta['_tfbz_input_signature']=$signature;$meta['_tfbz_input_date']=$day;
    $body='<!-- wp:paragraph --><p>'.esc_html($copy).' <a href="'.esc_url($url).'">'.esc_html($publisher).'</a>. Checked '.esc_html($day).'.</p><!-- /wp:paragraph -->';
    $saved=wp_insert_post(wp_slash(['ID'=>$id,'post_type'=>$type,'post_status'=>'publish','post_title'=>get_the_title($film).' — '.$publisher.' '.($kind==='review'?'critic review':'cumulative box office'),'post_content'=>$body,'meta_input'=>$meta]),true);
    if(is_wp_error($saved)||!$saved)return 'rejected';
    if($kind==='review'){
        update_post_meta($film,'tfbz_audience_rating',$row['audience']);
        update_post_meta($film,'tfbz_audience_votes',$row['votes']);
        update_post_meta($film,'tfbz_audience_sources',$audience);
    }
    tfbz_refresh_reporting_views($saved);
    return 'applied';
}
