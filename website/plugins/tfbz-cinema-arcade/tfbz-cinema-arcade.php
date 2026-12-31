<?php
/**
 * Plugin Name: TFIBuzzZone Cinema Arcade
 * Description: Fast film trivia, emoji movie puzzles, director challenges and a daily cinema quiz. Free to play, privacy-first, no login.
 * Version: 1.0.1
 * Author: TFIBuzzZone
 * License: GPL-2.0-or-later
 * Text Domain: tfbz-cinema-arcade
 */
if (!defined('ABSPATH')) { exit; }

function tfbz_arcade_assets() {
    $v = '1.0.1';
    wp_enqueue_style('tfbz-cinema-arcade', plugins_url('assets/arcade.css', __FILE__), [], $v);
    wp_enqueue_script('tfbz-cinema-arcade', plugins_url('assets/arcade.js', __FILE__), [], $v, true);
}

// Load styles in the document head for the published Games page; shortcode
// rendering still enqueues them when the block is used elsewhere.
add_action('wp_enqueue_scripts', function () {
    if (function_exists('is_page') && is_page('games')) {
        tfbz_arcade_assets();
    }
});

function tfbz_arcade_render($atts = []) {
    tfbz_arcade_assets();
    $id = 'tfbz-arcade-' . wp_unique_id();
    ob_start();
    ?>
    <div id="<?php echo esc_attr($id); ?>" class="tfbza" data-tfbz-arcade>
      <div class="tfbza__ambient tfbza__ambient--one" aria-hidden="true"></div>
      <div class="tfbza__ambient tfbza__ambient--two" aria-hidden="true"></div>
      <div class="tfbza__frame">
        <div class="tfbza__eyebrow"><span class="tfbza__live-dot" aria-hidden="true"></span> TFIBUZZZONE ORIGINAL <span class="tfbza__eyebrow-sep">/</span> FREE TO PLAY</div>
        <div class="tfbza__hero">
          <div class="tfbza__hero-copy">
            <p class="tfbza__overline">LIGHTS. CAMERA. LEVEL UP.</p>
            <h1 class="tfbza__title">THE CINEMA<br><em>ARCADE.</em></h1>
            <p class="tfbza__lead">From Telugu blockbusters to Hollywood legends. Race the clock, decode movie clues and prove you know the magic behind the screen.</p>
            <div class="tfbza__hero-pills"><span>✦ 100% FREE</span><span>⚡ QUICK ROUNDS</span><span>🏆 PERSONAL BESTS</span></div>
          </div>
          <div class="tfbza__hero-art" aria-hidden="true">
            <div class="tfbza__reel tfbza__reel--back"></div>
            <div class="tfbza__reel tfbza__reel--front"><span>?</span></div>
            <div class="tfbza__art-label">CINEMA<br>KNOWLEDGE<br><strong>UNLOCKED.</strong></div>
            <div class="tfbza__art-chip">★ +100 XP</div>
          </div>
        </div>
        <div class="tfbza__status-row">
          <div><span class="tfbza__status-label">YOUR ARCADE RECORD</span><strong data-arcade-record>0 PTS</strong></div>
          <div><span class="tfbza__status-label">GAMES COMPLETED</span><strong data-arcade-plays>0</strong></div>
          <div><span class="tfbza__status-label">BEST ANSWER STREAK</span><strong data-arcade-streak>0 🔥</strong></div>
          <span class="tfbza__privacy"><span class="tfbza__dot"></span> No signup. Scores saved only in this browser.</span>
        </div>

        <section class="tfbza__choose" data-arcade-menu aria-labelledby="tfbza-choose-title">
          <div class="tfbza__section-head"><div><p class="tfbza__section-kicker">01 / PICK YOUR CHALLENGE</p><h2 id="tfbza-choose-title">What's your <em>movie power?</em></h2></div><div class="tfbza__filter" role="group" aria-label="Choose cinema coverage"><button type="button" data-arcade-filter="all" aria-pressed="true">All cinema</button><button type="button" data-arcade-filter="telugu" aria-pressed="false">Telugu first</button><button type="button" data-arcade-filter="world" aria-pressed="false">Global</button></div></div>
          <div class="tfbza__game-grid">
            <article class="tfbza__gamecard tfbza__gamecard--rush"><div class="tfbza__card-top"><span>01 / THE BLOCKBUSTER</span><span>⚡ 10 ROUNDS</span></div><div class="tfbza__game-glyph" aria-hidden="true">⚡</div><h3>CINE <em>SPRINT</em></h3><p>Fast-fire movie trivia. The quicker your answer, the bigger your points. Build that streak.</p><div class="tfbza__card-bottom"><span>18 SEC / QUESTION</span><button type="button" data-arcade-start="sprint">PLAY NOW <span aria-hidden="true">↗</span></button></div></article>
            <article class="tfbza__gamecard tfbza__gamecard--emoji"><div class="tfbza__card-top"><span>02 / THE GUESSING GAME</span><span>🎬 8 ROUNDS</span></div><div class="tfbza__game-glyph tfbza__game-glyph--emoji" aria-hidden="true">🎬🍿🧩</div><h3>EMOJI <em>DECODE</em></h3><p>Four emojis. One iconic movie. Decode the clues before the credits roll.</p><div class="tfbza__card-bottom"><span>22 SEC / QUESTION</span><button type="button" data-arcade-start="emoji">CRACK THE CODE <span aria-hidden="true">↗</span></button></div></article>
            <article class="tfbza__gamecard tfbza__gamecard--director"><div class="tfbza__card-top"><span>03 / THE EXPERT ROUND</span><span>🎥 8 ROUNDS</span></div><div class="tfbza__game-glyph" aria-hidden="true">🎥</div><h3>DIRECTOR'S <em>CUT</em></h3><p>Filmmakers, music, legendary performances. The toughest test for cinema lovers.</p><div class="tfbza__card-bottom"><span>22 SEC / QUESTION</span><button type="button" data-arcade-start="director">TAKE THE CHAIR <span aria-hidden="true">↗</span></button></div></article>
          </div>
          <div class="tfbza__daily"><div class="tfbza__daily-icon" aria-hidden="true">✦</div><div class="tfbza__daily-text"><span>DAILY PREMIERE / A NEW QUIZ EACH DAY</span><strong>THE DAILY FIVE</strong><p>Five hand-picked questions for today's movie challenge. Same daily set throughout the day.</p></div><button type="button" data-arcade-start="daily">PLAY TODAY'S FIVE <span aria-hidden="true">↗</span></button></div>
        </section>

        <section class="tfbza__play" data-arcade-play hidden aria-labelledby="tfbza-question-heading">
          <div class="tfbza__play-top"><button type="button" class="tfbza__back" data-arcade-home>← BACK TO ARCADE</button><div class="tfbza__mode-badge" data-arcade-mode>GAME</div></div>
          <div class="tfbza__hud"><div><small>YOUR SCORE</small><strong data-arcade-score>0</strong></div><div><small>QUESTION</small><strong data-arcade-number>01 / 10</strong></div><div><small>CURRENT STREAK</small><strong data-arcade-combo>0 🔥</strong></div><div class="tfbza__timer" data-arcade-timer-wrap><small>TIME LEFT</small><strong data-arcade-timer>18s</strong></div></div>
          <div class="tfbza__progress" role="progressbar" aria-valuemin="0" aria-valuemax="10" aria-valuenow="0" aria-label="Quiz progress" data-arcade-progress><span data-arcade-progress-fill></span></div>
          <div class="tfbza__question-card"><p class="tfbza__question-kicker" data-arcade-category>TELUGU CINEMA / TRIVIA</p><div class="tfbza__emoji-prompt" data-arcade-emojis hidden></div><h2 id="tfbza-question-heading" tabindex="-1" data-arcade-question>Which movie are we talking about?</h2><p class="tfbza__clue" data-arcade-clue hidden></p><div class="tfbza__answers" data-arcade-answers role="group" aria-label="Choose one answer"></div><div class="tfbza__feedback" data-arcade-feedback role="status" aria-live="polite" hidden></div><div class="tfbza__game-actions"><div><button type="button" data-arcade-fifty>◐ 50 / 50 <small>1 LEFT</small></button><button type="button" data-arcade-skip>↪ SKIP <small>1 LEFT</small></button></div><button class="tfbza__next" type="button" data-arcade-next hidden>NEXT SCENE →</button></div></div>
          <p class="tfbza__keyhint">Tip: select an answer using keyboard keys 1–4, or tap the answer.</p>
        </section>

        <section class="tfbza__finish" data-arcade-result hidden aria-labelledby="tfbza-finish-title"><p class="tfbza__section-kicker">THAT'S A WRAP! / THE FINAL VERDICT</p><div class="tfbza__finish-art" aria-hidden="true">🏆</div><h2 id="tfbza-finish-title" tabindex="-1" data-arcade-result-title>BOX OFFICE HIT!</h2><p class="tfbza__finish-sub" data-arcade-result-sub>Great run through cinema history.</p><div class="tfbza__result-stats"><div><small>FINAL SCORE</small><strong data-arcade-final-score>0</strong></div><div><small>CORRECT</small><strong data-arcade-final-correct>0/10</strong></div><div><small>BEST STREAK</small><strong data-arcade-final-streak>0</strong></div></div><p class="tfbza__record-message" data-arcade-record-message></p><div class="tfbza__finish-actions"><button type="button" data-arcade-retry>PLAY AGAIN ↗</button><button type="button" data-arcade-share>SHARE MY RESULT ↗</button><button type="button" data-arcade-home>CHOOSE ANOTHER GAME</button></div></section>
        <aside class="tfbza__editorial"><div><span>DISCOVER MORE CINEMA</span><h2>The game ends.<br><em>The movie obsession doesn't.</em></h2><p>Explore actual movie profiles, critics' meters and worldwide collections from the TFIBuzzZone film universe.</p><a href="<?php echo esc_url(home_url('/movies/')); ?>">EXPLORE THE MOVIE DATABASE <span aria-hidden="true">↗</span></a></div><div class="tfbza__editorial-ticket" aria-hidden="true"><span>ADMIT ONE</span><strong>🎟️</strong><b>THE CINEMA NEVER STOPS.</b></div></aside>
        <footer class="tfbza__footer">Free skill-based entertainment, not a gambling game. No purchases, prizes or account required. High scores are stored locally on this browser only. Original quiz questions; films and characters belong to their respective rights holders.</footer>
      </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('tfbz_cinema_arcade','tfbz_arcade_render');
