<?php
/**
 * Plugin Name: TFIBuzzZone Reporting Records
 * Description: Structured movie box office and sourced critic records, plus moderated first-party reader ratings/reviews. Complements TFIBuzzZone Film Universe without replacing external platform scores.
 * Version: 1.0.6
 * Author: TFIBuzzZone
 * Requires PHP: 7.4
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'TFBZ_RECORDS_VERSION', '1.0.6' );

function tfbz_records_register() {
    register_post_type( 'tfbz_bo_report', array(
        'labels' => array('name'=>'Box Office Reports','singular_name'=>'Box Office Report','add_new_item'=>'Add Box Office Report'),
        'public'=>false, 'show_ui'=>true, 'show_in_menu'=>true, 'menu_icon'=>'dashicons-chart-line',
        'show_in_rest'=>true, 'rest_base'=>'boxoffice-reports',
        'supports'=>array('title','editor','revisions','custom-fields'), 'capability_type'=>'post', 'map_meta_cap'=>true,
    ));
    register_post_type( 'tfbz_critic_review', array(
        'labels'=>array('name'=>'Critic Reviews','singular_name'=>'Critic Review','add_new_item'=>'Add Critic Review'),
        'public'=>false, 'show_ui'=>true, 'show_in_menu'=>true, 'menu_icon'=>'dashicons-star-half',
        'show_in_rest'=>true, 'rest_base'=>'critic-reviews',
        'supports'=>array('title','editor','revisions','custom-fields'), 'capability_type'=>'post', 'map_meta_cap'=>true,
    ));
    $specs = array(
        'tfbz_bo_report'=>array(
            'tfbz_record_movie_id'=>'integer','tfbz_record_date'=>'string','tfbz_record_kind'=>'string',
            'tfbz_record_market'=>'string','tfbz_record_currency'=>'string','tfbz_record_publisher'=>'string',
            'tfbz_record_source_url'=>'string','tfbz_record_status'=>'string','tfbz_record_india_net'=>'number',
            'tfbz_record_india_gross'=>'number','tfbz_record_overseas_gross'=>'number','tfbz_record_worldwide_gross'=>'number',
            'tfbz_record_state'=>'string','tfbz_record_note'=>'string',
            'tfbz_record_aptg_gross'=>'number','tfbz_record_nizam_gross'=>'number',
            'tfbz_record_ceded_gross'=>'number','tfbz_record_andhra_gross'=>'number'
        ),
        'tfbz_critic_review'=>array(
            'tfbz_review_movie_id'=>'integer','tfbz_review_critic'=>'string','tfbz_review_publisher'=>'string',
            'tfbz_review_source_url'=>'string','tfbz_review_date'=>'string',
            'tfbz_review_original_rating'=>'string','tfbz_review_score_5'=>'number','tfbz_review_status'=>'string'
        ),
    );
    foreach ($specs as $type=>$fields) {
        foreach ($fields as $key=>$data_type) {
            register_post_meta($type,$key,array(
                'type'=>$data_type,'single'=>true,'show_in_rest'=>true,
                'auth_callback'=>function(){return current_user_can('edit_posts');},
                'sanitize_callback'=>function($v) use ($key,$data_type) {
                    if ($data_type==='integer') return absint($v);
                    if ($data_type==='number') return is_numeric($v) && (float)$v>=0 ? (float)$v : 0.0;
                    if (strpos($key,'url')!==false) return esc_url_raw((string)$v);
                    return sanitize_text_field((string)$v);
                },
            ));
        }
    }
}
add_action('init','tfbz_records_register',42);

function tfbz_records_table() {global $wpdb; return $wpdb->prefix . 'tfbz_reader_votes';}
function tfbz_records_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = tfbz_records_table();
    $charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$table} (
      id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      movie_id bigint(20) unsigned NOT NULL,
      user_id bigint(20) unsigned NOT NULL,
      score tinyint(3) unsigned NOT NULL,
      changed_at datetime NOT NULL,
      PRIMARY KEY  (id),
      UNIQUE KEY movie_user (movie_id,user_id),
      KEY movie_id (movie_id)
    ) {$charset};");
    update_option('tfbz_records_schema_version',TFBZ_RECORDS_VERSION,false);
}
register_activation_hook(__FILE__,'tfbz_records_install');

function tfbz_records_iso_valid($v) {
    if(!is_string($v) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$v,$m))return false;
    return checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
}
function tfbz_records_source_allowed($url) {
    if(!is_string($url))return false;
    $u=wp_parse_url($url);
    if(!is_array($u)||($u['scheme']??'')!=='https'||empty($u['host'])||isset($u['user'])||isset($u['pass']))return false;
    if(strtolower($u['host'])==='localhost'||filter_var($u['host'],FILTER_VALIDATE_IP))return false;
    return true;
}
function tfbz_records_score_valid($v) {return is_numeric($v) && is_finite((float)$v) && (float)$v>=0 && (float)$v<=5;}

function tfbz_records_metaboxes() {
    add_meta_box('tfbz_bo_data','Box office — structured provenance','tfbz_records_boxoffice_metabox','tfbz_bo_report','normal','high');
    add_meta_box('tfbz_crit_data','Critic review — source and score','tfbz_records_review_metabox','tfbz_critic_review','normal','high');
}
add_action('add_meta_boxes','tfbz_records_metaboxes');
function tfbz_records_fields($type) {
    if($type==='tfbz_bo_report')return array(
      'tfbz_record_movie_id'=>array('Movie database ID','number'),
      'tfbz_record_date'=>array('Reported through date (YYYY-MM-DD)','date'),
      'tfbz_record_kind'=>array('Report kind (daily / cumulative)','text'),
      'tfbz_record_market'=>array('Market (India / Overseas / Worldwide / State)','text'),
      'tfbz_record_currency'=>array('Currency (INR)','text'),
      'tfbz_record_india_net'=>array('India net — INR crore','number'),
      'tfbz_record_india_gross'=>array('India gross — INR crore','number'),
      'tfbz_record_overseas_gross'=>array('Overseas gross — INR crore','number'),
      'tfbz_record_worldwide_gross'=>array('Worldwide gross — INR crore','number'),
      'tfbz_record_aptg_gross'=>array('AP/TG total gross — INR crore (optional)','number'),
      'tfbz_record_nizam_gross'=>array('Nizam gross — INR crore (optional)','number'),
      'tfbz_record_ceded_gross'=>array('Ceded gross — INR crore (optional)','number'),
      'tfbz_record_andhra_gross'=>array('Andhra gross — INR crore (optional)','number'),
      'tfbz_record_state'=>array('State/territory (optional)','text'),
      'tfbz_record_publisher'=>array('Reporting publisher','text'),
      'tfbz_record_source_url'=>array('Original source HTTPS link','url'),
      'tfbz_record_status'=>array('Status (estimated / reported / corrected)','text'),
      'tfbz_record_note'=>array('Methodology / note','text')
    );
    return array(
      'tfbz_review_movie_id'=>array('Movie database ID','number'),
      'tfbz_review_critic'=>array('Critic / editorial desk','text'),
      'tfbz_review_publisher'=>array('Publisher','text'),
      'tfbz_review_date'=>array('Review date (YYYY-MM-DD)','date'),
      'tfbz_review_original_rating'=>array('Original rating (e.g. 3.5/5)','text'),
      'tfbz_review_score_5'=>array('Verified numeric rating out of 5','number'),
      'tfbz_review_source_url'=>array('Original review HTTPS link','url'),
      'tfbz_review_status'=>array('Status (verified / provisional)','text')
    );
}
function tfbz_records_render_metabox($post) {
    wp_nonce_field('tfbz_records_meta_save','tfbz_records_meta_nonce');
    echo '<p>Record facts and their source. Leave uncertain figures blank; do not mix estimates from different publishers.</p><table class="form-table"><tbody>';
    foreach(tfbz_records_fields($post->post_type) as $key=>$field){
        $v=metadata_exists('post',$post->ID,$key)?get_post_meta($post->ID,$key,true):'';
        $extra=($field[1]==='number')?' min="0" step="any"':'';
        echo '<tr><th><label for="'.esc_attr($key).'">'.esc_html($field[0]).'</label></th><td><input style="width:100%;max-width:570px" id="'.esc_attr($key).'" name="'.esc_attr($key).'" type="'.esc_attr($field[1]).'" value="'.esc_attr((string)$v).'"'.$extra.' /></td></tr>';
    }
    echo '</tbody></table>';
}
function tfbz_records_boxoffice_metabox($post){tfbz_records_render_metabox($post);}
function tfbz_records_review_metabox($post){tfbz_records_render_metabox($post);}
function tfbz_records_save_meta($post_id,$post) {
    if(!in_array($post->post_type,array('tfbz_bo_report','tfbz_critic_review'),true)||empty($_POST['tfbz_records_meta_nonce']))return;
    if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tfbz_records_meta_nonce'])),'tfbz_records_meta_save'))return;
    if(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE || wp_is_post_revision($post_id) || !current_user_can('edit_post',$post_id))return;
    foreach(tfbz_records_fields($post->post_type) as $key=>$field){
        if(!array_key_exists($key,$_POST)||!is_scalar($_POST[$key]))continue;
        $val=trim((string)wp_unslash($_POST[$key]));
        if($val===''){delete_post_meta($post_id,$key);continue;}
        if($field[1]==='number'){
            if(!is_numeric($val)||(float)$val<0)continue;
            if($key==='tfbz_review_score_5'&&!tfbz_records_score_valid($val))continue;
            $val=strpos($key,'movie_id')!==false?absint($val):(float)$val;
        }elseif($field[1]==='date'){
            if(!tfbz_records_iso_valid($val))continue;
        }elseif($field[1]==='url'){
            if(!tfbz_records_source_allowed($val))continue;
            $val=esc_url_raw($val);
        }else{$val=sanitize_text_field($val);}
        update_post_meta($post_id,$key,$val);
    }
}
add_action('save_post_tfbz_bo_report','tfbz_records_save_meta',10,2);
add_action('save_post_tfbz_critic_review','tfbz_records_save_meta',10,2);

function tfbz_records_movie_id($atts) {
    if(isset($atts['movie']) && absint($atts['movie']) && get_post_type(absint($atts['movie']))==='tfbz_movie')return absint($atts['movie']);
    if(is_singular('tfbz_movie'))return get_queried_object_id();
    return 0;
}
function tfbz_records_verified($type,$movie_id,$max=50) {
    $meta_key=$type==='tfbz_bo_report'?'tfbz_record_movie_id':'tfbz_review_movie_id';
    return get_posts(array('post_type'=>$type,'post_status'=>'publish','posts_per_page'=>min(100,$max),
      'meta_query'=>array(array('key'=>$meta_key,'value'=>$movie_id,'compare'=>'=','type'=>'NUMERIC')),
      'orderby'=>'modified','order'=>'DESC'));
}
function tfbz_records_show_boxoffice($atts=array()) {
    $atts=shortcode_atts(array('movie'=>0),$atts,'tfbz_boxoffice_records');
    $movie=tfbz_records_movie_id($atts);if(!$movie)return '';
    $entries=tfbz_records_verified('tfbz_bo_report',$movie);
    $out='<section class="tfbz-records" aria-label="Sourced box-office reports"><h2>Box-office reporting history</h2>';
    $out.='<p>Each report is attributed to its publisher and period. Figures from different estimates are kept separate.</p>';
    if(!$entries)return ''; // Do not add an empty box to the established editorial dashboard.
    $out.='<div class="tfbz-records-overflow"><table><thead><tr><th>Report date</th><th>Publisher</th><th>Market / status</th><th>Type</th><th>India net</th><th>India gross</th><th>Overseas gross</th><th>Worldwide</th><th>AP/TG gross</th><th>Nizam</th><th>Ceded</th><th>Andhra</th></tr></thead><tbody>';
    foreach($entries as $entry){
        $date=get_post_meta($entry->ID,'tfbz_record_date',true);
        $source=get_post_meta($entry->ID,'tfbz_record_source_url',true);
        $publisher=get_post_meta($entry->ID,'tfbz_record_publisher',true);
        if(!tfbz_records_iso_valid($date)||!tfbz_records_source_allowed($source)||!$publisher)continue;
        $kind=get_post_meta($entry->ID,'tfbz_record_kind',true);
        $state=get_post_meta($entry->ID,'tfbz_record_state',true);
        $market=get_post_meta($entry->ID,'tfbz_record_market',true);
        $record_status=get_post_meta($entry->ID,'tfbz_record_status',true);
        if(!in_array($record_status,array('reported','estimated','corrected'),true)||!in_array($kind,array('daily','cumulative'),true)||!$market)continue;
        $raw_values=array();
        foreach(array('tfbz_record_india_net','tfbz_record_india_gross','tfbz_record_overseas_gross','tfbz_record_worldwide_gross','tfbz_record_aptg_gross','tfbz_record_nizam_gross','tfbz_record_ceded_gross','tfbz_record_andhra_gross') as $key){
            $v=metadata_exists('post',$entry->ID,$key)?get_post_meta($entry->ID,$key,true):null;
            $raw_values[$key]=($v!==null&&$v!==''&&is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0)?(float)$v:null;
        }
        if($raw_values['tfbz_record_india_net']!==null && $raw_values['tfbz_record_india_gross']!==null && $raw_values['tfbz_record_india_net']>$raw_values['tfbz_record_india_gross'])continue;
        if($raw_values['tfbz_record_aptg_gross']!==null && $raw_values['tfbz_record_nizam_gross']!==null && $raw_values['tfbz_record_ceded_gross']!==null && $raw_values['tfbz_record_andhra_gross']!==null && abs($raw_values['tfbz_record_aptg_gross']-$raw_values['tfbz_record_nizam_gross']-$raw_values['tfbz_record_ceded_gross']-$raw_values['tfbz_record_andhra_gross'])>0.2)continue;
        if($raw_values['tfbz_record_worldwide_gross']!==null && $raw_values['tfbz_record_india_gross']!==null && $raw_values['tfbz_record_overseas_gross']!==null && abs($raw_values['tfbz_record_worldwide_gross']-$raw_values['tfbz_record_india_gross']-$raw_values['tfbz_record_overseas_gross'])>0.2)continue;
        $values=array();foreach(array('tfbz_record_india_net','tfbz_record_india_gross','tfbz_record_overseas_gross','tfbz_record_worldwide_gross','tfbz_record_aptg_gross','tfbz_record_nizam_gross','tfbz_record_ceded_gross','tfbz_record_andhra_gross') as $key){$n=metadata_exists('post',$entry->ID,$key)?get_post_meta($entry->ID,$key,true):null;$values[]=$n!==null&&$n!==''&&is_numeric($n)?'₹'.number_format((float)$n,2).' Cr':'—';}
        $out.='<tr><td>'.esc_html($date).'</td><td><a target="_blank" rel="noopener noreferrer" href="'.esc_url($source).'">'.esc_html($publisher).'</a></td><td>'.esc_html($market.($state?' — '.$state:'').' ('.$record_status.')').'</td><td>'.esc_html($kind).'</td>';
        foreach($values as $v)$out.='<td>'.esc_html($v).'</td>';
        $out.='</tr>';
    }
    return $out.'</tbody></table></div></section>';
}
add_shortcode('tfbz_boxoffice_records','tfbz_records_show_boxoffice');
function tfbz_records_critic_html($movie){
    $entries=tfbz_records_verified('tfbz_critic_review',$movie);
    $out='<section class="tfbz-records" aria-label="Sourced critic reviews"><h2>Verified critic reviews</h2>';
    if(!$entries)return ''; // Existing critics meter remains the primary display until structured scores exist.
    $scores=array();$seen=array();$out.='<ul class="tfbz-critic-list">';
    foreach($entries as $e){
       $critic=get_post_meta($e->ID,'tfbz_review_critic',true);$pub=get_post_meta($e->ID,'tfbz_review_publisher',true);
       $url=get_post_meta($e->ID,'tfbz_review_source_url',true);$score=get_post_meta($e->ID,'tfbz_review_score_5',true);
       if(!tfbz_records_source_allowed($url)||!$pub||!$critic||!metadata_exists('post',$e->ID,'tfbz_review_score_5')||!tfbz_records_score_valid($score)||get_post_meta($e->ID,'tfbz_review_status',true)!=='verified')continue;
       $identity=strtolower($pub.'|'.$critic);if(isset($seen[$identity]))continue;$seen[$identity]=true;
       $scores[]=(float)$score;
       $out.='<li><a target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">'.esc_html($critic.' — '.$pub).'</a><strong>'.esc_html(number_format((float)$score,1)).'/5</strong></li>';
    }
    $out.='</ul>';
    return $out.($scores?'<p>TFIBuzzZone sourced critic sample: <strong>'.esc_html(number_format(array_sum($scores)/count($scores),2)).'/5</strong> · '.count($scores).' independent scores (one per critic/publisher).</p>':'<p>No valid numeric scores have been published.</p>').'</section>';
}

function tfbz_records_reader_stats($movie){
    global $wpdb;$table=tfbz_records_table();
    $v=$wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS votes, AVG(score) AS avg_score FROM {$table} WHERE movie_id = %d",$movie),ARRAY_A);
    return array('votes'=>max(0,(int)($v['votes']??0)),'average'=>max(0,(float)($v['avg_score']??0)));
}
function tfbz_records_rate_movie() {
    if(!is_user_logged_in())wp_die('You must sign in to rate a film.','Access denied',array('response'=>403));
    if(empty($_POST['tfbz_movie'])||empty($_POST['tfbz_rating_nonce'])||!is_scalar($_POST['tfbz_rating_nonce']))wp_die('Missing rating request.','Bad request',array('response'=>400));
    $movie=absint($_POST['tfbz_movie']);
    if(get_post_type($movie)!=='tfbz_movie'||get_post_status($movie)!=='publish')wp_die('Unknown published film.','Bad request',array('response'=>400));
    if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tfbz_rating_nonce'])),'tfbz_rate_'.$movie))wp_die('Invalid security token.','Access denied',array('response'=>403));
    $score=isset($_POST['tfbz_score'])&&is_scalar($_POST['tfbz_score'])?absint($_POST['tfbz_score']):0;
    if($score<1||$score>5)wp_die('Score must be 1 to 5.','Bad request',array('response'=>400));
    global $wpdb;$table=tfbz_records_table();$user=get_current_user_id();
    $ok=$wpdb->query($wpdb->prepare("INSERT INTO {$table} (movie_id,user_id,score,changed_at) VALUES (%d,%d,%d,%s) ON DUPLICATE KEY UPDATE score=VALUES(score),changed_at=VALUES(changed_at)",$movie,$user,$score,current_time('mysql',true)));
    if($ok===false)wp_die('Rating could not be saved.','Storage error',array('response'=>500));
    $review=isset($_POST['tfbz_review_text'])&&is_scalar($_POST['tfbz_review_text'])?trim(sanitize_textarea_field(wp_unslash($_POST['tfbz_review_text']))):'';
    if(strlen($review)>=20 && strlen($review)<=750){
        $user_obj=wp_get_current_user();
        $existing=get_comments(array('post_id'=>$movie,'user_id'=>$user,'type'=>'tfbz_reader_review','status'=>'all','number'=>1));
        $data=array('comment_post_ID'=>$movie,'comment_content'=>$review,'comment_type'=>'tfbz_reader_review','comment_approved'=>0,
          'comment_author'=>$user_obj->display_name,'comment_author_email'=>$user_obj->user_email,'user_id'=>$user,'comment_date'=>current_time('mysql'));
        if($existing){$data['comment_ID']=$existing[0]->comment_ID;wp_update_comment($data);}else{wp_insert_comment($data);}
    }
    wp_safe_redirect(add_query_arg('tfbz_rated','1',get_permalink($movie)).'#tfbz-reader-ratings');exit;
}
add_action('admin_post_tfbz_rate_movie','tfbz_records_rate_movie');
function tfbz_records_reader_html($movie){
    $s=tfbz_records_reader_stats($movie);
    $out='<section id="tfbz-reader-ratings" class="tfbz-records" aria-label="TFIBuzzZone reader scores"><h2>TFIBuzzZone reader ratings</h2>';
    $out.='<p>First-party votes from signed-in TFIBuzzZone accounts only. These are separate from BookMyShow and Sacnilk audience scores.</p>';
    $out.=$s['votes']?'<p class="tfbz-reader-average"><strong>'.esc_html(number_format($s['average'],2)).'/5</strong> from '.esc_html(number_format_i18n($s['votes'])).' reader vote(s)</p>':'<p class="tfbz-reader-average">Not yet rated by TFIBuzzZone readers.</p>';
    if(isset($_GET['tfbz_rated'])&&is_scalar($_GET['tfbz_rated'])&&$_GET['tfbz_rated']==='1')$out.='<p role="status">Your rating was saved. If you submitted a written review, it is awaiting moderation.</p>';
    if(is_user_logged_in()){
       $out.='<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="tfbz_rate_movie"/><input type="hidden" name="tfbz_movie" value="'.esc_attr($movie).'"/>';
       $out.=wp_nonce_field('tfbz_rate_'.$movie,'tfbz_rating_nonce',true,false);
       $out.='<label for="tfbz-read-score">Your rating (1–5 stars)</label><select id="tfbz-read-score" name="tfbz_score" required>';
       foreach(array(5,4,3,2,1) as $star)$out.='<option value="'.(int)$star.'">'.(int)$star.' / 5</option>';
       $out.='</select><label for="tfbz-review-text">Optional short review (20–750 characters; moderated)</label><textarea id="tfbz-review-text" name="tfbz_review_text" maxlength="750" rows="3" placeholder="What worked for you in this film?"></textarea><button type="submit">Submit reader rating</button></form>';
    }else{
        $out.='<p><a href="'.esc_url(wp_login_url(get_permalink($movie).'#tfbz-reader-ratings')).'">Sign in to leave a rating</a>. One rating per account; you can change it later.';
        if(!get_option('users_can_register',false)){
            $out.=' <strong>New account registrations are not currently open.</strong>';
        }else{
            $out.=' <a href="'.esc_url(wp_registration_url()).'">Create an account</a>.';
        }
        $out.='</p>';
    }
    $reviews=get_comments(array('post_id'=>$movie,'type'=>'tfbz_reader_review','status'=>'approve','number'=>10,'orderby'=>'comment_date_gmt','order'=>'DESC'));
    if($reviews){$out.='<h3>Reader reviews</h3><ul class="tfbz-reader-list">';foreach($reviews as $r)$out.='<li><strong>'.esc_html($r->comment_author).'</strong><p>'.nl2br(esc_html($r->comment_content)).'</p></li>';$out.='</ul>';}
    return $out.'</section>';
}
function tfbz_records_reader_shortcode($atts=array()) {
    $atts=shortcode_atts(array('movie'=>0),$atts,'tfbz_reader_ratings');$movie=tfbz_records_movie_id($atts);return $movie?tfbz_records_reader_html($movie):'';
}
add_shortcode('tfbz_reader_ratings','tfbz_records_reader_shortcode');
function tfbz_records_review_shortcode($atts=array()) {
    $atts=shortcode_atts(array('movie'=>0),$atts,'tfbz_movie_reviews');$movie=tfbz_records_movie_id($atts);if(!$movie)return '';
    return tfbz_records_critic_html($movie).tfbz_records_reader_html($movie);
}
add_shortcode('tfbz_movie_reviews','tfbz_records_review_shortcode');
function tfbz_records_append_to_movie($content){
    if(!is_singular('tfbz_movie')||!in_the_loop()||!is_main_query())return $content;
    $id=get_queried_object_id();
    return $content.tfbz_records_review_shortcode(array('movie'=>$id));
}
add_filter('the_content','tfbz_records_append_to_movie',120);
function tfbz_records_enqueue(){if(!is_admin())wp_enqueue_style('tfbz-reporting-records',plugin_dir_url(__FILE__).'records.css',array(),TFBZ_RECORDS_VERSION);}
add_action('wp_enqueue_scripts','tfbz_records_enqueue');

/** Safe, read-only operational checklist under Tools for editors and launch QA. */
function tfbz_records_admin_menu() {
    add_management_page('TFIBuzzZone Data Health','TFIBuzzZone Data Health','manage_options','tfbz-data-health','tfbz_records_admin_health');
}
add_action('admin_menu','tfbz_records_admin_menu');
function tfbz_records_admin_health() {
    if(!current_user_can('manage_options'))return;
    global $wpdb;
    $table=tfbz_records_table();
    $exists=($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table);
    $film=wp_count_posts('tfbz_movie');$box=wp_count_posts('tfbz_bo_report');$critic=wp_count_posts('tfbz_critic_review');
    $vote_count=$exists?(int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}"):0;
    $settings=get_option('tfbz_source_sync_settings',array());
    $recent=get_option('tfbz_free_public_json_status',array());
    $critics=get_option('tfbz_auto_critic_reviews_status',array());
    echo '<div class="wrap"><h1>TFIBuzzZone Data Health</h1><p>Read-only database status. A scheduled check is not proof of a numerical update.</p>';
    echo '<table class="widefat striped"><tbody>';
    $rows=array(
      'Movie records'=>(int)($film->publish??0),
      'Published box-office records (verify individual sources)'=>(int)($box->publish??0),
      'Published critic records (verify individual sources)'=>(int)($critic->publish??0),
      'Reader rating database table'=>$exists?'Present':'Missing — needs repair',
      'First-party reader votes'=>$vote_count,
      'Public account registration'=>get_option('users_can_register',false)?'Enabled':'Disabled (visitor rating signup unavailable)',
      'External structured feed'=>!empty($settings['feed_url'])&&!empty($settings['license_confirmed'])?'Configured':'Not connected',
      'Latest free JSON check'=>$recent['checked_at']??'None',
      'Free JSON records accepted in latest check'=>(int)($recent['accepted']??0),
      'Latest RSS critic check'=>$critics['checked_at']??'None',
      'Numeric critic RSS scores in latest check'=>(int)($critics['numeric_scores']??0),
    );
    foreach($rows as $label=>$value){echo '<tr><th style="width:360px">'.esc_html($label).'</th><td>'.esc_html((string)$value).'</td></tr>';}
    echo '</tbody></table><p><a href="'.esc_url(admin_url('edit.php?post_type=tfbz_movie')).'">Movies</a> · <a href="'.esc_url(admin_url('edit.php?post_type=tfbz_bo_report')).'">Box Office Reports</a> · <a href="'.esc_url(admin_url('edit.php?post_type=tfbz_critic_review')).'">Critic Reviews</a></p>';
    echo '<p>Original source links, reporting periods and permissions remain mandatory for external data. A missing source is never silently treated as zero.</p></div>';
}
