<?php
/**
 * Ehden365 Visual Twins Lab
 * Standalone inspection page for quantized visual matching.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ehden365_twins_lab_items() {
    $base = array();
    if (function_exists('ehden365_wall_build_payload')) {
        $base = ehden365_wall_build_payload();
    }

    $out = array();
    foreach ($base as $img) {
        $pid = isset($img['id']) ? (int)$img['id'] : 0;
        if ($pid <= 0) {
            continue;
        }

        $record = array();
        $raw = get_post_meta($pid, 'ehden365_record', true);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $record = $decoded;
            }
        }

        $analysis = (!empty($record['analysis']) && is_array($record['analysis'])) ? $record['analysis'] : array();
        $qavg = (isset($analysis['quantized_avg']) && is_array($analysis['quantized_avg'])) ? $analysis['quantized_avg'] : array();
        if (empty($qavg) && !empty($img['quantized_avg']) && is_array($img['quantized_avg'])) {
            $qavg = $img['quantized_avg'];
        }

        $meta_q6 = get_post_meta($pid, 'ehden365_quantized_6bit', true);
        $meta_hilbert = get_post_meta($pid, 'ehden365_hilbert_wall', true);
        $meta_color_temp = get_post_meta($pid, 'ehden365_color_temp', true);
        $meta_coherence = get_post_meta($pid, 'ehden365_coherence', true);

        $q6 = is_numeric($meta_q6) ? (int)$meta_q6 : (isset($qavg['6bit']) && is_numeric($qavg['6bit']) ? (int)$qavg['6bit'] : null);
        $q4 = isset($qavg['4bit']) && is_numeric($qavg['4bit']) ? (int)$qavg['4bit'] : null;
        $q3 = isset($qavg['3bit']) && is_numeric($qavg['3bit']) ? (int)$qavg['3bit'] : null;
        $hilbert = is_numeric($meta_hilbert) ? (int)$meta_hilbert : (isset($analysis['hilbert_wall']) && is_numeric($analysis['hilbert_wall']) ? (int)$analysis['hilbert_wall'] : null);

        $color_temp = null;
        if (is_numeric($meta_color_temp)) {
            $color_temp = (float)$meta_color_temp;
        } elseif (isset($analysis['color']['color_temp']) && is_numeric($analysis['color']['color_temp'])) {
            $color_temp = (float)$analysis['color']['color_temp'];
        } elseif (isset($analysis['color_temp']) && is_numeric($analysis['color_temp'])) {
            $color_temp = (float)$analysis['color_temp'];
        }

        $coherence = null;
        if (is_numeric($meta_coherence)) {
            $coherence = (float)$meta_coherence;
        } elseif (isset($analysis['color']['coherence']) && is_numeric($analysis['color']['coherence'])) {
            $coherence = (float)$analysis['color']['coherence'];
        } elseif (isset($analysis['coherence']) && is_numeric($analysis['coherence'])) {
            $coherence = (float)$analysis['coherence'];
        }

        $out[] = array(
            'id' => $pid,
            'code' => (string)($img['code'] ?? get_the_title($pid)),
            'thumb' => (string)($img['thumb'] ?? ''),
            'image' => (string)($img['image'] ?? ''),
            'url' => (string)($img['url'] ?? get_permalink($pid)),
            'capture' => (string)($img['capture'] ?? ''),
            'capture_ts' => isset($img['capture_ts']) ? (int)$img['capture_ts'] : 0,
            'season' => (string)($img['season'] ?? ''),
            'time_of_day' => (string)($img['time_of_day'] ?? ''),
            'weather' => (string)($img['weather'] ?? ''),
            'moon_phase' => (string)($img['moon_phase'] ?? ''),
            'q6' => $q6,
            'q4' => $q4,
            'q3' => $q3,
            'hilbert_wall' => $hilbert,
            'color_temp' => $color_temp,
            'coherence' => $coherence,
        );
    }

    usort($out, function ($a, $b) {
        return strcmp((string)$a['code'], (string)$b['code']);
    });

    return $out;
}

add_shortcode('ehden365_visual_twins_lab', function () {
    $items = ehden365_twins_lab_items();
    $json = wp_json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($json)) {
        $json = '[]';
    }

    ob_start();
    ?>
<section id="ehden365-twins-lab" class="ehden365-twins-lab">
  <style>
    .ehden365-twins-lab { background: #08131d; color: #eaf2f8; min-height: 100vh; padding: 18px; font-family: 'Space Grotesk', sans-serif; }
    .ehden365-twins-head { margin-bottom: 14px; }
    .ehden365-twins-head h1 { margin: 0 0 6px; font-size: 22px; letter-spacing: .03em; text-transform: lowercase; }
    .ehden365-twins-head p { margin: 0; color: #a9c0d1; font-size: 13px; }
    .ehden365-twins-controls { display: grid; gap: 10px; grid-template-columns: repeat(8, minmax(120px, 1fr)); background: rgba(9,22,34,.85); border: 1px solid rgba(255,255,255,.14); border-radius: 12px; padding: 12px; }
    .ehden365-twins-controls label { display: grid; gap: 4px; font-size: 11px; color: #bad0df; }
    .ehden365-twins-controls input,
    .ehden365-twins-controls select,
    .ehden365-twins-controls button { border: 1px solid rgba(180,220,244,.34); background: rgba(7,20,30,.85); color: #eaf2f8; border-radius: 8px; padding: 7px 8px; font-size: 12px; }
    .ehden365-twins-controls button { cursor: pointer; background: linear-gradient(135deg, #2b8fd8, #1b6eb2); border: none; font-weight: 700; text-transform: lowercase; }
    .ehden365-twins-status { margin: 10px 0 14px; font-size: 12px; color: #c3d7e6; }
    .ehden365-twins-seed { margin-bottom: 12px; }
    .ehden365-twins-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
    .ehden365-twins-card { background: rgba(10,24,36,.92); border: 1px solid rgba(255,255,255,.12); border-radius: 10px; overflow: hidden; }
    .ehden365-twins-card a { color: inherit; text-decoration: none; display: block; }
    .ehden365-twins-card img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; display: block; background: #0d1c29; }
    .ehden365-twins-meta { padding: 8px; display: grid; gap: 4px; font-size: 11px; }
    .ehden365-twins-code { font-weight: 700; color: #f5fbff; }
    .ehden365-twins-score { color: #8be1ff; }
    .ehden365-twins-badges { color: #9cb8cb; }
    .ehden365-twins-empty { border: 1px dashed rgba(255,255,255,.26); border-radius: 10px; padding: 18px; color: #a8bfce; text-align: center; }
    .ehden365-twins-help { margin: 10px 0 0; color: #a9c0d1; font-size: 12px; line-height: 1.45; }
    .ehden365-twins-chipbar { display: grid; gap: 8px; margin: 10px 0 0; }
    .ehden365-twins-chipgroup { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .ehden365-twins-chiplabel { font-size: 11px; color: #a9c0d1; min-width: 72px; }
    .ehden365-twins-chip { border: 1px solid rgba(180,220,244,.34); background: rgba(7,20,30,.85); color: #eaf2f8; border-radius: 999px; padding: 5px 9px; font-size: 11px; cursor: pointer; }
    .ehden365-twins-chip.is-active { background: linear-gradient(135deg, #2b8fd8, #1b6eb2); border-color: transparent; }
    @media (max-width: 980px) {
      .ehden365-twins-controls { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
    }
  </style>

  <header class="ehden365-twins-head">
    <h1>visual twins lab</h1>
    <p>Simple matching by quantized histogram bins (6bit/4bit/3bit).</p>
  </header>

  <div class="ehden365-twins-controls">
    <label>seed image
      <select id="ehden365-twins-seed"></select>
    </label>
    <label>quantize bits
      <select id="ehden365-twins-qbits">
        <option value="6bit">6bit</option>
        <option value="4bit">4bit</option>
        <option value="3bit">3bit</option>
      </select>
    </label>
    <label>match type
      <select id="ehden365-twins-match">
        <option value="exact">exact bin</option>
        <option value="near">near bin (±1)</option>
      </select>
    </label>
    <label>color_temp (mood)
      <select id="ehden365-twins-temp-value">
        <option value="">all</option>
      </select>
    </label>
    <label>coherence (consistency)
      <select id="ehden365-twins-coh-value">
        <option value="">all</option>
      </select>
    </label>
    <label>hilbert_wall (structure)
      <select id="ehden365-twins-hilbert-value">
        <option value="">all</option>
      </select>
    </label>
    <label>sort
      <select id="ehden365-twins-sort">
        <option value="gap">closest gap</option>
        <option value="antagonist">antagonist (opposite)</option>
        <option value="newest">newest</option>
        <option value="oldest">oldest</option>
        <option value="temp_asc">temp cool->warm</option>
        <option value="coh_desc">coherence high->low</option>
      </select>
    </label>
    <label>max results
      <input id="ehden365-twins-limit" type="number" step="1" min="1" value="120" />
    </label>
    <label>&nbsp;
      <button id="ehden365-twins-run" type="button">run visual inspect</button>
    </label>
  </div>
  <div class="ehden365-twins-chipbar">
    <div class="ehden365-twins-chipgroup" id="ehden365-twins-qbits-chips"></div>
    <div class="ehden365-twins-chipgroup" id="ehden365-twins-match-chips"></div>
    <div class="ehden365-twins-chipgroup" id="ehden365-twins-sort-chips"></div>
  </div>
  <p class="ehden365-twins-help">
    color params are reference only for now: <strong>color_temp</strong> means cool-to-warm mood,
    <strong>coherence</strong> means visual consistency, and <strong>hilbert_wall</strong> is a light-structure hash.
    tip: <strong>Shift+Click</strong> any card to jump to opposite mode from that image, and press <strong>O</strong> to toggle opposite sort.
  </p>

  <div id="ehden365-twins-status" class="ehden365-twins-status"></div>
  <div id="ehden365-twins-seed-card" class="ehden365-twins-seed"></div>
  <div id="ehden365-twins-results" class="ehden365-twins-grid"></div>

  <script type="application/json" id="ehden365-twins-data"><?php echo $json; ?></script>
  <script>
    (() => {
      const dataNode = document.getElementById('ehden365-twins-data');
      const seedSel = document.getElementById('ehden365-twins-seed');
      const qBitsSel = document.getElementById('ehden365-twins-qbits');
      const matchSel = document.getElementById('ehden365-twins-match');
      const tempValSel = document.getElementById('ehden365-twins-temp-value');
      const cohValSel = document.getElementById('ehden365-twins-coh-value');
      const hilbertValSel = document.getElementById('ehden365-twins-hilbert-value');
      const sortSel = document.getElementById('ehden365-twins-sort');
      const limitInp = document.getElementById('ehden365-twins-limit');
      const runBtn = document.getElementById('ehden365-twins-run');
      const qbitsChips = document.getElementById('ehden365-twins-qbits-chips');
      const matchChips = document.getElementById('ehden365-twins-match-chips');
      const sortChips = document.getElementById('ehden365-twins-sort-chips');
      const status = document.getElementById('ehden365-twins-status');
      const seedCard = document.getElementById('ehden365-twins-seed-card');
      const resultsNode = document.getElementById('ehden365-twins-results');

      let items = [];
      try {
        items = JSON.parse(dataNode ? (dataNode.textContent || '[]') : '[]');
      } catch (_) {
        items = [];
      }

      const byId = new Map(items.map((it) => [String(it.id), it]));

      function esc(v) {
        return String(v === undefined || v === null ? '' : v)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function toNum(v) {
        const n = Number(v);
        return Number.isFinite(n) ? n : null;
      }

      function seedTemplate(it) {
        if (!it) return '';
        const img = esc(it.thumb || it.image || '');
        const code = esc(it.code || it.id || '');
        const itemId = esc(String(it.id || ''));
        const meta = `${esc(it.capture || '')} | q6=${it.q6 ?? '-'} q4=${it.q4 ?? '-'} q3=${it.q3 ?? '-'} | h=${it.hilbert_wall ?? '-'} | t=${it.color_temp ?? '-'} | c=${it.coherence ?? '-'}`;
        return `<div class="ehden365-twins-card" data-item-id="${itemId}"><a href="${esc(it.url || '#')}" target="_blank" rel="noopener"><img src="${img}" alt="${code}" /><div class="ehden365-twins-meta"><div class="ehden365-twins-code">seed: ${code}</div><div class="ehden365-twins-badges">${meta}</div></div></a></div>`;
      }

      function matchCard(row) {
        const it = row.item;
        const img = esc(it.thumb || it.image || '');
        const code = esc(it.code || it.id || '');
        const itemId = esc(String(it.id || ''));
        const score = row.mode === 'antagonist'
          ? `opposite=${(Number.isFinite(Number(row.score)) ? Number(row.score).toFixed(3) : 'n/a')}`
          : `gap=${row.score}`;
        const badges = `q6=${it.q6 ?? '-'} q4=${it.q4 ?? '-'} q3=${it.q3 ?? '-'} h=${it.hilbert_wall ?? '-'} t=${it.color_temp ?? '-'} c=${it.coherence ?? '-'}`;
        return `<article class="ehden365-twins-card" data-item-id="${itemId}"><a href="${esc(it.url || '#')}" target="_blank" rel="noopener"><img src="${img}" alt="${code}" loading="lazy" decoding="async" /><div class="ehden365-twins-meta"><div class="ehden365-twins-code">${code}</div><div class="ehden365-twins-score">${score}</div><div class="ehden365-twins-badges">${esc(it.capture || '')}</div><div class="ehden365-twins-badges">${badges}</div></div></a></article>`;
      }

      function fillSeeds() {
        seedSel.innerHTML = items.map((it) => `<option value="${String(it.id)}">${esc(it.code || it.id)}</option>`).join('');
      }

      function buildValueMap(getter, formatter, precision) {
        const counts = new Map();
        for (const it of items) {
          const n = toNum(getter(it));
          if (n === null) continue;
          const key = Number(n).toFixed(precision);
          counts.set(key, (counts.get(key) || 0) + 1);
        }
        return Array.from(counts.entries())
          .sort((a, b) => Number(a[0]) - Number(b[0]))
          .map(([value, count]) => ({ value, count, label: `${formatter(value)} (${count})` }));
      }

      function fillParamDropdowns() {
        const prevTemp = tempValSel.value;
        const prevCoh = cohValSel.value;
        const prevHilbert = hilbertValSel.value;

        const tempValues = buildValueMap((it) => it.color_temp, (v) => v, 3);
        const cohValues = buildValueMap((it) => it.coherence, (v) => v, 3);
        const hilbertValues = buildValueMap((it) => it.hilbert_wall, (v) => String(Math.trunc(Number(v))), 0);

        tempValSel.innerHTML = '<option value="">all</option>' + tempValues.map((x) => `<option value="${x.value}">${x.label}</option>`).join('');
        cohValSel.innerHTML = '<option value="">all</option>' + cohValues.map((x) => `<option value="${x.value}">${x.label}</option>`).join('');
        hilbertValSel.innerHTML = '<option value="">all</option>' + hilbertValues.map((x) => `<option value="${x.value}">${x.label}</option>`).join('');

        if (prevTemp && tempValues.some((x) => x.value === prevTemp)) tempValSel.value = prevTemp;
        if (prevCoh && cohValues.some((x) => x.value === prevCoh)) cohValSel.value = prevCoh;
        if (prevHilbert && hilbertValues.some((x) => x.value === prevHilbert)) hilbertValSel.value = prevHilbert;
      }

      function qByBits(it, bits) {
        if (bits === '4bit') return toNum(it.q4);
        if (bits === '3bit') return toNum(it.q3);
        return toNum(it.q6);
      }

      function computeBounds(values) {
        const nums = values.filter((v) => v !== null);
        if (!nums.length) {
          return { min: 0, max: 1, span: 1, valid: false };
        }
        const min = Math.min(...nums);
        const max = Math.max(...nums);
        const span = Math.max(1e-9, max - min);
        return { min, max, span, valid: true };
      }

      function normDelta(a, b, bounds) {
        if (a === null || b === null || !bounds.valid) return 0;
        return Math.min(1, Math.abs(a - b) / bounds.span);
      }

      function qScale(bits) {
        if (bits === '3bit') return 7;
        if (bits === '4bit') return 15;
        return 63;
      }

      function oppositeScore(seed, it, bits, bounds) {
        const sQ = qByBits(seed, bits);
        const iQ = qByBits(it, bits);
        const qPart = (sQ === null || iQ === null) ? 0 : Math.min(1, Math.abs(iQ - sQ) / qScale(bits));

        const sT = toNum(seed.color_temp);
        const iT = toNum(it.color_temp);
        const tPart = normDelta(sT, iT, bounds.temp);

        const sC = toNum(seed.coherence);
        const iC = toNum(it.coherence);
        const cPart = normDelta(sC, iC, bounds.coh);

        const sH = toNum(seed.hilbert_wall);
        const iH = toNum(it.hilbert_wall);
        const hPart = normDelta(sH, iH, bounds.hilbert);

        // Weighted toward strong contrast in luminance bin and mood.
        return (qPart * 0.45) + (tPart * 0.25) + (cPart * 0.20) + (hPart * 0.10);
      }

      function renderChoiceChips() {
        const groups = [
          {
            node: qbitsChips,
            label: 'bits',
            current: String(qBitsSel.value || '6bit'),
            choices: [['6bit', '6bit'], ['4bit', '4bit'], ['3bit', '3bit']],
            set: (v) => { qBitsSel.value = v; run(); },
          },
          {
            node: matchChips,
            label: 'match',
            current: String(matchSel.value || 'exact'),
            choices: [['exact', 'exact'], ['near', 'near ±1']],
            set: (v) => { matchSel.value = v; run(); },
          },
          {
            node: sortChips,
            label: 'sort',
            current: String(sortSel.value || 'gap'),
            choices: [['gap', 'gap'], ['antagonist', 'opposite'], ['newest', 'newest'], ['oldest', 'oldest'], ['temp_asc', 'temp'], ['coh_desc', 'coherence']],
            set: (v) => { sortSel.value = v; run(); },
          },
        ];

        for (const g of groups) {
          if (!g.node) continue;
          const inner = [`<span class=\"ehden365-twins-chiplabel\">${esc(g.label)}</span>`];
          for (const [value, label] of g.choices) {
            const active = value === g.current ? ' is-active' : '';
            inner.push(`<button class=\"ehden365-twins-chip${active}\" type=\"button\" data-value=\"${esc(value)}\">${esc(label)}</button>`);
          }
          g.node.innerHTML = inner.join('');
          g.node.querySelectorAll('button[data-value]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const v = String(btn.getAttribute('data-value') || '');
              if (!v) return;
              g.set(v);
            });
          });
        }
      }

      function activateAntagonistFromItemId(itemId) {
        const key = String(itemId || '');
        if (!key || !byId.has(key)) return;
        seedSel.value = key;
        sortSel.value = 'antagonist';
        run();
      }

      function onCardClickForShortcut(ev) {
        if (!ev.shiftKey) return;
        const anchor = ev.target && ev.target.closest ? ev.target.closest('a') : null;
        if (!anchor) return;
        const card = ev.target.closest('[data-item-id]');
        if (!card) return;
        const itemId = card.getAttribute('data-item-id');
        if (!itemId) return;
        ev.preventDefault();
        ev.stopPropagation();
        activateAntagonistFromItemId(itemId);
      }

      function run() {
        const seed = byId.get(String(seedSel.value || ''));
        if (!seed) {
          status.textContent = 'No seed selected.';
          seedCard.innerHTML = '';
          resultsNode.innerHTML = '';
          return;
        }

        const qBits = String(qBitsSel.value || '6bit');
        const matchType = String(matchSel.value || 'exact');
        const selectedTemp = tempValSel.value === '' ? null : Number(tempValSel.value);
        const selectedCoh = cohValSel.value === '' ? null : Number(cohValSel.value);
        const selectedHilbert = hilbertValSel.value === '' ? null : Math.trunc(Number(hilbertValSel.value));
        const sortMode = String(sortSel.value || 'gap');
        const isAntagonist = sortMode === 'antagonist';
        const maxResults = Math.max(1, Math.trunc(toNum(limitInp.value) ?? 120));
        const seedQ = qByBits(seed, qBits);
        const bounds = {
          temp: computeBounds(items.map((x) => toNum(x.color_temp))),
          coh: computeBounds(items.map((x) => toNum(x.coherence))),
          hilbert: computeBounds(items.map((x) => toNum(x.hilbert_wall))),
        };

        seedCard.innerHTML = seedTemplate(seed);
        if (seedQ === null) {
          status.textContent = `Seed has no ${qBits} value. Choose another seed or another bits option.`;
          resultsNode.innerHTML = '';
          return;
        }

        const out = [];
        let missingQ = 0;
        for (const it of items) {
          if (String(it.id) === String(seed.id)) continue;
          const itQ = qByBits(it, qBits);
          if (itQ === null) {
            missingQ++;
            continue;
          }
          const itTemp = toNum(it.color_temp);
          const itCoh = toNum(it.coherence);
          const itHilbert = toNum(it.hilbert_wall);
          if (selectedTemp !== null) {
            if (itTemp === null || Math.abs(itTemp - selectedTemp) > 0.0005) continue;
          }
          if (selectedCoh !== null) {
            if (itCoh === null || Math.abs(itCoh - selectedCoh) > 0.0005) continue;
          }
          if (selectedHilbert !== null) {
            if (itHilbert === null || Math.trunc(itHilbert) !== selectedHilbert) continue;
          }
          const qGap = Math.abs(Math.trunc(itQ) - Math.trunc(seedQ));
          if (!isAntagonist) {
            if (matchType === 'exact' && qGap !== 0) continue;
            if (matchType === 'near' && qGap > 1) continue;
            out.push({ item: it, score: qGap, mode: 'twin' });
          } else {
            out.push({ item: it, score: oppositeScore(seed, it, qBits, bounds), mode: 'antagonist' });
          }
        }

        out.sort((a, b) => {
          if (sortMode === 'antagonist') {
            return b.score - a.score;
          }
          if (sortMode === 'newest') {
            return Number(b.item.capture_ts || 0) - Number(a.item.capture_ts || 0);
          }
          if (sortMode === 'oldest') {
            return Number(a.item.capture_ts || 0) - Number(b.item.capture_ts || 0);
          }
          if (sortMode === 'temp_asc') {
            const at = toNum(a.item.color_temp);
            const bt = toNum(b.item.color_temp);
            if (at === null && bt === null) return 0;
            if (at === null) return 1;
            if (bt === null) return -1;
            return at - bt;
          }
          if (sortMode === 'coh_desc') {
            const ac = toNum(a.item.coherence);
            const bc = toNum(b.item.coherence);
            if (ac === null && bc === null) return 0;
            if (ac === null) return 1;
            if (bc === null) return -1;
            return bc - ac;
          }
          if (a.score !== b.score) return a.score - b.score;
          return Number(b.item.capture_ts || 0) - Number(a.item.capture_ts || 0);
        });

        const limited = out.slice(0, maxResults);
        resultsNode.innerHTML = limited.length
          ? limited.map(matchCard).join('')
          : '<div class="ehden365-twins-empty">No matches for current controls.</div>';

        const tempTxt = selectedTemp === null ? 'all' : selectedTemp.toFixed(3);
        const cohTxt = selectedCoh === null ? 'all' : selectedCoh.toFixed(3);
        const hTxt = selectedHilbert === null ? 'all' : String(selectedHilbert);
        if (isAntagonist) {
          status.textContent = `${qBits} antagonist results: ${limited.length}/${out.length}. Ranked high-to-low opposite score (black/white-like contrast + mood contrast). color_temp=${tempTxt}, coherence=${cohTxt}, hilbert_wall=${hTxt}. Missing ${qBits}: ${missingQ}.`;
        } else {
          status.textContent = `${qBits} ${matchType} matches: ${limited.length}/${out.length}. sort=${sortMode}. color_temp=${tempTxt}, coherence=${cohTxt}, hilbert_wall=${hTxt}. Missing ${qBits}: ${missingQ}.`;
        }
        renderChoiceChips();
      }

      fillSeeds();
      fillParamDropdowns();
      if (!items.length) {
        status.textContent = 'No items loaded in dataset.';
        return;
      }

      runBtn.addEventListener('click', run);
      [seedSel, qBitsSel, matchSel, tempValSel, cohValSel, hilbertValSel, sortSel, limitInp].forEach((el) => {
        el.addEventListener('change', run);
      });

      resultsNode.addEventListener('click', onCardClickForShortcut);
      seedCard.addEventListener('click', onCardClickForShortcut);
      document.addEventListener('keydown', (ev) => {
        if (ev.defaultPrevented) return;
        if (String(ev.key || '').toLowerCase() !== 'o') return;
        const tag = (ev.target && ev.target.tagName ? String(ev.target.tagName).toLowerCase() : '');
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
        ev.preventDefault();
        sortSel.value = sortSel.value === 'antagonist' ? 'gap' : 'antagonist';
        run();
      });
      run();
    })();
  </script>
</section>
<?php
    return ob_get_clean();
});

function ehden365_is_visual_twins_lab_route() {
    $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
    if ($uri === '') {
        return false;
    }
    $path = trim((string)parse_url($uri, PHP_URL_PATH), '/');
    return $path === 'visual-twins-lab';
}

add_action('template_redirect', function () {
    if (!ehden365_is_visual_twins_lab_route()) {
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
  <title><?php echo esc_html(get_bloginfo('name') . ' - Visual Twins Lab'); ?></title>
  <?php wp_head(); ?>
</head>
<body class="ehden365-twins-page">
<?php echo do_shortcode('[ehden365_visual_twins_lab]'); ?>
<?php wp_footer(); ?>
</body>
</html>
<?php
    exit;
}, 0);
