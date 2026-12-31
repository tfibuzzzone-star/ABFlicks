<?php $_SERVER['HTTP_HOST']='127.0.0.1:8090';require dirname(__DIR__).'/.local/wp/wp-load.php';$D=FD;
$att=function($id,$u){if(!get_post($id))wp_insert_attachment(['import_id'=>$id,'post_mime_type'=>'image/webp','post_title'=>'a'],'x.webp');update_post_meta($id,'stub_url',$u);};
foreach(json_decode(file_get_contents($D.'med.json'),true) as $m)$att($m['id'],$m['source_url']);
foreach(json_decode(file_get_contents($D.'ppl.json'),true) as $p){if(!get_post($p['id']))wp_insert_post(['import_id'=>$p['id'],'post_type'=>'tfbz_person','post_status'=>'publish','post_title'=>html_entity_decode($p['title']['rendered']),'post_name'=>$p['slug']]);if($p['featured_media'])update_post_meta($p['id'],'_thumbnail_id',$p['featured_media']);if(!$p['slug']){$wpdb->update($wpdb->posts,['post_name'=>''],['ID'=>$p['id']]);clean_post_cache($p['id']);}}
kses_remove_filters();
$G=['rrr-2022'=>['Action','Drama'],'dada-2026'=>[],'pushpa-2-the-rule-2024'=>['Action','Drama'],'kalki-2898-ad-2024'=>['Action','Science Fiction'],'mahanati-2018'=>['Drama','Biography'],'aakasamlo-oka-tara-2026'=>['Drama','Romance']];$R=['rrr-2022'=>'S. S. Rajamouli','mahanati-2018'=>'Nag Ashwin','kalki-2898-ad-2024'=>'Nag Ashwin'];
foreach(glob($D.'*-*.json') as $f){$m=json_decode(file_get_contents($f),true)[0]??null;if(!$m)continue;$id=$m['id'];$a=['post_type'=>'tfbz_movie','post_status'=>'publish','post_title'=>html_entity_decode($m['title']['rendered'],ENT_QUOTES),'post_name'=>$m['slug'],'post_content'=>wp_slash($m['content']['rendered'])];
 if(get_post($id))wp_update_post($a+['ID'=>$id]);else wp_insert_post($a+['import_id'=>$id]);
 foreach($m['meta'] as $k=>$v)if(strpos($k,'tfbz_')===0)update_post_meta($id,$k,wp_slash($v));
 if($m['featured_media'])update_post_meta($id,'_thumbnail_id',$m['featured_media']);update_post_meta($id,'_bd',$m['backdrop_attachment_id']);update_post_meta($id,'_mt',$m['media_type']);
 foreach($G[$m['slug']]??[] as $g)wp_set_object_terms($id,$g,'tfbz_film_genre',true);if(isset($R[$m['slug']]))wp_set_object_terms($id,$R[$m['slug']],'tfbz_film_director');
 $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '%abflicks_film%'");echo $m['slug'],' ',get_post($id)->post_name,"\n";}
flush_rewrite_rules();
