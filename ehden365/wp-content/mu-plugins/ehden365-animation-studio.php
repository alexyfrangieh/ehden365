<?php
/**
 * Animation Studio shortcode + cache hardening.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_animation_studio_frames() {
    return array(
        '01jan.jpg',
        '02feb.jpg',
        '03mar.jpg',
        '04apr.jpg',
        '05may.jpg',
        '06jun.jpg',
        '07jul.jpg',
        '08aug.jpg',
        '09sep.jpg',
        '10oct.jpg',
        '11nov.jpg',
        '12dec.jpg',
    );
}

function ehden365_animation_studio_frame_data() {
    $frames = ehden365_animation_studio_frames();
    $base_dir = WP_CONTENT_DIR . '/uploads/ehden365-timeslice';
    $base_url = content_url('uploads/ehden365-timeslice');

    $urls = array();
    $names = array();

    foreach ($frames as $file) {
        $full_path = $base_dir . '/' . $file;
        if (!file_exists($full_path)) {
            continue;
        }

        $version = (string) @filemtime($full_path);
        if ($version === '' || $version === '0') {
            $version = (string) time();
        }

        $urls[] = $base_url . '/' . rawurlencode($file) . '?v=' . rawurlencode($version);
        $names[] = $file;
    }

    return array($urls, $names);
}

function ehden365_overlay_trim_left_percent($overlay_index, $frame_count) {
    // Keep first overlay at 9% as requested; spread the rest over the frame count.
    if ($overlay_index === 1) {
        return 9;
    }

    if ($frame_count <= 1) {
        return 0;
    }

    $trim = (int) round(($overlay_index * 100) / $frame_count);
    if ($trim < 0) {
        $trim = 0;
    }
    if ($trim > 99) {
        $trim = 99;
    }

    return $trim;
}

function ehden365_animation_studio_normalize_label($label) {
    $value = strtolower(trim(wp_strip_all_tags((string) $label)));
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    $value = preg_replace('/\s+/', ' ', (string) $value);
    return trim((string) $value);
}

function ehden365_animation_studio_overlay_nav_items() {
    $site_brand = function_exists('get_bloginfo') ? trim((string) get_bloginfo('name')) : '';
    if ($site_brand === '') {
        $site_brand = 'Ehden365';
    }

    $items = array(
        'home' => array(
            'key' => 'home',
            'label' => $site_brand,
            'url' => home_url('/'),
            'column' => 1,
            'children' => array(),
        ),
        'public_collections' => array(
            'key' => 'public_collections',
            'label' => 'Public Collections',
            'url' => '#',
            'column' => 2,
            'children' => array(),
        ),
        'private_collections' => array(
            'key' => 'private_collections',
            'label' => 'Private Collections',
            'url' => '#',
            'column' => 3,
            'children' => array(),
        ),
        'policies' => array(
            'key' => 'policies',
            'label' => 'Policies',
            'url' => home_url('/policies/'),
            'column' => 10,
            'children' => array(),
        ),
        'about' => array(
            'key' => 'about',
            'label' => 'About',
            'url' => home_url('/about/'),
            'column' => 11,
            'children' => array(),
        ),
        'contact' => array(
            'key' => 'contact',
            'label' => 'Contact',
            'url' => home_url('/contact/'),
            'column' => 12,
            'children' => array(),
        ),
    );

    $aliases = array(
        'home' => array('home'),
        'public_collections' => array('public collections', 'public collection'),
        'private_collections' => array('private collections', 'private collection'),
        'policies' => array('policies', 'policy'),
        'about' => array('about'),
        'contact' => array('contact'),
    );

    $menu_object = null;
    if (function_exists('get_nav_menu_locations') && function_exists('wp_get_nav_menu_object')) {
        $locations = get_nav_menu_locations();
        foreach (array('primary', 'secondary', 'handheld') as $location_key) {
            if (!empty($locations[$location_key])) {
                $candidate = wp_get_nav_menu_object($locations[$location_key]);
                if ($candidate) {
                    $menu_object = $candidate;
                    break;
                }
            }
        }
    }

    if (!$menu_object && function_exists('wp_get_nav_menus')) {
        foreach ((array) wp_get_nav_menus() as $menu_candidate) {
            $slug = isset($menu_candidate->slug) ? (string) $menu_candidate->slug : '';
            $name = isset($menu_candidate->name) ? (string) $menu_candidate->name : '';
            if (stripos($slug, 'ehden365') !== false || stripos($name, 'ehden') !== false) {
                $menu_object = $menu_candidate;
                break;
            }
        }
    }

    if (!$menu_object || !function_exists('wp_get_nav_menu_items')) {
        return array_values($items);
    }

    $menu_items = (array) wp_get_nav_menu_items($menu_object->term_id, array(
        'update_post_term_cache' => false,
    ));

    if (empty($menu_items)) {
        return array_values($items);
    }

    $root_items = array();
    $children_by_parent = array();
    foreach ($menu_items as $menu_item) {
        $parent_id = isset($menu_item->menu_item_parent) ? (int) $menu_item->menu_item_parent : 0;
        if ($parent_id === 0) {
            $root_items[] = $menu_item;
            continue;
        }
        if (!isset($children_by_parent[$parent_id])) {
            $children_by_parent[$parent_id] = array();
        }
        $children_by_parent[$parent_id][] = $menu_item;
    }

    foreach ($items as $key => $entry) {
        $matched_item = null;
        $search_terms = array();
        foreach ((array) ($aliases[$key] ?? array()) as $term) {
            $search_terms[] = ehden365_animation_studio_normalize_label($term);
        }

        foreach ($root_items as $root_item) {
            $candidate_title = ehden365_animation_studio_normalize_label($root_item->title ?? '');
            if (in_array($candidate_title, $search_terms, true)) {
                $matched_item = $root_item;
                break;
            }
        }

        if (!$matched_item) {
            continue;
        }

        if ($key !== 'home') {
            $items[$key]['label'] = trim(wp_strip_all_tags((string) ($matched_item->title ?? $entry['label'])));
        }
        if (!empty($matched_item->url)) {
            $items[$key]['url'] = $matched_item->url;
        }

        $matched_id = (int) ($matched_item->ID ?? 0);
        $children = $children_by_parent[$matched_id] ?? array();
        foreach ($children as $child_item) {
            $child_title = trim(wp_strip_all_tags((string) ($child_item->title ?? '')));
            $child_url = !empty($child_item->url) ? (string) $child_item->url : '#';
            if ($child_title === '') {
                continue;
            }
            $items[$key]['children'][] = array(
                'label' => $child_title,
                'url' => $child_url,
            );
        }
    }

    return array_values($items);
}

function ehden365_render_animation_studio() {
    list($frame_urls, $frame_names) = ehden365_animation_studio_frame_data();

    if (empty($frame_urls)) {
        return '<p>Animation Studio is missing frame files in <code>wp-content/uploads/ehden365-timeslice</code>.</p>';
    }

    $frame_count = count($frame_urls);
    $first_url = $frame_urls[0];
    $first_name = $frame_names[0];
    $signature_url = '';
    $signature_files = array('border signature.jpg', 'signature.jpg');
    foreach ($signature_files as $signature_file) {
        $signature_path = WP_CONTENT_DIR . '/uploads/ehden365-timeslice/' . $signature_file;
        if (!file_exists($signature_path)) {
            continue;
        }

        $signature_version = (string) @filemtime($signature_path);
        if ($signature_version === '' || $signature_version === '0') {
            $signature_version = (string) time();
        }

        $signature_url = content_url('uploads/ehden365-timeslice/' . rawurlencode($signature_file)) . '?v=' . rawurlencode($signature_version);
        break;
    }

    // Viewing window crop (param-ready).
    $view_crop_top_pct = 15;
    $view_crop_bottom_pct = 30;

    $section_style = sprintf(
        '--ehden365-crop-top-pct:%d; --ehden365-crop-bottom-pct:%d;',
        $view_crop_top_pct,
        $view_crop_bottom_pct
    );
    $overlay_nav_items = ehden365_animation_studio_overlay_nav_items();

    ob_start();
    ?>
    <section class="ehden365-animation-studio" data-ehden365-animation-studio data-transition-mode="film" style="<?php echo esc_attr($section_style); ?>">
        <h2>Animation Studio</h2>
        <p>
            Base is <strong>01jan.jpg</strong>. Overlays appear every <strong>2.5 seconds</strong>
            from February through December. Viewing window masks top <strong>15%</strong>
            and bottom <strong>30%</strong> without stretching. When
            December fills the viewport, it fades to signature, holds longer,
            then returns to full January and restarts.
        </p>

        <div class="ehden365-animation-stage">
            <div class="ehden365-animation-viewport" id="ehden365-animation-viewport">
                <div class="ehden365-animation-stack" id="ehden365-animation-stack">
                    <img
                        id="ehden365-animation-image"
                        src="<?php echo esc_url($first_url); ?>"
                        alt="Timeslice frame <?php echo esc_attr($first_name); ?>"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                    />
                    <?php for ($i = 1; $i < $frame_count; $i++) : ?>
                        <?php
                        $overlay_name = $frame_names[$i];
                        $overlay_url = $frame_urls[$i];
                        $trim_left = ehden365_overlay_trim_left_percent($i, $frame_count);
                        $z_index = 1 + $i;
                        ?>
                        <img
                            id="ehden365-overlay-image-<?php echo (int) $i; ?>"
                            class="ehden365-overlay-image"
                            data-overlay-index="<?php echo (int) $i; ?>"
                            data-trim-left="<?php echo (int) $trim_left; ?>"
                            data-src="<?php echo esc_url($overlay_url); ?>"
                            alt="Overlay frame <?php echo esc_attr($overlay_name); ?>"
                            loading="lazy"
                            fetchpriority="low"
                            decoding="async"
                            style="z-index: <?php echo (int) $z_index; ?>; clip-path: inset(0 0 0 <?php echo (int) $trim_left; ?>%);"
                        />
                    <?php endfor; ?>
                    <img
                        id="ehden365-jan-fade-layer"
                        class="ehden365-jan-fade-layer"
                        src="<?php echo esc_url($first_url); ?>"
                        alt="January fade layer"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                    />
                    <?php if ($signature_url !== '') : ?>
                        <img
                            id="ehden365-signature-layer"
                            class="ehden365-signature-layer"
                            src="<?php echo esc_url($signature_url); ?>"
                            alt="Signature layer"
                            loading="eager"
                            fetchpriority="high"
                            decoding="async"
                        />
                    <?php endif; ?>
                </div>
            </div>
            <div class="ehden365-animation-nav-slot" id="ehden365-animation-nav-slot" aria-label="Primary navigation over animation">
                <nav class="ehden365-overlay-grid-nav" aria-label="Overlay primary navigation">
                    <ul class="ehden365-overlay-grid-nav__grid">
                        <?php foreach ($overlay_nav_items as $overlay_nav_item) : ?>
                            <?php
                            $overlay_key = isset($overlay_nav_item['key']) ? (string) $overlay_nav_item['key'] : '';
                            $overlay_label = isset($overlay_nav_item['label']) ? (string) $overlay_nav_item['label'] : '';
                            $overlay_url = isset($overlay_nav_item['url']) ? (string) $overlay_nav_item['url'] : '#';
                            $overlay_column = isset($overlay_nav_item['column']) ? (int) $overlay_nav_item['column'] : 1;
                            if ($overlay_column < 1) {
                                $overlay_column = 1;
                            }
                            if ($overlay_column > 12) {
                                $overlay_column = 12;
                            }
                            $overlay_children = isset($overlay_nav_item['children']) && is_array($overlay_nav_item['children'])
                                ? $overlay_nav_item['children']
                                : array();
                            $overlay_item_class = 'ehden365-overlay-grid-nav__item';
                            if ($overlay_key === 'home') {
                                $overlay_item_class .= ' is-brand';
                            }
                            ?>
                            <li class="<?php echo esc_attr($overlay_item_class); ?>" style="grid-column: <?php echo (int) $overlay_column; ?>;">
                                <a class="ehden365-overlay-grid-nav__link" href="<?php echo esc_url($overlay_url); ?>"><?php echo esc_html($overlay_label); ?></a>
                                <?php if (!empty($overlay_children)) : ?>
                                    <ul class="ehden365-overlay-grid-nav__submenu">
                                        <?php foreach ($overlay_children as $overlay_child) : ?>
                                            <?php
                                            $overlay_child_label = isset($overlay_child['label']) ? (string) $overlay_child['label'] : '';
                                            $overlay_child_url = isset($overlay_child['url']) ? (string) $overlay_child['url'] : '#';
                                            if ($overlay_child_label === '') {
                                                continue;
                                            }
                                            ?>
                                            <li><a href="<?php echo esc_url($overlay_child_url); ?>"><?php echo esc_html($overlay_child_label); ?></a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            </div>
        </div>

        <div class="ehden365-animation-controls">
            <button type="button" id="ehden365-prev">Prev</button>
            <button type="button" id="ehden365-play">Play</button>
            <button type="button" id="ehden365-next">Next</button>
        </div>

        <div class="ehden365-transition-picker">
            <label for="ehden365-transition-mode">Transition Set</label>
            <select id="ehden365-transition-mode" aria-label="Choose transition style">
                <option value="fade">Fade</option>
                <option value="blur">Blur In</option>
                <option value="develop">Develop</option>
                <option value="film">Film Wash</option>
                <option value="flash">Flash Pop</option>
            </select>
            <button type="button" id="ehden365-transition-replay">Replay Set</button>
        </div>

        <label class="ehden365-animation-scrub" for="ehden365-frame-index">
            Frame
            <input id="ehden365-frame-index" type="range" min="1" max="<?php echo (int) $frame_count; ?>" value="1" />
        </label>

        <div class="ehden365-animation-caption">
            <span id="ehden365-frame-label"><?php echo esc_html($first_name); ?></span>
        </div>
    </section>

    <style>
    body .site-content .col-full,
    body .content-area,
    body .site-main,
    body .hentry,
    body .entry-content {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    body #masthead.site-header {
        position: absolute !important;
        top: 0;
        left: 0;
        right: 0;
        z-index: 40;
        background: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
    }
    body #masthead .col-full {
        max-width: none !important;
        min-height: 0 !important;
        padding: 10px 16px 0 !important;
    }
    body #masthead .secondary-navigation,
    body #masthead .site-search,
    body #masthead .site-header-cart,
    body #masthead > .storefront-primary-navigation,
    body .storefront-handheld-footer-bar ul li.search {
        display: none !important;
    }
    body #masthead .site-branding {
        display: none !important;
    }
    body #masthead .site-title a,
    body #masthead .beta.site-title a {
        color: #fff !important;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.65);
    }
    body.admin-bar #masthead.site-header {
        top: 32px;
    }
    @media (max-width: 782px) {
        body.admin-bar #masthead.site-header {
            top: 46px;
        }
    }
    body .storefront-breadcrumb,
    body .entry-header {
        display: none;
    }
    .ehden365-animation-studio {
        width: 100vw;
        max-width: none;
        margin: 0;
        padding: 0;
        --ehden365-base-fade-ms: 900ms;
        --ehden365-fade-ms: var(--ehden365-base-fade-ms);
        --ehden365-fade-ease: ease-in-out;
        --ehden365-filter-ms: var(--ehden365-base-fade-ms);
        --ehden365-filter-ease: ease-in-out;
        --ehden365-filter-hidden: none;
        --ehden365-filter-visible: none;
    }
    .ehden365-animation-studio > h2,
    .ehden365-animation-studio > p,
    .ehden365-animation-controls,
    .ehden365-transition-picker,
    .ehden365-animation-scrub,
    .ehden365-animation-caption {
        padding-left: 16px;
        padding-right: 16px;
    }
    .ehden365-animation-studio > h2,
    .ehden365-animation-studio > p {
        display: none;
    }
    .ehden365-animation-stage {
        position: relative;
        width: 100vw;
        max-width: 100vw;
        border: 0;
        border-radius: 0;
        overflow: hidden;
        background: #000;
    }
    .ehden365-animation-viewport {
        position: relative;
        width: min(100vw, 1920px);
        max-width: 1920px;
        margin: 0 auto;
        overflow: hidden;
        background: #000;
    }
    .ehden365-animation-stack {
        position: relative;
        width: 100%;
        will-change: transform;
    }
    .ehden365-animation-stack > img {
        width: 100%;
        height: auto;
        display: block;
    }
    #ehden365-animation-image,
    #ehden365-overlay-image-1,
    #ehden365-jan-fade-layer,
    #ehden365-signature-layer {
        transform: translateY(-1%);
    }
    .ehden365-overlay-image {
        position: absolute;
        top: 0;
        left: 0;
        opacity: 0;
        filter: var(--ehden365-filter-hidden);
        transition:
            opacity var(--ehden365-fade-ms) var(--ehden365-fade-ease),
            filter var(--ehden365-filter-ms) var(--ehden365-filter-ease),
            clip-path 1200ms ease-in-out;
        pointer-events: none;
        backface-visibility: hidden;
    }
    .ehden365-overlay-image.is-visible {
        opacity: 1;
        filter: var(--ehden365-filter-visible);
    }
    .ehden365-jan-fade-layer {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 100;
        opacity: 0;
        pointer-events: none;
        transition: opacity 1400ms ease-in-out;
    }
    .ehden365-jan-fade-layer.is-visible {
        opacity: 1;
    }
    .ehden365-signature-layer {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 95;
        opacity: 0;
        pointer-events: none;
        transition: opacity 1800ms ease-in-out;
    }
    .ehden365-signature-layer.is-visible {
        opacity: 1;
    }

    .ehden365-animation-studio[data-transition-mode="fade"] {
        --ehden365-fade-ms: var(--ehden365-base-fade-ms);
        --ehden365-fade-ease: cubic-bezier(0.22, 0.61, 0.36, 1);
        --ehden365-filter-ms: 10ms;
        --ehden365-filter-hidden: none;
        --ehden365-filter-visible: none;
    }
    .ehden365-animation-studio[data-transition-mode="blur"] {
        --ehden365-fade-ms: 850ms;
        --ehden365-fade-ease: ease-out;
        --ehden365-filter-ms: 1100ms;
        --ehden365-filter-ease: cubic-bezier(0.2, 0.65, 0.2, 1);
        --ehden365-filter-hidden: blur(14px);
        --ehden365-filter-visible: blur(0px);
    }
    .ehden365-animation-studio[data-transition-mode="develop"] {
        --ehden365-fade-ms: 1100ms;
        --ehden365-filter-ms: 1200ms;
        --ehden365-fade-ease: ease-out;
        --ehden365-filter-ease: ease-out;
        --ehden365-filter-hidden: contrast(1.6) saturate(1.8) brightness(1.25);
        --ehden365-filter-visible: contrast(1) saturate(1) brightness(1);
    }
    .ehden365-animation-studio[data-transition-mode="film"] {
        --ehden365-fade-ms: 1400ms;
        --ehden365-filter-ms: 1400ms;
        --ehden365-fade-ease: linear;
        --ehden365-filter-ease: linear;
        --ehden365-filter-hidden: sepia(0.3) contrast(0.7) saturate(0.55);
        --ehden365-filter-visible: sepia(0) contrast(1) saturate(1);
    }
    .ehden365-animation-studio[data-transition-mode="flash"] {
        --ehden365-fade-ms: 550ms;
        --ehden365-filter-ms: 550ms;
        --ehden365-fade-ease: ease-out;
        --ehden365-filter-ease: ease-out;
        --ehden365-filter-hidden: brightness(1.65) contrast(1.4);
        --ehden365-filter-visible: brightness(1) contrast(1);
    }

    @keyframes ehden365-flash-pop {
        0% { opacity: 0; filter: brightness(1.95) contrast(1.55); }
        45% { opacity: 1; filter: brightness(1.25) contrast(1.2); }
        100% { opacity: 1; filter: brightness(1) contrast(1); }
    }
    .ehden365-animation-studio[data-transition-mode="flash"] .ehden365-overlay-image.is-visible {
        animation: ehden365-flash-pop var(--ehden365-base-fade-ms) ease-out both;
    }

    .ehden365-animation-controls {
        display: flex;
        gap: 10px;
        margin-top: 12px;
        margin-bottom: 12px;
    }
    .ehden365-animation-controls button {
        min-width: 80px;
    }
    .ehden365-transition-picker {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    .ehden365-transition-picker label {
        font-weight: 600;
    }
    .ehden365-transition-picker select,
    .ehden365-transition-picker button {
        min-height: 34px;
    }
    .ehden365-animation-scrub {
        display: block;
        margin-bottom: 8px;
    }
    .ehden365-animation-scrub input {
        width: 100%;
        margin-top: 6px;
    }
    .ehden365-animation-caption {
        font-weight: 600;
    }
    .ehden365-animation-nav-slot {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 10px;
        z-index: 130;
        width: 100%;
        min-height: 0;
        background: transparent;
        display: flex;
        justify-content: center;
        pointer-events: auto;
    }
    .ehden365-overlay-grid-nav {
        width: min(1920px, 100vw);
        max-width: 1920px;
        padding-left: 12px;
        padding-right: 12px;
    }
    .ehden365-overlay-grid-nav__grid {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 8px;
        align-items: end;
    }
    .ehden365-overlay-grid-nav__item {
        position: relative;
        min-width: 0;
    }
    .ehden365-overlay-grid-nav__link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 38px;
        padding: 6px 12px;
        color: #fff;
        font-weight: 700;
        font-size: clamp(10px, 0.95vw, 15px);
        text-decoration: none !important;
        white-space: nowrap;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.65);
        background: rgba(0, 0, 0, 0.46);
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 10px;
        box-sizing: border-box;
    }
    .ehden365-overlay-grid-nav__item.is-brand .ehden365-overlay-grid-nav__link {
        font-weight: 800;
        letter-spacing: 0.01em;
    }
    .ehden365-overlay-grid-nav__link:hover,
    .ehden365-overlay-grid-nav__link:focus {
        color: #fff;
        text-decoration: none !important;
        background: rgba(0, 0, 0, 0.59);
        border-color: rgba(255, 255, 255, 0.55);
        outline: none;
    }
    .ehden365-overlay-grid-nav__submenu {
        position: absolute;
        left: 0;
        bottom: calc(100% + 8px);
        display: none;
        list-style: none;
        margin: 0;
        padding: 6px;
        min-width: 220px;
        background: rgba(0, 0, 0, 0.82);
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 10px;
        z-index: 140;
    }
    .ehden365-overlay-grid-nav__item:hover > .ehden365-overlay-grid-nav__submenu,
    .ehden365-overlay-grid-nav__item:focus-within > .ehden365-overlay-grid-nav__submenu {
        display: block;
    }
    .ehden365-overlay-grid-nav__submenu li {
        margin: 0;
        padding: 0;
    }
    .ehden365-overlay-grid-nav__submenu a {
        display: block;
        padding: 6px 8px;
        color: #fff;
        font-weight: 600;
        text-decoration: none !important;
        border-radius: 6px;
    }
    .ehden365-overlay-grid-nav__submenu a:hover,
    .ehden365-overlay-grid-nav__submenu a:focus {
        color: #fff;
        text-decoration: none !important;
        background: rgba(255, 255, 255, 0.14);
        outline: none;
    }
    @media (max-width: 767px) {
        .ehden365-animation-nav-slot {
            display: none;
        }
    }
    </style>

    <script>
    (function () {
        var root = document.querySelector('[data-ehden365-animation-studio]');
        if (!root) {
            return;
        }

        var frames = <?php echo wp_json_encode($frame_urls); ?>;
        var names = <?php echo wp_json_encode($frame_names); ?>;

        if (!Array.isArray(frames) || frames.length === 0) {
            return;
        }

        var image = root.querySelector('#ehden365-animation-image');
        var viewport = root.querySelector('#ehden365-animation-viewport');
        var stack = root.querySelector('#ehden365-animation-stack');
        var overlayLayers = Array.prototype.slice.call(root.querySelectorAll('.ehden365-overlay-image'));
        var label = root.querySelector('#ehden365-frame-label');
        var slider = root.querySelector('#ehden365-frame-index');
        var prev = root.querySelector('#ehden365-prev');
        var next = root.querySelector('#ehden365-next');
        var play = root.querySelector('#ehden365-play');
        var transitionModeSelect = root.querySelector('#ehden365-transition-mode');
        var transitionReplayButton = root.querySelector('#ehden365-transition-replay');
        var janFadeLayer = root.querySelector('#ehden365-jan-fade-layer');
        var signatureLayer = root.querySelector('#ehden365-signature-layer');

        var index = 0;
        var timer = null;
        var overlayTimers = [];
        var LAYER_DELAY_MS = 2500;
        var LAYER_FADE_MS = 900;
        var HOLD_COMPLETE_MS = 0;
        var SIGNATURE_FADE_MS = 1800;
        var SIGNATURE_HOLD_MS = 5000;
        var LOOP_RESTART_DELAY_MS = 1200;
        var JAN_FADE_SETTLE_MS = 900;
        var DEFAULT_TRANSITION_MODE = 'film';
        var TRANSITION_MODES = ['fade', 'blur', 'develop', 'film', 'flash'];
        var preloadStarted = false;

        root.style.setProperty('--ehden365-base-fade-ms', LAYER_FADE_MS + 'ms');

        function isValidTransitionMode(mode) {
            return TRANSITION_MODES.indexOf(mode) !== -1;
        }

        function getTransitionModeFromQuery() {
            try {
                var queryMode = new URLSearchParams(window.location.search).get('transition');
                if (!queryMode) {
                    return '';
                }
                return String(queryMode).toLowerCase().trim();
            } catch (error) {
                return '';
            }
        }

        function applyTransitionMode(mode) {
            var nextMode = isValidTransitionMode(mode) ? mode : DEFAULT_TRANSITION_MODE;
            root.setAttribute('data-transition-mode', nextMode);
            if (transitionModeSelect && transitionModeSelect.value !== nextMode) {
                transitionModeSelect.value = nextMode;
            }
            return nextMode;
        }

        function getCropValue(name, fallback) {
            var raw = getComputedStyle(root).getPropertyValue(name).trim();
            var parsed = parseFloat(raw);
            return Number.isFinite(parsed) ? parsed : fallback;
        }

        function applyViewportCrop() {
            var topPct = getCropValue('--ehden365-crop-top-pct', 15);
            var bottomPct = getCropValue('--ehden365-crop-bottom-pct', 30);

            if (topPct < 0) {
                topPct = 0;
            }
            if (bottomPct < 0) {
                bottomPct = 0;
            }

            var visiblePct = 100 - topPct - bottomPct;
            if (visiblePct < 1) {
                visiblePct = 1;
            }

            var baseHeight = image.getBoundingClientRect().height;
            if (!baseHeight) {
                return;
            }

            var topPx = baseHeight * (topPct / 100);
            var visiblePx = baseHeight * (visiblePct / 100);

            viewport.style.height = visiblePx + 'px';
            stack.style.transform = 'translateY(-' + topPx + 'px)';
        }

        function getLayerForFrame(frameIndex) {
            return overlayLayers[frameIndex - 1] || null;
        }

        function getLayerSource(layer, frameIndex) {
            if (!layer) {
                return frames[frameIndex] || '';
            }
            return layer.getAttribute('data-src') || frames[frameIndex] || '';
        }

        function ensureLayerSource(frameIndex) {
            var layer = getLayerForFrame(frameIndex);
            if (!layer) {
                return null;
            }

            if (!layer.getAttribute('src')) {
                var src = getLayerSource(layer, frameIndex);
                if (src) {
                    layer.setAttribute('src', src);
                }
            }

            return layer;
        }

        function preloadFrameSequentially(frameIndex, done) {
            var layer = ensureLayerSource(frameIndex);
            if (!layer) {
                done();
                return;
            }

            if (layer.complete && layer.naturalWidth > 0) {
                done();
                return;
            }

            var src = layer.getAttribute('src');
            if (!src) {
                done();
                return;
            }

            var probe = new Image();
            probe.decoding = 'async';
            probe.src = src;

            if (probe.complete) {
                done();
                return;
            }

            probe.onload = done;
            probe.onerror = done;
        }

        function startPreloadSequence() {
            if (preloadStarted) {
                return;
            }
            preloadStarted = true;

            var frameIndex = 1;
            function preloadNext() {
                if (frameIndex >= frames.length) {
                    return;
                }

                var current = frameIndex;
                frameIndex += 1;

                preloadFrameSequentially(current, function () {
                    setTimeout(preloadNext, 0);
                });
            }

            preloadNext();
        }

        function revealLayerWhenReady(layer, frameIndex) {
            if (!layer || frameIndex <= 0 || frameIndex >= frames.length) {
                return;
            }

            ensureLayerSource(frameIndex);

            var reveal = function () {
                if (index === 0) {
                    layer.classList.add('is-visible');
                }
            };

            if (layer.complete && layer.naturalWidth > 0) {
                reveal();
                return;
            }

            var onDone = function () {
                reveal();
            };

            layer.addEventListener('load', onDone, { once: true });
            layer.addEventListener('error', onDone, { once: true });
        }

        function getLayerTrimLeft(layer) {
            if (!layer) {
                return 0;
            }

            var raw = layer.getAttribute('data-trim-left');
            var parsed = parseFloat(raw);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        function setLayerTrimLeft(layer, trimLeft) {
            if (!layer) {
                return;
            }

            var nextTrim = Number.isFinite(trimLeft) ? trimLeft : 0;
            if (nextTrim < 0) {
                nextTrim = 0;
            }
            if (nextTrim > 99) {
                nextTrim = 99;
            }

            layer.style.clipPath = 'inset(0 0 0 ' + nextTrim + '%)';
        }

        function resetLayerTrimLeft(layer) {
            setLayerTrimLeft(layer, getLayerTrimLeft(layer));
        }

        function clearOverlayTimers() {
            overlayTimers.forEach(function (overlayTimerId) {
                clearTimeout(overlayTimerId);
            });
            overlayTimers = [];
        }

        function hideJanFadeLayer() {
            if (!janFadeLayer) {
                return;
            }

            janFadeLayer.classList.remove('is-visible');
        }

        function hideSignatureLayer() {
            if (!signatureLayer) {
                return;
            }

            signatureLayer.classList.remove('is-visible');
        }

        function hideOverlays() {
            clearOverlayTimers();

            overlayLayers.forEach(function (layer) {
                layer.classList.remove('is-visible');
                resetLayerTrimLeft(layer);
            });

            hideJanFadeLayer();
            hideSignatureLayer();
        }

        function runDecemberTakeoverSequence() {
            var decLayer = overlayLayers[overlayLayers.length - 1];
            if (!decLayer) {
                return;
            }

            // Final state of the forward build: December covers the full viewport.
            setLayerTrimLeft(decLayer, 0);

            var elapsed = 0;

            if (signatureLayer) {
                signatureLayer.classList.add('is-visible');

                elapsed += SIGNATURE_FADE_MS + SIGNATURE_HOLD_MS;

                overlayTimers.push(setTimeout(function () {
                    if (index !== 0) {
                        return;
                    }

                    hideSignatureLayer();
                    if (janFadeLayer) {
                        janFadeLayer.classList.add('is-visible');
                    }
                }, elapsed));
            } else if (janFadeLayer) {
                janFadeLayer.classList.add('is-visible');
            }

            overlayTimers.push(setTimeout(function () {
                if (index !== 0) {
                    return;
                }

                render();
            }, elapsed + LOOP_RESTART_DELAY_MS + LAYER_FADE_MS + JAN_FADE_SETTLE_MS));
        }

        function scheduleFirstOverlays() {
            if (!overlayLayers.length || frames.length < 2) {
                return;
            }

            hideOverlays();
            startPreloadSequence();

            overlayLayers.forEach(function (layer, layerIndex) {
                var frameIndex = layerIndex + 1;
                if (frameIndex >= frames.length) {
                    return;
                }

                layer.alt = 'Overlay frame ' + names[frameIndex] + ' over ' + names[0];

                overlayTimers.push(setTimeout(function () {
                    if (index === 0) {
                        revealLayerWhenReady(layer, frameIndex);
                    }
                }, LAYER_DELAY_MS * (layerIndex + 1)));
            });

            var finalRevealDelay = LAYER_DELAY_MS * overlayLayers.length;
            overlayTimers.push(setTimeout(function () {
                if (index !== 0) {
                    return;
                }

                runDecemberTakeoverSequence();
            }, finalRevealDelay + HOLD_COMPLETE_MS));
        }

        function render() {
            if (image.getAttribute('src') !== frames[index]) {
                image.src = frames[index];
            }
            image.alt = 'Timeslice frame ' + names[index];
            label.textContent = names[index];
            slider.value = String(index + 1);

            if (index === 0) {
                scheduleFirstOverlays();
            } else {
                hideOverlays();
            }

            if (image.complete) {
                applyViewportCrop();
            }
        }

        function stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
            play.textContent = 'Play';
        }

        function start() {
            if (timer) {
                stop();
                return;
            }

            index = 0;
            render();

            // Keep playback locked to the Jan-based composition.
            timer = setInterval(function () {
                if (index !== 0) {
                    index = 0;
                    render();
                }
            }, 1000);
            play.textContent = 'Pause';
        }

        image.addEventListener('load', function () {
            applyViewportCrop();
            startPreloadSequence();
        });
        window.addEventListener('resize', applyViewportCrop);

        prev.addEventListener('click', function () {
            index = (index - 1 + frames.length) % frames.length;
            render();
        });

        next.addEventListener('click', function () {
            index = (index + 1) % frames.length;
            render();
        });

        play.addEventListener('click', start);

        if (transitionModeSelect) {
            transitionModeSelect.addEventListener('change', function () {
                applyTransitionMode(String(transitionModeSelect.value || '').toLowerCase());
                index = 0;
                render();
            });
        }

        if (transitionReplayButton) {
            transitionReplayButton.addEventListener('click', function () {
                index = 0;
                render();
            });
        }

        slider.addEventListener('input', function () {
            var nextIndex = parseInt(slider.value, 10) - 1;
            if (!Number.isNaN(nextIndex) && nextIndex >= 0 && nextIndex < frames.length) {
                index = nextIndex;
                render();
            }
        });

        var initialMode = getTransitionModeFromQuery();
        applyTransitionMode(initialMode || DEFAULT_TRANSITION_MODE);

        render();
    })();
    </script>
    <?php

    return ob_get_clean();
}

add_shortcode('ehden365_animation_studio', 'ehden365_render_animation_studio');

add_action('wp_head', function () {
    if (is_admin()) {
        return;
    }
    ?>
    <style id="ehden365-sitewide-header-cleanup">
    #masthead .secondary-navigation,
    #masthead .site-search,
    #masthead .site-header-cart,
    .storefront-handheld-footer-bar ul li.search {
        display: none !important;
    }
    </style>
    <?php
}, 20);

function ehden365_animation_studio_page_active() {
    if (is_admin()) {
        return false;
    }

    if (function_exists('is_page') && is_page('animation-studio')) {
        return true;
    }

    if (!function_exists('is_singular') || !is_singular()) {
        return false;
    }

    $post = get_post();
    if (!$post || empty($post->post_content) || !function_exists('has_shortcode')) {
        return false;
    }

    return has_shortcode($post->post_content, 'ehden365_animation_studio');
}

add_action('template_redirect', function () {
    if (!ehden365_animation_studio_page_active()) {
        return;
    }

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    nocache_headers();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Wed, 11 Jan 1984 05:00:00 GMT');
}, 0);

add_filter('wp_headers', function ($headers) {
    if (!ehden365_animation_studio_page_active()) {
        return $headers;
    }

    $headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
    $headers['Pragma'] = 'no-cache';
    $headers['Expires'] = 'Wed, 11 Jan 1984 05:00:00 GMT';

    return $headers;
}, 999);
