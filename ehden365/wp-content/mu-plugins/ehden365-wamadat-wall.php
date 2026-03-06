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
    $splash_version = '20260306-anim-splash-v1';
    $splash_markup = '';
    if (shortcode_exists('ehden365_animation_studio')) {
        $splash_markup = trim((string) do_shortcode('[ehden365_animation_studio]'));
    }
    $splash_enabled = ($splash_markup !== '');

    ob_start();
    ?>
<section id="ehden365-wall-app" class="ehden365-wall-app" data-base-print="<?php echo esc_attr((string)$base_print); ?>" data-base-frame="<?php echo esc_attr((string)$base_frame); ?>" data-splash-enabled="<?php echo $splash_enabled ? '1' : '0'; ?>" data-splash-version="<?php echo esc_attr($splash_version); ?>">
  <section id="ehden365-entry-splash" class="ehden365-entry-splash" role="dialog" aria-modal="true" aria-labelledby="ehden365-entry-splash-title" aria-hidden="true" hidden>
    <div class="ehden365-entry-splash-shell">
      <h2 id="ehden365-entry-splash-title" class="ehden365-entry-splash-title">Welcome to Wamadat</h2>
      <div class="ehden365-entry-splash-media">
        <?php if ($splash_enabled): ?>
          <?php echo $splash_markup; ?>
        <?php else: ?>
          <div class="ehden365-entry-splash-fallback">Wamadat Wall</div>
        <?php endif; ?>
      </div>
      <div class="ehden365-entry-splash-actions">
        <button type="button" id="ehden365-entry-enter" class="ehden365-entry-splash-btn primary">enter wall</button>
        <button type="button" id="ehden365-entry-skip" class="ehden365-entry-splash-btn ghost">skip</button>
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
  <button type="button" class="ehden365-side-handle right formulas" id="ehden365-open-formulas" aria-expanded="false">formulas</button>
  <button type="button" class="ehden365-side-handle right contact" id="ehden365-open-contact" aria-expanded="false">contact</button>

  <aside id="ehden365-panel-cherrypick" class="ehden365-side-panel left" aria-label="Cherrypick tags">
    <div class="ehden365-panel-head">
      <strong>cherrypick</strong>
      <button type="button" data-clear-tags>clear</button>
    </div>
    <div class="ehden365-cherry-controls">
      <div class="ehden365-filter-group">
        <span class="ehden365-filter-label">sort</span>
        <div class="ehden365-filter-chips" role="group" aria-label="Sort mode in cherrypick">
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort is-active" data-sort-mode="random">random</button>
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort" data-sort-mode="color">color</button>
          <button type="button" class="ehden365-filter-chip ehden365-zoom-sort" data-sort-mode="time">time</button>
        </div>
      </div>
      <div class="ehden365-filter-group">
        <span class="ehden365-filter-label">season</span>
        <div class="ehden365-filter-chips" role="group" aria-label="Season filter">
          <button type="button" class="ehden365-filter-chip is-active" data-season-mode="all">all</button>
          <button type="button" class="ehden365-filter-chip" data-season-mode="winter">winter</button>
          <button type="button" class="ehden365-filter-chip" data-season-mode="spring">spring</button>
          <button type="button" class="ehden365-filter-chip" data-season-mode="summer">summer</button>
          <button type="button" class="ehden365-filter-chip" data-season-mode="fall">fall</button>
        </div>
      </div>
      <div class="ehden365-filter-group">
        <span class="ehden365-filter-label">time</span>
        <div class="ehden365-filter-chips" role="group" aria-label="Time filter">
          <button type="button" class="ehden365-filter-chip is-active" data-time-mode="all">all</button>
          <button type="button" class="ehden365-filter-chip" data-time-mode="day">day</button>
          <button type="button" class="ehden365-filter-chip" data-time-mode="night">night</button>
          <button type="button" class="ehden365-filter-chip" data-time-mode="twilight">twilight</button>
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
    <p><a href="mailto:alexy.frangieh@gmail.com">alexy.frangieh@gmail.com</a></p>
    <p><a href="https://wa.me/96171526365" target="_blank" rel="noopener">WhatsApp</a></p>
  </aside>

  <div id="ehden365-modal-backdrop" class="ehden365-modal-backdrop" hidden></div>

  <section id="ehden365-modal-enjoy" class="ehden365-modal" hidden>
    <header><h3>Enjoy</h3><button type="button" data-close-modal>&times;</button></header>
    <p>Images you enjoyed this session.</p>
    <div id="ehden365-enjoy-list" class="ehden365-modal-grid"></div>
  </section>

  <section id="ehden365-modal-decide" class="ehden365-modal" hidden>
    <header><h3>decide</h3><button type="button" id="ehden365-clear-selection" data-clear-selection class="ehden365-clear-selection">clear selection</button></header>
    <div id="ehden365-decide-list" class="ehden365-modal-grid"></div>
  </section>

  <section id="ehden365-modal-have" class="ehden365-modal" hidden>
    <header><h3>Have</h3><button type="button" data-close-modal>&times;</button></header>
    <p id="ehden365-have-count">0 selected</p>
    <div class="ehden365-buy-controls">
      <label>Size
        <select id="ehden365-have-size">
          <option value="a4">25x35cm</option>
          <option value="a3">35x50cm</option>
          <option value="a2">50x70cm</option>
        </select>
      </label>
      <label>Quantity
        <select id="ehden365-have-qty">
          <option value="1">1</option>
          <option value="2">2</option>
          <option value="3">3</option>
          <option value="4">4</option>
        </select>
      </label>
      <label>Framed
        <select id="ehden365-have-framed">
          <option value="no">No</option>
          <option value="yes">Yes</option>
        </select>
      </label>
      <label id="ehden365-have-frame-wrap">Frame Color
        <select id="ehden365-have-frame-color">
          <option value="wood">Wood</option>
          <option value="black">Black</option>
          <option value="brown">Brown</option>
        </select>
      </label>
    </div>
    <button type="button" id="ehden365-have-submit" class="ehden365-buy-submit" disabled>Add Shortlist To Cart</button>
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
        <span class="ehden365-hover-line-icon" aria-hidden="true">&#10003;</span>
        <span>long press=add</span>
      </div>
      <div class="ehden365-hover-line preview">
        <span class="ehden365-hover-line-icon eye" aria-hidden="true">
          <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
            <path d="M2 12c2.8-4 6.3-6 10-6s7.2 2 10 6c-2.8 4-6.3 6-10 6s-7.2-2-10-6z"></path>
            <circle cx="12" cy="12" r="2.6"></circle>
          </svg>
        </span>
        <span>click=preview</span>
      </div>
      <div class="ehden365-hover-line seen">
        <span class="ehden365-hover-line-icon" aria-hidden="true">&times;</span>
        <span>double-click=seen</span>
      </div>
    </div>
  </div>

  <script id="ehden365-wall-json" type="application/json"><?php echo wp_json_encode($items); ?></script>
</section>

<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=IBM+Plex+Sans:wght@400;500;600&display=swap');

html, body { margin: 0 !important; padding: 0 !important; overflow-x: hidden !important; }
html.admin-bar, body.admin-bar { margin-top: 0 !important; }
body.ehden365-wall-page {
  background: radial-gradient(1200px 700px at 20% -10%, #28455f 0%, #0a1925 45%, #050b12 100%) !important;
  color: #e9eff4;
  font-family: 'IBM Plex Sans', sans-serif;
}
body.ehden365-wall-page #wpadminbar,
body.ehden365-wall-page #masthead,
body.ehden365-wall-page .site-header,
body.ehden365-wall-page .storefront-primary-navigation,
body.ehden365-wall-page .primary-navigation,
body.ehden365-wall-page .main-navigation,
body.ehden365-wall-page .handheld-navigation,
body.ehden365-wall-page .entry-header,
body.ehden365-wall-page .storefront-breadcrumb,
body.ehden365-wall-page #secondary,
body.ehden365-wall-page #colophon,
body.ehden365-wall-page .site-footer { display: none !important; }
body.ehden365-wall-page,
body.ehden365-wall-page .site,
body.ehden365-wall-page .site-content,
body.ehden365-wall-page .col-full,
body.ehden365-wall-page .content-area,
body.ehden365-wall-page .site-main,
body.ehden365-wall-page .hentry,
body.ehden365-wall-page .entry-content {
  margin: 0 !important;
  padding: 0 !important;
  width: 100vw !important;
  max-width: none !important;
  min-height: 100vh !important;
}

.ehden365-wall-app {
  --tile-width: 132;
  --tile-height: 88;
  --seen-icon-size: 120px;
  position: relative;
  min-height: 100vh;
}
body.ehden365-wall-page.ehden365-splash-open {
  overflow: hidden !important;
}
.ehden365-wall-app.is-splash-open .ehden365-wall-scroll {
  overflow: hidden;
}
.ehden365-entry-splash {
  position: fixed;
  inset: 0;
  z-index: 13100;
  display: grid;
  place-items: center;
  padding: clamp(10px, 2vw, 20px);
  background: radial-gradient(900px 520px at 50% 18%, rgba(26, 61, 86, .72) 0%, rgba(5, 11, 17, .94) 62%, rgba(2, 6, 10, .98) 100%);
  backdrop-filter: blur(4px);
  opacity: 0;
  transition: opacity .24s ease;
}
.ehden365-entry-splash.is-visible {
  opacity: 1;
}
.ehden365-entry-splash-shell {
  width: min(1320px, 96vw);
  max-height: min(96vh, 980px);
  border-radius: 16px;
  border: 1px solid rgba(180, 224, 251, .28);
  background: linear-gradient(165deg, rgba(8, 21, 32, .8), rgba(5, 12, 19, .74));
  box-shadow: 0 30px 82px rgba(0,0,0,.54), 0 0 0 1px rgba(255,255,255,.1) inset;
  overflow: hidden;
  display: grid;
  grid-template-rows: auto 1fr auto;
}
.ehden365-entry-splash-title {
  margin: 0;
  padding: 10px 12px 8px;
  text-align: center;
  font-family: 'Space Grotesk', sans-serif;
  font-size: clamp(13px, 1.6vw, 18px);
  letter-spacing: .08em;
  text-transform: uppercase;
  color: rgba(234, 245, 252, .88);
}
.ehden365-entry-splash-media {
  min-height: 0;
  overflow: hidden;
  display: grid;
  place-items: center;
}
.ehden365-entry-splash-media .ehden365-animation-studio {
  width: 100% !important;
  max-width: none !important;
  margin: 0 !important;
  border-radius: 0 !important;
  min-height: 0 !important;
  --ehden365-crop-top-pct: 0 !important;
  --ehden365-crop-bottom-pct: 0 !important;
}
.ehden365-entry-splash-media .ehden365-animation-stage {
  width: auto !important;
  max-width: 100% !important;
  max-height: 100% !important;
  margin: 0 !important;
}
.ehden365-entry-splash-media .ehden365-animation-viewport {
  width: 100% !important;
  max-width: 100% !important;
}
.ehden365-entry-splash-media .ehden365-animation-studio > h2,
.ehden365-entry-splash-media .ehden365-animation-studio > p,
.ehden365-entry-splash-media .ehden365-animation-controls,
.ehden365-entry-splash-media .ehden365-transition-picker,
.ehden365-entry-splash-media .ehden365-animation-scrub,
.ehden365-entry-splash-media .ehden365-animation-caption,
.ehden365-entry-splash-media .ehden365-animation-nav-slot {
  display: none !important;
}
.ehden365-entry-splash-fallback {
  min-height: 40vh;
  display: grid;
  place-items: center;
  font-family: 'Space Grotesk', sans-serif;
  font-size: clamp(24px, 4vw, 44px);
  letter-spacing: .12em;
  text-transform: uppercase;
  color: #f2f8fc;
}
.ehden365-entry-splash-actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 12px 12px;
  background: linear-gradient(180deg, rgba(4, 10, 16, 0), rgba(4, 10, 16, .52));
}
.ehden365-entry-splash-btn {
  border-radius: 999px;
  border: 1px solid rgba(167, 213, 239, .55);
  padding: 9px 14px;
  font-family: 'Space Grotesk', sans-serif;
  font-size: 12px;
  letter-spacing: .06em;
  text-transform: lowercase;
  cursor: pointer;
}
.ehden365-entry-splash-btn.primary {
  background: linear-gradient(130deg, #2f79da, #5fa7ff);
  color: #03111b;
  border-color: rgba(180, 232, 255, .9);
}
.ehden365-entry-splash-btn.ghost {
  background: rgba(7, 22, 34, .74);
  color: #e8f4fc;
}
.ehden365-wall-scroll {
  position: relative;
  overflow-y: auto;
  overflow-x: hidden;
  min-height: 100vh;
  scrollbar-width: thin;
  scrollbar-color: rgba(202, 213, 224, .4) transparent;
}
.ehden365-wall-grid {
  display: grid;
  gap: 0;
  padding: 0;
  align-content: start;
}
.ehden365-tile {
  position: relative;
  aspect-ratio: 3 / 2;
  border: 2px solid #000;
  border-radius: 0;
  overflow: hidden;
  box-shadow: none;
  background: #000;
  isolation: isolate;
  box-sizing: border-box;
}
.ehden365-tile-link {
  width: 100%;
  height: 100%;
  display: block;
  appearance: none;
  -webkit-appearance: none;
  border: none;
  margin: 0;
  padding: 0;
  background: transparent;
  cursor: pointer;
}
.ehden365-hover-indicator {
  position: absolute;
  inset: 0;
  box-shadow: inset 0 0 0 2px rgba(255,255,255,.9);
  opacity: 0;
  transition: opacity .12s ease;
  z-index: 1;
  pointer-events: none;
}
.ehden365-tile.is-hover-cue .ehden365-hover-indicator {
  opacity: 1;
}
.ehden365-tile.is-shortlisted::before {
  content: '';
  position: absolute;
  inset: 0;
  box-shadow: inset 0 0 0 3px #22c55e;
  z-index: 2;
  pointer-events: none;
}
.ehden365-tile.is-seen::after {
  content: '';
  position: absolute;
  inset: 0;
  box-shadow: inset 0 0 0 3px #9f111d;
  z-index: 2;
  pointer-events: none;
}
.ehden365-seen-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, .74);
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity .14s ease;
  pointer-events: none;
}
.ehden365-seen-overlay svg {
  width: var(--seen-icon-size);
  height: var(--seen-icon-size);
  stroke: #4a4a4a;
  stroke-width: 2.2;
  fill: none;
  opacity: .95;
}
.ehden365-tile.is-seen .ehden365-seen-overlay {
  opacity: 1;
}
.ehden365-tile img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transform: none;
}

.ehden365-top-tabs {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 9800;
  display: flex;
  justify-content: center;
  gap: 8px;
  padding-top: 0;
  pointer-events: none;
}
.ehden365-top-tab {
  pointer-events: auto;
  margin-top: 0;
  border: none;
  border-radius: 0 0 14px 14px;
  padding: 10px 18px;
  font-family: 'Space Grotesk', sans-serif;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: .04em;
  text-transform: none;
  cursor: pointer;
  color: #f7fbff;
  box-shadow: 0 10px 30px rgba(0,0,0,.35);
}
.ehden365-top-tab.tab-enjoy { background: linear-gradient(140deg, #9b1d2f, #d83a4a); }
.ehden365-top-tab.tab-decide { background: linear-gradient(140deg, #12724e, #2bad6f); }
.ehden365-top-tab.tab-have { background: linear-gradient(140deg, #214f9a, #2f79da); }
.ehden365-top-tab.tab-decide { position: relative; }
.ehden365-top-tab.tab-decide.genie-hint {
  animation: ehden365-decide-pulse .5s ease-in-out 6;
}
.ehden365-top-tab.tab-decide.genie-hint::after {
  content: '';
  position: absolute;
  width: 14px;
  height: 14px;
  left: 50%;
  top: calc(100% + 4px);
  transform: translateX(-50%);
  border-radius: 999px;
  background: radial-gradient(circle at 30% 30%, #eafff0 0%, #75ff9f 35%, #28c96d 100%);
  box-shadow: 0 0 0 3px rgba(255,255,255,.28), 0 0 30px rgba(67, 255, 152, .72);
  animation: ehden365-genie-dot .5s ease-in-out 6;
  pointer-events: none;
}
@keyframes ehden365-decide-pulse {
  0% {
    transform: translateY(0) scale(1, 1);
    box-shadow: 0 10px 30px rgba(0,0,0,.35);
    filter: brightness(1);
  }
  50% {
    transform: translateY(-4px) scale(1.22, 1.22);
    box-shadow: 0 18px 36px rgba(0,0,0,.46), 0 0 36px rgba(74, 240, 140, .74), 0 0 0 3px rgba(117,255,159,.52);
    filter: brightness(1.22);
  }
  100% {
    transform: translateY(0) scale(1, 1);
    box-shadow: 0 10px 30px rgba(0,0,0,.35);
    filter: brightness(1);
  }
}
@keyframes ehden365-genie-dot {
  0% { opacity: .25; transform: translate(-50%, -8px) scale(.55); }
  50% { opacity: 1; transform: translate(-50%, 0) scale(1.4); }
  100% { opacity: .25; transform: translate(-50%, 9px) scale(.65); }
}
.ehden365-zoom-dock {
  position: fixed;
  bottom: 10px;
  left: 10px;
  z-index: 9801;
  display: flex;
  align-items: center;
  gap: 7px;
  padding: 6px 8px;
  border-radius: 15px;
  background: linear-gradient(135deg, rgba(9, 21, 30, .9), rgba(11, 33, 46, .85));
  border: 1px solid rgba(158, 222, 255, .36);
  box-shadow: 0 12px 26px rgba(0,0,0,.38), 0 0 22px rgba(91, 191, 255, .22);
}
.ehden365-photo-count {
  display: block;
  font-size: 10px;
  color: rgba(218, 238, 250, .95);
  line-height: 1.15;
  letter-spacing: .01em;
}
.ehden365-zoom-sorts {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-wrap: wrap;
}
.ehden365-zoom-sort {
  appearance: none;
  -webkit-appearance: none;
  border: 1px solid rgba(183, 223, 246, .35);
  background: rgba(7, 23, 34, .72);
  color: rgba(214, 236, 250, .92);
  border-radius: 8px;
  font-size: 9px;
  line-height: 1;
  padding: 3px 5px;
  letter-spacing: .01em;
  cursor: pointer;
}
.ehden365-zoom-sort.is-active {
  border-color: rgba(79, 208, 255, .9);
  color: #f6fcff;
  background: rgba(18, 71, 101, .9);
}

.ehden365-side-handle {
  position: fixed;
  z-index: 9800;
  border: none;
  color: #eaf2f8;
  cursor: pointer;
  font-family: 'Space Grotesk', sans-serif;
  text-transform: lowercase;
  letter-spacing: .08em;
  font-size: 12px;
  padding: 11px 12px;
  background: rgba(6, 14, 22, .94);
}
.ehden365-side-handle.left {
  top: 50%;
  left: 0;
  transform: translateY(-50%);
  writing-mode: vertical-rl;
  text-orientation: mixed;
  border-radius: 0 12px 12px 0;
  background: linear-gradient(180deg, #6f2bda 0%, #4a1997 100%);
}
.ehden365-side-handle.right {
  right: 0;
  writing-mode: vertical-rl;
  text-orientation: mixed;
  border-radius: 12px 0 0 12px;
}
.ehden365-side-handle.formulas { top: 24%; }
.ehden365-side-handle.contact { top: 58%; }

.ehden365-side-panel {
  position: fixed;
  top: 0;
  bottom: 0;
  width: min(340px, 78vw);
  z-index: 67;
  padding: 22px 18px;
  background: linear-gradient(180deg, rgba(7,17,28,.96) 0%, rgba(7,16,26,.88) 100%);
  backdrop-filter: blur(8px);
  box-shadow: 0 18px 46px rgba(0,0,0,.45);
  overflow-y: auto;
  transition: transform .24s ease;
}
#ehden365-panel-cherrypick {
  top: 50%;
  bottom: auto;
  max-height: min(70vh, 620px);
  border-top-right-radius: 14px;
  border-bottom-right-radius: 14px;
  padding-left: 66px;
}
.ehden365-side-panel.left { left: 0; transform: translateX(-100%); border-right: 1px solid rgba(255,255,255,.16); }
.ehden365-side-panel.right { right: 0; transform: translateX(100%); border-left: 1px solid rgba(255,255,255,.16); }
.ehden365-side-panel.open.left,
.ehden365-side-panel.open.right { transform: translateX(0); }
#ehden365-panel-cherrypick.ehden365-side-panel.left {
  transform: translateX(calc(-100% - 16px)) translateY(-50%);
}
#ehden365-panel-cherrypick.ehden365-side-panel.open.left {
  transform: translateX(0) translateY(-50%);
}
.ehden365-panel-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.ehden365-panel-head strong { font-family: 'Space Grotesk', sans-serif; letter-spacing: .06em; text-transform: lowercase; }
.ehden365-panel-head button { border: 1px solid rgba(255,255,255,.35); background: transparent; color: #f0f4f7; border-radius: 7px; padding: 4px 8px; cursor: pointer; }
.ehden365-panel-note { margin: 0 0 8px; font-size: 12px; color: #bbcad7; }

.ehden365-cherry-controls {
  display: grid;
  gap: 8px;
  margin: 0 0 10px;
}
.ehden365-filter-group {
  display: grid;
  gap: 4px;
}
.ehden365-filter-label {
  font-size: 10px;
  letter-spacing: .05em;
  text-transform: lowercase;
  color: rgba(195, 219, 236, .9);
}
.ehden365-filter-chips {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-wrap: wrap;
}
.ehden365-filter-chip {
  appearance: none;
  -webkit-appearance: none;
  border: 1px solid rgba(183, 223, 246, .35);
  background: rgba(7, 23, 34, .72);
  color: rgba(214, 236, 250, .92);
  border-radius: 8px;
  font-size: 9px;
  line-height: 1;
  padding: 3px 5px;
  letter-spacing: .01em;
  cursor: pointer;
}
.ehden365-filter-chip.is-active {
  border-color: rgba(79, 208, 255, .9);
  color: #f6fcff;
  background: rgba(18, 71, 101, .9);
}

.ehden365-tag-cloud { display: flex; flex-wrap: wrap; gap: 8px; }
.ehden365-tag {
  border: 1px solid rgba(255,255,255,.25);
  background: rgba(12,24,37,.72);
  color: #edf4fa;
  border-radius: 999px;
  padding: 5px 10px;
  cursor: pointer;
  line-height: 1;
}
.ehden365-tag.active { background: #f4c147; color: #27180a; border-color: #f4c147; }

.ehden365-control { display: grid; gap: 6px; margin-bottom: 11px; font-size: 12px; }
.ehden365-control select,
.ehden365-control input[type='range'] {
  width: 100%;
  border: 1px solid rgba(255,255,255,.25);
  border-radius: 8px;
  background: rgba(6, 14, 22, .7);
  color: #eef4f9;
  padding: 7px 8px;
}
#ehden365-panel-formulas {
  background: #fff;
  color: #000;
  border-left: 1px solid #000;
  box-shadow: 0 18px 46px rgba(0,0,0,.28);
}
#ehden365-panel-formulas .ehden365-panel-note { color: #000; }
.ehden365-zoom-icon {
  appearance: none;
  -webkit-appearance: none;
  border: none;
  width: 32px;
  height: 32px;
  color: #04111a;
  flex: 0 0 auto;
  border-radius: 999px;
  background: radial-gradient(circle at 30% 30%, #d5f4ff 0%, #8edfff 58%, #56b9ec 100%);
  display: grid;
  place-items: center;
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.45), 0 6px 14px rgba(0,0,0,.28);
  cursor: pointer;
  padding: 0;
}
.ehden365-zoom-icon svg {
  width: 72%;
  height: 72%;
  fill: none;
  stroke: currentColor;
  stroke-width: 2.4;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.ehden365-pricing-table-wrap {
  display: grid;
  gap: 10px;
  color: #000;
}
.ehden365-pricing-table-wrap h4 {
  margin: 0 0 5px;
  font-size: 11px;
  letter-spacing: .04em;
  text-transform: uppercase;
  color: #000;
}
.ehden365-pricing-table-wrap table {
  width: 100%;
  border-collapse: collapse;
  font-size: 11px;
  background: #fff;
}
.ehden365-pricing-table-wrap th,
.ehden365-pricing-table-wrap td {
  border: 1px solid #000;
  padding: 4px 5px;
  text-align: center;
  color: #000;
}
.ehden365-pricing-table-wrap th {
  background: #f4f4f4;
}
.ehden365-pricing-table-wrap .ehden365-price-obscured {
  background: #000;
  color: #000;
  text-shadow: none;
  user-select: none;
}

.ehden365-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 75;
  background: rgba(2,7,13,.62);
  backdrop-filter: blur(3px);
  opacity: 1;
  transition: opacity .2s ease;
}
/* Override legacy moments styles that set .ehden365-modal display:none */
#ehden365-wall-app .ehden365-modal-backdrop,
#ehden365-wall-app .ehden365-modal {
  display: block;
}
#ehden365-wall-app .ehden365-modal-backdrop[hidden],
#ehden365-wall-app .ehden365-modal[hidden] {
  display: none !important;
}
.ehden365-modal {
  position: fixed;
  z-index: 76;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: min(900px, calc(100vw - 28px));
  max-height: calc(100vh - 34px);
  overflow: auto;
  background: linear-gradient(160deg, #102130 0%, #0b1824 100%);
  border: 1px solid rgba(255,255,255,.18);
  border-radius: 16px;
  padding: 14px;
  box-shadow: 0 24px 80px rgba(0,0,0,.55);
  opacity: 1;
  transition: opacity .2s ease, transform .2s ease;
}
.ehden365-modal.is-fading-out {
  opacity: 0;
  transform: translate(-50%, -46%) scale(.97);
  pointer-events: none;
}
.ehden365-modal-backdrop.is-fading-out {
  opacity: 0;
}
#ehden365-modal-decide {
  background: rgba(8,16,25,.58);
  backdrop-filter: blur(4px);
  border: 4px solid #22c55e;
  border-radius: 18px;
  box-shadow: 0 24px 70px rgba(0,0,0,.55), 0 0 0 1px rgba(255,255,255,.16) inset;
  width: min(98vw, 1920px);
  max-width: 98vw;
  height: auto;
  max-height: 94vh;
  padding: 8px 8px 10px;
  overflow-y: auto;
  overflow-x: hidden;
  scrollbar-width: thin;
  scrollbar-color: rgba(140, 255, 190, .7) rgba(8,16,25,.45);
}
#ehden365-modal-decide::-webkit-scrollbar { width: 8px; }
#ehden365-modal-decide::-webkit-scrollbar-track { background: rgba(8,16,25,.45); border-radius: 999px; }
#ehden365-modal-decide::-webkit-scrollbar-thumb { background: linear-gradient(180deg, rgba(154,255,202,.85), rgba(59,185,116,.95)); border-radius: 999px; }
.ehden365-modal header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.ehden365-modal h3 { margin: 0; font-family: 'Space Grotesk', sans-serif; letter-spacing: .06em; text-transform: uppercase; font-size: 14px; }
.ehden365-modal header button { border: none; background: transparent; color: #fff; font-size: 26px; line-height: 1; cursor: pointer; }
.ehden365-modal-grid {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 10px;
}
.ehden365-modal-card {
  border: 1px solid rgba(255,255,255,.16);
  border-radius: 10px;
  overflow: hidden;
  background: rgba(8,16,25,.75);
  width: auto;
  max-width: 320px;
}
.ehden365-modal-thumb {
  margin: 0;
  display: block;
  background: transparent;
  cursor: pointer;
  position: relative;
  overflow: hidden;
}
.ehden365-modal-card img {
  width: auto;
  max-width: 320px;
  height: auto;
  object-fit: contain;
  display: block;
}
.ehden365-modal-thumb-label {
  position: absolute;
  left: 7px;
  bottom: 7px;
  z-index: 2;
  font-family: 'Space Grotesk', sans-serif;
  font-size: 11px;
  line-height: 1;
  letter-spacing: .03em;
  color: #f4f9ff;
  background: rgba(2, 8, 14, .62);
  border: 1px solid rgba(255,255,255,.26);
  border-radius: 7px;
  padding: 4px 6px;
}
#ehden365-modal-decide .ehden365-modal-card img {
  width: 100%;
  max-width: 100%;
  height: auto;
  object-fit: contain;
  aspect-ratio: auto;
  -webkit-user-drag: none;
  user-drag: none;
  -webkit-user-select: none;
  user-select: none;
  pointer-events: none;
}
#ehden365-modal-decide .ehden365-modal-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 320px));
  justify-content: center;
  align-items: start;
  gap: 10px;
  margin-bottom: 10px;
}
#ehden365-modal-decide .ehden365-modal-card {
  width: 320px;
  max-width: min(320px, calc(100vw - 48px));
  flex: 0 0 auto;
  position: relative;
}
#ehden365-modal-decide .ehden365-modal-thumb {
  width: 100%;
}
.ehden365-modal-card-actions {
  position: absolute;
  top: 6px;
  right: 6px;
  display: flex;
  align-items: center;
  gap: 5px;
  z-index: 3;
}
.ehden365-modal-card-action {
  width: 20px;
  height: 20px;
  border: none;
  background: transparent;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  place-items: center;
  cursor: pointer;
  padding: 0;
  transition: transform .12s ease, opacity .12s ease;
}
.ehden365-modal-card-action:hover {
  transform: translateY(-1px);
  opacity: .88;
}
.ehden365-modal-card-action svg {
  width: 15px;
  height: 15px;
  display: block;
}
.ehden365-modal-card-action.replace {
  color: #22c55e;
}
.ehden365-modal-card-action.replace svg {
  fill: none;
  stroke: currentColor;
  stroke-width: 2.1;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.ehden365-modal-card-action.drop {
  color: #ef4444;
}
.ehden365-modal-card-action.drop svg {
  fill: none;
  stroke: currentColor;
  stroke-width: 2.3;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.ehden365-modal header .ehden365-clear-selection {
  border: 1px solid rgba(255,255,255,.26);
  background: rgba(8,16,25,.7);
  color: #eaf4ff;
  font-family: 'Space Grotesk', sans-serif;
  font-size: 10px;
  line-height: 1;
  letter-spacing: .02em;
  text-transform: lowercase;
  border-radius: 8px;
  padding: 4px 7px;
  cursor: pointer;
}
.ehden365-modal header .ehden365-clear-selection:hover {
  background: rgba(12,22,34,.9);
}
.ehden365-modal-card .meta { padding: 6px 8px; display: grid; gap: 6px; font-size: 11px; }
.ehden365-modal-card .meta button {
  border: 1px solid rgba(255,255,255,.25);
  background: transparent;
  color: #f0f4f8;
  border-radius: 7px;
  padding: 4px 7px;
  cursor: pointer;
}
.ehden365-modal-row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.ehden365-pill {
  display: inline-block;
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: .06em;
  padding: 2px 6px;
  border-radius: 999px;
}
.ehden365-pill.shortlist { background: rgba(34,197,94,.2); border: 1px solid rgba(34,197,94,.55); color: #bdf9d0; }
.ehden365-pill.seen { background: rgba(245,158,11,.2); border: 1px solid rgba(245,158,11,.55); color: #fde5b3; }
.ehden365-modal-card.is-shortlisted { border-color: rgba(34,197,94,.6); box-shadow: 0 0 0 1px rgba(34,197,94,.45) inset; }
.ehden365-modal-card.is-seen { border-color: rgba(245,158,11,.4); }
.ehden365-modal-preview {
  width: min(760px, calc(100vw - 28px));
}
.ehden365-preview-body {
  display: grid;
  gap: 10px;
}
.ehden365-preview-body img {
  width: 100%;
  aspect-ratio: 3/2;
  object-fit: cover;
  display: block;
  border: 1px solid rgba(255,255,255,.18);
}
.ehden365-preview-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.ehden365-preview-actions button,
.ehden365-preview-actions a {
  border: 1px solid rgba(255,255,255,.25);
  background: rgba(6,14,22,.6);
  color: #eff5f9;
  border-radius: 8px;
  padding: 8px 10px;
  text-decoration: none;
  font-size: 12px;
  cursor: pointer;
}
.ehden365-preview-actions #ehden365-preview-drop {
  border-color: rgba(245,158,11,.55);
  color: #fde5b3;
}
.ehden365-preview-actions #ehden365-preview-have {
  border-color: rgba(96,165,250,.6);
  color: #cfe6ff;
}
.ehden365-thumb-viewer {
  position: fixed;
  inset: 0;
  z-index: 12050;
  background: rgba(2,7,13,.62);
  backdrop-filter: blur(3px);
  display: grid;
  place-items: center;
  padding: 18px;
}
.ehden365-thumb-viewer[hidden] { display: none !important; }
.ehden365-thumb-viewer.quick-only {
  background: transparent;
  backdrop-filter: none;
  padding: 10px;
  pointer-events: none;
}
.ehden365-thumb-viewer-panel {
  transform: scale(1.03);
  border: 4px solid #22c55e;
  border-radius: 18px;
  background: rgba(8,16,25,.58);
  box-shadow: 0 24px 70px rgba(0,0,0,.55), 0 0 0 1px rgba(255,255,255,.16) inset;
  padding: 8px 8px 10px;
  max-width: 98vw;
  max-height: 94vh;
  display: grid;
  justify-items: center;
}
.ehden365-thumb-viewer.quick-only .ehden365-thumb-viewer-panel {
  transform: none;
  border: 4px solid #22c55e;
  border-radius: 18px;
  background: rgba(8,16,25,.58);
  box-shadow: 0 24px 70px rgba(0,0,0,.55), 0 0 0 1px rgba(255,255,255,.16) inset;
  padding: 8px;
  max-width: min(1920px, calc(100vw - 20px));
  max-height: calc(100vh - 18px);
}
.ehden365-thumb-viewer-media {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  -webkit-user-select: none;
  user-select: none;
  -webkit-touch-callout: none;
}
.ehden365-thumb-viewer.quick-only .ehden365-thumb-viewer-media {
  border-radius: 12px;
}
.ehden365-thumb-viewer img {
  max-width: min(98vw, 1920px);
  max-height: 88vh;
  width: auto;
  height: auto;
  object-fit: contain;
  box-shadow: none;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,.18);
  background: #000;
  pointer-events: none;
  -webkit-user-drag: none;
  user-drag: none;
  -webkit-user-select: none;
  user-select: none;
}
.ehden365-thumb-viewer.quick-only img {
  max-width: min(96vw, 1820px);
  max-height: 88vh;
  border: 1px solid rgba(255,255,255,.18);
  border-radius: 10px;
  box-shadow: none;
}
.ehden365-thumb-viewer-overlay {
  position: absolute;
  left: 10px;
  right: 10px;
  bottom: 10px;
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 12px;
  flex-wrap: nowrap;
  padding: 10px 12px;
  border-radius: 12px;
  background: rgba(4, 11, 18, .66);
  backdrop-filter: blur(4px);
  border: 1px solid rgba(255,255,255,.2);
  pointer-events: auto;
}
.ehden365-thumb-viewer.quick-only .ehden365-thumb-viewer-overlay {
  display: none !important;
}
.ehden365-thumb-viewer-info {
  pointer-events: none;
  display: grid;
  gap: 6px;
  flex: 1 1 auto;
  min-width: 0;
  max-width: none;
}
.ehden365-thumb-viewer-title {
  font-family: 'Space Grotesk', sans-serif;
  font-weight: 700;
  color: #f9fcff;
  line-height: 1;
  font-size: clamp(16px, 2.2vw, 24px);
}
.ehden365-thumb-viewer-meta {
  color: rgba(233,242,250,.92);
  font-size: clamp(11px, 1.2vw, 13px);
  line-height: 1.2;
}
.ehden365-thumb-viewer-side-actions {
  pointer-events: auto;
  display: flex;
  flex-direction: row;
  flex-wrap: nowrap;
  gap: 8px;
  align-items: center;
  justify-content: flex-end;
  margin-left: auto;
  flex: 0 0 auto;
}
.ehden365-thumb-viewer-action {
  border-radius: 999px;
  border: 1px solid rgba(255,255,255,.35);
  min-width: 78px;
  padding: 7px 12px;
  color: #fff;
  font-weight: 700;
  text-transform: lowercase;
  letter-spacing: .02em;
  cursor: pointer;
}
.ehden365-thumb-viewer-action.keep {
  background: linear-gradient(130deg, #22c55e 0%, #16a34a 100%);
  border-color: rgba(20,116,56,.85);
}
.ehden365-thumb-viewer-action.drop {
  background: linear-gradient(130deg, #ef4444 0%, #dc2626 100%);
  border-color: rgba(127,29,29,.85);
}
.ehden365-toast {
  position: fixed;
  top: 0;
  left: 0;
  transform: translateY(-50%) scale(.94);
  z-index: 9900;
  background: linear-gradient(135deg, #ff2f8b 0%, #ff7a18 100%);
  color: #fff;
  border: 2px solid rgba(255,255,255,.66);
  border-radius: 999px 999px 999px 4px;
  padding: 8px 12px;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: .02em;
  box-shadow: 0 10px 28px rgba(255, 54, 130, .46), 0 6px 18px rgba(0,0,0,.34);
  opacity: 0;
  transition: opacity .18s ease, transform .18s ease;
  pointer-events: none;
  white-space: nowrap;
}
.ehden365-toast.show {
  opacity: 1;
  transform: translateY(-50%) scale(1);
}
.ehden365-hover-balloon {
  position: fixed;
  top: 0;
  left: 0;
  z-index: 9898;
  display: flex;
  align-items: center;
  gap: 9px;
  max-width: min(380px, calc(100vw - 18px));
  padding: 8px 10px;
  border: 1px solid rgba(255,255,255,.9);
  border-radius: 13px 13px 13px 4px;
  background: linear-gradient(145deg, rgba(20, 92, 146, .5), rgba(13, 54, 92, .42));
  color: #f4fbff;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.2;
  letter-spacing: .01em;
  box-shadow: 0 12px 26px rgba(0,0,0,.34), 0 0 18px rgba(126, 215, 255, .22);
  opacity: 0;
  transform: translate3d(0, 0, 0) scale(.96);
  transition: opacity .12s ease, transform .12s ease;
  pointer-events: none;
  backdrop-filter: blur(2px);
}
.ehden365-hover-balloon.show {
  opacity: 1;
  transform: translate3d(0, 0, 0) scale(1);
}
.ehden365-hover-balloon-thumb {
  width: 72px;
  height: 48px;
  object-fit: cover;
  display: block;
  border-radius: 7px;
  border: 1px solid rgba(255,255,255,.36);
  flex: 0 0 auto;
  background: #08141e;
}
.ehden365-hover-balloon-lines {
  display: grid;
  gap: 3px;
}
.ehden365-hover-line {
  display: flex;
  align-items: center;
  gap: 6px;
  line-height: 1.1;
}
.ehden365-hover-line-icon {
  display: inline-grid;
  place-items: center;
  width: 13px;
  height: 13px;
  font-size: 13px;
  font-weight: 700;
  line-height: 1;
  flex: 0 0 auto;
}
.ehden365-hover-line.add .ehden365-hover-line-icon {
  color: #22c55e;
}
.ehden365-hover-line.preview .ehden365-hover-line-icon.eye {
  color: #e8f6ff;
}
.ehden365-hover-line.preview .ehden365-hover-line-icon.eye svg {
  width: 12px;
  height: 12px;
  display: block;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.9;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.ehden365-hover-line.seen .ehden365-hover-line-icon {
  color: #ef4444;
  font-size: 14px;
}

.ehden365-buy-controls { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; margin: 8px 0 14px; }
.ehden365-buy-controls label { display: grid; gap: 6px; font-size: 12px; }
.ehden365-buy-controls select { border: 1px solid rgba(255,255,255,.25); border-radius: 8px; background: rgba(6,14,22,.65); color: #eff5f9; padding: 7px 8px; }
.ehden365-buy-submit {
  border: none;
  border-radius: 10px;
  background: linear-gradient(130deg, #2a75da, #5fa7ff);
  color: #051423;
  font-weight: 700;
  padding: 10px 14px;
  cursor: pointer;
}
.ehden365-buy-submit:disabled { opacity: .45; cursor: not-allowed; }

  @media (max-width: 860px) {
  #ehden365-modal-decide .ehden365-modal-grid {
    grid-template-columns: repeat(2, minmax(0, 320px));
  }
  .ehden365-buy-controls { grid-template-columns: 1fr; }
  .ehden365-side-panel { width: min(300px, 88vw); }
  #ehden365-panel-cherrypick {
    max-height: min(68vh, 540px);
    padding-left: 58px;
  }
  .ehden365-top-tab { padding: 9px 13px; font-size: 12px; }
  .ehden365-zoom-dock {
    bottom: 8px;
    left: 8px;
    padding: 5px 7px;
    gap: 6px;
  }
  .ehden365-photo-count { font-size: 9px; }
  .ehden365-thumb-viewer-overlay {
    flex-wrap: wrap;
    gap: 8px;
  }
  .ehden365-thumb-viewer-info {
    width: 100%;
  }
  .ehden365-thumb-viewer-side-actions {
    width: 100%;
    margin-left: 0;
  }
}
@media (max-width: 640px) {
  #ehden365-modal-decide .ehden365-modal-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  #ehden365-modal-decide .ehden365-modal-card {
    width: min(320px, calc(100vw - 40px));
  }
}
</style>

<script>
(() => {
  const app = document.getElementById('ehden365-wall-app');
  if (!app) return;
  const splashEnabled = app.getAttribute('data-splash-enabled') === '1';
  const splashVersion = String(app.getAttribute('data-splash-version') || 'v1');
  const splashStorageKey = `ehden365_wall_splash_seen_v${splashVersion}`;

  const jsonNode = document.getElementById('ehden365-wall-json');
  let all = [];
  try {
    all = JSON.parse(jsonNode ? (jsonNode.textContent || '[]') : '[]');
  } catch (_) {
    all = [];
  }
  const byId = new Map(all.map((img) => [String(img.id), img]));

  const lsKeys = {
    shortlist: 'ehden365_wall_shortlist',
    enjoy: 'ehden365_wall_enjoy',
    seen: 'ehden365_wall_seen',
  };

  const state = {
    sort: 'random',
    sortDir: 'asc',
    season: 'all',
    timeBand: 'all',
    month: 'all',
    colorTemp: 'all',
    tags: new Set(),
    tileWidth: 320,
    shortlist: new Set(),
    enjoy: new Set(),
    seen: new Set(),
    randomSeed: Math.floor(Math.random() * 100000),
    currentPreviewId: '',
    currentThumbViewerId: '',
    pendingReplacement: null,
    rendered: [],
  };

  const wallScroll = document.getElementById('ehden365-wall-scroll');
  const grid = document.getElementById('ehden365-wall-grid');
  const photoCount = document.getElementById('ehden365-photo-count');
  const tagCloud = document.getElementById('ehden365-tag-cloud');
  const sortSel = document.getElementById('ehden365-sort');
  const seasonSel = document.getElementById('ehden365-season');
  const colorSel = document.getElementById('ehden365-color-temp');
  const zoomOutBtn = document.getElementById('ehden365-zoom-out');
  const zoomInBtn = document.getElementById('ehden365-zoom-in');
  const sortModeButtons = Array.from(document.querySelectorAll('.ehden365-zoom-sort[data-sort-mode]'));
  const seasonModeButtons = Array.from(document.querySelectorAll('#ehden365-panel-cherrypick [data-season-mode]'));
  const timeModeButtons = Array.from(document.querySelectorAll('#ehden365-panel-cherrypick [data-time-mode]'));
  const monthFilters = document.getElementById('ehden365-month-filters');

  const panelCherry = document.getElementById('ehden365-panel-cherrypick');
  const panelFormulas = document.getElementById('ehden365-panel-formulas');
  const panelContact = document.getElementById('ehden365-panel-contact');

  const openCherry = document.getElementById('ehden365-open-cherrypick');
  const openFormulas = document.getElementById('ehden365-open-formulas');
  const openContact = document.getElementById('ehden365-open-contact');

  const backdrop = document.getElementById('ehden365-modal-backdrop');
  const modals = {
    enjoy: document.getElementById('ehden365-modal-enjoy'),
    decide: document.getElementById('ehden365-modal-decide'),
    have: document.getElementById('ehden365-modal-have'),
    preview: document.getElementById('ehden365-modal-preview'),
  };

  const enjoyList = document.getElementById('ehden365-enjoy-list');
  const decideList = document.getElementById('ehden365-decide-list');
  const seenList = document.getElementById('ehden365-seen-list');
  const clearSelectionBtn = document.getElementById('ehden365-clear-selection');
  const haveCount = document.getElementById('ehden365-have-count');
  const haveSize = document.getElementById('ehden365-have-size');
  const haveQty = document.getElementById('ehden365-have-qty');
  const haveFramed = document.getElementById('ehden365-have-framed');
  const haveFrameWrap = document.getElementById('ehden365-have-frame-wrap');
  const haveFrameColor = document.getElementById('ehden365-have-frame-color');
  const haveSubmit = document.getElementById('ehden365-have-submit');
  const previewTitle = document.getElementById('ehden365-preview-title');
  const previewImage = document.getElementById('ehden365-preview-image');
  const previewMeta = document.getElementById('ehden365-preview-meta');
  const previewKeep = document.getElementById('ehden365-preview-keep');
  const previewDrop = document.getElementById('ehden365-preview-drop');
  const previewHave = document.getElementById('ehden365-preview-have');
  const previewOpen = document.getElementById('ehden365-preview-open');
  const thumbViewer = document.getElementById('ehden365-thumb-viewer');
  const thumbViewerImage = document.getElementById('ehden365-thumb-viewer-image');
  const thumbViewerTitle = document.getElementById('ehden365-thumb-viewer-title');
  const thumbViewerMeta = document.getElementById('ehden365-thumb-viewer-meta');
  const thumbViewerKeep = document.getElementById('ehden365-thumb-viewer-keep');
  const thumbViewerDrop = document.getElementById('ehden365-thumb-viewer-drop');
  const pricingWrap = document.getElementById('ehden365-pricing-table-wrap');
  const toast = document.getElementById('ehden365-toast');
  const hoverBalloon = document.getElementById('ehden365-hover-balloon');
  const hoverBalloonThumb = document.getElementById('ehden365-hover-balloon-thumb');
  const decideTabBtn = document.querySelector('.ehden365-top-tab.tab-decide');
  const entrySplash = document.getElementById('ehden365-entry-splash');
  const entrySplashEnter = document.getElementById('ehden365-entry-enter');
  const entrySplashSkip = document.getElementById('ehden365-entry-skip');
  const entrySplashShell = entrySplash ? entrySplash.querySelector('.ehden365-entry-splash-shell') : null;
  const entrySplashMedia = entrySplash ? entrySplash.querySelector('.ehden365-entry-splash-media') : null;
  const entrySplashStage = entrySplash ? entrySplash.querySelector('.ehden365-animation-stage') : null;
  const entrySplashViewport = entrySplash ? entrySplash.querySelector('#ehden365-animation-viewport') : null;
  const entrySplashImage = entrySplash ? entrySplash.querySelector('#ehden365-animation-image') : null;

  let observer = null;
  let panelCloseTimer = null;
  let toastTimer = null;
  let decideHintTimer = null;
  let thumbViewerBlobUrl = '';
  let thumbViewerLoadToken = 0;
  let decidePressTimer = null;
  let decidePressActive = false;
  let decidePressPointerId = null;
  let decidePressStartX = 0;
  let decidePressStartY = 0;
  let tilePressTimer = null;
  let tilePressPointerId = null;
  let tilePressStartX = 0;
  let tilePressStartY = 0;
  let tilePressId = '';
  let tilePressMode = '';
  let tilePressHandled = false;
  let tilePressPreviewActive = false;
  let tilePressSuppressId = '';
  let tilePressSuppressUntil = 0;
  let tileClickTimer = null;
  let tileClickId = '';
  let activeHoverTile = null;
  let splashOpen = false;
  let splashLastFocus = null;
  let splashFitFrame = 0;

  const TILE_LONG_PRESS_MS = 1000;
  const TILE_DESKTOP_PREVIEW_MS = 280;
  const TILE_CLICK_DELAY_MS = 260;
  const TILE_PRESS_MOVE_TOL = 12;
  const TABLET_MIN_EDGE_PX = 700;
  const TILE_HOVER_ZONE_PX = 120;
  const HOVER_BALLOON_OFFSET_X = 28;
  const HOVER_BALLOON_OFFSET_Y = -28;
  const MONTH_LABELS = [
    'january',
    'february',
    'march',
    'april',
    'may',
    'june',
    'july',
    'august',
    'september',
    'october',
    'november',
    'december',
  ];

  function detectTabletLongPressMode() {
    const nav = window.navigator || {};
    const ua = String(nav.userAgent || '');
    const platform = String(nav.platform || '');
    const touchPoints = Number(nav.maxTouchPoints || 0);
    const isIPad = /iPad/i.test(ua) || (platform === 'MacIntel' && touchPoints > 1);
    const isAndroidTablet = /Android/i.test(ua) && !/Mobile/i.test(ua);
    const isTabletUA = /Tablet|PlayBook|Silk|Kindle|KFAPWI/i.test(ua);
    const coarsePointer = typeof window.matchMedia === 'function'
      ? window.matchMedia('(any-pointer: coarse)').matches
      : false;
    const screenWidth = Number(window.screen && window.screen.width ? window.screen.width : window.innerWidth || 0);
    const screenHeight = Number(window.screen && window.screen.height ? window.screen.height : window.innerHeight || 0);
    const shortEdge = Math.min(screenWidth || 0, screenHeight || 0);
    const tabletSizedTouch = coarsePointer && touchPoints > 0 && shortEdge >= TABLET_MIN_EDGE_PX;
    return isIPad || isAndroidTablet || isTabletUA || tabletSizedTouch;
  }

  const isTabletLongPressDevice = detectTabletLongPressMode();

  function shouldHandleTabletLongPress(e) {
    if (!isTabletLongPressDevice) return false;
    const pointerType = String((e && e.pointerType) || '').toLowerCase();
    return !pointerType || pointerType === 'touch' || pointerType === 'pen';
  }

  function resolveTileLongPressMode(e) {
    const pointerType = String((e && e.pointerType) || '').toLowerCase();
    const button = Number((e && typeof e.button === 'number') ? e.button : 0);
    if (!pointerType || pointerType === 'mouse') {
      if (button !== 0) return '';
      return 'desktop-preview';
    }
    if ((pointerType === 'touch' || pointerType === 'pen') && shouldHandleTabletLongPress(e)) {
      return 'tablet-add';
    }
    return '';
  }

  function shouldHandleDecideLongPress(e) {
    const pointerType = String((e && e.pointerType) || '').toLowerCase();
    if (!pointerType || pointerType === 'mouse') return true;
    return shouldHandleTabletLongPress(e);
  }

  function loadSet(key) {
    try {
      const raw = localStorage.getItem(key);
      if (!raw) return new Set();
      const parsed = JSON.parse(raw);
      return new Set(Array.isArray(parsed) ? parsed.map(String) : []);
    } catch (_) {
      return new Set();
    }
  }

  function saveSet(key, setObj) {
    localStorage.setItem(key, JSON.stringify(Array.from(setObj)));
  }

  function getSplashFocusable() {
    if (!entrySplash) return [];
    return Array.from(entrySplash.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'))
      .filter((el) => !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true');
  }

  function shouldShowEntrySplash() {
    if (!splashEnabled || !entrySplash) return false;
    try {
      return localStorage.getItem(splashStorageKey) !== '1';
    } catch (_) {
      return true;
    }
  }

  function getCurrentViewportSize() {
    const vv = window.visualViewport;
    if (vv && Number(vv.width) > 0 && Number(vv.height) > 0) {
      return { width: Number(vv.width), height: Number(vv.height) };
    }
    return {
      width: Number(window.innerWidth || document.documentElement.clientWidth || 0),
      height: Number(window.innerHeight || document.documentElement.clientHeight || 0),
    };
  }

  function fitEntrySplashAnimation() {
    if (!entrySplash || !entrySplashShell || !entrySplashMedia || !entrySplashStage || !entrySplashViewport) return;

    const vp = getCurrentViewportSize();
    const shellW = Math.min(1320, Math.max(0, vp.width * 0.96));
    const shellH = Math.min(980, Math.max(0, vp.height * 0.96));
    entrySplashShell.style.width = shellW > 0 ? `${shellW}px` : '';
    entrySplashShell.style.maxHeight = shellH > 0 ? `${shellH}px` : '';

    const mediaRect = entrySplashMedia.getBoundingClientRect();
    const maxW = Math.max(0, Number(mediaRect.width || 0));
    const maxH = Math.max(0, Number(mediaRect.height || 0));
    if (!(maxW > 0 && maxH > 0)) return;

    let aspect = 0;
    if (entrySplashImage && entrySplashImage.naturalWidth > 0 && entrySplashImage.naturalHeight > 0) {
      aspect = Number(entrySplashImage.naturalWidth) / Number(entrySplashImage.naturalHeight);
    } else {
      const stageRect = entrySplashStage.getBoundingClientRect();
      if (stageRect.width > 0 && stageRect.height > 0) {
        aspect = Number(stageRect.width) / Number(stageRect.height);
      }
    }
    if (!(aspect > 0)) {
      aspect = 16 / 9;
    }

    let fitW = maxW;
    let fitH = fitW / aspect;
    if (fitH > maxH) {
      fitH = maxH;
      fitW = fitH * aspect;
    }
    fitW = Math.max(1, Math.floor(fitW));
    fitH = Math.max(1, Math.floor(fitH));

    entrySplashStage.style.width = `${fitW}px`;
    entrySplashStage.style.maxWidth = `${maxW}px`;
    entrySplashViewport.style.width = `${fitW}px`;
    entrySplashViewport.style.height = `${fitH}px`;
  }

  function scheduleEntrySplashFit() {
    if (!entrySplash) return;
    if (splashFitFrame) {
      cancelAnimationFrame(splashFitFrame);
      splashFitFrame = 0;
    }
    splashFitFrame = requestAnimationFrame(() => {
      splashFitFrame = 0;
      fitEntrySplashAnimation();
    });
  }

  function closeEntrySplash(markSeen = true) {
    if (!entrySplash || !splashOpen) return;
    if (markSeen) {
      try {
        localStorage.setItem(splashStorageKey, '1');
      } catch (_) {
        // ignore storage failures
      }
    }
    splashOpen = false;
    app.classList.remove('is-splash-open');
    document.body.classList.remove('ehden365-splash-open');
    if (splashFitFrame) {
      cancelAnimationFrame(splashFitFrame);
      splashFitFrame = 0;
    }
    entrySplash.classList.remove('is-visible');
    entrySplash.hidden = true;
    entrySplash.setAttribute('aria-hidden', 'true');
    if (splashLastFocus && typeof splashLastFocus.focus === 'function') {
      try {
        splashLastFocus.focus({ preventScroll: true });
      } catch (_) {
        // ignore focus failures
      }
    }
  }

  function openEntrySplash() {
    if (!entrySplash || !splashEnabled) return;
    splashLastFocus = document.activeElement && typeof document.activeElement.focus === 'function'
      ? document.activeElement
      : null;
    splashOpen = true;
    app.classList.add('is-splash-open');
    document.body.classList.add('ehden365-splash-open');
    entrySplash.hidden = false;
    entrySplash.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(() => {
      scheduleEntrySplashFit();
      entrySplash.classList.add('is-visible');
      setTimeout(scheduleEntrySplashFit, 80);
      const focusables = getSplashFocusable();
      if (focusables[0] && typeof focusables[0].focus === 'function') {
        focusables[0].focus({ preventScroll: true });
      }
    });
  }

  state.shortlist = loadSet(lsKeys.shortlist);
  state.enjoy = loadSet(lsKeys.enjoy);
  state.seen = loadSet(lsKeys.seen);

  function escHtml(v) {
    return String(v === undefined || v === null ? '' : v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function titleAfterN(img, fallbackId) {
    const candidates = [
      img && img.code,
      img && img.image,
      img && img.thumb,
      img && img.url,
      fallbackId,
    ].filter(Boolean).map(String);
    for (const value of candidates) {
      const m = value.match(/N(\d{3,})/i);
      if (m && m[1]) return m[1];
      const base = value.split('/').pop().split('?')[0];
      const b = base.match(/N(\d{3,})/i);
      if (b && b[1]) return b[1];
    }
    return String((img && img.code) || fallbackId || '');
  }

  function minimalMetaText(img) {
    if (!img) return '';
    const monthFromCapture = (() => {
      const ts = Number(img.capture_ts || 0);
      if (Number.isFinite(ts) && ts > 0) {
        const d = new Date(ts * 1000);
        if (!Number.isNaN(d.getTime())) return d.toLocaleDateString('en-US', { month: 'long' });
      }
      let raw = String(img.capture || '').trim();
      if (raw) {
        raw = raw.replace(/^(\d{4}):(\d{2}):(\d{2})/, '$1-$2-$3');
        if (/([+-]\d{2})$/.test(raw)) raw += ':00';
        const d = new Date(raw);
        if (!Number.isNaN(d.getTime())) return d.toLocaleDateString('en-US', { month: 'long' });
      }
      return '';
    })();
    const time12FromCapture = (() => {
      const ts = Number(img.capture_ts || 0);
      if (Number.isFinite(ts) && ts > 0) {
        const d = new Date(ts * 1000);
        if (!Number.isNaN(d.getTime())) {
          return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        }
      }
      let raw = String(img.capture || '').trim();
      if (raw) {
        raw = raw.replace(/^(\d{4}):(\d{2}):(\d{2})/, '$1-$2-$3');
        if (/([+-]\d{2})$/.test(raw)) raw += ':00';
        const d = new Date(raw);
        if (!Number.isNaN(d.getTime())) {
          return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        }
      }
      return '';
    })();
    const normalizeTime = (v) => {
      const s = String(v || '').trim().toLowerCase();
      if (!s || s === 'unknown') return '';
      if (s === 'morning' || s === 'midday' || s === 'golden hour') return 'daytime';
      return s;
    };
    const normalizeWeather = (v) => {
      const s = String(v || '').trim().toLowerCase();
      if (!s || s === 'unknown') return '';
      if (s.includes('cloud') || s === 'overcast') return 'cloudy';
      if (s.includes('snow')) return 'snowy';
      if (s.includes('fog')) return 'foggy';
      if (s.includes('rain') || s.includes('drizzle') || s.includes('shower')) return 'rainy';
      if (s.includes('thunder') || s.includes('storm')) return 'stormy';
      if (s.includes('clear')) return 'clear';
      return s;
    };
    const clean = (v) => {
      const s = String(v || '').trim();
      if (!s || s.toLowerCase() === 'unknown' || s.toLowerCase() === 'all') return '';
      return s;
    };
    const parts = [
      clean(monthFromCapture),
      clean(time12FromCapture),
      clean(normalizeTime(img.time_of_day)),
      clean(normalizeWeather(img.weather)),
    ].filter(Boolean);
    return parts.join(' • ');
  }

  function revokeThumbViewerBlobUrl() {
    if (!thumbViewerBlobUrl) return;
    try {
      URL.revokeObjectURL(thumbViewerBlobUrl);
    } catch (_) {
      // ignore revoke errors
    }
    thumbViewerBlobUrl = '';
  }

  async function setThumbViewerProtectedSource(primaryUrl, fallbackUrl, token) {
    const urls = Array.from(new Set([
      String(primaryUrl || ''),
      String(fallbackUrl || ''),
    ].filter(Boolean)));

    revokeThumbViewerBlobUrl();

    for (const url of urls) {
      try {
        const resp = await fetch(url, {
          method: 'GET',
          credentials: 'same-origin',
          cache: 'force-cache',
        });
        if (!resp.ok) continue;

        const blob = await resp.blob();
        if (!blob || !String(blob.type || '').toLowerCase().startsWith('image/')) continue;
        if (token !== thumbViewerLoadToken || !thumbViewerImage) return;

        const objectUrl = URL.createObjectURL(blob);
        thumbViewerBlobUrl = objectUrl;
        thumbViewerImage.src = objectUrl;
        return;
      } catch (_) {
        // try next URL
      }
    }

    if (token !== thumbViewerLoadToken || !thumbViewerImage) return;
    thumbViewerImage.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
  }

  function normalizeSort(value) {
    const raw = String(value || '').trim().toLowerCase();
    if (raw === 'time') return 'time';
    if (raw === 'color' || raw === 'colors') return 'color';
    return 'random';
  }

  function normalizeSortDir(value) {
    const raw = String(value || '').trim().toLowerCase();
    return raw === 'desc' ? 'desc' : 'asc';
  }

  function flipSortDir() {
    state.sortDir = state.sortDir === 'desc' ? 'asc' : 'desc';
  }

  function handleRepeatedFilterPress(defaultSort) {
    const mode = normalizeSort(defaultSort);
    if (mode === 'random') {
      state.sort = 'random';
      state.randomSeed = Math.floor(Math.random() * 100000);
    } else if (state.sort !== mode) {
      // Repeating an active filter should immediately invert ordering in its natural sort.
      state.sort = mode;
      state.sortDir = 'desc';
    } else {
      flipSortDir();
    }
    if (sortSel) sortSel.value = state.sort;
    updateSortModeUi();
    resetScrollAndRender();
  }

  function normalizeSeason(value) {
    const raw = String(value || '').trim().toLowerCase();
    if (raw === 'winter' || raw === 'spring' || raw === 'summer' || raw === 'fall') return raw;
    return 'all';
  }

  function normalizeTimeBand(value) {
    const raw = String(value || '').trim().toLowerCase();
    if (raw === 'day' || raw === 'night' || raw === 'twilight') return raw;
    return 'all';
  }

  function normalizeMonth(value) {
    const raw = String(value || '').trim().toLowerCase();
    if (!raw || raw === 'all') return 'all';
    const n = parseInt(raw, 10);
    if (Number.isFinite(n) && n >= 1 && n <= 12) return String(n);
    const idx = MONTH_LABELS.indexOf(raw);
    if (idx >= 0) return String(idx + 1);
    return 'all';
  }

  function imageMonth(img) {
    const direct = Number((img && img.month) || 0);
    if (Number.isFinite(direct) && direct >= 1 && direct <= 12) return Math.trunc(direct);

    const raw = String((img && img.capture) || '').trim();
    if (raw) {
      const normalized = raw.replace(/^(\d{4}):(\d{2}):(\d{2})/, '$1-$2-$3');
      const parsed = new Date(normalized);
      if (!Number.isNaN(parsed.getTime())) {
        return parsed.getMonth() + 1;
      }
    }

    const ts = Number((img && img.capture_ts) || 0);
    if (Number.isFinite(ts) && ts > 0) {
      const d = new Date(ts * 1000);
      if (!Number.isNaN(d.getTime())) return d.getMonth() + 1;
    }

    return 0;
  }

  function imageTimeBand(img) {
    const bucket = String((img && img.time_of_day) || '').trim().toLowerCase();
    if (bucket === 'night') return 'night';
    if (bucket === 'dusk' || bucket === 'blue hour' || bucket === 'golden hour' || bucket === 'dawn' || bucket === 'twilight') {
      return 'twilight';
    }
    return 'day';
  }

  function renderMonthFilters() {
    if (!monthFilters) return;
    const months = new Set();
    all.forEach((img) => {
      const n = imageMonth(img);
      if (n >= 1 && n <= 12) months.add(n);
    });
    const ordered = Array.from(months).sort((a, b) => a - b);
    const chips = [
      '<button type="button" class="ehden365-filter-chip" data-month-mode="all">all</button>',
      ...ordered.map((n) => {
        const label = MONTH_LABELS[n - 1] || `m${n}`;
        return `<button type="button" class="ehden365-filter-chip" data-month-mode="${n}">${label}</button>`;
      }),
    ];
    monthFilters.innerHTML = chips.join('');
  }

  function updateSortModeUi() {
    sortModeButtons.forEach((btn) => {
      const mode = normalizeSort(btn.getAttribute('data-sort-mode') || '');
      btn.classList.toggle('is-active', mode === state.sort);
      if (mode !== 'random' && mode === state.sort) {
        btn.setAttribute('data-sort-dir', state.sortDir);
      } else {
        btn.removeAttribute('data-sort-dir');
      }
    });
  }

  function updateFilterModeUi() {
    seasonModeButtons.forEach((btn) => {
      const mode = normalizeSeason(btn.getAttribute('data-season-mode') || '');
      btn.classList.toggle('is-active', mode === state.season);
    });
    timeModeButtons.forEach((btn) => {
      const mode = normalizeTimeBand(btn.getAttribute('data-time-mode') || '');
      btn.classList.toggle('is-active', mode === state.timeBand);
    });
    if (monthFilters) {
      monthFilters.querySelectorAll('[data-month-mode]').forEach((btn) => {
        const mode = normalizeMonth(btn.getAttribute('data-month-mode') || '');
        btn.classList.toggle('is-active', mode === state.month);
      });
    }
  }

  function parseUrl() {
    const q = new URLSearchParams(window.location.search);
    const tags = q.get('tags');
    const sort = q.get('sort');
    const dir = q.get('dir');
    const season = q.get('season');
    const time = q.get('time');
    const month = q.get('month');

    if (sort) state.sort = normalizeSort(sort);
    if (dir) state.sortDir = normalizeSortDir(dir);
    if (season) state.season = normalizeSeason(season);
    if (time) state.timeBand = normalizeTimeBand(time);
    if (month) state.month = normalizeMonth(month);

    if (tags) {
      tags.split(',').map(v => v.trim().toLowerCase()).filter(Boolean).forEach(v => state.tags.add(v));
    }
  }

  function syncUrl() {
    const q = new URLSearchParams();
    if (state.sort !== 'random') q.set('sort', state.sort);
    if (state.sort !== 'random' && state.sortDir !== 'asc') q.set('dir', state.sortDir);
    if (state.season !== 'all') q.set('season', state.season);
    if (state.timeBand !== 'all') q.set('time', state.timeBand);
    if (state.month !== 'all') q.set('month', state.month);
    if (state.tags.size) q.set('tags', Array.from(state.tags).join(','));
    const qs = q.toString();
    const next = qs ? `${window.location.pathname}?${qs}` : window.location.pathname;
    history.replaceState({}, '', next);
  }

  function formulaPrice(size, qty, framed) {
    const printMul = { a4: 1.0, a3: 1.25, a2: 1.5 };
    const frameMul = { a4: 1.0, a3: 1.5, a2: 2.0 };
    const qtyMul = { 1: 1.0, 2: 1.6, 3: 2.1, 4: 2.23 };
    if (!printMul[size] || !frameMul[size] || !qtyMul[qty]) return null;

    const basePrint = parseFloat(app.getAttribute('data-base-print') || '195') || 195;
    const baseFrame = parseFloat(app.getAttribute('data-base-frame') || '20') || 20;

    const printPart = basePrint * printMul[size] * qtyMul[qty];
    let framePart = 0;
    if (framed) {
      const qtyFrame = qty === 4 ? 3.6 : qty;
      framePart = baseFrame * frameMul[size] * qtyFrame;
    }
    let out = Math.round(Math.max(0, printPart + framePart));
    if (size === 'a2' && qty === 4 && framed) out = 825;
    return out;
  }

  function renderPricingTables() {
    if (!pricingWrap) return;
    const sizes = [
      { key: 'a4', label: '25x35' },
      { key: 'a3', label: '35x50' },
      { key: 'a2', label: '50x70' },
    ];
    const qtys = [1, 2, 3, 4];

    function table(framed) {
      return `
        <div>
          <h4>${framed ? 'Framed' : 'Print Only'}</h4>
          <table>
            <thead>
              <tr><th>Size \\ Qty</th>${qtys.map((q) => `<th>${q}</th>`).join('')}</tr>
            </thead>
            <tbody>
              ${sizes.map((s) => `
                <tr>
                  <th>${s.label}</th>
                  ${qtys.map((q) => `<td class="ehden365-price-obscured" aria-label="price hidden">████</td>`).join('')}
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>`;
    }

    pricingWrap.className = 'ehden365-pricing-table-wrap';
    pricingWrap.innerHTML = `
      ${table(false)}
      ${table(true)}
    `;
  }

  parseUrl();
  renderPricingTables();
  renderMonthFilters();

  if (sortSel) sortSel.value = state.sort;
  if (seasonSel) seasonSel.value = state.season;
  if (colorSel) colorSel.value = state.colorTemp;
  updateSortModeUi();
  updateFilterModeUi();

  function hashColorVal(img) {
    const q4 = img.quantized_avg && img.quantized_avg['4bit'] ? String(img.quantized_avg['4bit']) : 'ff';
    const n = /^[0-9a-f]+$/i.test(q4) ? parseInt(q4, 16) : 255;
    return Number.isFinite(n) ? n : 255;
  }

  function imageMatches(img) {
    if (state.season !== 'all' && img.season !== state.season) return false;
    if (state.timeBand !== 'all' && imageTimeBand(img) !== state.timeBand) return false;
    if (state.month !== 'all') {
      const expectedMonth = parseInt(state.month, 10);
      if (!Number.isFinite(expectedMonth) || imageMonth(img) !== expectedMonth) return false;
    }
    if (state.colorTemp !== 'all' && img.color_temp !== state.colorTemp) return false;
    if (state.tags.size) {
      const kws = Array.isArray(img.keywords) ? img.keywords.map(v => String(v).toLowerCase()) : [];
      for (const t of state.tags) {
        if (!kws.includes(t)) return false;
      }
    }
    return true;
  }

  function shuffleStable(arr, seed) {
    const out = arr.slice();
    let s = seed || 1;
    function rnd() {
      s = (s * 9301 + 49297) % 233280;
      return s / 233280;
    }
    for (let i = out.length - 1; i > 0; i--) {
      const j = Math.floor(rnd() * (i + 1));
      [out[i], out[j]] = [out[j], out[i]];
    }
    return out;
  }

  function applySort(arr) {
    function minuteOfDay(img) {
      const raw = String((img && img.capture) || '').trim();
      if (raw) {
        const normalized = raw.replace(/^(\d{4}):(\d{2}):(\d{2})/, '$1-$2-$3');
        const parsed = new Date(normalized);
        if (!Number.isNaN(parsed.getTime())) {
          return parsed.getHours() * 60 + parsed.getMinutes();
        }
      }
      const ts = Number((img && img.capture_ts) || 0);
      if (Number.isFinite(ts) && ts > 0) {
        const d = new Date(ts * 1000);
        if (!Number.isNaN(d.getTime())) return d.getHours() * 60 + d.getMinutes();
      }
      const bucket = String((img && img.time_of_day) || '').toLowerCase();
      const fallback = {
        dawn: 300,
        morning: 510,
        midday: 720,
        'golden hour': 1020,
        'blue hour': 1110,
        night: 1260,
      };
      return Object.prototype.hasOwnProperty.call(fallback, bucket) ? fallback[bucket] : 0;
    }

    if (state.sort === 'random') return shuffleStable(arr, state.randomSeed);
    const dir = state.sortDir === 'desc' ? -1 : 1;
    if (state.sort === 'time') return arr.slice().sort((a, b) => {
      const ah = minuteOfDay(a);
      const bh = minuteOfDay(b);
      return ((ah - bh) * dir) || (String(a.code).localeCompare(String(b.code)) * dir);
    });
    if (state.sort === 'color') return arr.slice().sort((a, b) => {
      const av = hashColorVal(a);
      const bv = hashColorVal(b);
      return ((av - bv) * dir) || (String(a.code).localeCompare(String(b.code)) * dir);
    });
    return shuffleStable(arr, state.randomSeed);
  }

  function applyLayout() {
    const targetTile = state.tileWidth;
    const vw = wallScroll.clientWidth || window.innerWidth;
    const columns = Math.max(1, Math.round(vw / targetTile));
    const tileRender = vw / columns;

    app.style.setProperty('--tile-width', String(tileRender));
    app.style.setProperty('--tile-height', String(tileRender * (2 / 3)));
    app.style.setProperty('--seen-icon-size', `${Math.max(36, Math.round(tileRender * 0.375))}px`);

    grid.style.gridTemplateColumns = `repeat(${columns}, minmax(0, 1fr))`;
    grid.style.paddingLeft = '0px';
    grid.style.paddingRight = '0px';
    grid.style.gap = '0px';
  }

  function adjustTileZoom(delta) {
    const next = Math.max(100, Math.min(320, state.tileWidth + delta));
    if (next === state.tileWidth) return;
    state.tileWidth = next;
    applyLayout();
    render();
  }

  function tileTemplate(img) {
    const id = String(img.id);
    const alt = escHtml(String(img.code || id));
    const classes = ['ehden365-tile'];
    if (state.shortlist.has(id)) classes.push('is-shortlisted');
    if (state.seen.has(id)) classes.push('is-seen');
    return `
      <article class="${classes.join(' ')}" data-id="${id}">
        <button type="button" class="ehden365-tile-link" data-open-preview="${id}">
          <img data-src="${img.thumb}" alt="${alt}" loading="lazy" decoding="async" />
        </button>
        <span class="ehden365-hover-indicator" aria-hidden="true"></span>
        <span class="ehden365-seen-overlay" aria-hidden="true">
          <svg viewBox="0 0 80 80" focusable="false" aria-hidden="true">
            <path d="M9 40c7-9 17-14 31-14s24 5 31 14"></path>
            <path d="M9 40c7 9 17 14 31 14s24-5 31-14"></path>
            <circle cx="40" cy="40" r="8"></circle>
            <path d="M19 24l4 6"></path>
            <path d="M28 20l3 7"></path>
            <path d="M40 18v8"></path>
            <path d="M52 20l-3 7"></path>
            <path d="M61 24l-4 6"></path>
          </svg>
        </span>
      </article>
    `;
  }

  function ensureObserver() {
    if (observer) observer.disconnect();
    observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const img = entry.target;
        const src = img.getAttribute('data-src');
        if (src && !img.src) {
          img.src = src;
        }
        observer.unobserve(img);
      });
    }, { rootMargin: '360px 0px' });
  }

  function renderCloud(input) {
    const counts = new Map();
    input.forEach(img => {
      const kws = Array.isArray(img.keywords) ? img.keywords : [];
      kws.forEach(k => {
        const key = String(k).toLowerCase();
        if (!key || key.length < 3 || key.length > 22) return;
        counts.set(key, (counts.get(key) || 0) + 1);
      });
    });
    const ordered = Array.from(counts.entries()).sort((a, b) => b[1] - a[1]).slice(0, 80);
    if (!ordered.length) {
      tagCloud.innerHTML = '<span class="ehden365-panel-note">No tags in current filter state.</span>';
      return;
    }
    const max = ordered[0][1];
    const min = ordered[ordered.length - 1][1];
    tagCloud.innerHTML = ordered.map(([tag, n]) => {
      const weight = max === min ? 0.5 : (n - min) / (max - min);
      const size = Math.round(11 + weight * 12);
      const cls = state.tags.has(tag) ? 'ehden365-tag active' : 'ehden365-tag';
      return `<button type="button" class="${cls}" data-tag="${tag}" style="font-size:${size}px">${tag}</button>`;
    }).join('');
  }

  function renderModalList(container, ids, emptyText, mode) {
    if (!container) return;
    const source = Array.from(new Set(ids.map((id) => String(id))));
    if (!source.length) {
      container.innerHTML = `<p class="ehden365-panel-note">${emptyText}</p>`;
      return;
    }
    container.innerHTML = source.map((id, idx) => {
      const img = byId.get(id) || null;
      const thumb = img ? escHtml(img.thumb || '') : '';
      const code = img ? escHtml(img.code || id) : escHtml(id);
      const shortName = img ? escHtml(titleAfterN(img, id)) : escHtml(id);
      const replaceBtn = mode === 'shortlist'
        ? `<button type="button" class="ehden365-modal-card-action replace" data-replace-slot-id="${id}" data-replace-slot-index="${idx}" title="Replace">
              <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M21 7v6h-6"></path><path d="M21 13a9 9 0 1 0 2.4 6.2"></path></svg>
           </button>`
        : `<button type="button" class="ehden365-modal-card-action replace" data-restore-id="${id}" title="Restore">
              <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M21 7v6h-6"></path><path d="M21 13a9 9 0 1 0 2.4 6.2"></path></svg>
           </button>`;
      return `
      <article class="ehden365-modal-card ${mode === 'seen' ? 'is-seen' : ''} ${mode === 'shortlist' ? 'is-shortlisted' : ''}">
        ${img ? `
        <div class="ehden365-modal-thumb" data-preview-id="${id}" title="Preview ${code}">
          <img src="${thumb}" alt="${code}" loading="lazy" decoding="async" draggable="false" />
          <div class="ehden365-modal-card-actions">
            ${replaceBtn}
            <button type="button" class="ehden365-modal-card-action drop" data-drop-id="${id}" title="Drop">
              <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6l-12 12"></path></svg>
            </button>
          </div>
          <span class="ehden365-modal-thumb-label">${shortName}</span>
        </div>` : ''}
      </article>`;
    }).join('');
  }

  function syncHaveState() {
    const n = state.shortlist.size;
    if (haveCount) haveCount.textContent = `${n} selected`;
    if (haveSubmit) haveSubmit.disabled = n < 1;
    if (haveFrameWrap && haveFramed) {
      const on = haveFramed.value === 'yes';
      haveFrameWrap.style.display = on ? 'grid' : 'none';
    }
  }

  function saveAllSets() {
    saveSet(lsKeys.shortlist, state.shortlist);
    saveSet(lsKeys.enjoy, state.enjoy);
    saveSet(lsKeys.seen, state.seen);
  }

  function insertIntoSetAt(setObj, value, index) {
    const sid = String(value || '');
    if (!sid || !setObj) return;
    const list = Array.from(setObj).filter((id) => String(id) !== sid);
    const pos = Number.isFinite(index) ? Math.max(0, Math.min(list.length, Math.floor(index))) : list.length;
    list.splice(pos, 0, sid);
    setObj.clear();
    list.forEach((id) => setObj.add(String(id)));
  }

  function refreshTileState(id) {
    const tile = grid.querySelector(`.ehden365-tile[data-id="${String(id)}"]`);
    if (!tile) return;
    const isShortlisted = state.shortlist.has(String(id));
    const isSeen = state.seen.has(String(id));
    tile.classList.toggle('is-shortlisted', isShortlisted);
    tile.classList.toggle('is-seen', isSeen);
  }

  function refreshPreviewControls() {
    const id = String(state.currentPreviewId || '');
    const hasCurrent = id !== '';
    const isShortlisted = hasCurrent && state.shortlist.has(id);
    if (previewKeep) {
      previewKeep.textContent = isShortlisted ? 'Kept' : 'Keep';
      previewKeep.disabled = isShortlisted;
    }
    if (previewDrop) previewDrop.disabled = !hasCurrent;
    if (previewHave) previewHave.disabled = !hasCurrent;
  }

  function clearActiveHoverTile() {
    if (activeHoverTile && activeHoverTile.classList) {
      activeHoverTile.classList.remove('is-hover-cue');
    }
    activeHoverTile = null;
  }

  function hideHoverBalloon() {
    if (!hoverBalloon) return;
    hoverBalloon.classList.remove('show');
    hoverBalloon.hidden = true;
  }

  function clearHoverCue() {
    clearActiveHoverTile();
    hideHoverBalloon();
  }

  function clampNumber(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function isInTileHoverZone(tileRect, clientX, clientY) {
    if (!tileRect || !tileRect.width || !tileRect.height) return false;
    const cx = tileRect.left + (tileRect.width / 2);
    const cy = tileRect.top + (tileRect.height / 2);
    const halfZoneX = Math.min(TILE_HOVER_ZONE_PX / 2, tileRect.width / 2);
    const halfZoneY = Math.min(TILE_HOVER_ZONE_PX / 2, tileRect.height / 2);
    const dx = Math.abs(Number(clientX || 0) - cx);
    const dy = Math.abs(Number(clientY || 0) - cy);
    return dx <= halfZoneX && dy <= halfZoneY;
  }

  function positionHoverBalloon(clientX, clientY, tileRect) {
    if (!hoverBalloon) return;
    const viewportW = window.innerWidth || document.documentElement.clientWidth || 1200;
    const viewportH = window.innerHeight || document.documentElement.clientHeight || 800;
    const rect = hoverBalloon.getBoundingClientRect();
    const bw = Math.max(180, Math.round(rect.width || 260));
    const bh = Math.max(44, Math.round(rect.height || 58));
    const margin = 8;
    const gap = 12;
    const maxLeft = Math.max(margin, viewportW - bw - margin);
    const maxTop = Math.max(margin, viewportH - bh - margin);
    let left = clampNumber(Math.round(Number(clientX || 0) + HOVER_BALLOON_OFFSET_X), margin, maxLeft);
    let top = clampNumber(Math.round(Number(clientY || 0) + HOVER_BALLOON_OFFSET_Y), margin, maxTop);

    if (tileRect && tileRect.width && tileRect.height) {
      const canRight = tileRect.right + gap + bw <= viewportW - margin;
      const canLeft = tileRect.left - gap - bw >= margin;
      const canTop = tileRect.top - gap - bh >= margin;
      const canBottom = tileRect.bottom + gap + bh <= viewportH - margin;
      const sideTop = clampNumber(Math.round(Number(clientY || 0) + HOVER_BALLOON_OFFSET_Y), margin, maxTop);
      const centeredLeft = clampNumber(Math.round(tileRect.left + ((tileRect.width - bw) / 2)), margin, maxLeft);

      if (canRight) {
        left = Math.round(tileRect.right + gap);
        top = sideTop;
      } else if (canLeft) {
        left = Math.round(tileRect.left - gap - bw);
        top = sideTop;
      } else if (canTop) {
        left = centeredLeft;
        top = Math.round(tileRect.top - gap - bh);
      } else if (canBottom) {
        left = centeredLeft;
        top = Math.round(tileRect.bottom + gap);
      } else {
        left = centeredLeft;
        top = clampNumber(Math.round(tileRect.bottom + gap), margin, maxTop);
      }
    }

    hoverBalloon.style.left = `${left}px`;
    hoverBalloon.style.top = `${top}px`;
  }

  function showHoverBalloon(tile, clientX, clientY, tileRect) {
    if (!hoverBalloon) return;
    if (hoverBalloonThumb) {
      const img = tile && tile.querySelector ? tile.querySelector('img') : null;
      const src = img ? String(img.currentSrc || img.getAttribute('src') || img.getAttribute('data-src') || '') : '';
      if (src) hoverBalloonThumb.src = src;
    }
    hoverBalloon.hidden = false;
    positionHoverBalloon(clientX, clientY, tileRect);
    hoverBalloon.classList.add('show');
  }

  function updateHoverCueFromPointer(e) {
    if (!e) {
      clearHoverCue();
      return;
    }
    if (Number(e.buttons || 0) > 0) {
      clearHoverCue();
      return;
    }
    const pointerType = String(e.pointerType || '').toLowerCase();
    if (pointerType && pointerType !== 'mouse') {
      clearHoverCue();
      return;
    }
    const target = e.target;
    if (!target || !target.closest) {
      clearHoverCue();
      return;
    }
    const tile = target.closest('.ehden365-tile');
    if (!tile || !grid || !grid.contains(tile)) {
      clearHoverCue();
      return;
    }
    const tileRect = tile.getBoundingClientRect();
    if (!isInTileHoverZone(tileRect, e.clientX, e.clientY)) {
      clearHoverCue();
      return;
    }
    if (activeHoverTile !== tile) {
      clearActiveHoverTile();
      activeHoverTile = tile;
      activeHoverTile.classList.add('is-hover-cue');
    }
    showHoverBalloon(tile, e.clientX, e.clientY, tileRect);
  }

  function showToast(message, anchorEl) {
    if (!toast) return;
    const viewportW = window.innerWidth || document.documentElement.clientWidth || 1200;
    const viewportH = window.innerHeight || document.documentElement.clientHeight || 800;
    const anchor = anchorEl && anchorEl.getBoundingClientRect ? anchorEl.getBoundingClientRect() : null;
    let left = 22;
    let top = 64;
    if (anchor) {
      left = Math.round(anchor.right + 10);
      top = Math.round(anchor.top + (anchor.height / 2));
      if (left > viewportW - 230) {
        left = Math.max(10, Math.round(anchor.left - 220));
      }
      top = Math.max(16, Math.min(viewportH - 16, top));
    }
    toast.style.left = `${left}px`;
    toast.style.top = `${top}px`;
    toast.textContent = String(message || '');
    toast.hidden = false;
    toast.classList.add('show');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => { toast.hidden = true; }, 200);
    }, 1850);
  }

  function hintDecideTab() {
    if (!decideTabBtn) return;
    decideTabBtn.classList.remove('genie-hint');
    // Force reflow so rapid repeated picks retrigger animation.
    void decideTabBtn.offsetWidth;
    decideTabBtn.classList.add('genie-hint');
    if (decideHintTimer) clearTimeout(decideHintTimer);
    decideHintTimer = setTimeout(() => {
      decideTabBtn.classList.remove('genie-hint');
    }, 3050);
  }

  function collectDecideIds() {
    return new Set(Array.from(state.shortlist).map(String).filter(Boolean));
  }

  function updateModalLists() {
    renderModalList(enjoyList, Array.from(state.enjoy), 'No enjoyed images yet.', 'enjoy');
    renderModalList(decideList, Array.from(collectDecideIds()), 'No shortlist yet.', 'shortlist');
    if (seenList) seenList.innerHTML = '';
  }

  function syncShortlistFromCheckedTiles() {
    let changed = false;
    Array.from(state.shortlist).forEach((sid) => {
      if (!state.enjoy.has(sid) || state.seen.has(sid)) {
        state.enjoy.add(sid);
        state.seen.delete(sid);
        changed = true;
      }
    });
    if (changed) saveAllSets();
  }

  function updateSelection(id, shouldSelect, markSeenOnUnselect) {
    const sid = String(id || '');
    if (!sid) return;
    let shouldReturnToDecide = false;
    if (shouldSelect) {
      state.shortlist.add(sid);
      state.enjoy.add(sid);
      state.seen.delete(sid);
      if (state.pendingReplacement && Number.isFinite(state.pendingReplacement.index)) {
        const targetIndex = Number(state.pendingReplacement.index);
        insertIntoSetAt(state.shortlist, sid, targetIndex);
        insertIntoSetAt(state.enjoy, sid, targetIndex);
        state.pendingReplacement = null;
        shouldReturnToDecide = true;
      }
    } else {
      state.shortlist.delete(sid);
      state.enjoy.delete(sid);
      if (markSeenOnUnselect) state.seen.add(sid);
      if (state.pendingReplacement && String(state.pendingReplacement.id || '') === sid) {
        // Keep replacement slot active after removing the target image.
      } else if (!markSeenOnUnselect) {
        state.pendingReplacement = null;
      }
    }
    saveAllSets();
    refreshTileState(sid);
    updateModalLists();
    syncHaveState();
    refreshPreviewControls();
    if (shouldReturnToDecide) openModal('decide');
  }

  function closeDecideWithFadeToEnjoy() {
    const decideModal = modals.decide;
    if (!decideModal || decideModal.hidden) {
      closeModals();
      return;
    }
    decideModal.classList.add('is-fading-out');
    if (backdrop) backdrop.classList.add('is-fading-out');
    setTimeout(() => {
      decideModal.classList.remove('is-fading-out');
      if (backdrop) backdrop.classList.remove('is-fading-out');
      closeModals();
    }, 190);
  }

  function beginReplacement(id, index) {
    const sid = String(id || '');
    if (!sid) return;
    const idx = Number.isFinite(Number(index)) ? Number(index) : 0;
    state.pendingReplacement = { id: sid, index: idx };
    updateSelection(sid, false, true);
    closeModals();
  }

  function clearAllSelections() {
    state.shortlist.clear();
    state.enjoy.clear();
    state.seen.clear();
    state.pendingReplacement = null;
    state.tags.clear();
    state.season = 'all';
    state.timeBand = 'all';
    state.month = 'all';
    state.colorTemp = 'all';
    state.sort = 'random';
    state.sortDir = 'asc';
    state.randomSeed = Math.floor(Math.random() * 100000);
    saveAllSets();
    if (sortSel) sortSel.value = state.sort;
    if (seasonSel) seasonSel.value = state.season;
    if (colorSel) colorSel.value = state.colorTemp;
    updateSortModeUi();
    updateFilterModeUi();
    render();
  }

  function openPreviewById(id) {
    const sid = String(id || '');
    if (!sid || !byId.has(sid)) return;
    const img = byId.get(sid);
    state.currentPreviewId = sid;
    if (previewTitle) previewTitle.textContent = String(img.code || sid);
    if (previewImage) {
      const full = String(img.image || '');
      const thumb = String(img.thumb || '');
      previewImage.onerror = () => {
        if (thumb && previewImage.src !== thumb) {
          previewImage.src = thumb;
        }
      };
      previewImage.src = thumb || full;
      if (full && full !== thumb) {
        const pre = new Image();
        pre.onload = () => {
          if (state.currentPreviewId === sid && previewImage) {
            previewImage.src = full;
          }
        };
        pre.src = full;
      }
      previewImage.alt = String(img.code || sid);
    }
    if (previewMeta) {
      previewMeta.textContent = `${String(img.weather || 'unknown')} • ${String(img.time_of_day || 'unknown')} • ${String(img.season || 'unknown')} • moon: ${String(img.moon_phase || 'unknown')}`;
    }
    if (previewOpen) previewOpen.href = String(img.url || '#');
    refreshPreviewControls();
    openModal('preview');
  }

  function closeThumbViewer() {
    if (!thumbViewer) return;
    thumbViewer.classList.remove('quick-only');
    thumbViewer.hidden = true;
    thumbViewer.removeAttribute('data-active-id');
    thumbViewerLoadToken += 1;
    revokeThumbViewerBlobUrl();
    state.currentThumbViewerId = '';
    if (thumbViewerImage) {
      thumbViewerImage.src = '';
      thumbViewerImage.alt = '';
    }
    if (thumbViewerTitle) thumbViewerTitle.textContent = '';
    if (thumbViewerMeta) {
      thumbViewerMeta.textContent = '';
      thumbViewerMeta.hidden = true;
    }
  }

  function openThumbViewerById(id) {
    const sid = String(id || '');
    if (!sid || !byId.has(sid) || !thumbViewer || !thumbViewerImage) return;
    thumbViewer.classList.remove('quick-only');
    const token = ++thumbViewerLoadToken;
    const img = byId.get(sid);
    state.currentThumbViewerId = sid;
    thumbViewer.setAttribute('data-active-id', sid);
    closeModals();
    closePanels();
    const full = String(img.image || '');
    const thumb = String(img.thumb || '');
    thumbViewerImage.onerror = () => {
      if (token !== thumbViewerLoadToken) return;
      thumbViewerImage.onerror = null;
      thumbViewerImage.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
    };
    thumbViewerImage.src = '';
    thumbViewerImage.alt = titleAfterN(img, sid);
    if (thumbViewerTitle) thumbViewerTitle.textContent = titleAfterN(img, sid);
    if (thumbViewerMeta) {
      const meta = minimalMetaText(img);
      thumbViewerMeta.textContent = meta;
      thumbViewerMeta.hidden = !meta;
    }
    thumbViewer.hidden = false;
    void setThumbViewerProtectedSource(full || thumb, thumb, token);
  }

  function openDecidePressPreviewById(id) {
    const sid = String(id || '');
    if (!sid || !byId.has(sid) || !thumbViewer || !thumbViewerImage) return;
    const token = ++thumbViewerLoadToken;
    const img = byId.get(sid);
    state.currentThumbViewerId = sid;
    thumbViewer.setAttribute('data-active-id', sid);
    thumbViewer.classList.add('quick-only');
    const full = String(img.image || '');
    const thumb = String(img.thumb || '');
    thumbViewerImage.onerror = () => {
      if (token !== thumbViewerLoadToken) return;
      thumbViewerImage.onerror = null;
      thumbViewerImage.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
    };
    // Show the thumb immediately so hold-preview appears instantly even if full image fetch is slower.
    thumbViewerImage.src = thumb || '';
    thumbViewerImage.alt = titleAfterN(img, sid);
    if (thumbViewerTitle) thumbViewerTitle.textContent = '';
    if (thumbViewerMeta) {
      thumbViewerMeta.textContent = '';
      thumbViewerMeta.hidden = true;
    }
    thumbViewer.hidden = false;
    void setThumbViewerProtectedSource(full || thumb, thumb, token);
  }

  function clearDecidePressState() {
    if (decidePressTimer) clearTimeout(decidePressTimer);
    decidePressTimer = null;
    decidePressPointerId = null;
    decidePressActive = false;
  }

  function releaseDecidePressPreview() {
    if (decidePressActive) {
      closeThumbViewer();
    }
    clearDecidePressState();
  }

  function clearTilePressState() {
    if (tilePressTimer) clearTimeout(tilePressTimer);
    tilePressTimer = null;
    tilePressPointerId = null;
    tilePressStartX = 0;
    tilePressStartY = 0;
    tilePressId = '';
    tilePressMode = '';
    tilePressHandled = false;
    tilePressPreviewActive = false;
  }

  function releaseTilePressState() {
    const sid = String(tilePressId || '');
    const handled = tilePressHandled;
    if (tilePressPreviewActive) {
      closeThumbViewer();
    }
    clearTilePressState();
    if (handled && sid) {
      tilePressSuppressId = sid;
      tilePressSuppressUntil = Date.now() + 1200;
    }
  }

  function clearTileClickTimer() {
    if (tileClickTimer) clearTimeout(tileClickTimer);
    tileClickTimer = null;
    tileClickId = '';
  }

  function handleGridTileClick(id) {
    const sid = String(id || '');
    if (!sid) return;
    const now = Date.now();
    if (now < tilePressSuppressUntil && tilePressSuppressId === sid) {
      return;
    }
    if (tileClickTimer && tileClickId === sid) {
      clearTileClickTimer();
      updateSelection(sid, false, true);
      return;
    }
    clearTileClickTimer();
    tileClickId = sid;
    tileClickTimer = setTimeout(() => {
      const openId = String(tileClickId || '');
      clearTileClickTimer();
      if (openId) openThumbViewerById(openId);
    }, TILE_CLICK_DELAY_MS);
  }

  function render() {
    const filtered = all.filter(imageMatches);
    const sorted = applySort(filtered);
    state.rendered = sorted;
    if (photoCount) {
      photoCount.textContent = `${sorted.length} ${sorted.length === 1 ? 'photo' : 'photos'}`;
    }

    clearHoverCue();
    grid.innerHTML = sorted.map(tileTemplate).join('');

    ensureObserver();
    grid.querySelectorAll('img[data-src]').forEach(img => observer.observe(img));

    renderCloud(sorted);
    updateModalLists();
    syncHaveState();
    refreshPreviewControls();

    syncUrl();
  }

  function resetScrollAndRender() {
    wallScroll.scrollTo({ top: 0, behavior: 'smooth' });
    render();
  }

  function closePanels() {
    [panelCherry, panelFormulas, panelContact].forEach(p => p.classList.remove('open'));
    [openCherry, openFormulas, openContact].forEach(h => h.setAttribute('aria-expanded', 'false'));
  }

  function openPanel(which) {
    closeModals();
    closePanels();
    if (which === 'cherrypick') {
      panelCherry.classList.add('open');
      openCherry.setAttribute('aria-expanded', 'true');
    } else if (which === 'formulas') {
      panelFormulas.classList.add('open');
      openFormulas.setAttribute('aria-expanded', 'true');
    } else if (which === 'contact') {
      panelContact.classList.add('open');
      openContact.setAttribute('aria-expanded', 'true');
    }
  }

  function togglePanel(which) {
    let panel = null;
    if (which === 'cherrypick') panel = panelCherry;
    else if (which === 'formulas') panel = panelFormulas;
    else if (which === 'contact') panel = panelContact;
    if (!panel) return;
    if (panel.classList.contains('open')) {
      closePanels();
      return;
    }
    openPanel(which);
  }

  function closeModals() {
    Object.values(modals).forEach(m => { if (m) m.hidden = true; });
    if (backdrop) backdrop.hidden = true;
  }

  function openModal(name) {
    closeThumbViewer();
    closePanels();
    closeModals();
    if (name === 'enjoy') {
      // Enjoy is the main wall itself; no overlay modal.
      return;
    }
    if (name === 'decide' || name === 'have') {
      syncShortlistFromCheckedTiles();
      updateModalLists();
      syncHaveState();
    }
    if (modals[name]) {
      modals[name].hidden = false;
      backdrop.hidden = false;
    }
  }

  function schedulePanelClose() {
    if (panelCloseTimer) clearTimeout(panelCloseTimer);
    panelCloseTimer = setTimeout(() => closePanels(), 220);
  }

  function cancelPanelClose() {
    if (panelCloseTimer) clearTimeout(panelCloseTimer);
    panelCloseTimer = null;
  }

  function bindHover(handle, panel, which) {
    if (!handle || !panel) return;
    handle.addEventListener('mouseenter', () => { cancelPanelClose(); openPanel(which); });
    panel.addEventListener('mouseenter', cancelPanelClose);
    handle.addEventListener('mouseleave', schedulePanelClose);
    panel.addEventListener('mouseleave', schedulePanelClose);
    handle.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      cancelPanelClose();
      togglePanel(which);
    });
  }

  bindHover(openCherry, panelCherry, 'cherrypick');
  bindHover(openFormulas, panelFormulas, 'formulas');
  bindHover(openContact, panelContact, 'contact');

  if (entrySplashEnter) {
    entrySplashEnter.addEventListener('click', (e) => {
      e.preventDefault();
      closeEntrySplash(true);
    });
  }
  if (entrySplashSkip) {
    entrySplashSkip.addEventListener('click', (e) => {
      e.preventDefault();
      closeEntrySplash(true);
    });
  }
  if (entrySplashImage) {
    entrySplashImage.addEventListener('load', () => {
      scheduleEntrySplashFit();
    });
  }

  if (zoomOutBtn) {
    zoomOutBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      adjustTileZoom(-12);
    });
  }
  if (zoomInBtn) {
    zoomInBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      adjustTileZoom(12);
    });
  }

  document.querySelectorAll('[data-open-modal]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.getAttribute('data-open-modal')));
  });

  document.querySelectorAll('[data-close-modal]').forEach(btn => {
    btn.addEventListener('click', closeModals);
  });

  if (backdrop) backdrop.addEventListener('click', closeModals);
  if (thumbViewerKeep) {
    thumbViewerKeep.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const id = String(state.currentThumbViewerId || (thumbViewer ? thumbViewer.getAttribute('data-active-id') : '') || '');
      if (!id) return;
      updateSelection(id, true, false);
      showToast('it is in Decide now, keep choosing', thumbViewerKeep);
      hintDecideTab();
      closeThumbViewer();
    });
  }
  if (thumbViewerDrop) {
    thumbViewerDrop.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const id = String(state.currentThumbViewerId || (thumbViewer ? thumbViewer.getAttribute('data-active-id') : '') || '');
      if (!id) return;
      updateSelection(id, false, true);
      closeThumbViewer();
    });
  }
  if (thumbViewer) {
    thumbViewer.addEventListener('click', (e) => {
      if (e.target === thumbViewer) closeThumbViewer();
    });
  }

  if (sortSel) {
    sortSel.addEventListener('change', () => {
      state.sort = normalizeSort(sortSel.value);
      state.randomSeed = Math.floor(Math.random() * 100000);
      updateSortModeUi();
      resetScrollAndRender();
    });
  }
  sortModeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const mode = normalizeSort(btn.getAttribute('data-sort-mode') || '');
      if (mode === 'random') {
        state.sort = 'random';
        state.randomSeed = Math.floor(Math.random() * 100000);
      } else if (mode === state.sort) {
        flipSortDir();
      } else {
        state.sort = mode;
      }
      if (sortSel) sortSel.value = state.sort;
      updateSortModeUi();
      resetScrollAndRender();
    });
  });
  if (seasonSel) {
    seasonSel.addEventListener('change', () => {
      state.season = normalizeSeason(seasonSel.value);
      updateFilterModeUi();
      resetScrollAndRender();
    });
  }
  if (colorSel) {
    colorSel.addEventListener('change', () => {
      state.colorTemp = colorSel.value;
      resetScrollAndRender();
    });
  }

  window.addEventListener('resize', () => {
    applyLayout();
    clearHoverCue();
    if (splashOpen) {
      scheduleEntrySplashFit();
    }
  });
  if (window.visualViewport && typeof window.visualViewport.addEventListener === 'function') {
    window.visualViewport.addEventListener('resize', () => {
      if (splashOpen) {
        scheduleEntrySplashFit();
      }
    }, { passive: true });
  }

  if (wallScroll) {
    wallScroll.addEventListener('scroll', () => {
      clearHoverCue();
    }, { passive: true });
  }

  document.addEventListener('mouseleave', () => {
    clearHoverCue();
  });
  window.addEventListener('blur', () => {
    clearHoverCue();
  });

  if (clearSelectionBtn) {
    clearSelectionBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      clearAllSelections();
      closeDecideWithFadeToEnjoy();
    });
  }

  document.addEventListener('pointerdown', (e) => {
    if (splashOpen) {
      const inSplash = entrySplash && entrySplash.contains(e.target);
      if (!inSplash) {
        e.preventDefault();
        e.stopPropagation();
      }
      return;
    }
    clearHoverCue();
    const tileLink = e.target.closest('.ehden365-tile-link');
    if (tileLink) {
      const mode = resolveTileLongPressMode(e);
      if (!mode) return;
      const tile = tileLink.closest('.ehden365-tile');
      const id = String(tile ? (tile.getAttribute('data-id') || '') : '');
      if (!id) return;
      if (mode === 'desktop-preview') e.preventDefault();
      releaseTilePressState();
      tilePressPointerId = e.pointerId;
      tilePressStartX = Number(e.clientX || 0);
      tilePressStartY = Number(e.clientY || 0);
      tilePressId = id;
      tilePressMode = mode;
      tilePressTimer = setTimeout(() => {
        const sid = String(tilePressId || '');
        if (!sid) return;
        clearTileClickTimer();
        tilePressHandled = true;
        if (tilePressMode === 'tablet-add') {
          updateSelection(sid, true, false);
          showToast('it is in Decide now, keep choosing', tileLink);
          hintDecideTab();
          return;
        }
        tilePressPreviewActive = true;
        openDecidePressPreviewById(sid);
      }, mode === 'tablet-add' ? TILE_LONG_PRESS_MS : TILE_DESKTOP_PREVIEW_MS);
      return;
    }

    const thumb = e.target.closest('#ehden365-modal-decide .ehden365-modal-thumb');
    if (!thumb) return;
    if (!shouldHandleDecideLongPress(e)) return;
    if (e.target.closest('.ehden365-modal-card-actions')) return;
    e.preventDefault();
    const id = String(thumb.getAttribute('data-preview-id') || '');
    if (!id) return;
    clearDecidePressState();
    decidePressPointerId = e.pointerId;
    decidePressStartX = Number(e.clientX || 0);
    decidePressStartY = Number(e.clientY || 0);
    decidePressTimer = setTimeout(() => {
      decidePressActive = true;
      openDecidePressPreviewById(id);
    }, 280);
  });

  document.addEventListener('pointermove', (e) => {
    if (splashOpen) return;
    updateHoverCueFromPointer(e);
    if (tilePressPointerId !== null && e.pointerId === tilePressPointerId) {
      const dx = Math.abs(Number(e.clientX || 0) - tilePressStartX);
      const dy = Math.abs(Number(e.clientY || 0) - tilePressStartY);
      if (dx > TILE_PRESS_MOVE_TOL || dy > TILE_PRESS_MOVE_TOL) {
        releaseTilePressState();
      }
      return;
    }

    if (decidePressPointerId === null || e.pointerId !== decidePressPointerId) return;
    const dx = Math.abs(Number(e.clientX || 0) - decidePressStartX);
    const dy = Math.abs(Number(e.clientY || 0) - decidePressStartY);
    if (dx > 10 || dy > 10) releaseDecidePressPreview();
  });

  document.addEventListener('pointerup', (e) => {
    if (splashOpen) return;
    clearHoverCue();
    if (tilePressPointerId !== null && e.pointerId === tilePressPointerId) {
      releaseTilePressState();
      return;
    }
    if (decidePressPointerId === null || e.pointerId !== decidePressPointerId) return;
    releaseDecidePressPreview();
  });

  document.addEventListener('pointercancel', (e) => {
    if (splashOpen) return;
    clearHoverCue();
    if (tilePressPointerId !== null && e.pointerId === tilePressPointerId) {
      releaseTilePressState();
      return;
    }
    if (decidePressPointerId === null || e.pointerId !== decidePressPointerId) return;
    releaseDecidePressPreview();
  });

  document.addEventListener('click', (e) => {
    if (splashOpen) {
      const inSplash = entrySplash && entrySplash.contains(e.target);
      if (!inSplash) {
        e.preventDefault();
        e.stopPropagation();
      }
      return;
    }
    const tileLink = e.target.closest('.ehden365-tile-link');
    if (tileLink) {
      e.preventDefault();
      const tile = tileLink.closest('.ehden365-tile');
      const id = String(tile ? (tile.getAttribute('data-id') || '') : '');
      if (id) handleGridTileClick(id);
      return;
    }

    const replaceSlot = e.target.closest('[data-replace-slot-id]');
    if (replaceSlot) {
      e.preventDefault();
      const id = String(replaceSlot.getAttribute('data-replace-slot-id') || '');
      const index = Number(replaceSlot.getAttribute('data-replace-slot-index') || '0');
      beginReplacement(id, index);
      return;
    }

    const drop = e.target.closest('[data-drop-id]');
    if (drop) {
      e.preventDefault();
      const id = String(drop.getAttribute('data-drop-id'));
      updateSelection(id, false, true);
      render();
      return;
    }

    const restore = e.target.closest('[data-restore-id]');
    if (restore) {
      e.preventDefault();
      const id = String(restore.getAttribute('data-restore-id'));
      updateSelection(id, true, false);
      return;
    }

    const clearSelection = e.target.closest('[data-clear-selection]');
    if (clearSelection) {
      e.preventDefault();
      clearAllSelections();
      closeDecideWithFadeToEnjoy();
      return;
    }

    const previewTrigger = e.target.closest('[data-open-preview], [data-preview-id]');
    if (previewTrigger) {
      e.preventDefault();
      if (previewTrigger.closest('#ehden365-modal-decide')) {
        return;
      }
      const id = previewTrigger.getAttribute('data-open-preview') || previewTrigger.getAttribute('data-preview-id') || '';
      openPreviewById(id);
      return;
    }

    const seasonBtn = e.target.closest('[data-season-mode]');
    if (seasonBtn) {
      const mode = normalizeSeason(seasonBtn.getAttribute('data-season-mode') || '');
      if (mode !== state.season) {
        state.season = mode;
        if (seasonSel) seasonSel.value = mode;
        updateFilterModeUi();
        resetScrollAndRender();
      } else {
        handleRepeatedFilterPress('time');
      }
      return;
    }

    const timeBtn = e.target.closest('[data-time-mode]');
    if (timeBtn) {
      const mode = normalizeTimeBand(timeBtn.getAttribute('data-time-mode') || '');
      if (mode !== state.timeBand) {
        state.timeBand = mode;
        updateFilterModeUi();
        resetScrollAndRender();
      } else {
        handleRepeatedFilterPress('time');
      }
      return;
    }

    const monthBtn = e.target.closest('[data-month-mode]');
    if (monthBtn) {
      const mode = normalizeMonth(monthBtn.getAttribute('data-month-mode') || '');
      if (mode !== state.month) {
        state.month = mode;
        updateFilterModeUi();
        resetScrollAndRender();
      } else {
        handleRepeatedFilterPress('time');
      }
      return;
    }

    const tagBtn = e.target.closest('[data-tag]');
    if (tagBtn) {
      const t = String(tagBtn.getAttribute('data-tag') || '').toLowerCase();
      if (t) {
        if (state.tags.has(t)) state.tags.delete(t); else state.tags.add(t);
        resetScrollAndRender();
      }
      return;
    }

    const clear = e.target.closest('[data-clear-tags]');
    if (clear) {
      state.tags.clear();
      state.season = 'all';
      state.timeBand = 'all';
      state.month = 'all';
      if (seasonSel) seasonSel.value = 'all';
      updateFilterModeUi();
      resetScrollAndRender();
      return;
    }

    const remove = e.target.closest('[data-remove-id]');
    if (remove) {
      const id = String(remove.getAttribute('data-remove-id'));
      updateSelection(id, false, false);
      return;
    }
  });

  document.addEventListener('contextmenu', (e) => {
    if (!thumbViewer || thumbViewer.hidden) return;
    const target = e.target;
    if (target && target.closest && target.closest('#ehden365-thumb-viewer')) {
      e.preventDefault();
      e.stopPropagation();
    }
  }, true);

  document.addEventListener('dragstart', (e) => {
    const target = e.target;
    if (target && target.closest && target.closest('#ehden365-modal-decide .ehden365-modal-thumb')) {
      e.preventDefault();
      e.stopPropagation();
      return;
    }
    if (!thumbViewer || thumbViewer.hidden) return;
    if (target && target.closest && target.closest('#ehden365-thumb-viewer')) {
      e.preventDefault();
      e.stopPropagation();
    }
  }, true);

  document.addEventListener('keydown', (e) => {
    if (splashOpen) {
      if (e.key === 'Escape') {
        e.preventDefault();
        closeEntrySplash(true);
        return;
      }
      if (e.key === 'Tab') {
        const focusables = getSplashFocusable();
        if (!focusables.length) {
          e.preventDefault();
          return;
        }
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        const active = document.activeElement;
        if (e.shiftKey && active === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && active === last) {
          e.preventDefault();
          first.focus();
        }
      }
      return;
    }
    if (thumbViewer && !thumbViewer.hidden) {
      const key = String(e.key || '').toLowerCase();
      const hasMod = e.ctrlKey || e.metaKey;
      if ((hasMod && (key === 's' || key === 'c')) || key === 'printscreen') {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
    }
    if (e.key === 'Escape') {
      closeThumbViewer();
    }
  }, true);

  function findVariation(img, size, qty, framed) {
    if (!img || !Array.isArray(img.variations)) return null;
    for (const v of img.variations) {
      const a = v.attributes || {};
      if (a.attribute_pa_size === size && a.attribute_pa_quantity === qty && a.attribute_pa_framed === framed) {
        return v;
      }
    }
    return null;
  }

  async function addShortlistToCart() {
    const ids = Array.from(state.shortlist);
    if (!ids.length) return;

    haveSubmit.disabled = true;
    const old = haveSubmit.textContent;

    const size = haveSize.value;
    const qty = haveQty.value;
    const framed = haveFramed.value;
    const frameColor = haveFrameColor.value;

    for (let i = 0; i < ids.length; i++) {
      const id = ids[i];
      const img = byId.get(String(id));
      if (!img) continue;
      haveSubmit.textContent = `Adding ${i + 1}/${ids.length}`;

      const body = new URLSearchParams();
      body.append('product_id', String(id));
      body.append('quantity', '1');

      const v = findVariation(img, size, qty, framed);
      if (v && v.variation_id) {
        body.append('variation_id', String(v.variation_id));
        body.append('variation[attribute_pa_size]', size);
        body.append('variation[attribute_pa_quantity]', qty);
        body.append('variation[attribute_pa_framed]', framed);
      } else {
        body.append('attribute_pa_size', size);
        body.append('attribute_pa_quantity', qty);
        body.append('attribute_pa_framed', framed);
      }
      if (framed === 'yes') body.append('ehden365_frame_color', frameColor);

      try {
        await fetch('/?wc-ajax=add_to_cart', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          credentials: 'same-origin',
          body: body.toString()
        });
      } catch (_) {
        // keep iterating
      }
    }

    haveSubmit.textContent = old;
    window.location.href = '/cart/';
  }

  if (previewKeep) {
    previewKeep.addEventListener('click', () => {
      if (!state.currentPreviewId) return;
      updateSelection(state.currentPreviewId, true, false);
    });
  }
  if (previewDrop) {
    previewDrop.addEventListener('click', () => {
      if (!state.currentPreviewId) return;
      updateSelection(state.currentPreviewId, false, true);
      closeModals();
    });
  }
  if (previewHave) {
    previewHave.addEventListener('click', () => {
      if (!state.currentPreviewId) return;
      updateSelection(state.currentPreviewId, true, false);
      openModal('have');
    });
  }

  if (haveFramed) haveFramed.addEventListener('change', syncHaveState);
  if (haveSubmit) haveSubmit.addEventListener('click', addShortlistToCart);

  applyLayout();
  render();
  if (shouldShowEntrySplash()) {
    openEntrySplash();
  }
})();
</script>
    <?php

    return ob_get_clean();
});
