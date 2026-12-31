<?php
/** Per-film Critic Meter, based on published directory-linked review records. */
defined('ABSPATH') || exit;

function tfbz_linked_meter_html($film_id) {
    static $rendered = array();
    $film_id = absint($film_id);
    if (!$film_id || get_post_type($film_id) !== 'tfbz_movie') {
        return '';
    }
    if (isset($rendered[$film_id])) {
        return $rendered[$film_id];
    }
    $reviews = get_posts(array(
        'post_type' => 'tfbz_critic_review',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_key' => 'tfbz_review_movie_id',
        'meta_value' => $film_id,
        'orderby' => 'ID',
        'order' => 'ASC',
        'update_post_term_cache' => false,
    ));
    $rows = array();
    foreach ($reviews as $review) {
        $m = get_post_meta($review->ID);
        $id = trim($m['tfbz_review_critic_id'][0] ?? '');
        $source = esc_url($m['tfbz_review_source_url'][0] ?? '', array('http', 'https'));
        $score = $m['tfbz_review_score_5'][0] ?? '';
        if (!preg_match('/^C[0-9]+$/D', $id) || isset($rows[$id]) || !$source
            || ($m['tfbz_review_status'][0] ?? '') !== 'verified'
            || !is_numeric($score) || (float)$score < 0 || (float)$score > 5) {
            continue;
        }
        $publisher = trim($m['tfbz_review_publisher'][0] ?? '');
        $critic = trim($m['tfbz_review_critic'][0] ?? '');
        $credit = implode(' · ', array_unique(array_filter(array($publisher, $critic), 'strlen')));
        $rows[$id] = array(
            'credit' => $credit ?: wp_parse_url(html_entity_decode($source), PHP_URL_HOST),
            'source' => $source,
            'score' => (float)$score,
            'original' => $m['tfbz_review_original_rating'][0] ?? '',
            'date' => $m['tfbz_review_date'][0] ?? '',
        );
    }
    uasort($rows, static function ($a, $b) {
        return strcasecmp($a['credit'], $b['credit']);
    });
    $count = count($rows);
    $html = '<section class="bz-card tfbz-directory-meter" data-tfbz-critic-film="' . $film_id . '" style="box-sizing:border-box;background:#17171b;color:#f5f5f0;border:1px solid #514735;border-radius:16px;padding:1rem;text-align:center;min-width:0;max-width:100%"><h3 style="color:#edc879">Critic Meter</h3>';
    if ($count >= 5) {
        $mean = array_sum(array_column($rows, 'score')) / $count;
        $degrees = number_format($mean * 36 - 90, 3, '.', '');
        $progress = number_format($mean * 20, 3, '.', '');
        $html .= '<svg viewBox="0 0 120 65" width="145" style="max-width:90%;height:auto" aria-hidden="true" focusable="false"><path d="M8 57a52 52 0 0 1 104 0" fill="none" stroke="#44454a" stroke-width="10"/><path d="M8 57a52 52 0 0 1 104 0" pathLength="100" fill="none" stroke="#edc879" stroke-width="10" stroke-dasharray="' . $progress . ' 100"/><path d="M60 57V13" transform="rotate(' . $degrees . ' 60 57)" stroke="#fff" stroke-width="3"/><circle cx="60" cy="57" r="4" fill="#fff"/></svg>';
        $html .= '<p style="font-size:1.8rem;font-weight:bold;margin:.25em">' . esc_html(number_format_i18n($mean, 2)) . '<small> / 5</small></p>';
    } else {
        $html .= '<p>Score available at 5 verified reviews.</p>';
    }
    $label = sprintf(_n('%s verified critic', '%s verified critics', $count), number_format_i18n($count));
    if ($count) {
        $html .= '<details><summary style="color:#edc879;cursor:pointer">' . esc_html($label) . '</summary><ul style="text-align:start;padding-inline-start:1.25rem;overflow-wrap:anywhere">';
        foreach ($rows as $id => $row) {
            $details = array_filter(array($row['original'], $row['date']), 'strlen');
            $html .= '<li data-critic-id="' . esc_attr($id) . '"><a style="color:#edc879" href="' . $row['source'] . '">' . esc_html($row['credit']) . '</a> ' . esc_html(implode(' · ', $details)) . '</li>';
        }
        $html .= '</ul></details>';
    } else {
        $html .= '<p>' . esc_html($label) . '</p>';
    }
    $rendered[$film_id] = $html . '</section>';
    return $rendered[$film_id];
}

// Upgrade only the critic half of the site's existing film-specific dual gauges.
// Retain the stored block and its audience controls, and bind to its own film ID.
add_filter('render_block_core/html', static function ($html) {
    if (strpos($html, 'class="bz-card bz-gold"') === false) {
        return $html;
    }
    return preg_replace_callback('~(<div class="bz-dials" data-film="([0-9]+)">)(<div class="bz-card bz-gold".*?)(?=<div class="bz-card bz-blue\b)~s', static function ($match) {
        $meter = tfbz_linked_meter_html($match[2]);
        return $meter === '' ? $match[0] : $match[1] . $meter;
    }, $html);
}, 20);

add_filter('the_content', static function ($html) {
    // Remove the legacy /10 subsection only when its upgraded meter is present.
    if (strpos($html, 'data-tfbz-critic-film=') !== false) {
        $html = preg_replace('~(<details\b[^>]*\bbz-sources\b[^>]*>\s*<summary>)Scores and sources(</summary>\s*)<section class="tfbz-meter-critic"[^>]*>.*?</section>~s', '$1Audience scores and sources$2', $html);
    }
    $film = get_the_ID();
    if (!$film || get_post_type($film) !== 'tfbz_movie' || strpos($html, 'data-tfbz-critic-film="' . absint($film) . '"') !== false) {
        return $html;
    }
    return $html . tfbz_linked_meter_html($film);
}, 100);
