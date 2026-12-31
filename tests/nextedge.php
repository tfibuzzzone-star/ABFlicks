<?php // The new homepage: who sees it, and what happens when data is missing or bad.
$_SERVER['HTTP_HOST']='127.0.0.1:8090';$R=dirname(__DIR__);require $R.'/.local/wp/wp-load.php';require_once ABFLICKS_HOME_DIR.'inc/next.php';$key=trim(file_get_contents($R.'/.local/key'));$bad=0;
$t=function($n,$ok)use(&$bad){echo $ok?'ok   ':'FAIL ',$n,"\n";$bad+=!$ok;};$get=function($q)use(&$hd){$h=(string)@file_get_contents('http://127.0.0.1:8090/'.$q,false,stream_context_create(['http'=>['ignore_errors'=>true]]));$hd=implode("\n",$http_response_header??[]);return $h;};
$Q="?abflicks_home=preview&key=$key";$new=fn($h)=>strpos($h,'<body class="nx')!==false;$old=fn($h)=>strpos($h,'id="newsbox"')!==false&&strpos($h,'next.css')===false;
$reset=function(){delete_option('abflicks_next_rows');};$reset();
$t('visitor gets the new homepage',$new($get('')));$t('visitor page has no trace of the preview',!preg_match('#abflicks_home=preview|Private preview|noindex|data-pass#',$get('')));
foreach(['wrong key'=>'?abflicks_home=preview&key=abc','no key'=>'?abflicks_home=preview','key without the word'=>"?key=$key",'list as key'=>'?abflicks_home=preview&key[]=1'] as $n=>$q)$t("$n: no new design",!$new($get($q)));
$s=microtime(true);$h=$get($Q);$a=round((microtime(true)-$s)*1000);$s=microtime(true);$h=$get($Q);$b=round((microtime(true)-$s)*1000);$t("private link gets the new design (first $a ms, then $b ms, ".round(strlen($h)/1024).' KB)',$new($h)&&substr(trim($h),-7)==='</html>');
$t('not cached, not indexed, no referrer',preg_match('/no-cache|no-store/i',$hd)&&stripos($hd,'noindex')!==false&&stripos($hd,'no-referrer')!==false);$t('no visit counted',strpos($h,'stats.wp.com')===false);$t('no PHP messages in page',!preg_match('/(Warning|Notice|Deprecated|Fatal error)<?\/?b?>?:/',$h));
$d=abflicks_next_data();$t('top rated: order, 2.5 and up, 10 at most',(function($r){$x=array_column($r,'score');$y=$x;rsort($y);return $x===$y&&min($x)>=2.5&&count($x)<=10;})($d['top']));$t('top rated: Telugu only',!in_array('OM: Operation Mole',array_column($d['top'],'title')));
$t('no film twice in genres',count(array_unique(array_column($d['genres'],'img')))===count($d['genres']));$t('every trailer has a wide picture and video',!array_filter($d['trailers'],fn($x)=>!$x['img']||strlen($x['y'])!==11));
$with=function($c)use($d,$get,$Q){update_option('abflicks_next_rows',array_replace($d,$c),false);return $get($Q);};
$h=$with(['top'=>array_slice($d['top'],0,4),'stars'=>[],'trailers'=>array_slice($d['trailers'],0,1),'genres'=>[],'news'=>[]]);$t('short rows are left out, page still whole',$new($h)&&!preg_match('/id="(top-rated|stars|trailers|genres|news)"/',$h)&&strpos($h,'id="ott"')!==false);
$x=['title'=>'<script>alert(1)</script>"x','link'=>'javascript:alert(1)','img'=>'','note'=>'<b>','score'=>4,'n'=>9];$h=$with(['top'=>array_fill(0,5,$x),'news'=>[$x,$x]]);$t('bad text and links made safe',$new($h)&&strpos($h,'<script>alert')===false&&strpos($h,'javascript:')===false);
$t('missing poster shows the name',strpos($h,'<span class="alt" aria-hidden="true">&lt;script&gt;')!==false);
$h=$with(['top'=>'broken']);$t('broken saved data: a full page is still shown',strlen($h)>5000&&strpos($h,'</html>')!==false&&strpos($h,'Fatal error')===false);
$reset();$c=get_option('abflicks_home_rows');$t('public rows untouched by the new page',!array_intersect(['top','trailers','genres'],array_keys($c)));
echo $bad?"$bad FAILED\n":"all passed\n";
