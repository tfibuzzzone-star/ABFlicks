<?php // Local stand-in for the real site's film plugins, serving saved public data.
add_action('init',function(){
 register_post_type('tfbz_movie',['public'=>true,'supports'=>['title','thumbnail','custom-fields'],'rewrite'=>['slug'=>'movies'],'show_in_rest'=>true,'rest_base'=>'tfbz-movies']);
 foreach(['actor','director','year'] as $t)register_taxonomy("tfbz_film_$t",'tfbz_movie',['public'=>true,'rewrite'=>['slug'=>"film-$t"]]);
});
add_action('init',function(){register_post_type('tfbz_critic_review',['public'=>true]);});
add_action('rest_api_init',function(){ if(get_option('stub_off'))return; $d=__DIR__.'/../data/api/';
 foreach(['ott-catalog'=>'ott.json','discovery/ratings'=>'rat.json'] as $r=>$f)register_rest_route('tfbz-catalog/v1',"/$r",['methods'=>'GET','permission_callback'=>'__return_true','callback'=>fn()=>json_decode(file_get_contents($d.$f),true)]);
});
class Jetpack_Options{static function get_option($k){return 258869191;}}
add_action('init',function(){if(get_option('stub_boom'))add_filter('option_abflicks_home_rows',function(){throw new Error('boom');});});
