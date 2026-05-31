<?php
/**
 * Wamadat Wall - immersive curated wall UI.
 * Deploy marker: local sync cycle test (2026-03-06 16:30).
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_is_wamadat_wall_page() {
    if (!function_exists('is_page')) {
        return false;
    }
    if (is_page('wamadat-wall')) {
        return true;
    }
    if (function_exists('is_front_page') && is_front_page()) {
        $front_id = (int) get_option('page_on_front');
        if ($front_id > 0) {
            $front_post = get_post($front_id);
            if ($front_post && isset($front_post->post_name) && $front_post->post_name === 'wamadat-wall') {
                return true;
            }
        }
    }
    return false;
}

add_action('template_redirect', function () {
    if (!ehden365_is_wamadat_wall_page()) {
        return;
    }
    add_filter('show_admin_bar', '__return_false');
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();

    // Serve the wall directly to avoid any theme/template flash before JS initializes.
    status_header(200);
    ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo esc_html(get_bloginfo('name') . ' - Wamadat Wall'); ?></title>
  <?php wp_head(); ?>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/image-map-resizer/1.0.10/js/imageMapResizer.min.js"></script>
</head>
<body class="ehden365-wall-page">
<?php echo do_shortcode('[ehden365_wamadat_wall]'); ?>
<?php wp_footer(); ?>
</body>
</html>
<?php
    exit;
}, 0);

add_filter('body_class', function ($classes) {
    if (ehden365_is_wamadat_wall_page()) {
        $classes[] = 'ehden365-wall-page';
    }
    return $classes;
});

function ehden365_wall_weather_label($code) {
    $map = array(
        0 => 'clear',
        1 => 'mostly clear',
        2 => 'partly cloudy',
        3 => 'overcast',
        45 => 'fog',
        48 => 'fog',
        51 => 'drizzle',
        53 => 'drizzle',
        55 => 'drizzle',
        61 => 'rain',
        63 => 'rain',
        65 => 'rain',
        71 => 'snow',
        73 => 'snow',
        75 => 'snow',
        95 => 'storm',
    );

    $ival = is_numeric($code) ? (int)$code : -1;
    return isset($map[$ival]) ? $map[$ival] : 'mixed';
}

function ehden365_wall_moon_phase($timestamp) {
    if ($timestamp <= 0) {
        return 'unknown';
    }
    $synodic = 29.53058867;
    $epoch = strtotime('2000-01-06 18:14:00 UTC');
    $days = ($timestamp - $epoch) / 86400.0;
    $age = fmod($days, $synodic);
    if ($age < 0) {
        $age += $synodic;
    }
    $frac = $age / $synodic;
    if ($frac < 0.03 || $frac >= 0.97) {
        return 'new moon';
    }
    if ($frac < 0.22) {
        return 'crescent';
    }
    if ($frac < 0.28) {
        return 'first quarter';
    }
    if ($frac < 0.47) {
        return 'gibbous';
    }
    if ($frac < 0.53) {
        return 'full moon';
    }
    if ($frac < 0.72) {
        return 'waning gibbous';
    }
    if ($frac < 0.78) {
        return 'last quarter';
    }
    return 'waning crescent';
}

function ehden365_wall_time_bucket($hour) {
    if ($hour >= 4.75 && $hour <= 6.25) {
        return 'blue hour';
    }
    if ($hour > 6.25 && $hour < 10.5) {
        return 'morning';
    }
    if ($hour >= 10.5 && $hour <= 16.5) {
        return 'midday';
    }
    if ($hour > 16.5 && $hour <= 18.75) {
        return 'golden hour';
    }
    if ($hour > 18.75 && $hour <= 20.25) {
        return 'dusk';
    }
    return 'night';
}

function ehden365_wall_parse_local_month($value) {
    if (!is_string($value) || $value === '') {
        return null;
    }
    if (preg_match('/\b\d{4}[:\-](\d{2})[:\-]\d{2}\b/', $value, $m)) {
        $month = (int)$m[1];
        if ($month >= 1 && $month <= 12) {
            return $month;
        }
    }
    return null;
}

function ehden365_wall_parse_local_hour($value) {
    if (!is_string($value) || $value === '') {
        return null;
    }
    if (preg_match('/\b\d{4}[:\-]\d{2}[:\-]\d{2}[ T](\d{2}):(\d{2})(?::\d{2})?/', $value, $m)) {
        $hour = (int)$m[1];
        $minute = (int)$m[2];
        if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
            return $hour + ($minute / 60.0);
        }
    }
    if (preg_match('/\b(\d{2}):(\d{2})(?::\d{2})?\b/', $value, $m)) {
        $hour = (int)$m[1];
        $minute = (int)$m[2];
        if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
            return $hour + ($minute / 60.0);
        }
    }
    return null;
}

function ehden365_wall_season($month) {
    if (in_array($month, array(12, 1, 2), true)) {
        return 'winter';
    }
    if (in_array($month, array(3, 4, 5), true)) {
        return 'spring';
    }
    if (in_array($month, array(6, 7, 8), true)) {
        return 'summer';
    }
    return 'fall';
}

function ehden365_wall_color_temp($weather, $time_bucket, $temp_c) {
    if ($time_bucket === 'golden hour') {
        return 'warm';
    }
    if ($time_bucket === 'blue hour' || $time_bucket === 'night' || $weather === 'fog' || $weather === 'snow') {
        return 'cool';
    }
    if (is_numeric($temp_c) && (float)$temp_c <= 7.0) {
        return 'cool';
    }
    if (is_numeric($temp_c) && (float)$temp_c >= 26.0) {
        return 'warm';
    }
    return 'neutral';
}

function ehden365_wall_luminosity($time_bucket, $weather) {
    if ($time_bucket === 'night') {
        return 'low';
    }
    if ($weather === 'overcast' || $weather === 'fog') {
        return 'medium';
    }
    if ($time_bucket === 'blue hour' || $time_bucket === 'dusk') {
        return 'medium';
    }
    return 'high';
}

function ehden365_wall_push_keywords(&$out, $value) {
    if (is_array($value)) {
        foreach ($value as $v) {
            ehden365_wall_push_keywords($out, $v);
        }
        return;
    }
    if (!is_string($value) && !is_numeric($value)) {
        return;
    }
    $raw = trim((string)$value);
    if ($raw === '') {
        return;
    }
    $parts = preg_split('/[,;|]/', $raw);
    if (!is_array($parts) || !$parts) {
        $parts = array($raw);
    }
    foreach ($parts as $part) {
        $token = strtolower(trim((string)$part));
        if ($token === '' || strlen($token) < 3 || strlen($token) > 40) {
            continue;
        }
        $out[$token] = true;
    }
}

function ehden365_wall_record_keywords($record) {
    if (!is_array($record) || !$record) {
        return array();
    }

    $out = array();
    $paths = array(
        array('keywords'),
        array('metadata', 'keywords'),
        array('metadata', 'keyword'),
        array('metadata', 'xmp', 'subject'),
        array('metadata', 'xmp', 'keywords'),
        array('metadata', 'iptc', 'keywords'),
        array('metadata', 'exif', 'Keywords'),
        array('analysis', 'keywords'),
        array('context', 'keywords'),
        array('system_metadata', 'keywords'),
    );

    foreach ($paths as $path) {
        $cursor = $record;
        $ok = true;
        foreach ($path as $key) {
            if (!is_array($cursor) || !array_key_exists($key, $cursor)) {
                $ok = false;
                break;
            }
            $cursor = $cursor[$key];
        }
        if ($ok) {
            ehden365_wall_push_keywords($out, $cursor);
        }
    }

    $keywords = array_keys($out);
    sort($keywords);
    return $keywords;
}

function ehden365_wall_build_payload() {
    if (!function_exists('wc_get_products')) {
        return array();
    }

    $products = wc_get_products(array(
        'status' => array('publish', 'private', 'draft', 'pending'),
        'limit' => -1,
        'category' => array('moments-shop'),
        'return' => 'objects',
    ));

    $items = array();
    foreach ($products as $product) {
        if (!$product instanceof WC_Product) {
            continue;
        }

        $pid = (int)$product->get_id();
        if (!$product->is_in_stock()) {
            continue;
        }
        if (function_exists('ehden365_order_intake_is_product_marked_sold') && ehden365_order_intake_is_product_marked_sold($pid)) {
            continue;
        }
        $title = trim((string)$product->get_name());
        if (!preg_match('/^5627264N\d{6}$/', $title)) {
            continue;
        }

        $img_id = (int)$product->get_image_id();
        if ($img_id <= 0) {
            continue;
        }
        $thumb = wp_get_attachment_image_url($img_id, 'medium_large');
        if (!$thumb) {
            $thumb = wp_get_attachment_image_url($img_id, 'large');
        }
        $full = wp_get_attachment_image_url($img_id, 'full');
        if (!$thumb && !$full) {
            continue;
        }

        $capture = (string)get_post_meta($pid, 'ehden365_capture_timestamp', true);
        $record = array();
        $record_raw = get_post_meta($pid, 'ehden365_record', true);
        if (is_string($record_raw) && $record_raw !== '') {
            $decoded = json_decode($record_raw, true);
            if (is_array($decoded)) {
                $record = $decoded;
                if ($capture === '' && !empty($decoded['capture_timestamp'])) {
                    $capture = (string)$decoded['capture_timestamp'];
                }
            }
        }

        $capture_ts = 0;
        if ($capture !== '') {
            $parsed = strtotime($capture);
            if ($parsed !== false) {
                $capture_ts = (int)$parsed;
            }
        }
        if ($capture_ts <= 0) {
            $capture_ts = (int)get_post_time('U', true, $pid);
        }

        $exif = array();
        if (!empty($record['metadata']['exif']) && is_array($record['metadata']['exif'])) {
            $exif = $record['metadata']['exif'];
        } elseif (!empty($record['exif']) && is_array($record['exif'])) {
            $exif = $record['exif'];
        }

        $capture_local = '';
        foreach (array('DateTimeOriginal', 'CreateDate', 'DateTimeDigitized', 'DateTime') as $exif_key) {
            if (!empty($exif[$exif_key])) {
                $capture_local = (string)$exif[$exif_key];
                break;
            }
        }
        if ($capture_local === '' && $capture !== '') {
            $capture_local = (string)$capture;
        }

        $month_local = ehden365_wall_parse_local_month($capture_local);
        $hour_local = ehden365_wall_parse_local_hour($capture_local);

        $month = is_int($month_local) ? $month_local : (int)gmdate('n', $capture_ts);
        $hour = is_float($hour_local) ? $hour_local : (((int)gmdate('G', $capture_ts)) + (((int)gmdate('i', $capture_ts)) / 60.0));

        $weather = array();
        if (!empty($record['context']['weather']) && is_array($record['context']['weather'])) {
            $weather = $record['context']['weather'];
        } elseif (!empty($record['weather']) && is_array($record['weather'])) {
            $weather = $record['weather'];
        }

        $weather_code = isset($weather['weather_code']) ? $weather['weather_code'] : get_post_meta($pid, 'ehden365_weather_code', true);
        $temperature_c = isset($weather['temperature_c']) ? $weather['temperature_c'] : (isset($weather['temperature']) ? $weather['temperature'] : get_post_meta($pid, 'ehden365_temp_c', true));
        $humidity = isset($weather['humidity_percent']) ? $weather['humidity_percent'] : (isset($weather['humidity']) ? $weather['humidity'] : get_post_meta($pid, 'ehden365_humidity_percent', true));
        $wind = isset($weather['wind_speed_kmh']) ? $weather['wind_speed_kmh'] : (isset($weather['wind_speed']) ? $weather['wind_speed'] : get_post_meta($pid, 'ehden365_wind_speed_kmh', true));
        $precip = isset($weather['precipitation_mm']) ? $weather['precipitation_mm'] : (isset($weather['precipitation']) ? $weather['precipitation'] : get_post_meta($pid, 'ehden365_precipitation_mm', true));

        $time_bucket = ehden365_wall_time_bucket($hour);
        $weather_label = ehden365_wall_weather_label($weather_code);
        $season = ehden365_wall_season($month);
        $moon_phase = ehden365_wall_moon_phase($capture_ts);
        $color_temp = ehden365_wall_color_temp($weather_label, $time_bucket, $temperature_c);
        $luminosity = ehden365_wall_luminosity($time_bucket, $weather_label);

        // Cherrypick tags must come strictly from uploaded CSV record fields.
        $keywords = ehden365_wall_record_keywords($record);

        $analysis = !empty($record['analysis']) && is_array($record['analysis']) ? $record['analysis'] : array();
        $hist = isset($analysis['histogram']) && is_array($analysis['histogram']) ? $analysis['histogram'] : array();
        $qavg = isset($analysis['quantized_avg']) && is_array($analysis['quantized_avg']) ? $analysis['quantized_avg'] : array();

        $variations = array();
        if ($product->is_type('variable')) {
            $available = $product->get_available_variations();
            if (is_array($available)) {
                foreach ($available as $variation) {
                    if (empty($variation['variation_id']) || empty($variation['attributes']) || !is_array($variation['attributes'])) {
                        continue;
                    }
                    $variations[] = array(
                        'variation_id' => (int)$variation['variation_id'],
                        'attributes' => $variation['attributes'],
                        'display_price' => isset($variation['display_price']) ? (float)$variation['display_price'] : 0.0,
                    );
                }
            }
        }

        $light_value = get_post_meta($pid, 'ehden365_light_value', true);
        if ($light_value === '' && !empty($record['metadata']['exif']['LightValue'])) {
            $light_value = $record['metadata']['exif']['LightValue'];
        }

        $items[] = array(
            'id' => $pid,
            'code' => $title,
            'url' => get_permalink($pid),
            'thumb' => $thumb ? $thumb : $full,
            'image' => $full ? $full : $thumb,
            'capture_ts' => $capture_ts,
            'capture' => $capture,
            'month' => $month,
            'season' => $season,
            'time_of_day' => $time_bucket,
            'weather' => $weather_label,
            'weather_code' => is_numeric($weather_code) ? (int)$weather_code : (string)$weather_code,
            'temperature_c' => is_numeric($temperature_c) ? (float)$temperature_c : null,
            'humidity_percent' => is_numeric($humidity) ? (float)$humidity : null,
            'wind_speed_kmh' => is_numeric($wind) ? (float)$wind : null,
            'precipitation_mm' => is_numeric($precip) ? (float)$precip : null,
            'moon_phase' => $moon_phase,
            'sun_angle' => isset($record['context']['sun_angle']) ? $record['context']['sun_angle'] : null,
            'color_histogram' => $hist,
            'color_temp' => $color_temp,
            'luminosity' => $luminosity,
            'contrast' => isset($analysis['contrast']) ? $analysis['contrast'] : 'medium',
            'light_value' => is_numeric($light_value) ? (float)$light_value : null,
            'quantized_avg' => $qavg,
            'keywords' => $keywords,
            'variations' => $variations,
        );
    }

    return $items;
}

add_shortcode('ehden365_wamadat_wall', function () {
    $items = ehden365_wall_build_payload();
    $settings = function_exists('ehden365_art_engine_settings') ? ehden365_art_engine_settings() : array();
    $base_print = isset($settings['base_a4_print']) ? (float)$settings['base_a4_print'] : 195.0;
    $base_frame = isset($settings['base_a4_frame']) ? (float)$settings['base_a4_frame'] : 20.0;
    $splash_version = '20260306-anim-splash-v2';
    $splash_markup = '';
    if (shortcode_exists('ehden365_animation_studio')) {
        $splash_markup = trim((string) do_shortcode('[ehden365_animation_studio]'));
    }
    $splash_enabled = ($splash_markup !== '');

    $months_asset_version = '20260310-tabimages1';
    $months_panel_image = home_url('/wp-content/uploads/12months/12_months_web.jpg') . '?v=' . rawurlencode($months_asset_version);
    $months_panel_fallback = home_url('/wp-content/uploads/12months/12months_badge.jpg') . '?v=' . rawurlencode($months_asset_version);
    $months_edition12_image = home_url('/wp-content/uploads/12months/badge120x75.jpg') . '?v=' . rawurlencode($months_asset_version);
    $months_edition24_image = home_url('/wp-content/uploads/12months/badge80x50.jpg') . '?v=' . rawurlencode($months_asset_version);
    $months_issue_owners = array(
        'Marie Antoinette Dahdah',
        'Joseph Maksissi',
        'Boutros Saydeh',
        'Tony Douaihy',
        'Imad Ghazal Mawad',
        'Imad Ghazal Mawad',
        'Chadi Saad',
        'Boulous Frangieh',
        'Youssef Ghostine',
        'Simon Frangieh',
        'Wissam Yammine',
        '-- Collection Closure --',
    );
    $months_wave1_owners = array(
        'S. Douaihy',
        'Undisclosed',
        'A. Dahdah',
        'Available',
        'H. Douaihy',
        'C. Hajj',
        'C. Yammine',
        'Available',
    );
    $months_wave2_owners = array(
        'TBD',
        'TBD',
        'TBD',
        'TBD',
        'TBD',
        'TBD',
    );
    $months_editions = array(
        'edition12' => array(
            'label' => '2019 Release 120x75cm',
            'image' => $months_edition12_image,
            'fallback' => $months_panel_image,
            'alt' => '12 Months of Ehden 12-piece edition',
            'price' => '$3,250 USD',
            'owners_heading' => 'Owners/Cretificate Holders',
            'owners' => $months_issue_owners,
            'owners_empty' => '',
            'copy' => array(
                'Each slice in the artwork is carefully hand-selected from a large archive of images. Together, the slices form two timelines: a progression through the hours of a day and a progression across the months of the year.',
                'The artwork is presented as a framed, high-quality canvas print produced in Europe, and may include an optional NFT counterpart.',
                'Collecting this work is intended as a personal relationship with the artist. Each acquisition is accompanied by a gift from the artist, whose nature varies and is personally chosen as a gesture of appreciation, gratitude, and connection.',
                'The project was also featured by PetaPixel, widely recognized as one of the world\'s leading photography websites.',
            ),
        ),
        'edition24' => array(
            'label' => '2026 Release 80x50cm',
            'image' => $months_edition24_image,
            'fallback' => $months_panel_fallback,
            'alt' => '12 Months of Ehden 24-piece edition',
            'price' => '$950 USD', // Base price for Wave 1
            'waves' => array(
                array(
                    'heading' => 'Wave 1 : 8 Drops<br/>Early 2026, 950USD',
                    'owners' => $months_wave1_owners,
                    'start' => 1,
                ),
                array(
                    'heading' => 'Wave 2: 6 drops<br/>Late 2026, 1350 USD',
                    'owners' => $months_wave2_owners,
                    'start' => 9,
                ),
            ),
            'owners_empty' => '',
            'copy' => array(
                'Each slice in the artwork is carefully hand-selected from a large archive of images. Together, the slices form two timelines: a progression through the hours of a day and a progression across the months of the year.',
                'A companion edition of 24 pieces at 80x50cm extends the same work into a lighter format while preserving the original logic of time, sequencing, and the long-form relationship between image fragments.',
                'The artwork is presented as a framed, high-quality canvas print produced in Europe, and may include an optional NFT counterpart.',
                'Collecting this work is intended as a personal relationship with the artist. Each acquisition is accompanied by a gift from the artist, whose nature varies and is personally chosen as a gesture of appreciation, gratitude, and connection.',
                'The project was also featured by PetaPixel, widely recognized as one of the world\'s leading photography websites.',
            ),
        ),
    );
    $months_default_edition = 'edition12';
    $months_default = $months_editions[$months_default_edition];

    ob_start();
    ?>
<section id="ehden365-wall-app" class="ehden365-wall-app v-20260317-v2" data-base-print="<?php echo esc_attr((string)$base_print); ?>" data-base-frame="<?php echo esc_attr((string)$base_frame); ?>" data-splash-enabled="<?php echo $splash_enabled ? '1' : '0'; ?>" data-splash-version="<?php echo esc_attr($splash_version); ?>" data-order-intake-endpoint="<?php echo esc_url(function_exists('ehden365_order_intake_rest_url') ? ehden365_order_intake_rest_url() : ''); ?>">
  <section id="ehden365-entry-splash" class="ehden365-entry-splash" role="dialog" aria-modal="true" aria-label="Wamadat entry splash" aria-hidden="true" hidden>
    <div class="ehden365-entry-splash-shell">
      <div class="ehden365-entry-splash-media">
        <?php if ($splash_enabled): ?>
          <?php echo $splash_markup; ?>
        <?php else: ?>
          <div class="ehden365-entry-splash-fallback">Wamadat Wall</div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <div id="ehden365-wall-scroll" class="ehden365-wall-scroll">
    <div id="ehden365-wall-grid" class="ehden365-wall-grid" aria-live="polite"></div>
  </div>

  <nav class="ehden365-top-tabs" aria-label="Wamadat actions">
    <button type="button" class="ehden365-top-tab tab-enjoy" data-open-modal="enjoy">enjoy</button>
    <button type="button" class="ehden365-top-tab tab-decide" data-open-modal="decide">decide</button>
    <button type="button" class="ehden365-top-tab tab-have" data-open-modal="have">have</button>
  </nav>

  <div class="ehden365-zoom-dock" id="ehden365-zoom-dock" aria-label="Zoom controls">
    <button type="button" id="ehden365-zoom-out" class="ehden365-zoom-icon" aria-label="Zoom out">
      <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
        <circle cx="10.5" cy="10.5" r="5.5"></circle>
        <line x1="14.6" y1="14.6" x2="20.8" y2="20.8"></line>
        <line x1="7.8" y1="10.5" x2="13.2" y2="10.5"></line>
      </svg>
    </button>
    <button type="button" id="ehden365-zoom-in" class="ehden365-zoom-icon" aria-label="Zoom in">
      <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
        <circle cx="10.5" cy="10.5" r="5.5"></circle>
        <line x1="14.6" y1="14.6" x2="20.8" y2="20.8"></line>
        <line x1="10.5" y1="7.8" x2="10.5" y2="13.2"></line>
        <line x1="7.8" y1="10.5" x2="13.2" y2="10.5"></line>
      </svg>
    </button>
    <small id="ehden365-photo-count" class="ehden365-photo-count">0 photos</small>
  </div>

  <button type="button" class="ehden365-side-handle left" id="ehden365-open-cherrypick" aria-expanded="false">cherrypick</button>
  <button type="button" class="ehden365-bottom-handle" id="ehden365-open-months" aria-expanded="false">12 Months of Ehden - Limited Releases</button>
  <button type="button" class="ehden365-side-handle right formulas" id="ehden365-open-formulas" aria-expanded="false">formulas</button>
  <button type="button" class="ehden365-side-handle right contact" id="ehden365-open-contact" aria-expanded="false">contact</button>

  <aside id="ehden365-panel-months" class="ehden365-bottom-panel" aria-label="12 Months collection">
    <div class="ehden365-months-media-wrap">
      <img id="ehden365-months-image" src="<?php echo esc_url($months_panel_image); ?>" usemap="#ehden365-months-map" alt="12 Months of Ehden" loading="lazy" decoding="async" />
      <map name="ehden365-months-map" id="ehden365-months-map">
        <area shape="rect" coords="0,0,1230,1230" href="#" data-open-months-edition="edition12" alt="2019 Release" />
        <area shape="rect" coords="1230,0,2460,1230" href="#" data-open-months-edition="edition24" alt="2026 Release" />
      </map>
    </div>
  </aside>

  <aside id="ehden365-panel-cherrypick" class="ehden365-side-panel left" aria-label="Cherrypick tags">
    <div class="ehden365-panel-head">
      <strong>cherrypick</strong>
      <button type="button" data-clear-tags>clear</button>
    </div>
    <div class="ehden365-panel-summary">
      <span id="ehden365-active-season" class="ehden365-summary-label">all</span>
      <span id="ehden365-active-count" class="ehden365-summary-count">0</span>
    </div>
    <div class="ehden365-cherry-controls">
      <div class="ehden365-filter-group">
        <span class="ehden365-filter-label">sort</span>
        <div class="ehden365-filter-chips" role="group" aria-label="Sort mode in cherrypick">
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort is-active" data-sort-mode="random">random</button>
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort" data-sort-mode="datalandia">datalandia</button>
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort" data-sort-mode="color">color</button>
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort" data-sort-mode="time">time</button>
        </div>
      </div>
      <div class="ehden365-filter-group season-pie-group">
        <span class="ehden365-filter-label">season</span>
        <div class="ehden365-season-pie-container">
          <div id="ehden365-season-tooltip" class="ehden365-season-tooltip"></div>
          <svg class="ehden365-season-pie" viewBox="0 0 100 100" width="160" height="160">
            <!-- Winter: Dec-Feb (Top Right) -->
            <path d="M 50,50 L 50,5 A 45,45 0 0 1 95,50 Z" class="ehden365-season-segment winter" data-season-mode="winter" data-season-label="winter" />
            <!-- Spring: Mar-May (Bottom Right) -->
            <path d="M 50,50 L 95,50 A 45,45 0 0 1 50,95 Z" class="ehden365-season-segment spring" data-season-mode="spring" data-season-label="spring" />
            <!-- Summer: Jun-Aug (Bottom Left) -->
            <path d="M 50,50 L 50,95 A 45,45 0 0 1 5,50 Z" class="ehden365-season-segment summer" data-season-mode="summer" data-season-label="summer" />
            <!-- Fall: Sep-Nov (Top Left) -->
            <path d="M 50,50 L 5,50 A 45,45 0 0 1 50,5 Z" class="ehden365-season-segment fall" data-season-mode="fall" data-season-label="fall" />
            <!-- Center: All -->
            <circle cx="50" cy="50" r="18" class="ehden365-season-segment all is-active" data-season-mode="all" data-season-label="reset" />
            <text x="50" y="52" text-anchor="middle" font-size="6" class="ehden365-reset-text" pointer-events="none">RESET</text>
          </svg>
        </div>
      </div>
      <div class="ehden365-filter-group super-day-group">
        <span class="ehden365-filter-label">time of day</span>
        <div class="ehden365-super-day-container">
          <div id="ehden365-time-tooltip" class="ehden365-season-tooltip"></div>
          <div class="ehden365-super-day-bar">
            <!-- Night (Left): 2 units -->
            <button type="button" class="ehden365-time-segment night" style="flex: 2;" data-time-mode="night" data-time-label="night"></button>
            <!-- Dawn: 1 unit -->
            <button type="button" class="ehden365-time-segment dawn" style="flex: 1;" data-time-mode="dawn" data-time-label="dawn"></button>
            <!-- Day: 4 units -->
            <button type="button" class="ehden365-time-segment day" style="flex: 4;" data-time-mode="day" data-time-label="daytime"></button>
            <!-- Dusk: 1 unit -->
            <button type="button" class="ehden365-time-segment dusk" style="flex: 1;" data-time-mode="dusk" data-time-label="dusk"></button>
            <!-- Night (Right): 2 units -->
            <button type="button" class="ehden365-time-segment night" style="flex: 2;" data-time-mode="night" data-time-label="night"></button>
          </div>
        </div>
      </div>
      <div class="ehden365-filter-group">
        <span class="ehden365-filter-label">month</span>
        <div id="ehden365-month-filters" class="ehden365-filter-chips" role="group" aria-label="Month filter"></div>
      </div>
    </div>
    <p class="ehden365-panel-note">Keyword cloud from CSV metadata in current active set.</p>
    <div id="ehden365-tag-cloud" class="ehden365-tag-cloud"></div>
  </aside>

  <aside id="ehden365-panel-formulas" class="ehden365-side-panel right" aria-label="Formulas controls">
    <div id="ehden365-pricing-table-wrap"></div>
  </aside>

  <aside id="ehden365-panel-contact" class="ehden365-side-panel right" aria-label="Contact">
    <div class="ehden365-panel-head"><strong>contact</strong></div>
    <p>For private curation and custom print requests:</p>
    <p><a href="mailto:info@ehden365.com">info@ehden365.com</a></p>
    <p><a href="https://wa.me/9613001011" target="_blank" rel="noopener">WhatsApp</a></p>
  </aside>

  <div id="ehden365-modal-backdrop" class="ehden365-modal-backdrop" hidden></div>

  <section id="ehden365-modal-enjoy" class="ehden365-modal" hidden>
    <header><h3>Enjoy</h3><button type="button" data-close-modal>&times;</button></header>
    <p>Images you enjoyed this session.</p>
    <div id="ehden365-enjoy-list" class="ehden365-modal-grid"></div>
  </section>

  <section id="ehden365-modal-decide" class="ehden365-modal" hidden>
    <header>
      <div style="display: flex; align-items: center; gap: 12px;">
        <h3>decide</h3>
        <button type="button" data-open-modal="have" style="border: 1px solid #2f79da; background: rgba(33,79,154,.3); color: #7ec3ff; border-radius: 8px; padding: 4px 10px; font-size: 11px; cursor: pointer;">Ready to Order</button>
      </div>
      <button type="button" id="ehden365-clear-selection" data-clear-selection class="ehden365-clear-selection">clear selection</button>
    </header>
    <div id="ehden365-decide-list" class="ehden365-modal-grid"></div>
  </section>

  <section id="ehden365-modal-have" class="ehden365-modal ehden365-modal-have" hidden>
    <header><h3>Have</h3><button type="button" data-close-modal>&times;</button></header>
    <div class="ehden365-have-customer-info" style="margin-bottom: 12px; display: grid; gap: 8px;">
      <input type="text" id="ehden365-have-name" placeholder="Your Name (Required)" style="border: 1px solid rgba(255,255,255,.25); border-radius: 8px; background: rgba(6,14,22,.65); color: #eff5f9; padding: 10px 12px; width: 100%; font-size: 14px;" />
      <div id="ehden365-have-total" style="font-size: 18px; font-weight: 700; color: #7ec3ff; padding: 4px 2px;">Total: $0</div>
    </div>

    <div id="ehden365-have-list" class="ehden365-have-list">
      <!-- Per-item rows will be injected here -->
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
      <button type="button" id="ehden365-have-submit" class="ehden365-buy-submit" disabled>Order via WhatsApp</button>
      <button type="button" id="ehden365-have-email" class="ehden365-buy-submit" style="background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.2);" disabled>Send via Email</button>
    </div>
    <p style="font-size: 11px; color: rgba(255,255,255,.5); margin-top: 12px; text-align: center;">Cash on Delivery. Each item can be customized individually.</p>
  </section>

  <section id="ehden365-modal-preview" class="ehden365-modal ehden365-modal-preview" hidden>
    <header><h3 id="ehden365-preview-title">Moment</h3><button type="button" data-close-modal>&times;</button></header>
    <div class="ehden365-preview-body">
      <img id="ehden365-preview-image" src="" alt="" loading="lazy" decoding="async" />
      <p id="ehden365-preview-meta" class="ehden365-panel-note"></p>
      <div class="ehden365-preview-actions">
        <button type="button" id="ehden365-preview-keep">Keep</button>
        <button type="button" id="ehden365-preview-drop">Drop</button>
        <button type="button" id="ehden365-preview-have">Have</button>
        <a id="ehden365-preview-open" href="#" target="_blank" rel="noopener">Product Page</a>
      </div>
    </div>
  </section>

  <section id="ehden365-modal-monthsprints" class="ehden365-modal ehden365-modal-monthsprints" hidden aria-label="12 Months of Ehden collection">
    <div class="ehden365-monthsprints-page">
      <nav class="ehden365-monthsprints-tabs" role="tablist">
        <?php foreach ($months_editions as $key => $edition): ?>
          <button type="button" class="ehden365-monthsprints-tab<?php echo ($key === $months_default_edition) ? ' is-active' : ''; ?>" data-months-edition="<?php echo esc_attr($key); ?>" role="tab" aria-selected="<?php echo ($key === $months_default_edition) ? 'true' : 'false'; ?>">
            <?php echo esc_html($edition['label']); ?>
          </button>
        <?php endforeach; ?>
      </nav>
      <div class="ehden365-monthsprints-layout">
        <div class="ehden365-monthsprints-asset-slot">
          <div class="ehden365-monthsprints-asset-media">
            <img id="ehden365-monthsprints-image" src="<?php echo esc_url($months_default['image']); ?>" data-fallback="<?php echo esc_url($months_default['fallback']); ?>" alt="<?php echo esc_attr($months_default['alt']); ?>" loading="eager" decoding="async" />
            <button type="button" id="ehden365-monthsprints-zoom" class="ehden365-monthsprints-zoom" aria-label="Hold to zoom">
              <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
            </button>
          </div>
          <div class="ehden365-monthsprints-asset-meta">
            <span id="ehden365-monthsprints-price" class="ehden365-monthsprints-price-tag"><?php echo esc_html($months_default['price']); ?></span>
            <div class="ehden365-monthsprints-asset-actions">
              <a href="mailto:orders@ehden365.com?subject=12%20Months%20of%20Ehden%20Inquiry" class="ehden365-preview-actions ehden365-monthsprints-action inquire">Inquire</a>

              <a href="https://wa.me/9613001011" target="_blank" rel="noopener" class="ehden365-preview-actions ehden365-monthsprints-action buy">WhatsApp</a>
            </div>
          </div>
        </div>
        <div class="ehden365-monthsprints-block">
          <div id="ehden365-monthsprints-copy" class="ehden365-monthsprints-copy">
            <?php foreach ($months_default['copy'] as $paragraph): ?>
              <p><?php echo esc_html($paragraph); ?></p>
            <?php endforeach; ?>
          </div>
          <h4 id="ehden365-monthsprints-owners-heading"><?php echo esc_html($months_default['owners_heading']); ?></h4>
          <ol id="ehden365-monthsprints-owner-list" class="ehden365-monthsprints-owner-list">
            <?php foreach ($months_default['owners'] as $owner): ?>
              <li><?php echo esc_html($owner); ?></li>
            <?php endforeach; ?>
          </ol>
          <p id="ehden365-monthsprints-owner-empty" class="ehden365-monthsprints-owner-empty" <?php echo empty($months_default['owners']) ? '' : 'hidden'; ?>><?php echo esc_html($months_default['owners_empty']); ?></p>
        </div>
      </div>
    </div>
  </section>

  <section id="ehden365-thumb-viewer" class="ehden365-thumb-viewer" hidden aria-label="Image viewer">
    <div class="ehden365-thumb-viewer-panel">
      <div class="ehden365-thumb-viewer-media">
        <img id="ehden365-thumb-viewer-image" src="" alt="" loading="eager" decoding="async" draggable="false" />
        <div class="ehden365-thumb-viewer-overlay">
          <div class="ehden365-thumb-viewer-info">
            <div id="ehden365-thumb-viewer-title" class="ehden365-thumb-viewer-title"></div>
            <div id="ehden365-thumb-viewer-meta" class="ehden365-thumb-viewer-meta"></div>
          </div>
          <div class="ehden365-thumb-viewer-side-actions">
            <button type="button" id="ehden365-thumb-viewer-keep" class="ehden365-thumb-viewer-action keep">keep</button>
            <button type="button" id="ehden365-thumb-viewer-drop" class="ehden365-thumb-viewer-action drop">drop</button>
          </div>
        </div>
      </div>
    </div>
  </section>

  <div id="ehden365-toast" class="ehden365-toast" hidden></div>
  <div id="ehden365-hover-balloon" class="ehden365-hover-balloon" hidden>
    <img id="ehden365-hover-balloon-thumb" class="ehden365-hover-balloon-thumb" alt="" loading="lazy" decoding="async" />
    <div class="ehden365-hover-balloon-lines" aria-label="Wall quick actions">
      <div class="ehden365-hover-line add">
        <span class="ehden365-hover-line-icon" aria-hidden="true">
          <svg width="12" height="12" viewBox="0 0 24 24" focusable="false" aria-hidden="true" style="width:12px;height:12px;display:block;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
        </span>
        <span>long press=add</span>
      </div>
      <div class="ehden365-hover-line preview">
        <span class="ehden365-hover-line-icon eye" aria-hidden="true">
          <svg width="12" height="12" viewBox="0 0 24 24" focusable="false" aria-hidden="true" style="width:12px;height:12px;display:block;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;">
            <path d="M2 12c2.8-4 6.3-6 10-6s7.2 2 10 6c-2.8 4-6.3 6-10 6s-7.2-2-10-6z"></path>
            <circle cx="12" cy="12" r="2.6"></circle>
          </svg>
        </span>
        <span>click=preview</span>
      </div>
      <div class="ehden365-hover-line seen">
        <span class="ehden365-hover-line-icon" aria-hidden="true">
          <svg width="12" height="12" viewBox="0 0 24 24" focusable="false" aria-hidden="true" style="width:12px;height:12px;display:block;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
            <line x1="3" y1="21" x2="21" y2="3"></line>
          </svg>
        </span>
        <span>double-click=seen</span>
      </div>
    </div>
  </div>

  <script id="ehden365-monthsprints-editions-json" type="application/json"><?php echo wp_json_encode($months_editions); ?></script>
  <script id="ehden365-wall-json" type="application/json"><?php echo wp_json_encode($items); ?></script>
</section>

<?php
$css_file = dirname(__FILE__) . '/wamadat-wall.css';
$js_file = dirname(__FILE__) . '/wamadat-wall.js';
$css_ver = file_exists($css_file) ? (string)filemtime($css_file) : '1.0.0';
$js_ver = file_exists($js_file) ? (string)filemtime($js_file) : '1.0.0';
$css_url = content_url('mu-plugins/wamadat-wall.css') . '?v=' . $css_ver;
$js_url = content_url('mu-plugins/wamadat-wall.js') . '?v=' . $js_ver;
?>
<link rel="stylesheet" href="<?php echo esc_url($css_url); ?>" />
<script src="<?php echo esc_url($js_url); ?>" defer></script>

<?php
    return ob_get_clean();
});
