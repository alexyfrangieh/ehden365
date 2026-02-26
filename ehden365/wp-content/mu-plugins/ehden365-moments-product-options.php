<?php
/**
 * Moments Shop simple-product options and pricing infrastructure.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_is_moments_product($product_id) {
    return has_term('moments-shop', 'product_cat', $product_id);
}

function ehden365_is_moments_simple_product($product_id) {
    $product = wc_get_product($product_id);
    if (!$product instanceof WC_Product) {
        return false;
    }
    return $product->is_type('simple') && ehden365_is_moments_product($product_id);
}

function ehden365_moments_pricing_config() {
    $config = array(
        'sizes' => array(
            '20x30' => array('label' => '20 x 30 cm', 'price_adjustment' => 0),
            '30x40' => array('label' => '30 x 40 cm', 'price_adjustment' => 0),
            '40x60' => array('label' => '40 x 60 cm', 'price_adjustment' => 0),
        ),
        'materials' => array(
            'canvas' => array('label' => 'Canvas', 'price_adjustment' => 0),
            'canvas_framed' => array('label' => 'Canvas Framed', 'price_adjustment' => 25),
        ),
        'frame_styles' => array(
            'black' => array('label' => 'Black Frame', 'price_adjustment' => 10),
            'walnut' => array('label' => 'Walnut Frame', 'price_adjustment' => 15),
            'white' => array('label' => 'White Frame', 'price_adjustment' => 12),
        ),
        'matrix' => array(),
    );

    return apply_filters('ehden365_moments_pricing_config', $config);
}

add_filter('woocommerce_loop_add_to_cart_link', function ($html, $product) {
    if (!$product instanceof WC_Product) {
        return $html;
    }
    if (!ehden365_is_moments_product($product->get_id())) {
        return $html;
    }

    $url = get_permalink($product->get_id());
    return '<a href="' . esc_url($url) . '" class="button">Customize</a>';
}, 10, 2);

add_action('woocommerce_before_add_to_cart_button', function () {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    if (!$product->is_type('simple')) {
        return;
    }
    if (!ehden365_is_moments_product($product->get_id())) {
        return;
    }

    $cfg = ehden365_moments_pricing_config();
    wp_nonce_field('ehden365_moments_options', 'ehden365_moments_nonce');
    ?>
    <div class="ehden365-moments-options" style="margin:12px 0;display:grid;gap:10px;max-width:420px;">
        <p style="margin:0;"><strong>Customize Print</strong></p>

        <label for="ehden365_size"><strong>Size</strong></label>
        <select id="ehden365_size" name="ehden365_size" required>
            <option value="">Select size</option>
            <?php foreach ($cfg['sizes'] as $key => $size) : ?>
                <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($size['label']); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="ehden365_material"><strong>Material</strong></label>
        <select id="ehden365_material" name="ehden365_material" required>
            <option value="canvas">Canvas</option>
            <option value="canvas_framed">Canvas Framed</option>
        </select>

        <div id="ehden365_frame_wrap" style="display:none;">
            <label for="ehden365_frame_style"><strong>Frame Style</strong></label>
            <select id="ehden365_frame_style" name="ehden365_frame_style">
                <option value="">Select frame style</option>
                <?php foreach ($cfg['frame_styles'] as $key => $frame) : ?>
                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($frame['label']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <script>
    (function() {
      var material = document.getElementById('ehden365_material');
      var frameWrap = document.getElementById('ehden365_frame_wrap');
      var frameStyle = document.getElementById('ehden365_frame_style');
      if (!material || !frameWrap || !frameStyle) return;

      function sync() {
        var framed = material.value === 'canvas_framed';
        frameWrap.style.display = framed ? 'block' : 'none';
        frameStyle.required = framed;
        if (!framed) frameStyle.value = '';
      }
      material.addEventListener('change', sync);
      sync();
    })();
    </script>
    <?php
});

add_filter('woocommerce_add_to_cart_validation', function ($passed, $product_id, $quantity) {
    if (!ehden365_is_moments_simple_product($product_id)) {
        return $passed;
    }

    if (!isset($_POST['ehden365_moments_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ehden365_moments_nonce'])), 'ehden365_moments_options')) {
        wc_add_notice('Please try again and select your options.', 'error');
        return false;
    }

    $cfg = ehden365_moments_pricing_config();
    $size = isset($_POST['ehden365_size']) ? sanitize_key(wp_unslash($_POST['ehden365_size'])) : '';
    $material = isset($_POST['ehden365_material']) ? sanitize_key(wp_unslash($_POST['ehden365_material'])) : 'canvas';
    $frame_style = isset($_POST['ehden365_frame_style']) ? sanitize_key(wp_unslash($_POST['ehden365_frame_style'])) : '';

    if ($size === '' || !isset($cfg['sizes'][$size])) {
        wc_add_notice('Please select a size.', 'error');
        return false;
    }

    if ($material === 'canvas_framed' && $frame_style === '') {
        wc_add_notice('Please select a frame style for Canvas Framed.', 'error');
        return false;
    }

    return $passed;
}, 10, 3);

add_filter('woocommerce_add_cart_item_data', function ($cart_item_data, $product_id, $variation_id) {
    if (!ehden365_is_moments_simple_product($product_id)) {
        return $cart_item_data;
    }

    $cfg = ehden365_moments_pricing_config();
    $size = isset($_POST['ehden365_size']) ? sanitize_key(wp_unslash($_POST['ehden365_size'])) : '';
    $material = isset($_POST['ehden365_material']) ? sanitize_key(wp_unslash($_POST['ehden365_material'])) : 'canvas';
    $frame_style = isset($_POST['ehden365_frame_style']) ? sanitize_key(wp_unslash($_POST['ehden365_frame_style'])) : '';

    if (!isset($cfg['sizes'][$size])) {
        $size = '20x30';
    }
    if (!isset($cfg['materials'][$material])) {
        $material = 'canvas';
    }
    if ($material !== 'canvas_framed') {
        $frame_style = '';
    } elseif (!isset($cfg['frame_styles'][$frame_style])) {
        $frame_style = '';
    }

    $cart_item_data['ehden365_size'] = $size;
    $cart_item_data['ehden365_material'] = $material;
    $cart_item_data['ehden365_frame_style'] = $frame_style;
    $cart_item_data['ehden365_options_key'] = md5($size . '|' . $material . '|' . $frame_style . '|' . microtime(true));

    return $cart_item_data;
}, 10, 3);

add_filter('woocommerce_get_item_data', function ($item_data, $cart_item) {
    $cfg = ehden365_moments_pricing_config();

    if (!empty($cart_item['ehden365_size']) && isset($cfg['sizes'][$cart_item['ehden365_size']])) {
        $item_data[] = array('key' => 'Size', 'value' => $cfg['sizes'][$cart_item['ehden365_size']]['label']);
    }
    if (!empty($cart_item['ehden365_material']) && isset($cfg['materials'][$cart_item['ehden365_material']])) {
        $item_data[] = array('key' => 'Material', 'value' => $cfg['materials'][$cart_item['ehden365_material']]['label']);
    }
    if (!empty($cart_item['ehden365_frame_style']) && isset($cfg['frame_styles'][$cart_item['ehden365_frame_style']])) {
        $item_data[] = array('key' => 'Frame', 'value' => $cfg['frame_styles'][$cart_item['ehden365_frame_style']]['label']);
    }

    return $item_data;
}, 10, 2);

add_action('woocommerce_before_calculate_totals', function ($cart) {
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }
    if (!$cart || is_null($cart)) {
        return;
    }

    $cfg = ehden365_moments_pricing_config();

    foreach ($cart->get_cart() as $cart_item) {
        if (empty($cart_item['data']) || !$cart_item['data'] instanceof WC_Product) {
            continue;
        }

        $product = $cart_item['data'];
        if (!$product->is_type('simple')) {
            continue;
        }
        if (!ehden365_is_moments_product($product->get_id())) {
            continue;
        }

        $size = !empty($cart_item['ehden365_size']) ? $cart_item['ehden365_size'] : '20x30';
        $material = !empty($cart_item['ehden365_material']) ? $cart_item['ehden365_material'] : 'canvas';
        $frame_style = !empty($cart_item['ehden365_frame_style']) ? $cart_item['ehden365_frame_style'] : '';

        $base_price = (float) $product->get_regular_price();
        if ($base_price <= 0) {
            $base_price = (float) $product->get_price();
        }

        $size_adjust = isset($cfg['sizes'][$size]) ? (float) $cfg['sizes'][$size]['price_adjustment'] : 0;
        $material_adjust = isset($cfg['materials'][$material]) ? (float) $cfg['materials'][$material]['price_adjustment'] : 0;
        $frame_adjust = ($material === 'canvas_framed' && isset($cfg['frame_styles'][$frame_style])) ? (float) $cfg['frame_styles'][$frame_style]['price_adjustment'] : 0;

        if (isset($cfg['matrix'][$material], $cfg['matrix'][$material][$size]) && is_numeric($cfg['matrix'][$material][$size])) {
            $base_price = (float) $cfg['matrix'][$material][$size];
            $size_adjust = 0;
            $material_adjust = 0;
        }

        $final_price = max(0, $base_price + $size_adjust + $material_adjust + $frame_adjust);
        $product->set_price($final_price);
    }
}, 20);

add_action('woocommerce_checkout_create_order_line_item', function ($item, $cart_item_key, $values, $order) {
    $cfg = ehden365_moments_pricing_config();

    if (!empty($values['ehden365_size']) && isset($cfg['sizes'][$values['ehden365_size']])) {
        $item->add_meta_data('Size', $cfg['sizes'][$values['ehden365_size']]['label'], true);
    }
    if (!empty($values['ehden365_material']) && isset($cfg['materials'][$values['ehden365_material']])) {
        $item->add_meta_data('Material', $cfg['materials'][$values['ehden365_material']]['label'], true);
    }
    if (!empty($values['ehden365_frame_style']) && isset($cfg['frame_styles'][$values['ehden365_frame_style']])) {
        $item->add_meta_data('Frame', $cfg['frame_styles'][$values['ehden365_frame_style']]['label'], true);
    }
}, 10, 4);
