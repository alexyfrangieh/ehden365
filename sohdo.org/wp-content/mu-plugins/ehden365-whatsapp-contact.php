<?php
/**
 * WhatsApp contact lab shortcode for tuning/testing inquiry flow.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('ehden365_whatsapp_contact_lab', function () {
    ob_start();
    ?>
    <section class="ehden365-wa-lab" data-wa-lab>
      <h2>WhatsApp Contact Lab</h2>
      <p>Use this page to configure and test inquiry messages before wiring into product popup.</p>

      <div class="ehden365-wa-grid">
        <label>
          WhatsApp Number (international, no +)
          <input type="text" id="ehden-wa-number" value="96100000000" autocomplete="off" />
        </label>

        <label>
          Customer Name
          <input type="text" id="ehden-wa-name" value="" autocomplete="off" />
        </label>

        <label>
          Email (optional)
          <input type="text" id="ehden-wa-email" value="" autocomplete="off" />
        </label>

        <label>
          Product Code / Title (optional)
          <input type="text" id="ehden-wa-product" value="" autocomplete="off" />
        </label>

        <label>
          Message
          <textarea id="ehden-wa-message" rows="5">Hi, I would like to inquire about a print.</textarea>
        </label>
      </div>

      <div class="ehden365-wa-actions">
        <a id="ehden-wa-open" class="button" href="#" target="_blank" rel="noopener">Open WhatsApp Chat</a>
        <button type="button" id="ehden-wa-copy" class="button">Copy Link</button>
      </div>

      <label>
        Generated URL
        <input type="text" id="ehden-wa-url" readonly />
      </label>
    </section>

    <style>
      .ehden365-wa-lab{max-width:820px;margin:1rem auto;padding:1rem;border:1px solid #ddd;background:#fafafa}
      .ehden365-wa-lab h2{margin:0 0 .5rem}
      .ehden365-wa-grid{display:grid;gap:.75rem}
      .ehden365-wa-grid label{display:grid;gap:.35rem;font-size:.95rem}
      .ehden365-wa-grid input,.ehden365-wa-grid textarea{width:100%;padding:.55rem .6rem;border:1px solid #bbb}
      .ehden365-wa-actions{display:flex;gap:.5rem;margin:.9rem 0}
      .ehden365-wa-actions .button{padding:.55rem .9rem}
    </style>

    <script>
      (function(){
        var numberEl = document.getElementById('ehden-wa-number');
        var nameEl = document.getElementById('ehden-wa-name');
        var emailEl = document.getElementById('ehden-wa-email');
        var productEl = document.getElementById('ehden-wa-product');
        var msgEl = document.getElementById('ehden-wa-message');
        var urlEl = document.getElementById('ehden-wa-url');
        var openEl = document.getElementById('ehden-wa-open');
        var copyEl = document.getElementById('ehden-wa-copy');

        function cleanNumber(v){ return (v || '').replace(/[^0-9]/g, ''); }

        function buildMessage(){
          var lines = [];
          if (nameEl.value.trim()) lines.push('Name: ' + nameEl.value.trim());
          if (emailEl.value.trim()) lines.push('Email: ' + emailEl.value.trim());
          if (productEl.value.trim()) lines.push('Product: ' + productEl.value.trim());
          lines.push(msgEl.value.trim());
          lines.push('Page: ' + window.location.href);
          return lines.filter(Boolean).join('\n');
        }

        function rebuild(){
          var n = cleanNumber(numberEl.value);
          var text = buildMessage();
          var u = 'https://wa.me/' + n + '?text=' + encodeURIComponent(text);
          urlEl.value = u;
          openEl.href = u;
        }

        [numberEl,nameEl,emailEl,productEl,msgEl].forEach(function(el){
          el.addEventListener('input', rebuild);
        });

        copyEl.addEventListener('click', function(){
          urlEl.select();
          document.execCommand('copy');
        });

        rebuild();
      })();
    </script>
    <?php
    return ob_get_clean();
});
