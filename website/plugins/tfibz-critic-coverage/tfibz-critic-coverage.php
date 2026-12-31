<?php
/**
 * Plugin Name: TFIBuzzZone Critic Coverage
 * Description: A source-attributed, deduplicated critic-rating registry with hourly RSS candidate discovery and a transparent coverage queue. Does not claim worldwide completeness.
 * Version: 0.3.1
 * Author: TFIBuzzZone
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }

const TFBZ_LEDGER_OPTION='tfbz_critic_ledger_v1';
const TFBZ_CANDIDATES_OPTION='tfbz_critic_candidates_v1';
const TFBZ_STATUS_OPTION='tfbz_critic_sync_status_v1';
const TFBZ_CRON_HOOK='tfbz_critic_hourly_discovery';

function tfbz_key($str) {
    $str=remove_accents(wp_strip_all_tags((string)$str));
    $str=strtolower(trim($str));
    $str=preg_replace('/[^a-z0-9]+/','-',$str);
    return trim($str,'-');
}
function tfbz_source_key($url) {
    $parts=wp_parse_url($url);
    if (empty($parts['host'])) return '';
    return hash('sha256',strtolower($parts['host']).rtrim(isset($parts['path'])?$parts['path']:'','/'));
}
function tfbz_reviewer_key($row) {
    $name=isset($row['critic'])?trim((string)$row['critic']):'';
    $pub=isset($row['publisher'])?(string)$row['publisher']:'';
    if (!$name || preg_match('/^(review desk|editorial desk|team|staff|desk)$/i',$name)) return 'desk:'.tfbz_key($pub);
    return 'critic:'.tfbz_key($name);
}
function tfbz_ledger() { $rows=get_option(TFBZ_LEDGER_OPTION,[]); return is_array($rows)?$rows:[]; }
function tfbz_candidates() { $rows=get_option(TFBZ_CANDIDATES_OPTION,[]); return is_array($rows)?$rows:[]; }
function tfbz_save_review($row) {
    if (empty($row['url']) || !wp_http_validate_url($row['url'])) return new WP_Error('invalid_url','Source URL must be a publicly accessible HTTPS page.');
    if (strpos($row['url'],'https://')!==0) return new WP_Error('https_required','HTTPS source URL required.');
    $value=isset($row['rating'])?(float)$row['rating']:-1;
    $scale=isset($row['scale'])?(float)$row['scale']:5;
    if ($scale<=0 || $value<0 || $value>$scale || empty($row['publisher'])) return new WP_Error('invalid_score','A publisher and a numerical rating within the declared scale are required.');
    $rows=tfbz_ledger();
    $key=tfbz_source_key($row['url']);
    $row['publisher']=sanitize_text_field($row['publisher']);
    $row['critic']=sanitize_text_field(isset($row['critic'])?$row['critic']:'Editorial desk');
    $row['url']=esc_url_raw($row['url']);
    $row['rating']=round(5*$value/$scale,4);
    $row['scale']=5;
    $row['verified_at']=current_time('mysql',true);
    $row['reviewer_key']=tfbz_reviewer_key($row);
    $row['movie']='aakasamlo-oka-tara';
    $rows[$key]=$row;
    update_option(TFBZ_LEDGER_OPTION,$rows,false);
    return $key;
}
function tfbz_critic_stats() {
    $rows=tfbz_ledger(); $dedup=[];
    foreach ($rows as $row) {
        if (empty($row['reviewer_key']) || !isset($row['rating'])) continue;
        $key=$row['reviewer_key'];
        // Keep the first known unique reviewer; flag additional reviews from the same critic for manual audit.
        if (!isset($dedup[$key])) $dedup[$key]=$row;
    }
    $count=count($dedup); $sum=0;
    foreach ($dedup as $row) $sum+=(float)$row['rating'];
    return ['count'=>$count,'average'=>$count?round($sum/$count,2):null,'sources'=>count($rows),'duplicate_reviewers'=>count($rows)-$count];
}
function tfbz_seed_from_existing_page() {
    $rows=tfbz_ledger(); if (count($rows)>0) return;
    $content=get_post_field('post_content',64);
    if (!$content || strpos($content,'VIEW ALL 37 REVIEW SOURCES')===false) return;
    // Extract the exact link-card structure previously published by TFIBuzzZone.
    preg_match_all('~<a\s+rel="noopener noreferrer"\s+target="_blank"\s+href="(https://[^"]+)"[^>]*>\s*<span[^>]*>\s*<strong>(.*?)</strong>\s*<span[^>]*>(.*?)</span>\s*</span>\s*<strong[^>]*>([0-9]+(?:\.[0-9]+)?)/5</strong>\s*</a>~si',$content,$m,PREG_SET_ORDER);
    foreach ($m as $row) {
        tfbz_save_review(['url'=>html_entity_decode($row[1]),'publisher'=>wp_strip_all_tags($row[2]),'critic'=>wp_strip_all_tags($row[3]),'rating'=>(float)$row[4],'scale'=>5]);
    }
}
function tfbz_activate() {
    tfbz_seed_from_existing_page();
    if (!wp_next_scheduled(TFBZ_CRON_HOOK)) wp_schedule_event(time()+300,'hourly',TFBZ_CRON_HOOK);
}
register_activation_hook(__FILE__,'tfbz_activate');
register_deactivation_hook(__FILE__,function(){wp_clear_scheduled_hook(TFBZ_CRON_HOOK);});

// Only indexed feed metadata is stored. Scraping full copyrighted review articles is not performed.
function tfbz_discover() {
    $queries=[
        '"Aakasamlo Oka Tara" "review" "rating"',
        '"Aakasamlo Oka Thara" film review stars',
        '"ఆకాశంలో ఒక తార" "రివ్యూ" "రేటింగ్"',
        '"Aakasamlo Oka Tara" movie critics review 2026'
    ];
    $candidates=tfbz_candidates();$errors=[];$added=0;$feeds_ok=0;
    foreach ($queries as $q) {
        $url='https://news.google.com/rss/search?q='.rawurlencode($q).'&hl=en-IN&gl=IN&ceid=IN:en';
        $response=wp_safe_remote_get($url,['timeout'=>12,'redirection'=>3,'limit_response_size'=>524288,'user-agent'=>'TFIBuzzZone source discovery (+https://tfibuzzzone.com/reviews/)']);
        if (is_wp_error($response)) {$errors[]=substr($response->get_error_message(),0,120);continue;}
        if (wp_remote_retrieve_response_code($response)!==200) {$errors[]='Feed HTTP '.wp_remote_retrieve_response_code($response);continue;}
        $body=wp_remote_retrieve_body($response);
        if (!function_exists('simplexml_load_string')) {$errors[]='PHP XML extension unavailable';break;}
        $xml=@simplexml_load_string($body,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);
        if (!$xml || empty($xml->channel->item)) {$errors[]='Feed XML unavailable';continue;}
        $feeds_ok++;
        foreach ($xml->channel->item as $item) {
            $title=sanitize_text_field((string)$item->title);
            $link=esc_url_raw((string)$item->link);
            if (!$link || stripos($title,'aakasamlo')===false && strpos($title,'ఆకాశంలో')===false) continue;
            $key=tfbz_source_key($link); if (!$key || isset($candidates[$key])) continue;
            $candidates[$key]=['title'=>$title,'url'=>$link,'discovered'=>current_time('mysql',true),'state'=>'needs_primary_source_verification'];$added++;
        }
    }
    // Retain the most recent 1000 discovery candidates, not an unbounded list.
    if (count($candidates)>1000) $candidates=array_slice($candidates,-1000,null,true);
    update_option(TFBZ_CANDIDATES_OPTION,$candidates,false);
    update_option(TFBZ_STATUS_OPTION,['last_attempt'=>current_time('mysql',true),'last_success'=>$feeds_ok?current_time('mysql',true):null,'feeds_ok'=>$feeds_ok,'new_candidates'=>$added,'errors'=>$errors],false);
}
add_action(TFBZ_CRON_HOOK,'tfbz_discover');

add_shortcode('tfbz_critic_average',function(){ $s=tfbz_critic_stats();return esc_html($s['count']>=5?number_format_i18n($s['average'],2):'Pending');});
add_shortcode('tfbz_critic_count',function(){ $s=tfbz_critic_stats();return esc_html((string)$s['count']);});
add_shortcode('tfbz_critic_coverage_status',function(){
    $s=tfbz_critic_stats();$run=get_option(TFBZ_STATUS_OPTION,[]);
    return '<span class="tfbz-coverage-status">'.esc_html($s['count'].' source-attributed reviews indexed; new candidates '.count(tfbz_candidates()).'; last discovery run '.(isset($run['last_attempt'])?$run['last_attempt'].' UTC':'not yet completed').'. Not an exhaustive worldwide count.').'</span>';
});

add_action('admin_menu',function(){add_management_page('TFIBuzzZone Critics','TFIBuzzZone Critics','manage_options','tfbz-critic-coverage','tfbz_admin_page');});
function tfbz_admin_page() {
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['tfbz_refresh']) && check_admin_referer('tfbz_refresh')) tfbz_discover();
    if (isset($_POST['tfbz_add']) && check_admin_referer('tfbz_add')) {
        $result=tfbz_save_review(['url'=>isset($_POST['url'])?wp_unslash($_POST['url']):'', 'publisher'=>isset($_POST['publisher'])?wp_unslash($_POST['publisher']):'', 'critic'=>isset($_POST['critic'])?wp_unslash($_POST['critic']):'', 'rating'=>isset($_POST['rating'])?wp_unslash($_POST['rating']):'', 'scale'=>isset($_POST['scale'])?wp_unslash($_POST['scale']):5]);
        echo '<div class="notice notice-'.(is_wp_error($result)?'error':'success').'"><p>'.esc_html(is_wp_error($result)?$result->get_error_message():'Verified review added to registry.').'</p></div>';
    }
    $s=tfbz_critic_stats();$runs=get_option(TFBZ_STATUS_OPTION,[]);$c=tfbz_candidates();
    echo '<div class="wrap"><h1>TFIBuzzZone — Critics Coverage</h1>';
    echo '<p><strong>'.esc_html((string)$s['count']).'</strong> distinct reviewer keys / <strong>'.esc_html((string)$s['sources']).'</strong> linked source reviews / <strong>'.esc_html((string)count($c)).'</strong> discovered candidates awaiting verification.</p>';
    echo '<p>Mean of verified, unique scored critics: <strong>'.esc_html($s['average']===null?'Pending':number_format($s['average'],2).'/5').'</strong>. This is not a guaranteed 100% worldwide count.</p>';
    echo '<p>WP-Cron next run: '.esc_html(wp_next_scheduled(TFBZ_CRON_HOOK)?gmdate('Y-m-d H:i:s',wp_next_scheduled(TFBZ_CRON_HOOK)).' UTC':'not scheduled').' (requires site traffic or a real server cron trigger).</p>';
    echo '<p>Last attempt: '.esc_html(isset($runs['last_attempt'])?$runs['last_attempt'].' UTC':'None').' | Feed successes: '.esc_html(isset($runs['feeds_ok'])?$runs['feeds_ok']:'—').'</p>';
    if (!empty($runs['errors'])) echo '<p>Last feed errors: '.esc_html(implode(' | ',$runs['errors'])).'</p>';
    echo '<form method="post">';wp_nonce_field('tfbz_refresh');echo '<button type="submit" name="tfbz_refresh" class="button button-primary">Run discovery now</button></form>';
    echo '<h2>Add an original, verified scored review</h2><form method="post">';wp_nonce_field('tfbz_add');
    echo '<p><input required type="url" class="regular-text" name="url" placeholder="Original https source URL"></p>';
    echo '<p><input required type="text" name="publisher" placeholder="Publisher"><input type="text" name="critic" placeholder="Named critic or editorial desk"></p>';
    echo '<p><input required type="number" min="0" max="10" step="0.01" name="rating" placeholder="Rating"> out of <input type="number" min="1" max="10" step="0.01" name="scale" value="5"></p>';
    echo '<p><button class="button" name="tfbz_add">Add verified source</button></p></form>';
    echo '<h2>Newest discovered candidates (not counted until verified)</h2><table class="widefat striped"><thead><tr><th>Title / Search-result URL</th><th>Discovered UTC</th></tr></thead><tbody>';
    foreach (array_slice(array_reverse($c,true),0,75,true) as $r) echo '<tr><td><a href="'.esc_url($r['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($r['title']).'</a></td><td>'.esc_html($r['discovered']).'</td></tr>';
    echo '</tbody></table><h2>Source ledger</h2><table class="widefat striped"><thead><tr><th>Publisher</th><th>Critic</th><th>Rating</th><th>Original source</th></tr></thead><tbody>';
    foreach (tfbz_ledger() as $r) echo '<tr><td>'.esc_html($r['publisher']).'</td><td>'.esc_html($r['critic']).'</td><td>'.esc_html(number_format((float)$r['rating'],2).'/5').'</td><td><a href="'.esc_url($r['url']).'" rel="noopener noreferrer" target="_blank">Original review</a></td></tr>';
    echo '</tbody></table></div>';
}

// Public read-only status API, for independent verification that hourly discovery runs.
add_action('rest_api_init', function(){
    register_rest_route('tfbz/v1','/status',[
        'methods'=>'GET',
        'permission_callback'=>'__return_true',
        'callback'=>function(){
            $stats=tfbz_critic_stats(); $run=get_option(TFBZ_STATUS_OPTION,[]);
            $next=wp_next_scheduled(TFBZ_CRON_HOOK);
            return rest_ensure_response([
                'film'=>'aakasamlo-oka-tara',
                'counted_reviewers'=>$stats['count'],
                'sources_registered'=>$stats['sources'],
                'duplicate_reviewer_keys'=>$stats['duplicate_reviewers'],
                'average_out_of_five'=>$stats['count']>=5?$stats['average']:null,
                'discovered_unverified_candidates'=>count(tfbz_candidates()),
                'last_attempt_utc'=>isset($run['last_attempt'])?$run['last_attempt']:null,
                'last_success_utc'=>isset($run['last_success'])?$run['last_success']:null,
                'last_feeds_ok'=>isset($run['feeds_ok'])?(int)$run['feeds_ok']:0,
                'next_scheduled_utc'=>$next?gmdate('Y-m-d H:i:s',$next):null,
                'is_worldwide_exhaustive'=>false,
                'note'=>'Candidate discovery does not automatically count unverified ratings. WP-Cron requires traffic or server cron.'
            ]);
        }
    ]);
    register_rest_route('tfbz/v1','/reviews',[
        'methods'=>'GET',
        'permission_callback'=>'__return_true',
        'callback'=>function(){
            $rows=tfbz_ledger(); $arr=[];$seen=[];
            foreach($rows as $row){
                $key=isset($row['reviewer_key'])?$row['reviewer_key']:'';
                if (!$key || isset($seen[$key])) continue;
                $seen[$key]=true;
                $arr[]=['publisher'=>$row['publisher'],'critic'=>$row['critic'],'rating_out_of_five'=>(float)$row['rating'],'source_url'=>$row['url'],'verified_at_utc'=>isset($row['verified_at'])?$row['verified_at']:null];
            }
            return rest_ensure_response(['film'=>'aakasamlo-oka-tara','total'=>count($arr),'reviews'=>$arr]);
        }
    ]);
});


// These shortcodes render the current index instead of a manually hardcoded snapshot.
add_shortcode('tfbz_critic_percentage',function(){
    $s=tfbz_critic_stats();return $s['count']>=5?esc_html(number_format(($s['average']/5)*100,2,'.','')):'0';
});
add_shortcode('tfbz_critic_sources',function(){
    $s=tfbz_critic_stats();$rows=tfbz_ledger();$seen=[];$html='';
    foreach($rows as $r) {
        $key=isset($r['reviewer_key'])?$r['reviewer_key']:'';
        if(!$key || isset($seen[$key])) continue;
        $seen[$key]=true;
        $html.='<a rel="noopener noreferrer" target="_blank" href="'.esc_url($r['url']).'" style="display:flex;gap:10px;align-items:center;justify-content:space-between;padding:11px 12px;background:#15171F;border:1px solid #36363B;border-radius:8px;color:#E7E5E1;text-decoration:none;">';
        $html.='<span style="display:block;min-width:0;font-size:13px;line-height:1.35;"><strong>'.esc_html($r['publisher']).'</strong><span style="display:block;color:#9B9BA4;font-size:11px;">'.esc_html($r['critic']).'</span></span>';
        $html.='<strong style="font-size:14px;color:#D4AF37;white-space:nowrap;">'.esc_html(number_format((float)$r['rating'],2,'.','')).'/5</strong></a>';
    }
    return '<details style="margin:19px 0 0;padding:14px 15px;border-radius:12px;background:#0C0E14;border:1px solid #424047;color:#CFCFD5;">'
        .'<summary style="cursor:pointer;color:#D4AF37;font-size:13px;font-weight:700;letter-spacing:.02em;">VIEW ALL '.esc_html((string)$s['count']).' SOURCED REVIEWS &amp; SCORES</summary>'
        .'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:8px;margin-top:15px;">'.$html.'</div>'
        .'<p style="font-size:11px;color:#9B9BA4;line-height:1.6;margin-top:15px;">One numerical rating per critic or identifiable publication review desk. No fixed maximum. Unverified candidates are excluded; worldwide coverage is not guaranteed.</p></details>';
});

// Admin-only diagnostic helper. Deliberately inaccessible to anonymous visitors.
add_shortcode('tfbz_critic_run_discovery_admin',function(){
    if(!current_user_can('manage_options')) return '';
    do_action(TFBZ_CRON_HOOK);
    $s=get_option(TFBZ_STATUS_OPTION,[]);
    return '<p>Feed discovery test run: '.esc_html(wp_json_encode($s)).'</p>';
});


// Secondary discovery channel: Bing RSS returns original article URLs in some regions.
// New ratings are counted AUTOMATICALLY only when a publisher exposes explicit, consistent
// schema.org Review / reviewRating metadata for this exact film. Everything else remains
// a candidate requiring verification. No unstructured sentiment estimation is used.
function tfbz_review_jsonld($html, $url) {
    preg_match_all('~<script[^>]*application/ld\+json[^>]*>(.*?)</script>~si',$html,$scripts,PREG_SET_ORDER);
    if (!$scripts) return null;
    $stack=[];
    foreach ($scripts as $piece) {
        $data=json_decode(html_entity_decode(trim($piece[1]),ENT_QUOTES|ENT_HTML5,'UTF-8'),true);
        if (is_array($data)) $stack[]=$data;
    }
    $maxNodes=0;
    while ($stack && $maxNodes++<500) {
        $node=array_pop($stack);
        if (!is_array($node)) continue;
        $type=isset($node['@type'])?$node['@type']:'';
        $types=is_array($type)?$type:[$type];
        if (in_array('Review',$types,true)) {
            $item=isset($node['itemReviewed'])?$node['itemReviewed']:null;
            $target=is_array($item)?(isset($item['name'])?$item['name']:''):($item?:'');
            $target=is_array($target)?implode(' ',$target):(string)$target;
            // Intentionally require an explicit itemReviewed film name: page title alone is insufficient.
            if (!preg_match('~aakasamlo|aakashamlo|aakasam lo|ఆకాశంలో~iu',$target)) continue;
            $rating=isset($node['reviewRating'])?$node['reviewRating']:null;
            if (!is_array($rating) || !isset($rating['ratingValue']) || !is_numeric($rating['ratingValue'])) continue;
            $best=isset($rating['bestRating'])?(float)$rating['bestRating']:5;
            $val=(float)$rating['ratingValue'];
            if ($best<=0 || $best>10 || $val<0 || $val>$best) continue;
            $name='';
            if (isset($node['author'])) {
                $a=$node['author'];$name=is_array($a)?(isset($a['name'])?$a['name']:''):(string)$a;
            }
            $host=wp_parse_url($url,PHP_URL_HOST);$host=is_string($host)?$host:'';
            $pub=preg_replace('/^www\./','',$host);
            if (isset($node['publisher'])) {
                $pubObj=$node['publisher'];
                $pubName=is_array($pubObj)?(isset($pubObj['name'])?$pubObj['name']:''):(string)$pubObj;
                if ($pubName) $pub=$pubName;
            }
            return ['publisher'=>$pub,'critic'=>$name?$name:'Editorial desk','rating'=>$val,'scale'=>$best,'url'=>$url];
        }
        foreach ($node as $v) if (is_array($v)) $stack[]=$v;
    }
    return null;
}
function tfbz_robots_permits($url) {
    $scheme=wp_parse_url($url,PHP_URL_SCHEME); $host=wp_parse_url($url,PHP_URL_HOST);
    if ($scheme!=='https' || !$host) return false;
    $key='tfbz_robots_'.substr(hash('sha256',$host),0,26);
    $allowed=get_transient($key);
    if ($allowed!==false) return (bool)$allowed;
    $robots=wp_safe_remote_get('https://'.$host.'/robots.txt',['timeout'=>6,'redirection'=>2,'limit_response_size'=>102400]);
    if (is_wp_error($robots)) return false;
    $http=wp_remote_retrieve_response_code($robots);
    if ($http===404) {set_transient($key,1,DAY_IN_SECONDS);return true;}
    if ($http!==200) return false;
    $path=wp_parse_url($url,PHP_URL_PATH);$path=$path?:'/';
    $group=false;$blocked=false;
    foreach (preg_split('/\r?\n/',wp_remote_retrieve_body($robots)) as $line) {
        $line=trim(preg_replace('/#.*$/','',$line));if (!$line) continue;
        if (stripos($line,'User-agent:')===0) {$group=trim(substr($line,11))==='*';continue;}
        if ($group && stripos($line,'Disallow:')===0) {
            $rule=trim(substr($line,9));
            if ($rule && $rule==='/' || $rule && strpos($path,$rule)===0) {$blocked=true;break;}
        }
    }
    set_transient($key,$blocked?0:1,DAY_IN_SECONDS);
    return !$blocked;
}
function tfbz_discover_bing() {
    $queries=['Aakasamlo Oka Tara review rating 2026','ఆకాశంలో ఒక తార రివ్యూ రేటింగ్ 2026'];
    $known=tfbz_ledger();$candidates=tfbz_candidates();$feeds_ok=0;$new_verified=0;$new_candidates=0;$checked=0;$errors=[];
    foreach($queries as $q) {
        $url='https://www.bing.com/news/search?q='.rawurlencode($q).'&format=rss';
        $response=wp_safe_remote_get($url,['timeout'=>10,'redirection'=>2,'limit_response_size'=>524288]);
        if (is_wp_error($response)) {$errors[]='Bing RSS: '.$response->get_error_message();continue;}
        if (wp_remote_retrieve_response_code($response)!==200) {$errors[]='Bing RSS HTTP '.wp_remote_retrieve_response_code($response);continue;}
        if(!function_exists('simplexml_load_string')) break;
        $rss=@simplexml_load_string(wp_remote_retrieve_body($response),'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);
        if (!$rss || empty($rss->channel->item)) {$errors[]='Bing RSS empty';continue;}
        $feeds_ok++;
        foreach($rss->channel->item as $item) {
            $title=sanitize_text_field((string)$item->title);$link=esc_url_raw((string)$item->link);
            if (!$link || !wp_http_validate_url($link) || strpos($link,'https://')!==0) continue;
            if(!preg_match('~aakasamlo|aakashamlo|ఆకాశంలో~iu',$title))continue;
            $key=tfbz_source_key($link);if(!$key)continue;
            if (!isset($candidates[$key])) { $candidates[$key]=['title'=>$title,'url'=>$link,'discovered'=>current_time('mysql',true),'state'=>'needs_review'];$new_candidates++; }
            if(isset($known[$key]) || $checked>=12)continue;
            // No robot-rule bypass, no login or paywall bypass, and do not read article text for republication.
            if(!tfbz_robots_permits($link)) { $candidates[$key]['state']='robots_unavailable_or_disallowed';continue; }
            $checked++;
            $page=wp_safe_remote_get($link,['timeout'=>8,'redirection'=>3,'limit_response_size'=>750000]);
            if(is_wp_error($page) || wp_remote_retrieve_response_code($page)!==200)continue;
            $review=tfbz_review_jsonld(wp_remote_retrieve_body($page),$link);
            if(!$review)continue;
            $saved=tfbz_save_review($review);
            if(!is_wp_error($saved)) {$candidates[$key]['state']='auto_verified_schema_review';$known[$key]=$review;$new_verified++;}
        }
    }
    if(count($candidates)>1000)$candidates=array_slice($candidates,-1000,null,true);
    update_option(TFBZ_CANDIDATES_OPTION,$candidates,false);
    $status=get_option(TFBZ_STATUS_OPTION,[]);
    $status['bing_last_attempt']=current_time('mysql',true);
    $status['bing_feeds_ok']=$feeds_ok;$status['bing_new_candidates']=$new_candidates;
    $status['bing_auto_verified']=$new_verified;$status['bing_primary_articles_checked']=$checked;
    $status['bing_errors']=$errors;
    update_option(TFBZ_STATUS_OPTION,$status,false);
}
add_action(TFBZ_CRON_HOOK,'tfbz_discover_bing',20);
