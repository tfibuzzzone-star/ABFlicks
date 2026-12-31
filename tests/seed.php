<?php $_SERVER['HTTP_HOST']='127.0.0.1:8090';require $argv[1].'/wp-load.php';$A=$argv[2];
update_option('permalink_structure','/%postname%/');update_option('active_plugins',['abflicks-home/abflicks-home.php']);
$att=function($url){$i=wp_insert_attachment(['post_mime_type'=>'image/webp','post_title'=>'i'],'x.webp');update_post_meta($i,'_wp_attached_file','x.webp');return $i;};
$n=0;$done=[];foreach(['f27','fx'] as $f)foreach(json_decode(file_get_contents("$A/$f.json"),true) as $m){if(isset($done[$m['id']]))continue;$done[$m['id']]=1;
 $id=wp_insert_post(['import_id'=>$m['id'],'post_type'=>'tfbz_movie','post_status'=>'publish','post_title'=>html_entity_decode($m['title']['rendered'],ENT_QUOTES),'post_name'=>$m['slug']]);
 foreach(['tfbz_release_date','tfbz_original_language','tfbz_poster_url'] as $k)update_post_meta($id,$k,$m['meta'][$k]);
 if(!$m['slug']){global $wpdb;$wpdb->update($wpdb->posts,['post_name'=>''],['ID'=>$id]);clean_post_cache($id);}$n++;}
foreach(array_reverse(json_decode(file_get_contents("$A/posts.json"),true)) as $p){$id=wp_insert_post(['post_status'=>'publish','post_title'=>html_entity_decode($p['title']['rendered'],ENT_QUOTES),'post_date'=>str_replace('T',' ',$p['date']),'post_date_gmt'=>'2026-12-22 00:00:00']);update_post_meta($id,'_thumbnail_id',$att(''));}
wp_insert_user(['user_login'=>'editor1','user_pass'=>wp_generate_password(),'role'=>'editor','user_email'=>'e@example.test']);
flush_rewrite_rules();echo "seeded $n films\n";
