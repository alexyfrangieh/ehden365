<?php
/**
 * Wamadat Wall - fullscreen responsive thumbnail wall with size slider.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_is_wamadat_wall_page() {
    return function_exists('is_page') && is_page('wamadat-wall');
}

add_action('template_redirect', function () {
    if (ehden365_is_wamadat_wall_page()) {
        add_filter('show_admin_bar', '__return_false');
    }
}, 0);

add_filter('body_class', function ($classes) {
    if (ehden365_is_wamadat_wall_page()) {
        $classes[] = 'ehden365-wall-page';
    }
    return $classes;
});

function ehden365_wamadat_wall_get_products() {
    if (!function_exists('wc_get_products')) {
        return array();
    }

    $products = wc_get_products(array(
        'status'   => 'publish',
        'limit'    => -1,
        'category' => array('moments-shop'),
        'return'   => 'objects',
    ));

    if (empty($products)) {
        return array();
    }

    return $products;
}

add_shortcode('ehden365_wamadat_wall', function () {
    $products = ehden365_wamadat_wall_get_products();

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
    } elseif ($sort_mode === 'colors') {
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

    $count = count($products);
    $random_url = esc_url(add_query_arg('sort', 'random'));
    $time_url = esc_url(add_query_arg('sort', 'time'));
    $colors_url = esc_url(add_query_arg('sort', 'colors'));
    $all_url = esc_url(remove_query_arg(array('season', 'sort')));
    $winter_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'winter')));
    $spring_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'spring')));
    $summer_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'summer')));
    $fall_url = esc_url(remove_query_arg('sort', add_query_arg('season', 'fall')));

    ob_start();
    ?>
    <section class="ehden365-wall" data-ehden365-wall>
      <div class="ehden365-wall-grid" id="ehden365-wall-grid">
        <?php foreach ($products as $product) :
            if (!$product instanceof WC_Product) {
                continue;
            }
            $pid = $product->get_id();
            $img_id = $product->get_image_id();
            $img = wp_get_attachment_image_src($img_id, 'medium_large');
            if (!$img) {
                continue;
            }
            $title = (string) $product->get_name();
            $url = get_permalink($pid);
        ?>
          <article class="ehden365-wall-item">
            <label class="ehden365-wall-pick-wrap" title="Select this product">
              <input class="ehden365-wall-pick" type="checkbox" data-product-id="<?php echo esc_attr((string) $pid); ?>" data-product-url="<?php echo esc_url($url); ?>" />
              <span class="ehden365-wall-pick-box"></span>
            </label>
            <a class="ehden365-wall-item-link" href="<?php echo esc_url($url); ?>" title="<?php echo esc_attr($title); ?>">
              <img
                src="<?php echo esc_url($img[0]); ?>"
                alt="<?php echo esc_attr($title); ?>"
                loading="lazy"
                decoding="async"
                sizes="(max-width: 1400px) 20vw, 220px"
              />
            </a>
          </article>
        <?php endforeach; ?>
      </div>

      <aside class="ehden365-wall-float">
        <div class="ehden365-wall-toolbar__left">
          <strong>Wamadat Wall</strong>
          <span class="ehden365-wall-count"><?php echo esc_html((string) $count); ?> images</span>
          <span id="ehden365-wall-picked-count" class="ehden365-wall-picked-count">0 selected</span>
        </div>
        <div class="ehden365-wall-switch" role="navigation" aria-label="Wall sort">
          <a class="ehden365-wall-link <?php echo $sort_mode === 'random' ? 'is-active' : ''; ?>" href="<?php echo $random_url; ?>">Random</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $sort_mode === 'time' ? 'is-active' : ''; ?>" href="<?php echo $time_url; ?>">Time</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $sort_mode === 'colors' ? 'is-active' : ''; ?>" href="<?php echo $colors_url; ?>">Colors</a>
        </div>
        <div class="ehden365-wall-switch" role="navigation" aria-label="Season filter">
          <a class="ehden365-wall-link <?php echo $season_filter === 'winter' ? 'is-active' : ''; ?>" href="<?php echo $winter_url; ?>">Winter</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $season_filter === 'spring' ? 'is-active' : ''; ?>" href="<?php echo $spring_url; ?>">Spring</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $season_filter === 'summer' ? 'is-active' : ''; ?>" href="<?php echo $summer_url; ?>">Summer</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $season_filter === 'fall' ? 'is-active' : ''; ?>" href="<?php echo $fall_url; ?>">Fall</a>
          <span>|</span>
          <a class="ehden365-wall-link <?php echo $season_filter === '' ? 'is-active' : ''; ?>" href="<?php echo $all_url; ?>">All</a>
        </div>
        <label class="ehden365-wall-slider-wrap" for="ehden365-wall-size">
          <span>Thumb Size</span>
          <input id="ehden365-wall-size" type="range" min="100" max="320" step="2" value="132" />
          <span id="ehden365-wall-size-value">132px</span>
        </label>
        <div class="ehden365-wall-toolbar__right">
          <button type="button" id="ehden365-wall-open-selected" class="button" disabled>Open Selected</button>
          <button type="button" id="ehden365-wall-clear-selected" class="button" disabled>Clear</button>
        </div>
      </aside>
    </section>

    <style>
      html,
      body {
        background: #000 !important;
        margin-top: 0 !important;
      }

      html.admin-bar,
      body.admin-bar {
        margin-top: 0 !important;
      }

      body.ehden365-wall-page #masthead,
      body.ehden365-wall-page .site-header,
      body.ehden365-wall-page .storefront-primary-navigation,
      body.ehden365-wall-page .primary-navigation,
      body.ehden365-wall-page .main-navigation,
      body.ehden365-wall-page .handheld-navigation,
      body.ehden365-wall-page .storefront-breadcrumb,
      body.ehden365-wall-page #secondary,
      body.ehden365-wall-page #colophon,
      body.ehden365-wall-page .site-footer,
      body.ehden365-wall-page .entry-header {
        display: none !important;
      }

      body.ehden365-wall-page #wpadminbar {
        display: none !important;
      }

      body.ehden365-wall-page #masthead {
        height: 0 !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
      }

      body.ehden365-wall-page,
      body.ehden365-wall-page .site,
      body.ehden365-wall-page .site-content,
      body.ehden365-wall-page .content-area,
      body.ehden365-wall-page .site-main,
      body.ehden365-wall-page .hentry,
      body.ehden365-wall-page .entry-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: none !important;
        min-height: 100vh !important;
      }

      .ehden365-wall {
        --wall-size: 200px;
        --wall-gap: 1px;
        position: fixed;
        top: 50px;
        left: 50px;
        right: 50px;
        bottom: 0;
        background: #000;
        color: #f3f3f3;
        overflow: auto;
      }

      .ehden365-wall-float {
        position: fixed;
        left: 10px;
        bottom: 10px;
        z-index: 20;
        display: grid;
        gap: 6px;
        padding: 10px;
        background: rgba(8, 8, 8, 0.78);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 6px;
        backdrop-filter: blur(4px);
      }

      .ehden365-wall-toolbar__left {
        display: flex;
        align-items: baseline;
        gap: 8px;
        font-size: 13px;
      }

      .ehden365-wall-toolbar__right {
        display: inline-flex;
        align-items: center;
        gap: 6px;
      }

      .ehden365-wall-count {
        opacity: 0.82;
        font-size: 12px;
      }

      .ehden365-wall-picked-count {
        opacity: 0.82;
        font-size: 12px;
      }

      .ehden365-wall-slider-wrap {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        white-space: nowrap;
      }

      .ehden365-wall-slider-wrap input[type="range"] {
        width: 170px;
      }

      .ehden365-wall-switch {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
      }

      .ehden365-wall-link {
        color: #ddd;
        text-decoration: none;
      }

      .ehden365-wall-link.is-active {
        color: #fff;
        font-weight: 700;
      }

      .ehden365-wall-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(var(--wall-size), var(--wall-size)));
        justify-content: start;
        gap: var(--wall-gap);
        padding: 0;
        width: 100%;
      }

      .ehden365-wall-item {
        position: relative;
        display: block;
        background: #000;
        aspect-ratio: 3 / 2;
        overflow: hidden;
      }

      .ehden365-wall-item-link {
        display: block;
        width: 100%;
        height: 100%;
      }

      .ehden365-wall-pick-wrap {
        position: absolute;
        top: 4px;
        left: 4px;
        z-index: 5;
        display: inline-flex;
        width: 14px;
        height: 14px;
        cursor: pointer;
      }

      .ehden365-wall-pick {
        position: absolute;
        opacity: 0;
        inset: 0;
        margin: 0;
        cursor: pointer;
      }

      .ehden365-wall-pick-box {
        width: 14px;
        height: 14px;
        border: 1px solid #111;
        background: rgba(255, 255, 255, 0.95);
        position: relative;
      }

      .ehden365-wall-pick:checked + .ehden365-wall-pick-box {
        background: #111;
      }

      .ehden365-wall-pick:checked + .ehden365-wall-pick-box::after {
        content: "";
        position: absolute;
        width: 4px;
        height: 8px;
        border: solid #fff;
        border-width: 0 1px 1px 0;
        transform: rotate(45deg);
        top: 1px;
        left: 4px;
      }

      .ehden365-wall-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transform: scale(1.001);
      }

      @media (max-width: 420px) {
        .ehden365-wall {
          top: 20px;
          left: 20px;
          right: 20px;
        }
      }
    </style>

    <script>
      (function () {
        var root = document.querySelector('[data-ehden365-wall]');
        if (!root) return;
        var slider = document.getElementById('ehden365-wall-size');
        var value = document.getElementById('ehden365-wall-size-value');
        var picks = Array.prototype.slice.call(document.querySelectorAll('.ehden365-wall-pick'));
        var pickedCount = document.getElementById('ehden365-wall-picked-count');
        var openSelected = document.getElementById('ehden365-wall-open-selected');
        var clearSelected = document.getElementById('ehden365-wall-clear-selected');
        if (!slider || !value) return;

        var key = 'ehden365_wall_size_v1';
        var saved = parseInt(localStorage.getItem(key) || '', 10);
        if (!isNaN(saved) && saved >= 100 && saved <= 320) {
          slider.value = String(saved);
        }

        function apply() {
          var px = parseInt(slider.value || '200', 10);
          root.style.setProperty('--wall-size', px + 'px');
          value.textContent = px + 'px';
          localStorage.setItem(key, String(px));
        }

        function selected() {
          return picks.filter(function (p) { return p.checked; });
        }

        function syncSelectedState() {
          var s = selected();
          if (pickedCount) pickedCount.textContent = s.length + ' selected';
          if (openSelected) openSelected.disabled = s.length < 1;
          if (clearSelected) clearSelected.disabled = s.length < 1;
        }

        picks.forEach(function (p) { p.addEventListener('change', syncSelectedState); });

        if (openSelected) {
          openSelected.addEventListener('click', function () {
            var s = selected();
            if (!s.length) return;
            var url = s[0].getAttribute('data-product-url') || '';
            if (url) window.open(url, '_blank', 'noopener');
          });
        }

        if (clearSelected) {
          clearSelected.addEventListener('click', function () {
            picks.forEach(function (p) { p.checked = false; });
            syncSelectedState();
          });
        }

        slider.addEventListener('input', apply);
        syncSelectedState();
        apply();
      })();
    </script>
    <?php

    return ob_get_clean();
});
