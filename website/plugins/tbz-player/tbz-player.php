<?php
/**
 * Plugin Name: TBZ Player
 * Description: TFIBuzzZone cinema playback, editorial metadata and resume.
 * Version: 1.4.9
 * Requires PHP: 7.4
 */
namespace TBZ\Player;

defined('ABSPATH') || exit;

const VERSION = '1.4.9';
const TYPES = ['tfbz_movie', 'tfbz_video', 'movie', 'video'];

// Replace the block template's viewport tag before its original callback prints it.
add_action('wp_head', static function (): void {
    $priority = has_action('wp_head', '_block_template_viewport_meta_tag');
    if ($priority === false) return;
    remove_action('wp_head', '_block_template_viewport_meta_tag', $priority);
    add_action('wp_head', static function (): void {
        echo '<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />' . "\n";
        echo '<meta name="apple-mobile-web-app-capable" content="yes" />' . "\n";
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />' . "\n";
    }, 1);
}, -1);


function fields(): array {
    return [
        'tbz_stream_origin' => ['Authorized source for automatic sync', 'HTTPS MP4 to cache or HLS playlist to validate'],
        'tbz_stream_url' => ['Official stream URL', 'HTTPS .m3u8, .mp4 or .webm'],
        'tbz_youtube_id' => ['Official trailer', 'YouTube ID, YouTube link, or Vimeo link. Leave blank for TMDB discovery.'],
        'tbz_chapters_json' => ['Chapters and scenes', '[{"start":0,"end":24,"title":"Intro","type":"intro","cast":[{"name":"Actor name","character":"Role"}]}]'],
        'tbz_songs_json' => ['Songs and background music', '[{"title":"Track","start":90,"end":123,"singer":"…","music_director":"…","lyricist":"…"}]'],
        'tbz_trivia_text' => ['Trivia and production notes', 'One note per line'],
        'tbz_skip_intro_end' => ['Skip intro end', 'Seconds from the start'],
        'tbz_subtitles_vtt' => ['Subtitles URL', 'HTTPS WebVTT file'],
    ];
}

function youtube_id(string $value): string {
    $value = trim($value);
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/D', $value)) {
        return $value;
    }
    $url = wp_parse_url($value);
    $host = strtolower($url['host'] ?? '');
    $path = trim($url['path'] ?? '', '/');
    if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
        return preg_match('/^[a-zA-Z0-9_-]{11}$/D', $path) ? $path : '';
    }
    if (!in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
        return '';
    }
    parse_str($url['query'] ?? '', $query);
    $candidate = $path === 'watch' ? ($query['v'] ?? '') : '';
    if (preg_match('~^(?:embed|shorts|live)/([a-zA-Z0-9_-]{11})$~D', $path, $matches)) {
        $candidate = $matches[1];
    }
    return is_string($candidate) && preg_match('/^[a-zA-Z0-9_-]{11}$/D', $candidate) ? $candidate : '';
}

function media_url(string $value, string $suffix): string {
    $url = esc_url_raw(trim($value), ['https']);
    return wp_parse_url($url, PHP_URL_SCHEME) === 'https' && wp_parse_url($url, PHP_URL_HOST)
        && preg_match('~\.' . $suffix . '$~iD', (string) wp_parse_url($url, PHP_URL_PATH)) ? $url : '';
}

function timeline(string $value, bool $song): ?array {
    if (strlen($value) > 64000) {
        return null;
    }
    $decoded = json_decode($value);
    if (!is_array($decoded)) {
        return null;
    }
    $rows = [];
    foreach (array_slice($decoded, 0, 150) as $raw) {
        if (!is_object($raw) || !isset($raw->title) || !is_string($raw->title) || !trim($raw->title)) {
            return null;
        }
        $row = ['title' => sanitize_text_field($raw->title)];
        foreach (['start', 'end'] as $key) {
            if (isset($raw->{$key})) {
                if (!is_numeric($raw->{$key}) || (float) $raw->{$key} < 0 || (float) $raw->{$key} > 86400) {
                    return null;
                }
                $row[$key] = (float) $raw->{$key};
            }
        }
        if ((!$song && !isset($row['start'])) || (isset($row['end']) && (!isset($row['start']) || $row['end'] <= $row['start']))) {
            return null;
        }
        if ($song) {
            foreach (['singer', 'music_director', 'lyricist'] as $key) {
                if (isset($raw->{$key}) && is_string($raw->{$key})) {
                    $row[$key] = sanitize_text_field($raw->{$key});
                }
            }
        } else {
            if (in_array($raw->type ?? '', ['intro', 'song', 'credits'], true)) {
                $row['type'] = $raw->type;
            }
            if (isset($raw->cast) && is_array($raw->cast)) {
                $row['cast'] = [];
                foreach (array_slice($raw->cast, 0, 40) as $person) {
                    if (is_string($person)) {
                        $name = sanitize_text_field($person);
                        if ($name !== '') $row['cast'][] = $name;
                    } elseif (is_object($person) && isset($person->name) && is_string($person->name)) {
                        $name = sanitize_text_field($person->name);
                        if ($name !== '') {
                            $character = isset($person->character) && is_string($person->character)
                                ? sanitize_text_field($person->character) : '';
                            $row['cast'][] = ['name' => $name, 'character' => $character];
                        }
                    }
                }
            }
        }
        $rows[] = $row;
    }
    usort($rows, static function (array $a, array $b): int {
        return ($a['start'] ?? INF) <=> ($b['start'] ?? INF);
    });
    return $rows;
}

function sanitize_field(string $key, string $value): ?string {
    $value = trim($value);
    if ($value === '') return '';
    switch ($key) {
        case 'tbz_stream_origin':
            return media_url($value, '(?:m3u8|mp4)') ?: null;
        case 'tbz_stream_url':
            return media_url($value, '(?:m3u8|mp4|webm)') ?: null;
        case 'tbz_youtube_id':
            return youtube_id(sanitize_text_field($value)) ?: (vimeo_id($value) ? 'https://vimeo.com/' . vimeo_id($value) : null);
        case 'tbz_subtitles_vtt':
            return media_url($value, 'vtt') ?: null;
        case 'tbz_chapters_json':
        case 'tbz_songs_json':
            $rows = timeline($value, $key === 'tbz_songs_json');
            return $rows === null ? null : wp_json_encode($rows);
        case 'tbz_skip_intro_end':
            $seconds = sanitize_text_field($value);
            return is_numeric($seconds) && $seconds >= 0 && $seconds <= 86400 ? (string) (float) $seconds : null;
        default:
            return wp_kses_post($value);
    }
}

add_action('init', static function (): void {
    foreach (TYPES as $type) {
        if (!post_type_exists($type)) continue;
        foreach (array_keys(fields()) as $key) {
            register_post_meta($type, $key, [
                'type' => 'string', 'single' => true, 'show_in_rest' => false,
                'auth_callback' => static function ($allowed, $meta, $id, $user): bool {
                    return user_can($user, 'edit_post', $id);
                },
                'sanitize_callback' => static function ($value) use ($key): string {
                    return sanitize_field($key, (string) $value) ?? '';
                },
            ]);
        }
    }
}, 50);

add_action('add_meta_boxes', static function (string $type): void {
    if (!in_array($type, TYPES, true)) return;
    add_meta_box('tbz-player-editor', 'TBZ Player Media & X-Ray', __NAMESPACE__ . '\\metabox', $type, 'normal', 'default');
});
function metabox(\WP_Post $post): void {
    wp_nonce_field('tbz_player_media_' . $post->ID, 'tbz_player_media_nonce');
    foreach (fields() as $key => [$label, $hint]) {
        $value = (string) get_post_meta($post->ID, $key, true);
        $multiline = substr($key, -5) === '_json' || $key === 'tbz_trivia_text';
        if (substr($key, -5) === '_json' && $value !== '') {
            $value = wp_json_encode(json_decode($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: $value;
        }
        echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br>';
        if ($multiline) {
            echo '<textarea class="widefat" rows="4" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '">' . esc_textarea($value) . '</textarea>';
        } else {
            echo '<input class="widefat" type="text" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
        }
        echo '<code>' . esc_html($hint) . '</code></p>';
    }
}

add_action('save_post', static function (int $id, \WP_Post $post): void {
    $nonce = $_POST['tbz_player_media_nonce'] ?? '';
    if (!in_array($post->post_type, TYPES, true) || wp_is_post_autosave($id) || wp_is_post_revision($id)
        || !is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'tbz_player_media_' . $id)
        || !current_user_can('edit_post', $id)) return;
    $invalid = [];
    foreach (fields() as $key => [$label]) {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) continue;
        $value = sanitize_field($key, wp_unslash($_POST[$key]));
        if ($value === null) {
            $invalid[] = $label;
        } elseif ($value === '') {
            delete_post_meta($id, $key);
        } else {
            update_post_meta($id, $key, wp_slash($value));
        }
    }
    if ($invalid) set_transient('tbz_media_notice_' . get_current_user_id(), $invalid, 60);
}, 10, 2);

add_action('admin_notices', static function (): void {
    $key = 'tbz_media_notice_' . get_current_user_id();
    $invalid = get_transient($key);
    if (!$invalid) return;
    delete_transient($key);
    echo '<div class="notice notice-warning"><p>' .
        esc_html('TBZ Player kept the previous values for: ' . implode(', ', $invalid) . '. Check the formats in the metabox.') .
        '</p></div>';
});

function movie(int $id, string $slug = ''): ?\WP_Post {
    $post = $id > 0 ? get_post($id) : null;
    if (!$post && $slug !== '') {
        foreach (TYPES as $type) {
            $post = get_page_by_path($slug, OBJECT, $type);
            if ($post && $post->post_status === 'publish') break;
        }
    }
    return $post && in_array($post->post_type, TYPES, true) && $post->post_status === 'publish' && $post->post_password === '' ? $post : null;
}

function meta(int $id, string $key): string {
    $value = get_post_meta($id, $key, true);
    return is_scalar($value) ? (string) $value : '';
}

function discover_youtube($value, bool $allow_id, int $depth = 0): string {
    if ($depth > 3) return '';
    if (is_string($value)) {
        $value = substr($value, 0, 128000);
        $normalized = html_entity_decode(str_replace('\/', '/', $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($allow_id) {
            $id = youtube_id($normalized);
            if ($id !== '') return $id;
        }
        if (preg_match_all('~(?:https?://|(?<!:)//)(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com|youtu\.be)/[^\s<>"\x27]+~i', $normalized, $links)) {
            foreach (array_slice($links[0], 0, 80) as $link) {
                $link = rtrim($link, '.,);]}');
                $id = youtube_id(strpos($link, '//') === 0 ? 'https:' . $link : $link);
                if ($id !== '') return $id;
            }
        }
        if (strpos($value, '[') === 0 || strpos($value, '{') === 0) {
            return discover_youtube(json_decode($value, true), $allow_id, $depth + 1);
        }
        return '';
    }
    if (is_array($value)) {
        foreach (array_slice($value, 0, 40, true) as $key => $entry) {
            $id = discover_youtube($entry, $allow_id && (!is_string($key) || preg_match('~youtube|video|(^|_)id$~i', $key)), $depth + 1);
            if ($id !== '') return $id;
        }
    }
    return '';
}

function legacy_video(\WP_Post $post): string {
    $known = ['tbz_youtube_id', 'tfbz_trailer_url', 'tfbz_youtube_id', 'trailer_url', 'youtube_id', 'video_url'];
    foreach ($known as $key) {
        $id = discover_youtube(get_post_meta($post->ID, $key, true), true);
        if ($id !== '') return $id;
    }
    $examined = 0;
    foreach (get_post_custom_keys($post->ID) ?: [] as $key) {
        if (in_array($key, $known, true) || !preg_match('~youtube|trailer|teaser|glimpse|video|oembed~i', $key)) continue;
        if (preg_match('~secret|token|password|private|credential|apikey|api_key~i', $key)) continue;
        if (++$examined > 50) break;
        foreach (array_slice(get_post_meta($post->ID, $key, false), 0, 10) as $entry) {
            $bare_id = is_array($entry) || (bool) preg_match('~(?:youtube|trailer|teaser|glimpse|video)_?id$~i', $key);
            $id = discover_youtube($entry, $bare_id);
            if ($id !== '') return $id;
        }
    }
    return discover_youtube($post->post_content, false);
}

function terms(int $id, string $taxonomy): array {
    if (!taxonomy_exists($taxonomy)) return [];
    $found = get_the_terms($id, $taxonomy);
    return is_array($found) ? $found : [];
}

function cast(int $id): array {
    $cast = [];
    foreach (array_slice(terms($id, 'tfbz_film_actor'), 0, 20) as $term) {
        $person = get_page_by_path($term->slug, OBJECT, 'tfbz_person');
        $person = $person && $person->post_status === 'publish' && $person->post_password === '' ? $person : null;
        $url = $person ? get_permalink($person) : get_term_link($term);
        $portrait = $person ? get_the_post_thumbnail_url($person->ID, 'thumbnail') : '';
        $cast[] = ['name' => $term->name, 'url' => is_wp_error($url) ? '' : $url, 'image' => $portrait ?: ''];
    }
    return $cast;
}

function featured_slugs(): array {
    return ['varanasi-2027', 'kalki-2898-ad-2024', 'pushpa-2-the-rule-2024',
        'baahubali-2-the-conclusion-2017', 'salaar-part-1-ceasefire-2023'];
}

function syncable_origin(int $id): string {
    $origin = media_url(meta($id, 'tbz_stream_origin'), '(?:m3u8|mp4)');
    $current = meta($id, 'tbz_stream_url');
    return $current === '' || $current === meta($id, '_tbz_synced_stream') ? $origin : '';
}

function schedule_stream_sync(int $id): void {
    $origin = syncable_origin($id);
    $args = [$id];
    if ($origin === '' || (meta($id, 'tbz_stream_url') !== '' &&
        meta($id, '_tbz_synced_origin') === hash('sha256', $origin)) ||
        get_transient('tbz_stream_retry_' . $id) || wp_next_scheduled('tbz_sync_stream', $args)) return;
    wp_schedule_single_event(time() + 5, 'tbz_sync_stream', $args);
}

function stream_range_available(string $url): bool {
    $response = wp_safe_remote_get($url, [
        'headers' => ['Range' => 'bytes=0-0'], 'limit_response_size' => 2,
        'timeout' => 15, 'redirection' => 2,
    ]);
    return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 206 &&
        (bool) preg_match('~^bytes 0-0/[1-9][0-9]*$~iD', trim(wp_remote_retrieve_header($response, 'content-range')));
}

function cache_stream_mp4(int $id, string $origin): string {
    $uploads = wp_upload_dir();
    $directory = trailingslashit($uploads['basedir']) . 'tbz-streams';
    if ($uploads['error'] || !wp_mkdir_p($directory)) return '';
    $temp = tempnam($directory, 'tbz-');
    if ($temp === false) return '';
    try {
        $limit = 384 * 1024 * 1024;
        $response = wp_safe_remote_get($origin, [
            'stream' => true, 'filename' => $temp, 'limit_response_size' => $limit,
            'timeout' => 90, 'redirection' => 2, 'decompress' => false,
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return '';
        clearstatcache(true, $temp);
        $size = filesize($temp);
        $length = wp_remote_retrieve_header($response, 'content-length');
        $header = file_get_contents($temp, false, null, 0, 12);
        if ($size < 16 || $size >= $limit || ($length !== '' && (int) $length !== $size) ||
            $header === false || substr($header, 4, 4) !== 'ftyp') return '';
        $hash = hash_file('sha256', $temp);
        if (!$hash || syncable_origin($id) !== $origin) return '';
        $name = $id . '-' . substr($hash, 0, 16) . '.mp4';
        $file = trailingslashit($directory) . $name;
        if (!is_file($file)) {
            // tempnam creates a private file. The hosting web server must be able to read the published copy.
            if (!chmod($temp, 0644) || !rename($temp, $file)) return '';
        }
        $url = trailingslashit($uploads['baseurl']) . 'tbz-streams/' . $name;
        return stream_range_available($url) ? $url : '';
    } finally {
        if (is_file($temp)) unlink($temp);
    }
}

function sync_stream(int $id): string {
    $origin = syncable_origin($id);
    if ($origin === '') return 'No sync source or a manually configured direct stream takes priority.';
    $lock = 'tbz_stream_sync_lock_' . $id;
    // A transient backs off failed remote requests; a uniquely named option serializes active work.
    if (!add_option($lock, time(), '', false)) {
        if ((int) get_option($lock) < time() - 600) delete_option($lock);
        return 'Sync already in progress; retry if it was interrupted.';
    }
    try {
        $current = meta($id, 'tbz_stream_url');
        if ($current !== '' && meta($id, '_tbz_synced_origin') === hash('sha256', $origin)) return 'Already synced.';
        $hls = (bool) preg_match('~\.m3u8$~iD', (string) wp_parse_url($origin, PHP_URL_PATH));
        $url = '';
        if ($hls) {
            $response = wp_safe_remote_get($origin, ['limit_response_size' => 256 * 1024, 'timeout' => 15, 'redirection' => 2]);
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200 &&
                strncmp(ltrim(wp_remote_retrieve_body($response)), '#EXTM3U', 7) === 0) $url = $origin;
        } else {
            $url = cache_stream_mp4($id, $origin);
        }
        if ($url === '') {
            set_transient('tbz_stream_retry_' . $id, 1, 30 * MINUTE_IN_SECONDS);
            return 'Source, cache file, or HTTP byte-range validation failed.';
        }
        if (syncable_origin($id) !== $origin || meta($id, 'tbz_stream_url') !== $current) return 'Source changed during sync.';
        // Match the previous nonempty value so a newer editorial stream cannot be overwritten.
        if ($current === '') {
            if (metadata_exists('post', $id, 'tbz_stream_url')) {
                if (meta($id, 'tbz_stream_url') !== '') return 'Direct stream changed during sync.';
                update_post_meta($id, 'tbz_stream_url', $url);
            } elseif (!add_post_meta($id, 'tbz_stream_url', $url, true)) return 'Direct stream changed during sync.';
        } elseif ($current !== $url && !update_post_meta($id, 'tbz_stream_url', $url, $current)) {
            return 'Direct stream changed during sync.';
        }
        update_post_meta($id, '_tbz_synced_stream', $url);
        update_post_meta($id, '_tbz_synced_origin', hash('sha256', $origin));
        delete_transient('tbz_stream_retry_' . $id);
        return 'Synced.';
    } finally {
        delete_option($lock);
    }
}

add_action('tbz_sync_stream', __NAMESPACE__ . '\sync_stream');
add_action('save_post', static function (int $id, \WP_Post $post): void {
    if ($post->post_status === 'publish' && in_array($post->post_type, TYPES, true) &&
        !wp_is_post_revision($id) && !wp_is_post_autosave($id)) schedule_stream_sync($id);
}, 30, 2);

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('tbz sync-streams', static function (array $args): void {
        foreach ($args ?: featured_slugs() as $item) {
            $post = ctype_digit($item) ? movie((int) $item) : movie(0, sanitize_title($item));
            if (!$post) {
                \WP_CLI::warning($item . ': Movie unavailable.');
                continue;
            }
            \WP_CLI::log($post->post_name . ': ' . sync_stream($post->ID));
        }
    });
}

function vimeo_id(string $value): string {
    return preg_match('~^https://(?:www\.|player\.)?vimeo\.com/(?:video/)?([1-9][0-9]{0,11})/?$~iD', trim($value), $m) ? $m[1] : '';
}

function saved_trailer(int $id): array {
    $saved = meta($id, 'tbz_youtube_id');
    $youtube = youtube_id($saved);
    $vimeo = $youtube === '' ? vimeo_id($saved) : '';
    if ($youtube === '' && $vimeo === '') return [];
    return [
        'youtube' => $youtube, 'vimeo' => $vimeo,
        'trailer_source' => meta($id, '_tbz_tmdb_trailer_value') === $saved ? 'tmdb' : 'saved',
    ];
}

function tmdb_credentials(): array {
    $options = defined('TFBZ_TMDB_CONNECTION_OPTION')
        ? [constant('TFBZ_TMDB_CONNECTION_OPTION'), 'tfbz_tmdb_api_key', 'tmdb_api_key']
        : ['tfbz_tmdb_api_token', 'tfbz_tmdb_api_key', 'tmdb_api_key'];
    foreach (['TFBZ_TMDB_API_READ_ACCESS_TOKEN', 'TMDB_API_READ_ACCESS_TOKEN', 'TMDB_BEARER_TOKEN', 'TMDB_API_KEY'] as $name) {
        if (defined($name) && is_string(constant($name))) $options[] = ['value' => constant($name)];
    }
    foreach ($options as $option) {
        $candidate = is_array($option) ? $option['value'] : get_option($option, '');
        if (!is_string($candidate)) continue;
        $candidate = trim($candidate);
        if (preg_match('/^[a-f0-9]{32}$/iD', $candidate)) return ['api_key' => $candidate];
        if (preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', $candidate)) return ['bearer' => $candidate];
    }
    return [];
}

function tmdb_json(string $path, array $query, array $credentials): ?array {
    $headers = ['Accept' => 'application/json'];
    if (!empty($credentials['bearer'])) $headers['Authorization'] = 'Bearer ' . $credentials['bearer'];
    else $query['api_key'] = $credentials['api_key'];
    $url = add_query_arg($query, 'https://api.themoviedb.org/3/' . $path);
    $response = wp_safe_remote_get($url, [
        'headers' => $headers, 'timeout' => 2.5, 'redirection' => 0, 'limit_response_size' => 512 * 1024,
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return null;
    $json = json_decode(wp_remote_retrieve_body($response), true);
    return is_array($json) && isset($json['results']) && is_array($json['results']) ? $json : null;
}

function tmdb_title_key(string $title): string {
    $title = remove_accents(html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $title = function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);
    return (string) preg_replace('/[^\pL\pN]+/u', '', $title);
}

// Null denotes a recoverable API failure; zero denotes no confident title/year match.
function tmdb_movie_id(\WP_Post $post, array $credentials): ?int {
    if (function_exists('tfbz_catalog_external_id')) {
        $catalog_id = (int) \tfbz_catalog_external_id($post->ID);
        if ($catalog_id > 0) return $catalog_id;
    }
    foreach (['tmdb_id', '_tmdb_id', 'tbz_tmdb_id', 'tfbz_tmdb_id', 'tmdb_movie_id', '_tbz_tmdb_match'] as $key) {
        $id = meta($post->ID, $key);
        if (preg_match('/^[1-9][0-9]{0,9}$/D', $id)) return (int) $id;
    }
    $title = wp_strip_all_tags(get_the_title($post));
    preg_match('/\s*\(((?:19|20)\d{2})\)\s*$/u', $title, $suffix);
    if ($suffix) $title = substr($title, 0, strlen($title) - strlen($suffix[0]));
    $year = substr(meta($post->ID, 'tfbz_release_date'), 0, 4) ?: (terms($post->ID, 'tfbz_film_year')[0]->name ?? ($suffix[1] ?? ''));
    $key = tmdb_title_key($title);
    if ($key === '' || !preg_match('/^(?:19|20)\d{2}$/D', $year)) return 0;
    $search = tmdb_json('search/movie', ['query' => $title, 'year' => $year, 'include_adult' => 'false'], $credentials);
    if ($search === null) return null;
    $matches = [];
    foreach ($search['results'] as $item) {
        if (empty($item['id']) || substr((string) ($item['release_date'] ?? ''), 0, 4) !== $year) continue;
        if ($key === tmdb_title_key((string) ($item['title'] ?? '')) ||
            $key === tmdb_title_key((string) ($item['original_title'] ?? ''))) {
            $matches[(int) $item['id']] = true;
        }
    }
    if (count($matches) !== 1) return 0;
    $id = (int) array_key_first($matches);
    update_post_meta($post->ID, '_tbz_tmdb_match', $id);
    return $id;
}

function tmdb_pick_trailer(array $results): string {
    $winner = '';
    $winning_rank = [];
    $languages = ['te' => 3, 'en' => 2, 'hi' => 1];
    foreach ($results as $row) {
        if (($row['official'] ?? false) !== true || !in_array($row['type'] ?? '', ['Trailer', 'Teaser'], true)) continue;
        $id = is_string($row['key'] ?? null) ? $row['key'] : '';
        $site = $row['site'] ?? '';
        if ($site === 'YouTube' && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) $ref = $id;
        elseif ($site === 'Vimeo' && vimeo_id('https://vimeo.com/' . $id) !== '') $ref = 'https://vimeo.com/' . $id;
        else continue;
        $rank = [$row['type'] === 'Trailer' ? 1 : 0, (int) ($row['size'] ?? 0),
            $languages[$row['iso_639_1'] ?? ''] ?? 0, $site === 'YouTube' ? 1 : 0];
        if (!$winning_rank || $rank > $winning_rank) {
            $winner = $ref;
            $winning_rank = $rank;
        }
    }
    return $winner;
}

function trailer_discovery_pending(\WP_Post $post): bool {
    return in_array($post->post_type, ['tfbz_movie', 'movie'], true) &&
        (!function_exists('tfbz_catalog_kind') || \tfbz_catalog_kind($post->ID) !== 'tv') &&
        !media_url(meta($post->ID, 'tbz_stream_url'), '(?:m3u8|mp4|webm)') &&
        !meta($post->ID, 'tbz_youtube_id') && !get_transient('tbz_tmdb_wait_' . $post->ID);
}

function discover_tmdb_trailer(\WP_Post $post): array {
    $id = $post->ID;
    $saved = saved_trailer($id);
    if ($saved || !trailer_discovery_pending($post)) return $saved;
    $credentials = tmdb_credentials();
    if (!$credentials) return [];
    $guard = 'tbz_tmdb_wait_' . $id;
    $lock = 'tbz_tmdb_running_' . $id;
    if (!add_option($lock, time(), '', false)) {
        if ((int) get_option($lock) < time() - 120) delete_option($lock);
        return [];
    }
    try {
        if (!trailer_discovery_pending($post)) return saved_trailer($id);
        // Keep a short retry window for unavailable API responses.
        set_transient($guard, 1, 5 * MINUTE_IN_SECONDS);
        $tmdb_id = tmdb_movie_id($post, $credentials);
        if ($tmdb_id === null) return [];
        $result = $tmdb_id ? tmdb_json('movie/' . $tmdb_id . '/videos', [
            'language' => 'en-US', 'include_video_language' => 'te,en,hi,null',
        ], $credentials) : ['results' => []];
        if ($result === null) return [];
        $winner = tmdb_pick_trailer($result['results']);
        if ($winner === '') {
            set_transient($guard, 1, 7 * DAY_IN_SECONDS);
            return [];
        }
        // Explicit editorial values and direct streams remain authoritative after a remote lookup.
        if (meta($id, 'tbz_youtube_id') || media_url(meta($id, 'tbz_stream_url'), '(?:m3u8|mp4|webm)')) return saved_trailer($id);
        if (metadata_exists('post', $id, 'tbz_youtube_id')) {
            if (!update_post_meta($id, 'tbz_youtube_id', $winner)) return saved_trailer($id);
        } elseif (!add_post_meta($id, 'tbz_youtube_id', $winner, true)) return saved_trailer($id);
        update_post_meta($id, '_tbz_tmdb_trailer_value', $winner);
        delete_transient($guard);
        return saved_trailer($id);
    } finally {
        delete_option($lock);
    }
}

function schedule_trailer_discovery(\WP_Post $post): void {
    $args = [$post->ID];
    if (trailer_discovery_pending($post) && !wp_next_scheduled('tbz_tmdb_trailer', $args)) {
        wp_schedule_single_event(time() + 5, 'tbz_tmdb_trailer', $args);
    }
}

add_action('tbz_tmdb_trailer', static function (int $id): void {
    $post = movie($id);
    if ($post) discover_tmdb_trailer($post);
});
add_action('save_post', static function (int $id, \WP_Post $post): void {
    if ($post->post_status !== 'publish' || $post->post_password !== '' ||
        wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if ($post->post_type === 'tfbz_movie' || $post->post_type === 'movie') {
        delete_transient('tbz_tmdb_wait_' . $id);
        delete_post_meta($id, '_tbz_tmdb_match');
        schedule_trailer_discovery($post);
    }
}, 35, 2);

function schedule_trailer_backfill(): void {
    if (!wp_next_scheduled('tbz_tmdb_backfill', [1])) wp_schedule_single_event(time() + 10, 'tbz_tmdb_backfill', [1]);
}

register_activation_hook(__FILE__, __NAMESPACE__ . '\schedule_trailer_backfill');
add_action('init', static function (): void {
    if (get_option('tbz_tmdb_backfill_version') !== VERSION && tmdb_credentials()) {
        if (update_option('tbz_tmdb_backfill_version', VERSION, false)) schedule_trailer_backfill();
    }
}, 60);
add_action('tbz_tmdb_backfill', static function (int $page): void {
    if (!tmdb_credentials()) return;
    if ($page === 1) {
        foreach (featured_slugs() as $slug) {
            $post = movie(0, $slug);
            if ($post) schedule_trailer_discovery($post);
        }
    }
    $batch = get_posts([
        'post_type' => ['tfbz_movie', 'movie'], 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => 4, 'paged' => $page, 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true,
    ]);
    foreach ($batch as $post) discover_tmdb_trailer($post);
    if (count($batch) === 4) wp_schedule_single_event(time() + 60, 'tbz_tmdb_backfill', [$page + 1]);
});

function payload(\WP_Post $post): array {
    $id = $post->ID;
    schedule_stream_sync($id);
    $stream = media_url(meta($id, 'tbz_stream_url'), '(?:m3u8|mp4|webm)');
    $trailer = $stream === '' ? discover_tmdb_trailer($post) : saved_trailer($id);
    if (!$trailer) {
        $legacy = legacy_video($post);
        if ($legacy !== '') $trailer = ['youtube' => $legacy, 'trailer_source' => 'legacy'];
    }
    $year = terms($id, 'tfbz_film_year')[0]->name ?? substr(meta($id, 'tfbz_release_date'), 0, 4);
    $genre = implode(', ', wp_list_pluck(terms($id, 'tfbz_film_genre'), 'name'));
    $director = implode(', ', wp_list_pluck(terms($id, 'tfbz_film_director'), 'name'));
    $certification = meta($id, 'tfbz_certification') ?: meta($id, 'tfbz_censor_rating') ?: meta($id, 'tfbz_age_rating');
    $runtime = meta($id, 'tfbz_runtime_minutes') ?: meta($id, 'tfbz_runtime');
    $trivia = preg_replace('~<br\s*/?>|</p>~i', "\n", meta($id, 'tbz_trivia_text'));
    $notes = preg_split('/\R+/', wp_strip_all_tags($trivia), -1, PREG_SPLIT_NO_EMPTY);
    $notes = array_values(array_filter(array_map('trim', $notes ?: []), 'strlen'));
    return [
        'id' => $id,
        'title' => wp_strip_all_tags(get_the_title($post)),
        'poster' => get_the_post_thumbnail_url($id, 'large') ?: '',
        'stream' => $stream,
        'youtube' => $trailer['youtube'] ?? '',
        'vimeo' => $trailer['vimeo'] ?? '',
        'trailer_source' => $trailer['trailer_source'] ?? '',
        'subtitles' => media_url(meta($id, 'tbz_subtitles_vtt'), 'vtt'),
        'intro' => (float) meta($id, 'tbz_skip_intro_end'),
        'chapters' => timeline(meta($id, 'tbz_chapters_json'), false) ?? [],
        'songs' => timeline(meta($id, 'tbz_songs_json'), true) ?? [],
        'cast' => cast($id),
        'trivia' => $notes ?: [],
        'details' => array_filter([
            'Release year' => $year, 'Genre' => $genre, 'Director' => $director,
            'Certification' => $certification,
            'Runtime' => is_numeric($runtime) ? $runtime . ' min' : $runtime,
            'Streaming' => meta($id, 'tfbz_ott_platform'),
            'Audience rating' => meta($id, 'tfbz_audience_rating'),
        ]),
    ];
}

add_action('rest_api_init', static function (): void {
    register_rest_route('tbz-player/v1', '/media', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => static function (\WP_REST_Request $request) {
            $post = movie(absint($request['id']), sanitize_title((string) $request['slug']));
            if (!$post) return new \WP_Error('tbz_missing', 'Movie unavailable.', ['status' => 404]);
            return rest_ensure_response(payload($post));
        },
    ]);
    register_rest_route('tbz-player/v1', '/resume/(?P<id>\d+)', [
        'methods' => ['GET', 'POST'], 'permission_callback' => 'is_user_logged_in',
        'callback' => static function (\WP_REST_Request $request) {
            $id = absint($request['id']);
            if (!movie($id)) return new \WP_Error('tbz_missing', 'Movie unavailable.', ['status' => 404]);
            $user = get_current_user_id();
            $key = 'tbz_player_resume_' . $id;
            $previous = get_user_meta($user, $key, true);
            if ($request->get_method() === 'POST') {
                $seconds = $request->get_param('seconds');
                $updated = $request->get_param('updated');
                if (!is_numeric($seconds) || $seconds < 0 || $seconds > 86400 || !is_numeric($updated)) {
                    return new \WP_Error('tbz_invalid', 'Invalid playback position.', ['status' => 400]);
                }
                $timestamp = min((int) $updated, (time() + 10) * 1000);
                if ($timestamp >= (int) ($previous['updated'] ?? 0)) {
                    $previous = ['seconds' => (float) $seconds, 'updated' => $timestamp];
                    update_user_meta($user, $key, $previous);
                }
            }
            $response = rest_ensure_response(is_array($previous) ? $previous : ['seconds' => 0, 'updated' => 0]);
            $response->header('Cache-Control', 'private, no-store');
            return $response;
        },
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    $id = is_singular(TYPES) ? (int) get_queried_object_id() : 0;
    $hero_streams = [];
    if (is_front_page()) {
        foreach (featured_slugs() as $slug) {
            $post = movie(0, $slug);
            if (!$post) continue;
            schedule_stream_sync($post->ID);
            schedule_trailer_discovery($post);
            $stream = media_url(meta($post->ID, 'tbz_stream_url'), '(?:m3u8|mp4|webm)');
            if ($stream !== '') $hero_streams[$slug] = $stream;
        }
    }
    wp_register_script('tbz-player-launcher', false, [], VERSION, true);
    wp_localize_script('tbz-player-launcher', 'tbzPlayerConfig', [
        'rest' => rest_url('tbz-player/v1/'),
        'hlsUrl' => add_query_arg('ver', VERSION, plugins_url('assets/vendor/hls.min.js', __FILE__)),
        'gpuUrl' => add_query_arg('ver', VERSION, plugins_url('assets/cinema-gpu.js', __FILE__)),
        'playerUrl' => add_query_arg('ver', VERSION, plugins_url('assets/player.js', __FILE__)),
        'cssUrl' => add_query_arg('ver', VERSION, plugins_url('assets/player.css', __FILE__)),
        'post' => $id,
        'heroStreams' => $hero_streams,
        'shelfSelectors' => '.dh-track,.tz-grid,.rx-grid,[data-tbz-shelf]',
        'poster' => $id ? (get_the_post_thumbnail_url($id, 'full') ?: '') : '',
        'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '',
    ]);
    wp_add_inline_script('tbz-player-launcher', file_get_contents(__DIR__ . '/assets/launcher.js'), 'after');
    wp_enqueue_script('tbz-player-launcher');
});

function play_link(int $id): string {
    $post = movie($id);
    if (!$post) return '';
    $stream = media_url(meta($id, 'tbz_stream_url'), '(?:m3u8|mp4|webm)');
    $trailer = saved_trailer($id);
    $video = $trailer['youtube'] ?? legacy_video($post);
    $href = $stream ?: ($video ? 'https://www.youtube.com/watch?v=' . $video :
        (!empty($trailer['vimeo']) ? 'https://vimeo.com/' . $trailer['vimeo'] : get_permalink($post)));
    $poster = get_the_post_thumbnail_url($id, 'full');
    return '<a data-tbz-play data-tbz-post="' . esc_attr((string) $id) .
        '" data-tbz-poster="' . esc_url($poster ?: '') . '" data-tbz-stream="' . esc_url($stream) . '" href="' . esc_url($href) .
        '" aria-haspopup="dialog" aria-label="' . esc_attr('Play ' . get_the_title($post)) . '">▶ Play</a>';
}
// The catalog replaces the server-rendered title body with its own film header.
add_action('wp_footer', static function (): void {
    if (!is_singular(['tfbz_movie', 'movie'])) return;
    $link = play_link((int) get_queried_object_id());
    if ($link === '') return;
    echo '<template id="tbz-catalog-play">' . $link . '</template>';
    wp_print_inline_script_tag(<<<'JS'
(() => {
    const template = document.getElementById('tbz-catalog-play');
    const place = () => {
        const actions = document.querySelector('#main-content .hero-actions');
        if (!actions) return false;
        if (!actions.querySelector('[data-tbz-play],[data-dh-video],.tfbz-hero-play,.tfbz-trailer-play')) {
            const link = template.content.firstElementChild.cloneNode(true);
            link.className = 'action glass';
            actions.prepend(link);
        }
        return true;
    };
    if (!template || place()) return;
    const observer = new MutationObserver(() => {
        if (place()) observer.disconnect();
    });
    observer.observe(document.body, { childList: true, subtree: true });
    setTimeout(() => observer.disconnect(), 10000);
})();
JS
    );
}, 19);

add_shortcode('tbz_play', static function ($atts): string {
    $args = shortcode_atts(['id' => get_the_ID()], $atts);
    return play_link(absint($args['id']));
});
add_filter('the_content', static function (string $content): string {
    if (!is_singular(TYPES) || !in_the_loop() || !is_main_query() || post_password_required() ||
        preg_match('~data-tbz-play|data-dh-video|class=["\x27][^"\x27]*\btz-play\b~i', $content)) return $content;
    return $content . '<p class="tbz-player-entry">' . play_link(get_the_ID()) . '</p>';
}, 20);
