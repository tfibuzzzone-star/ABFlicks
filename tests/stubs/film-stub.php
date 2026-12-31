<?php // Local stand-in for the live film plugins.
const FD=__DIR__.'/../data/film/';
add_action('init',function(){register_post_type('tfbz_person',['public'=>true,'supports'=>['title','thumbnail'],'rewrite'=>['slug'=>'people'],'show_in_rest'=>true]);
 foreach(['genre'=>'genre','language'=>'film-language'] as $t=>$s)register_taxonomy("tfbz_film_$t",'tfbz_movie',['public'=>true,'rewrite'=>['slug'=>$s]]);});
add_action('rest_api_init',function(){foreach(['backdrop_attachment_id'=>'_bd','media_type'=>'_mt'] as $k=>$m)register_rest_field('tfbz_movie',$k,['get_callback'=>fn($p)=>get_post_meta($p['id'],$m,true)?:null]);});
add_filter('the_content',function($c){$p=get_post();$f=FD.$p->post_name.'.src';if($p->post_type!='tfbz_movie'||!in_the_loop()||!is_main_query()||!is_file($f))return $c;if(get_option('stub_filmboom'))throw new Error('film boom');return str_replace("<!--","<!--",file_get_contents($f));},99);
add_filter('wp_get_attachment_url',fn($u,$i)=>get_post_meta($i,'stub_url',true)?:$u,10,2);
add_filter('image_downsize',fn($d,$i)=>($u=get_post_meta($i,'stub_url',true))?[$u,768,1024,false]:$d,10,2);
