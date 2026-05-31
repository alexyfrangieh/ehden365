(() => {
  const app = document.getElementById('ehden365-wall-app');
  if (!app) return;
  const splashEnabled = app.getAttribute('data-splash-enabled') === '1';
  const splashVersion = String(app.getAttribute('data-splash-version') || 'v1');
  const splashStorageKey = `ehden365_wall_splash_seen_v${splashVersion}`;
  const orderIntakeEndpoint = String(app.getAttribute('data-order-intake-endpoint') || '').trim();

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
    haveOptions: {}, // { id: { size, qty, framed, frameColor } }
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
  const activeSeasonLabel = document.getElementById('ehden365-active-season');
  const activeCountLabel = document.getElementById('ehden365-active-count');
  const seasonTooltip = document.getElementById('ehden365-season-tooltip');
  const timeTooltip = document.getElementById('ehden365-time-tooltip');
  const timeModeButtons = Array.from(document.querySelectorAll('#ehden365-panel-cherrypick [data-time-mode]'));
  const monthFilters = document.getElementById('ehden365-month-filters');

  const panelCherry = document.getElementById('ehden365-panel-cherrypick');
  const panelFormulas = document.getElementById('ehden365-panel-formulas');
  const panelContact = document.getElementById('ehden365-panel-contact');
  const panelMonths = document.getElementById('ehden365-panel-months');

  const openCherry = document.getElementById('ehden365-open-cherrypick');
  const openFormulas = document.getElementById('ehden365-open-formulas');
  const openContact = document.getElementById('ehden365-open-contact');
  const openMonths = document.getElementById('ehden365-open-months');
  const monthsImage = document.getElementById('ehden365-months-image');
  const monthsMediaWrap = monthsImage ? monthsImage.closest('.ehden365-months-media-wrap') : null;

  const backdrop = document.getElementById('ehden365-modal-backdrop');
  const modals = {
    enjoy: document.getElementById('ehden365-modal-enjoy'),
    decide: document.getElementById('ehden365-modal-decide'),
    have: document.getElementById('ehden365-modal-have'),
    preview: document.getElementById('ehden365-modal-preview'),
    monthsprints: document.getElementById('ehden365-modal-monthsprints'),
  };

  const enjoyList = document.getElementById('ehden365-enjoy-list');
  const decideList = document.getElementById('ehden365-decide-list');
  const seenList = document.getElementById('ehden365-seen-list');
  const clearSelectionBtn = document.getElementById('ehden365-clear-selection');
  const haveCount = document.getElementById('ehden365-have-count');
  const haveTotal = document.getElementById('ehden365-have-total');
  const haveList = document.getElementById('ehden365-have-list');
  const haveName = document.getElementById('ehden365-have-name');
  const haveSubmit = document.getElementById('ehden365-have-submit');
  const haveEmail = document.getElementById('ehden365-have-email');
  const previewTitle = document.getElementById('ehden365-preview-title');
  const previewImage = document.getElementById('ehden365-preview-image');
  const previewMeta = document.getElementById('ehden365-preview-meta');
  const previewKeep = document.getElementById('ehden365-preview-keep');
  const previewDrop = document.getElementById('ehden365-preview-drop');
  const previewHave = document.getElementById('ehden365-preview-have');
  const previewOpen = document.getElementById('ehden365-preview-open');
  const monthsprintsDataNode = document.getElementById('ehden365-monthsprints-editions-json');
  let monthsprintsEditions = {};
  try {
    monthsprintsEditions = JSON.parse(monthsprintsDataNode ? (monthsprintsDataNode.textContent || '{}') : '{}');
  } catch (_) {
    monthsprintsEditions = {};
  }
  const monthsprintsEditionButtons = Array.from(document.querySelectorAll('[data-months-edition]'));
  const monthsprintsCopy = document.getElementById('ehden365-monthsprints-copy');
  const monthsprintsOwnersHeading = document.getElementById('ehden365-monthsprints-owners-heading');
  const monthsprintsOwnerList = document.getElementById('ehden365-monthsprints-owner-list');
  const monthsprintsOwnerEmpty = document.getElementById('ehden365-monthsprints-owner-empty');
  const monthsprintsPrice = document.getElementById('ehden365-monthsprints-price');
  const monthsprintsImage = document.getElementById('ehden365-monthsprints-image');
  const monthsprintsZoom = document.getElementById('ehden365-monthsprints-zoom');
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
  let activeMonthsEdition = 'edition12';
  let decidePressTimer = null;
  let decidePressActive = false;
  let decidePressPointerId = null;
  let decidePressStartX = 0;
  let decidePressStartY = 0;
  let monthsPressTimer = null;
  let monthsPressActive = false;
  let monthsPressPointerId = null;
  let monthsPressStartX = 0;
  let monthsPressStartY = 0;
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
  const PROCESSING_SUBGROUPS = {
    astro: ['day', 'topographical_shadow', 'nautical_twilight', 'night', 'civil_twilight', 'astronomical_twilight', 'true_noon'],
    opencv: ['haze_dense', 'haze_moderate', 'haze_clear', 'stars_visible', 'stars_field', 'sharp_soft', 'sharp_very_crisp', 'snow_trace'],
  };
  const FIXED_FILTER_GROUPS = [
    { label: 'season', tags: ['spring', 'summer', 'winter', 'fall'] },
    { label: 'time band', tags: ['twilight', 'day', 'night'] },
    { label: 'time of day', tags: ['midday', 'dusk', 'golden_hour', 'morning', 'blue_hour'] },
    { label: 'weather', tags: ['clear', 'overcast', 'mostly_clear', 'drizzle', 'partly_cloudy', 'snow', 'rain'] },
    { label: 'moon phase', tags: ['gibbous', 'crescent', 'waning_crescent', 'waning_gibbous', 'full_moon'] },
  ];
  const OPENCV_THRESHOLDS = {
    hazeDense: 100,
    hazeModerate: 70,
    hazeClear: 40,
    starsField: 200,
    starsVisible: 50,
    sharpVeryCrisp: 60,
    sharpSoft: 20,
    snowTrace: 0.01,
  };

  function escHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = String(str);
    return div.innerHTML;
  }

  function titleAfterN(img, fallback) {
    if (!img || !img.code) return String(fallback || '');
    return String(img.code).replace(/^5627264N/, '');
  }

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
      const seen = localStorage.getItem(splashStorageKey) === '1';
      console.log('[StratoChrono] shouldShowEntrySplash check, seen:', seen);
      return !seen;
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

    const animRoot = entrySplash.querySelector('.ehden365-animation-studio');
    if (animRoot) animRoot.style.width = '100%';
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
        initOnboarding();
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
    
    // Lock interaction immediately but keep splash invisible until media ready
    splashOpen = true;
    app.classList.add('is-splash-open');
    document.body.classList.add('ehden365-splash-open');
    entrySplash.hidden = false;
    entrySplash.setAttribute('aria-hidden', 'false');

    const firstImg = entrySplash.querySelector('#ehden365-animation-image');
    const reveal = () => {
      requestAnimationFrame(() => {
        scheduleEntrySplashFit();
        entrySplash.classList.add('is-visible');
        setTimeout(scheduleEntrySplashFit, 80);
        const focusables = getSplashFocusable();
        if (focusables[0] && typeof focusables[0].focus === 'function') {
          focusables[0].focus({ preventScroll: true });
        }
      });
    };

    if (firstImg && firstImg.complete && firstImg.naturalWidth > 0) {
      reveal();
    } else if (firstImg) {
      firstImg.addEventListener('load', reveal, { once: true });
      firstImg.addEventListener('error', reveal, { once: true });
      // Safety timeout
      setTimeout(reveal, 2000);
    } else {
      reveal();
    }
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

  function renderMonthsEdition(editionKey) {
    const key = String(editionKey || '');
    const edition = monthsprintsEditions[key];
    if (!edition) return;
    activeMonthsEdition = key;

    monthsprintsEditionButtons.forEach((btn) => {
      const isActive = String(btn.getAttribute('data-months-edition') || '') === key;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    if (monthsprintsCopy) {
      const copy = Array.isArray(edition.copy) ? edition.copy : [];
      monthsprintsCopy.innerHTML = copy.map((paragraph) => `<p>${escHtml(paragraph)}</p>`).join('');
    }

    if (monthsprintsOwnersHeading) {
      // For multi-wave, we clear the main heading if waves are present
      monthsprintsOwnersHeading.textContent = edition.waves ? '' : String(edition.owners_heading || 'Owners/Cretificate Holders');
      monthsprintsOwnersHeading.hidden = !!edition.waves;
    }

    if (monthsprintsOwnerList) {
      if (edition.waves) {
        // Multi-wave layout
        monthsprintsOwnerList.classList.add('is-multi-wave');
        monthsprintsOwnerList.style.display = 'grid';
        monthsprintsOwnerList.style.gridTemplateColumns = 'repeat(auto-fit, minmax(200px, 1fr))';
        monthsprintsOwnerList.style.gap = '20px';
        monthsprintsOwnerList.style.listStyle = 'none';
        monthsprintsOwnerList.style.padding = '0';
        
        monthsprintsOwnerList.innerHTML = edition.waves.map(wave => `
          <div class="ehden365-wave-col">
            <h4 style="margin: 0 0 10px; font-size: 14px; color: #7ec3ff; border-bottom: 1px solid rgba(126,195,255,.3); padding-bottom: 4px; line-height: 1.3;">${wave.heading}</h4>
            <ol style="margin: 0; padding-left: 18px; display: grid; gap: 4px;" start="${wave.start || 1}">
              ${(wave.owners || []).map(o => `<li>${escHtml(o)}</li>`).join('')}
            </ol>
          </div>
        `).join('');
        monthsprintsOwnerList.hidden = false;
      } else {
        // Legacy single list
        monthsprintsOwnerList.classList.remove('is-multi-wave');
        monthsprintsOwnerList.style.display = 'grid';
        monthsprintsOwnerList.style.gridTemplateColumns = '1fr';
        monthsprintsOwnerList.style.listStyle = 'decimal';
        monthsprintsOwnerList.style.paddingLeft = '18px';
        const owners = Array.isArray(edition.owners) ? edition.owners : [];
        monthsprintsOwnerList.innerHTML = owners.map((owner) => `<li>${escHtml(owner)}</li>`).join('');
        monthsprintsOwnerList.hidden = owners.length < 1;
      }
    }

    if (monthsprintsOwnerEmpty) {
      const owners = Array.isArray(edition.owners) ? edition.owners : [];
      const hasWaves = edition.waves && edition.waves.length > 0;
      const emptyText = String(edition.owners_empty || '').trim();
      monthsprintsOwnerEmpty.textContent = (!hasWaves && owners.length < 1) ? emptyText : '';
      monthsprintsOwnerEmpty.hidden = hasWaves || !(owners.length < 1 && emptyText);
    }

    if (monthsprintsPrice) {
      monthsprintsPrice.textContent = String(edition.price || '');
      monthsprintsPrice.hidden = !String(edition.price || '').trim();
    }

    if (monthsprintsImage) {
      const nextSrc = String(edition.image || '');
      const nextFallback = String(edition.fallback || '');
      monthsprintsImage.setAttribute('data-fallback', nextFallback);
      monthsprintsImage.setAttribute('alt', String(edition.alt || '12 Months collection'));
      if (nextSrc) {
        monthsprintsImage.removeAttribute('data-failed');
        monthsprintsImage.setAttribute('src', nextSrc);
      }
    }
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
    if (raw === 'datalandia') return 'datalandia';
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
    if (raw === 'dawn' || raw === 'dusk') return 'twilight';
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
    if (activeSeasonLabel) {
      activeSeasonLabel.textContent = state.season === 'all' ? 'all seasons' : state.season;
    }
    if (activeCountLabel) {
      activeCountLabel.textContent = state.rendered.length;
    }

    timeModeButtons.forEach((btn) => {
      const mode = normalizeTimeBand(btn.getAttribute('data-time-mode') || '');
      // If programmatically dawn/dusk are treated as twilight, we highlight segments if active
      let isActive = (mode === state.timeBand);
      if (state.timeBand === 'twilight' && (mode === 'dawn' || mode === 'dusk')) {
        isActive = true;
      }
      btn.classList.toggle('is-active', isActive);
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

  function calculateComplexPrice(size, totalQty, isFramedOnly) {
    const bundles4 = Math.floor(totalQty / 4);
    const remainder = totalQty % 4;
    
    const getPrice = (q, framed) => {
      if (q <= 0) return 0;
      if (framed) {
        // Return only the framing component
        return formulaPrice(size, q, true) - formulaPrice(size, q, false);
      }
      return formulaPrice(size, q, false);
    };

    let total = bundles4 * getPrice(4, isFramedOnly);
    if (remainder > 0) {
      total += getPrice(remainder, isFramedOnly);
    }
    return total;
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
                  ${qtys.map((q) => `<td>$${formulaPrice(s.key, q, framed)}</td>`).join('')}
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
    if (state.sort === 'datalandia') return arr.slice().sort((a, b) => {
      const ma = Number(a.month || 0);
      const mb = Number(b.month || 0);
      if (ma !== mb) return (ma - mb) * dir;
      const ta = minuteOfDay(a);
      const tb = minuteOfDay(b);
      if (ta !== tb) return (ta - tb) * dir;
      const la = Number(a.light_value || 0);
      const lb = Number(b.light_value || 0);
      return ((la - lb) * dir) || (String(a.code).localeCompare(String(b.code)) * dir);
    });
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
      const isSeen = state.seen.has(id);
      const isShortlisted = state.shortlist.has(id);
      return `
      <article class="ehden365-modal-card ${isSeen ? 'is-seen' : ''} ${isShortlisted ? 'is-shortlisted' : ''}" data-id="${id}">
        ${img ? `
        <div class="ehden365-modal-thumb" data-preview-id="${id}" title="Preview ${code}">
          <img src="${thumb}" alt="${code}" loading="lazy" decoding="async" draggable="false" />
          <div class="ehden365-modal-card-actions">
            ${replaceBtn}
            <button type="button" class="ehden365-modal-card-action drop" data-drop-id="${id}" title="Drop">
              <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6l-12 12"></path></svg>
            </button>
          </div>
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
          <span class="ehden365-modal-thumb-label">${shortName}</span>
        </div>` : ''}
      </article>`;
    }).join('');
  }

  function renderHaveList() {
    if (!haveList) return;
    const ids = Array.from(state.shortlist);
    if (!ids.length) {
      haveList.innerHTML = '<p class="ehden365-panel-note">Your shortlist is empty.</p>';
      if (haveTotal) haveTotal.innerHTML = 'Total: $0';
      return;
    }

    const groups = {};
    ids.forEach(id => {
      const opts = state.haveOptions[id] || { size: 'a4', qty: 1, framed: 'no', frameColor: 'wood' };
      state.haveOptions[id] = opts;
      if (!groups[opts.size]) groups[opts.size] = [];
      groups[opts.size].push({ id, opts });
    });

    const sizeLabels = { a4: '25x35cm', a3: '35x50cm', a2: '50x70cm' };
    let totalActual = 0;
    let totalList = 0;
    let html = '';

    Object.keys(groups).sort().forEach(size => {
      const allItemsInSize = [];
      groups[size].forEach(item => {
        const q = parseInt(item.opts.qty, 10) || 1;
        for (let i = 0; i < q; i++) {
          allItemsInSize.push({ id: item.id, opts: item.opts });
        }
      });

      const totalQty = allItemsInSize.length;
      const unitPriceForOne = formulaPrice(size, 1, false);
      const unitFramePrice = formulaPrice(size, 1, true) - formulaPrice(size, 1, false);
      const bundlePrice4 = formulaPrice(size, 4, false);
      const bundleUnitPrice = bundlePrice4 / 4;

      const remainingToNextBundle = (4 - (totalQty % 4)) % 4;

      html += `<div class="ehden365-have-size-group">
        <div class="ehden365-have-group-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,.2); padding-bottom: 6px; margin-bottom: 12px;">
          <div>
            <h4 style="margin: 0; font-size: 13px; color: #7ec3ff; text-transform: uppercase;">Size: ${sizeLabels[size]}</h4>
            <div style="font-size: 10px; color: rgba(255,255,255,.5); margin-top: 2px;">
              Unit: $${unitPriceForOne} ${bundlePrice4 ? `• Bundle Rate: $${Math.round(bundleUnitPrice)}` : ''}
            </div>
          </div>
          ${remainingToNextBundle > 0 ? `
            <div class="ehden365-have-nudge">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
              Add ${remainingToNextBundle} more for Bundle rate!
            </div>
          ` : ''}
        </div>`;

      for (let i = 0; i < allItemsInSize.length; i += 4) {
        const chunk = allItemsInSize.slice(i, i + 4);
        const chunkLen = chunk.length;
        const isFullBundle = chunkLen === 4;
        
        // Calculate progressive unit price for THIS specific chunk
        const chunkTotalPrint = formulaPrice(size, chunkLen, false);
        const chunkUnitPricePrint = chunkTotalPrint / chunkLen;
        const chunkTotalFrame = formulaPrice(size, chunkLen, true) - formulaPrice(size, chunkLen, false);
        const chunkUnitPriceFrame = chunkTotalFrame / chunkLen;

        if (chunkLen > 1) {
          const isMax = isFullBundle;
          const badgeText = isMax ? 'Full Bundle (Max Rate)' : `Partial Bundle (${chunkLen} units)`;
          html += `<div class="ehden365-have-bundle-box" style="${!isMax ? 'background: rgba(126,195,255,0.05); border-color: rgba(126,195,255,0.2);' : ''}">`;
          // We apply the badge text via a data attribute or direct style for simplicity here
          html += `<style>.ehden365-have-bundle-box[style*="rgba(126,195,255,0.05"]::before { content: "${badgeText}"; background: #2f79da; }</style>`;
        }

        chunk.forEach(item => {
          const img = byId.get(String(item.id));
          if (!img) return;
          const opts = item.opts;
          const isFramed = opts.framed === 'yes';
          
          const itemPrintPrice = chunkUnitPricePrint;
          const itemFramePrice = isFramed ? chunkUnitPriceFrame : 0;
          const itemTotal = itemPrintPrice + itemFramePrice;
          
          totalActual += itemTotal;
          totalList += unitPriceForOne + (isFramed ? unitFramePrice : 0);

          const code = escHtml(titleAfterN(img, item.id));
          html += `
            <div class="ehden365-have-item" data-have-row-id="${item.id}">
              <div class="ehden365-have-item-thumb" style="position: relative; cursor: pointer; border-radius: 4px; overflow: hidden;" data-preview-id="${item.id}">
                <img src="${img.thumb}" alt="${code}" style="width: 100%; aspect-ratio: 3/2; object-fit: cover; display: block;" />
                <div style="position: absolute; inset: 0; background: rgba(0,0,0,.3); display: grid; place-items: center; opacity: 0; transition: opacity .2s;" onmouseenter="this.style.opacity=1" onmouseleave="this.style.opacity=0">
                  <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2"><path d="M21 7v6h-6"></path><path d="M21 13a9 9 0 1 0 2.4 6.2"></path></svg>
                </div>
              </div>
              <div class="ehden365-have-item-info">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                  <strong style="font-size: 11px; color: #fff;">${code}</strong>
                  <span style="font-size: 11px; font-weight: 700; color: #7ec3ff;">$${Math.round(itemTotal)}</span>
                </div>
                <div style="display: flex; gap: 4px; margin-bottom: 6px;">
                  <select class="ehden365-have-opt" data-opt="size" data-id="${item.id}" style="font-size: 9px; padding: 1px 3px; border-radius: 4px; background: rgba(0,0,0,.4); color: #fff; border: 1px solid rgba(255,255,255,.2);">
                    <option value="a4" ${opts.size === 'a4' ? 'selected' : ''}>25x35</option>
                    <option value="a3" ${opts.size === 'a3' ? 'selected' : ''}>35x50</option>
                    <option value="a2" ${opts.size === 'a2' ? 'selected' : ''}>50x70</option>
                  </select>
                  <select class="ehden365-have-opt" data-opt="framed" data-id="${item.id}" style="font-size: 9px; padding: 1px 3px; border-radius: 4px; background: rgba(0,0,0,.4); color: #fff; border: 1px solid rgba(255,255,255,.2);">
                    <option value="no" ${opts.framed === 'no' ? 'selected' : ''}>Print</option>
                    <option value="yes" ${opts.framed === 'yes' ? 'selected' : ''}>Framed</option>
                  </select>
                </div>
                <div style="display: flex; gap: 4px;">
                  <button type="button" class="ehden365-have-replace" data-id="${item.id}" style="font-size: 9px; padding: 1px 4px; border-radius: 4px; background: rgba(34, 197, 94, .2); color: #86efac; border: 1px solid rgba(34, 197, 94, .4); cursor: pointer;">Replace</button>
                  <button type="button" class="ehden365-have-drop" data-id="${item.id}" style="font-size: 9px; padding: 1px 4px; border-radius: 4px; background: rgba(239, 68, 68, .2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, .4); cursor: pointer;">Drop</button>
                </div>
              </div>
            </div>`;
        });

        if (chunkLen > 1) {
          html += `</div>`;
        }
      }
      html += `</div>`;
    });

    haveList.innerHTML = html;

    if (haveTotal) {
      const discount = Math.round(totalList - totalActual);
      haveTotal.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
          <span>Total: $${Math.round(totalActual)}</span>
          ${discount > 0 ? `<span style="font-size: 12px; color: #22c55e;">(You save $${discount})</span>` : ''}
        </div>
      `;
    }
    addHaveListListeners();
  }

  function addHaveListListeners() {
    if (!haveList) return;
    haveList.querySelectorAll('.ehden365-have-opt').forEach(sel => {
      sel.addEventListener('change', (e) => {
        const id = sel.getAttribute('data-id');
        const opt = sel.getAttribute('data-opt');
        if (!state.haveOptions[id]) state.haveOptions[id] = {};
        state.haveOptions[id][opt] = sel.value;
        renderHaveList();
      });
    });
    haveList.querySelectorAll('.ehden365-have-drop').forEach(btn => {
      btn.addEventListener('click', () => {
        updateSelection(btn.getAttribute('data-id'), false, true);
      });
    });
    haveList.querySelectorAll('.ehden365-have-replace').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const img = byId.get(id);
        if (!img) return;
        
        // Match the 'Decide' replacement logic
        state.pendingReplacement = { 
          id, 
          index: Array.from(state.shortlist).indexOf(id) 
        };
        
        closeModals();
        
        // Show guidance and hint where to look
        showToast(`Choose a replacement for ${titleAfterN(img, id)}`, openCherry);
        
        // Switch internal state so the next 'openModal' or UI sync targets 'decide'
        state.activeModal = 'decide'; 
        updateTopTabs();
      });
    });
    haveList.querySelectorAll('.ehden365-have-item-thumb').forEach(thumb => {
      thumb.addEventListener('click', () => {
        const id = thumb.getAttribute('data-preview-id');
        openModal('preview');
        openPreviewById(id);
      });
    });
  }

  function syncHaveState() {
    const n = state.shortlist.size;
    const nameVal = haveName ? haveName.value.trim() : '';
    const hasShortlist = n > 0;
    const hasName = nameVal.length > 0;

    if (haveCount) haveCount.textContent = `${n} selected`;
    if (haveSubmit) haveSubmit.disabled = !hasShortlist || !hasName;
    if (haveEmail) haveEmail.disabled = !hasShortlist || !hasName;

    renderHaveList();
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

  function openMonthsAssetPressPreview() {
    if (!monthsprintsImage || !thumbViewer || !thumbViewerImage) return;
    const token = ++thumbViewerLoadToken;
    const primary = String(monthsprintsImage.currentSrc || monthsprintsImage.getAttribute('src') || '');
    const fallback = String(monthsprintsImage.getAttribute('data-fallback') || '');
    state.currentThumbViewerId = '';
    thumbViewer.setAttribute('data-active-id', 'monthsprints-asset');
    thumbViewer.classList.add('quick-only');
    thumbViewerImage.onerror = () => {
      if (token !== thumbViewerLoadToken) return;
      thumbViewerImage.onerror = null;
      thumbViewerImage.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
    };
    thumbViewerImage.src = primary || fallback || '';
    thumbViewerImage.alt = String(monthsprintsImage.getAttribute('alt') || '12 Months clean asset');
    if (thumbViewerTitle) thumbViewerTitle.textContent = '';
    if (thumbViewerMeta) {
      thumbViewerMeta.textContent = '';
      thumbViewerMeta.hidden = true;
    }
    thumbViewer.hidden = false;
    void setThumbViewerProtectedSource(primary || fallback, fallback, token);
  }

  function clearDecidePressState() {
    if (decidePressTimer) clearTimeout(decidePressTimer);
    decidePressTimer = null;
    decidePressPointerId = null;
    decidePressActive = false;
  }

  function clearMonthsPressState() {
    if (monthsPressTimer) clearTimeout(monthsPressTimer);
    monthsPressTimer = null;
    monthsPressPointerId = null;
    monthsPressActive = false;
  }

  function releaseDecidePressPreview() {
    if (decidePressActive) {
      closeThumbViewer();
    }
    clearDecidePressState();
  }

  function releaseMonthsPressPreview() {
    if (monthsPressActive) {
      closeThumbViewer();
    }
    clearMonthsPressState();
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

    if (state.pendingReplacement) {
      const oldId = state.pendingReplacement.id;
      updateSelection(oldId, false, true); // remove and mark seen
      updateSelection(sid, true, false); // add in its place
      return;
    }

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
    renderMonthsEdition(activeMonthsEdition);
    updateTopTabs();

    syncUrl();
  }

  function resetScrollAndRender() {
    wallScroll.scrollTo({ top: 0, behavior: 'smooth' });
    render();
  }

  function closePanels() {
    [panelCherry, panelFormulas, panelContact, panelMonths].forEach(p => { if (p) p.classList.remove('open'); });
    [openCherry, openFormulas, openContact, openMonths].forEach(h => { if (h) h.setAttribute('aria-expanded', 'false'); });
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
    } else if (which === 'months') {
      if (panelMonths) panelMonths.classList.add('open');
      if (openMonths) openMonths.setAttribute('aria-expanded', 'true');
    }
  }

  function togglePanel(which) {
    let panel = null;
    if (which === 'cherrypick') panel = panelCherry;
    else if (which === 'formulas') panel = panelFormulas;
    else if (which === 'contact') panel = panelContact;
    else if (which === 'months') panel = panelMonths;
    if (!panel) return;
    if (panel.classList.contains('open')) {
      closePanels();
      return;
    }
    openPanel(which);
  }

  function updateTopTabs() {
    const active = state.activeModal || 'enjoy';
    document.querySelectorAll('.ehden365-top-tab').forEach(btn => {
      const name = btn.getAttribute('data-open-modal');
      btn.classList.toggle('is-active', name === active);
    });
  }

  function closeModals() {
    Object.values(modals).forEach(m => { if (m) m.hidden = true; });
    if (backdrop) backdrop.hidden = true;
    state.activeModal = 'enjoy';
    updateTopTabs();
  }

  function openModal(name) {
    closeThumbViewer();
    closePanels();
    
    // Hide other modals first without resetting activeModal yet
    Object.values(modals).forEach(m => { if (m) m.hidden = true; });

    if (name === 'enjoy') {
      state.activeModal = 'enjoy';
      updateTopTabs();
      if (backdrop) backdrop.hidden = true;
      return;
    }
    
    if (name === 'decide' || name === 'have') {
      syncShortlistFromCheckedTiles();
      updateModalLists();
      syncHaveState();
    }
    
    if (modals[name]) {
      modals[name].hidden = false;
      if (backdrop) backdrop.hidden = false;
      state.activeModal = name;
      updateTopTabs();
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

  if (openMonths) {
    openMonths.addEventListener('mouseenter', () => {
      cancelPanelClose();
      openPanel('months');
    });
    openMonths.addEventListener('mouseleave', schedulePanelClose);
    openMonths.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      cancelPanelClose();
      if (panelMonths && panelMonths.classList.contains('open')) {
        openModal('monthsprints');
        return;
      }
      openPanel('months');
    });
  }
  if (panelMonths) {
    panelMonths.addEventListener('mouseenter', cancelPanelClose);
    panelMonths.addEventListener('mouseleave', schedulePanelClose);
  }
  function openMonthsPrintsFromBadge(e, editionKey) {
    if (e) {
      e.preventDefault();
      e.stopPropagation();
    }
    cancelPanelClose();
    if (editionKey) {
      renderMonthsEdition(editionKey);
    }
    openModal('monthsprints');
  }
  if (monthsImage) {
    monthsImage.addEventListener('click', (e) => openMonthsPrintsFromBadge(e, 'edition12'));
  }
  document.querySelectorAll('[data-open-months-edition]').forEach(area => {
    area.addEventListener('click', (e) => {
      const key = area.getAttribute('data-open-months-edition');
      openMonthsPrintsFromBadge(e, key);
    });
  });
  if (monthsMediaWrap) {
    // Media wrap remains as fallback for general clicks
    monthsMediaWrap.addEventListener('click', (e) => {
      if (e.target.tagName === 'AREA') return;
      openMonthsPrintsFromBadge(e, 'edition12');
    });
  }

  if (entrySplashShell) {
    entrySplashShell.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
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

  monthsprintsEditionButtons.forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      renderMonthsEdition(btn.getAttribute('data-months-edition') || '');
    });
  });

  seasonModeButtons.forEach((btn) => {
    if (btn.classList.contains('ehden365-season-segment')) {
      btn.addEventListener('mouseenter', () => {
        if (seasonTooltip) {
          seasonTooltip.textContent = btn.getAttribute('data-season-label') || '';
        }
      });
      btn.addEventListener('mouseleave', () => {
        if (seasonTooltip) {
          seasonTooltip.textContent = '';
        }
      });
    }
    if (btn.classList.contains('ehden365-time-segment')) {
      btn.addEventListener('mouseenter', () => {
        if (timeTooltip) {
          timeTooltip.textContent = btn.getAttribute('data-time-label') || '';
        }
      });
      btn.addEventListener('mouseleave', () => {
        if (timeTooltip) {
          timeTooltip.textContent = '';
        }
      });
    }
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
  if (modals.monthsprints) {
    modals.monthsprints.addEventListener('click', (e) => {
      if (e.target === modals.monthsprints) closeModals();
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
    const monthsZoomBtn = e.target.closest('#ehden365-monthsprints-zoom');
    if (monthsZoomBtn) {
      e.preventDefault();
      e.stopPropagation();
      clearMonthsPressState();
      monthsPressPointerId = e.pointerId;
      monthsPressStartX = Number(e.clientX || 0);
      monthsPressStartY = Number(e.clientY || 0);
      monthsPressTimer = setTimeout(() => {
        monthsPressActive = true;
        openMonthsAssetPressPreview();
      }, TILE_DESKTOP_PREVIEW_MS);
      return;
    }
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
    if (monthsPressPointerId !== null && e.pointerId === monthsPressPointerId) {
      const dx = Math.abs(Number(e.clientX || 0) - monthsPressStartX);
      const dy = Math.abs(Number(e.clientY || 0) - monthsPressStartY);
      if (dx > TILE_PRESS_MOVE_TOL || dy > TILE_PRESS_MOVE_TOL) {
        releaseMonthsPressPreview();
      }
      return;
    }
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
    if (monthsPressPointerId !== null && e.pointerId === monthsPressPointerId) {
      releaseMonthsPressPreview();
      return;
    }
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
    if (monthsPressPointerId !== null && e.pointerId === monthsPressPointerId) {
      releaseMonthsPressPreview();
      return;
    }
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
    if (e.target.closest('#ehden365-monthsprints-zoom')) {
      e.preventDefault();
      e.stopPropagation();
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

  function generateOrderReference(method) {
    const now = new Date();
    const stamp = [
      now.getFullYear(),
      String(now.getMonth() + 1).padStart(2, '0'),
      String(now.getDate()).padStart(2, '0'),
      String(now.getHours()).padStart(2, '0'),
      String(now.getMinutes()).padStart(2, '0'),
      String(now.getSeconds()).padStart(2, '0'),
    ].join('');
    const suffix = Math.random().toString(36).slice(2, 6).toUpperCase();
    const channelCode = method === 'email' ? 'EM' : 'WA';
    return `EHD-${channelCode}-${stamp}-${suffix}`;
  }

  function trackOrderIntent(payload) {
    if (!orderIntakeEndpoint || !payload) return;
    const body = JSON.stringify(payload);
    if (!body) return;

    let queued = false;
    if (navigator.sendBeacon) {
      try {
        const blob = new Blob([body], { type: 'application/json; charset=UTF-8' });
        queued = navigator.sendBeacon(orderIntakeEndpoint, blob);
      } catch (_) {
        queued = false;
      }
    }
    if (queued) return;

    if (window.fetch) {
      fetch(orderIntakeEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        keepalive: true,
        body,
      }).catch(() => {});
    }
  }

  function buildOrderPayload(method) {
    const ids = Array.from(state.shortlist);
    if (!ids.length) return null;
    const name = haveName ? haveName.value.trim() : 'Guest';
    if (!name) {
      alert('Please enter your name');
      if (haveName) haveName.focus();
      return null;
    }

    const reference = generateOrderReference(method);

    const groups = {};
    ids.forEach(id => {
      const opts = state.haveOptions[id] || { size: 'a4', qty: 1, framed: 'no', frameColor: 'wood' };
      if (!groups[opts.size]) groups[opts.size] = [];
      groups[opts.size].push({ id, opts });
    });

    const sizeLabels = { a4: '25x35cm', a3: '35x50cm', a2: '50x70cm' };
    let itemsText = '';
    let grandTotalActual = 0;
    let grandTotalList = 0;
    const items = [];

    Object.keys(groups).sort().forEach(size => {
      const allItemsInSize = [];
      groups[size].forEach(item => {
        const q = parseInt(item.opts.qty, 10) || 1;
        for (let i = 0; i < q; i++) {
          allItemsInSize.push({ id: item.id, opts: item.opts });
        }
      });

      const unitPriceForOne = formulaPrice(size, 1, false);
      const unitFramePrice = formulaPrice(size, 1, true) - formulaPrice(size, 1, false);
      const bundlePrice4 = formulaPrice(size, 4, false);
      const bundleUnitPrice = bundlePrice4 / 4;

      itemsText += `--- SIZE: ${sizeLabels[size]} ---\n`;

      for (let i = 0; i < allItemsInSize.length; i += 4) {
        const chunk = allItemsInSize.slice(i, i + 4);
        const isFullBundle = chunk.length === 4;
        
        if (isFullBundle) itemsText += `[BUNDLE OF 4]\n`;

        chunk.forEach((item, index) => {
          const img = byId.get(String(item.id));
          if (!img) return;
          const opts = item.opts;
          const code = img.code || item.id;
          const suffix = titleAfterN(img, item.id);
          
          const itemPrintPrice = isFullBundle ? bundleUnitPrice : unitPriceForOne;
          const itemFramePrice = (opts.framed === 'yes') ? unitFramePrice : 0;
          const itemTotal = itemPrintPrice + itemFramePrice;
          
          grandTotalActual += itemTotal;
          grandTotalList += unitPriceForOne + (opts.framed === 'yes' ? unitFramePrice : 0);

          items.push({
            id: String(item.id),
            code: String(suffix),
            legacy_code: String(code),
            title: String(suffix),
            size,
            size_label: sizeLabels[size],
            framed: opts.framed === 'yes' ? 'yes' : 'no',
            frame_color: opts.frameColor || 'wood',
            bundle_size: chunk.length,
            bundle_index: Math.floor(i / 4) + 1,
            unit_print_price: Math.round(itemPrintPrice),
            unit_frame_price: Math.round(itemFramePrice),
            unit_total_price: Math.round(itemTotal),
          });

          itemsText += ` - ${suffix} (Price: $${Math.round(itemTotal)})${opts.framed === 'yes' ? ` [Framed: ${opts.frameColor}]` : ''}\n`;
        });
        if (isFullBundle) itemsText += `\n`;
      }
      itemsText += `\n`;
    });

    const discount = Math.round(grandTotalList - grandTotalActual);
    let summary = `Hi Ehden365, I would like to place an order:\n\nReference: ${reference}\nCustomer: ${name}\n\nItems:\n${itemsText}Grand Total: $${Math.round(grandTotalActual)}`;
    if (discount > 0) {
      summary += `\n(Total Savings: $${discount})`;
    }
    summary += `\n\nPayment: Cash on Delivery. Please confirm availability.`;
    summary += `\nPage: ${window.location.href}`;

    return {
      reference,
      channel: method,
      customer_name: name,
      source_url: window.location.href,
      summary,
      grand_total: Math.round(grandTotalActual),
      savings_total: discount > 0 ? discount : 0,
      items_count: items.length,
      items,
    };
  }

  function sendOrder(method) {
    const payload = buildOrderPayload(method);
    if (!payload) return;

    trackOrderIntent(payload);

    if (method === 'whatsapp') {
      const url = `https://wa.me/9613001011?text=${encodeURIComponent(payload.summary)}`;
      window.open(url, '_blank', 'noopener');
    } else if (method === 'email') {
      const subject = encodeURIComponent(`Order ${payload.reference} from ${payload.customer_name} - Ehden365`);
      const body = encodeURIComponent(payload.summary);
      window.location.href = `mailto:orders@ehden365.com?subject=${subject}&body=${body}`;
    }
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

  function initOnboarding() {
    console.log('[StratoChrono] initOnboarding START');
    const zoomSeen = localStorage.getItem('ehden365_onboarding_zoom_seen');
    const zoomDock = document.getElementById('ehden365-zoom-dock');
    console.log('[StratoChrono] zoomSeen:', zoomSeen, 'zoomDock:', !!zoomDock);
    if (!zoomSeen && zoomDock) {
      const startZoomPulse = () => {
        console.log('[StratoChrono] Starting zoom pulse');
        zoomDock.classList.add('onboarding-pulse');
        showToast('Adjust image size to dive deeper.', zoomDock);
        wallScroll.removeEventListener('scroll', startZoomPulse);
      };
      wallScroll.addEventListener('scroll', startZoomPulse, { passive: true });

      const clearZoomOnboarding = () => {
        zoomDock.classList.remove('onboarding-pulse');
        localStorage.setItem('ehden365_onboarding_zoom_seen', '1');
        zoomDock.removeEventListener('click', clearZoomOnboarding);
      };
      zoomDock.addEventListener('click', clearZoomOnboarding);
    }

    const sideSeen = localStorage.getItem('ehden365_onboarding_side_seen');
    console.log('[StratoChrono] sideSeen:', sideSeen);
    if (!sideSeen) {
      setTimeout(() => {
        if (localStorage.getItem('ehden365_onboarding_side_seen')) return;
        console.log('[StratoChrono] Starting side nudge');
        const leftHandle = document.getElementById('ehden365-open-cherrypick');
        const rightHandles = document.querySelectorAll('.ehden365-side-handle.right');
        if (leftHandle) leftHandle.classList.add('onboarding-nudge-left');
        rightHandles.forEach(h => h.classList.add('onboarding-nudge-right'));

        const clearSideOnboarding = () => {
          console.log('[StratoChrono] Clearing side onboarding');
          if (leftHandle) leftHandle.classList.remove('onboarding-nudge-left');
          rightHandles.forEach(h => h.classList.remove('onboarding-nudge-right'));
          localStorage.setItem('ehden365_onboarding_side_seen', '1');
          [openCherry, openFormulas, openContact, panelCherry, panelFormulas, panelContact].forEach(el => {
            if (el) el.removeEventListener('mouseenter', clearSideOnboarding);
          });
        };
        // Clear if any panel is hovered or opened
        [openCherry, openFormulas, openContact, panelCherry, panelFormulas, panelContact].forEach(el => {
          if (el) el.addEventListener('mouseenter', clearSideOnboarding, { once: true });
        });
      }, 5000);
    }
  }

  if (haveName) haveName.addEventListener('input', syncHaveState);
  if (haveSubmit) haveSubmit.addEventListener('click', () => sendOrder('whatsapp'));
  if (haveEmail) haveEmail.addEventListener('click', () => sendOrder('email'));

  console.log('[StratoChrono] CANARY v3 LOADED');
  if (window.location.search.includes('reset=1')) {
    console.log('[StratoChrono] RESET TRIGGERED');
    localStorage.removeItem('ehden365_onboarding_zoom_seen');
    localStorage.removeItem('ehden365_onboarding_side_seen');
    const key = `ehden365_wall_splash_seen_v${splashVersion}`;
    localStorage.removeItem(key);
    window.location.href = window.location.pathname;
  }

  applyLayout();
  render();
  if (typeof imageMapResize === 'function') {
    imageMapResize();
  }
  if (shouldShowEntrySplash()) {
    openEntrySplash();
  } else {
    initOnboarding();
  }
})();
