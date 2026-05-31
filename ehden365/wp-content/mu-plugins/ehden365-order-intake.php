<?php
/**
 * Ehden365 manual-order tracking for WhatsApp and email order intents.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_order_intake_post_type() {
    return 'ehden365_order';
}

function ehden365_order_intake_rest_url() {
    return rest_url('ehden365/v1/order-intents');
}

function ehden365_order_intake_request_ip() {
    $forwarded = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? (string) $_SERVER['HTTP_X_FORWARDED_FOR'] : '';
    if ($forwarded !== '') {
        $parts = explode(',', $forwarded);
        $candidate = trim((string) reset($parts));
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }

    $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '';
}

function ehden365_order_intake_ip_hash($ip) {
    if (!is_string($ip) || $ip === '') {
        return '';
    }
    return hash_hmac('sha256', $ip, wp_salt('auth'));
}

function ehden365_order_intake_normalize_channel($value) {
    $value = sanitize_key((string) $value);
    return in_array($value, array('whatsapp', 'email'), true) ? $value : '';
}

function ehden365_order_intake_normalize_reference($value) {
    $value = strtoupper((string) $value);
    $value = preg_replace('/[^A-Z0-9\-]/', '', $value);
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value, '-');
    if ($value === '' || strlen($value) < 8 || strlen($value) > 40) {
        return '';
    }
    return $value;
}

function ehden365_order_intake_validate_source_url($url) {
    $url = esc_url_raw((string) $url);
    if ($url === '') {
        return '';
    }

    $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $url_host = wp_parse_url($url, PHP_URL_HOST);
    if (!$site_host || !$url_host) {
        return '';
    }

    return strtolower($site_host) === strtolower($url_host) ? $url : '';
}

function ehden365_order_intake_request_origin_ok($request) {
    $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    if (!$site_host) {
        return true;
    }

    $origin = (string) $request->get_header('origin');
    if ($origin !== '') {
        $origin_host = wp_parse_url($origin, PHP_URL_HOST);
        if ($origin_host && strtolower($origin_host) !== strtolower($site_host)) {
            return false;
        }
    }

    $referer = (string) $request->get_header('referer');
    if ($referer !== '') {
        $referer_host = wp_parse_url($referer, PHP_URL_HOST);
        if ($referer_host && strtolower($referer_host) !== strtolower($site_host)) {
            return false;
        }
    }

    return true;
}

function ehden365_order_intake_rate_limit_key($ip_hash) {
    if ($ip_hash === '') {
        return 'ehden365_order_rl_unknown';
    }
    return 'ehden365_order_rl_' . substr($ip_hash, 0, 32);
}

function ehden365_order_intake_is_rate_limited($ip_hash) {
    $key = ehden365_order_intake_rate_limit_key($ip_hash);
    $hits = (int) get_transient($key);
    if ($hits >= 40) {
        return true;
    }
    set_transient($key, $hits + 1, HOUR_IN_SECONDS);
    return false;
}

function ehden365_order_intake_duplicate_key($reference, $channel, $customer_name, $grand_total, $items_count) {
    $seed = implode('|', array($reference, $channel, $customer_name, (string) $grand_total, (string) $items_count));
    return 'ehden365_order_dup_' . substr(hash('sha256', $seed), 0, 40);
}

function ehden365_order_intake_money($value) {
    $value = is_numeric($value) ? (float) $value : 0.0;
    if ($value < 0) {
        $value = 0.0;
    }
    return round($value, 2);
}

function ehden365_order_intake_sanitize_items($items) {
    if (!is_array($items)) {
        return array();
    }

    $clean = array();
    foreach (array_slice($items, 0, 80) as $row) {
        if (!is_array($row)) {
            continue;
        }

        $size = sanitize_key((string) ($row['size'] ?? 'a4'));
        if (!in_array($size, array('a4', 'a3', 'a2'), true)) {
            $size = 'a4';
        }

        $framed = sanitize_key((string) ($row['framed'] ?? 'no'));
        $framed = ($framed === 'yes') ? 'yes' : 'no';

        $frame_color = sanitize_text_field((string) ($row['frame_color'] ?? 'wood'));
        $frame_color = $frame_color !== '' ? substr($frame_color, 0, 40) : 'wood';

        $bundle_size = (int) ($row['bundle_size'] ?? 1);
        if ($bundle_size < 1) {
            $bundle_size = 1;
        }
        if ($bundle_size > 4) {
            $bundle_size = 4;
        }

        $bundle_index = (int) ($row['bundle_index'] ?? 1);
        if ($bundle_index < 1) {
            $bundle_index = 1;
        }

        $clean[] = array(
            'id' => substr(sanitize_text_field((string) ($row['id'] ?? '')), 0, 80),
            'code' => substr(sanitize_text_field((string) ($row['code'] ?? '')), 0, 80),
            'legacy_code' => substr(sanitize_text_field((string) ($row['legacy_code'] ?? '')), 0, 80),
            'title' => substr(sanitize_text_field((string) ($row['title'] ?? '')), 0, 120),
            'size' => $size,
            'size_label' => substr(sanitize_text_field((string) ($row['size_label'] ?? '')), 0, 60),
            'framed' => $framed,
            'frame_color' => $frame_color,
            'bundle_size' => $bundle_size,
            'bundle_index' => $bundle_index,
            'unit_print_price' => ehden365_order_intake_money($row['unit_print_price'] ?? 0),
            'unit_frame_price' => ehden365_order_intake_money($row['unit_frame_price'] ?? 0),
            'unit_total_price' => ehden365_order_intake_money($row['unit_total_price'] ?? 0),
        );
    }

    return $clean;
}

function ehden365_order_intake_order_states() {
    return array(
        'intent' => 'Intent',
        'confirmed' => 'Confirmed',
        'fulfilled' => 'Fulfilled',
        'cancelled' => 'Cancelled',
    );
}

function ehden365_order_intake_normalize_order_state($value) {
    $value = sanitize_key((string) $value);
    $states = ehden365_order_intake_order_states();
    return isset($states[$value]) ? $value : 'intent';
}

function ehden365_order_intake_normalize_item_code($value) {
    $value = strtoupper((string) $value);
    $value = preg_replace('/[^A-Z0-9]/', '', $value);
    if (!is_string($value) || $value === '') {
        return '';
    }
    return substr($value, 0, 40);
}

function ehden365_order_intake_item_code_candidates($item) {
    if (!is_array($item)) {
        return array();
    }

    $candidates = array();
    foreach (array('legacy_code', 'code', 'title') as $key) {
        $code = ehden365_order_intake_normalize_item_code($item[$key] ?? '');
        if ($code === '') {
            continue;
        }
        $candidates[$code] = true;
        if (preg_match('/^\d{6}$/', $code)) {
            $candidates['5627264N' . $code] = true;
        }
    }

    return array_values(array_keys($candidates));
}

function ehden365_order_intake_collect_item_codes($items, $prefer_legacy = false) {
    if (!is_array($items)) {
        return array();
    }

    $codes = array();
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $ordered_keys = $prefer_legacy
            ? array('legacy_code', 'code', 'title')
            : array('code', 'title', 'legacy_code');

        foreach ($ordered_keys as $key) {
            $code = ehden365_order_intake_normalize_item_code($item[$key] ?? '');
            if ($code === '') {
                continue;
            }
            $codes[$code] = true;
            break;
        }
    }

    return array_values(array_keys($codes));
}

function ehden365_order_intake_resolve_product_ids($items) {
    global $wpdb;

    $codes = array();
    if (is_array($items)) {
        foreach ($items as $item) {
            foreach (ehden365_order_intake_item_code_candidates($item) as $code) {
                $codes[$code] = true;
            }
        }
    }

    $codes = array_values(array_keys($codes));
    if (!$codes) {
        return array();
    }

    $statuses = array('publish', 'private', 'draft', 'pending');
    $status_placeholders = implode(', ', array_fill(0, count($statuses), '%s'));
    $code_placeholders = implode(', ', array_fill(0, count($codes), '%s'));

    $title_sql = $wpdb->prepare(
        "SELECT ID
        FROM {$wpdb->posts}
        WHERE post_type = 'product'
          AND post_status IN ({$status_placeholders})
          AND post_title IN ({$code_placeholders})",
        array_merge($statuses, $codes)
    );

    $sku_sql = $wpdb->prepare(
        "SELECT p.ID
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm
            ON pm.post_id = p.ID
           AND pm.meta_key = '_sku'
        WHERE p.post_type = 'product'
          AND p.post_status IN ({$status_placeholders})
          AND pm.meta_value IN ({$code_placeholders})",
        array_merge($statuses, $codes)
    );

    $product_ids = array_merge(
        array_map('intval', $wpdb->get_col($title_sql)),
        array_map('intval', $wpdb->get_col($sku_sql))
    );

    $product_ids = array_values(array_unique(array_filter($product_ids)));
    sort($product_ids, SORT_NUMERIC);

    return $product_ids;
}

function ehden365_order_intake_is_product_marked_sold($product_id) {
    $product_id = (int) $product_id;
    if ($product_id <= 0) {
        return false;
    }
    return (string) get_post_meta($product_id, '_ehden365_manual_availability', true) === 'sold';
}

function ehden365_order_intake_sync_sold_inventory($product_ids, $reference, $order_id) {
    $synced_ids = array();
    $reference = ehden365_order_intake_normalize_reference($reference);
    $timestamp = gmdate('c');

    foreach ((array) $product_ids as $product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            continue;
        }

        update_post_meta($product_id, '_ehden365_manual_availability', 'sold');
        update_post_meta($product_id, '_ehden365_manual_order_reference', $reference);
        update_post_meta($product_id, '_ehden365_manual_order_id', (int) $order_id);
        update_post_meta($product_id, '_ehden365_manual_sold_at_gmt', $timestamp);

        if (function_exists('wc_update_product_stock_status')) {
            wc_update_product_stock_status($product_id, 'outofstock');
        } else {
            update_post_meta($product_id, '_stock_status', 'outofstock');
        }

        $synced_ids[] = $product_id;
    }

    return $synced_ids;
}

function ehden365_order_intake_store_order($args) {
    if (!is_array($args)) {
        return new WP_Error('ehden365_order_payload_invalid', 'Invalid payload.', array('status' => 400));
    }

    $channel = ehden365_order_intake_normalize_channel($args['channel'] ?? '');
    $reference = ehden365_order_intake_normalize_reference($args['reference'] ?? '');
    $customer_name = substr(sanitize_text_field((string) ($args['customer_name'] ?? '')), 0, 120);
    $source_url = ehden365_order_intake_validate_source_url($args['source_url'] ?? '');
    $summary = substr(sanitize_textarea_field((string) ($args['summary'] ?? '')), 0, 5000);
    $grand_total = ehden365_order_intake_money($args['grand_total'] ?? 0);
    $savings_total = ehden365_order_intake_money($args['savings_total'] ?? 0);
    $items = ehden365_order_intake_sanitize_items($args['items'] ?? array());
    $items_count = count($items);
    $order_state = ehden365_order_intake_normalize_order_state($args['order_state'] ?? 'intent');
    $origin = substr(sanitize_key((string) ($args['origin'] ?? 'wall_intent')), 0, 40);
    $created_at_gmt = substr(sanitize_text_field((string) ($args['created_at_gmt'] ?? gmdate('c'))), 0, 40);
    $user_agent = substr(sanitize_text_field((string) ($args['user_agent'] ?? '')), 0, 255);
    $ip_hash = substr(sanitize_text_field((string) ($args['ip_hash'] ?? '')), 0, 255);

    if ($channel === '') {
        return new WP_Error('ehden365_order_channel_invalid', 'Channel is required.', array('status' => 400));
    }
    if ($reference === '') {
        return new WP_Error('ehden365_order_reference_invalid', 'Reference is required.', array('status' => 400));
    }
    if ($customer_name === '') {
        return new WP_Error('ehden365_order_customer_invalid', 'Customer name is required.', array('status' => 400));
    }
    if ($summary === '') {
        return new WP_Error('ehden365_order_summary_invalid', 'Summary is required.', array('status' => 400));
    }
    if ($source_url === '') {
        return new WP_Error('ehden365_order_source_invalid', 'Source URL is required.', array('status' => 400));
    }
    if ($items_count < 1) {
        return new WP_Error('ehden365_order_items_invalid', 'At least one item is required.', array('status' => 400));
    }

    $post_title = sprintf(
        '[%s] %s via %s',
        $reference,
        $customer_name,
        ucfirst($channel)
    );

    $post_id = wp_insert_post(array(
        'post_type' => ehden365_order_intake_post_type(),
        'post_status' => 'publish',
        'post_title' => $post_title,
    ), true);

    if (is_wp_error($post_id)) {
        return new WP_Error('ehden365_order_store_failed', 'Could not save order.', array('status' => 500));
    }

    $product_ids = ehden365_order_intake_resolve_product_ids($items);
    $inventory_state = ($order_state === 'confirmed' || $order_state === 'fulfilled') ? 'sold' : 'open';
    $synced_product_ids = ($inventory_state === 'sold')
        ? ehden365_order_intake_sync_sold_inventory($product_ids, $reference, $post_id)
        : array();

    update_post_meta($post_id, '_ehden365_reference', $reference);
    update_post_meta($post_id, '_ehden365_channel', $channel);
    update_post_meta($post_id, '_ehden365_customer_name', $customer_name);
    update_post_meta($post_id, '_ehden365_source_url', $source_url);
    update_post_meta($post_id, '_ehden365_summary', $summary);
    update_post_meta($post_id, '_ehden365_grand_total', $grand_total);
    update_post_meta($post_id, '_ehden365_savings_total', $savings_total);
    update_post_meta($post_id, '_ehden365_items_count', $items_count);
    update_post_meta($post_id, '_ehden365_items_json', wp_json_encode($items));
    update_post_meta($post_id, '_ehden365_created_at_gmt', $created_at_gmt);
    update_post_meta($post_id, '_ehden365_user_agent', $user_agent);
    update_post_meta($post_id, '_ehden365_ip_hash', $ip_hash);
    update_post_meta($post_id, '_ehden365_order_state', $order_state);
    update_post_meta($post_id, '_ehden365_origin', $origin);
    update_post_meta($post_id, '_ehden365_inventory_state', $inventory_state);
    update_post_meta($post_id, '_ehden365_product_ids_json', wp_json_encode($product_ids));
    update_post_meta($post_id, '_ehden365_item_codes_json', wp_json_encode(ehden365_order_intake_collect_item_codes($items)));
    update_post_meta($post_id, '_ehden365_legacy_item_codes_json', wp_json_encode(ehden365_order_intake_collect_item_codes($items, true)));
    if ($synced_product_ids) {
        update_post_meta($post_id, '_ehden365_inventory_synced_at_gmt', gmdate('c'));
        update_post_meta($post_id, '_ehden365_synced_product_ids_json', wp_json_encode($synced_product_ids));
    }

    return array(
        'ok' => true,
        'post_id' => $post_id,
        'reference' => $reference,
        'order_state' => $order_state,
        'inventory_state' => $inventory_state,
        'product_ids' => $product_ids,
    );
}

add_action('init', function () {
    register_post_type(ehden365_order_intake_post_type(), array(
        'labels' => array(
            'name' => 'Ehden365 Orders',
            'singular_name' => 'Ehden365 Order',
            'menu_name' => 'Ehden365 Orders',
            'add_new_item' => 'Add Ehden365 Order',
            'edit_item' => 'View Ehden365 Order',
            'view_item' => 'View Ehden365 Order',
            'search_items' => 'Search Ehden365 Orders',
            'not_found' => 'No Ehden365 orders found',
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 26,
        'menu_icon' => 'dashicons-clipboard',
        'supports' => array('title'),
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'exclude_from_search' => true,
        'show_in_rest' => false,
    ));
});

add_action('rest_api_init', function () {
    register_rest_route('ehden365/v1', '/order-intents', array(
        'methods' => WP_REST_Server::CREATABLE,
        'callback' => 'ehden365_order_intake_create',
        'permission_callback' => '__return_true',
    ));
});

function ehden365_order_intake_create($request) {
    if (!ehden365_order_intake_request_origin_ok($request)) {
        return new WP_Error('ehden365_order_origin_invalid', 'Origin mismatch.', array('status' => 403));
    }

    $ip_hash = ehden365_order_intake_ip_hash(ehden365_order_intake_request_ip());
    if (ehden365_order_intake_is_rate_limited($ip_hash)) {
        return new WP_Error('ehden365_order_rate_limited', 'Too many order attempts. Please try again later.', array('status' => 429));
    }

    $params = $request->get_json_params();
    if (!is_array($params)) {
        $params = $request->get_body_params();
    }
    if (!is_array($params)) {
        return new WP_Error('ehden365_order_payload_invalid', 'Invalid payload.', array('status' => 400));
    }

    $channel = ehden365_order_intake_normalize_channel($params['channel'] ?? '');
    $reference = ehden365_order_intake_normalize_reference($params['reference'] ?? '');
    $customer_name = substr(sanitize_text_field((string) ($params['customer_name'] ?? '')), 0, 120);
    $source_url = ehden365_order_intake_validate_source_url($params['source_url'] ?? '');
    $summary = substr(sanitize_textarea_field((string) ($params['summary'] ?? '')), 0, 5000);
    $grand_total = ehden365_order_intake_money($params['grand_total'] ?? 0);
    $items = ehden365_order_intake_sanitize_items($params['items'] ?? array());
    $items_count = count($items);

    if ($channel === '') {
        return new WP_Error('ehden365_order_channel_invalid', 'Channel is required.', array('status' => 400));
    }
    if ($reference === '') {
        return new WP_Error('ehden365_order_reference_invalid', 'Reference is required.', array('status' => 400));
    }
    if ($customer_name === '') {
        return new WP_Error('ehden365_order_customer_invalid', 'Customer name is required.', array('status' => 400));
    }
    if ($summary === '') {
        return new WP_Error('ehden365_order_summary_invalid', 'Summary is required.', array('status' => 400));
    }
    if ($source_url === '') {
        return new WP_Error('ehden365_order_source_invalid', 'Source URL is required.', array('status' => 400));
    }
    if ($items_count < 1) {
        return new WP_Error('ehden365_order_items_invalid', 'At least one item is required.', array('status' => 400));
    }

    $duplicate_key = ehden365_order_intake_duplicate_key($reference, $channel, $customer_name, $grand_total, $items_count);
    if (get_transient($duplicate_key)) {
        return rest_ensure_response(array(
            'ok' => true,
            'duplicate' => true,
            'reference' => $reference,
        ));
    }
    set_transient($duplicate_key, 1, 5 * MINUTE_IN_SECONDS);

    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    $result = ehden365_order_intake_store_order(array(
        'channel' => $params['channel'] ?? '',
        'reference' => $params['reference'] ?? '',
        'customer_name' => $params['customer_name'] ?? '',
        'source_url' => $params['source_url'] ?? '',
        'summary' => $params['summary'] ?? '',
        'grand_total' => $params['grand_total'] ?? 0,
        'savings_total' => $params['savings_total'] ?? 0,
        'items' => $params['items'] ?? array(),
        'order_state' => 'intent',
        'origin' => 'wall_intent',
        'created_at_gmt' => gmdate('c'),
        'user_agent' => $user_agent,
        'ip_hash' => $ip_hash,
    ));

    if (is_wp_error($result)) {
        return $result;
    }

    return new WP_REST_Response(array(
        'ok' => true,
        'post_id' => (int) ($result['post_id'] ?? 0),
        'reference' => $result['reference'] ?? $reference,
    ), 201);
}

add_filter('manage_' . ehden365_order_intake_post_type() . '_posts_columns', function ($columns) {
    return array(
        'cb' => $columns['cb'] ?? '',
        'title' => 'Reference',
        'ehden365_customer_name' => 'Customer',
        'ehden365_channel' => 'Channel',
        'ehden365_order_state' => 'Status',
        'ehden365_items_count' => 'Items',
        'ehden365_grand_total' => 'Total',
        'date' => $columns['date'] ?? 'Date',
    );
});

add_action('manage_' . ehden365_order_intake_post_type() . '_posts_custom_column', function ($column, $post_id) {
    switch ($column) {
        case 'ehden365_customer_name':
            echo esc_html((string) get_post_meta($post_id, '_ehden365_customer_name', true));
            break;
        case 'ehden365_channel':
            echo esc_html(ucfirst((string) get_post_meta($post_id, '_ehden365_channel', true)));
            break;
        case 'ehden365_order_state':
            $state = (string) get_post_meta($post_id, '_ehden365_order_state', true);
            $labels = ehden365_order_intake_order_states();
            echo esc_html($labels[$state] ?? ucfirst($state ?: 'intent'));
            break;
        case 'ehden365_items_count':
            echo esc_html((string) get_post_meta($post_id, '_ehden365_items_count', true));
            break;
        case 'ehden365_grand_total':
            echo esc_html('$' . number_format((float) get_post_meta($post_id, '_ehden365_grand_total', true), 2));
            break;
    }
}, 10, 2);

add_action('add_meta_boxes', function () {
    add_meta_box(
        'ehden365-order-intake-details',
        'Order Details',
        'ehden365_order_intake_render_meta_box',
        ehden365_order_intake_post_type(),
        'normal',
        'high'
    );
});

function ehden365_order_intake_render_meta_box($post) {
    $reference = (string) get_post_meta($post->ID, '_ehden365_reference', true);
    $channel = (string) get_post_meta($post->ID, '_ehden365_channel', true);
    $customer_name = (string) get_post_meta($post->ID, '_ehden365_customer_name', true);
    $source_url = (string) get_post_meta($post->ID, '_ehden365_source_url', true);
    $summary = (string) get_post_meta($post->ID, '_ehden365_summary', true);
    $grand_total = (float) get_post_meta($post->ID, '_ehden365_grand_total', true);
    $savings_total = (float) get_post_meta($post->ID, '_ehden365_savings_total', true);
    $items_count = (int) get_post_meta($post->ID, '_ehden365_items_count', true);
    $created_at = (string) get_post_meta($post->ID, '_ehden365_created_at_gmt', true);
    $order_state = (string) get_post_meta($post->ID, '_ehden365_order_state', true);
    $inventory_state = (string) get_post_meta($post->ID, '_ehden365_inventory_state', true);
    $origin = (string) get_post_meta($post->ID, '_ehden365_origin', true);
    $product_ids = json_decode((string) get_post_meta($post->ID, '_ehden365_product_ids_json', true), true);
    if (!is_array($product_ids)) {
        $product_ids = array();
    }
    $items = json_decode((string) get_post_meta($post->ID, '_ehden365_items_json', true), true);
    if (!is_array($items)) {
        $items = array();
    }
    $suggested_reply = ehden365_order_intake_suggested_reply($customer_name, $reference);
    $order_state_labels = ehden365_order_intake_order_states();
    ?>
    <table class="widefat striped" style="margin-bottom:16px;">
      <tbody>
        <tr><th style="width:180px;">Reference</th><td><?php echo esc_html($reference); ?></td></tr>
        <tr><th>Customer</th><td><?php echo esc_html($customer_name); ?></td></tr>
        <tr><th>Channel</th><td><?php echo esc_html(ucfirst($channel)); ?></td></tr>
        <tr><th>Status</th><td><?php echo esc_html($order_state_labels[$order_state] ?? ucfirst($order_state ?: 'intent')); ?></td></tr>
        <tr><th>Inventory</th><td><?php echo esc_html(ucfirst($inventory_state ?: 'open')); ?></td></tr>
        <tr><th>Items</th><td><?php echo esc_html((string) $items_count); ?></td></tr>
        <tr><th>Total</th><td><?php echo esc_html('$' . number_format($grand_total, 2)); ?></td></tr>
        <tr><th>Savings</th><td><?php echo esc_html('$' . number_format($savings_total, 2)); ?></td></tr>
        <tr><th>Captured (GMT)</th><td><?php echo esc_html($created_at); ?></td></tr>
        <tr><th>Captured Via</th><td><?php echo esc_html($origin !== '' ? $origin : 'wall_intent'); ?></td></tr>
        <tr>
          <th>Source Page</th>
          <td>
            <?php if ($source_url !== ''): ?>
              <a href="<?php echo esc_url($source_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($source_url); ?></a>
            <?php endif; ?>
          </td>
        </tr>
        <tr>
          <th>Matched Products</th>
          <td>
            <?php
            if ($product_ids) {
                $product_links = array();
                foreach ($product_ids as $product_id) {
                    $product_id = (int) $product_id;
                    if ($product_id <= 0) {
                        continue;
                    }
                    $label = '#' . $product_id;
                    $edit_url = get_edit_post_link($product_id, '');
                    if ($edit_url) {
                        $product_links[] = '<a href="' . esc_url($edit_url) . '">' . esc_html($label) . '</a>';
                    } else {
                        $product_links[] = esc_html($label);
                    }
                }
                echo wp_kses_post(implode(', ', $product_links));
            }
            ?>
          </td>
        </tr>
      </tbody>
    </table>

    <h4 style="margin:16px 0 8px;">Message Summary</h4>
    <textarea readonly style="width:100%; min-height:180px;"><?php echo esc_textarea($summary); ?></textarea>

    <h4 style="margin:16px 0 8px;">Suggested Reply</h4>
    <textarea readonly style="width:100%; min-height:140px;"><?php echo esc_textarea($suggested_reply); ?></textarea>

    <?php if ($items): ?>
      <h4 style="margin:16px 0 8px;">Items</h4>
      <table class="widefat striped">
        <thead>
          <tr>
            <th>Image</th>
            <th>Size</th>
            <th>Framed</th>
            <th>Frame</th>
            <th>Bundle</th>
            <th>Unit Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?php echo esc_html((string) (($item['title'] ?? '') !== '' ? $item['title'] : ($item['code'] ?? ''))); ?></td>
              <td><?php echo esc_html((string) ($item['size_label'] ?? '')); ?></td>
              <td><?php echo esc_html(((string) ($item['framed'] ?? 'no')) === 'yes' ? 'Yes' : 'No'); ?></td>
              <td><?php echo esc_html((string) ($item['frame_color'] ?? '')); ?></td>
              <td><?php echo esc_html((string) ($item['bundle_index'] ?? 1) . '/' . (string) ($item['bundle_size'] ?? 1)); ?></td>
              <td><?php echo esc_html('$' . number_format((float) ($item['unit_total_price'] ?? 0), 2)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php
}

function ehden365_order_intake_suggested_reply($customer_name, $reference) {
    $customer_name = trim((string) $customer_name);
    $reference = trim((string) $reference);

    $greeting = $customer_name !== '' ? 'Dear ' . $customer_name . ',' : 'Hello,';
    $reference_line = $reference !== '' ? ' Your order reference is ' . $reference . '.' : '';

    return $greeting
        . "\n\n"
        . 'Thank you so much for your order and for choosing these moments from Ehden.'
        . ' It truly means a lot to me.' . $reference_line
        . ' I have received your selection and I will confirm the details and availability shortly.'
        . ' Please send me your delivery address so I can prepare the shipment.'
        . ' Delivery will be within 5 working days maximum.'
        . "\n\n"
        . 'With heartfelt thanks,'
        . "\n"
        . 'Ehden365';
}
