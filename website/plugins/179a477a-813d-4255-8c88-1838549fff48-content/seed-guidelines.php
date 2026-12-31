<?php
/**
 * Seed the site's content guidelines from the decisions the AI site builder
 * made (guidelines.json alongside this file). Run once by the build-wow
 * finish sequence via `wp eval-file`; inert when loaded any other way.
 */

if (!defined('WP_CLI') || !constant('WP_CLI')) {
    exit;
}

$manifest = __DIR__ . '/guidelines.json';
$bodies = [];
if (file_exists($manifest)) {
    $decoded = json_decode((string) file_get_contents($manifest), true);
    if (is_array($decoded) && is_array($decoded['guidelines'] ?? null)) {
        $bodies = $decoded['guidelines'];
    }
}

// The knowledge store the Settings → Guidelines UI (Gutenberg 23.6+) reads.
// Registered minimally when nothing else has yet: the rows persist either
// way, and the UI's own registration takes over wherever it is present.
if (!post_type_exists('wp_knowledge')) {
    register_post_type('wp_knowledge', ['public' => false, 'show_ui' => false]);
}
if (!taxonomy_exists('wp_knowledge_type')) {
    register_taxonomy('wp_knowledge_type', 'wp_knowledge', ['public' => false]);
}

$result = ['seeded' => [], 'updated' => [], 'skipped' => [], 'errors' => []];
$scopes = ['site' => 'Site', 'copy' => 'Copy', 'images' => 'Images', 'additional' => 'Additional'];

foreach ($scopes as $scope => $title) {
    $body = trim((string) ($bodies[$scope] ?? ''));
    if ($body === '') {
        continue;
    }
    $slug = 'guideline-' . $scope;

    // Trashing renames the slug to "<slug>__trashed": a trashed twin means
    // the user deleted this scope's record, so a rebuild must not resurrect it.
    $trashed = get_posts([
        'name'           => $slug . '__trashed',
        'post_type'      => 'wp_knowledge',
        'post_status'    => 'trash',
        'posts_per_page' => 1,
        'no_found_rows'  => true,
    ]);
    if ($trashed !== []) {
        $result['skipped'][] = $slug;
        continue;
    }

    $existing = get_posts([
        'name'           => $slug,
        'post_type'      => 'wp_knowledge',
        'post_status'    => ['publish', 'draft', 'private', 'pending'],
        'posts_per_page' => 1,
        'no_found_rows'  => true,
    ]);
    $existing = $existing === [] ? null : $existing[0];

    // Never clobber a record that is the user's: one this seeder did not
    // write, or one it wrote whose content no longer matches the hash
    // recorded at seed time (the user edited it since).
    if ($existing !== null) {
        $seeded_hash = (string) get_post_meta($existing->ID, '_big_sky_build_seeded', true);
        if ($seeded_hash === '' || md5($existing->post_content) !== $seeded_hash) {
            $result['skipped'][] = $slug;
            continue;
        }
    }

    $postarr = [
        'post_type'    => 'wp_knowledge',
        'post_status'  => 'publish',
        'post_name'    => $slug,
        'post_title'   => $title,
        'post_content' => $body,
    ];
    if ($existing !== null) {
        $postarr['ID'] = $existing->ID;
    }
    $post_id = wp_insert_post($postarr, true);
    if (is_wp_error($post_id)) {
        $result['errors'][] = $slug . ': ' . $post_id->get_error_message();
        continue;
    }
    // Mark ours before the term write, hashing the content as stored (kses
    // may have filtered it): a later user edit is detectable against this
    // hash, and a failed term write below is retried on the next run
    // instead of orphaning the record as "the user's" forever. The 'raw'
    // context matters: the default 'display' context runs post_content
    // filters, so any plugin hooking them would make this hash never match
    // the raw bytes the rerun comparison reads.
    update_post_meta($post_id, '_big_sky_build_seeded', md5((string) get_post_field('post_content', $post_id, 'raw')));
    $terms = wp_set_object_terms($post_id, 'guideline', 'wp_knowledge_type');
    if (is_wp_error($terms)) {
        $result['errors'][] = $slug . ': ' . $terms->get_error_message();
        continue;
    }
    $result[$existing !== null ? 'updated' : 'seeded'][] = $slug;
}

echo wp_json_encode($result), "\n";