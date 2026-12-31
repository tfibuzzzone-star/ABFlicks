<?php
/**
 * Plugin Name: TFIBuzzZone Hourly Source Sync
 * Description: Hourly multi-film approved JSON imports plus free public publisher-hosted daily box office embeds and attributed review RSS headlines. No paid API or scraping required.
 * Version: 0.5.1
 * Author: TFIBuzzZone
 * Requires PHP: 7.4
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const TFBZ_SYNC_HOOK = 'tfbz_source_sync_hourly';
const TFBZ_SYNC_SETTINGS = 'tfbz_source_sync_settings';
const TFBZ_SYNC_SNAPSHOT = 'tfbz_source_sync_snapshot'; // Legacy 0.1, one-film record.
const TFBZ_SYNC_SNAPSHOTS = 'tfbz_source_sync_snapshots';
const TFBZ_SYNC_PAGES = 'tfbz_source_sync_pages';
const TFBZ_SYNC_LOG = 'tfbz_source_sync_log';

function tfbz_sync_schedule() {
    if ( ! wp_next_scheduled( TFBZ_SYNC_HOOK ) ) { wp_schedule_event( time() + 60, 'hourly', TFBZ_SYNC_HOOK ); }
}
function tfbz_sync_activate() { tfbz_sync_schedule(); if ( function_exists( 'tfbz_free_schedule' ) ) { tfbz_free_schedule(); } if ( function_exists( 'tfbz_free_numbers_schedule' ) ) { tfbz_free_numbers_schedule(); } }
function tfbz_sync_deactivate() { wp_clear_scheduled_hook( TFBZ_SYNC_HOOK ); if ( defined( 'TFBZ_FREE_FEEDS_HOOK' ) ) { wp_clear_scheduled_hook( TFBZ_FREE_FEEDS_HOOK ); } if ( defined( 'TFBZ_FREE_NUMBERS_HOOK' ) ) { wp_clear_scheduled_hook( TFBZ_FREE_NUMBERS_HOOK ); } }
register_activation_hook( __FILE__, 'tfbz_sync_activate' );
register_deactivation_hook( __FILE__, 'tfbz_sync_deactivate' );
add_action( 'init', 'tfbz_sync_schedule' );
add_action( TFBZ_SYNC_HOOK, 'tfbz_sync_fetch' );

function tfbz_sync_log( $status, $message ) {
    $log = get_option( TFBZ_SYNC_LOG, array() );
    if ( ! is_array( $log ) ) { $log = array(); }
    array_unshift( $log, array( 'at' => gmdate( 'c' ), 'status' => sanitize_key( $status ), 'message' => sanitize_text_field( $message ) ) );
    update_option( TFBZ_SYNC_LOG, array_slice( $log, 0, 80 ), false );
}
function tfbz_sync_settings() { $v = get_option( TFBZ_SYNC_SETTINGS, array() ); return is_array( $v ) ? $v : array(); }
function tfbz_sync_all_snapshots() {
    $all = get_option( TFBZ_SYNC_SNAPSHOTS, array() );
    if ( ! is_array( $all ) ) { $all = array(); }
    // Preserve an imported record if an older installation completed a sync.
    $legacy = get_option( TFBZ_SYNC_SNAPSHOT, array() );
    if ( is_array( $legacy ) && ! empty( $legacy['source_url'] ) && ! isset( $all['aakasamlo-oka-tara-2026'] ) ) {
        $all['aakasamlo-oka-tara-2026'] = array_merge( array( 'film_slug' => 'aakasamlo-oka-tara-2026', 'title' => 'Aakasamlo Oka Tara (2026)' ), $legacy );
    }
    return $all;
}
function tfbz_sync_is_https_public( $url ) {
    $p = wp_parse_url( $url );
    if ( ! is_array( $p ) || ! isset( $p['scheme'], $p['host'] ) || strtolower( $p['scheme'] ) !== 'https' ) { return false; }
    if ( isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['fragment'] ) ) { return false; }
    $host = strtolower( $p['host'] );
    if ( $host === 'localhost' || substr( $host, -6 ) === '.local' || filter_var( $host, FILTER_VALIDATE_IP ) ) { return false; }
    return true;
}
function tfbz_sync_valid_date( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) { return false; }
    $v = array_map( 'intval', explode( '-', $value ) );
    return checkdate( $v[1], $v[2], $v[0] );
}
function tfbz_sync_money( $row, $key ) {
    if ( ! isset( $row[$key] ) || ! is_numeric( $row[$key] ) ) { return null; }
    $v = (float) $row[$key];
    return is_finite( $v ) && $v >= 0 && $v < 1000000 ? round( $v, 2 ) : null;
}
function tfbz_sync_score( $row, $key ) {
    if ( ! isset( $row[$key] ) || ! is_numeric( $row[$key] ) ) { return null; }
    $v = (float) $row[$key];
    return is_finite( $v ) && $v >= 0 && $v <= 5 ? round( $v, 2 ) : null;
}
function tfbz_sync_normalize( $film ) {
    if ( ! is_array( $film ) ) { return new WP_Error( 'film', 'Film record must be an object.' ); }
    $slug = $film['film_slug'] ?? '';
    if ( ! is_string( $slug ) || strlen( $slug ) > 100 || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) ) {
        return new WP_Error( 'identity', 'Missing or invalid film slug.' );
    }
    $title = $film['title'] ?? ( $slug === 'aakasamlo-oka-tara-2026' ? 'Aakasamlo Oka Tara (2026)' : '' );
    if ( ! is_string( $title ) || ! trim( $title ) || strlen( $title ) > 200 ) { return new WP_Error( 'title', 'Each new film requires its own title.' ); }
    if ( ( $film['currency'] ?? '' ) !== 'INR' || ( $film['unit'] ?? '' ) !== 'crore' ) { return new WP_Error( 'unit', 'Requires INR and crore values.' ); }
    $date = $film['reported_through'] ?? '';
    if ( ! tfbz_sync_valid_date( $date ) || strtotime( $date . ' 23:59:59 UTC' ) > time() + DAY_IN_SECONDS ) { return new WP_Error( 'date', 'Invalid reporting date.' ); }
    $src = $film['source_url'] ?? '';
    $pub = $film['publisher'] ?? '';
    if ( ! is_string( $src ) || ! tfbz_sync_is_https_public( $src ) || ! is_string( $pub ) || ! trim( $pub ) ) { return new WP_Error( 'source', 'Publisher and valid HTTPS source URL are required.' ); }
    $world = tfbz_sync_money( $film, 'worldwide_gross' );
    $india = tfbz_sync_money( $film, 'india_gross' );
    $overseas = tfbz_sync_money( $film, 'overseas_gross' );
    $net = tfbz_sync_money( $film, 'india_net' );
    if ( $world === null || $india === null || $overseas === null || $net === null ) { return new WP_Error( 'figures', 'Invalid or missing cumulative figures.' ); }
    if ( abs( $world - $india - $overseas ) > 0.06 || $net > $india ) { return new WP_Error( 'reconcile', 'India gross + overseas must equal worldwide gross; net must not exceed gross.' ); }
    $out = array(
        'film_slug' => $slug, 'title' => sanitize_text_field( $title ),
        'reported_through' => $date, 'publisher' => sanitize_text_field( $pub ),
        'source_url' => esc_url_raw( $src ), 'currency' => 'INR', 'unit' => 'crore',
        'worldwide_gross' => $world, 'india_gross' => $india, 'overseas_gross' => $overseas,
        'india_net' => $net, 'updated_at' => gmdate( 'c' ),
        'is_correction' => ! empty( $film['is_correction'] ),
        'correction_reason' => sanitize_text_field( $film['correction_reason'] ?? '' ),
    );
    foreach ( array( 'audience' => 'votes', 'critics' => 'count' ) as $category => $qty_key ) {
        if ( empty( $film[$category] ) || ! is_array( $film[$category] ) ) { continue; }
        $rec = $film[$category];
        $score = tfbz_sync_score( $rec, 'score_5' );
        $qty = isset( $rec[$qty_key] ) && is_numeric( $rec[$qty_key] ) ? (int) $rec[$qty_key] : -1;
        if ( $score !== null && $qty >= 0 && ! empty( $rec['publisher'] ) && ! empty( $rec['source_url'] ) && tfbz_sync_is_https_public( $rec['source_url'] ) ) {
            $out[$category] = array( 'score_5' => $score, $qty_key => $qty, 'publisher' => sanitize_text_field( $rec['publisher'] ), 'source_url' => esc_url_raw( $rec['source_url'] ) );
        }
    }
    if ( ! empty( $film['days'] ) && is_array( $film['days'] ) && count( $film['days'] ) <= 365 ) {
        $days = array(); $last = '';
        foreach ( $film['days'] as $entry ) {
            if ( ! is_array( $entry ) || ! tfbz_sync_valid_date( $entry['date'] ?? '' ) || $entry['date'] > $date || ( $last && $entry['date'] <= $last ) ) { $days = array(); break; }
            $ig = tfbz_sync_money( $entry, 'india_gross' );
            $in = tfbz_sync_money( $entry, 'india_net' );
            $og = tfbz_sync_money( $entry, 'overseas_gross' );
            if ( $ig === null || $in === null || $og === null || $in > $ig ) { $days = array(); break; }
            $days[] = array( 'date' => $entry['date'], 'india_gross' => $ig, 'india_net' => $in, 'overseas_gross' => $og );
            $last = $entry['date'];
        }
        if ( $days && abs( array_sum( array_column( $days, 'india_gross' ) ) - $india ) <= 0.07 && abs( array_sum( array_column( $days, 'india_net' ) ) - $net ) <= 0.07 && abs( array_sum( array_column( $days, 'overseas_gross' ) ) - $overseas ) <= 0.07 ) { $out['days'] = $days; }
    }
    return $out;
}
function tfbz_sync_film_page_id( $slug ) {
    if ( $slug === 'aakasamlo-oka-tara-2026' && get_post_status( 120 ) === 'publish' ) { return 120; }
    $map = get_option( TFBZ_SYNC_PAGES, array() );
    if ( ! is_array( $map ) ) { $map = array(); }
    if ( ! empty( $map[$slug] ) && get_post_status( (int) $map[$slug] ) === 'publish' ) { return (int) $map[$slug]; }
    return 0;
}
function tfbz_sync_ensure_film_page( $record ) {
    $slug = $record['film_slug'];
    if ( tfbz_sync_film_page_id( $slug ) ) { return; }
    $map = get_option( TFBZ_SYNC_PAGES, array() );
    if ( ! is_array( $map ) ) { $map = array(); }
    // Do not duplicate an existing page with the same generated slug.
    $existing = get_page_by_path( 'tfbz-' . $slug, OBJECT, 'page' );
    $id = $existing ? $existing->ID : wp_insert_post( array(
        'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => 11,
        'post_name' => 'tfbz-' . $slug,
        'post_title' => $record['title'] . ' — Box Office & Ratings',
        'post_content' => '<!-- wp:shortcode -->' . "\n" . '[tfbz_sync_film slug="' . esc_attr( $slug ) . '"]' . "\n" . '<!-- /wp:shortcode -->',
        'comment_status' => 'closed',
    ), true );
    if ( ! is_wp_error( $id ) && $id ) { $map[$slug] = (int) $id; update_option( TFBZ_SYNC_PAGES, $map, false ); }
    else { tfbz_sync_log( 'error', 'Could not create a film tracker for ' . $slug ); }
}
function tfbz_sync_fetch() {
    $settings = tfbz_sync_settings();
    $url = trim( $settings['feed_url'] ?? '' );
    if ( empty( $settings['license_confirmed'] ) || ! tfbz_sync_is_https_public( $url ) ) {
        tfbz_sync_log( 'idle', 'No approved API feed URL configured. Scheduled run completed without remote request.' );
        return;
    }
    if ( get_transient( 'tfbz_sync_lock' ) ) { return; }
    set_transient( 'tfbz_sync_lock', 1, 10 * MINUTE_IN_SECONDS );
    try {
        $headers = array( 'Accept' => 'application/json' );
        if ( defined( 'TFBZ_SYNC_API_KEY' ) && TFBZ_SYNC_API_KEY !== '' ) { $headers['Authorization'] = 'Bearer ' . TFBZ_SYNC_API_KEY; }
        $res = wp_safe_remote_get( $url, array( 'timeout' => 20, 'redirection' => 1, 'limit_response_size' => 1500000, 'headers' => $headers ) );
        if ( is_wp_error( $res ) ) { tfbz_sync_log( 'error', 'Feed request: ' . $res->get_error_message() ); return; }
        if ( wp_remote_retrieve_response_code( $res ) !== 200 ) { tfbz_sync_log( 'error', 'Feed HTTP ' . wp_remote_retrieve_response_code( $res ) ); return; }
        $json = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! is_array( $json ) || (int) ( $json['schema_version'] ?? 0 ) !== 1 || empty( $json['films'] ) || ! is_array( $json['films'] ) ) { tfbz_sync_log( 'error', 'Invalid JSON schema: expected schema_version 1 and films array.' ); return; }
        $snapshots = tfbz_sync_all_snapshots();
        $updated = 0; $skipped = 0; $seen = array();
        foreach ( array_slice( $json['films'], 0, 200 ) as $film ) {
            $fresh = tfbz_sync_normalize( $film );
            if ( is_wp_error( $fresh ) ) { $skipped++; continue; }
            $slug = $fresh['film_slug'];
            if ( isset( $seen[$slug] ) ) { $skipped++; continue; }
            $seen[$slug] = true;
            $old = $snapshots[$slug] ?? array();
            if ( ! empty( $old['reported_through'] ) && $fresh['reported_through'] < $old['reported_through'] ) { $skipped++; continue; }
            if ( ! empty( $old['worldwide_gross'] ) && ( $fresh['worldwide_gross'] < $old['worldwide_gross'] || $fresh['india_net'] < $old['india_net'] ) && ! ( $fresh['is_correction'] && $fresh['correction_reason'] ) ) { $skipped++; continue; }
            $a = $fresh; $b = $old; unset( $a['updated_at'], $b['updated_at'] );
            if ( wp_json_encode( $a ) !== wp_json_encode( $b ) ) {
                $snapshots[$slug] = $fresh; $updated++;
                // New release trackers are created from every valid new film in the provider feed.
                tfbz_sync_ensure_film_page( $fresh );
                $id = tfbz_sync_film_page_id( $slug ); if ( $id ) { clean_post_cache( $id ); }
            }
        }
        if ( $updated ) {
            update_option( TFBZ_SYNC_SNAPSHOTS, $snapshots, false );
            clean_post_cache( 11 ); clean_post_cache( 119 ); clean_post_cache( 120 ); clean_post_cache( 64 );
            tfbz_sync_log( 'updated', 'Imported ' . $updated . ' film(s), skipped ' . $skipped . ' invalid/older records; source ' . wp_parse_url( $url, PHP_URL_HOST ) );
        } else { tfbz_sync_log( 'unchanged', 'No verified film changes; skipped ' . $skipped . ' invalid/older records.' ); }
    } finally { delete_transient( 'tfbz_sync_lock' ); }
}
function tfbz_sync_format_cr( $value ) { return '₹' . number_format( (float) $value, 2, '.', '' ); }
function tfbz_sync_source_note( $s ) {
    return '<p class="bo-section-note tfbz-source-sync-note" style="margin:12px 0;">Reported through ' . esc_html( $s['reported_through'] ) . ' · Source <a href="' . esc_url( $s['source_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $s['publisher'] ) . '</a> · Imported ' . esc_html( wp_date( 'j M Y H:i', strtotime( $s['updated_at'] ) ) ) . ' · These are publisher estimates, not audited receipts.</p>';
}
function tfbz_sync_shortcode_film( $atts ) {
    $attrs = shortcode_atts( array( 'slug' => '' ), $atts, 'tfbz_sync_film' );
    $slug = sanitize_title( $attrs['slug'] );
    $all = tfbz_sync_all_snapshots(); $s = $all[$slug] ?? null;
    if ( ! is_array( $s ) ) { return '<p>Source figures are not yet available for this film.</p>'; }
    $rows = array( 'Worldwide gross' => 'worldwide_gross', 'India gross' => 'india_gross', 'India net' => 'india_net', 'Overseas gross' => 'overseas_gross' );
    $out = '<section class="tfbz-synced-film" style="max-width:1100px;margin:28px auto;color:#eee;background:#11141c;border-radius:18px;padding:clamp(20px,3vw,38px)">';
    $out .= '<p style="letter-spacing:.12em;color:#e7bc76;font-weight:700">SOURCE-VERIFIED TRACKER · ' . esc_html( $s['reported_through'] ) . '</p><h1 style="color:#fff">' . esc_html( $s['title'] ) . '</h1><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px">';
    foreach ( $rows as $label => $key ) {
        $out .= '<div style="background:#242834;border:1px solid #444b5d;border-radius:10px;padding:18px"><p style="color:#d4d6e0">' . esc_html( $label ) . '</p><strong style="font-size:clamp(23px,3vw,35px);color:#fff">' . esc_html( tfbz_sync_format_cr( $s[$key] ) ) . ' Cr</strong></div>';
    }
    $out .= '</div>' . tfbz_sync_source_note( $s );
    if ( ! empty( $s['days'] ) ) {
        $out .= '<h2 style="color:white">Daily collections</h2><div style="overflow:auto"><table style="width:100%;border-collapse:collapse;color:white"><thead><tr><th>Date</th><th>India net</th><th>India gross</th><th>Overseas gross</th><th>Worldwide gross</th></tr></thead><tbody>';
        foreach ( $s['days'] as $day ) {
            $out .= '<tr><td>' . esc_html( $day['date'] ) . '</td><td>' . esc_html( tfbz_sync_format_cr( $day['india_net'] ) ) . '</td><td>' . esc_html( tfbz_sync_format_cr( $day['india_gross'] ) ) . '</td><td>' . esc_html( tfbz_sync_format_cr( $day['overseas_gross'] ) ) . '</td><td>' . esc_html( tfbz_sync_format_cr( $day['india_gross'] + $day['overseas_gross'] ) ) . '</td></tr>';
        }
        $out .= '</tbody></table></div>';
    }
    $out .= '<div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:22px">';
    foreach ( array( 'audience' => 'Audience rating', 'critics' => 'Professional critics' ) as $type => $label ) {
        if ( empty( $s[$type] ) ) { continue; }
        $v = $s[$type];
        $qty = $type === 'audience' ? $v['votes'] . ' votes' : $v['count'] . ' reviews';
        $out .= '<div style="background:#252735;border-radius:12px;padding:15px"><strong>' . esc_html( $label ) . ': ' . esc_html( number_format( $v['score_5'], 1 ) ) . '/5</strong><p>' . esc_html( $qty ) . ' · <a href="' . esc_url( $v['source_url'] ) . '" rel="noopener noreferrer" target="_blank">' . esc_html( $v['publisher'] ) . '</a></p></div>';
    }
    return $out . '</div></section>';
}
add_shortcode( 'tfbz_sync_film', 'tfbz_sync_shortcode_film' );
function tfbz_sync_directory_html() {
    $all = tfbz_sync_all_snapshots();
    if ( ! $all ) { return ''; }
    uasort( $all, function( $a, $b ) { return strcmp( $b['reported_through'] ?? '', $a['reported_through'] ?? '' ); } );
    $out = '<section style="padding:24px;background:#11141c;color:white;border-radius:16px;margin:25px auto;max-width:1140px"><h2 style="color:white">Automatically tracked releases</h2><p>Hourly WordPress data imports, when the configured provider publishes updates.</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">';
    foreach ( $all as $slug => $s ) {
        if ( ! is_array( $s ) || empty( $s['source_url'] ) ) { continue; }
        $id = tfbz_sync_film_page_id( $slug );
        $link = $id ? get_permalink( $id ) : $s['source_url'];
        $out .= '<a href="' . esc_url( $link ) . '" style="display:block;padding:18px;color:white;background:#252835;text-decoration:none;border-radius:12px"><strong>' . esc_html( $s['title'] ) . '</strong><br><span style="font-size:26px;color:#e7bc76">' . esc_html( tfbz_sync_format_cr( $s['worldwide_gross'] ) ) . ' Cr</span><br><small>' . esc_html( $s['publisher'] ) . ' · through ' . esc_html( $s['reported_through'] ) . '</small></a>';
    }
    return $out . '</div></section>';
}
add_shortcode( 'tfbz_sync_directory', 'tfbz_sync_directory_html' );
function tfbz_sync_override_stat( $html, $kind, $value ) {
    $expr = '~(<article\s+class="bo-stat\s+bo-stat--' . preg_quote( $kind, '~' ) . '"[^>]*>.*?<p class="bo-stat-value">)([^<]*)(</p>)~s';
    return preg_replace_callback( $expr, function( $m ) use ( $value ) { return $m[1] . esc_html( tfbz_sync_format_cr( $value ) ) . $m[3]; }, $html, 1 );
}
function tfbz_sync_render_page( $content ) {
    if ( ! is_singular( 'page' ) ) { return $content; }
    $id = get_queried_object_id();
    if ( $id === 11 ) { return $content . tfbz_sync_directory_html(); }
    if ( ! in_array( $id, array( 120, 119, 64 ), true ) ) { return $content; }
    $all = tfbz_sync_all_snapshots();
    $s = $all['aakasamlo-oka-tara-2026'] ?? null;
    if ( ! is_array( $s ) ) { return $content; }
    if ( $id === 120 ) {
        foreach ( array( 'world' => 'worldwide_gross', 'india' => 'india_gross', 'overseas' => 'overseas_gross', 'net' => 'india_net' ) as $kind => $key ) { $content = tfbz_sync_override_stat( $content, $kind, $s[$key] ); }
        $content = str_replace( '<section class="bo-section" aria-labelledby="bo-global">', '<section class="bo-section" aria-labelledby="bo-global">' . tfbz_sync_source_note( $s ), $content );
        if ( ! empty( $s['days'] ) ) {
            $rows = '';
            foreach ( $s['days'] as $n => $d ) {
                $rows .= '<tr><td>DAY ' . ( $n + 1 ) . ' / ' . esc_html( $d['date'] ) . '</td><td>' . number_format( $d['india_gross'], 2 ) . '</td><td>' . number_format( $d['india_net'], 2 ) . '</td><td>' . number_format( $d['overseas_gross'], 2 ) . '</td><td>' . number_format( $d['india_gross'] + $d['overseas_gross'], 2 ) . '</td></tr>';
            }
            $rows .= '<tr><td>REPORTED TOTAL</td><td>' . number_format( $s['india_gross'], 2 ) . '</td><td>' . number_format( $s['india_net'], 2 ) . '</td><td>' . number_format( $s['overseas_gross'], 2 ) . '</td><td>' . number_format( $s['worldwide_gross'], 2 ) . '</td></tr>';
            $content = preg_replace( '~(<table class="bo-table" aria-label="Aakasamlo Oka Tara day wise India, overseas and worldwide box office">.*?<tbody>).*?(</tbody>)~s', '$1' . $rows . '$2', $content, 1 );
        } else {
            $content = str_replace( '<section class="bo-section" id="daywise"', '<p class="bo-section-note">Cumulative totals may be newer than the historical day-by-day table. An updated ledger is only shown when fully reconciled daily data is supplied.</p><section class="bo-section" id="daywise"', $content );
        }
    } elseif ( $id === 119 ) {
        $fields = array( 'worldwide_gross', 'india_gross', 'overseas_gross' ); $idx = 0;
        $content = preg_replace_callback( '~(<div class="bo-hub-value"[^>]*><b>)([^<]+)(</b>)~', function( $m ) use ( $fields, &$idx, $s ) {
            if ( ! isset( $fields[$idx] ) ) { return $m[0]; }
            return $m[1] . esc_html( tfbz_sync_format_cr( $s[$fields[$idx++]] ) ) . ' Cr' . $m[3];
        }, $content, 3 );
        $content .= tfbz_sync_source_note( $s );
        $content .= tfbz_sync_directory_html();
    } elseif ( $id === 64 ) {
        // Keep pre-existing, source-dated editorial meters intact. Display newly licensed metrics separately.
        $content = tfbz_sync_shortcode_film( array( 'slug' => 'aakasamlo-oka-tara-2026' ) ) . $content;
    }
    return $content;
}
add_filter( 'the_content', 'tfbz_sync_render_page', 99 );

function tfbz_sync_admin_menu() { add_management_page( 'TFIBuzzZone Source Sync', 'TFIBuzzZone Sync', 'manage_options', 'tfbz-source-sync', 'tfbz_sync_admin_page' ); }
add_action( 'admin_menu', 'tfbz_sync_admin_menu' );
function tfbz_sync_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( isset( $_POST['tfbz_sync_save'] ) ) {
        check_admin_referer( 'tfbz_sync_save' );
        $url = isset( $_POST['tfbz_sync_feed_url'] ) ? esc_url_raw( wp_unslash( $_POST['tfbz_sync_feed_url'] ) ) : '';
        $approved = ! empty( $_POST['tfbz_sync_license_confirmed'] );
        if ( $url && ! tfbz_sync_is_https_public( $url ) ) { echo '<div class="notice notice-error"><p>Only public HTTPS feed URLs are allowed.</p></div>'; }
        else { update_option( TFBZ_SYNC_SETTINGS, array( 'feed_url' => $url, 'license_confirmed' => $approved ), false ); echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; }
    }
    if ( isset( $_POST['tfbz_sync_now'] ) ) { check_admin_referer( 'tfbz_sync_now' ); tfbz_sync_fetch(); echo '<div class="notice notice-info"><p>Check attempted. See run history below.</p></div>'; }
    $settings = tfbz_sync_settings(); $snapshots = tfbz_sync_all_snapshots();
    $logs = get_option( TFBZ_SYNC_LOG, array() ); $next = wp_next_scheduled( TFBZ_SYNC_HOOK );
    echo '<div class="wrap"><h1>TFIBuzzZone — Hourly Multi-Film Source Sync</h1>';
    echo '<p><strong>WordPress cron:</strong> Hourly. Next due ' . esc_html( $next ? wp_date( 'j M Y H:i:s', $next ) : 'not scheduled' ) . '. May run late if site receives little traffic.</p>';
    echo '<p><strong>Source status:</strong> ' . ( ! empty( $settings['license_confirmed'] ) && ! empty( $settings['feed_url'] ) ? 'Approved endpoint configured' : 'Waiting for a usable structured source API endpoint' ) . '. <strong>Films imported:</strong> ' . count( $snapshots ) . '. New films in the feed receive their own box-office tracker page automatically.</p>';
    echo '<p><strong>Important:</strong> Sacnilk advertises business APIs but does not publish a verified free endpoint here. Enter only a provider-issued API URL, not a regular sacnilk.com film page. WordPress does not scrape protected sites.</p>';
    echo '<form method="post">'; wp_nonce_field( 'tfbz_sync_save' );
    echo '<table class="form-table"><tr><th><label for="tfbz-feed">Provider JSON API endpoint</label></th><td><input type="url" class="regular-text" id="tfbz-feed" name="tfbz_sync_feed_url" value="' . esc_attr( $settings['feed_url'] ?? '' ) . '" placeholder="https://provider.example/film-collections.json" /><p class="description">One feed may contain hundreds of films. If required, place bearer API key in TFBZ_SYNC_API_KEY in wp-config.php.</p></td></tr>';
    echo '<tr><th>Data access</th><td><label><input type="checkbox" name="tfbz_sync_license_confirmed" value="1" ' . checked( ! empty( $settings['license_confirmed'] ), true, false ) . '> Confirm this provider permits this feed to be accessed and its numerical data published.</label></td></tr></table>';
    echo '<p><button type="submit" class="button button-primary" name="tfbz_sync_save" value="1">Save provider settings</button></p></form>';
    echo '<form method="post">'; wp_nonce_field( 'tfbz_sync_now' );
    echo '<p><button type="submit" class="button" name="tfbz_sync_now" value="1">Run hourly import now</button></p></form>';
    echo '<h2>Tracked films</h2><table class="widefat striped"><thead><tr><th>Film</th><th>Latest reported</th><th>Worldwide ₹ Cr</th><th>Source</th></tr></thead><tbody>';
    foreach ( $snapshots as $s ) { echo '<tr><td>' . esc_html( $s['title'] ?? '' ) . '</td><td>' . esc_html( $s['reported_through'] ?? '' ) . '</td><td>' . esc_html( $s['worldwide_gross'] ?? '' ) . '</td><td><a href="' . esc_url( $s['source_url'] ?? '' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $s['publisher'] ?? 'Source' ) . '</a></td></tr>'; }
    echo '</tbody></table><h2>Run history</h2><table class="widefat striped"><thead><tr><th>UTC</th><th>Status</th><th>Message</th></tr></thead><tbody>';
    if ( is_array( $logs ) ) { foreach ( $logs as $entry ) { echo '<tr><td>' . esc_html( $entry['at'] ) . '</td><td>' . esc_html( $entry['status'] ) . '</td><td>' . esc_html( $entry['message'] ) . '</td></tr>'; } }
    echo '</tbody></table><h2>Expected multi-film JSON</h2><pre style="white-space:pre-wrap;max-width:980px;background:#fff;padding:14px;border:1px solid #ccc">' . esc_html( '{"schema_version":1,"films":[{"film_slug":"example-movie-2026","title":"Example Movie (2026)","currency":"INR","unit":"crore","reported_through":"2026-11-22","publisher":"Approved publisher","source_url":"https://publisher.example/film","worldwide_gross":12.9,"india_gross":8.5,"india_net":7.35,"overseas_gross":4.4}]}' ) . '</pre></div>';
}



/**
 * FREE PUBLISHER FEEDS v0.3
 * The data below is displayed through a publisher-sanctioned iframe, without
 * copying its data, bypassing anti-bot measures or pretending it is native data.
 * Review RSS title+link is treated only as a discovery headline, never as a
 * numeric critic/audience score or a license to republish review text.
 */
const TFBZ_FREE_FEEDS_HOOK = 'tfbz_free_feeds_hourly';
const TFBZ_FREE_REVIEWS_OPTION = 'tfbz_free_review_headlines';
const TFBZ_FREE_LAST_OPTION = 'tfbz_free_feed_last';

function tfbz_free_schedule() {
    // v0.5: reschedule previous hourly events into five-minute checks.
    $frequency = wp_get_schedule( TFBZ_FREE_FEEDS_HOOK );
    if ( $frequency && $frequency !== 'tfbz_five_minutes' ) {
        wp_clear_scheduled_hook( TFBZ_FREE_FEEDS_HOOK );
    }
    if ( ! wp_next_scheduled( TFBZ_FREE_FEEDS_HOOK ) ) {
        wp_schedule_event( time() + 75, 'tfbz_five_minutes', TFBZ_FREE_FEEDS_HOOK );
    }
}
function tfbz_ratings_add_five_minute_interval( $schedules ) {
    $schedules['tfbz_five_minutes'] = array( 'interval' => 300, 'display' => 'Every 5 minutes (TFIBuzzZone source check)' );
    return $schedules;
}
add_filter( 'cron_schedules', 'tfbz_ratings_add_five_minute_interval' );
add_action( 'init', 'tfbz_free_schedule' );
add_action( TFBZ_FREE_FEEDS_HOOK, 'tfbz_free_fetch_reviews' );
function tfbz_free_feed_cache_hour( $ttl, $url = '' ) { return is_string( $url ) && strpos( $url, 'bollywoodhungama.com/rss/' ) !== false ? 5 * MINUTE_IN_SECONDS : $ttl; }
add_filter( 'wp_feed_cache_transient_lifetime', 'tfbz_free_feed_cache_hour', 10, 2 );

function tfbz_free_fetch_reviews() {
    if ( get_transient( 'tfbz_free_reviews_lock' ) ) { return; }
    set_transient( 'tfbz_free_reviews_lock', '1', 5 * MINUTE_IN_SECONDS );
    $url = 'https://www.bollywoodhungama.com/rss/movie-review.xml';
    $entry = array( 'checked_at' => gmdate( 'c' ), 'status' => 'attempted', 'count' => 0 );
    try {
        if ( ! function_exists( 'fetch_feed' ) ) { require_once ABSPATH . WPINC . '/feed.php'; }
        $feed = fetch_feed( $url );
        if ( is_wp_error( $feed ) ) {
            $entry['status'] = 'error';
            $entry['message'] = sanitize_text_field( $feed->get_error_message() );
            tfbz_sync_log( 'rss_error', 'Review RSS: ' . $entry['message'] );
        } else {
            $items = $feed->get_items( 0, min( 25, $feed->get_item_quantity( 25 ) ) );
            $rows = array(); $seen = array();
            foreach ( $items as $item ) {
                $title = trim( wp_strip_all_tags( $item->get_title() ) );
                $link = esc_url_raw( $item->get_permalink() );
                $host = strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) );
                if ( ! $title || strlen( $title ) > 250 || ! preg_match( '~(^|\.)bollywoodhungama\.com$~', $host ) || ! tfbz_sync_is_https_public( $link ) || isset( $seen[$link] ) ) { continue; }
                // Never use syndicated content body, images or aggregate ratings.
                $seen[$link] = 1;
                // RSS summaries can contain source-declared numbers. Keep only the extracted score, never republish the text.
                $description = (string) $item->get_description();
                $score = tfbz_ratings_review_score( wp_strip_all_tags( $title . ' ' . $description ) );
                $rows[] = array( 'title' => sanitize_text_field( $title ), 'url' => $link, 'timestamp' => (int) $item->get_date( 'U' ), 'score_5' => $score );
            }
            if ( $rows ) {
                update_option( TFBZ_FREE_REVIEWS_OPTION, array_slice( $rows, 0, 25 ), false );
                tfbz_ratings_match_reviews( $rows );
                $entry['status'] = 'ok'; $entry['count'] = count( $rows );
                tfbz_sync_log( 'rss_ok', 'Review RSS checked: ' . count( $rows ) . ' linked headlines cached. Numerical scores are separately recorded only when explicitly declared in the original-source RSS metadata.' );
            } else {
                $entry['status'] = 'empty';
                tfbz_sync_log( 'rss_empty', 'Review RSS returned no valid attributed links. Existing cache preserved.' );
            }
        }
        update_option( TFBZ_FREE_LAST_OPTION, $entry, false );
    } finally { delete_transient( 'tfbz_free_reviews_lock' ); }
}

function tfbz_free_day_url( $offset = 0 ) {
    try {
        $day = new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kolkata' ) );
        if ( $offset ) { $day = $day->modify( sprintf( '%+d day', (int) $offset ) ); }
        return 'https://boxofficewala.in/chart-widget/' . $day->format( 'Y-m-d' ) . '/';
    } catch ( Exception $e ) { return ''; }
}
function tfbz_free_board_shortcode( $atts = array() ) {
    $today = tfbz_free_day_url(); $previous = tfbz_free_day_url( -1 );
    if ( ! $today || ! $previous ) { return ''; }
    $html  = '<section class="tfbz-free-source-board" aria-label="Publisher-hosted India daily box office charts" style="background:#10151f;color:#f8f6f3;max-width:1140px;margin:30px auto;padding:24px;border:1px solid #364155;border-radius:18px;">';
    $html .= '<h2 style="color:#fff;margin:0 0 10px">India box office — source-hosted daily charts</h2>';
    $html .= '<p style="color:#cbd5e1">Automatically displayed from BoxOfficeWala’s publisher embed; its reported figures and update timing are controlled by the source. This chart does not replace TFIBuzzZone’s independently dated totals.</p>';
    $html .= '<h3 style="color:#e6bd80">Today (India time) — provisional</h3>';
    $html .= '<iframe title="BoxOfficeWala India box office daily chart today" src="' . esc_url( $today ) . '" style="border:0;width:100%;min-height:530px;display:block;background:#fff;border-radius:10px" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    $html .= '<details style="margin-top:16px"><summary style="cursor:pointer;font-weight:700;color:#e6bd80">View yesterday’s completed-day chart</summary>';
    $html .= '<iframe title="BoxOfficeWala India box office daily chart yesterday" src="' . esc_url( $previous ) . '" style="border:0;width:100%;min-height:530px;margin-top:14px;display:block;background:#fff;border-radius:10px" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe></details>';
    $html .= '<p style="margin:12px 0 0;font-size:13px;color:#a9b5c7">Publisher: <a href="https://boxofficewala.in/publisher-guide/" target="_blank" rel="noopener noreferrer" style="color:#e6bd80">BoxOfficeWala (free publisher embed)</a>. These are third-party estimates; differences between publishers are possible.</p></section>';
    return $html;
}
add_shortcode( 'tfbz_free_boxoffice_board', 'tfbz_free_board_shortcode' );

function tfbz_free_reviews_shortcode() {
    $rows = get_option( TFBZ_FREE_REVIEWS_OPTION, array() );
    $out  = '<section class="tfbz-free-review-wire" style="background:#10151f;color:#f8f6f3;max-width:1140px;margin:30px auto;padding:24px;border:1px solid #364155;border-radius:18px;">';
    $out .= '<h2 style="color:white;margin-top:0">Latest external critic-review headlines</h2>';
    $out .= '<p style="color:#cbd5e1">Headlines from Bollywood Hungama’s official movie-review RSS. Click to read the original review; this feed does not provide independently verified critic averages or audience votes.</p>';
    if ( ! is_array( $rows ) || ! $rows ) {
        $out .= '<p>Review headlines are being checked. No source-verified items available yet.</p>';
    } else {
        $out .= '<ul style="padding-left:20px;display:grid;gap:10px">';
        foreach ( array_slice( $rows, 0, 10 ) as $row ) {
            if ( empty( $row['url'] ) || empty( $row['title'] ) ) { continue; }
            $when = ! empty( $row['timestamp'] ) ? ' · ' . wp_date( 'j M Y', (int) $row['timestamp'] ) : '';
            $out .= '<li><a style="color:#e6bd80" target="_blank" rel="noopener noreferrer" href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['title'] ) . '</a><small style="color:#a9b5c7">' . esc_html( $when ) . '</small></li>';
        }
        $out .= '</ul>';
    }
    $out .= '<p style="color:#a9b5c7;font-size:13px">Source: <a href="https://www.bollywoodhungama.com/rss-feed/" target="_blank" rel="noopener noreferrer" style="color:#e6bd80">Bollywood Hungama official RSS</a>. No review content is reproduced.</p></section>';
    return $out;
}
add_shortcode( 'tfbz_free_reviews', 'tfbz_free_reviews_shortcode' );

function tfbz_free_append_to_directory( $content ) {
    if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
    $id = get_queried_object_id();
    if ( $id === 11 || $id === 119 ) { return $content . tfbz_free_board_shortcode(); }
    if ( $id === 13 ) { return $content . tfbz_free_reviews_shortcode(); }
    return $content;
}
add_filter( 'the_content', 'tfbz_free_append_to_directory', 110 );

function tfbz_free_admin_status() {
    $next = wp_next_scheduled( TFBZ_FREE_FEEDS_HOOK );
    $last = get_option( TFBZ_FREE_LAST_OPTION, array() );
    echo '<div class="notice notice-info inline" style="padding:14px 16px;margin:18px 0"><h2>Free no-key publisher integrations (v0.5)</h2>';
    echo '<p><strong>Live multi-film chart:</strong> Provider-hosted daily box office chart added to the published Box Office and Telugu Box Office directory pages. The source controls its figures; it is not imported into the local numerical database.</p>';
    echo '<p><strong>Review headlines:</strong> Bollywood Hungama official RSS, checked every five minutes by WordPress when WP-Cron runs. Reviews and public rating numbers are not imported.</p>';
    echo '<p><strong>Next RSS check:</strong> ' . esc_html( $next ? wp_date( 'j M Y H:i', $next ) : 'not scheduled' ) . '. <strong>Last check:</strong> ' . esc_html( $last['checked_at'] ?? 'not yet' ) . ' UTC; status: ' . esc_html( $last['status'] ?? 'none' ) . '.</p>';
    echo '<p><a href="' . esc_url( get_permalink( 11 ) ) . '" target="_blank" rel="noopener noreferrer">View Box Office chart</a> · <a href="' . esc_url( get_permalink( 13 ) ) . '" target="_blank" rel="noopener noreferrer">View review headlines</a></p>';
    echo '<form method="post">'; wp_nonce_field( 'tfbz_free_run_now' );
    echo '<button class="button button-secondary" type="submit" name="tfbz_free_run_now" value="1">Check review RSS now</button></form></div>';
}
add_action( 'admin_notices', function() {
    if ( ! current_user_can( 'manage_options' ) || empty( $_GET['page'] ) || sanitize_key( wp_unslash( $_GET['page'] ) ) !== 'tfbz-source-sync' ) { return; }
    if ( isset( $_POST['tfbz_free_run_now'] ) ) { check_admin_referer( 'tfbz_free_run_now' ); tfbz_free_fetch_reviews(); }
    tfbz_free_admin_status();
} );

/**
 * Optional publisher-provided film tooltips and poster collection badges.
 * Runs after the page loads and works for any films recognized by the publisher,
 * without touching our local editorial figures.
 */
function tfbz_free_enqueue_publisher_widgets() {
    if ( is_admin() || ( ! is_singular('post') && ! is_page( array( 11, 13, 64, 119, 120 ) ) ) ) { return; }
    wp_enqueue_script(
        'tfbz-boxofficewala-widgets',
        'https://boxofficewala.in/wp-content/uploads/bo-embed/bo-widget.min.js',
        array(),
        '0.3',
        array( 'in_footer' => true, 'strategy' => 'defer' )
    );
}
add_action( 'wp_enqueue_scripts', 'tfbz_free_enqueue_publisher_widgets', 30 );
function tfbz_free_widget_script_tag( $tag, $handle ) {
    if ( $handle !== 'tfbz-boxofficewala-widgets' ) { return $tag; }
    return str_replace( '<script ', '<script data-bow-max="10" ', $tag );
}
add_filter( 'script_loader_tag', 'tfbz_free_widget_script_tag', 10, 2 );



/**
 * v0.5: independently scheduled 5-minute RSS review discovery and critic-score
 * extraction ONLY when original-source RSS title or summary explicitly declares a score.
 * Do not confuse a publisher's own score with TFIBuzzZone multi-critic averages.
 */
const TFBZ_AUTO_CRITICS = 'tfbz_auto_critic_reviews';
const TFBZ_AUTO_CRITICS_STATUS = 'tfbz_auto_critic_reviews_status';
function tfbz_ratings_targets() {
    $targets = array( 'aakasamlo-oka-tara-2026' => 'Aakasamlo Oka Tara' );
    if ( function_exists( 'tfbz_sync_all_snapshots' ) ) {
        foreach ( tfbz_sync_all_snapshots() as $slug => $film ) {
            if ( ! empty( $film['title'] ) && is_string( $film['title'] ) && count( $targets ) < 30 ) {
                $targets[$slug] = preg_replace( '/\s*\(20\d\d\)\s*$/', '', $film['title'] );
            }
        }
    }
    // Existing movie-profile pages for upcoming releases can be used as targets.
    $pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 45, 'fields' => 'ids' ) );
    foreach ( $pages as $page_id ) {
        if ( count( $targets ) >= 30 ) { break; }
        $p = get_post( (int) $page_id );
        if ( ! $p || ! preg_match( '/\s*\(20\d\d\)/', $p->post_title ) || ! preg_match( '/\b(?:review|ratings|critics|movie|box.office)\b/i', $p->post_title ) ) { continue; }
        $t = trim( preg_replace( '/\s*(?:\(20\d\d\))?\s*[—–-]\s*(?:critics|ratings|box.office|review|audience|movie).*/i', '', $p->post_title ) );
        $t = preg_replace( '/\s*\(20\d\d\)/', '', $t );
        if ( strlen($t) > 5 && strlen($t) <= 100 ) { $targets[sanitize_title($t)] = $t; }
    }
    return $targets;
}
function tfbz_ratings_norm( $text ) {
    $text = remove_accents( wp_strip_all_tags( (string) $text ) );
    return trim( preg_replace( '/\s+/', ' ', strtolower( preg_replace( '/[^a-zA-Z0-9]+/', ' ', $text ) ) ) );
}
function tfbz_ratings_review_score( $title ) {
    // A review title alone is scored only where it explicitly says Rating/Score.
    if ( ! preg_match( '/\b(?:rating|score)\s*[:=\-]?\s*(0(?:\.\d{1,2})?|[1-4](?:\.\d{1,2})?|5(?:\.0{1,2})?)\s*\/\s*5\b/i', $title, $m ) ) { return null; }
    $v = (float) $m[1];
    return is_finite( $v ) && $v >= 0 && $v <= 5 ? round( $v, 2 ) : null;
}
function tfbz_ratings_match_reviews( $rows ) {
    $targets = tfbz_ratings_targets();
    $out = get_option( TFBZ_AUTO_CRITICS, array() );
    if ( ! is_array( $out ) ) { $out = array(); }
    $matched = 0; $scored = 0; $fresh = 0;
    foreach ( $targets as $slug => $name ) {
        $needle = tfbz_ratings_norm( $name );
        if ( strlen( $needle ) < 8 ) { continue; }
        $existing = isset( $out[$slug] ) && is_array( $out[$slug] ) ? $out[$slug] : array();
        $by_url = array();
        foreach ( $existing as $r ) { if ( ! empty( $r['url'] ) ) { $by_url[$r['url']] = $r; } }
        foreach ( $rows as $r ) {
            if ( empty( $r['title'] ) || empty( $r['url'] ) || ! is_string($r['title']) ) { continue; }
            $title = tfbz_ratings_norm( $r['title'] );
            // Whole-word phrase check, not fragment-based matching (film 'R' etc.).
            if ( ! preg_match( '/(?:^| )' . preg_quote( $needle, '/' ) . '(?: |$)/', $title ) ) { continue; }
            $matched++;
            $score = isset($r['score_5']) && is_numeric($r['score_5']) ? (float) $r['score_5'] : tfbz_ratings_review_score( $r['title'] );
            if ( $score !== null ) { $scored++; }
            if ( ! isset( $by_url[$r['url']] ) ) { $fresh++; }
            $by_url[$r['url']] = array( 'title' => $r['title'], 'url' => $r['url'], 'timestamp' => $r['timestamp'] ?? 0, 'publisher' => 'Bollywood Hungama', 'score_5' => $score, 'seen_at' => gmdate( 'c' ) );
        }
        // Do not erase past matching reviews when they fall off the latest 25 RSS items.
        uasort( $by_url, function( $a, $b ) { return (int)($b['timestamp']??0) <=> (int)($a['timestamp']??0); } );
        $out[$slug] = array_slice( array_values( $by_url ), 0, 40 );
    }
    update_option( TFBZ_AUTO_CRITICS, $out, false );
    update_option( TFBZ_AUTO_CRITICS_STATUS, array( 'checked_at'=>gmdate('c'), 'films'=>count($targets), 'matches'=>$matched, 'numeric_scores'=>$scored, 'new_reviews'=>$fresh, 'source'=>'Bollywood Hungama RSS', 'scope'=>'Original review headlines only' ), false );
    tfbz_sync_log( $fresh ? 'critic_new' : 'critic_check', 'Critic RSS: matched ' . $matched . ' review links for ' . count( $targets ) . ' tracked films; ' . $scored . ' source-explicit numeric scores; ' . $fresh . ' new reviews.' );
}
function tfbz_ratings_reviews_shortcode( $atts = array() ) {
    $atts = shortcode_atts( array( 'slug' => 'aakasamlo-oka-tara-2026' ), $atts, 'tfbz_auto_critic_reviews' );
    $slug = sanitize_title( $atts['slug'] );
    $data = get_option( TFBZ_AUTO_CRITICS, array() );
    $rows = is_array( $data ) && ! empty( $data[$slug] ) && is_array( $data[$slug] ) ? $data[$slug] : array();
    $status = get_option( TFBZ_AUTO_CRITICS_STATUS, array() );
    $out = '<section class="tfbz-auto-reviews" style="max-width:1140px;margin:24px auto;padding:22px;border:1px solid #575060;border-radius:14px;background:#121722;color:#f5f5f0"><h2 style="margin-top:0;color:#e7c17c">Latest independently sourced critic reviews</h2>';
    $out .= '<p style="color:#ced1d8">WordPress checks published review headlines every five minutes, when WP-Cron runs. A critic rating appears here only if the original source explicitly publishes a numerical score in RSS metadata. Existing editorial averages are not overwritten.</p>';
    if ( $rows ) {
        $out .= '<ul style="display:grid;gap:10px;padding-left:21px">';
        foreach ( array_slice( $rows, 0, 10 ) as $r ) {
            if ( empty( $r['url'] ) || ! tfbz_sync_is_https_public($r['url']) ) { continue; }
            $score = isset($r['score_5']) && is_numeric($r['score_5']) ? ' · Source rating: ' . number_format((float)$r['score_5'],1) . '/5' : ' · Numerical rating not supplied by this feed';
            $out .= '<li><a style="color:#e7c17c" href="' . esc_url($r['url']) . '" target="_blank" rel="noopener noreferrer">' . esc_html($r['title']) . '</a><span style="font-size:12px;color:#c6c6c9">' . esc_html($score) . '</span></li>';
        }
        $out .= '</ul>';
    } else {
        $out .= '<p>No film-matched reviews with validated source links have been received yet. This does not mean no reviews exist.</p>';
    }
    $checked = !empty($status['checked_at']) ? wp_date('j M Y H:i T',strtotime($status['checked_at'])) : 'Not yet completed';
    $out .= '<small style="color:#a8b6ca">Latest completed review-source scan: ' . esc_html($checked) . '. Source: <a style="color:#e7c17c" href="https://www.bollywoodhungama.com/rss-feed/">Bollywood Hungama RSS</a>. Score and audience sources may report at different times.</small></section>';
    return $out;
}
add_shortcode( 'tfbz_auto_critic_reviews', 'tfbz_ratings_reviews_shortcode' );
function tfbz_ratings_append_reviews( $content ) {
    if ( ! is_singular('page') || ! in_the_loop() || ! is_main_query() ) { return $content; }
    $id = get_queried_object_id();
    if ( $id === 64 ) {
        $notice = '<p style="max-width:1140px;margin:16px auto;padding:14px 18px;background:#1d2330;color:#e7e9ee;border:1px solid #566073;border-radius:10px"><strong>Audience rating freshness:</strong> The external-platform audience figure above is a previously verified editorial snapshot, not a live API reading. We will display newly sourced audience scores only when a provider supplies trustworthy numerical rating data. Five-minute review discovery does not refresh external voting totals.</p>';
        return $content . $notice . tfbz_ratings_reviews_shortcode();
    }
    $map = get_option( TFBZ_SYNC_PAGES, array() );
    if ( is_array($map) ) {
        foreach ( $map as $slug => $page_id ) {
            if ( (int)$page_id === $id ) { return $content . tfbz_ratings_reviews_shortcode( array('slug'=>$slug) ); }
        }
    }
    return $content;
}
add_filter('the_content','tfbz_ratings_append_reviews',116);
function tfbz_ratings_admin_report() {
    if ( ! is_admin() || ! current_user_can('manage_options') || empty($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'tfbz-source-sync' ) { return; }
    $s = get_option(TFBZ_AUTO_CRITICS_STATUS,array());
    $next = wp_next_scheduled(TFBZ_FREE_FEEDS_HOOK);
    echo '<div class="notice notice-info inline" style="padding:12px 16px"><h2>Five-minute critic review discovery (v0.5)</h2>';
    echo '<p><b>Next due:</b> '.esc_html($next?wp_date('j M Y H:i:s T',$next):'not scheduled').' · <b>Last completed:</b> '.esc_html($s['checked_at']??'never').' UTC</p>';
    echo '<p><b>Tracked films:</b> '.esc_html($s['films']??0).' · <b>Matching reviews:</b> '.esc_html($s['matches']??0).' · <b>Numeric ratings explicitly in RSS headlines/summaries:</b> '.esc_html($s['numeric_scores']??0).' · <b>New review links:</b> '.esc_html($s['new_reviews']??0).'</p>';
    echo '<p>Review-headline discovery is automatic. External audience-rating numbers still need a compatible permitted numerical source; this plugin does not pretend that page refreshes update them.</p></div>';
}
add_action('admin_notices','tfbz_ratings_admin_report', 12);

/**
 * No-key public JSON probe / opt-in-safe parser. BoxOfficeWala explicitly
 * licenses its per-movie JSON to credited commercial websites. We use source
 * URLs documented by the publisher, and intentionally do not overwrite the
 * site's other trade-publisher collection figures.
 */
const TFBZ_FREE_NUMBERS_HOOK = 'tfbz_free_public_json_hourly';
const TFBZ_FREE_NUMBERS = 'tfbz_free_public_json_records';
const TFBZ_FREE_NUMBERS_STATUS = 'tfbz_free_public_json_status';
const TFBZ_FREE_DISCOVERED = 'tfbz_free_discovered_slugs';
function tfbz_free_numbers_schedule() {
    if ( ! wp_next_scheduled( TFBZ_FREE_NUMBERS_HOOK ) ) {
        wp_schedule_event( time() + 130, 'hourly', TFBZ_FREE_NUMBERS_HOOK );
    }
}
add_action( 'init', 'tfbz_free_numbers_schedule' );
add_action( TFBZ_FREE_NUMBERS_HOOK, 'tfbz_free_numbers_run' );

function tfbz_free_flatten_json( $value, $prefix = '', $depth = 0 ) {
    if ( ! is_array( $value ) || $depth > 4 ) { return array(); }
    $out = array();
    foreach ( $value as $key => $v ) {
        if ( count( $out ) >= 140 || ! is_string( $key ) ) { continue; }
        $path = $prefix ? $prefix . '_' . $key : $key;
        if ( is_array( $v ) ) { $out += tfbz_free_flatten_json( $v, $path, $depth + 1 ); }
        elseif ( is_scalar( $v ) && strlen( $path ) < 100 ) { $out[ strtolower( preg_replace('/[^a-z0-9]+/', '_', $path) ) ] = $v; }
    }
    return $out;
}
function tfbz_free_find_number( $flat, $aliases ) {
    // Numeric mapping deliberately exact, NOT fuzzy on generic tokens such as
    // total, gross, revenue. Never infer unknown units or currencies.
    foreach ( $aliases as $field ) {
        if ( ! isset( $flat[$field] ) ) { continue; }
        $raw = $flat[$field];
        if ( ! is_numeric( $raw ) ) { continue; }
        $number = (float) $raw;
        if ( is_finite( $number ) && $number >= 0 && $number <= 100000 ) { return round( $number, 2 ); }
    }
    return null;
}
function tfbz_free_parse_numbers( $json, $slug, $url ) {
    if ( ! is_array( $json ) || isset( $json['error'] ) ) { return null; }
    $flat = tfbz_free_flatten_json( $json );
    $net = tfbz_free_find_number( $flat, array('india_net_cr','india_net_crore','box_office_india_net_cr','collections_india_net_cr','india_net_crores') );
    $gross = tfbz_free_find_number( $flat, array('india_gross_cr','india_gross_crore','box_office_india_gross_cr','collections_india_gross_cr','india_gross_crores') );
    $ww = tfbz_free_find_number( $flat, array('worldwide_gross_cr','worldwide_gross_crore','box_office_worldwide_gross_cr','collections_worldwide_gross_cr','worldwide_gross_crores') );
    // Keep partial records, but not empty ones. Publisher data may omit overseas.
    if ( $net === null && $gross === null && $ww === null ) { return null; }
    if ( $net !== null && $gross !== null && $net > $gross ) { return null; }
    if ( $gross !== null && $ww !== null && $gross > $ww ) { return null; }
    $title = sanitize_text_field( $json['title'] ?? $json['movie_name'] ?? str_replace('-', ' ', ucwords( $slug, '-' )) );
    return array(
        'slug' => $slug,
        'title' => $title,
        'india_net' => $net,
        'india_gross' => $gross,
        'worldwide_gross' => $ww,
        'source_url' => $url,
        'source' => 'BoxOfficeWala',
        'checked_at' => gmdate( 'c' ),
    );
}
function tfbz_free_film_candidates() {
    $slugs = array( 'aakasamlo-oka-tara' => true );
    $saved = get_option( TFBZ_FREE_DISCOVERED, array() );
    if ( is_array( $saved ) ) {
        foreach ( array_slice( $saved, 0, 30 ) as $slug ) {
            if ( is_string($slug) && preg_match('/^[a-z0-9-]{3,70}$/', $slug) ) { $slugs[$slug] = true; }
        }
    }
    // Existing TFIBuzzZone film tracker pages supply more candidates.
    $pages = get_posts(array('post_type'=>'page','post_status'=>'publish','numberposts'=>25,'fields'=>'ids','suppress_filters'=>true));
    foreach ( $pages as $id ) {
        $post = get_post((int)$id);
        if ( ! $post || ! preg_match('/box.office|collection/i', $post->post_title) ) { continue; }
        $s = sanitize_title( preg_replace('/\s*(?:box.office|collections?|tracker|worldwide).*$/i', '', $post->post_title) );
        if ( strlen($s) > 3 && strlen($s) <= 70 ) { $slugs[$s] = true; }
    }
    return array_slice( array_keys( $slugs ), 0, 24 );
}
function tfbz_free_numbers_run() {
    if ( get_transient('tfbz_free_numbers_lock') ) { return; }
    set_transient('tfbz_free_numbers_lock', 1, 12 * MINUTE_IN_SECONDS );
    $status = array('checked_at'=>gmdate('c'),'candidates'=>0,'http_ok'=>0,'accepted'=>0,'skipped'=>0,'last_error'=>'','sample_json_keys'=>array());
    try {
        $candidates = tfbz_free_film_candidates();
        $status['candidates'] = count($candidates);
        $records = get_option(TFBZ_FREE_NUMBERS, array());
        if ( ! is_array($records) ) { $records=array(); }
        foreach ($candidates as $slug) {
            $url = 'https://boxofficewala.in/db/' . rawurlencode($slug) . '/data.json';
            $res = wp_safe_remote_get($url, array('timeout'=>12,'redirection'=>1,'limit_response_size'=>400000,'headers'=>array('Accept'=>'application/json','User-Agent'=>'TFIBuzzZone WordPress source-sync/0.5')));
            if ( is_wp_error($res) ) { $status['skipped']++;$status['last_error']=sanitize_text_field($res->get_error_message());continue; }
            $http = wp_remote_retrieve_response_code($res);
            if ($http!==200) { $status['skipped']++;$status['last_error']='JSON endpoint HTTP '.$http;continue; }
            $status['http_ok']++;
            $body = wp_remote_retrieve_body($res);
            $json = json_decode($body, true);
            if (!is_array($json)) { $status['skipped']++;$status['last_error']='HTTP 200 but JSON decoding failed';continue; }
            if (count($status['sample_json_keys'])===0) {
                // Admin-only diagnostic: keys, never sample personal/private data.
                $status['sample_json_keys'] = array_slice(array_map('sanitize_key',array_keys($json)),0,30);
            }
            $parsed = tfbz_free_parse_numbers($json,$slug,$url);
            if (!$parsed) { $status['skipped']++;$status['last_error']='JSON received but no compatible, explicitly INR-crore numeric fields';continue; }
            $records[$slug] = $parsed;
            $status['accepted']++;
        }
        if ($status['accepted']>0) { update_option(TFBZ_FREE_NUMBERS,$records,false); }
        update_option(TFBZ_FREE_NUMBERS_STATUS,$status,false);
        tfbz_sync_log($status['accepted']?'free_json_ok':'free_json_check', 'Free publisher JSON: checked '.$status['candidates'].' films; HTTP200 '.$status['http_ok'].'; validated '.$status['accepted'].'; skipped '.$status['skipped'].'.');
    } finally { delete_transient('tfbz_free_numbers_lock'); }
}
function tfbz_free_numbers_shortcode($atts=array()) {
    $atts = shortcode_atts( array('slug'=>'aakasamlo-oka-tara'),$atts,'tfbz_free_film_numbers' );
    $slug=sanitize_title($atts['slug']);
    $all=get_option(TFBZ_FREE_NUMBERS,array());
    $r=is_array($all)?($all[$slug]??null):null;
    if (!is_array($r)) { return ''; }
    $out='<section style="border:1px solid #8a7150;border-radius:12px;padding:16px;background:#14151e;color:#f4f4f4;margin:24px auto"><h3 style="color:#e6bd80">BoxOfficeWala publisher figures — independent source</h3><p>Figures from this publisher may differ from other trade estimates. Last checked '.esc_html(wp_date('j M Y H:i',strtotime($r['checked_at']))).'.</p>';
    foreach(array('india_net'=>'India net','india_gross'=>'India gross','worldwide_gross'=>'Worldwide gross') as $key=>$label){
        if (isset($r[$key])&&is_numeric($r[$key])) { $out.='<p><strong>'.esc_html($label).':</strong> ₹'.esc_html(number_format((float)$r[$key],2)).' Cr</p>'; }
    }
    $out.='<p><a target="_blank" rel="noopener noreferrer" href="'.esc_url($r['source_url']).'">Data Source: BoxOfficeWala.in (public JSON)</a>. Do not combine these figures with other publishers’ totals.</p></section>';
    return $out;
}
add_shortcode('tfbz_free_film_numbers','tfbz_free_numbers_shortcode');
function tfbz_free_numbers_page_append($content){
    if(is_singular('page') && in_the_loop() && is_main_query() && get_queried_object_id() === 120){
        return $content.tfbz_free_numbers_shortcode(array('slug'=>'aakasamlo-oka-tara'));
    }
    return $content;
}
add_filter('the_content','tfbz_free_numbers_page_append',115);
function tfbz_free_numbers_admin_notice() {
    if (!current_user_can('manage_options') || empty($_GET['page']) || sanitize_key(wp_unslash($_GET['page']))!=='tfbz-source-sync') {return;}
    if(isset($_POST['tfbz_free_numbers_now'])){check_admin_referer('tfbz_free_numbers_now');tfbz_free_numbers_run();}
    $status=get_option(TFBZ_FREE_NUMBERS_STATUS,array());
    $next=wp_next_scheduled(TFBZ_FREE_NUMBERS_HOOK);
    echo '<div class="notice notice-info inline" style="padding:12px"><h2>Free public movie JSON data (v0.5)</h2><p>Checks the publisher-provided JSON API without a key. Validated data is displayed separately, never silently merged into another publisher’s total.</p><p><strong>Next due:</strong> '.esc_html($next?wp_date('j M Y H:i',$next):'not scheduled').'</p>';
    echo '<p><strong>Latest check:</strong> '.esc_html($status['checked_at']??'none').' UTC; candidates '.esc_html($status['candidates']??0).'; HTTP 200 '.esc_html($status['http_ok']??0).'; accepted '.esc_html($status['accepted']??0).'; skipped '.esc_html($status['skipped']??0).'; last error '.esc_html($status['last_error']??'none').'.</p>';
    if(!empty($status['sample_json_keys'])){echo '<p><strong>Provider JSON field names:</strong> '.esc_html(implode(', ',$status['sample_json_keys'])).'.</p>';}
    echo '<form method="post">';wp_nonce_field('tfbz_free_numbers_now');echo '<button class="button" type="submit" name="tfbz_free_numbers_now" value="1">Test free publisher JSON now</button></form></div>';
}
add_action('admin_notices','tfbz_free_numbers_admin_notice');
