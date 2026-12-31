<?php $_SERVER['HTTP_HOST']='127.0.0.1:8090';require $argv[1].'/wp-load.php';wp_set_current_user(1);foreach(['file','misc','plugin','class-wp-upgrader'] as $f)require_once ABSPATH."wp-admin/includes/$f.php";
$P='abflicks-home/abflicks-home.php';$home=fn()=>md5(preg_replace('/nonce":"\w+|\?ver=\S+/','',file_get_contents('http://127.0.0.1:8090/')));
if($argv[3]=='in'){
 update_option('active_plugins',[]);$b=$home();
 define('FS_METHOD','direct');$r=(new Plugin_Upgrader(new Automatic_Upgrader_Skin()))->install($argv[2]);echo 'install ',var_export($r,true),"\n";
 $a=activate_plugin($P);echo 'activate ',is_wp_error($a)?$a->get_error_message():'ok',"\n",'public home identical: ',$b===$home()?'yes':'NO',"\n";
 foreach(json_decode(file_get_contents($argv[4]),true) as $x)if($x['critic']!==null&&!get_post($x['id']))wp_insert_post(['import_id'=>$x['id'],'post_type'=>'tfbz_movie','post_status'=>'publish','post_title'=>$x['title'],'post_name'=>basename($x['link'])]);
 delete_transient('abflicks_home_data');
}else{define('FS_METHOD','direct');update_option('abflicks_home_cinemas','x|2026-12-01');deactivate_plugins($P);$r=delete_plugins([$P]);echo 'delete ',var_export($r,true),' folder left: ',is_dir(WP_PLUGIN_DIR.'/abflicks-home')?'YES':'no',' settings left: ',get_option('abflicks_home_cinemas','none'),' ',is_array(get_option('abflicks_home_rows'))?'ROWS':'none',' ',wp_next_scheduled('abflicks_home_refresh')?'JOB':'none',"\n";}
