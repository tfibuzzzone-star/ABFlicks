<?php
/**
 * Plugin Name: TFIBuzzZone Film Universe
 * Description: Canonical movie and person records, film-year discovery, credits, source-linked ratings and box office panels.
 * Version: 1.1.2
 * Author: TFIBuzzZone
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;

function tfbzfu_types() {
    register_post_type('tfbz_movie', array(
        'labels'=>array('name'=>'TFIBuzzZone Movies','singular_name'=>'Movie','add_new_item'=>'Add Movie','edit_item'=>'Edit Movie'),
        'public'=>true,'publicly_queryable'=>true,'show_ui'=>true,'show_in_rest'=>true,
        'rest_base'=>'tfbz-movies', 'has_archive'=>false,'hierarchical'=>false,
        'rewrite'=>array('slug'=>'movies','with_front'=>false),
        'supports'=>array('title','editor','excerpt','thumbnail','revisions','custom-fields'),
        'menu_icon'=>'dashicons-format-video','show_in_nav_menus'=>true,
        'exclude_from_search'=>false
    ));
    register_post_type('tfbz_person', array(
        'labels'=>array('name'=>'TFIBuzzZone People','singular_name'=>'Person','add_new_item'=>'Add Person','edit_item'=>'Edit Person'),
        'public'=>true,'publicly_queryable'=>true,'show_ui'=>true,'show_in_rest'=>true,
        'rest_base'=>'tfbz-people','has_archive'=>false,'hierarchical'=>false,
        'rewrite'=>array('slug'=>'people','with_front'=>false),
        'supports'=>array('title','editor','excerpt','thumbnail','revisions','custom-fields'),
        'menu_icon'=>'dashicons-groups','show_in_nav_menus'=>true,'exclude_from_search'=>false
    ));
    register_taxonomy('tfbz_film_language',array('tfbz_movie'),array(
        'labels'=>array('name'=>'Film Languages','singular_name'=>'Film Language'),
        'hierarchical'=>true,'show_ui'=>true,'show_in_rest'=>true,'rest_base'=>'film_languages',
        'rewrite'=>array('slug'=>'movie-language','with_front'=>false)
    ));
    register_taxonomy('tfbz_film_genre',array('tfbz_movie'),array(
        'labels'=>array('name'=>'Film Genres','singular_name'=>'Film Genre'),
        'hierarchical'=>false,'show_ui'=>true,'show_in_rest'=>true,'rest_base'=>'film_genres',
        'rewrite'=>array('slug'=>'movie-genre','with_front'=>false)
    ));
    foreach (array(
        'tfbz_release_date'=>'string', 'tfbz_release_status'=>'string','tfbz_runtime'=>'string',
        'tfbz_original_language'=>'string','tfbz_age_rating'=>'string','tfbz_poster_url'=>'string',
        'tfbz_trailer_url'=>'string','tfbz_rating_page_id'=>'integer','tfbz_boxoffice_page_id'=>'integer',
        'tfbz_audience_rating'=>'string','tfbz_audience_votes'=>'string','tfbz_audience_sources'=>'string',
        'tfbz_credits'=>'string','tfbz_ott_status'=>'string','tfbz_source_url'=>'string'
    ) as $key=>$type) {
        register_post_meta('tfbz_movie',$key,array('single'=>true,'type'=>$type,'show_in_rest'=>true,
            'sanitize_callback'=>$type==='integer'?'absint':'sanitize_text_field',
            'auth_callback'=>function(){return current_user_can('edit_posts');}));
    }
    foreach (array('tfbz_profession','tfbz_portrait_url','tfbz_bio_source_url','tfbz_bio_short') as $key) {
        register_post_meta('tfbz_person',$key,array('single'=>true,'type'=>'string','show_in_rest'=>true,
            'sanitize_callback'=>'sanitize_text_field', 'auth_callback'=>function(){return current_user_can('edit_posts');}));
    }
}
add_action('init','tfbzfu_types',0);
function tfbzfu_activate() {tfbzfu_types(); flush_rewrite_rules();}
register_activation_hook(__FILE__,'tfbzfu_activate');
register_deactivation_hook(__FILE__,'flush_rewrite_rules');

function tfbzfu_css(){
    if(is_singular(array('tfbz_movie','tfbz_person')) || is_page(array('movies','people','telugu','reviews','box-office'))){
        wp_enqueue_style('tfbzfu-css',plugin_dir_url(__FILE__).'film-universe.css',array(),'1.1.2');
    }
}
add_action('wp_enqueue_scripts','tfbzfu_css');
function tfbzfu_meta($id,$key,$fallback=''){ $v=get_post_meta($id,$key,true);return ($v===''||$v===null)?$fallback:$v; }
function tfbzfu_movie_links($id) {
    $base=get_permalink($id);
    return array('overview'=>$base,'ratings'=>$base.'#ratings','boxoffice'=>$base.'#boxoffice','cast'=>$base.'#cast','media'=>$base.'#media','release'=>$base.'#release');
}
function tfbzfu_person_filmography($person_id){
    $movies=get_posts(array('post_type'=>'tfbz_movie','post_status'=>'publish','numberposts'=>250,'orderby'=>'title','order'=>'ASC'));
    $items=array();
    foreach($movies as $movie){
        $credits=json_decode(tfbzfu_meta($movie->ID,'tfbz_credits','[]'),true);
        if(!is_array($credits))continue;
        foreach($credits as $credit){
            if(absint($credit['person_id']??0)===$person_id){$items[]=array('movie'=>$movie,'role'=>sanitize_text_field($credit['role']??'Credit'));break;}
        }
    }
    return $items;
}
function tfbzfu_crumb($name,$type='Movies'){
    $dir=$type==='People'?get_page_by_path('people'):get_page_by_path('movies');
    $href=$dir?get_permalink($dir):home_url('/'.strtolower($type).'/');
    return '<nav class="tfbzfu-crumb" aria-label="Movie profile breadcrumb"><a href="'.esc_url(home_url('/')).'">TFIBuzzZone</a><span aria-hidden="true">›</span><a href="'.esc_url($href).'">'.esc_html($type).'</a><span aria-hidden="true">›</span><b aria-current="page">'.esc_html($name).'</b></nav>';
}
function tfbzfu_movie_content($post,$existing){
    $id=$post->ID;
    $poster=tfbzfu_meta($id,'tfbz_poster_url');
    if(!$poster && has_post_thumbnail($id))$poster=get_the_post_thumbnail_url($id,'large');
    $lang=tfbzfu_meta($id,'tfbz_original_language','Not specified');
    $release=tfbzfu_meta($id,'tfbz_release_date');
    $date_display=$release?date_i18n('j M Y',strtotime($release)):'Release not verified';
    $runtime=tfbzfu_meta($id,'tfbz_runtime','Not verified');
    $age=tfbzfu_meta($id,'tfbz_age_rating','—');
    $status=tfbzfu_meta($id,'tfbz_release_status','Unconfirmed');
    $rating_id=absint(tfbzfu_meta($id,'tfbz_rating_page_id',0));
    $bo_id=absint(tfbzfu_meta($id,'tfbz_boxoffice_page_id',0));
    $rating_url=$rating_id?get_permalink($rating_id):'';
    $bo_url=$bo_id?get_permalink($bo_id):'';
    $is_aot=($post->post_name==='aakasamlo-oka-tara-2026');
    $critic_avg=$is_aot && shortcode_exists('tfbz_critic_average')?do_shortcode('[tfbz_critic_average]'):'—';
    $critic_count=$is_aot && shortcode_exists('tfbz_critic_count')?do_shortcode('[tfbz_critic_count]'):'0';
    $aud=tfbzfu_meta($id,'tfbz_audience_rating','—');
    $votes=tfbzfu_meta($id,'tfbz_audience_votes','Votes not verified');
    $audSources=tfbzfu_meta($id,'tfbz_audience_sources');
    $gross=array('world'=>'','india'=>'','overseas'=>'');
    if($bo_id){
       $original=get_post($bo_id); $body=$original?$original->post_content:'';
       foreach(array('world'=>'world','india'=>'india','overseas'=>'overseas') as $key=>$css){
          if(preg_match('~<article class="bo-stat bo-stat--'.preg_quote($css,'~').'"[^>]*>.*?<p class="bo-stat-value">([^<]+)</p>~s',$body,$m)){
             $gross[$key]=wp_strip_all_tags($m[1]);
          }
       }
    }
    $credits=json_decode(tfbzfu_meta($id,'tfbz_credits','[]'),true);
    if(!is_array($credits))$credits=array();
    $trailer=tfbzfu_meta($id,'tfbz_trailer_url');
    $ott=tfbzfu_meta($id,'tfbz_ott_status','Not yet independently verified');
    $links=tfbzfu_movie_links($id);
    ob_start();
    ?>
    <main class="tfbzfu" aria-label="TFIBuzzZone movie profile">
      <?php echo tfbzfu_crumb(get_the_title($id)); ?>
      <header class="tfbzfu-hero" id="overview">
        <div class="tfbzfu-hero-inner">
          <figure class="tfbzfu-poster">
            <?php if($poster): ?><img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr('Poster of '.get_the_title($id)); ?>" loading="eager"><?php else: ?><div class="tfbzfu-poster-fallback">MOVIE<br>POSTER</div><?php endif; ?>
          </figure>
          <div class="tfbzfu-headline">
            <p class="tfbzfu-eyebrow">THE FILM FILE <span> / </span> <?php echo esc_html(strtoupper($lang)); ?></p>
            <h1><?php echo esc_html(get_the_title($id)); ?></h1>
            <p class="tfbzfu-subtitle"><?php echo esc_html($date_display); ?> <i>✦</i> <?php echo esc_html($runtime); ?> <i>✦</i> <?php echo esc_html($age); ?> <i>✦</i> <?php echo esc_html($status); ?></p>
            <p class="tfbzfu-description"><?php echo esc_html(wp_strip_all_tags($existing)); ?></p>
            <div class="tfbzfu-heroactions">
              <a href="#ratings" class="tfbzfu-btn">VIEW THE TWO METERS <span>↗</span></a>
              <a href="#boxoffice" class="tfbzfu-textlink">EXPLORE BOX OFFICE</a>
            </div>
            <p class="tfbzfu-smallnote">One movie profile, with source-linked ratings, collections and reusable person records.</p>
          </div>
        </div>
      </header>
      <nav class="tfbzfu-tabs" aria-label="Movie profile sections">
        <?php foreach(array('overview'=>'Overview','ratings'=>'Ratings','boxoffice'=>'Box Office','cast'=>'Cast & Crew','media'=>'Media','release'=>'Release & OTT') as $key=>$label): ?>
          <a href="<?php echo esc_url($links[$key]); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="tfbzfu-main">
        <section class="tfbzfu-section" id="ratings" aria-labelledby="tfbzfu-ratings-heading">
           <div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">01 / VERIFIED REVIEW SIGNAL</p><h2 id="tfbzfu-ratings-heading">Two meters. One film.</h2></div><span class="tfbzfu-stamp">5 POINT SCALE</span></div>
           <div class="tfbzfu-ratinggrid">
             <article class="tfbzfu-ratingcard tfbzfu-ratingcard--critics">
                <p class="tfbzfu-label">CRITICS METER</p><div class="tfbzfu-score"><?php echo esc_html($critic_avg); ?><small>/ 5</small></div>
                <p class="tfbzfu-meta"><?php echo esc_html($critic_count); ?> critic reviews counted so far · Equal weight</p>
             </article>
             <article class="tfbzfu-ratingcard tfbzfu-ratingcard--audience">
                <p class="tfbzfu-label">AUDIENCE METER</p><div class="tfbzfu-score"><?php echo esc_html($aud); ?><small>/ 5</small></div>
                <p class="tfbzfu-meta"><?php echo esc_html($votes); ?><?php echo $audSources?' · '.esc_html($audSources):''; ?></p>
             </article>
           </div>
           <p class="tfbzfu-note">These are source-linked snapshots, not a claim of 100% worldwide coverage. Critic counts come from the verified WordPress registry; audience data depends on eligible reported platforms.</p>
           <?php if($rating_url): ?><a class="tfbzfu-detail-link" href="<?php echo esc_url($rating_url); ?>">OPEN FULL RATING SOURCES & COUNTED CRITICS <span>↗</span></a><?php endif; ?>
        </section>
        <section class="tfbzfu-section" id="boxoffice" aria-labelledby="tfbzfu-bo-heading">
          <div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">02 / THE THEATRICAL RUN</p><h2 id="tfbzfu-bo-heading">Worldwide box office.</h2></div><span class="tfbzfu-stamp">₹ CRORE / GROSS</span></div>
          <div class="tfbzfu-bo-grid">
           <?php foreach(array('world'=>'WORLDWIDE GROSS','india'=>'INDIA GROSS','overseas'=>'OVERSEAS GROSS') as $key=>$label): ?>
             <div class="tfbzfu-bo-card tfbzfu-bo-<?php echo esc_attr($key); ?>"><p><?php echo esc_html($label); ?></p><strong><?php echo $gross[$key]!==''?esc_html($gross[$key]):'Not verified'; ?></strong></div>
           <?php endforeach; ?>
          </div>
          <p class="tfbzfu-note">The headline figures are read from the existing film box-office source page. Distinguish gross, net and distributor share; different publishers may report different estimates.</p>
          <?php if($bo_url): ?><a class="tfbzfu-detail-link" href="<?php echo esc_url($bo_url); ?>">DAY-WISE · NIZAM · CEDED · ANDHRA · INDIA · OVERSEAS <span>↗</span></a><?php endif; ?>
        </section>
        <section class="tfbzfu-section" id="cast" aria-labelledby="tfbzfu-cast-heading">
          <div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">03 / THE PEOPLE BEHIND THE FILM</p><h2 id="tfbzfu-cast-heading">Cast & crew.</h2></div><span class="tfbzfu-stamp">LINKED BIOGRAPHIES</span></div>
          <?php if($credits): ?><div class="tfbzfu-people-grid">
          <?php foreach($credits as $credit): $person=get_post(absint($credit['person_id']??0)); if(!$person||$person->post_type!=='tfbz_person'||$person->post_status!=='publish')continue;
            $image=tfbzfu_meta($person->ID,'tfbz_portrait_url');if(!$image && has_post_thumbnail($person->ID))$image=get_the_post_thumbnail_url($person->ID,'medium');
            $initials=mb_substr(wp_strip_all_tags(get_the_title($person)),0,1); ?>
            <a class="tfbzfu-personcard" href="<?php echo esc_url(get_permalink($person)); ?>">
             <div class="tfbzfu-avatar"><?php if($image):?><img alt="<?php echo esc_attr(get_the_title($person)); ?>" loading="lazy" src="<?php echo esc_url($image); ?>"><?php else: ?><span aria-hidden="true"><?php echo esc_html($initials); ?></span><?php endif;?></div>
             <strong><?php echo esc_html(get_the_title($person)); ?></strong>
             <small><?php echo esc_html($credit['role']??tfbzfu_meta($person->ID,'tfbz_profession','Crew')); ?></small>
             <span class="tfbzfu-person-more">VIEW PROFILE ↗</span>
            </a>
          <?php endforeach; ?></div><?php else: ?><p class="tfbzfu-note">Credits will appear after they have been verified.</p><?php endif; ?>
        </section>
        <section class="tfbzfu-section" id="media" aria-labelledby="tfbzfu-media-heading">
          <div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">04 / THE MOVIE IN IMAGES</p><h2 id="tfbzfu-media-heading">Poster & media.</h2></div></div>
          <div class="tfbzfu-media-grid"><?php if($poster):?><img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr(get_the_title($id).' official film poster'); ?>" loading="lazy"><?php endif; ?>
          <div><h3>Official artwork</h3><p>Promotional artwork is displayed for film identification. Its copyright remains with the respective rightsholders.</p>
          <?php if($trailer):?><a class="tfbzfu-detail-link" href="<?php echo esc_url($trailer); ?>" rel="noopener noreferrer" target="_blank">WATCH OFFICIAL VIDEO ↗</a><?php else:?><p class="tfbzfu-note">Trailer link will be added when an authoritative official upload is verified.</p><?php endif; ?></div></div>
        </section>
        <section class="tfbzfu-section" id="release" aria-labelledby="tfbzfu-release-heading">
           <div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">05 / WATCH & RELEASE</p><h2 id="tfbzfu-release-heading">Release & streaming.</h2></div></div>
           <div class="tfbzfu-facts"><div><small>THEATRICAL DATE</small><b><?php echo esc_html($date_display); ?></b></div><div><small>ORIGINAL LANGUAGE</small><b><?php echo esc_html($lang); ?></b></div><div><small>STREAMING / OTT</small><b><?php echo esc_html($ott); ?></b></div></div>
           <?php if($url=tfbzfu_meta($id,'tfbz_source_url')):?><p class="tfbzfu-note">Basic film credits and release metadata: <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">view original listing ↗</a>.</p><?php endif; ?>
        </section>
      </div>
    </main>
    <?php return ob_get_clean();
}
function tfbzfu_person_content($post,$existing){
    $image=tfbzfu_meta($post->ID,'tfbz_portrait_url');if(!$image && has_post_thumbnail($post->ID))$image=get_the_post_thumbnail_url($post->ID,'large');
    $profession=tfbzfu_meta($post->ID,'tfbz_profession','Film professional');
    $filmography=tfbzfu_person_filmography($post->ID);
    ob_start(); ?>
    <main class="tfbzfu tfbzfu-person" aria-label="Film professional profile">
    <?php echo tfbzfu_crumb(get_the_title($post),'People'); ?>
    <header class="tfbzfu-person-hero"><figure class="tfbzfu-person-portrait"><?php if($image):?><img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr(get_the_title($post)); ?>" loading="eager"><?php else:?><span aria-hidden="true"><?php echo esc_html(mb_substr(get_the_title($post),0,1)); ?></span><?php endif;?></figure>
    <div><p class="tfbzfu-eyebrow">TFIBUZZZONE / PEOPLE</p><h1><?php echo esc_html(get_the_title($post)); ?></h1><p class="tfbzfu-person-role"><?php echo esc_html($profession); ?></p><p class="tfbzfu-description"><?php echo esc_html(wp_strip_all_tags($existing)); ?></p>
    <?php $source=tfbzfu_meta($post->ID,'tfbz_bio_source_url'); if($source):?><a class="tfbzfu-detail-link" href="<?php echo esc_url($source); ?>" target="_blank" rel="noopener noreferrer">CREDIT SOURCE ↗</a><?php endif; ?></div></header>
    <div class="tfbzfu-main"><section class="tfbzfu-section"><div class="tfbzfu-sectionhead"><div><p class="tfbzfu-overline">FILMOGRAPHY</p><h2>Connected films.</h2></div></div>
    <?php if($filmography):?><div class="tfbzfu-filmography"><?php foreach($filmography as $item):?><a href="<?php echo esc_url(get_permalink($item['movie']->ID)); ?>"><strong><?php echo esc_html(get_the_title($item['movie'])); ?></strong><span><?php echo esc_html($item['role']); ?> ↗</span></a><?php endforeach;?></div><?php else:?><p class="tfbzfu-note">Film credits are being verified and added.</p><?php endif; ?>
    <p class="tfbzfu-note">Only verified professional information is shown. A portrait will appear when a usable image and its rights have been confirmed.</p></section></div></main>
    <?php return ob_get_clean();
}
add_filter('the_content',function($content){
    if(is_admin() || !is_main_query() || !in_the_loop() || !is_singular(array('tfbz_movie','tfbz_person')))return $content;
    global $post; if(!$post instanceof WP_Post)return $content;
    return $post->post_type==='tfbz_movie'?tfbzfu_movie_content($post,$content):tfbzfu_person_content($post,$content);
},13);

function tfbzfu_movies_shortcode($atts){
    $atts=shortcode_atts(array('language'=>'','year'=>'','status'=>''),$atts,'tfbz_movies');
    $lang=sanitize_text_field(wp_unslash($_GET['language']??$atts['language']));
    $year=sanitize_text_field(wp_unslash($_GET['year']??$atts['year']));
    $status=sanitize_text_field(wp_unslash($_GET['release']??$atts['status']));
    $query=array('post_type'=>'tfbz_movie','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC');
    if($lang!=='')$query['tax_query']=array(array('taxonomy'=>'tfbz_film_language','field'=>'slug','terms'=>array(sanitize_title($lang))));
    if(preg_match('/^\d{4}$/',$year))$query['meta_query'][]=array('key'=>'tfbz_release_date','value'=>$year.'-','compare'=>'LIKE');
    if(in_array($status,array('released','upcoming'),true))$query['meta_query'][]=array('key'=>'tfbz_release_status','value'=>$status,'compare'=>'=');
    $movies=get_posts($query);
    $current_year=(int)date('Y');
    ob_start(); ?>
    <div class="tfbzfu-directory">
      <header class="tfbzfu-dir-hero"><p class="tfbzfu-eyebrow">TFIBUZZZONE / FILM DATABASE</p><h1>Find your next <em>film.</em></h1><p>One master record per movie. Browse by original language, year or release status—then open its ratings, collections, people and media.</p></header>
      <form method="get" action="<?php echo esc_url(get_permalink()); ?>" class="tfbzfu-filter" aria-label="Filter movie database">
      <label>Language <select name="language"><option value="">All languages</option>
      <?php foreach(get_terms(array('taxonomy'=>'tfbz_film_language','hide_empty'=>false)) as $term):?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($lang,$term->slug); ?>><?php echo esc_html($term->name); ?></option><?php endforeach;?></select></label>
      <label>Year <select name="year"><option value="">All years</option>
      <?php for($i=$current_year;$i>=2000;$i--):?><option value="<?php echo esc_attr($i); ?>" <?php selected($year,(string)$i); ?>><?php echo esc_html($i); ?></option><?php endfor;?></select></label>
      <label>Status <select name="release"><option value="">All releases</option><option value="released" <?php selected($status,'released'); ?>>Released</option><option value="upcoming" <?php selected($status,'upcoming'); ?>>Upcoming</option></select></label>
      <button type="submit">FIND MOVIES ↗</button>
      </form>
      <div class="tfbzfu-dir-head"><h2>Movie archive</h2><span><?php echo count($movies); ?> FILMS FOUND</span></div>
      <?php if($movies):?><div class="tfbzfu-movies-grid"><?php foreach($movies as $m):
        $poster=tfbzfu_meta($m->ID,'tfbz_poster_url');if(!$poster && has_post_thumbnail($m->ID))$poster=get_the_post_thumbnail_url($m->ID,'medium');
        $release=tfbzfu_meta($m->ID,'tfbz_release_date'); ?>
        <a class="tfbzfu-filmcard" href="<?php echo esc_url(get_permalink($m->ID)); ?>"><div class="tfbzfu-filmcard-poster"><?php if($poster):?><img loading="lazy" src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr('Poster of '.get_the_title($m)); ?>"><?php else:?><span>POSTER PENDING</span><?php endif;?></div><div class="tfbzfu-filmcard-body"><small><?php echo esc_html(tfbzfu_meta($m->ID,'tfbz_original_language','Cinema')); ?> · <?php echo esc_html($release?substr($release,0,4):'Year pending'); ?></small><strong><?php echo esc_html(get_the_title($m)); ?></strong><span>EXPLORE FULL PROFILE ↗</span></div></a>
      <?php endforeach;?></div><?php else:?><div class="tfbzfu-noresults">No verified films match these filters yet. The database starts with our AOT reference profile and will expand only as accurate records are added.</div><?php endif; ?>
      <p class="tfbzfu-dir-foot">This is a curated directory, not a claim to contain every film released historically. A new movie appears here as soon as its verified master record is published.</p>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('tfbz_movies','tfbzfu_movies_shortcode');
function tfbzfu_people_shortcode($atts){
    $people=get_posts(array('post_type'=>'tfbz_person','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
    ob_start(); ?><div class="tfbzfu-directory tfbzfu-directory--people"><header class="tfbzfu-dir-hero"><p class="tfbzfu-eyebrow">TFIBUZZZONE / PEOPLE</p><h1>Behind the <em>frame.</em></h1><p>Verified cast and crew identities, film credits and reusable biographies. Every film links back to the same person profile.</p></header><div class="tfbzfu-dir-head"><h2>People directory</h2><span><?php echo count($people); ?> PROFILES</span></div>
    <div class="tfbzfu-movies-grid"><?php foreach($people as $p):$portrait=tfbzfu_meta($p->ID,'tfbz_portrait_url');if(!$portrait && has_post_thumbnail($p->ID))$portrait=get_the_post_thumbnail_url($p->ID,'medium');?><a class="tfbzfu-filmcard" href="<?php echo esc_url(get_permalink($p->ID)); ?>"><div class="tfbzfu-filmcard-poster"><?php if($portrait):?><img loading="lazy" src="<?php echo esc_url($portrait); ?>" alt="<?php echo esc_attr(get_the_title($p)); ?>"><?php else:?><span class="tfbzfu-monogram"><?php echo esc_html(mb_substr(get_the_title($p),0,1)); ?></span><?php endif;?></div><div class="tfbzfu-filmcard-body"><small><?php echo esc_html(tfbzfu_meta($p->ID,'tfbz_profession','Film professional')); ?></small><strong><?php echo esc_html(get_the_title($p)); ?></strong><span>VIEW PROFILE ↗</span></div></a><?php endforeach;?></div>
    <p class="tfbzfu-dir-foot">Unlicensed portraits are not displayed. Officially attributed images can be added when permissions are confirmed.</p></div><?php return ob_get_clean();
}
add_shortcode('tfbz_people','tfbzfu_people_shortcode');

// Editorial metadata controls make profiles maintainable without code edits.
function tfbzfu_metaboxes(){
 add_meta_box('tfbzfu_movie_fields','Film metadata & linked sources','tfbzfu_movie_metabox','tfbz_movie','normal','default');
 add_meta_box('tfbzfu_person_fields','Person metadata','tfbzfu_person_metabox','tfbz_person','normal','default');
}
add_action('add_meta_boxes','tfbzfu_metaboxes');
function tfbzfu_box_field($id,$name,$label,$placeholder=''){
 echo '<p><label for="'.esc_attr($name).'"><strong>'.esc_html($label).'</strong></label><br><input style="width:100%" type="text" id="'.esc_attr($name).'" name="'.esc_attr($name).'" value="'.esc_attr(tfbzfu_meta($id,$name)).'" placeholder="'.esc_attr($placeholder).'"></p>';
}
function tfbzfu_movie_metabox($post){wp_nonce_field('tfbzfu_save','tfbzfu_nonce');
 foreach(array('tfbz_release_date'=>'Release date (YYYY-MM-DD)','tfbz_release_status'=>'Release status: released or upcoming','tfbz_original_language'=>'Original language','tfbz_runtime'=>'Runtime','tfbz_age_rating'=>'Age rating','tfbz_poster_url'=>'Poster URL','tfbz_trailer_url'=>'Official trailer URL','tfbz_rating_page_id'=>'Existing ratings page ID','tfbz_boxoffice_page_id'=>'Existing box-office page ID','tfbz_audience_rating'=>'Audience average /5','tfbz_audience_votes'=>'Audience reported votes label','tfbz_audience_sources'=>'Audience provider names','tfbz_ott_status'=>'OTT availability status','tfbz_source_url'=>'Credits/release information source URL') as $k=>$label)tfbzfu_box_field($post->ID,$k,$label);
 echo '<p><strong>Cast/crew credits JSON</strong> · e.g. [{"person_id":42,"role":"Actor"}]</p><textarea name="tfbz_credits" rows="5" style="width:100%">'.esc_textarea(tfbzfu_meta($post->ID,'tfbz_credits')).'</textarea>';
}
function tfbzfu_person_metabox($post){wp_nonce_field('tfbzfu_save','tfbzfu_nonce');
 foreach(array('tfbz_profession'=>'Profession','tfbz_portrait_url'=>'Licensed portrait URL','tfbz_bio_short'=>'Short factual bio','tfbz_bio_source_url'=>'Biographical source URL') as $k=>$label)tfbzfu_box_field($post->ID,$k,$label);
}
add_action('save_post',function($id,$post){
 if(!in_array($post->post_type,array('tfbz_movie','tfbz_person'),true)||empty($_POST['tfbzfu_nonce']))return;
 if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tfbzfu_nonce'])),'tfbzfu_save')||!current_user_can('edit_post',$id))return;
 $fields=$post->post_type==='tfbz_movie'?array('tfbz_release_date','tfbz_release_status','tfbz_original_language','tfbz_runtime','tfbz_age_rating','tfbz_poster_url','tfbz_trailer_url','tfbz_rating_page_id','tfbz_boxoffice_page_id','tfbz_audience_rating','tfbz_audience_votes','tfbz_audience_sources','tfbz_ott_status','tfbz_source_url','tfbz_credits'):array('tfbz_profession','tfbz_portrait_url','tfbz_bio_short','tfbz_bio_source_url');
 foreach($fields as $f){ if(!isset($_POST[$f]))continue;
  $value=wp_unslash($_POST[$f]);
  if($f==='tfbz_credits'){ $parsed=json_decode($value,true);if(!is_array($parsed))continue;$value=wp_json_encode($parsed); }
  elseif(in_array($f,array('tfbz_rating_page_id','tfbz_boxoffice_page_id'),true))$value=absint($value);
  elseif(str_ends_with($f,'_url'))$value=esc_url_raw($value);
  else $value=sanitize_text_field($value);
  update_post_meta($id,$f,$value);
 }
},10,2);

// Internal render checks and optional embedded film/person profiles; useful for editors.
add_shortcode('tfbz_movie_profile',function($attrs){
    $attrs=shortcode_atts(array('id'=>0),$attrs,'tfbz_movie_profile');
    $movie=get_post(absint($attrs['id']));
    if(!$movie || $movie->post_type!=='tfbz_movie' || $movie->post_status!=='publish')return '';
    return tfbzfu_movie_content($movie,$movie->post_content);
});
add_shortcode('tfbz_person_profile',function($attrs){
    $attrs=shortcode_atts(array('id'=>0),$attrs,'tfbz_person_profile');
    $person=get_post(absint($attrs['id']));
    if(!$person || $person->post_type!=='tfbz_person' || $person->post_status!=='publish')return '';
    return tfbzfu_person_content($person,$person->post_content);
});

function tfbzfu_box_figures($movie_id){
    $source_id=absint(tfbzfu_meta($movie_id,'tfbz_boxoffice_page_id',0));
    $output=array('world'=>'','india'=>'','overseas'=>'');
    if(!$source_id)return $output;
    $source=get_post($source_id);
    if(!$source || $source->post_status!=='publish')return $output;
    foreach(array_keys($output) as $key){
        if(preg_match('~<article class="bo-stat bo-stat--'.preg_quote($key,'~').'"[^>]*>.*?<p class="bo-stat-value">([^<]+)</p>~s',$source->post_content,$match)){
            $output[$key]=wp_strip_all_tags($match[1]);
        }
    }
    return $output;
}
function tfbzfu_rating_values($movie){
    if($movie->post_name==='aakasamlo-oka-tara-2026' && shortcode_exists('tfbz_critic_average') && shortcode_exists('tfbz_critic_count')){
        $count=absint(wp_strip_all_tags(do_shortcode('[tfbz_critic_count]')));
        $average=(float)wp_strip_all_tags(do_shortcode('[tfbz_critic_average]'));
        return array('count'=>$count,'score'=>$count>=5?number_format($average,2):'Pending');
    }
    return array('count'=>0,'score'=>'Pending');
}
function tfbzfu_meter_index(){
    $all=get_posts(array('post_type'=>'tfbz_movie','post_status'=>'publish','numberposts'=>-1,'orderby'=>'date','order'=>'DESC'));
    $language=sanitize_title(sanitize_text_field(wp_unslash(is_string($_GET['language']??null)?$_GET['language']:'')));
    if($language)$all=array_values(array_filter($all,function($film)use($language){return has_term($language,'tfbz_film_language',$film);}));
    ob_start(); ?>
    <div class="tfbzfu-directory tfbzfu-directory--meters">
      <header class="tfbzfu-dir-hero"><p class="tfbzfu-eyebrow">TFIBUZZZONE / REVIEWS</p><h1>The <em>Movie Meter.</em></h1><p>Every film. Two perspectives. Critic and audience scores out of five, drawn from attributable external ratings—not duplicated reviews.</p></header>
      <nav class="tfbzfu-dir-mini" aria-label="Rating categories"><a href="<?php echo esc_url(home_url('/reviews/')); ?>">All films</a><a href="<?php echo esc_url(add_query_arg('language','telugu',home_url('/reviews/'))); ?>">Telugu ratings</a><a href="<?php echo esc_url(home_url('/movies/')); ?>">Browse full movie profiles</a></nav>
      <?php if(!$all):?><div class="tfbzfu-noresults">No movie rating records match this category yet.</div><?php endif; ?>
      <?php foreach($all as $movie):$r=tfbzfu_rating_values($movie);$film_url=get_permalink($movie->ID);$poster=tfbzfu_meta($movie->ID,'tfbz_poster_url');$aud=tfbzfu_meta($movie->ID,'tfbz_audience_rating','Pending');$votes=tfbzfu_meta($movie->ID,'tfbz_audience_votes','Awaiting verified votes'); ?>
        <article class="tfbzfu-meter-film">
          <a href="<?php echo esc_url($film_url); ?>" class="tfbzfu-meter-image" aria-label="<?php echo esc_attr('Full profile of '.get_the_title($movie)); ?>"><?php if($poster):?><img src="<?php echo esc_url($poster); ?>" loading="lazy" alt="<?php echo esc_attr('Poster: '.get_the_title($movie)); ?>"><?php else:?><span>POSTER PENDING</span><?php endif;?></a>
          <div class="tfbzfu-meter-info"><p class="tfbzfu-eyebrow">THE MOVIE METER / <?php echo esc_html(tfbzfu_meta($movie->ID,'tfbz_original_language','CINEMA')); ?></p><h2><?php echo esc_html(get_the_title($movie)); ?></h2>
            <div class="tfbzfu-meter-pair">
              <div class="tfbzfu-meter-tile tfbzfu-meter-tile--critic"><span>CRITICS</span><strong><?php echo esc_html($r['score']); ?><small>/5</small></strong><em><?php echo esc_html($r['count']); ?> counted so far</em></div>
              <div class="tfbzfu-meter-tile tfbzfu-meter-tile--audience"><span>AUDIENCE</span><strong><?php echo esc_html($aud); ?><small>/5</small></strong><em><?php echo esc_html($votes); ?></em></div>
            </div>
            <a class="tfbzfu-detail-link" href="<?php echo esc_url($film_url.'#ratings'); ?>">OPEN RATING DETAILS ON THE MOVIE PROFILE ↗</a>
          </div>
        </article>
      <?php endforeach;?>
      <p class="tfbzfu-dir-foot">Ratings are presented as verified snapshots. Source links, threshold rules, and full review details remain available on each film profile.</p>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('tfbz_movie_meters','tfbzfu_meter_index');
function tfbzfu_boxoffice_index(){
    $all=get_posts(array('post_type'=>'tfbz_movie','post_status'=>'publish','numberposts'=>-1,'orderby'=>'date','order'=>'DESC'));
    $industry=sanitize_title(sanitize_text_field(wp_unslash(is_string($_GET['industry']??null)?$_GET['industry']:'')));
    if($industry)$all=array_values(array_filter($all,function($film)use($industry){return has_term($industry,'tfbz_film_language',$film);}));
    ob_start(); ?>
    <div class="tfbzfu-directory tfbzfu-directory--boxoffice">
      <header class="tfbzfu-dir-hero"><p class="tfbzfu-eyebrow">TFIBUZZZONE / THE BUSINESS OF CINEMA</p><h1>Box office, <em>worldwide.</em></h1><p>Day-wise collections, theatrical territories and overseas performance. One consistent film record, clear source labels, and separate gross/net accounting.</p></header>
      <nav class="tfbzfu-dir-mini" aria-label="Box office industries"><a href="<?php echo esc_url(home_url('/box-office/')); ?>">Worldwide</a><a href="<?php echo esc_url(add_query_arg('industry','telugu',home_url('/box-office/'))); ?>">Telugu</a><a href="<?php echo esc_url(add_query_arg('industry','hindi',home_url('/box-office/'))); ?>">Hindi</a><a href="<?php echo esc_url(add_query_arg('industry','english',home_url('/box-office/'))); ?>">Hollywood</a></nav>
      <div class="tfbzfu-dir-head"><h2><?php echo $industry?esc_html(ucfirst($industry).' cinema collections'):'Tracked film collections'; ?></h2><span><?php echo count($all); ?> FILMS</span></div>
      <?php if(!$all):?><div class="tfbzfu-noresults">No verified film collection records match this selection yet.</div><?php endif; ?>
      <?php foreach($all as $film):$gross=tfbzfu_box_figures($film->ID);$poster=tfbzfu_meta($film->ID,'tfbz_poster_url');$source_id=absint(tfbzfu_meta($film->ID,'tfbz_boxoffice_page_id',0));?>
        <article class="tfbzfu-meter-film tfbzfu-boxoffice-film">
          <a href="<?php echo esc_url(get_permalink($film->ID)); ?>" class="tfbzfu-meter-image" aria-label="<?php echo esc_attr(get_the_title($film)); ?> box office"><?php if($poster):?><img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr('Poster: '.get_the_title($film)); ?>" loading="lazy"><?php else:?><span>POSTER PENDING</span><?php endif;?></a>
          <div class="tfbzfu-meter-info"><p class="tfbzfu-eyebrow">THE THEATRICAL RUN / <?php echo esc_html(tfbzfu_meta($film->ID,'tfbz_original_language','CINEMA')); ?></p><h2><?php echo esc_html(get_the_title($film)); ?></h2>
            <div class="tfbzfu-boxoffice-scores"><div class="tfbzfu-world"><small>WORLDWIDE GROSS</small><strong><?php echo esc_html($gross['world']?:'Not verified'); ?></strong></div><div class="tfbzfu-domestic"><small>INDIA GROSS</small><strong><?php echo esc_html($gross['india']?:'Not verified'); ?></strong></div><div class="tfbzfu-international"><small>OVERSEAS</small><strong><?php echo esc_html($gross['overseas']?:'Not verified'); ?></strong></div></div>
            <div class="tfbzfu-bo-links"><a class="tfbzfu-detail-link" href="<?php echo esc_url(get_permalink($film->ID).'#boxoffice'); ?>">MOVIE BOX OFFICE ↗</a><?php if($source_id):?><a class="tfbzfu-detail-link" href="<?php echo esc_url(get_permalink($source_id)); ?>">DAILY & TERRITORIAL DETAILS ↗</a><?php endif;?></div>
          </div>
        </article>
      <?php endforeach;?>
      <p class="tfbzfu-dir-foot">Different trade sources can disagree. A movie's full source page identifies its reporting basis. The archive is curated and does not yet cover every film or territory.</p>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('tfbz_boxoffice_directory','tfbzfu_boxoffice_index');

// The former Telugu box-office landing duplicates the worldwide filtered index.
// Keep the old permalink working while consolidating its content under one directory.
add_action('template_redirect',function(){
    if(is_page(119)){
        wp_safe_redirect(add_query_arg('industry','telugu',home_url('/box-office/')),301,'TFIBuzzZone');
        exit;
    }
},10);
