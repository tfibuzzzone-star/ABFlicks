<?php
/**
 * Plugin Name: TFIBuzzZone FRAMEBREAK Chase
 * Description: Original free-to-play cinematic horse-to-bike browser chase, embedded on its own Games page. Early access.
 * Version: 0.1.0
 * Author: TFIBuzzZone
 * License: GPL-2.0-or-later
 * Text Domain: tfbz-framebreak
 */
if (!defined('ABSPATH')) { exit; }

function tfbz_framebreak_shortcode() {
    $game_url = plugins_url('assets/framebreak.html', __FILE__);
    $id = 'tfbz-framebreak-' . wp_unique_id();
    ob_start(); ?>
    <section class="tfbzfb-shell" id="<?php echo esc_attr($id); ?>" aria-labelledby="<?php echo esc_attr($id); ?>-title">
      <div class="tfbzfb-top">
        <div>
          <p class="tfbzfb-eyebrow">TFIBUZZZONE ORIGINAL / FREE-TO-PLAY / EARLY ACCESS</p>
          <h1 id="<?php echo esc_attr($id); ?>-title">FRAME<span>BREAK.</span></h1>
          <p class="tfbzfb-desc">An impossible cinematic escape: outrun a collapsing fortress on horseback, then burst through a portal into a motorcycle pursuit. <strong>Two playable acts.</strong></p>
        </div>
        <div class="tfbzfb-actions">
          <a href="<?php echo esc_url($game_url); ?>" target="_blank" rel="noopener" class="tfbzfb-launch">OPEN FULL-SCREEN GAME ↗</a>
          <button type="button" class="tfbzfb-expand" data-tfbzfb-expand aria-label="Expand game to full screen">EXPAND PLAYER ⛶</button>
        </div>
      </div>
      <div class="tfbzfb-screen" data-tfbzfb-screen>
        <iframe src="<?php echo esc_url($game_url); ?>" title="FRAMEBREAK interactive horse and motorcycle chase" allow="fullscreen; autoplay" allowfullscreen loading="eager"></iframe>
      </div>
      <div class="tfbzfb-foot">
        <span>◀ ▶ STEER &nbsp;·&nbsp; SPACE / JUMP &nbsp;·&nbsp; SHIFT / BOOST &nbsp;·&nbsp; P / PAUSE</span>
        <span>No signup · No purchases · Original artwork and procedural scenes · Personal best saved on your device</span>
      </div>
      <p class="tfbzfb-warning">This is an <strong>early-access two-act gameplay prototype</strong>, not the finished five-act game. The car, aircraft and train chapters are not yet playable. Mobile landscape is recommended; hardware-accelerated 3D may vary by browser and device.</p>
      <div class="tfbzfb-more"><a href="<?php echo esc_url(home_url('/games/')); ?>">← ALL FREE MOVIE GAMES</a> <a href="<?php echo esc_url(home_url('/movies/')); ?>">DISCOVER MOVIES ↗</a></div>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('tfbz_framebreak', 'tfbz_framebreak_shortcode');

add_action('wp_enqueue_scripts', function() {
    if (function_exists('is_page') && !is_page('framebreak')) return;
    wp_register_style('tfbz-framebreak', false, [], '0.1.0');
    wp_enqueue_style('tfbz-framebreak');
    wp_add_inline_style('tfbz-framebreak', <<<'CSS'
.tfbzfb-shell{background:#090b12;color:#eee8dd;padding:clamp(20px,4vw,55px) clamp(12px,4vw,52px);margin:0;overflow:hidden}
.tfbzfb-shell *{box-sizing:border-box}
.tfbzfb-top,.tfbzfb-foot,.tfbzfb-warning,.tfbzfb-more{max-width:1300px;margin-left:auto;margin-right:auto}
.tfbzfb-top{display:flex;align-items:end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px}
.tfbzfb-eyebrow{color:#f1bb6c;font-size:10px;font-weight:800;letter-spacing:.14em;margin:0 0 9px}
.tfbzfb-top h1{color:#f7f2e9!important;font-weight:900!important;letter-spacing:-.065em;font-size:clamp(42px,6.5vw,84px)!important;line-height:1!important;margin:0 0 9px!important}
.tfbzfb-top h1 span{color:#edb75a}.tfbzfb-desc{color:#c5c4cf;font-size:clamp(13px,1.6vw,17px);line-height:1.55;max-width:700px;margin:0}
.tfbzfb-actions{display:flex;flex-wrap:wrap;gap:8px}
.tfbzfb-launch,.tfbzfb-expand{display:inline-flex;align-items:center;justify-content:center;text-decoration:none!important;border-radius:7px;cursor:pointer;font-size:11px;font-weight:850;letter-spacing:.045em;padding:13px 17px;min-height:42px}
.tfbzfb-launch{color:#121016!important;background:#ecbb70;border:1px solid #ecbb70}.tfbzfb-launch:hover{background:#ffe09b}
.tfbzfb-expand{color:#f1e2c6;background:#1a1c26;border:1px solid #5e5345}
.tfbzfb-screen{position:relative;width:min(100%,1300px);height:min(75vw,730px);min-height:480px;margin:0 auto;background:#0b101b;border:1px solid #77603b;border-radius:15px;overflow:hidden;box-shadow:0 28px 70px #0008}
.tfbzfb-screen iframe{border:0;display:block;width:100%;height:100%;background:#080b13}
.tfbzfb-screen:fullscreen{width:100vw;height:100dvh;min-height:0;border:0;border-radius:0}
.tfbzfb-screen:fullscreen iframe{width:100%;height:100%}
.tfbzfb-foot{display:flex;justify-content:space-between;flex-wrap:wrap;gap:9px;font-size:10px;letter-spacing:.03em;color:#a8a8b5;margin-top:15px;line-height:1.5}
.tfbzfb-warning{font-size:12px;color:#c2bdc5;line-height:1.65;margin-top:15px;max-width:1000px}
.tfbzfb-more{display:flex;gap:20px;margin-top:22px;font-size:12px;font-weight:800}
.tfbzfb-more a{color:#f2c27c!important;text-decoration:underline;text-underline-offset:4px}
@media(max-width:760px){.tfbzfb-top h1{font-size:clamp(40px,12vw,60px)!important}.tfbzfb-actions{width:100%;gap:7px}.tfbzfb-actions>*{flex:1 1 145px}.tfbzfb-screen{height:clamp(460px,76dvh,740px);min-height:460px;border-radius:10px}.tfbzfb-foot{font-size:10px}}
@media(max-width:420px){.tfbzfb-shell{padding:20px 11px 30px}.tfbzfb-screen{height:calc(100svh - 180px);min-height:465px}.tfbzfb-actions>*{padding:11px 9px;font-size:10px}}
CSS
);
    wp_register_script('tfbz-framebreak-ui', false, [], '0.1.0', true);
    wp_enqueue_script('tfbz-framebreak-ui');
    wp_add_inline_script('tfbz-framebreak-ui', <<<'JS'
(function(){ document.querySelectorAll('[data-tfbzfb-expand]').forEach(function(button){
  button.addEventListener('click',function(){ var wrapper=button.closest('.tfbzfb-shell');var target=wrapper&&wrapper.querySelector('[data-tfbzfb-screen]');if(!target)return;
    if(document.fullscreenElement){if(document.exitFullscreen)document.exitFullscreen();return;}
    if(target.requestFullscreen){target.requestFullscreen().catch(function(){window.open(target.querySelector('iframe').src,'_blank','noopener');});}
    else {window.open(target.querySelector('iframe').src,'_blank','noopener');}
  });
});})();
JS
);
});
