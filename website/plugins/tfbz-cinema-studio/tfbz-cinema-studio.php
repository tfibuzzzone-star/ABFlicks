<?php
/**
 * Plugin Name: TFIBuzzZone Cinema Studio
 * Description: Curated 29-film starter catalog, accessible cinematic home intro and source-validated box office CSV staging tools. Extends, never replaces, the existing Film Universe and Reporting Records plugins.
 * Version: 1.0.4
 * Author: TFIBuzzZone
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
const TFBZ_STUDIO_VERSION='1.0.4';
function tfbz_studio_rows(){
  $json=<<<'TFBZSEEDJSON'
[{"title":"RRR","date":"2022-03-25","language":"Telugu","genres":["Action","Drama"],"director":"S. S. Rajamouli","cast":["N. T. Rama Rao Jr.","Ram Charan"],"summary":"Period action drama about friendship and resistance."},{"title":"Baahubali: The Beginning","date":"2015-07-10","language":"Telugu","genres":["Action","Fantasy"],"director":"S. S. Rajamouli","cast":["Prabhas","Rana Daggubati"],"summary":"Epic fantasy action drama."},{"title":"Baahubali 2: The Conclusion","date":"2017-04-28","language":"Telugu","genres":["Action","Fantasy"],"director":"S. S. Rajamouli","cast":["Prabhas","Rana Daggubati"],"summary":"Epic fantasy sequel."},{"title":"Eega","date":"2012-07-06","language":"Telugu","genres":["Fantasy","Thriller"],"director":"S. S. Rajamouli","cast":["Nani","Samantha Ruth Prabhu"],"summary":"Fantasy revenge drama."},{"title":"Pushpa: The Rise","date":"2021-12-17","language":"Telugu","genres":["Action","Drama"],"director":"Sukumar","cast":["Allu Arjun","Rashmika Mandanna"],"summary":"Crime action drama."},{"title":"Pushpa 2: The Rule","date":"2024-12-05","language":"Telugu","genres":["Action","Drama"],"director":"Sukumar","cast":["Allu Arjun","Rashmika Mandanna"],"summary":"Crime action sequel."},{"title":"Kalki 2898 AD","date":"2024-06-27","language":"Telugu","genres":["Science Fiction","Action"],"director":"Nag Ashwin","cast":["Prabhas","Deepika Padukone"],"summary":"Science-fiction epic."},{"title":"Salaar: Part 1 – Ceasefire","date":"2023-12-22","language":"Telugu","genres":["Action","Thriller"],"director":"Prashanth Neel","cast":["Prabhas","Prithviraj Sukumaran"],"summary":"Action drama."},{"title":"Hanu-Man","date":"2024-01-12","language":"Telugu","genres":["Fantasy","Action"],"director":"Prasanth Varma","cast":["Teja Sajja","Amritha Aiyer"],"summary":"Superhero fantasy adventure."},{"title":"Devara: Part 1","date":"2024-09-27","language":"Telugu","genres":["Action","Drama"],"director":"Koratala Siva","cast":["N. T. Rama Rao Jr.","Janhvi Kapoor"],"summary":"Coastal action drama."},{"title":"Sita Ramam","date":"2022-08-05","language":"Telugu","genres":["Romance","Drama"],"director":"Hanu Raghavapudi","cast":["Dulquer Salmaan","Mrunal Thakur"],"summary":"Period romance drama."},{"title":"Rangasthalam","date":"2018-03-30","language":"Telugu","genres":["Drama","Action"],"director":"Sukumar","cast":["Ram Charan","Samantha Ruth Prabhu"],"summary":"Rural period drama."},{"title":"Jersey","date":"2019-04-19","language":"Telugu","genres":["Sports","Drama"],"director":"Gowtam Tinnanuri","cast":["Nani","Shraddha Srinath"],"summary":"Sports family drama."},{"title":"Dasara","date":"2023-03-30","language":"Telugu","genres":["Action","Drama"],"director":"Srikanth Odela","cast":["Nani","Keerthy Suresh"],"summary":"Rural action drama."},{"title":"Mahanati","date":"2018-05-09","language":"Telugu","genres":["Biography","Drama"],"director":"Nag Ashwin","cast":["Keerthy Suresh","Dulquer Salmaan"],"summary":"Biographical drama about actress Savitri."},{"title":"Ala Vaikunthapurramuloo","date":"2020-01-12","language":"Telugu","genres":["Action","Drama"],"director":"Trivikram Srinivas","cast":["Allu Arjun","Pooja Hegde"],"summary":"Family action drama."},{"title":"Dangal","date":"2016-12-23","language":"Hindi","genres":["Sports","Biography"],"director":"Nitesh Tiwari","cast":["Aamir Khan","Fatima Sana Shaikh"],"summary":"Biographical wrestling drama."},{"title":"3 Idiots","date":"2009-12-25","language":"Hindi","genres":["Comedy","Drama"],"director":"Rajkumar Hirani","cast":["Aamir Khan","R. Madhavan"],"summary":"Comedy drama about education and friendship."},{"title":"Jawan","date":"2023-09-07","language":"Hindi","genres":["Action","Thriller"],"director":"Atlee","cast":["Shah Rukh Khan","Nayanthara"],"summary":"Vigilante action thriller."},{"title":"Pathaan","date":"2023-01-25","language":"Hindi","genres":["Action","Thriller"],"director":"Siddharth Anand","cast":["Shah Rukh Khan","Deepika Padukone"],"summary":"Spy action thriller."},{"title":"Stree 2","date":"2024-08-15","language":"Hindi","genres":["Comedy","Horror"],"director":"Amar Kaushik","cast":["Rajkummar Rao","Shraddha Kapoor"],"summary":"Horror comedy sequel."},{"title":"Vikram","date":"2022-06-03","language":"Tamil","genres":["Action","Thriller"],"director":"Lokesh Kanagaraj","cast":["Kamal Haasan","Fahadh Faasil"],"summary":"Action thriller."},{"title":"Jailer","date":"2023-08-10","language":"Tamil","genres":["Action","Comedy"],"director":"Nelson Dilipkumar","cast":["Rajinikanth","Vinayakan"],"summary":"Action comedy drama."},{"title":"Leo","date":"2023-10-19","language":"Tamil","genres":["Action","Thriller"],"director":"Lokesh Kanagaraj","cast":["Vijay","Trisha Krishnan"],"summary":"Action thriller."},{"title":"K.G.F: Chapter 1","date":"2018-12-21","language":"Kannada","genres":["Action","Drama"],"director":"Prashanth Neel","cast":["Yash","Srinidhi Shetty"],"summary":"Period crime action drama."},{"title":"K.G.F: Chapter 2","date":"2022-04-14","language":"Kannada","genres":["Action","Drama"],"director":"Prashanth Neel","cast":["Yash","Srinidhi Shetty"],"summary":"Period crime action sequel."},{"title":"Kantara","date":"2022-09-30","language":"Kannada","genres":["Action","Drama"],"director":"Rishab Shetty","cast":["Rishab Shetty","Sapthami Gowda"],"summary":"Folklore action drama."},{"title":"Manjummel Boys","date":"2024-02-22","language":"Malayalam","genres":["Thriller","Drama"],"director":"Chidambaram","cast":["Soubin Shahir","Sreenath Bhasi"],"summary":"Survival thriller."},{"title":"Premalu","date":"2024-02-09","language":"Malayalam","genres":["Romance","Comedy"],"director":"Girish A. D.","cast":["Naslen K. Gafoor","Mamitha Baiju"],"summary":"Romantic comedy."}]
TFBZSEEDJSON;
  return json_decode($json,true)?:array();
}
function tfbz_studio_person($name){
  $slug=sanitize_title($name);
  $existing=get_page_by_path($slug,OBJECT,'tfbz_person');
  if($existing){return (int)$existing->ID;}
  $id=wp_insert_post(array('post_type'=>'tfbz_person','post_status'=>'publish','post_title'=>$name,'post_name'=>$slug),true);
  return is_wp_error($id)?0:(int)$id;
}
function tfbz_studio_seed_catalog($batch=6){
 if(!current_user_can('manage_options')||!post_type_exists('tfbz_movie')||!post_type_exists('tfbz_person'))return;
 if(get_option('tfbz_studio_seed_100_complete'))return;
 $created=0;$existing=0;$errors=array();
 $all=tfbz_studio_rows(); $cursor=(int)get_option('tfbz_studio_seed_cursor',0);
 $subset=array_slice($all,$cursor,max(1,min(8,(int)$batch)));
 foreach($subset as $film){
  $slug=sanitize_title($film['title'].' '.substr($film['date'],0,4));
  $found=get_page_by_path($slug,OBJECT,'tfbz_movie');
  if($found){$existing++;continue;}
  $credits=array();
  $director_id=tfbz_studio_person($film['director']);
  if($director_id){$credits[]=array('person_id'=>$director_id,'role'=>'Director');}
  foreach($film['cast'] as $actor){
    $person_id=tfbz_studio_person($actor);
    if($person_id){$credits[]=array('person_id'=>$person_id,'role'=>'Lead actor');}
  }
  $id=wp_insert_post(array('post_type'=>'tfbz_movie','post_status'=>'publish','post_title'=>$film['title'].' ('.substr($film['date'],0,4).')','post_name'=>$slug,'post_excerpt'=>$film['summary'],
    'post_content'=>'<!-- wp:paragraph --><p>'.esc_html($film['summary']).'</p><!-- /wp:paragraph -->',
    'meta_input'=>array('tfbz_release_date'=>$film['date'],'tfbz_release_status'=>'released','tfbz_original_language'=>$film['language'],'tfbz_credits'=>wp_json_encode($credits),'tfbz_seed_curated'=>'2026-11') ),true);
  if(is_wp_error($id)||!$id){$errors[]=$film['title'];continue;}
  if(taxonomy_exists('tfbz_film_language'))wp_set_object_terms($id,array($film['language']),'tfbz_film_language',false);
  if(taxonomy_exists('tfbz_film_genre'))wp_set_object_terms($id,$film['genres'],'tfbz_film_genre',false);
  if(taxonomy_exists('tfbz_film_year'))wp_set_object_terms($id,array(substr($film['date'],0,4)),'tfbz_film_year',false);
  if(taxonomy_exists('tfbz_film_director'))wp_set_object_terms($id,array($film['director']),'tfbz_film_director',false);
  if(taxonomy_exists('tfbz_film_actor'))wp_set_object_terms($id,$film['cast'],'tfbz_film_actor',false);
  $created++;
 }
 update_option('tfbz_studio_seed_cursor',min(count($all),$cursor+count($subset)),false);
 $prior=get_option('tfbz_studio_seed_100_report',array('created'=>0,'existing'=>0,'errors'=>array()));
 $report=array('created'=>(int)$prior['created']+$created,'existing'=>(int)$prior['existing']+$existing,'errors'=>array_merge((array)$prior['errors'],$errors),'at'=>current_time('mysql'),'progress'=>min(count($all),$cursor+count($subset)),'total'=>count($all));
 update_option('tfbz_studio_seed_100_report',$report,false);
 if($report['progress']>=count($all) && !$report['errors'])update_option('tfbz_studio_seed_100_complete',1,false);
}
// Queue this once under an administrator request, not every public view.
add_action('admin_init',function(){tfbz_studio_seed_catalog(8);},80);
add_action('rest_api_init',function(){tfbz_studio_seed_catalog(6);},25);
register_activation_hook(__FILE__,'tfbz_studio_seed_catalog');
function tfbz_studio_admin(){
 add_management_page('TFIBuzzZone Cinema Studio','TFIBuzzZone Studio','manage_options','tfbz-cinema-studio','tfbz_studio_admin_page');
}
add_action('admin_menu','tfbz_studio_admin');
function tfbz_studio_headers(){return array('movie_slug','report_date','kind','market','state','india_net','india_gross','overseas_gross','worldwide_gross','publisher','source_url','status');}
function tfbz_studio_optional_headers(){return array('aptg_gross','nizam_gross','ceded_gross','andhra_gross');}
function tfbz_studio_parse_csv($path,$import=false){
 $fp=fopen($path,'rb');if(!$fp)return array('error'=>'Could not open CSV');
 $headers=fgetcsv($fp,0,',','"','\\');if(!$headers){fclose($fp);return array('error'=>'CSV is empty');}
 $headers=array_map(function($v){return strtolower(trim((string)$v," \t\n\r\0\x0B\xEF\xBB\xBF"));},$headers);
 $missing=array_diff(tfbz_studio_headers(),$headers);
 if($missing){fclose($fp);return array('error'=>'Missing columns: '.implode(', ',$missing));}
 $total=0;$accepted=0;$skipped=0;$issues=array();$created=0;
 while(($line=fgetcsv($fp,0,',','"','\\'))!==false){
  if(++$total>500){$issues[]='Import limited to 500 rows';break;}
  if(count($line)!==count($headers)){$issues[]="Row ".($total+1).": field count mismatch";$skipped++;continue;}
  $v=array_combine($headers,$line);foreach(tfbz_studio_optional_headers() as $opt){if(!isset($v[$opt]))$v[$opt]='';}foreach($v as &$x){$x=trim($x);}unset($x);
  $film=get_page_by_path(sanitize_title($v['movie_slug']),OBJECT,'tfbz_movie');
  if(!$film||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$v['report_date'])){$issues[]="Row ".($total+1).": invalid movie slug or date";$skipped++;continue;}
  $date=DateTimeImmutable::createFromFormat('!Y-m-d',$v['report_date']);if(!$date||$date->format('Y-m-d')!==$v['report_date']){$issues[]="Row ".($total+1).": invalid date";$skipped++;continue;}
  if(!in_array($v['kind'],array('daily','cumulative'),true)||!in_array($v['status'],array('reported','estimated','corrected'),true)||!$v['market']||!$v['publisher']){$issues[]="Row ".($total+1).": invalid status, market, publisher or kind";$skipped++;continue;}
  if(!filter_var($v['source_url'],FILTER_VALIDATE_URL)||strtolower(parse_url($v['source_url'],PHP_URL_SCHEME))!=='https'){$issues[]="Row ".($total+1).": valid https source URL required";$skipped++;continue;}
  $numbers=array();$bad=false;
  foreach(array_merge(array('india_net','india_gross','overseas_gross','worldwide_gross'),tfbz_studio_optional_headers()) as $k){$x=$v[$k];if($x==='')continue;if(!is_numeric($x)||!is_finite((float)$x)||(float)$x<0){$bad=true;break;}$numbers[$k]=(float)$x;}
  if($bad||!$numbers){$issues[]="Row ".($total+1).": numbers missing or invalid";$skipped++;continue;}
  if(isset($numbers['aptg_gross'],$numbers['nizam_gross'],$numbers['ceded_gross'],$numbers['andhra_gross']) && abs($numbers['aptg_gross']-$numbers['nizam_gross']-$numbers['ceded_gross']-$numbers['andhra_gross'])>0.2){$issues[]="Row ".($total+1).": AP/TG gross total doesn't reconcile";$skipped++;continue;}
  if(isset($numbers['india_net'],$numbers['india_gross'])&&$numbers['india_net']>$numbers['india_gross']){$issues[]="Row ".($total+1).": India net exceeds gross";$skipped++;continue;}
  if(isset($numbers['india_gross'],$numbers['overseas_gross'],$numbers['worldwide_gross'])&&abs($numbers['india_gross']+$numbers['overseas_gross']-$numbers['worldwide_gross'])>0.2){$issues[]="Row ".($total+1).": totals don't reconcile";$skipped++;continue;}
  $accepted++;if(!$import)continue;
  $existing=get_posts(array('post_type'=>'tfbz_bo_report','post_status'=>array('publish','draft'), 'posts_per_page'=>1,'fields'=>'ids','meta_query'=>array('relation'=>'AND',array('key'=>'tfbz_record_movie_id','value'=>$film->ID),array('key'=>'tfbz_record_date','value'=>$v['report_date']),array('key'=>'tfbz_record_publisher','value'=>$v['publisher']),array('key'=>'tfbz_record_kind','value'=>$v['kind']),array('key'=>'tfbz_record_market','value'=>$v['market']),array('key'=>'tfbz_record_state','value'=>$v['state']))));
  // Never overwrite an existing imported report with unreviewed changes: corrections need a deliberate editor review.
  if($existing){$skipped++;continue;}
  $meta=array('tfbz_record_movie_id'=>(int)$film->ID,'tfbz_record_date'=>$v['report_date'],'tfbz_record_kind'=>$v['kind'],'tfbz_record_market'=>sanitize_text_field($v['market']),'tfbz_record_state'=>sanitize_text_field($v['state']),'tfbz_record_currency'=>'INR','tfbz_record_publisher'=>sanitize_text_field($v['publisher']),'tfbz_record_source_url'=>esc_url_raw($v['source_url']),'tfbz_record_status'=>$v['status']);
  foreach($numbers as $k=>$num)$meta['tfbz_record_'.$k]=$num;
  $pid=wp_insert_post(array('post_type'=>'tfbz_bo_report','post_status'=>'draft','post_title'=>$film->post_title.' — '.$v['report_date'].' — '.$v['publisher'],'meta_input'=>$meta),true);
  if(!is_wp_error($pid)&&$pid){$created++;}else{$issues[]="Row ".($total+1).": couldn't create draft";}
 }
 fclose($fp);return compact('total','accepted','skipped','created','issues');
}
function tfbz_studio_admin_post(){
 if(!current_user_can('manage_options'))wp_die('Permission denied');
 check_admin_referer('tfbz_studio_csv_upload');
 if(empty($_FILES['tfbz_bo_csv'])||!is_uploaded_file($_FILES['tfbz_bo_csv']['tmp_name'])||$_FILES['tfbz_bo_csv']['size']>2097152){wp_die('Upload a CSV file under 2MB');}
 $import=isset($_POST['tfbz_confirm_import'])&&$_POST['tfbz_confirm_import']==='yes';
 $result=tfbz_studio_parse_csv($_FILES['tfbz_bo_csv']['tmp_name'],$import);
 set_transient('tfbz_studio_last_import_'.get_current_user_id(),$result,600);
 wp_safe_redirect(admin_url('tools.php?page=tfbz-cinema-studio'));exit;
}
add_action('admin_post_tfbz_studio_csv','tfbz_studio_admin_post');
function tfbz_studio_admin_page(){
 if(!current_user_can('manage_options'))return;
 $report=get_option('tfbz_studio_seed_100_report',array());
 $last=get_transient('tfbz_studio_last_import_'.get_current_user_id());
 $count=function($type){$c=wp_count_posts($type);return (int)($c->publish??0);};
 echo '<div class="wrap"><h1>TFIBuzzZone Cinema Studio</h1><p>Film catalog and source-backed reporting control room. Existing box-office figures remain unchanged unless an editor verifies and publishes a new report.</p>';
 echo '<h2>Inventory</h2><p><strong>Movies:</strong> '.esc_html($count('tfbz_movie')).' &nbsp; <strong>People:</strong> '.esc_html($count('tfbz_person')).' &nbsp; <strong>Published box-office reports:</strong> '.esc_html($count('tfbz_bo_report')).' &nbsp; <strong>Published critic reviews:</strong> '.esc_html($count('tfbz_critic_review')).'</p>';
 if($report)echo '<p>Curated catalog seeding: '.esc_html((string)$report['created']).' added; '.esc_html((string)$report['existing']).' already present; '.esc_html((string)count($report['errors'])).' errors. Last executed '.esc_html($report['at']).'.</p>';
 if($last){echo '<div class="notice notice-info"><p>'.(isset($last['error'])?esc_html($last['error']):esc_html('CSV check: '.$last['total'].' read, '.$last['accepted'].' valid, '.$last['created'].' draft records created, '.$last['skipped'].' skipped.')).'</p>';foreach(array_slice($last['issues']??array(),0,20) as $issue)echo '<p>'.esc_html($issue).'</p>';echo '</div>';}
 echo '<h2>Box-office CSV uploader</h2><p>Upload trusted INR-crore reports. Validate first with the preview option. Confirmed imports create <strong>draft</strong> reports for editorial review, never publish estimates automatically. No external API necessary.</p>';
 echo '<p>Required CSV header: <code>'.esc_html(implode(',',tfbz_studio_headers())).'</code></p><p>Optional numeric columns for Telugu territories (all gross in INR crore): <code>'.esc_html(implode(',',tfbz_studio_optional_headers())).'</code>. Never put distributor share into gross columns.</p>';
 echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="tfbz_studio_csv">';wp_nonce_field('tfbz_studio_csv_upload');
 echo '<p><input type="file" name="tfbz_bo_csv" accept=".csv,text/csv" required></p><p><label><input type="checkbox" name="tfbz_confirm_import" value="yes"> Create drafts from valid new rows (otherwise validation only)</label></p><p><button class="button button-primary" type="submit">Validate / import CSV</button></p></form>';
 echo '<h2>Editorial workflow</h2><ol><li>Add movies in <a href="'.esc_url(admin_url('edit.php?post_type=tfbz_movie')).'">TFIBuzzZone Movies</a> with language, release date, credits and original source links.</li><li>Use a reputable source to prepare a CSV; keep India net/gross/overseas/worldwide separate, and use one publisher and date per row.</li><li>Validate CSV here; import as drafts; verify and publish each report from <a href="'.esc_url(admin_url('edit.php?post_type=tfbz_bo_report')).'">Box Office Reports</a>.</li><li>Enter linked critic reviews in <a href="'.esc_url(admin_url('edit.php?post_type=tfbz_critic_review')).'">Critic Reviews</a>; numerical ratings require the original score and source URL.</li><li>Reader ratings require logged-in users; registration remains disabled until privacy/anti-abuse setup is approved.</li></ol>';
 echo '<h2>Cinematic entrance</h2><p>Enabled for the homepage. Visitors can Skip and it is shown once per browser on their first visit. Reduced-motion users bypass the animation.</p></div>';
}
function tfbz_studio_intro(){
 if(is_admin()||!is_front_page()||wp_doing_ajax()||is_feed())return;
 ?>
 <div id="tfbz-theatre-gate" class="tfbz-theatre-gate" hidden aria-label="TFIBuzzZone cinematic welcome" role="dialog" aria-modal="true">
  <button type="button" class="tfbz-gate-skip" id="tfbz-gate-skip" aria-label="Skip cinematic introduction">Skip intro <span aria-hidden="true">↗</span></button>
  <div class="tfbz-gate-room"><div class="tfbz-gate-screen"><span class="tfbz-gate-overline">THE WORLD IS YOUR SCREEN</span><div class="tfbz-gate-light"></div><p class="tfbz-gate-kicker">THE CINEMA. IN FULL FRAME.</p><h2>TFI<span>BUZZ</span>ZONE</h2><p class="tfbz-gate-tag">TELUGU ROOTS. GLOBAL REACH.</p><div class="tfbz-gate-bottom"><span>01 / CINEMA</span><span>1.43:1</span></div></div></div>
  <button type="button" id="tfbz-gate-enter" class="tfbz-gate-enter">Enter the cinema <span aria-hidden="true">→</span></button>
 </div>
 <script>
 (function(){
  var gate=document.getElementById('tfbz-theatre-gate');if(!gate)return;
  var skip=document.getElementById('tfbz-gate-skip'),enter=document.getElementById('tfbz-gate-enter');
  if(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  try{if(localStorage.getItem('tfbz-gate-seen')==='1' && !(new URLSearchParams(location.search)).has('tfbz_intro'))return;}catch(e){}
  var closed=false;function close(){if(closed)return;closed=true;try{localStorage.setItem('tfbz-gate-seen','1');}catch(e){}gate.classList.add('tfbz-gate-leave');document.documentElement.classList.remove('tfbz-gate-active');window.setTimeout(function(){gate.remove();},650);}
  gate.hidden=false;document.documentElement.classList.add('tfbz-gate-active');skip.addEventListener('click',close);enter.addEventListener('click',close);
  gate.addEventListener('keydown',function(e){if(e.key==='Escape'){e.preventDefault();close();}if(e.key==='Tab'){var controls=[skip,enter];var i=controls.indexOf(document.activeElement);if(e.shiftKey&&i===0){e.preventDefault();enter.focus();}else if(!e.shiftKey&&i===1){e.preventDefault();skip.focus();}}});
  skip.focus({preventScroll:true});window.setTimeout(close,4800);
 })();
 </script>
 <?php
}
add_action('wp_footer','tfbz_studio_intro',98);
function tfbz_studio_enqueue(){if(!is_admin()&&is_front_page())wp_enqueue_style('tfbz-cinema-studio',plugin_dir_url(__FILE__).'cinema.css',array(),TFBZ_STUDIO_VERSION);}
add_action('wp_enqueue_scripts','tfbz_studio_enqueue');

/** Minimal film schema using only first-party catalog metadata; ratings are intentionally excluded. */
function tfbz_studio_movie_schema(){
 if(!is_singular('tfbz_movie'))return;
 $film=get_queried_object();if(!$film||empty($film->ID))return;
 $id=(int)$film->ID;$data=array('@context'=>'https://schema.org','@type'=>'Movie','name'=>get_the_title($id),'url'=>get_permalink($id));
 $date=get_post_meta($id,'tfbz_release_date',true);if(is_string($date)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$data['datePublished']=$date;
 $lang=get_post_meta($id,'tfbz_original_language',true);if($lang)$data['inLanguage']=sanitize_text_field($lang);
 $desc=get_the_excerpt($id);if($desc)$data['description']=wp_strip_all_tags($desc);
 $poster=get_the_post_thumbnail_url($id,'large');if($poster)$data['image']=esc_url_raw($poster);
 $genres=wp_get_post_terms($id,'tfbz_film_genre',array('fields'=>'names'));if(!is_wp_error($genres)&&$genres)$data['genre']=$genres;
 $credits=json_decode((string)get_post_meta($id,'tfbz_credits',true),true);
 if(is_array($credits)){ $actors=array();$directors=array();foreach($credits as $credit){$person=get_post((int)($credit['person_id']??0));if(!$person||$person->post_type!=='tfbz_person')continue;$name=$person->post_title;$role=strtolower((string)($credit['role']??''));if(strpos($role,'director')!==false&&strpos($role,'music')===false)$directors[]=array('@type'=>'Person','name'=>$name);elseif(strpos($role,'actor')!==false||strpos($role,'cast')!==false)$actors[]=array('@type'=>'Person','name'=>$name);}
 if($directors)$data['director']=$directors;if($actors)$data['actor']=$actors;
 }
 echo '<script type="application/ld+json">'.wp_json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP).'</script>';
}
add_action('wp_head','tfbz_studio_movie_schema',35);

/** Site-wide search includes movie and person profiles, not only news posts. */
function tfbz_studio_search_include_movies($query){
 if(is_admin()||!$query->is_main_query()||!$query->is_search())return;
 $query->set('post_type',array('post','page','tfbz_movie','tfbz_person'));
 $query->set('posts_per_page',12);
}
add_action('pre_get_posts','tfbz_studio_search_include_movies',20);
