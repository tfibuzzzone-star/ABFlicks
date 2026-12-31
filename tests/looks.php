<?php // Does by hand what the live server does after sending the page: measures every poster.
$_SERVER['HTTP_HOST']='127.0.0.1:8090';require dirname(__DIR__).'/.local/wp/wp-load.php';require_once ABFLICKS_HOME_DIR.'inc/next.php';
add_filter('home_url',fn($u)=>str_replace('http://127.0.0.1:8090','https://abflicks.com',$u)); // Posters live on the real site.

add_filter('pre_http_request',function($r,$a,$u){$c=curl_init($u);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>8]);$b=curl_exec($c);return ['response'=>['code'=>curl_getinfo($c,CURLINFO_RESPONSE_CODE),'message'=>''],'body'=>(string)$b,'headers'=>[],'cookies'=>[]];},10,3); // The test site blocks WordPress's own requests.
delete_option('abflicks_next_looks');$d=abflicks_next_data();$a=abflicks_home_data();
$u=[];foreach([$a['cinemas'],$a['ott'],$a['soon'],$a['essential'],$d['top'],$d['genres']] as $r)foreach($r as $x)if($x['img'])$u[$x['img']]=1;$todo=array_diff_key($u,abflicks_next_looks());$s=microtime(true);abflicks_next_look_at(array_keys($todo));
echo count($u),' posters, measured ',count(array_intersect_key(abflicks_next_looks(),$u)),' in ',round(microtime(true)-$s,1),"s\n";foreach(['news','top','trailers','genres','stars'] as $r)echo $r,' ',count($d[$r]),': ',implode(' / ',array_map(fn($x)=>$x['title'].(isset($x['score'])?' '.$x['note']:''),$d[$r])),"\n";foreach(['cinemas','ott','soon','essential'] as $r)echo $r,' ',count($a[$r]),"\n";
