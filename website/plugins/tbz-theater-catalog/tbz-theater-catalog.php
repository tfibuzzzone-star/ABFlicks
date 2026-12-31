<?php
/**
 * Plugin Name: TBZ Theater Catalog
 * Description: Private theater and screen inventory for TBZ test development.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

const TBZ_CATALOG_TYPE = 'tbz_theater_screen';
const TBZ_CATALOG_META = '_tbz_screen_record';
const TBZ_CATALOG_PAGE = 'tbz-theater-catalog';
const TBZ_CATALOG_STATES = ['Andhra Pradesh', 'Telangana'];

function tbz_catalog_register() {
    register_post_type(TBZ_CATALOG_TYPE, [
        'label' => 'TBZ Theater Records',
        'public' => false,
        'show_ui' => false,
        'show_in_rest' => false,
        'rewrite' => false,
        'query_var' => false,
    ]);
}
add_action('init', 'tbz_catalog_register');

function tbz_catalog_activate() {
    tbz_catalog_register();
    $seeds = [
        [
            'state' => 'Andhra Pradesh', 'district' => 'YSR Kadapa', 'town' => 'Kadapa',
            'venue' => 'Ravi Theatre', 'screen' => 'Single screen', 'capacity' => 464,
            'source' => 'https://davp.nic.in/thupload/public_theatre_list.aspx',
            'note' => 'Central Bureau of Communication listing TH20140009790. Listed capacity. Current floor plan pending.',
        ],
        [
            'state' => 'Telangana', 'district' => 'Hyderabad', 'town' => 'Hyderabad',
            'venue' => 'Prasads Multiplex', 'screen' => 'Screen 4', 'capacity' => null,
            'source' => 'https://prasadz.com/',
            'note' => 'Operator identifies Screen 4. Capacity and current floor plan pending.',
        ],
    ];
    foreach ($seeds as $record) {
        $record += ['layout_status' => 'pending', 'layout_source' => '', 'layout_date' => '', 'layout' => []];
        $key = sanitize_title($record['state'] . '-' . $record['town'] . '-' . $record['venue'] . '-' . $record['screen']);
        $existing = get_posts([
            'post_type' => TBZ_CATALOG_TYPE, 'post_status' => ['private', 'trash'],
            'name' => $key, 'fields' => 'ids', 'numberposts' => 1,
        ]);
        if (!$existing) {
            wp_insert_post([
                'post_type' => TBZ_CATALOG_TYPE, 'post_status' => 'private',
                'post_title' => $record['venue'] . ' / ' . $record['screen'], 'post_name' => $key,
                'meta_input' => [TBZ_CATALOG_META => $record],
            ]);
        }
    }
}
register_activation_hook(__FILE__, 'tbz_catalog_activate');

function tbz_catalog_permission() {
    return current_user_can('manage_options');
}

function tbz_catalog_record($id) {
    $post = get_post($id);
    if (!$post || $post->post_type !== TBZ_CATALOG_TYPE || $post->post_status !== 'private') {
        return null;
    }
    $record = get_post_meta($post->ID, TBZ_CATALOG_META, true);
    return is_array($record) ? ['id' => $post->ID] + $record : null;
}

function tbz_catalog_find($state, $query, $page) {
    $args = [
        'post_type' => TBZ_CATALOG_TYPE, 'post_status' => 'private',
        'posts_per_page' => 25, 'paged' => $page, 'orderby' => ['title' => 'ASC', 'ID' => 'ASC'],
        'fields' => 'ids',
    ];
    if ($state !== '' || $query !== '') {
        $args['meta_query'] = ['relation' => 'AND'];
    }
    // WordPress stores the record atomically. Match the full serialized state key and value.
    if ($state !== '') {
        $args['meta_query'][] = ['key' => TBZ_CATALOG_META, 'value' => serialize('state') . serialize($state), 'compare' => 'LIKE'];
    }
    if ($query !== '') {
        $args['meta_query'][] = ['key' => TBZ_CATALOG_META, 'value' => $query, 'compare' => 'LIKE'];
    }
    $matches = new WP_Query($args);
    return ['records' => array_values(array_filter(array_map('tbz_catalog_record', $matches->posts))),
        'total' => (int) $matches->found_posts, 'pages' => (int) $matches->max_num_pages];
}

add_action('rest_api_init', function () {
    register_rest_route('tbz-catalog/v1', '/screens', [
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => 'tbz_catalog_permission',
        'args' => [
            'state' => ['type' => 'string', 'enum' => array_merge([''], TBZ_CATALOG_STATES), 'default' => ''],
            'q' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => ''],
            'page' => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
        ],
        'callback' => function ($request) {
            $result = rest_ensure_response(tbz_catalog_find($request['state'], $request['q'], $request['page']));
            $result->header('Cache-Control', 'private, no-store');
            return $result;
        },
    ]);
});

add_action('admin_menu', function () {
    add_menu_page('TBZ Theater Catalog', 'TBZ Theater Catalog', 'manage_options', TBZ_CATALOG_PAGE, 'tbz_catalog_admin', 'dashicons-tickets-alt');
});

function tbz_catalog_parse_layout($json) {
    if ($json === '') {
        return [];
    }
    $rows = json_decode($json, true, 12, JSON_THROW_ON_ERROR);
    if (!is_array($rows) || array_values($rows) !== $rows) {
        throw new InvalidArgumentException('The layout must be a JSON array of rows.');
    }
    $labels = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !is_string($row['row'] ?? null) || trim($row['row']) === '' ||
            !is_array($row['groups'] ?? null) || !$row['groups'] || array_values($row['groups']) !== $row['groups']) {
            throw new InvalidArgumentException('Each row needs a label and ordered seat groups.');
        }
        if (isset($labels[$row['row']])) {
            throw new InvalidArgumentException('Row labels must be unique across the screen.');
        }
        $labels[$row['row']] = true;
        $seat_labels = [];
        foreach ($row['groups'] as $group) {
            if (!is_array($group) || !$group || array_values($group) !== $group) {
                throw new InvalidArgumentException('Each seat group must contain seats.');
            }
            foreach ($group as $seat) {
                if (!is_array($seat) || !is_string($seat['number'] ?? null) || trim($seat['number']) === '' ||
                    isset($seat_labels[$seat['number']])) {
                    throw new InvalidArgumentException('Seat numbers must be present and unique within each row.');
                }
                $seat_labels[$seat['number']] = true;
            }
        }
    }
    return $rows;
}

add_action('admin_post_tbz_catalog_save', function () {
    if (!tbz_catalog_permission()) {
        wp_die('Permission denied.', '', ['response' => 403]);
    }
    check_admin_referer('tbz_catalog_save');
    $input = static function ($name) {
        return isset($_POST[$name]) && is_string($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
    };
    $id = absint($input('id'));
    if ($id && !tbz_catalog_record($id)) {
        wp_die('Screen record unavailable.', '', ['response' => 404]);
    }
    $record = [];
    foreach (['state', 'district', 'town', 'venue', 'screen', 'layout_status', 'layout_date'] as $field) {
        $record[$field] = sanitize_text_field($input($field));
    }
    $record['source'] = esc_url_raw($input('source'), ['http', 'https']);
    $record['layout_source'] = esc_url_raw($input('layout_source'), ['http', 'https']);
    $record['note'] = sanitize_textarea_field($input('note'));
    $capacity = $input('capacity');
    $record['capacity'] = $capacity === '' ? null : absint($capacity);
    try {
        if (!in_array($record['state'], TBZ_CATALOG_STATES, true) ||
            !$record['district'] || !$record['town'] || !$record['venue'] || !$record['screen']) {
            throw new InvalidArgumentException('State, district, town, theater and screen are required.');
        }
        if ($capacity !== '' && (!ctype_digit($capacity) || $record['capacity'] < 1)) {
            throw new InvalidArgumentException('Enter a positive capacity or leave it blank.');
        }
        $json = trim($input('layout'));
        if (strlen($json) > 250000) {
            throw new InvalidArgumentException('The layout exceeds 250 KB.');
        }
        $record['layout'] = tbz_catalog_parse_layout($json);
        $status = $record['layout_status'];
        if (!in_array($status, ['pending', 'simulated', 'verified'], true)) {
            throw new InvalidArgumentException('Select a valid layout status.');
        }
        if (($status === 'pending') !== empty($record['layout'])) {
            throw new InvalidArgumentException('Pending layouts must be empty. Simulated and verified layouts need rows.');
        }
        $verified_date = DateTimeImmutable::createFromFormat('!Y-m-d', $record['layout_date']);
        if ($status === 'verified' && (!$record['layout_source'] || !$verified_date ||
            $verified_date->format('Y-m-d') !== $record['layout_date'])) {
            throw new InvalidArgumentException('A verified layout needs its own source URL and verification date.');
        }
    } catch (InvalidArgumentException | JsonException $error) {
        wp_die(esc_html($error->getMessage()), '', ['response' => 400, 'back_link' => true]);
    }
    // WordPress unslashes meta_input before storing, so account for literal backslashes in the record.
    $saved = wp_insert_post(wp_slash([
        'ID' => $id, 'post_type' => TBZ_CATALOG_TYPE, 'post_status' => 'private',
        'post_title' => $record['venue'] . ' / ' . $record['screen'],
        'meta_input' => [TBZ_CATALOG_META => $record],
    ]), true, false);
    if (is_wp_error($saved)) {
        wp_die(esc_html($saved->get_error_message()), '', ['response' => 500, 'back_link' => true]);
    }
    wp_safe_redirect(add_query_arg(['page' => TBZ_CATALOG_PAGE, 'edit' => $saved, 'saved' => 1], admin_url('admin.php')));
    exit;
});

function tbz_catalog_admin() {
    if (!tbz_catalog_permission()) {
        return;
    }
    $base = add_query_arg('page', TBZ_CATALOG_PAGE, admin_url('admin.php'));
    $edit = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
    $state = isset($_GET['state']) && is_string($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
    $state = in_array($state, TBZ_CATALOG_STATES, true) ? $state : '';
    $query = isset($_GET['q']) && is_string($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $page = max(1, isset($_GET['screen_page']) ? absint($_GET['screen_page']) : 1);
    echo '<div class="wrap"><h1>TBZ Theater Catalog</h1>';
    echo '<p>Private test catalog for Andhra Pradesh and Telangana.</p>';
    if ($edit || isset($_GET['new'])) {
        $record = $edit ? tbz_catalog_record($edit) : [];
        if ($edit && !$record) {
            echo '<p>Screen record unavailable.</p></div>';
            return;
        }
        if (isset($_GET['saved'])) {
            echo '<div class="notice notice-success"><p>Screen saved.</p></div>';
        }
        tbz_catalog_form($base, $record, $edit);
        echo '</div>';
        return;
    }
    $matches = tbz_catalog_find($state, $query, $page);
    ?>
    <p><a href="<?php echo esc_url(add_query_arg('new', '1', $base)); ?>" class="button button-primary">Add screen</a></p>
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="<?php echo esc_attr(TBZ_CATALOG_PAGE); ?>">
        <label>State <select name="state"><option value="">Both states</option>
            <?php foreach (TBZ_CATALOG_STATES as $option) { ?>
                <option <?php selected($state, $option); ?>><?php echo esc_html($option); ?></option>
            <?php } ?>
        </select></label>
        <label>Search <input name="q" placeholder="District, town, theater or screen" value="<?php echo esc_attr($query); ?>"></label>
        <button class="button">Fetch from catalog</button>
    </form>
    <p><?php echo esc_html(number_format_i18n($matches['total'])); ?> matching screens</p>
    <table class="widefat striped">
        <thead><tr><th>State</th><th>District</th><th>Town</th><th>Theater and screen</th><th>Listed capacity</th><th>Layout</th></tr></thead>
        <tbody>
        <?php foreach ($matches['records'] as $record) { ?>
            <tr><td><?php echo esc_html($record['state']); ?></td><td><?php echo esc_html($record['district']); ?></td>
            <td><?php echo esc_html($record['town']); ?></td>
            <td><a href="<?php echo esc_url(add_query_arg('edit', $record['id'], $base)); ?>"><?php echo esc_html($record['venue'] . ' / ' . $record['screen']); ?></a></td>
            <td><?php echo esc_html($record['capacity'] ?? 'Pending'); ?></td>
            <td><?php echo esc_html(ucfirst($record['layout_status'])); ?></td></tr>
        <?php } ?>
        </tbody>
    </table>
    <?php
    if ($matches['pages'] > 1) {
        echo wp_kses_post(paginate_links([
            'base' => esc_url_raw(add_query_arg(['state' => $state, 'q' => $query, 'screen_page' => '%#%'], $base)),
            'format' => '', 'current' => $page, 'total' => $matches['pages'],
        ]));
    }
    echo '</div>';
}

function tbz_catalog_form($base, $record, $id) {
    $fields = [
        'district' => ['District', 'text', true], 'town' => ['City or town', 'text', true],
        'venue' => ['Theater', 'text', true], 'screen' => ['Screen', 'text', true],
        'capacity' => ['Listed capacity', 'number', false], 'source' => ['Theater or capacity source URL', 'url', false],
        'layout_source' => ['Seat-map source URL', 'url', false], 'layout_date' => ['Seat-map verification date', 'date', false],
    ];
    ?>
    <p><a href="<?php echo esc_url($base); ?>">Back to catalog</a></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('tbz_catalog_save'); ?>
        <input type="hidden" name="action" value="tbz_catalog_save">
        <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
        <table class="form-table"><tbody>
            <tr><th><label for="tbz-state">State</label></th><td><select id="tbz-state" name="state">
                <?php foreach (TBZ_CATALOG_STATES as $option) { ?>
                    <option <?php selected($record['state'] ?? '', $option); ?>><?php echo esc_html($option); ?></option>
                <?php } ?>
            </select></td></tr>
            <?php foreach ($fields as $name => [$label, $type, $required]) { ?>
                <tr><th><label for="tbz-<?php echo esc_attr($name); ?>"><?php echo esc_html($label); ?></label></th>
                <td><input class="regular-text" id="tbz-<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>"
                    type="<?php echo esc_attr($type); ?>" value="<?php echo esc_attr($record[$name] ?? ''); ?>"
                    <?php echo $required ? 'required' : ''; ?>></td></tr>
            <?php } ?>
            <tr><th><label for="tbz-note">Source notes</label></th><td><textarea class="large-text" id="tbz-note" name="note" rows="3"><?php echo esc_textarea($record['note'] ?? ''); ?></textarea></td></tr>
            <tr><th><label for="tbz-status">Layout status</label></th><td><select id="tbz-status" name="layout_status">
                <?php foreach (['pending', 'simulated', 'verified'] as $option) { ?>
                    <option value="<?php echo esc_attr($option); ?>" <?php selected($record['layout_status'] ?? 'pending', $option); ?>><?php echo esc_html(ucfirst($option)); ?></option>
                <?php } ?>
            </select></td></tr>
            <tr><th><label for="tbz-layout">Layout JSON</label></th><td>
                <textarea class="large-text code" rows="10" id="tbz-layout" name="layout" aria-describedby="tbz-layout-help"><?php echo esc_textarea(empty($record['layout']) ? '' : wp_json_encode($record['layout'], JSON_PRETTY_PRINT)); ?></textarea>
                <p class="description" id="tbz-layout-help">Groups are ordered left to right with an aisle between groups. Optional section and accessible fields describe individual seats.</p>
                <code>[{"row":"A","groups":[[{"number":"1","section":"Standard"}],[{"number":"2","accessible":true}]]}]</code>
            </td></tr>
        </tbody></table>
        <?php submit_button('Save screen'); ?>
    </form>
    <?php
}
