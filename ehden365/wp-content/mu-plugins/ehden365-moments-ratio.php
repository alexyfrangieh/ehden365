<?php
/**
 * Moments Shop custom gallery rendering + popup purchase flow.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_is_moments_shop_page() {
    return function_exists('is_page') && (is_page('moments-shop') || is_page('moments-grid-live'));
}

add_filter('body_class', function ($classes) {
    if (ehden365_is_moments_shop_page()) {
        $classes[] = 'ehden365-moments-page';
    }
    return $classes;
});

add_action('template_redirect', function () {
    if (!ehden365_is_moments_shop_page()) {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
}, 0);

add_action('after_setup_theme', function () {
    remove_theme_support('infinite-scroll');
}, 99);
add_filter('infinite_scroll_archive_supported', '__return_false', 99);
add_filter('infinite_scroll_enabled', '__return_false', 99);

function ehden365_render_moments_grid_html() {
    if (!function_exists('wc_get_products')) {
        return '';
    }

    $products = wc_get_products(array(
        'status'   => 'publish',
        'limit'    => -1,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'category' => array('moments-shop'),
        'return'   => 'objects',
    ));

    if (empty($products)) {
        return '<p>No products found.</p>';
    }

    $season_filter = isset($_GET['season']) ? sanitize_key((string) wp_unslash($_GET['season'])) : '';
    if (!in_array($season_filter, array('', 'winter', 'spring', 'summer', 'fall'), true)) {
        $season_filter = '';
    }

    $default_sort = ($season_filter !== '') ? 'chrono' : 'time';
    $sort_mode = isset($_GET['sort']) ? sanitize_key((string) wp_unslash($_GET['sort'])) : $default_sort;
    if (!in_array($sort_mode, array('random', 'time', 'colors', 'chrono'), true)) {
        $sort_mode = $default_sort;
    }

    $product_meta = array();
    foreach ($products as $p) {
        if (!$p instanceof WC_Product) {
            continue;
        }
        $pid = $p->get_id();
        $title = (string) $p->get_name();
        $record = array();
        $record_json = get_post_meta($pid, 'ehden365_record', true);
        if (is_string($record_json) && $record_json !== '') {
            $decoded = json_decode($record_json, true);
            if (is_array($decoded)) {
                $record = $decoded;
            }
        }

        $capture = '';
        if (!empty($record['capture_timestamp'])) {
            $capture = (string) $record['capture_timestamp'];
        }
        if ($capture === '') {
            $raw = get_post_meta($pid, 'ehden365_capture_timestamp', true);
            if (is_string($raw)) {
                $capture = $raw;
            }
        }

        $capture_ts = null;
        if ($capture !== '') {
            $ts = strtotime($capture);
            if ($ts !== false) {
                $capture_ts = (int) $ts;
            }
        }

        $month = $capture_ts ? (int) gmdate('n', $capture_ts) : 0;
        $season = '';
        if (in_array($month, array(12, 1, 2), true)) {
            $season = 'winter';
        } elseif (in_array($month, array(3, 4, 5), true)) {
            $season = 'spring';
        } elseif (in_array($month, array(6, 7, 8), true)) {
            $season = 'summer';
        } elseif (in_array($month, array(9, 10, 11), true)) {
            $season = 'fall';
        }

        $minutes = 99999;
        if ($capture !== '') {
            if (preg_match('/\s(\d{2}):(\d{2})/', $capture, $m)) {
                $minutes = ((int) $m[1] * 60) + (int) $m[2];
            } elseif (preg_match('/T(\d{2}):(\d{2})/', $capture, $m)) {
                $minutes = ((int) $m[1] * 60) + (int) $m[2];
            } elseif ($capture_ts) {
                $minutes = ((int) gmdate('H', $capture_ts) * 60) + (int) gmdate('i', $capture_ts);
            }
        }

        $q4 = '';
        if (isset($record['analysis']['quantized_avg']['4bit']) && $record['analysis']['quantized_avg']['4bit'] !== '') {
            $q4 = strtoupper((string) $record['analysis']['quantized_avg']['4bit']);
        }
        $q4_num = 999999;
        if ($q4 !== '') {
            if (ctype_xdigit($q4)) {
                $q4_num = hexdec($q4);
            } elseif (is_numeric($q4)) {
                $q4_num = (int) $q4;
            }
        }

        $product_meta[$pid] = array(
            'title' => $title,
            'season' => $season,
            'minutes' => (int) $minutes,
            'q4_num' => (int) $q4_num,
            'capture_ts' => $capture_ts ? (int) $capture_ts : 2147483647,
        );
    }

    if ($season_filter !== '') {
        $products = array_values(array_filter($products, function ($p) use ($product_meta, $season_filter) {
            if (!$p instanceof WC_Product) {
                return false;
            }
            $pid = $p->get_id();
            if (!isset($product_meta[$pid])) {
                return false;
            }
            return $product_meta[$pid]['season'] === $season_filter;
        }));
    }

    if ($sort_mode === 'random') {
        shuffle($products);
    } else {
        if ($sort_mode === 'colors') {
            usort($products, function ($a, $b) use ($product_meta) {
                if (!$a instanceof WC_Product || !$b instanceof WC_Product) {
                    return 0;
                }
                $ka = isset($product_meta[$a->get_id()]) ? $product_meta[$a->get_id()] : array('q4_num' => 999999, 'title' => (string) $a->get_name());
                $kb = isset($product_meta[$b->get_id()]) ? $product_meta[$b->get_id()] : array('q4_num' => 999999, 'title' => (string) $b->get_name());

                if ($ka['q4_num'] !== $kb['q4_num']) {
                    return ($ka['q4_num'] < $kb['q4_num']) ? -1 : 1;
                }

                return strnatcasecmp((string) $ka['title'], (string) $kb['title']);
            });
        } elseif ($sort_mode === 'time') {
            usort($products, function ($a, $b) use ($product_meta) {
                if (!$a instanceof WC_Product || !$b instanceof WC_Product) {
                    return 0;
                }
                $ka = isset($product_meta[$a->get_id()]) ? $product_meta[$a->get_id()] : array('minutes' => 99999, 'title' => (string) $a->get_name());
                $kb = isset($product_meta[$b->get_id()]) ? $product_meta[$b->get_id()] : array('minutes' => 99999, 'title' => (string) $b->get_name());

                if ($ka['minutes'] !== $kb['minutes']) {
                    return ($ka['minutes'] < $kb['minutes']) ? -1 : 1;
                }

                return strnatcasecmp((string) $ka['title'], (string) $kb['title']);
            });
        } else {
            usort($products, function ($a, $b) use ($product_meta) {
                if (!$a instanceof WC_Product || !$b instanceof WC_Product) {
                    return 0;
                }
                $ka = isset($product_meta[$a->get_id()]) ? $product_meta[$a->get_id()] : array('capture_ts' => 2147483647, 'title' => (string) $a->get_name());
                $kb = isset($product_meta[$b->get_id()]) ? $product_meta[$b->get_id()] : array('capture_ts' => 2147483647, 'title' => (string) $b->get_name());

                if ($ka['capture_ts'] !== $kb['capture_ts']) {
                    return ($ka['capture_ts'] < $kb['capture_ts']) ? -1 : 1;
                }

                return strnatcasecmp((string) $ka['title'], (string) $kb['title']);
            });
        }
    }


    $modal_data = array();

    $pricing_settings = function_exists('ehden365_art_engine_settings')
        ? ehden365_art_engine_settings()
        : array('base_a4_print' => 195, 'base_a4_frame' => 20);
    $base_print = isset($pricing_settings['base_a4_print']) ? (float) $pricing_settings['base_a4_print'] : 195.0;
    $base_frame = isset($pricing_settings['base_a4_frame']) ? (float) $pricing_settings['base_a4_frame'] : 20.0;

    ob_start();
    $moments_count = count($products);
    $random_url = esc_url(add_query_arg('sort', 'random'));
    $time_url = esc_url(add_query_arg('sort', 'time'));
    $colors_url = esc_url(add_query_arg('sort', 'colors'));
    $all_url = esc_url(remove_query_arg(array('season', 'sort')));
    $winter_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'winter')));
    $spring_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'spring')));
    $summer_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'summer')));
    $fall_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'fall')));
    echo '<div class="ehden365-controls-row">';
    echo '<div class="ehden365-sort-switch" role="navigation" aria-label="Gallery sort">';
    echo '<a class="ehden365-sort-link ' . ($sort_mode === 'random' ? 'is-active' : '') . '" href="' . $random_url . '">Random</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($sort_mode === 'time' ? 'is-active' : '') . '" href="' . $time_url . '">Time</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($sort_mode === 'colors' ? 'is-active' : '') . '" href="' . $colors_url . '">Colors</a>';
    echo '</div>';
    $wamda_label = ($moments_count >= 1 && $moments_count <= 10) ? 'Wamadat' : 'Wamda';
    echo '<div class="ehden365-controls-center" aria-live="polite">' . esc_html((string) $moments_count) . ' ' . $wamda_label . '</div>';
    echo '<div class="ehden365-season-switch" role="navigation" aria-label="Season filter">';
    echo '<a class="ehden365-sort-link ' . ($season_filter === 'winter' ? 'is-active' : '') . '" href="' . $winter_url . '">Winter</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($season_filter === 'spring' ? 'is-active' : '') . '" href="' . $spring_url . '">Spring</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($season_filter === 'summer' ? 'is-active' : '') . '" href="' . $summer_url . '">Summer</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($season_filter === 'fall' ? 'is-active' : '') . '" href="' . $fall_url . '">Fall</a>';
    echo '<span class="ehden365-sort-sep">|</span>';
    echo '<a class="ehden365-sort-link ' . ($season_filter === '' ? 'is-active' : '') . '" href="' . $all_url . '">All</a>';
    echo '</div>';
    echo '</div>';
    echo '<div class="ehden365-gallery-grid">';

    foreach ($products as $product) {
        if (!$product instanceof WC_Product) {
            continue;
        }

        $pid = $product->get_id();
        $image_id = $product->get_image_id();

        $thumb_html = wp_get_attachment_image($image_id, 'medium_large', false, array(
            'class' => 'ehden365-thumb',
            'loading' => 'lazy',
            'decoding' => 'async',
            'sizes' => '(max-width: 760px) 44vw, (max-width: 1160px) 220px, 250px',
        ));

        $image_thumb = wp_get_attachment_image_url($image_id, 'medium');
        if (!$image_thumb) {
            $image_thumb = wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail');
        }
        if (!$image_thumb) {
            $image_thumb = wp_get_attachment_image_url($image_id, 'thumbnail');
        }

        $image_large = wp_get_attachment_image_url($image_id, 'full');
        if (!$image_large) {
            $image_large = wp_get_attachment_image_url($image_id, 'large');
        }

        $variations = array();
        if ($product->is_type('variable')) {
            foreach ($product->get_available_variations() as $variation) {
                if (empty($variation['variation_id']) || empty($variation['attributes'])) {
                    continue;
                }
                $variations[] = array(
                    'variation_id' => (int) $variation['variation_id'],
                    'attributes' => $variation['attributes'],
                    'display_price' => isset($variation['display_price']) ? (float) $variation['display_price'] : 0,
                );
            }
        }

        $product_name = $product->get_name();
        $popup_title = $product_name;
        if (preg_match('/N(\d+)/i', $product_name, $m)) {
            $popup_title = $m[1];
        }

        $weather = array();
        $quantization = array();
        $record_json = get_post_meta($pid, 'ehden365_record', true);
        if (is_string($record_json) && $record_json !== '') {
            $record = json_decode($record_json, true);
            if (is_array($record)) {
                if (isset($record['weather']) && is_array($record['weather'])) {
                    $weather = $record['weather'];
                } elseif (isset($record['context']['weather']) && is_array($record['context']['weather'])) {
                    $weather = $record['context']['weather'];
                }
                if (isset($record['analysis']['quantized_avg']) && is_array($record['analysis']['quantized_avg'])) {
                    $quantization = $record['analysis']['quantized_avg'];
                }
            }
        }

        if (empty($weather)) {
            $weather = array(
                'weather_code' => get_post_meta($pid, 'ehden365_weather_code', true),
                'temperature_c' => get_post_meta($pid, 'ehden365_temp_c', true),
                'humidity_percent' => get_post_meta($pid, 'ehden365_humidity_percent', true),
                'precipitation_mm' => get_post_meta($pid, 'ehden365_precipitation_mm', true),
            );
        }

        $modal_data[$pid] = array(
            'product_id' => $pid,
            'title' => $popup_title,
            'thumb' => $image_thumb ? $image_thumb : ($image_large ? $image_large : ''),
            'image' => $image_large ? $image_large : '',
            'url' => get_permalink($pid),
            'base_price' => (float) max(0, round($base_print)),
            'base_print' => (float) $base_print,
            'base_frame' => (float) $base_frame,
            'weather' => is_array($weather) ? $weather : array(),
            'quantization' => is_array($quantization) ? $quantization : array(),
            'variations' => $variations,
        );

        echo '<article class="ehden365-card" data-product-id="' . esc_attr((string) $pid) . '">';
        echo '  <div class="ehden365-thumb-wrap">';
        echo '    <label class="ehden365-pick-wrap" title="Select this Wamda">';
        echo '      <input type="checkbox" class="ehden365-pick" data-product-id="' . esc_attr((string) $pid) . '" />';
        echo '      <span class="ehden365-pick-box"></span>';
        echo '    </label>';
        echo '    <a href="#" class="ehden365-open-modal" data-product-id="' . esc_attr((string) $pid) . '">';
        echo        $thumb_html;
        echo '    </a>';
        echo '  </div>';
        echo '</article>';
    }

    echo '</div>';
    echo '<script id="ehden365-gallery-data" type="application/json">' . wp_json_encode($modal_data) . '</script>';

    echo '<div id="ehden365-moment-modal" class="ehden365-modal" aria-hidden="true">';
    echo '  <div class="ehden365-modal__backdrop" data-close="1"></div>';
    echo '  <div class="ehden365-modal__panel" role="dialog" aria-modal="true" aria-label="Wamda options">';
    echo '    <button type="button" class="ehden365-modal__close" data-close="1">&times;</button>';
    echo '    <div class="ehden365-modal__media"><img id="ehden365-modal-image" src="" alt="Wamda preview" /></div>';
    echo '    <div class="ehden365-modal__controls">';
    echo '      <div id="ehden365-modal-title" class="ehden365-modal__title"></div>';
    echo '      <div class="ehden365-modal__row">';
    echo '        <label>Size<select id="ehden365-opt-size"></select></label>';
    echo '        <label>Quantity<select id="ehden365-opt-qty"></select></label>';
    echo '      </div>';
    echo '      <div class="ehden365-modal__row ehden365-modal__row--secondary">';
    echo '        <label>Framed<select id="ehden365-opt-framed"></select></label>';
    echo '        <label id="ehden365-frame-color-wrap" class="ehden365-frame-color-wrap">Frame Color<select id="ehden365-opt-frame-color"></select></label>';
    echo '      </div>';
    echo '      <div id="ehden365-modal-price" class="ehden365-modal__price"></div>';
    echo '      <div class="ehden365-modal__actions">';
    echo '        <button type="button" id="ehden365-modal-buy" class="button">Buy</button>';
    echo '        <button type="button" id="ehden365-modal-share" class="button">Share</button>';
    echo '      </div>';
    echo '      <div id="ehden365-modal-meta" class="ehden365-modal__meta" hidden></div>';
    echo '      <div id="ehden365-share-menu" class="ehden365-share-menu" hidden></div>';
    echo '      <section id="ehden365-along-with" class="ehden365-along-with" hidden>';
    echo '        <div class="ehden365-along-with__title">Along with</div>';
    echo '        <table class="ehden365-along-with__table" aria-label="Along with thumbnails">';
    echo '          <tr><td id="ehden365-along-current"></td></tr>';
    echo '          <tr><td id="ehden365-along-selected"></td></tr>';
    echo '        </table>';
    echo '      </section>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
    echo ehden365_render_pricing_section_html();

    return ob_get_clean();
}

function ehden365_moments_compute_price_for_matrix($size, $quantity, $framed) {
    $settings = function_exists('ehden365_art_engine_settings')
        ? ehden365_art_engine_settings()
        : array('base_a4_print' => 195, 'base_a4_frame' => 20);

    $print_size_multiplier = array(
        'a4' => 1.0,
        'a3' => 1.25,
        'a2' => 1.5,
    );
    $frame_size_multiplier = array(
        'a4' => 1.0,
        'a3' => 1.5,
        'a2' => 2.0,
    );
    $quantity_multiplier = array(
        '1' => 1.0,
        '2' => 1.6,
        '3' => 2.1,
        '4' => 2.23,
    );

    if (!isset($print_size_multiplier[$size], $frame_size_multiplier[$size], $quantity_multiplier[(string) $quantity])) {
        return 0;
    }

    $base_a4_print = (float) $settings['base_a4_print'];
    $base_a4_frame = (float) $settings['base_a4_frame'];

    $print_component = $base_a4_print * $print_size_multiplier[$size] * $quantity_multiplier[(string) $quantity];
    $frame_component = 0.0;
    if ($framed === 'yes') {
        $qty_for_frame = ((int) $quantity === 4) ? 3.6 : (float) $quantity;
        $frame_component = $base_a4_frame * $frame_size_multiplier[$size] * $qty_for_frame;
    }

    $final = $print_component + $frame_component;
    if ($size === 'a2' && (string) $quantity === '4' && $framed === 'yes') {
        $final = 825;
    }

    return (int) round(max(0, $final));
}

function ehden365_render_pricing_matrix_table($framed) {
    $sizes = array('a4' => '25x35cm', 'a3' => '35x50cm', 'a2' => '50x70cm');
    $quantities = array('1', '2', '3', '4');

    $label = ($framed === 'yes') ? 'Framed' : 'Print Only';
    $html = '<h3 class="ehden365-pricing-subtitle">' . esc_html($label) . '</h3>';
    $html .= '<div class="ehden365-pricing-table-wrap"><table class="ehden365-pricing-table"><thead><tr><th>Size \\ Qty</th>';
    foreach ($quantities as $qty) {
        $html .= '<th>' . esc_html($qty) . '</th>';
    }
    $html .= '</tr></thead><tbody>';

    foreach ($sizes as $size_key => $size_label) {
        $html .= '<tr><th>' . esc_html($size_label) . '</th>';
        foreach ($quantities as $qty) {
            $price = ehden365_moments_compute_price_for_matrix($size_key, $qty, $framed);
            $html .= '<td>' . wp_kses_post(wc_price($price)) . '</td>';
        }
        $html .= '</tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}

function ehden365_render_pricing_section_html() {
    $html = '<section class="ehden365-pricing-section" id="pricing">';
    $html .= '<h2 class="ehden365-pricing-title">Pricing</h2>';
    $html .= ehden365_render_pricing_matrix_table('no');
    $html .= ehden365_render_pricing_matrix_table('yes');
    $html .= '</section>';
    return $html;
}

function ehden365_moments_frame_color_labels() {
    return array(
        'wood' => 'Wood',
        'black' => 'Black',
        'brown' => 'Brown',
    );
}

add_shortcode('ehden365_moments_grid', function () {
    return ehden365_render_moments_grid_html();
});

add_filter('pre_do_shortcode_tag', function ($return, $tag) {
    if (!ehden365_is_moments_shop_page()) {
        return $return;
    }
    if ($tag !== 'products') {
        return $return;
    }
    return ehden365_render_moments_grid_html();
}, 10, 2);

add_filter('the_content', function ($content) {
    if (!function_exists('is_page') || !is_page('moments-grid-live')) {
        return $content;
    }
    if (!in_the_loop() || !is_main_query()) {
        return $content;
    }
    // Deprecated: header animation moved to the wall first-load splash.
    $enabled = (bool) apply_filters('ehden365_moments_header_animation_enabled', false);
    if (!$enabled) {
        return $content;
    }
    $header_copy = do_shortcode('[ehden365_animation_studio]');
    return $header_copy !== '' ? ('<div class="ehden365-moments-header-copy">' . $header_copy . '</div>' . $content) : $content;
}, 12);

add_filter('woocommerce_add_cart_item_data', function ($cart_item_data, $product_id, $variation_id) {
    if (!function_exists('has_term') || !has_term('moments-shop', 'product_cat', $product_id)) {
        return $cart_item_data;
    }

    $framed = '';
    if (isset($_POST['variation']) && is_array($_POST['variation']) && isset($_POST['variation']['attribute_pa_framed'])) {
        $framed = sanitize_key(wp_unslash($_POST['variation']['attribute_pa_framed']));
    } elseif (isset($_POST['attribute_pa_framed'])) {
        $framed = sanitize_key(wp_unslash($_POST['attribute_pa_framed']));
    }

    if ($framed !== 'yes') {
        return $cart_item_data;
    }

    if (!isset($_POST['ehden365_frame_color'])) {
        return $cart_item_data;
    }

    $color = sanitize_key(wp_unslash($_POST['ehden365_frame_color']));
    $labels = ehden365_moments_frame_color_labels();
    if (!isset($labels[$color])) {
        return $cart_item_data;
    }

    $cart_item_data['ehden365_frame_color'] = $color;

    return $cart_item_data;
}, 30, 3);

add_filter('woocommerce_get_item_data', function ($item_data, $cart_item) {
    if (empty($cart_item['ehden365_frame_color'])) {
        return $item_data;
    }

    $labels = ehden365_moments_frame_color_labels();
    $color = (string) $cart_item['ehden365_frame_color'];
    if (!isset($labels[$color])) {
        return $item_data;
    }

    $item_data[] = array(
        'key' => 'Frame Color',
        'value' => $labels[$color],
    );

    return $item_data;
}, 30, 2);

add_action('woocommerce_checkout_create_order_line_item', function ($item, $cart_item_key, $values, $order) {
    if (empty($values['ehden365_frame_color'])) {
        return;
    }

    $labels = ehden365_moments_frame_color_labels();
    $color = (string) $values['ehden365_frame_color'];
    if (!isset($labels[$color])) {
        return;
    }

    $item->add_meta_data('Frame Color', $labels[$color], true);
}, 30, 4);

add_action('wp_enqueue_scripts', function () {
    if (!ehden365_is_moments_shop_page()) {
        return;
    }

    $css = <<<'CSS'
.ehden365-moments-page .entry-content > h1:first-child { display:none !important; }
.ehden365-moments-page .entry-content p { line-height:1.42 !important; max-width:76ch; margin:0 auto .72rem auto !important; }
.ehden365-moments-page .entry-content > .ehden365-moments-header-copy:first-child { margin:0 0 1rem !important; }
.ehden365-moments-header-copy .ehden365-animation-studio { width:100% !important; max-width:none !important; }
.ehden365-moments-header-copy .ehden365-animation-stage { width:100% !important; max-width:100% !important; }
.ehden365-moments-header-copy .ehden365-animation-studio > h2,
.ehden365-moments-header-copy .ehden365-animation-studio > p,
.ehden365-moments-header-copy .ehden365-animation-controls,
.ehden365-moments-header-copy .ehden365-transition-picker,
.ehden365-moments-header-copy .ehden365-animation-scrub,
.ehden365-moments-header-copy .ehden365-animation-caption { display:none !important; }

.ehden365-controls-row {
  display:grid;
  grid-template-columns:1fr auto 1fr;
  align-items:center;
  gap:12px;
  margin:.2rem auto .65rem;
  width:min(1042px, 100%);
  max-width:100%;
  font-size:14px;
  line-height:1.3;
  padding-bottom:4px;
  border-bottom:1px solid #d8d8d8;
}
.ehden365-sort-switch { text-align:left; }
.ehden365-controls-center { text-align:center; font-weight:600; letter-spacing:.01em; color:#333; white-space:nowrap; }
.ehden365-season-switch { text-align:right; }
.ehden365-sort-link { color:#444; text-decoration:none; }
.ehden365-sort-link:hover { text-decoration:underline; }
.ehden365-sort-link.is-active { font-weight:700; text-decoration:underline; }
.ehden365-sort-sep { color:#777; margin:0 .28rem; }
.ehden365-moments-page .entry-content .ehden365-gallery-grid {
  --ehden-thumb-w: 250px;
  --ehden-thumb-h: 183px;
  margin-top:1.2rem !important;
  padding-top:1rem !important;
  border-top:1px solid #d3d3d3 !important;
  display:grid !important;
  grid-template-columns:repeat(4,var(--ehden-thumb-w)) !important;
  grid-auto-rows:auto !important;
  justify-content:center !important;
  align-items:start !important;
  row-gap:14px !important;
  column-gap:14px !important;
  width:100% !important;
}

.ehden365-moments-page .entry-content .ehden365-gallery-grid,
.ehden365-moments-page .entry-content .ehden365-gallery-grid * {
  box-sizing:border-box !important;
}

.ehden365-moments-page .entry-content .ehden365-card {
  margin:0 !important;
  padding:0 !important;
  width:var(--ehden-thumb-w) !important;
  min-height:0 !important;
  max-height:none !important;
  height:auto !important;
  overflow:visible !important;
  align-self:start !important;
  justify-self:center !important;
}

.ehden365-moments-page .entry-content .ehden365-thumb-wrap {
  position:relative !important;
  display:block !important;
  width:var(--ehden-thumb-w) !important;
  line-height:0 !important;
  min-height:0 !important;
  max-height:none !important;
  height:auto !important;
  overflow:visible !important;
}

.ehden365-moments-page .entry-content .ehden365-open-modal,
.ehden365-moments-page .entry-content .ehden365-open-modal:hover,
.ehden365-moments-page .entry-content .ehden365-open-modal:focus {
  all:initial !important;
  display:inline-block !important;
  width:var(--ehden-thumb-w) !important;
  line-height:0 !important;
  cursor:pointer !important;
  min-height:0 !important;
  max-height:none !important;
  height:auto !important;
  overflow:visible !important;
  border:0 !important;
  padding:0 !important;
  margin:0 !important;
  text-decoration:none !important;
  vertical-align:top !important;
}

.ehden365-moments-page .entry-content .ehden365-thumb {
  width:var(--ehden-thumb-w) !important;
  max-width:var(--ehden-thumb-w) !important;
  min-width:var(--ehden-thumb-w) !important;
  height:var(--ehden-thumb-h) !important;
  min-height:var(--ehden-thumb-h) !important;
  max-height:var(--ehden-thumb-h) !important;
  display:block !important;
  object-fit:cover !important;
  object-position:center center !important;
  aspect-ratio:250 / 183 !important;
  border:4px solid #000 !important;
  background:transparent !important;
  padding:0 !important;
  margin:0 !important;
}

.ehden365-moments-page .entry-content .ehden365-pick-wrap { position:absolute; bottom:4px; right:4px; z-index:5; display:inline-flex; width:14px; height:14px; cursor:pointer; }
.ehden365-moments-page .entry-content .ehden365-pick { position:absolute; opacity:0; inset:0; margin:0; cursor:pointer; }
.ehden365-moments-page .entry-content .ehden365-pick-box { width:14px; height:14px; border:1px solid #111; background:rgba(255,255,255,.95); position:relative; }
.ehden365-moments-page .entry-content .ehden365-pick:checked + .ehden365-pick-box { background:#111; }
.ehden365-moments-page .entry-content .ehden365-pick:checked + .ehden365-pick-box::after { content:""; position:absolute; width:4px; height:8px; border:solid #fff; border-width:0 1px 1px 0; transform:rotate(45deg); top:1px; left:4px; }

@media (max-width:1160px){
  .ehden365-controls-row { width:min(688px, 100%); }
  .ehden365-moments-page .entry-content .ehden365-gallery-grid{ --ehden-thumb-w: 220px; --ehden-thumb-h: 161px; grid-template-columns:repeat(3,var(--ehden-thumb-w)) !important; }
}
@media (max-width:760px){
  .ehden365-controls-row { width:min(calc(88vw + 8px), 100%); grid-template-columns:1fr; gap:4px; }
  .ehden365-controls-center { text-align:left; }
  .ehden365-season-switch { text-align:left; }
  .ehden365-moments-page .entry-content .ehden365-gallery-grid{ --ehden-thumb-w: 44vw; --ehden-thumb-h: 32.2vw; grid-template-columns:repeat(2,var(--ehden-thumb-w)) !important; column-gap:8px !important; row-gap:10px !important; }
}

.ehden365-modal { position:fixed; inset:0; display:none; z-index:9999; }
.ehden365-modal.is-open { display:block; }
.ehden365-modal__backdrop { position:absolute; inset:0; background:rgba(0,0,0,.72); }
.ehden365-modal__panel { position:relative; z-index:2; width:min(1700px,98vw); height:min(96vh,1200px); margin:2vh auto; background:#fff; padding:8px; display:grid; grid-template-columns:minmax(0,1fr) minmax(240px,340px); gap:8px; align-items:stretch; }
.ehden365-modal__close { position:absolute; top:2px; right:6px; font-size:26px; border:0; background:transparent; cursor:pointer; line-height:1; z-index:3; }
.ehden365-modal__media { min-height:0; height:100%; display:flex; align-items:center; justify-content:center; border:2px solid #000; background:#000; }
.ehden365-modal__media img { width:100%; height:100%; max-height:none; object-fit:contain; border:0; background:#000; }
.ehden365-modal__controls { min-width:0; font-size:12px; line-height:1.25; }
.ehden365-modal__title { font-size:18px; font-weight:700; margin:0 0 6px; line-height:1.1; }
.ehden365-modal__controls label { display:block; margin-bottom:6px; font-weight:600; font-size:12px; }
.ehden365-modal__row { display:grid; grid-template-columns:1fr 1fr; gap:6px; margin-bottom:2px; }
.ehden365-modal__row label { margin-bottom:6px; }
.ehden365-modal__controls select { width:100%; margin-top:2px; min-height:28px; font-size:12px; padding:2px 6px; color:#111; background:#fff; border:1px solid #bdbdbd; }
.ehden365-modal__controls option { color:#111; background:#fff; }
.ehden365-modal__price { margin:6px 0; font-size:14px; font-weight:700; }
.ehden365-modal__actions { display:flex; gap:4px; margin-bottom:6px; }
.ehden365-modal__actions .button,
.ehden365-share-list .button { min-height:24px; padding:3px 6px; font-size:11px; line-height:1.2; min-width:0; text-align:center; }
.ehden365-modal__meta { border:1px solid #e3e3e3; background:#fafafa; padding:6px 7px; margin:0 0 6px; font-size:11px; line-height:1.3; }
.ehden365-modal__meta-row { display:flex; flex-wrap:wrap; gap:8px 12px; margin:0 0 4px; }
.ehden365-modal__meta-row:last-child { margin-bottom:0; }
.ehden365-modal__meta-key { color:#666; margin-right:4px; }
.ehden365-weather-chip { display:inline-flex; align-items:center; gap:5px; font-weight:600; }
.ehden365-weather-icon { width:18px; height:18px; display:inline-flex; align-items:center; justify-content:center; font-size:16px; line-height:1; }
.ehden365-share-menu { border:1px solid #ddd; padding:6px; }
.ehden365-share-menu__title { font-size:10px; color:#555; margin-bottom:4px; text-transform:uppercase; letter-spacing:.04em; }
.ehden365-share-list { display:flex; flex-wrap:wrap; gap:4px; }
.ehden365-modal__row--secondary { margin-bottom:4px; }
.ehden365-frame-color-wrap { visibility:hidden; pointer-events:none; }
.ehden365-along-with { margin-top:6px; padding-top:6px; border-top:1px solid #ddd; }
.ehden365-along-with__title { font-size:13px; font-weight:700; color:#222; margin-bottom:6px; text-transform:uppercase; letter-spacing:.04em; }
.ehden365-along-with__table { width:100%; border-collapse:collapse; }
.ehden365-along-with__table td { padding:3px 0; text-align:center; }
.ehden365-along-with__table tr + tr td { padding-top:8px; border-top:1px dotted #ddd; }
.ehden365-along-with__thumbs { display:grid; grid-template-columns:1fr; gap:8px; justify-items:center; }
.ehden365-along-with__thumb { display:block; width:auto; height:auto; max-width:min(300px,100%); max-height:220px; object-fit:contain; border:1px solid #bbb; background:#fff; }

.ehden365-pricing-section { margin-top:1.8rem; padding-top:1rem; border-top:1px solid #d3d3d3; }
.ehden365-pricing-title { margin:0 0 .8rem; font-size:28px; line-height:1.15; }
.ehden365-pricing-subtitle { margin:1rem 0 .45rem; font-size:18px; line-height:1.2; }
.ehden365-pricing-table-wrap { overflow-x:auto; margin-bottom:1rem; }
.ehden365-pricing-table { border-collapse:collapse; width:100%; max-width:760px; }
.ehden365-pricing-table th, .ehden365-pricing-table td { border:1px solid #cfcfcf; padding:8px 10px; text-align:center; }
.ehden365-pricing-table thead th { background:#f5f5f5; font-weight:700; }
.ehden365-pricing-table tbody th { background:#fafafa; text-align:left; white-space:nowrap; }

@media (max-width:760px){
  .ehden365-modal__panel { grid-template-columns:1fr; width:98vw; height:auto; max-height:96vh; padding:6px; margin:1vh auto; gap:6px; }
  .ehden365-modal__media { max-height:72vh; }
  .ehden365-modal__media img { height:auto; max-height:72vh; }
  .ehden365-modal__row { grid-template-columns:1fr; gap:0; }
}
CSS;

    wp_register_style('ehden365-moments-inline-style', false, array(), null);
    wp_enqueue_style('ehden365-moments-inline-style');
    wp_add_inline_style('ehden365-moments-inline-style', $css);

    $js = <<<'JS'
(function(){
  var dataEl = document.getElementById('ehden365-gallery-data');
  if (!dataEl) return;
  var products = {};
  try { products = JSON.parse(dataEl.textContent || '{}'); } catch(e) {}

  var modal = document.getElementById('ehden365-moment-modal');
  var imgEl = document.getElementById('ehden365-modal-image');
  var titleEl = document.getElementById('ehden365-modal-title');
  var sizeEl = document.getElementById('ehden365-opt-size');
  var qtyEl = document.getElementById('ehden365-opt-qty');
  var framedEl = document.getElementById('ehden365-opt-framed');
  var frameColorWrapEl = document.getElementById('ehden365-frame-color-wrap');
  var frameColorEl = document.getElementById('ehden365-opt-frame-color');
  var priceEl = document.getElementById('ehden365-modal-price');
  var buyEl = document.getElementById('ehden365-modal-buy');
  var shareEl = document.getElementById('ehden365-modal-share');
  var shareDetailsEl = document.getElementById('ehden365-share-dropup');
  var shareMenuEl = document.getElementById('ehden365-share-menu');
  var metaEl = document.getElementById('ehden365-modal-meta');
  var alongWithEl = document.getElementById('ehden365-along-with');
  var alongCurrentEl = document.getElementById('ehden365-along-current');
  var alongSelectedEl = document.getElementById('ehden365-along-selected');
  var panelEl = modal ? modal.querySelector('.ehden365-modal__panel') : null;
  var mediaEl = modal ? modal.querySelector('.ehden365-modal__media') : null;
  var controlsEl = modal ? modal.querySelector('.ehden365-modal__controls') : null;
  var curationEl = document.getElementById('ehden365-curation-actions');
  if (!modal || !imgEl || !titleEl || !sizeEl || !qtyEl || !framedEl || !priceEl || !buyEl || !shareMenuEl) return;

  var current = null;
  var modalMode = 'default';
  var activeSharePlatforms = ['whatsapp','facebook'];
  var frameColorLabels = { wood:'Wood', black:'Black', brown:'Brown' };
  var frameColorOrder = ['wood', 'black', 'brown'];
  var defaultSizeValues = ['a4'];
  var defaultQtyValues = ['1'];
  var defaultFramedValues = ['no'];
  function uniqueAttrValues(variations, key){ var s = new Set(); variations.forEach(function(v){ if(v&&v.attributes&&v.attributes[key]) s.add(v.attributes[key]); }); return Array.from(s); }
  function fillSelect(el, values, labels, defaultValue){ if(!el) return; el.innerHTML=''; values.forEach(function(v){ var o=document.createElement('option'); var key=String(v||'').trim(); o.value=key; o.textContent=(labels&&labels[key])?labels[key]:(key||'n/a'); el.appendChild(o); }); if(defaultValue && values.indexOf(defaultValue)!==-1){ el.value=defaultValue; } }
  function orderedFramedValues(values){ var out=[]; if(values.indexOf('no')!==-1) out.push('no'); if(values.indexOf('yes')!==-1) out.push('yes'); values.forEach(function(v){ if(out.indexOf(v)===-1) out.push(v); }); return out; }
  function syncFrameColorVisibility(){ if(!frameColorWrapEl || !frameColorEl) return; var framed = framedEl.value === 'yes'; frameColorWrapEl.style.visibility = framed ? 'visible' : 'hidden'; frameColorWrapEl.style.pointerEvents = framed ? 'auto' : 'none'; if(!framed){ frameColorEl.value = ''; return; } if(!frameColorEl.value){ frameColorEl.value = 'wood'; } }
  function findVariation(prod){ if(!prod||!Array.isArray(prod.variations)) return null; return prod.variations.find(function(v){ var a=v.attributes||{}; return a.attribute_pa_size===sizeEl.value && a.attribute_pa_quantity===qtyEl.value && a.attribute_pa_framed===framedEl.value; }) || null; }
  function updatePrice(){ if(!current) return; if(!Array.isArray(current.variations) || !current.variations.length){ var base=Number(current.base_price||0); priceEl.textContent=base>0?('$'+base.toFixed(2)):'Unavailable'; buyEl.disabled=false; buyEl.dataset.variationId=''; return; } var vr=findVariation(current); if(!vr){ priceEl.textContent='Unavailable combination'; buyEl.disabled=true; buyEl.dataset.variationId=''; return; } priceEl.textContent='$'+Number(vr.display_price||0).toFixed(2); buyEl.disabled=false; buyEl.dataset.variationId=String(vr.variation_id); }
  function getCheckedProductIds(){ var ids=[]; document.querySelectorAll('.ehden365-pick:checked').forEach(function(cb){ var pid = cb.getAttribute('data-product-id'); if(pid) ids.push(String(pid)); }); return ids; }
  function syncPanelSize(){
    if(!panelEl || !mediaEl) return;
    if(window.matchMedia('(max-width:760px)').matches){
      panelEl.style.width = '';
      panelEl.style.height = '';
      panelEl.style.maxHeight = '';
      mediaEl.style.height = '';
      return;
    }
    if(document.body && document.body.classList && document.body.classList.contains('ehden365-wall-page')){
      var styleW = window.getComputedStyle(panelEl);
      var gapW = parseFloat(styleW.columnGap || styleW.gap || '0') || 0;
      var padXW = (parseFloat(styleW.paddingLeft || '0') || 0) + (parseFloat(styleW.paddingRight || '0') || 0);
      var padYW = (parseFloat(styleW.paddingTop || '0') || 0) + (parseFloat(styleW.paddingBottom || '0') || 0);
      var maxPanelW = Math.floor(window.innerWidth * 0.98);
      var maxPanelH = Math.floor(window.innerHeight * 0.94);
      var maxMediaW = Math.max(260, maxPanelW - padXW);
      var maxMediaH = Math.max(220, maxPanelH - padYW);
      var ratioW = 3 / 2;
      if(imgEl && imgEl.naturalWidth > 0 && imgEl.naturalHeight > 0){
        ratioW = imgEl.naturalWidth / imgEl.naturalHeight;
      }
      var mediaW = Math.min(maxMediaW, Math.floor(maxMediaH * ratioW));
      if(!(mediaW > 0)){ mediaW = maxMediaW; }
      var mediaH = Math.floor(mediaW / ratioW);
      mediaEl.style.height = mediaH + 'px';
      panelEl.style.width = (mediaW + padXW) + 'px';
      panelEl.style.height = (mediaH + padYW) + 'px';
      panelEl.style.maxHeight = 'none';
      return;
    }
    panelEl.style.maxHeight = 'none';
    panelEl.style.width = '';
    panelEl.style.height = '';
    var style = window.getComputedStyle(panelEl);
    var gap = parseFloat(style.columnGap || style.gap || '0') || 0;
    var padX = (parseFloat(style.paddingLeft || '0') || 0) + (parseFloat(style.paddingRight || '0') || 0);
    var controlsWidth = controlsEl ? Math.ceil(controlsEl.getBoundingClientRect().width) : 260;
    var maxWidth = Math.min(1700, Math.floor(window.innerWidth * 0.98));
    var maxMediaWidth = Math.max(280, Math.floor(window.innerHeight * 0.94));
    var targetWidth = Math.min(maxWidth, maxMediaWidth + controlsWidth + gap + padX);
    panelEl.style.width = targetWidth + 'px';
    var mediaWidth = Math.floor(mediaEl.getBoundingClientRect().width);
    if(mediaWidth > 0){ panelEl.style.height = mediaWidth + 'px'; }
  }
  function renderThumbList(target, items){ if(!target) return; target.innerHTML=''; if(!items.length){ return; } var row=document.createElement('div'); row.className='ehden365-along-with__thumbs'; items.forEach(function(item){ if(!item || !item.src) return; var img=document.createElement('img'); img.className='ehden365-along-with__thumb'; img.src=item.src; img.alt=item.title || ''; img.loading='lazy'; img.decoding='async'; row.appendChild(img); }); if(!row.children.length){ return; } target.appendChild(row); }
  function renderAlongWith(){ if(!alongWithEl || !alongCurrentEl || !alongSelectedEl || !current) return; var currentThumb = current.thumb || current.image || ''; var currentItems = currentThumb ? [{ src: currentThumb, title: current.title || 'Open' }] : []; var selectedItems = []; getCheckedProductIds().forEach(function(pid){ if(String(pid) === String(current.product_id)) return; var p = products[String(pid)] || products[pid]; if(!p) return; var src = p.thumb || p.image || ''; if(!src) return; selectedItems.push({ src: src, title: p.title || '' }); }); renderThumbList(alongCurrentEl, currentItems); renderThumbList(alongSelectedEl, selectedItems); alongWithEl.hidden = !(currentItems.length || selectedItems.length); }
  function fmtNum(v, unit){
    if(v === undefined || v === null || v === '') return 'n/a';
    var n = Number(v);
    if (isNaN(n)) return String(v);
    return (Math.round(n * 10) / 10).toString() + (unit || '');
  }
  function weatherIconInfo(code){
    var c = parseInt(code, 10);
    if (isNaN(c)) return { glyph: '◌', label: 'Unknown' };
    if (c === 0) return { glyph: '☀', label: 'Clear sky' };
    if (c === 1 || c === 2) return { glyph: '⛅', label: 'Partly cloudy' };
    if (c === 3) return { glyph: '☁', label: 'Overcast' };
    if (c === 45 || c === 48) return { glyph: '〰', label: 'Fog' };
    if (c === 51 || c === 53 || c === 55 || c === 56 || c === 57) return { glyph: '🌦', label: 'Drizzle' };
    if (c === 61 || c === 63 || c === 65 || c === 80 || c === 81 || c === 82) return { glyph: '🌧', label: 'Rain' };
    if (c === 66 || c === 67) return { glyph: '🌨', label: 'Freezing rain' };
    if (c === 71 || c === 73 || c === 75 || c === 77 || c === 85 || c === 86) return { glyph: '❄', label: 'Snow' };
    if (c === 95 || c === 96 || c === 99) return { glyph: '⛈', label: 'Thunderstorm' };
    return { glyph: '☁', label: 'Cloudy' };
  }
  function parseCaptureDate(raw){
    if(!raw) return null;
    var s = String(raw).trim();
    if(!s) return null;
    if(/^\d{4}:\d{2}:\d{2}/.test(s)){
      s = s.replace(/^(\d{4}):(\d{2}):(\d{2})/, '$1-$2-$3');
    }
    if(/([+-]\d{2})$/.test(s)){
      s = s + ':00';
    }
    var d = new Date(s);
    if(isNaN(d.getTime())) return null;
    return d;
  }
  function formatCaptureDate(raw){
    var d = parseCaptureDate(raw);
    if(!d) return '';
    return d.toLocaleDateString(undefined, { month: 'long' });
  }
  function formatCaptureTime(raw){
    var d = parseCaptureDate(raw);
    if(!d) return '';
    return d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit', hour12: true }).replace(/\s/g,'').toLowerCase();
  }
  function formatTemp(v){
    var n = Number(v);
    if (isNaN(n)) return '';
    return Math.round(n) + 'C';
  }
  function renderMeta(){
    if(!metaEl || !current) return;
    var w = current.weather || {};
    var hasWeather = Object.keys(w).length > 0;
    var captureRaw = current.capture_timestamp || current.capture || '';
    var captureDate = formatCaptureDate(captureRaw);
    var captureTime = formatCaptureTime(captureRaw);
    if(!hasWeather && !captureDate && !captureTime){
      metaEl.hidden = true;
      metaEl.innerHTML = '';
      return;
    }
    var parts = [];
    if(captureDate) parts.push(captureDate);
    if(captureTime) parts.push(captureTime);
    if(hasWeather){
      var wx = weatherIconInfo(w.weather_code);
      if(wx.label) parts.push(wx.label.toLowerCase());
      var temp = formatTemp(w.temperature_c);
      if(temp) parts.push(temp);
    }
    var text = parts.join(', ');
    if(!text){
      metaEl.hidden = true;
      metaEl.innerHTML = '';
      return;
    }
    metaEl.innerHTML = '<div class="ehden365-modal__meta-row"><span>' + text + '</span></div>';
    metaEl.hidden = false;
  }
  function enc(v){ return encodeURIComponent(v || ''); }
  function shareTargets(url, title){
    return {
      copy: { label:'Copy link', href:'#' },
      whatsapp: { label:'WhatsApp', href:'https://wa.me/9613001011?text=' + enc(title + ' ' + url) },
      facebook: { label:'Facebook', href:'https://www.facebook.com/sharer/sharer.php?u=' + enc(url) },
      x: { label:'X', href:'https://twitter.com/intent/tweet?url=' + enc(url) + '&text=' + enc(title) },
      telegram: { label:'Telegram', href:'https://t.me/share/url?url=' + enc(url) + '&text=' + enc(title) },
      email: { label:'Email', href:'mailto:?subject=' + enc(title) + '&body=' + enc(url) },
      pinterest: { label:'Pinterest', href:'https://pinterest.com/pin/create/button/?url=' + enc(url) + '&description=' + enc(title) },
      linkedin: { label:'LinkedIn', href:'https://www.linkedin.com/sharing/share-offsite/?url=' + enc(url) },
      reddit: { label:'Reddit', href:'https://www.reddit.com/submit?url=' + enc(url) + '&title=' + enc(title) }
    };
  }
  function renderShareMenu(){
    if(!current) return;
    var url = current.url || window.location.href;
    var title = current.title || 'Wamda';
    var targets = shareTargets(url, title);
    var html = '<div class="ehden365-share-menu__title">Share this Wamda</div><div class="ehden365-share-list">';
    activeSharePlatforms.forEach(function(key){
      if(!targets[key]) return;
      if(key === 'copy'){
        html += '<button type="button" class="button ehden365-share-copy" data-url=\"' + url.replace(/\"/g,'&quot;') + '\">' + targets[key].label + '</button>';
      } else {
        html += '<a class="button" target="_blank" rel="noopener noreferrer" href="' + targets[key].href + '">' + targets[key].label + '</a>';
      }
    });
    html += '</div>';
    shareMenuEl.innerHTML = html;
  }
  function copyShareUrl(url){
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url);
      return;
    }
    var temp = document.createElement('textarea');
    temp.value = url;
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
  }

  function openModal(productId, options){
    options = options || {};
    var prod = products[String(productId)] || products[productId];
    if(!prod) return;
    modalMode = options.mode === 'curation' ? 'curation' : 'default';
    current = prod;
    imgEl.src = prod.image || prod.thumb || '';
    titleEl.textContent = prod.title || '';
    var sizeValues = uniqueAttrValues(prod.variations||[], 'attribute_pa_size');
    var qtyValues = uniqueAttrValues(prod.variations||[], 'attribute_pa_quantity');
    var framedValues = orderedFramedValues(uniqueAttrValues(prod.variations||[], 'attribute_pa_framed'));
    fillSelect(sizeEl, sizeValues.length ? sizeValues : defaultSizeValues, {a4:'25x35cm',a3:'35x50cm',a2:'50x70cm'}, 'a4');
    fillSelect(qtyEl, qtyValues.length ? qtyValues : defaultQtyValues, {'1':'1','2':'2','3':'3','4':'4'}, '1');
    fillSelect(framedEl, framedValues.length ? framedValues : defaultFramedValues, {yes:'Yes',no:'No'}, 'no');
    fillSelect(frameColorEl, frameColorOrder, frameColorLabels, 'wood');
    syncFrameColorVisibility();
    updatePrice();
    renderMeta();
    renderAlongWith();
    renderShareMenu();
    shareMenuEl.hidden = false;
    if(shareDetailsEl){ shareDetailsEl.open = false; }
    if(controlsEl){ controlsEl.style.display = (modalMode === 'curation') ? 'none' : ''; }
    if(curationEl){ curationEl.hidden = modalMode !== 'curation'; }
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden','false');
    requestAnimationFrame(function(){ syncPanelSize(); requestAnimationFrame(syncPanelSize); });
  }

  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('aria-hidden','true'); modalMode='default'; if(metaEl){ metaEl.hidden = true; } if(shareDetailsEl){ shareDetailsEl.open = false; } if(alongWithEl){ alongWithEl.hidden = true; } if(controlsEl){ controlsEl.style.display = ''; } if(curationEl){ curationEl.hidden = true; } if(panelEl){ panelEl.style.width = ''; panelEl.style.height = ''; panelEl.style.maxHeight = ''; } }
  document.querySelectorAll('.ehden365-open-modal').forEach(function(btn){ btn.addEventListener('click', function(e){ e.preventDefault(); openModal(btn.getAttribute('data-product-id')); }); });
  modal.addEventListener('click', function(e){ if(e.target && e.target.getAttribute('data-close')==='1') closeModal(); });
  document.addEventListener('keydown', function(e){ if(e.key==='Escape' && modal.classList.contains('is-open')) closeModal(); });
  imgEl.addEventListener('load', function(){ if(modal.classList.contains('is-open')) syncPanelSize(); });
  window.addEventListener('resize', function(){ if(modal.classList.contains('is-open')) syncPanelSize(); });
  sizeEl.addEventListener('change', updatePrice);
  qtyEl.addEventListener('change', updatePrice);
  framedEl.addEventListener('change', function(){ syncFrameColorVisibility(); updatePrice(); });
  document.querySelectorAll('.ehden365-pick').forEach(function(cb){ cb.addEventListener('change', function(){ if(modal.classList.contains('is-open')) renderAlongWith(); }); });
  if(shareEl){
    shareEl.addEventListener('click', function(){
      if(!current) return;
      var url = current.url || window.location.href;
      var title = current.title || 'Wamda';
      if (navigator.share) {
        navigator.share({ title: title, text: title, url: url }).catch(function(){});
        return;
      }
      renderShareMenu();
      shareMenuEl.hidden = false;
    });
  }
  shareMenuEl.addEventListener('click', function(e){
    var t = e.target;
    if (!t || !t.classList || !t.classList.contains('ehden365-share-copy')) return;
    var url = t.getAttribute('data-url') || '';
    if(!url) return;
    copyShareUrl(url);
    t.textContent = 'Copied';
    setTimeout(function(){ t.textContent = 'Copy link'; }, 1200);
  });

  buyEl.addEventListener('click', function(){
    if(!current) return;
    var variationId = buyEl.dataset.variationId;
    var body = new URLSearchParams();
    body.append('product_id', String(current.product_id));
    body.append('quantity', '1');
    if(variationId){
      body.append('variation_id', variationId);
      body.append('variation[attribute_pa_size]', sizeEl.value);
      body.append('variation[attribute_pa_quantity]', qtyEl.value);
      body.append('variation[attribute_pa_framed]', framedEl.value);
    } else {
      body.append('attribute_pa_size', sizeEl.value || 'a4');
      body.append('attribute_pa_quantity', qtyEl.value || '1');
      body.append('attribute_pa_framed', framedEl.value || 'no');
    }
    if (framedEl.value === 'yes' && frameColorEl && frameColorEl.value) {
      body.append('ehden365_frame_color', frameColorEl.value);
    }
    fetch('/?wc-ajax=add_to_cart', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'}, body:body.toString(), credentials:'same-origin' })
      .then(function(){ window.location.href='/cart/'; })
      .catch(function(){ window.location.href='/cart/'; });
  });
  window.ehden365OpenModal = openModal;
  window.ehden365CloseModal = closeModal;
})();
JS;

    wp_register_script('ehden365-moments-inline-script', '', array(), null, true);
    wp_enqueue_script('ehden365-moments-inline-script');
    wp_add_inline_script('ehden365-moments-inline-script', $js);
}, 30);
