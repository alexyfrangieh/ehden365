<?php
/**
 * Plugin Name: Ehden365 Global Typography
 * Description: Enforces Helvetica-style typography and slightly larger front-end text blocks across the site.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }

    $handle = 'ehden365-global-typography';
    $css = <<<'CSS'
html {
  font-size: 17px;
}

body,
body button,
body input,
body select,
body textarea,
body h1,
body h2,
body h3,
body h4,
body h5,
body h6,
body p,
body li,
body a,
body label,
body span,
body strong,
body em,
body small,
body blockquote,
body table,
body th,
body td,
body figcaption,
body .site,
body .site-main,
body .entry-content,
body [class*="wp-block"],
body .woocommerce,
body .woocommerce-message,
body .woocommerce-info,
body .woocommerce-error {
  font-family: "Helvetica Neue", Helvetica, Arial, sans-serif !important;
}

body p,
body li,
body label,
body input,
body select,
body textarea,
body blockquote,
body figcaption,
body .wp-block-paragraph,
body .wp-block-list li,
body .woocommerce-message,
body .woocommerce-info,
body .woocommerce-error,
body .woocommerce form .form-row,
body .site-main {
  font-size: clamp(1rem, 0.985rem + 0.16vw, 1.1rem);
  line-height: 1.55;
}

body small,
body figcaption {
  font-size: clamp(0.92rem, 0.91rem + 0.08vw, 0.98rem);
}
CSS;

    wp_register_style($handle, false, array(), null);
    wp_enqueue_style($handle);
    wp_add_inline_style($handle, $css);
}, 99);
