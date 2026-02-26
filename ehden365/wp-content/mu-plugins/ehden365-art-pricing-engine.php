<?php
/**
 * Art Pricing Engine for variable products in available category.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_art_engine_defaults() {
    return array(
        'base_a4_print' => 195,
        'base_a4_frame' => 20,
    );
}

function ehden365_art_engine_settings() {
    $defaults = ehden365_art_engine_defaults();
    $saved = get_option('ehden365_art_pricing_engine', array());
    if (!is_array($saved)) {
        $saved = array();
    }

    return array(
        'base_a4_print' => isset($saved['base_a4_print']) ? (float) $saved['base_a4_print'] : $defaults['base_a4_print'],
        'base_a4_frame' => isset($saved['base_a4_frame']) ? (float) $saved['base_a4_frame'] : $defaults['base_a4_frame'],
    );
}

add_action('admin_init', function () {
    register_setting('ehden365_art_pricing_engine_group', 'ehden365_art_pricing_engine', array(
        'type' => 'array',
        'sanitize_callback' => function ($input) {
            $defaults = ehden365_art_engine_defaults();
            $out = array();
            $out['base_a4_print'] = isset($input['base_a4_print']) ? max(0, (float) $input['base_a4_print']) : $defaults['base_a4_print'];
            $out['base_a4_frame'] = isset($input['base_a4_frame']) ? max(0, (float) $input['base_a4_frame']) : $defaults['base_a4_frame'];
            return $out;
        },
        'default' => ehden365_art_engine_defaults(),
    ));
});

add_action('admin_menu', function () {
    add_menu_page(
        'Art Pricing Engine',
        'Art Pricing Engine',
        'manage_options',
        'ehden365-art-pricing-engine',
        'ehden365_art_engine_render_admin_page',
        'dashicons-calculator',
        58
    );
});

function ehden365_art_engine_render_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $opts = ehden365_art_engine_settings();
    ?>
    <div class="wrap">
        <h1>Art Pricing Engine</h1>
        <p>Global base values used by dynamic variation pricing.</p>

        <form method="post" action="options.php">
            <?php settings_fields('ehden365_art_pricing_engine_group'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="base_a4_print">base_a4_print</label></th>
                    <td>
                        <input id="base_a4_print" name="ehden365_art_pricing_engine[base_a4_print]" type="number" step="1" min="0" value="<?php echo esc_attr((string) $opts['base_a4_print']); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="base_a4_frame">base_a4_frame</label></th>
                    <td>
                        <input id="base_a4_frame" name="ehden365_art_pricing_engine[base_a4_frame]" type="number" step="1" min="0" value="<?php echo esc_attr((string) $opts['base_a4_frame']); ?>" class="regular-text" />
                    </td>
                </tr>
            </table>
            <?php submit_button('Save Pricing Engine'); ?>
        </form>
    </div>
    <?php
}

function ehden365_art_engine_is_target_product($product) {
    if (!$product instanceof WC_Product) {
        return false;
    }

    $product_id = $product->get_id();
    if ($product->is_type('variation')) {
        $parent_id = (int) $product->get_parent_id();
        if ($parent_id > 0) {
            $product_id = $parent_id;
        }
    }

    return has_term(array('available','moments-shop'), 'product_cat', $product_id);
}

function ehden365_art_engine_extract_quantity($raw_quantity) {
    $raw_quantity = trim((string) $raw_quantity);
    if ($raw_quantity === '') {
        return null;
    }

    if (preg_match('/\d+/', $raw_quantity, $matches)) {
        return $matches[0];
    }

    return sanitize_title($raw_quantity);
}

function ehden365_art_engine_compute_numeric_price($product) {
    if (!$product instanceof WC_Product) {
        return null;
    }

    if (!$product->is_type('variation')) {
        return null;
    }

    if (!ehden365_art_engine_is_target_product($product)) {
        return null;
    }

    $size = sanitize_title((string) $product->get_attribute('pa_size'));
    $quantity = ehden365_art_engine_extract_quantity($product->get_attribute('pa_quantity'));
    $framed = sanitize_title((string) $product->get_attribute('pa_framed'));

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

    if (!isset($print_size_multiplier[$size], $frame_size_multiplier[$size], $quantity_multiplier[$quantity])) {
        return null;
    }

    $settings = ehden365_art_engine_settings();
    $base_a4_print = (float) $settings['base_a4_print'];
    $base_a4_frame = (float) $settings['base_a4_frame'];

    $print_component = $base_a4_print * $print_size_multiplier[$size] * $quantity_multiplier[$quantity];

    $frame_component = 0.0;
    if ($framed === 'yes') {
        $qty_for_frame = ((int) $quantity === 4) ? 3.6 : (float) $quantity;
        $frame_component = $base_a4_frame * $frame_size_multiplier[$size] * $qty_for_frame;
    }

    $final = $print_component + $frame_component;

    // Hard anchor override.
    if ($size === 'a2' && $quantity === '4' && $framed === 'yes') {
        $final = 825;
    }

    return (float) max(0, round($final));
}

function ehden365_art_engine_calc_price($product, $incoming_price) {
    if (is_admin() && !wp_doing_ajax()) {
        return $incoming_price;
    }

    $computed = ehden365_art_engine_compute_numeric_price($product);
    if ($computed === null) {
        return $incoming_price;
    }

    return (string) $computed;
}

$ehden365_art_engine_price_filters = array(
    'woocommerce_product_get_price',
    'woocommerce_product_get_regular_price',
    'woocommerce_product_get_sale_price',
    'woocommerce_product_variation_get_price',
    'woocommerce_product_variation_get_regular_price',
    'woocommerce_product_variation_get_sale_price',
);

foreach ($ehden365_art_engine_price_filters as $filter_name) {
    add_filter($filter_name, function ($price, $product) {
        return ehden365_art_engine_calc_price($product, $price);
    }, 99, 2);
}

add_filter('woocommerce_variation_prices_price', function ($price, $variation, $product) {
    return ehden365_art_engine_calc_price($variation, $price);
}, 99, 3);

add_filter('woocommerce_variation_prices_regular_price', function ($price, $variation, $product) {
    return ehden365_art_engine_calc_price($variation, $price);
}, 99, 3);

add_filter('woocommerce_variation_prices_sale_price', function ($price, $variation, $product) {
    return ehden365_art_engine_calc_price($variation, $price);
}, 99, 3);

add_filter('woocommerce_available_variation', function ($data, $product, $variation) {
    if (!$variation instanceof WC_Product_Variation) {
        return $data;
    }

    $computed = ehden365_art_engine_compute_numeric_price($variation);
    if ($computed === null) {
        return $data;
    }

    $data['display_price'] = $computed;
    $data['display_regular_price'] = $computed;
    $data['price_html'] = wc_price($computed);

    return $data;
}, 99, 3);

add_action('update_option_ehden365_art_pricing_engine', function () {
    $ids = get_posts(array(
        'post_type' => 'product',
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
        'tax_query' => array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => array('available','moments-shop'),
            ),
        ),
    ));

    foreach ($ids as $id) {
        wc_delete_product_transients($id);
    }
}, 10, 0);

/**
 * Force base price display (no range) for target variable products.
 */
function ehden365_art_engine_base_display_price_html($price_html, $product) {
    if (!$product instanceof WC_Product) {
        return $price_html;
    }

    if (!$product->is_type('variable')) {
        return $price_html;
    }

    if (!ehden365_art_engine_is_target_product($product)) {
        return $price_html;
    }

    $settings = ehden365_art_engine_settings();
    $base = isset($settings['base_a4_print']) ? (float) $settings['base_a4_print'] : 195;
    $base = max(0, round($base));

    return wc_price($base);
}

add_filter('woocommerce_variable_price_html', 'ehden365_art_engine_base_display_price_html', 99, 2);
add_filter('woocommerce_variable_sale_price_html', 'ehden365_art_engine_base_display_price_html', 99, 2);
add_filter('woocommerce_get_price_html', 'ehden365_art_engine_base_display_price_html', 99, 2);
