<?php
/**
 * Ehden365 StratoChrono
 * Visual-first composition studio backed by the existing Moments gallery pool.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_is_stratochrono_route() {
    if (function_exists('is_page') && is_page('stratochrono')) {
        return true;
    }

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    if ($uri === '') {
        return false;
    }

    $path = trim((string) parse_url($uri, PHP_URL_PATH), '/');
    return $path === 'stratochrono';
}

function ehden365_stratochrono_month_name($month) {
    static $names = array(
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    );

    $month = (int) $month;
    return isset($names[$month]) ? $names[$month] : 'Unknown';
}

function ehden365_stratochrono_payload() {
    if (!function_exists('ehden365_wall_build_payload')) {
        return array();
    }

    $base = ehden365_wall_build_payload();
    $items = array();

    foreach ($base as $item) {
        if (!is_array($item) || empty($item['id']) || empty($item['thumb'])) {
            continue;
        }

        $month = isset($item['month']) ? (int) $item['month'] : 0;
        if ($month < 1 || $month > 12) {
            continue;
        }

        $weather = isset($item['weather']) ? strtolower((string) $item['weather']) : 'mixed';
        $time_of_day = isset($item['time_of_day']) ? strtolower((string) $item['time_of_day']) : 'midday';
        $luminosity = isset($item['luminosity']) ? strtolower((string) $item['luminosity']) : 'medium';
        $contrast = isset($item['contrast']) ? strtolower((string) $item['contrast']) : 'medium';
        $season = isset($item['season']) ? strtolower((string) $item['season']) : '';
        $moon_phase = isset($item['moon_phase']) ? strtolower((string) $item['moon_phase']) : '';
        $color_temp = isset($item['color_temp']) ? strtolower((string) $item['color_temp']) : 'neutral';

        $items[] = array(
            'id' => (int) $item['id'],
            'code' => (string) ($item['code'] ?? ''),
            'month' => $month,
            'month_name' => ehden365_stratochrono_month_name($month),
            'season' => $season,
            'time_of_day' => $time_of_day,
            'weather' => $weather,
            'luminosity' => $luminosity,
            'contrast' => $contrast,
            'moon_phase' => $moon_phase,
            'color_temp' => $color_temp,
            'thumb' => (string) $item['thumb'],
            'image' => (string) (!empty($item['image']) ? $item['image'] : $item['thumb']),
            'url' => (string) ($item['url'] ?? ''),
            'capture' => (string) ($item['capture'] ?? ''),
            'keywords' => !empty($item['keywords']) && is_array($item['keywords']) ? array_values($item['keywords']) : array(),
        );
    }

    usort($items, function ($a, $b) {
        $month_cmp = ((int) $a['month']) <=> ((int) $b['month']);
        if ($month_cmp !== 0) {
            return $month_cmp;
        }
        return strcmp((string) $a['code'], (string) $b['code']);
    });

    return $items;
}

add_shortcode('ehden365_stratochrono', function () {
    $items = ehden365_stratochrono_payload();
    $items_json = wp_json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($items_json)) {
        $items_json = '[]';
    }

    $months = array(
        array('short' => 'Jan', 'full' => 'January'),
        array('short' => 'Feb', 'full' => 'February'),
        array('short' => 'Mar', 'full' => 'March'),
        array('short' => 'Apr', 'full' => 'April'),
        array('short' => 'May', 'full' => 'May'),
        array('short' => 'Jun', 'full' => 'June'),
        array('short' => 'Jul', 'full' => 'July'),
        array('short' => 'Aug', 'full' => 'August'),
        array('short' => 'Sep', 'full' => 'September'),
        array('short' => 'Oct', 'full' => 'October'),
        array('short' => 'Nov', 'full' => 'November'),
        array('short' => 'Dec', 'full' => 'December'),
    );
    $months_json = wp_json_encode($months, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($months_json)) {
        $months_json = '[]';
    }

    ob_start();
    ?>
<section id="ehden365-stratochrono" class="ehden365-stratochrono">
  <style>
    :root {
      --sc-bg: #081019;
      --sc-bg-deep: #03070c;
      --sc-panel: rgba(10, 21, 34, 0.88);
      --sc-panel-solid: #0f1b28;
      --sc-panel-soft: rgba(15, 27, 40, 0.72);
      --sc-line: rgba(220, 236, 247, 0.12);
      --sc-line-strong: rgba(220, 236, 247, 0.24);
      --sc-text: #f3f7fa;
      --sc-muted: #a3b5c2;
      --sc-accent: #ff9f45;
      --sc-accent-cool: #7fd6ff;
      --sc-green: #9cd085;
      --sc-red: #ef6e57;
      --sc-shadow: 0 24px 80px rgba(0, 0, 0, 0.36);
      --sc-radius: 22px;
      --sc-header-h: 74px;
      --sc-footer-h: 68px;
      --sc-font: "Helvetica Neue", Helvetica, Arial, sans-serif;
    }

    .ehden365-stratochrono,
    .ehden365-stratochrono * {
      box-sizing: border-box;
    }

    .ehden365-stratochrono {
      min-height: 100vh;
      color: var(--sc-text);
      background:
        radial-gradient(circle at top left, rgba(127, 214, 255, 0.14), transparent 34%),
        radial-gradient(circle at top right, rgba(255, 159, 69, 0.14), transparent 28%),
        linear-gradient(135deg, #09111a 0%, #050a10 48%, #08121c 100%);
      font-family: var(--sc-font);
      position: relative;
      overflow: hidden;
    }

    .ehden365-stratochrono::before,
    .ehden365-stratochrono::after {
      content: "";
      position: fixed;
      inset: auto;
      pointer-events: none;
      z-index: 0;
      filter: blur(30px);
      opacity: 0.72;
    }

    .ehden365-stratochrono::before {
      width: 28vw;
      height: 28vw;
      min-width: 220px;
      min-height: 220px;
      border-radius: 50%;
      background: rgba(127, 214, 255, 0.1);
      top: -8vw;
      left: -6vw;
    }

    .ehden365-stratochrono::after {
      width: 24vw;
      height: 24vw;
      min-width: 180px;
      min-height: 180px;
      border-radius: 50%;
      background: rgba(255, 159, 69, 0.1);
      bottom: -7vw;
      right: -4vw;
    }

    .sc-shell {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: grid;
      grid-template-rows: var(--sc-header-h) 1fr var(--sc-footer-h);
    }

    .sc-header,
    .sc-footer {
      display: grid;
      align-items: center;
      gap: 14px;
      padding: 14px 20px;
      background: linear-gradient(180deg, rgba(5, 10, 16, 0.95), rgba(5, 10, 16, 0.72));
      backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--sc-line);
    }

    .sc-header {
      grid-template-columns: minmax(180px, 1fr) minmax(220px, 1fr) minmax(180px, 1fr);
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .sc-header__brand {
      display: grid;
      gap: 3px;
      align-content: center;
    }

    .sc-eyebrow {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.18em;
      color: var(--sc-accent-cool);
    }

    .sc-header__title {
      font-size: 24px;
      font-weight: 700;
      line-height: 1;
      letter-spacing: -0.04em;
    }

    .sc-header__preset {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 44px;
      padding: 0 18px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid var(--sc-line);
      font-size: 15px;
      letter-spacing: 0.02em;
      text-transform: lowercase;
      text-align: center;
    }

    .sc-header__progress {
      justify-self: end;
      display: grid;
      gap: 4px;
      text-align: right;
    }

    .sc-header__progress strong {
      font-size: 16px;
      font-weight: 700;
    }

    .sc-header__progress span {
      font-size: 12px;
      color: var(--sc-muted);
    }

    .sc-main {
      display: grid;
      grid-template-columns: minmax(380px, 54vw) minmax(320px, 1fr);
      gap: 18px;
      padding: 18px 20px;
      min-height: 0;
    }

    .sc-preview-column {
      display: grid;
      grid-template-rows: minmax(0, 1fr) auto;
      gap: 18px;
      min-height: 0;
    }

    .sc-preview-card,
    .sc-months-card,
    .sc-panel-card {
      background: linear-gradient(180deg, rgba(15, 27, 40, 0.92), rgba(8, 17, 28, 0.9));
      border: 1px solid var(--sc-line);
      border-radius: var(--sc-radius);
      box-shadow: var(--sc-shadow);
      overflow: hidden;
    }

    .sc-preview-card {
      padding: 16px;
      display: grid;
      grid-template-rows: auto auto auto;
      gap: 14px;
      min-height: 0;
      align-content: start;
    }

    .sc-preview-meta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .sc-preview-tools {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 14px;
      flex-wrap: wrap;
    }

    .sc-preview-title {
      display: grid;
      gap: 4px;
    }

    .sc-preview-title strong {
      font-size: 16px;
      font-weight: 700;
      letter-spacing: 0.01em;
    }

    .sc-preview-title span {
      font-size: 13px;
      color: var(--sc-muted);
    }

    .sc-preview-signal {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 12px;
      border-radius: 999px;
      background: rgba(127, 214, 255, 0.08);
      border: 1px solid rgba(127, 214, 255, 0.16);
      color: var(--sc-accent-cool);
      font-size: 12px;
      white-space: nowrap;
    }

    .sc-phase-control {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      padding: 8px 12px 8px 8px;
      border-radius: 20px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      background: rgba(255, 255, 255, 0.04);
    }

    .sc-phase-knob {
      --phase-angle: 0deg;
      appearance: none;
      position: relative;
      width: 72px;
      height: 72px;
      padding: 0;
      border: 0;
      border-radius: 50%;
      background:
        radial-gradient(circle at 32% 24%, rgba(255, 255, 255, 0.34), transparent 22%),
        linear-gradient(145deg, rgba(255, 255, 255, 0.12), rgba(8, 17, 28, 0.95));
      box-shadow:
        inset 0 2px 8px rgba(255, 255, 255, 0.08),
        inset 0 -14px 22px rgba(0, 0, 0, 0.42),
        0 14px 28px rgba(0, 0, 0, 0.28);
      cursor: grab;
      flex: 0 0 auto;
    }

    .sc-phase-knob::before {
      content: "";
      position: absolute;
      inset: 5px;
      border-radius: 50%;
      border: 1px solid rgba(255, 255, 255, 0.08);
      background:
        repeating-conic-gradient(
          from -90deg,
          rgba(255, 255, 255, 0.34) 0deg 4deg,
          transparent 4deg 30deg
        ),
        radial-gradient(circle at 50% 50%, rgba(13, 25, 39, 0.16) 0 54%, rgba(6, 12, 20, 0.92) 55% 100%);
      opacity: 0.9;
    }

    .sc-phase-knob::after {
      content: "";
      position: absolute;
      left: calc(50% - 2px);
      top: 10px;
      width: 4px;
      height: 24px;
      border-radius: 999px;
      background: linear-gradient(180deg, #ffffff, #8ad9ff 72%, #4ca5ff 100%);
      box-shadow: 0 0 12px rgba(127, 214, 255, 0.3);
      transform: rotate(var(--phase-angle));
      transform-origin: 50% 26px;
    }

    .sc-phase-knob.is-dragging {
      cursor: grabbing;
    }

    .sc-phase-knob:focus-visible {
      outline: 2px solid rgba(127, 214, 255, 0.9);
      outline-offset: 3px;
    }

    .sc-phase-knob__core {
      position: absolute;
      inset: 19px;
      border-radius: 50%;
      background:
        radial-gradient(circle at 34% 28%, rgba(255, 255, 255, 0.24), transparent 30%),
        linear-gradient(180deg, rgba(16, 30, 46, 0.98), rgba(4, 10, 16, 0.98));
      border: 1px solid rgba(255, 255, 255, 0.06);
      box-shadow: inset 0 1px 4px rgba(255, 255, 255, 0.06);
    }

    .sc-phase-meta {
      display: flex;
      align-items: baseline;
      gap: 8px;
      min-width: 0;
    }

    .sc-phase-meta strong {
      font-size: 13px;
      font-weight: 700;
      color: var(--sc-accent-cool);
      white-space: nowrap;
    }

    .sc-phase-meta p {
      margin: 0;
      font-size: 11px;
      color: var(--sc-muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sc-preview-canvas {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      border-radius: 18px;
      overflow: hidden;
      background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.03), rgba(255, 255, 255, 0)),
        linear-gradient(135deg, #15293b 0%, #09131d 100%);
      border: 1px solid rgba(255, 255, 255, 0.06);
      align-self: start;
    }

    .sc-preview-placeholder {
      position: absolute;
      inset: 0;
      z-index: 1;
      pointer-events: none;
    }

    .sc-preview-slot {
      position: absolute;
      top: 0;
      bottom: 0;
      border-right: 1px solid rgba(255, 255, 255, 0.08);
      background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.02), rgba(255, 255, 255, 0)),
        linear-gradient(180deg, rgba(127, 214, 255, 0.04), rgba(255, 159, 69, 0.02));
    }

    .sc-preview-slot.is-terminal {
      border-right: none;
    }

    .sc-preview-slot::after {
      content: attr(data-label);
      position: absolute;
      left: 50%;
      bottom: 18px;
      transform: translateX(-50%) rotate(-90deg);
      transform-origin: center;
      font-size: 12px;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.26);
      white-space: nowrap;
    }

    .sc-preview-slot.is-unlabeled::after {
      content: "";
    }

    .sc-preview-slot.is-active {
      background: linear-gradient(180deg, rgba(255, 159, 69, 0.12), rgba(255, 159, 69, 0.02));
    }

    .sc-preview-slot.is-active::before {
      content: "";
      position: absolute;
      inset: 0;
      border: 2px solid rgba(255, 159, 69, 0.75);
      pointer-events: none;
    }

    .sc-preview-layer {
      position: absolute;
      inset: 0;
      background-size: cover;
      background-position: center top;
      opacity: 0;
      transition: opacity 280ms ease;
    }

    .sc-preview-layer.is-ready {
      opacity: 1;
    }

    .sc-preview-band-jump {
      position: absolute;
      top: 0;
      bottom: 0;
      width: calc(100% / 12);
      background: transparent;
      border: 0;
      cursor: pointer;
      z-index: 3;
    }

    .sc-preview-band-jump:focus-visible {
      outline: 2px solid var(--sc-accent-cool);
      outline-offset: -2px;
    }

    .sc-preview-notes {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }

    .sc-stat {
      padding: 12px 14px;
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.05);
      display: grid;
      gap: 3px;
      min-width: 0;
    }

    .sc-stat--phase {
      background: rgba(127, 214, 255, 0.04);
      border-color: rgba(127, 214, 255, 0.1);
    }

    .sc-stat span {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.14em;
      color: var(--sc-muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sc-stat strong {
      font-size: 14px;
      font-weight: 700;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sc-months-card {
      padding: 12px;
    }

    .sc-months-strip {
      display: grid;
      grid-template-columns: repeat(12, minmax(92px, 1fr));
      gap: 10px;
      overflow-x: auto;
      padding-bottom: 2px;
      scrollbar-width: thin;
    }

    .sc-month-thumb {
      min-width: 92px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      overflow: hidden;
      background: rgba(255, 255, 255, 0.03);
      cursor: pointer;
      transition: transform 180ms ease, border-color 180ms ease, background 180ms ease;
    }

    .sc-month-thumb:hover {
      transform: translateY(-2px);
      border-color: rgba(255, 159, 69, 0.38);
    }

    .sc-month-thumb.is-active {
      border-color: rgba(255, 159, 69, 0.8);
      box-shadow: 0 0 0 1px rgba(255, 159, 69, 0.22);
    }

    .sc-month-thumb__image {
      aspect-ratio: 4 / 3;
      background-size: cover;
      background-position: center;
      background-color: #132232;
      position: relative;
    }

    .sc-month-thumb__image::after {
      content: "";
      position: absolute;
      inset: auto 0 0;
      height: 44%;
      background: linear-gradient(180deg, transparent, rgba(0, 0, 0, 0.48));
    }

    .sc-month-thumb__image.is-empty {
      background:
        linear-gradient(145deg, rgba(127, 214, 255, 0.1), rgba(255, 159, 69, 0.08)),
        linear-gradient(180deg, #152739, #0b141d);
    }

    .sc-month-thumb__label {
      padding: 10px;
      display: grid;
      gap: 2px;
      position: relative;
    }

    .sc-month-thumb__label strong {
      font-size: 13px;
      font-weight: 700;
    }

    .sc-month-thumb__label span {
      font-size: 11px;
      color: var(--sc-muted);
    }

    .sc-panel-column {
      min-height: 0;
      display: grid;
      grid-template-rows: 1fr;
    }

    .sc-panel-card {
      display: grid;
      grid-template-rows: auto auto 1fr auto;
      min-height: 0;
    }

    .sc-panel-head {
      padding: 18px 18px 14px;
      border-bottom: 1px solid var(--sc-line);
      display: grid;
      gap: 8px;
    }

    .sc-panel-head__top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .sc-panel-head__title {
      display: grid;
      gap: 6px;
    }

    .sc-panel-head__title h2 {
      margin: 0;
      font-size: 32px;
      line-height: 0.95;
      letter-spacing: -0.05em;
    }

    .sc-panel-head__summary {
      font-size: 14px;
      color: var(--sc-muted);
      max-width: 48ch;
      line-height: 1.45;
    }

    .sc-why-toggle {
      appearance: none;
      border: 1px solid rgba(127, 214, 255, 0.22);
      background: rgba(127, 214, 255, 0.08);
      color: var(--sc-accent-cool);
      border-radius: 999px;
      padding: 10px 14px;
      font-size: 12px;
      font-weight: 700;
      text-transform: lowercase;
      cursor: pointer;
    }

    .sc-why-panel {
      display: none;
      padding: 14px 18px 16px;
      border-bottom: 1px solid var(--sc-line);
      background: rgba(127, 214, 255, 0.04);
      color: #dfeaf1;
      font-size: 14px;
      line-height: 1.55;
    }

    .sc-why-panel.is-open {
      display: block;
    }

    .sc-panel-body {
      min-height: 0;
      overflow: auto;
      padding: 18px;
      display: grid;
      gap: 18px;
      align-content: start;
    }

    .sc-steering {
      display: grid;
      gap: 14px;
      padding: 16px;
      border: 1px solid rgba(255, 255, 255, 0.06);
      background: rgba(255, 255, 255, 0.03);
      border-radius: 18px;
    }

    .sc-steering__head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .sc-steering__head strong {
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }

    .sc-reset {
      appearance: none;
      border: 0;
      background: transparent;
      color: var(--sc-accent);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      padding: 0;
      text-transform: lowercase;
    }

    .sc-slider {
      display: grid;
      gap: 8px;
    }

    .sc-slider__labels {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      font-size: 12px;
      color: var(--sc-muted);
    }

    .sc-slider__labels strong {
      font-size: 13px;
      color: var(--sc-text);
      font-weight: 700;
    }

    .sc-slider input[type="range"] {
      width: 100%;
      accent-color: var(--sc-accent);
    }

    .sc-current-pick {
      display: none;
      gap: 10px;
      padding: 14px;
      border-radius: 18px;
      background: rgba(255, 159, 69, 0.08);
      border: 1px solid rgba(255, 159, 69, 0.2);
    }

    .sc-current-pick.is-visible {
      display: grid;
    }

    .sc-current-pick__row {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .sc-current-pick img {
      width: 84px;
      aspect-ratio: 4 / 3;
      object-fit: cover;
      border-radius: 12px;
    }

    .sc-current-pick__copy {
      display: grid;
      gap: 4px;
      min-width: 0;
    }

    .sc-current-pick__copy strong {
      font-size: 14px;
    }

    .sc-current-pick__copy span {
      font-size: 12px;
      color: var(--sc-muted);
    }

    .sc-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .sc-card {
      display: grid;
      gap: 10px;
      padding: 10px;
      border-radius: 18px;
      border: 1px solid rgba(255, 255, 255, 0.07);
      background: rgba(255, 255, 255, 0.03);
      transition: transform 180ms ease, border-color 180ms ease, background 180ms ease;
      position: relative;
    }

    .sc-card:hover {
      transform: translateY(-2px);
      border-color: rgba(127, 214, 255, 0.3);
    }

    .sc-card.is-selected {
      border-color: rgba(255, 159, 69, 0.84);
      box-shadow: 0 0 0 1px rgba(255, 159, 69, 0.22);
      background: rgba(255, 159, 69, 0.06);
    }

    .sc-card__image {
      position: relative;
      aspect-ratio: 16 / 10;
      border-radius: 14px;
      overflow: hidden;
      background: #122030;
    }

    .sc-card__image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .sc-card__assign {
      position: absolute;
      inset: 0;
      appearance: none;
      border: 0;
      background: transparent;
      cursor: pointer;
    }

    .sc-card__expand {
      position: absolute;
      right: 10px;
      bottom: 10px;
      width: 38px;
      height: 38px;
      display: grid;
      place-items: center;
      border-radius: 999px;
      border: 1px solid rgba(255, 255, 255, 0.18);
      background: rgba(3, 7, 12, 0.56);
      color: var(--sc-text);
      font-size: 18px;
      cursor: pointer;
      z-index: 1;
    }

    .sc-card__meta {
      display: grid;
      gap: 8px;
    }

    .sc-card__code {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-size: 13px;
      font-weight: 700;
    }

    .sc-card__code small {
      color: var(--sc-muted);
      font-size: 11px;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.14em;
    }

    .sc-card__pills {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    .sc-pill {
      display: inline-flex;
      align-items: center;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 11px;
      text-transform: lowercase;
      border: 1px solid rgba(255, 255, 255, 0.08);
      background: rgba(255, 255, 255, 0.04);
      color: #dbe7ef;
    }

    .sc-panel-foot {
      padding: 14px 18px 18px;
      border-top: 1px solid var(--sc-line);
      display: grid;
      gap: 10px;
    }

    .sc-footer {
      grid-template-columns: minmax(160px, 1fr) auto auto;
      border-top: 1px solid var(--sc-line);
      border-bottom: none;
    }

    .sc-save-state {
      display: grid;
      gap: 2px;
    }

    .sc-save-state strong {
      font-size: 13px;
      font-weight: 700;
    }

    .sc-save-state span {
      font-size: 12px;
      color: var(--sc-muted);
    }

    .sc-button {
      appearance: none;
      border: 1px solid rgba(255, 255, 255, 0.12);
      color: var(--sc-text);
      background: rgba(255, 255, 255, 0.05);
      border-radius: 999px;
      padding: 11px 16px;
      font-size: 13px;
      font-weight: 700;
      text-transform: lowercase;
      cursor: pointer;
      white-space: nowrap;
    }

    .sc-button--accent {
      border-color: transparent;
      background: linear-gradient(135deg, #ff9f45, #ff6e45);
      color: #081019;
    }

    .sc-button[disabled] {
      opacity: 0.45;
      cursor: not-allowed;
    }

    .sc-overlay {
      position: fixed;
      inset: 0;
      z-index: 30;
      display: none;
      place-items: center;
      padding: 28px;
      background: rgba(3, 7, 12, 0.78);
      backdrop-filter: blur(16px);
    }

    .sc-overlay.is-open {
      display: grid;
    }

    .sc-chooser,
    .sc-tier-sheet,
    .sc-lightbox {
      width: min(1120px, 100%);
      border-radius: 28px;
      background: linear-gradient(180deg, rgba(10, 18, 28, 0.96), rgba(6, 12, 20, 0.98));
      border: 1px solid rgba(255, 255, 255, 0.1);
      box-shadow: 0 30px 90px rgba(0, 0, 0, 0.52);
      overflow: hidden;
    }

    .sc-chooser {
      padding: 28px;
      display: grid;
      gap: 24px;
    }

    .sc-chooser__head {
      display: grid;
      gap: 8px;
      max-width: 60ch;
    }

    .sc-chooser__head h2 {
      margin: 0;
      font-size: clamp(34px, 5vw, 60px);
      line-height: 0.96;
      letter-spacing: -0.06em;
    }

    .sc-chooser__head p {
      margin: 0;
      font-size: 15px;
      color: var(--sc-muted);
      line-height: 1.6;
    }

    .sc-chooser-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .sc-preset-card {
      padding: 18px;
      border-radius: 22px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02)),
        linear-gradient(135deg, rgba(127, 214, 255, 0.08), rgba(255, 159, 69, 0.06));
      display: grid;
      gap: 16px;
      cursor: pointer;
      text-align: left;
      transition: transform 180ms ease, border-color 180ms ease;
    }

    .sc-preset-card:hover {
      transform: translateY(-3px);
      border-color: rgba(255, 159, 69, 0.4);
    }

    .sc-preset-card__sample {
      aspect-ratio: 4 / 1;
      border-radius: 16px;
      overflow: hidden;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 2px;
      background: rgba(255, 255, 255, 0.03);
    }

    .sc-preset-card__sample span {
      background-size: cover;
      background-position: center;
      min-height: 86px;
    }

    .sc-preset-card__meta {
      display: grid;
      gap: 7px;
    }

    .sc-preset-card__meta strong {
      font-size: 21px;
      line-height: 1;
      letter-spacing: -0.04em;
    }

    .sc-preset-card__meta p {
      margin: 0;
      color: var(--sc-muted);
      font-size: 13px;
      line-height: 1.5;
    }

    .sc-resume-row {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      justify-content: space-between;
      padding-top: 4px;
      border-top: 1px solid rgba(255, 255, 255, 0.06);
    }

    .sc-resume-copy {
      font-size: 13px;
      color: var(--sc-muted);
    }

    .sc-tier-sheet {
      padding: 24px;
      display: grid;
      gap: 16px;
      max-width: 920px;
    }

    .sc-tier-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .sc-tier-card {
      padding: 18px;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      display: grid;
      gap: 10px;
    }

    .sc-tier-card strong {
      font-size: 20px;
      letter-spacing: -0.04em;
    }

    .sc-tier-card p {
      margin: 0;
      color: var(--sc-muted);
      font-size: 13px;
      line-height: 1.55;
    }

    .sc-tier-card span {
      font-size: 11px;
      color: var(--sc-accent-cool);
      text-transform: uppercase;
      letter-spacing: 0.16em;
    }

    .sc-lightbox {
      width: min(1140px, 100%);
      max-height: min(92vh, 920px);
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      padding: 12px;
      background: rgba(5, 9, 15, 0.92);
    }

    .sc-lightbox img {
      width: 100%;
      height: 100%;
      max-height: calc(92vh - 24px);
      object-fit: contain;
      border-radius: 22px;
      background: #050a10;
    }

    @media (max-width: 1240px) {
      .sc-main {
        grid-template-columns: 1fr;
      }

      .sc-preview-column {
        grid-template-rows: auto auto;
      }

      .sc-preview-canvas {
        aspect-ratio: 16 / 9;
      }

      .sc-preview-tools {
        justify-content: flex-start;
      }
    }

    @media (max-width: 980px) {
      .sc-header {
        grid-template-columns: 1fr;
        text-align: left;
      }

      .sc-header__preset,
      .sc-header__progress {
        justify-self: start;
        text-align: left;
      }

      .sc-preview-notes,
      .sc-grid,
      .sc-chooser-grid,
      .sc-tier-grid {
        grid-template-columns: 1fr;
      }

      .sc-panel-head__top {
        flex-direction: column;
      }

      .sc-footer {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 720px) {
      .sc-shell {
        grid-template-rows: auto 1fr auto;
      }

      .sc-main {
        padding: 12px;
      }

      .sc-header,
      .sc-footer {
        padding: 12px;
      }

      .sc-preview-card,
      .sc-panel-head,
      .sc-panel-body,
      .sc-panel-foot,
      .sc-months-card {
        padding-left: 12px;
        padding-right: 12px;
      }

      .sc-preview-canvas {
        aspect-ratio: 16 / 9;
      }

      .sc-phase-control {
        width: 100%;
        justify-content: space-between;
      }

      .sc-chooser,
      .sc-tier-sheet,
      .sc-lightbox {
        padding: 16px;
      }
    }
  </style>

  <div class="sc-shell">
    <header class="sc-header">
      <div class="sc-header__brand">
        <span class="sc-eyebrow">Ehden365 composition studio</span>
        <div class="sc-header__title">StratoChrono</div>
      </div>
      <div id="sc-header-preset" class="sc-header__preset">choose a preset to begin</div>
      <div class="sc-header__progress">
        <strong id="sc-progress-count">0 of 12 months assigned</strong>
        <span id="sc-progress-subline">The composite preview is always live.</span>
      </div>
    </header>

    <main class="sc-main">
      <div class="sc-preview-column">
        <section class="sc-preview-card">
          <div class="sc-preview-meta">
            <div class="sc-preview-title">
              <strong id="sc-preview-title">A held year, arranged one month at a time</strong>
              <span id="sc-preview-subtitle">Pick a preset or start directly from the Moments collection.</span>
            </div>
            <div class="sc-preview-tools">
              <div class="sc-preview-signal" id="sc-preview-signal">preview waiting for a first pass</div>
              <div class="sc-phase-control">
                <button id="sc-phase-knob" class="sc-phase-knob" type="button" aria-label="Rotate the circular year seam">
                  <span class="sc-phase-knob__core"></span>
                </button>
              </div>
            </div>
          </div>

          <div class="sc-preview-canvas" id="sc-preview-canvas">
            <div class="sc-preview-placeholder" id="sc-preview-placeholder"></div>
          </div>

          <div class="sc-preview-notes">
            <div class="sc-stat">
              <span>Active month</span>
              <strong id="sc-stat-month">January</strong>
            </div>
            <div class="sc-stat">
              <span>Current slice</span>
              <strong id="sc-stat-slice">Unassigned</strong>
            </div>
            <div class="sc-stat">
              <span>Preset dynamic</span>
              <strong id="sc-stat-preset">Not started</strong>
            </div>
            <div class="sc-stat sc-stat--phase">
              <span>Year phase</span>
              <div class="sc-phase-meta">
                <strong id="sc-phase-value">0deg</strong>
                <p id="sc-phase-copy">dec -> jan seam</p>
              </div>
            </div>
          </div>
        </section>

        <section class="sc-months-card">
          <div id="sc-months-strip" class="sc-months-strip"></div>
        </section>
      </div>

      <div class="sc-panel-column">
        <section class="sc-panel-card">
          <div class="sc-panel-head">
            <div class="sc-panel-head__top">
              <div class="sc-panel-head__title">
                <span class="sc-eyebrow">active month</span>
                <h2 id="sc-month-title">January</h2>
                <div id="sc-month-summary" class="sc-panel-head__summary">Choose a preset to generate a first pass, or start from the gallery with no assignments.</div>
              </div>
              <button id="sc-why-toggle" class="sc-why-toggle" type="button">why suggested</button>
            </div>
          </div>

          <div id="sc-why-panel" class="sc-why-panel"></div>

          <div class="sc-panel-body">
            <div class="sc-steering">
              <div class="sc-steering__head">
                <strong>Steer this month</strong>
                <button id="sc-reset" class="sc-reset" type="button">reset to preset</button>
              </div>

              <label class="sc-slider">
                <div class="sc-slider__labels">
                  <span>Open sky</span>
                  <strong>Sky</strong>
                  <span>Rich atmosphere</span>
                </div>
                <input id="sc-sky" type="range" min="0" max="100" step="1" value="50" />
              </label>

              <label class="sc-slider">
                <div class="sc-slider__labels">
                  <span>Earlier in the day</span>
                  <strong>Light</strong>
                  <span>Later in the day</span>
                </div>
                <input id="sc-light" type="range" min="0" max="100" step="1" value="50" />
              </label>

              <label class="sc-slider">
                <div class="sc-slider__labels">
                  <span>Quiet</span>
                  <strong>Mood</strong>
                  <span>Dramatic</span>
                </div>
                <input id="sc-mood" type="range" min="0" max="100" step="1" value="50" />
              </label>
            </div>

            <div id="sc-current-pick" class="sc-current-pick"></div>
            <div id="sc-candidate-grid" class="sc-grid"></div>
          </div>

          <div class="sc-panel-foot">
            <div class="sc-panel-head__summary">
              The visual prototype uses the current Moments gallery pool as a stand-in for the future archive query engine.
            </div>
          </div>
        </section>
      </div>
    </main>

    <footer class="sc-footer">
      <div class="sc-save-state">
        <strong id="sc-save-title">Unsaved changes</strong>
        <span id="sc-save-copy">The local recipe will appear here once you start composing.</span>
      </div>
      <button id="sc-start-over" class="sc-button" type="button">start over</button>
      <button id="sc-continue" class="sc-button sc-button--accent" type="button" disabled>continue</button>
    </footer>
  </div>

  <div id="sc-chooser-overlay" class="sc-overlay is-open">
    <div class="sc-chooser">
      <div class="sc-chooser__head">
        <span class="sc-eyebrow">StratoChrono</span>
        <h2>Arrange a year as a living instrument, not a database.</h2>
        <p>
          This first pass reuses the current gallery images as a pilot archive. Choose a dynamic, let the system draft the year, then refine each month until the sequence feels true.
        </p>
      </div>

      <div id="sc-chooser-grid" class="sc-chooser-grid"></div>

      <div id="sc-resume-row" class="sc-resume-row" hidden>
        <div class="sc-resume-copy" id="sc-resume-copy">A local draft is available on this device.</div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button id="sc-resume" class="sc-button sc-button--accent" type="button">resume saved draft</button>
          <button id="sc-discard" class="sc-button" type="button">discard and restart</button>
        </div>
      </div>
    </div>
  </div>

  <div id="sc-tier-overlay" class="sc-overlay">
    <div class="sc-tier-sheet">
      <div class="sc-chooser__head" style="gap:6px;">
        <span class="sc-eyebrow">Tier routing</span>
        <h2 style="font-size:44px;">The composition is ready to become a product.</h2>
        <p>This is the visual checkpoint. WooCommerce routing and provenance registration come next.</p>
      </div>
      <div class="sc-tier-grid">
        <div class="sc-tier-card">
          <span>Tier one</span>
          <strong>Digital wallpaper</strong>
          <p>A self-serve, high-resolution file for immediate download and sharing.</p>
        </div>
        <div class="sc-tier-card">
          <span>Tier two</span>
          <strong>Print on demand</strong>
          <p>The same composition routed into the existing print pipeline with size and finish options.</p>
        </div>
        <div class="sc-tier-card">
          <span>Tier three</span>
          <strong>Pièce unique</strong>
          <p>A certified composition with provenance, uniqueness checks, and the premium object pathway.</p>
        </div>
      </div>
      <div style="display:flex; justify-content:flex-end;">
        <button id="sc-tier-close" class="sc-button sc-button--accent" type="button">back to the year</button>
      </div>
    </div>
  </div>

  <div id="sc-lightbox-overlay" class="sc-overlay">
    <div class="sc-lightbox">
      <img id="sc-lightbox-image" src="" alt="" />
    </div>
  </div>

  <script type="application/json" id="sc-items-json"><?php echo $items_json; ?></script>
  <script type="application/json" id="sc-months-json"><?php echo $months_json; ?></script>
  <script>
    (() => {
      const itemsNode = document.getElementById('sc-items-json');
      const monthsNode = document.getElementById('sc-months-json');
      const chooserOverlay = document.getElementById('sc-chooser-overlay');
      const chooserGrid = document.getElementById('sc-chooser-grid');
      const resumeRow = document.getElementById('sc-resume-row');
      const resumeCopy = document.getElementById('sc-resume-copy');
      const resumeBtn = document.getElementById('sc-resume');
      const discardBtn = document.getElementById('sc-discard');
      const previewCanvas = document.getElementById('sc-preview-canvas');
      const previewPlaceholder = document.getElementById('sc-preview-placeholder');
      const monthsStrip = document.getElementById('sc-months-strip');
      const monthTitle = document.getElementById('sc-month-title');
      const monthSummary = document.getElementById('sc-month-summary');
      const whyToggle = document.getElementById('sc-why-toggle');
      const whyPanel = document.getElementById('sc-why-panel');
      const candidateGrid = document.getElementById('sc-candidate-grid');
      const currentPick = document.getElementById('sc-current-pick');
      const skyInput = document.getElementById('sc-sky');
      const lightInput = document.getElementById('sc-light');
      const moodInput = document.getElementById('sc-mood');
      const resetBtn = document.getElementById('sc-reset');
      const continueBtn = document.getElementById('sc-continue');
      const startOverBtn = document.getElementById('sc-start-over');
      const tierOverlay = document.getElementById('sc-tier-overlay');
      const tierClose = document.getElementById('sc-tier-close');
      const lightboxOverlay = document.getElementById('sc-lightbox-overlay');
      const lightboxImage = document.getElementById('sc-lightbox-image');
      const headerPreset = document.getElementById('sc-header-preset');
      const progressCount = document.getElementById('sc-progress-count');
      const progressSubline = document.getElementById('sc-progress-subline');
      const previewTitle = document.getElementById('sc-preview-title');
      const previewSubtitle = document.getElementById('sc-preview-subtitle');
      const previewSignal = document.getElementById('sc-preview-signal');
      const phaseKnob = document.getElementById('sc-phase-knob');
      const phaseValue = document.getElementById('sc-phase-value');
      const phaseCopy = document.getElementById('sc-phase-copy');
      const statMonth = document.getElementById('sc-stat-month');
      const statSlice = document.getElementById('sc-stat-slice');
      const statPreset = document.getElementById('sc-stat-preset');
      const saveTitle = document.getElementById('sc-save-title');
      const saveCopy = document.getElementById('sc-save-copy');

      let items = [];
      let months = [];
      try {
        items = JSON.parse(itemsNode ? (itemsNode.textContent || '[]') : '[]');
      } catch (_) {
        items = [];
      }
      try {
        months = JSON.parse(monthsNode ? (monthsNode.textContent || '[]') : '[]');
      } catch (_) {
        months = [];
      }

      const storageKey = 'ehden365-stratochrono-state-v1';
      const itemsById = new Map(items.map((item) => [String(item.id), item]));
      const timeScale = {
        'night': 0,
        'blue hour': 1,
        'morning': 2,
        'midday': 3,
        'golden hour': 4,
        'dusk': 5
      };
      const skyScale = {
        'clear': 0.1,
        'mostly clear': 0.24,
        'partly cloudy': 0.48,
        'overcast': 0.72,
        'fog': 0.82,
        'drizzle': 0.88,
        'rain': 0.96,
        'snow': 1.0,
        'storm': 1.0,
        'mixed': 0.56
      };
      const moodScale = {
        'low': 0.1,
        'medium': 0.45,
        'high': 0.82
      };

      const presets = [
        {
          id: 'dawn-arc',
          name: 'Dawn Arc',
          description: 'A cool ascent through the year, beginning in blue hush and ending in brighter, later light.',
          gradient: ['#72c9ff', '#9fe6ff', '#ffd08e'],
          monthPlan(index) {
            const t = index / 11;
            return {
              sky: 0.28 + (t * 0.16),
              light: 0.18 + (t * 0.54),
              mood: 0.34 + (t * 0.12)
            };
          }
        },
        {
          id: 'clear-axis',
          name: 'Clear Axis',
          description: 'A stripped, lucid year with open skies, restrained drama, and a strong solar line.',
          gradient: ['#8fe0ff', '#d3f4ff', '#f6c66d'],
          monthPlan(index) {
            const t = index / 11;
            return {
              sky: 0.1 + (Math.abs(0.5 - t) * 0.08),
              light: 0.28 + (t * 0.46),
              mood: 0.18 + (t * 0.18)
            };
          }
        },
        {
          id: 'storm-memory',
          name: 'Storm Memory',
          description: 'A year weighted toward textured weather, heavier skies, and atmospheric change.',
          gradient: ['#5ba8d6', '#7397bb', '#f19157'],
          monthPlan(index) {
            const t = index / 11;
            return {
              sky: 0.78 - (Math.sin(t * Math.PI) * 0.08),
              light: 0.26 + (t * 0.42),
              mood: 0.74
            };
          }
        },
        {
          id: 'quiet-diaspora',
          name: 'Quiet Diaspora',
          description: 'A softer, memory-led year: cooler tones, calmer light, and low-drift transitions.',
          gradient: ['#9acef0', '#8ba7c2', '#dba67b'],
          monthPlan(index) {
            const t = index / 11;
            return {
              sky: 0.38 + (Math.cos(t * Math.PI * 2) * 0.04),
              light: 0.22 + (t * 0.38),
              mood: 0.24
            };
          }
        },
        {
          id: 'blue-hour-veil',
          name: 'Blue Hour Veil',
          description: 'A cooler, more nocturnal sequence leaning into blue hour, dusk, and lunar traces.',
          gradient: ['#6cb0ff', '#94abff', '#bdc7ff'],
          monthPlan(index) {
            const t = index / 11;
            return {
              sky: 0.48,
              light: 0.08 + (t * 0.26),
              mood: 0.56
            };
          }
        },
        {
          id: 'free',
          name: 'Start from the Moments collection',
          description: 'No preset. Enter the builder with a clean year and shape each month directly from the gallery.',
          gradient: ['#5d6f84', '#77879c', '#93a3b2'],
          monthPlan() {
            return { sky: 0.5, light: 0.5, mood: 0.5 };
          },
          freeStart: true
        }
      ];

      const state = {
        presetId: '',
        activeMonth: 0,
        assignments: Array(12).fill(null),
        overrides: Array.from({ length: 12 }, () => ({ sky: 50, light: 50, mood: 50 })),
        phase: 0,
        whyOpen: false,
        lastSavedAt: '',
        saveDirty: false
      };

      function esc(str) {
        return String(str === undefined || str === null ? '' : str)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function labelTime(value) {
        const map = {
          'night': 'Night',
          'blue hour': 'Blue hour',
          'morning': 'Morning',
          'midday': 'Midday',
          'golden hour': 'Golden hour',
          'dusk': 'Dusk'
        };
        return map[value] || 'Mixed light';
      }

      function labelWeather(value) {
        const map = {
          'clear': 'Clear sky',
          'mostly clear': 'Mostly clear',
          'partly cloudy': 'Partly cloudy',
          'overcast': 'Overcast',
          'fog': 'Fog',
          'drizzle': 'Drizzle',
          'rain': 'Rain',
          'snow': 'Snow',
          'storm': 'Storm'
        };
        return map[value] || 'Mixed weather';
      }

      function labelLight(value) {
        const map = {
          'low': 'Dark',
          'medium': 'Soft light',
          'high': 'Full light'
        };
        return map[value] || 'Even light';
      }

      function labelMood(value) {
        const map = {
          'low': 'Quiet',
          'medium': 'Balanced',
          'high': 'Dramatic'
        };
        return map[value] || 'Balanced';
      }

      function labelMoon(value) {
        if (!value || value === 'unknown' || value === 'new moon') {
          return '';
        }
        const map = {
          'crescent': 'Crescent moon',
          'first quarter': 'First quarter',
          'gibbous': 'Gibbous moon',
          'full moon': 'Full moon',
          'waning gibbous': 'Waning gibbous',
          'last quarter': 'Last quarter',
          'waning crescent': 'Waning crescent'
        };
        return map[value] || '';
      }

      function colorTempValue(item) {
        if (item.color_temp === 'cool') return 0.2;
        if (item.color_temp === 'neutral') return 0.5;
        if (item.color_temp === 'warm') return 0.8;
        return 0.5;
      }

      function sliderToUnit(value) {
        return Math.max(0, Math.min(1, Number(value || 0) / 100));
      }

      function normalizePhase(value) {
        let phase = Number(value || 0);
        if (!Number.isFinite(phase)) {
          phase = 0;
        }
        phase %= 1;
        if (phase < 0) {
          phase += 1;
        }
        return phase;
      }

      function getPreviewBandSegments(monthIndex) {
        const bandWidth = 100 / Math.max(months.length, 12);
        const phase = normalizePhase(state.phase);
        const start = ((((monthIndex / Math.max(months.length, 12)) + phase) % 1) + 1) % 1 * 100;
        const end = start + bandWidth;

        if (end <= 100) {
          return [{ start, end, width: bandWidth, primary: true }];
        }

        const firstWidth = 100 - start;
        const secondWidth = end - 100;
        return [
          { start, end: 100, width: firstWidth, primary: firstWidth >= secondWidth },
          { start: 0, end: secondWidth, width: secondWidth, primary: secondWidth > firstWidth }
        ];
      }

      function getPreset() {
        return presets.find((preset) => preset.id === state.presetId) || presets[0];
      }

      function getMonthPresetValues(monthIndex) {
        const preset = getPreset();
        const defaults = preset && typeof preset.monthPlan === 'function'
          ? preset.monthPlan(monthIndex)
          : { sky: 0.5, light: 0.5, mood: 0.5 };
        return {
          sky: Math.round((defaults.sky ?? 0.5) * 100),
          light: Math.round((defaults.light ?? 0.5) * 100),
          mood: Math.round((defaults.mood ?? 0.5) * 100)
        };
      }

      function circularMonthDistance(itemMonth, targetMonth) {
        const diff = Math.abs(itemMonth - targetMonth);
        return Math.min(diff, 12 - diff);
      }

      function scoreItem(item, monthIndex, usedIds = new Set()) {
        const targetMonth = monthIndex + 1;
        const override = state.overrides[monthIndex];
        const skyTarget = sliderToUnit(override.sky);
        const lightTarget = sliderToUnit(override.light) * 5;
        const moodTarget = sliderToUnit(override.mood);
        const monthDistance = circularMonthDistance(item.month, targetMonth);
        const monthScore = 1 - Math.min(monthDistance / 6, 1);
        const lightScore = 1 - Math.min(Math.abs((timeScale[item.time_of_day] ?? 3) - lightTarget) / 5, 1);
        const skyScore = 1 - Math.abs((skyScale[item.weather] ?? 0.56) - skyTarget);
        const moodBase = (
          (moodScale[item.contrast] ?? 0.45) * 0.45 +
          (skyScale[item.weather] ?? 0.56) * 0.2 +
          (1 - Math.abs(colorTempValue(item) - 0.5)) * 0.1 +
          ((item.time_of_day === 'blue hour' || item.time_of_day === 'dusk' || item.time_of_day === 'night') ? 0.55 : 0.2) * 0.25
        );
        const moodScore = 1 - Math.abs(moodBase - moodTarget);
        const duplicatePenalty = usedIds.has(String(item.id)) ? 0.32 : 0;
        const moonBonus = (item.moon_phase === 'full moon' || item.moon_phase === 'crescent') ? 0.04 : 0;

        return (
          (monthScore * 0.42) +
          (lightScore * 0.24) +
          (skyScore * 0.18) +
          (moodScore * 0.16) +
          moonBonus -
          duplicatePenalty
        );
      }

      function getRankedCandidates(monthIndex) {
        const usedIds = new Set(
          state.assignments
            .map((value, idx) => idx === monthIndex ? null : value)
            .filter(Boolean)
            .map(String)
        );

        const ranked = items
          .map((item) => ({ item, score: scoreItem(item, monthIndex, usedIds) }))
          .sort((a, b) => b.score - a.score);

        const shortlist = [];
        const monthIds = new Set();
        for (const entry of ranked) {
          if (shortlist.length >= 5) {
            break;
          }
          const key = String(entry.item.id);
          if (monthIds.has(key)) {
            continue;
          }
          monthIds.add(key);
          shortlist.push(entry);
        }

        return { ranked, shortlist };
      }

      function getAssignedItem(monthIndex) {
        const id = state.assignments[monthIndex];
        return id ? (itemsById.get(String(id)) || null) : null;
      }

      function generateFirstPass(presetId) {
        state.presetId = presetId;
        state.assignments = Array(12).fill(null);
        state.activeMonth = 0;
        state.phase = 0;
        state.whyOpen = false;

        for (let monthIndex = 0; monthIndex < 12; monthIndex += 1) {
          const presetValues = getMonthPresetValues(monthIndex);
          state.overrides[monthIndex] = {
            sky: presetValues.sky,
            light: presetValues.light,
            mood: presetValues.mood
          };
        }

        const preset = getPreset();
        if (preset.freeStart) {
          markDirty();
          return;
        }

        const usedIds = new Set();
        for (let monthIndex = 0; monthIndex < 12; monthIndex += 1) {
          const ranked = items
            .map((item) => ({ item, score: scoreItem(item, monthIndex, usedIds) }))
            .sort((a, b) => b.score - a.score);
          const selected = ranked.find((entry) => !usedIds.has(String(entry.item.id))) || ranked[0] || null;
          if (!selected) {
            continue;
          }
          state.assignments[monthIndex] = selected.item.id;
          usedIds.add(String(selected.item.id));
        }

        markDirty();
      }

      function formatSaveTime() {
        const now = new Date();
        return now.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
      }

      function persistState() {
        const payload = {
          presetId: state.presetId,
          activeMonth: state.activeMonth,
          assignments: state.assignments,
          overrides: state.overrides,
          phase: state.phase,
          lastSavedAt: state.lastSavedAt
        };
        try {
          window.localStorage.setItem(storageKey, JSON.stringify(payload));
        } catch (_) {
          return;
        }
      }

      function loadSavedState() {
        try {
          const raw = window.localStorage.getItem(storageKey);
          if (!raw) {
            return null;
          }
          const parsed = JSON.parse(raw);
          if (!parsed || !Array.isArray(parsed.assignments) || !Array.isArray(parsed.overrides)) {
            return null;
          }
          return parsed;
        } catch (_) {
          return null;
        }
      }

      function clearSavedState() {
        try {
          window.localStorage.removeItem(storageKey);
        } catch (_) {
          // noop
        }
      }

      function markDirty() {
        state.saveDirty = true;
        saveTitle.textContent = 'Unsaved changes';
        saveCopy.textContent = 'Changes are kept locally on this device.';
      }

      function markSaved() {
        state.saveDirty = false;
        state.lastSavedAt = formatSaveTime();
        saveTitle.textContent = 'Saved';
        saveCopy.textContent = `Local recipe updated at ${state.lastSavedAt}.`;
        persistState();
      }

      function assignItem(monthIndex, itemId) {
        state.assignments[monthIndex] = itemId;
        markDirty();
        render();
        markSaved();
      }

      function toggleWhy() {
        state.whyOpen = !state.whyOpen;
        renderWhy();
      }

      function renderPhaseControl() {
        const phaseDegrees = Math.round(normalizePhase(state.phase) * 360);
        if (phaseKnob) {
          phaseKnob.style.setProperty('--phase-angle', `${phaseDegrees}deg`);
        }
        if (phaseValue) {
          phaseValue.textContent = `${phaseDegrees}deg`;
        }
        if (phaseCopy) {
          const bands = Math.round(normalizePhase(state.phase) * 12);
          phaseCopy.textContent = bands === 0
            ? 'dec -> jan seam'
            : `dec -> jan seam shifted ${bands} month${bands === 1 ? '' : 's'}`;
        }
      }

      function renderPlaceholderBands() {
        previewPlaceholder.innerHTML = '';
        months.forEach((month, index) => {
          const segments = getPreviewBandSegments(index);
          segments.forEach((segment) => {
            const slot = document.createElement('div');
            slot.className = 'sc-preview-slot';
            slot.style.left = `${segment.start}%`;
            slot.style.width = `${segment.end - segment.start}%`;
            slot.dataset.label = segment.primary && (segment.end - segment.start) >= 3.6 ? month.short : '';
            if (!slot.dataset.label) {
              slot.classList.add('is-unlabeled');
            }
            if (index === state.activeMonth) {
              slot.classList.add('is-active');
            }
            if (segment.end >= 100) {
              slot.classList.add('is-terminal');
            }
            previewPlaceholder.appendChild(slot);
          });
        });
      }

      function renderPreview() {
        previewCanvas.querySelectorAll('.sc-preview-layer, .sc-preview-band-jump').forEach((node) => node.remove());
        renderPlaceholderBands();

        state.assignments.forEach((itemId, index) => {
          const item = itemId ? itemsById.get(String(itemId)) : null;
          if (!item) {
            return;
          }
          const segments = getPreviewBandSegments(index);
          segments.forEach((segment) => {
            const layer = document.createElement('div');
            layer.className = 'sc-preview-layer is-ready';
            layer.style.backgroundImage = `url("${item.image}")`;
            layer.style.clipPath = `inset(0 ${100 - segment.end}% 0 ${segment.start}%)`;
            previewCanvas.appendChild(layer);
          });
        });

        months.forEach((month, index) => {
          const segments = getPreviewBandSegments(index);
          segments.forEach((segment) => {
            const jump = document.createElement('button');
            jump.type = 'button';
            jump.className = 'sc-preview-band-jump';
            jump.style.left = `${segment.start}%`;
            jump.style.width = `${segment.end - segment.start}%`;
            jump.setAttribute('aria-label', `jump to ${month.full}`);
            jump.addEventListener('click', () => {
              state.activeMonth = index;
              render();
            });
            previewCanvas.appendChild(jump);
          });
        });

        renderPhaseControl();
      }

      function renderMonthsStrip() {
        monthsStrip.innerHTML = '';
        months.forEach((month, index) => {
          const item = getAssignedItem(index);
          const card = document.createElement('button');
          card.type = 'button';
          card.className = 'sc-month-thumb';
          if (index === state.activeMonth) {
            card.classList.add('is-active');
          }

          const subtitle = item
            ? `${labelTime(item.time_of_day)} • ${labelWeather(item.weather)}`
            : 'Awaiting selection';
          const imageClass = item ? 'sc-month-thumb__image' : 'sc-month-thumb__image is-empty';
          const imageStyle = item ? ` style="background-image:url('${esc(item.thumb)}')"` : '';

          card.innerHTML = `
            <div class="${imageClass}"${imageStyle}></div>
            <div class="sc-month-thumb__label">
              <strong>${esc(month.full)}</strong>
              <span>${esc(subtitle)}</span>
            </div>
          `;
          card.addEventListener('click', () => {
            state.activeMonth = index;
            render();
          });
          monthsStrip.appendChild(card);
        });
      }

      function whySuggestedText(item, monthIndex, preset) {
        if (!item) {
          return 'No image is assigned yet. The future engine will explain every suggestion in plain language once a candidate is selected.';
        }

        const base = `${months[monthIndex].full} in ${preset.name} is leaning toward ${labelTime(item.time_of_day).toLowerCase()} light with ${labelWeather(item.weather).toLowerCase()} conditions.`;
        const detail = `This slice is landing on ${item.month_name.toLowerCase()} material from the gallery because it stays close to the preset’s seasonal and tonal drift while keeping the composite visually coherent.`;
        const coda = labelMoon(item.moon_phase)
          ? `${labelMoon(item.moon_phase)} is visible here, which gives the month a little more atmospheric signal.`
          : `${labelLight(item.luminosity)} keeps this month anchored without breaking the year’s rhythm.`;
        return `${base} ${detail} ${coda}`;
      }

      function renderWhy() {
        const preset = getPreset();
        const item = getAssignedItem(state.activeMonth);
        whyPanel.textContent = whySuggestedText(item, state.activeMonth, preset);
        whyPanel.classList.toggle('is-open', state.whyOpen);
        whyToggle.textContent = state.whyOpen ? 'hide rationale' : 'why suggested';
      }

      function renderCurrentPick(shortlistIds) {
        const item = getAssignedItem(state.activeMonth);
        if (!item || shortlistIds.has(String(item.id))) {
          currentPick.className = 'sc-current-pick';
          currentPick.innerHTML = '';
          return;
        }

        currentPick.className = 'sc-current-pick is-visible';
        currentPick.innerHTML = `
          <div class="sc-current-pick__row">
            <img src="${esc(item.thumb)}" alt="${esc(item.code)}" />
            <div class="sc-current-pick__copy">
              <strong>Your current selection is outside the top suggestions for these settings.</strong>
              <span>${esc(labelTime(item.time_of_day))} • ${esc(labelWeather(item.weather))} • ${esc(labelLight(item.luminosity))}</span>
            </div>
            <button class="sc-button sc-button--accent" type="button" id="sc-keep-current">keep it</button>
          </div>
        `;
        const keepBtn = document.getElementById('sc-keep-current');
        if (keepBtn) {
          keepBtn.addEventListener('click', () => {
            assignItem(state.activeMonth, item.id);
          });
        }
      }

      function candidateCardTemplate(item, monthIndex, isSelected) {
        const moon = labelMoon(item.moon_phase);
        const pills = [
          labelTime(item.time_of_day),
          labelWeather(item.weather),
          labelLight(item.luminosity)
        ];
        if (moon) {
          pills.push(moon);
        }

        return `
          <article class="sc-card${isSelected ? ' is-selected' : ''}">
            <div class="sc-card__image">
              <img src="${esc(item.thumb)}" alt="${esc(item.code)}" loading="lazy" />
              <button class="sc-card__assign" type="button" data-assign="${esc(item.id)}" aria-label="Assign ${esc(item.code)} to ${esc(months[monthIndex].full)}"></button>
              <button class="sc-card__expand" type="button" data-expand="${esc(item.id)}" aria-label="Preview ${esc(item.code)}">+</button>
            </div>
            <div class="sc-card__meta">
              <div class="sc-card__code">
                <span>${esc(item.code)}</span>
                <small>${isSelected ? 'assigned' : item.month_name}</small>
              </div>
              <div class="sc-card__pills">
                ${pills.map((pill) => `<span class="sc-pill">${esc(pill)}</span>`).join('')}
              </div>
            </div>
          </article>
        `;
      }

      function renderCandidates() {
        const { shortlist } = getRankedCandidates(state.activeMonth);
        const shortlistIds = new Set(shortlist.map((entry) => String(entry.item.id)));
        renderCurrentPick(shortlistIds);

        candidateGrid.innerHTML = shortlist
          .map((entry) => candidateCardTemplate(entry.item, state.activeMonth, String(state.assignments[state.activeMonth]) === String(entry.item.id)))
          .join('');

        candidateGrid.querySelectorAll('[data-assign]').forEach((button) => {
          button.addEventListener('click', () => {
            const itemId = button.getAttribute('data-assign');
            if (!itemId) {
              return;
            }
            assignItem(state.activeMonth, Number(itemId));
          });
        });

        candidateGrid.querySelectorAll('[data-expand]').forEach((button) => {
          button.addEventListener('click', (event) => {
            event.stopPropagation();
            const itemId = button.getAttribute('data-expand');
            const item = itemId ? itemsById.get(String(itemId)) : null;
            if (!item) {
              return;
            }
            lightboxImage.src = item.image;
            lightboxImage.alt = item.code;
            lightboxOverlay.classList.add('is-open');
          });
        });
      }

      function renderHeaderAndStats() {
        const preset = getPreset();
        const assignedCount = state.assignments.filter(Boolean).length;
        const activeItem = getAssignedItem(state.activeMonth);

        headerPreset.textContent = state.presetId ? preset.name : 'choose a preset to begin';
        progressCount.textContent = `${assignedCount} of 12 months assigned`;
        progressSubline.textContent = state.presetId
          ? (preset.freeStart ? 'No automatic first pass. You are steering the year directly.' : 'A first pass is live. Click any month to refine it.')
          : 'The composite preview is always live.';
        previewTitle.textContent = assignedCount
          ? `${preset.name} is shaping the year`
          : 'A held year, arranged one month at a time';
        previewSubtitle.textContent = assignedCount
          ? `${assignedCount} monthly slices are now in place from the live gallery pool.`
          : 'Pick a preset or start directly from the Moments collection.';
        previewSignal.textContent = assignedCount
          ? `${months[state.activeMonth].full} is active now`
          : 'preview waiting for a first pass';
        statMonth.textContent = months[state.activeMonth].full;
        statSlice.textContent = activeItem ? activeItem.code.replace(/^5627264N/, '') : 'Unassigned';
        statPreset.textContent = state.presetId ? preset.name : 'Not started';
        continueBtn.disabled = assignedCount !== 12;
      }

      function renderMonthPanel() {
        const preset = getPreset();
        const activeItem = getAssignedItem(state.activeMonth);
        const override = state.overrides[state.activeMonth];

        monthTitle.textContent = months[state.activeMonth].full;
        monthSummary.textContent = activeItem
          ? `${labelTime(activeItem.time_of_day)}, ${labelWeather(activeItem.weather).toLowerCase()}, ${activeItem.season}, ${labelMood(activeItem.contrast).toLowerCase()} mood. ${preset.freeStart ? 'You are composing directly from the gallery.' : 'This slice is part of the current first pass.'}`
          : `${preset.freeStart ? 'No preset is active. Browse the gallery-driven shortlist and set this month by hand.' : 'No image is assigned yet for this month.'}`;

        skyInput.value = String(override.sky);
        lightInput.value = String(override.light);
        moodInput.value = String(override.mood);
        renderWhy();
        renderCandidates();
      }

      function renderSaveState() {
        if (state.saveDirty) {
          saveTitle.textContent = 'Unsaved changes';
          saveCopy.textContent = 'Changes are kept locally on this device.';
          return;
        }
        if (state.lastSavedAt) {
          saveTitle.textContent = 'Saved';
          saveCopy.textContent = `Local recipe updated at ${state.lastSavedAt}.`;
          return;
        }
        saveTitle.textContent = 'Unsaved changes';
        saveCopy.textContent = 'The local recipe will appear here once you start composing.';
      }

      function render() {
        renderPreview();
        renderMonthsStrip();
        renderHeaderAndStats();
        renderMonthPanel();
        renderSaveState();
      }

      function renderChooser() {
        const sampleItems = presets.map((preset, presetIndex) => {
          const seedBase = Math.max(0, (presetIndex * 9) % Math.max(items.length - 3, 1));
          return [items[seedBase], items[seedBase + 1], items[seedBase + 2]].filter(Boolean);
        });

        chooserGrid.innerHTML = presets.map((preset, index) => {
          const samples = sampleItems[index] || [];
          const swatches = [0, 1, 2].map((slot) => {
            const sample = samples[slot];
            const fallback = preset.gradient[slot] || '#223447';
            return sample
              ? `<span style="background-image:url('${esc(sample.thumb)}')"></span>`
              : `<span style="background:${fallback}"></span>`;
          }).join('');

          return `
            <button class="sc-preset-card" type="button" data-preset="${esc(preset.id)}">
              <div class="sc-preset-card__sample">${swatches}</div>
              <div class="sc-preset-card__meta">
                <strong>${esc(preset.name)}</strong>
                <p>${esc(preset.description)}</p>
              </div>
            </button>
          `;
        }).join('');

        chooserGrid.querySelectorAll('[data-preset]').forEach((button) => {
          button.addEventListener('click', () => {
            const presetId = button.getAttribute('data-preset') || '';
            generateFirstPass(presetId);
            chooserOverlay.classList.remove('is-open');
            render();
            markSaved();
          });
        });

        const saved = loadSavedState();
        if (saved) {
          resumeRow.hidden = false;
          const preset = presets.find((entry) => entry.id === saved.presetId);
          const count = Array.isArray(saved.assignments) ? saved.assignments.filter(Boolean).length : 0;
          resumeCopy.textContent = `A local draft is available${preset ? ` for ${preset.name}` : ''} with ${count} of 12 months assigned.`;
        } else {
          resumeRow.hidden = true;
        }
      }

      function restoreSavedState(saved) {
        state.presetId = String(saved.presetId || '');
        state.activeMonth = Number.isInteger(saved.activeMonth) ? saved.activeMonth : 0;
        state.assignments = Array.isArray(saved.assignments) && saved.assignments.length === 12
          ? saved.assignments.map((value) => value ? Number(value) : null)
          : Array(12).fill(null);
        state.overrides = Array.isArray(saved.overrides) && saved.overrides.length === 12
          ? saved.overrides.map((entry, index) => ({
              sky: Number(entry && entry.sky !== undefined ? entry.sky : getMonthPresetValues(index).sky),
              light: Number(entry && entry.light !== undefined ? entry.light : getMonthPresetValues(index).light),
              mood: Number(entry && entry.mood !== undefined ? entry.mood : getMonthPresetValues(index).mood)
            }))
          : Array.from({ length: 12 }, (_, index) => getMonthPresetValues(index));
        state.phase = normalizePhase(saved.phase);
        state.lastSavedAt = String(saved.lastSavedAt || '');
        state.saveDirty = false;
        chooserOverlay.classList.remove('is-open');
        render();
      }

      function resetToPreset() {
        const presetValues = getMonthPresetValues(state.activeMonth);
        state.overrides[state.activeMonth] = {
          sky: presetValues.sky,
          light: presetValues.light,
          mood: presetValues.mood
        };
        markDirty();
        render();
        markSaved();
      }

      function handleSliderChange() {
        state.overrides[state.activeMonth] = {
          sky: Number(skyInput.value),
          light: Number(lightInput.value),
          mood: Number(moodInput.value)
        };
        markDirty();
        render();
        markSaved();
      }

      let activePhasePointer = null;
      let phaseInteractionDirty = false;

      function setPhase(value, commit = false) {
        // Snap to full 1/12th increments
        const snapped = Math.round(normalizePhase(value) * 12) / 12;
        const normalized = normalizePhase(snapped);
        const changed = Math.abs(normalized - normalizePhase(state.phase)) > 0.0001;

        if (changed) {
          state.phase = normalized;
          if (!phaseInteractionDirty) {
            markDirty();
            phaseInteractionDirty = true;
          }
          renderPreview();
        } else {
          renderPhaseControl();
        }

        if (commit && phaseInteractionDirty) {
          markSaved();
          phaseInteractionDirty = false;
        }
      }

      function getPhaseFromPointerEvent(event) {
        if (!phaseKnob) {
          return 0;
        }
        const rect = phaseKnob.getBoundingClientRect();
        const centerX = rect.left + (rect.width / 2);
        const centerY = rect.top + (rect.height / 2);
        const angle = Math.atan2(event.clientY - centerY, event.clientX - centerX) + (Math.PI / 2);
        return normalizePhase(angle / (Math.PI * 2));
      }

      function finishPhaseInteraction(event) {
        if (!phaseKnob || activePhasePointer === null || event.pointerId !== activePhasePointer) {
          return;
        }
        setPhase(getPhaseFromPointerEvent(event), true);
        try {
          phaseKnob.releasePointerCapture(activePhasePointer);
        } catch (_) {
          // noop
        }
        phaseKnob.classList.remove('is-dragging');
        activePhasePointer = null;
      }

      function startOver() {
        clearSavedState();
        state.presetId = '';
        state.activeMonth = 0;
        state.assignments = Array(12).fill(null);
        state.overrides = Array.from({ length: 12 }, () => ({ sky: 50, light: 50, mood: 50 }));
        state.phase = 0;
        state.lastSavedAt = '';
        state.saveDirty = false;
        state.whyOpen = false;
        chooserOverlay.classList.add('is-open');
        renderChooser();
        render();
      }

      whyToggle.addEventListener('click', toggleWhy);
      resetBtn.addEventListener('click', resetToPreset);
      skyInput.addEventListener('input', handleSliderChange);
      lightInput.addEventListener('input', handleSliderChange);
      moodInput.addEventListener('input', handleSliderChange);
      if (phaseKnob) {
        phaseKnob.addEventListener('pointerdown', (event) => {
          activePhasePointer = event.pointerId;
          phaseKnob.classList.add('is-dragging');
          phaseKnob.setPointerCapture(event.pointerId);
          setPhase(getPhaseFromPointerEvent(event), false);
          event.preventDefault();
        });
        phaseKnob.addEventListener('pointermove', (event) => {
          if (activePhasePointer === null || event.pointerId !== activePhasePointer) {
            return;
          }
          setPhase(getPhaseFromPointerEvent(event), false);
        });
        phaseKnob.addEventListener('pointerup', finishPhaseInteraction);
        phaseKnob.addEventListener('pointercancel', finishPhaseInteraction);
        phaseKnob.addEventListener('dblclick', () => {
          setPhase(0, true);
        });
        phaseKnob.addEventListener('wheel', (event) => {
          event.preventDefault();
          const step = 1 / 12;
          setPhase(state.phase + (event.deltaY > 0 ? step : -step), true);
        }, { passive: false });
        phaseKnob.addEventListener('keydown', (event) => {
          const step = 1 / 12;
          let nextPhase = null;
          if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
            nextPhase = state.phase + step;
          } else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
            nextPhase = state.phase - step;
          } else if (event.key === 'Home') {
            nextPhase = 0;
          }
          if (nextPhase === null) {
            return;
          }
          event.preventDefault();
          setPhase(nextPhase, true);
        });
      }
      continueBtn.addEventListener('click', () => tierOverlay.classList.add('is-open'));
      tierClose.addEventListener('click', () => tierOverlay.classList.remove('is-open'));
      startOverBtn.addEventListener('click', startOver);
      lightboxOverlay.addEventListener('click', () => {
        lightboxOverlay.classList.remove('is-open');
        lightboxImage.src = '';
      });
      tierOverlay.addEventListener('click', (event) => {
        if (event.target === tierOverlay) {
          tierOverlay.classList.remove('is-open');
        }
      });
      chooserOverlay.addEventListener('click', (event) => {
        if (event.target === chooserOverlay && !resumeRow.hidden) {
          const saved = loadSavedState();
          if (saved) {
            restoreSavedState(saved);
          }
        }
      });

      if (resumeBtn) {
        resumeBtn.addEventListener('click', () => {
          const saved = loadSavedState();
          if (!saved) {
            return;
          }
          restoreSavedState(saved);
        });
      }

      if (discardBtn) {
        discardBtn.addEventListener('click', () => {
          clearSavedState();
          resumeRow.hidden = true;
        });
      }

      if (!items.length) {
        chooserOverlay.classList.remove('is-open');
        previewTitle.textContent = 'The gallery payload is empty.';
        previewSubtitle.textContent = 'Populate the Moments gallery first, then StratoChrono can reuse it as the visual pilot archive.';
      } else {
        renderChooser();
      }
      render();
    })();
  </script>
</section>
<?php
    return ob_get_clean();
});

add_action('template_redirect', function () {
    if (!ehden365_is_stratochrono_route()) {
        return;
    }

    add_filter('show_admin_bar', '__return_false');
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
    status_header(200);
    ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo esc_html(get_bloginfo('name') . ' - StratoChrono'); ?></title>
  <?php wp_head(); ?>
</head>
<body class="ehden365-stratochrono-page">
<?php echo do_shortcode('[ehden365_stratochrono]'); ?>
<?php wp_footer(); ?>
</body>
</html>
<?php
    exit;
}, 0);

add_filter('body_class', function ($classes) {
    if (ehden365_is_stratochrono_route()) {
        $classes[] = 'ehden365-stratochrono-page';
    }
    return $classes;
});
