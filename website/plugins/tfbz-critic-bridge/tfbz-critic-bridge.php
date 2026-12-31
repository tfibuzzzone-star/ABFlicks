<?php
/**
 * Plugin Name: TFIBuzzZone Critic Bridge
 * Description: Reads eligible linked critic records and renders the independent Critic Meter without exposing private posts.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;

function tfbzb_rows($movie) {
    if (!$movie || get_post_type($movie) !== 'tfbz_movie' || get_post_status($movie) !== 'publish') return [];
    $ids = get_posts(['post_type'=>'tfbz_critic_review','post_status'=>['private','publish'],'numberposts'=>-1,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'tfbz_review_movie_id','value'=>$movie,'compare'=>'=','type'=>'NUMERIC'],['key'=>'tfbz_review_status','value'=>'verified']],'suppress_filters'=>true]);
    $rows=[]; $critics=[]; $publishers=[]; $urls=[];
    foreach ($ids as $id) {
        $m=static function($k) use($id){return get_post_meta($id,'tfbz_review_'.$k,true);};
        $critic=trim((string)$m('critic_id')); $name=trim((string)$m('critic')); $publisher=trim((string)$m('publisher')); $url=trim((string)$m('source_url')); $date=(string)$m('date'); $score=$m('score_5'); $original=trim((string)$m('original_rating'));
        if (!$critic || !$name || !$publisher || !is_numeric($score) || !preg_match('~^([0-9]+(?:\.[0-9]+)?)\s*/\s*([0-9]+(?:\.[0-9]+)?)$~',$original,$match)) continue;
        $score=(float)$score; $den=(float)$match[2];
        if ($den<=0 || $score<0 || $score>5 || abs($score-5*(float)$match[1]/$den)>0.011) continue;
        $parts=wp_parse_url($url); if (!$parts || empty($parts['host']) || ($parts['scheme']??'')!=='https' || isset($parts['user']) || isset($parts['pass'])) continue;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$date,$dt) || !checkdate((int)$dt[2],(int)$dt[3],(int)$dt[1]) || $date>gmdate('Y-m-d')) continue;
        $ck=strtolower($critic); $pk=strtolower(preg_replace('/\s+/',' ',$publisher)); $uk=strtolower($parts['host']).rtrim($parts['path']??'','/');
        if (isset($critics[$ck]) || isset($publishers[$pk]) || isset($urls[$uk])) continue;
        $critics[$ck]=$publishers[$pk]=$urls[$uk]=true;
        $rows[]=['name'=>$name,'publisher'=>$publisher,'url'=>$url,'date'=>$date,'score'=>$score,'original'=>$original];
    }
    return $rows;
}
function tfbzb_render($movie) {
    $rows=tfbzb_rows((int)$movie); $n=count($rows);
    $html='<section class="tfbz-meter-critic tfbzb-meter" aria-label="Critic Meter" style="box-sizing:border-box;background:#17171b;color:#f5f5f0;border:1px solid #514735;border-radius:16px;padding:1rem;text-align:center;min-width:0"><h3 style="color:#edc879">Critic Meter</h3>';
    if ($n<5) $html.='<p>Pending · minimum 5 eligible reviews</p>';
    else { $avg=array_sum(array_column($rows,'score'))/$n; $html.='<p style="font-size:2rem;font-weight:700;color:#edc879"><strong>'.esc_html(number_format($avg,2)).' / 5</strong></p>'; }
    $html.='<p>'.esc_html((string)$n).' eligible critic reviews</p>';
    if ($n) { $html.='<details><summary>Review sources</summary><ul style="text-align:left;overflow-wrap:anywhere">'; foreach($rows as $r) $html.='<li><a style="color:#edc879" href="'.esc_url($r['url']).'" rel="noopener noreferrer">'.esc_html($r['publisher']).'</a> · '.esc_html($r['name']).' · <strong>'.esc_html($r['original']).'</strong> · '.esc_html($r['date']).'</li>'; $html.='</ul></details>'; }
    return $html.'</section>';
}
// Replace only the known generated directory meter; preserve all other content.
add_filter('the_content', function($content){
    $movie=get_the_ID(); if (!$movie || get_post_type($movie)!=='tfbz_movie' || !is_string($content)) return $content;
    $pattern='~<section\b(?=[^>]*\bclass="[^"]*\btfbz-directory-meter\b[^"]*")(?=[^>]*\bdata-tfbz-critic-film="'.(int)$movie.'")[^>]*>.*?</section>~is';
    if (!preg_match($pattern,$content)) return $content;
    // Preserve the original output if no eligible rows are available.
    if (!tfbzb_rows($movie)) return $content;
    return preg_replace_callback($pattern,static function()use($movie){return tfbzb_render($movie);},$content,1);
}, PHP_INT_MAX);
add_shortcode('tfbzb_critic_meter',function($atts){$a=shortcode_atts(['movie'=>get_the_ID()],$atts);return tfbzb_render(absint($a['movie']));});
