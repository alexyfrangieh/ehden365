# Ehden365 Animation Studio Replication Guide

This document explains exactly how the current animation works and how to rebuild it from scratch.

It covers:

- Frame asset conventions
- Layering model
- Cropping/window masking
- Transition styling
- Playback/state logic
- Signature handoff and loop restart
- WordPress integration and cache hardening
- Full implementation blueprint

Current loop design in plain language:

1. Start with January as base.
2. Reveal February through December as progressively trimmed left-side overlays.
3. Force December to fill full width.
4. Fade in signature and hold.
5. Fade signature out, fade January in on top.
6. Restart sequence from January without duplicating/reloading January unnecessarily.

---

## 1. System Overview

The animation is a single-stack compositing system:

- One base image (`01jan.jpg`) always present.
- N-1 overlay images (`02feb.jpg`..`12dec.jpg`) absolutely positioned on top of the base.
- One January fade layer used only at loop handoff.
- One signature layer shown between December completion and January restart.

All visual progression is produced by:

- toggling `opacity` via `is-visible` class
- changing `clip-path` left inset per overlay
- timed `setTimeout` scheduling

There is no canvas and no video; this is pure DOM + CSS transitions.

---

## 2. Asset Contract

Expected frame files (in order):

- `01jan.jpg`
- `02feb.jpg`
- `03mar.jpg`
- `04apr.jpg`
- `05may.jpg`
- `06jun.jpg`
- `07jul.jpg`
- `08aug.jpg`
- `09sep.jpg`
- `10oct.jpg`
- `11nov.jpg`
- `12dec.jpg`

Signature files (first existing file is used):

- `border signature.jpg`
- fallback: `signature.jpg`

Recommended storage path:

- `wp-content/uploads/ehden365-timeslice/`

Important details:

- URLs are versioned with `?v=filemtime` to break stale caches.
- Missing frame files are skipped.
- Sequence order is driven by filename array, not filesystem order.

---

## 3. Layering and Z-Index Model

DOM stack inside one relative container:

1. Base image (`#ehden365-animation-image`) at bottom.
2. Overlay images (`.ehden365-overlay-image`) with increasing `z-index`.
3. Signature layer (`#ehden365-signature-layer`) at high z (`95`).
4. January fade layer (`#ehden365-jan-fade-layer`) topmost (`100`).

Why this works:

- Overlays build monthly accumulation without replacing base.
- Signature can appear above completed December state.
- January fade can cleanly reset composition before restarting.

---

## 4. Trim Math (The Month Band Geometry)

Each overlay has a left trim (`clip-path: inset(0 0 0 X%)`):

- February is fixed at `9%`.
- Remaining months: `round((overlayIndex * 100) / frameCount)`, clamped to `0..99`.

Where:

- `overlayIndex = 1` for February, `2` for March, etc.
- `frameCount = total number of loaded month frames`

This creates progressive monthly “bands” from left to right.

December full-width step:

- At the transition phase, December overlay trim is explicitly forced to `0`.

---

## 5. Viewing Window Crop (Mask Without Stretch)

Crop is implemented as viewport masking, not image scaling:

- CSS custom props on section:
  - `--ehden365-crop-top-pct`
  - `--ehden365-crop-bottom-pct`
- JS computes visible height from actual rendered image height.
- JS sets:
  - viewport height = visible pixel height
  - stack translateY = negative top crop pixels

Formula:

- `visiblePct = 100 - topPct - bottomPct`
- `topPx = baseHeight * (topPct / 100)`
- `visiblePx = baseHeight * (visiblePct / 100)`

Result:

- “window crop” with original image proportions preserved.
- no stretch distortion.

---

## 6. Transition Style System

A data attribute controls transition profile:

- `data-transition-mode="fade|blur|develop|film|flash"`

Each mode sets CSS variables:

- fade duration/easing
- filter duration/easing
- hidden/visible filter states

Overlay transitions use:

- `opacity`
- `filter`
- `clip-path`

`flash` mode also adds keyframe animation for pop behavior.

---

## 7. Runtime Timing Constants (Current)

Core JS constants:

- `LAYER_DELAY_MS = 2500`
- `LAYER_FADE_MS = 900`
- `HOLD_COMPLETE_MS = 0`
- `SIGNATURE_FADE_MS = 1800`
- `SIGNATURE_HOLD_MS = 5000`
- `LOOP_RESTART_DELAY_MS = 1200`
- `JAN_FADE_SETTLE_MS = 900`

Interpretation:

- Overlays appear every 2.5s.
- When December build completes, signature starts immediately.
- Signature phase duration = fade-in budget + hold.
- Then signature fades out, January fades in, and restart waits briefly for visual settle.

---

## 8. Preload Strategy

The animation avoids flashing unloaded overlays:

1. Overlays are created with `data-src`, not immediate `src`.
2. `ensureLayerSource()` sets `src` only when needed.
3. Preload runs sequentially from frame index 1 upward.
4. Reveal waits for layer load completion if needed.

Key guard:

- A layer is only shown when active cycle is still valid (`index === 0`).

---

## 9. Playback State Model

Current playback is intentionally locked to one composition cycle (`index = 0` during play):

- `start()` sets `index = 0`, renders, then runs a 1-second interval that keeps index at 0.
- Manual `Prev/Next` and scrub slider can move index, but play loop snaps back to January cycle behavior.

This design is deliberate to keep the curated Jan-based buildup.

---

## 10. Core Sequence Logic

### `scheduleFirstOverlays()`

1. Clears existing timers/layers.
2. Starts preload.
3. Schedules each overlay reveal:
   - delay = `LAYER_DELAY_MS * (layerIndex + 1)`
4. After last overlay delay + `HOLD_COMPLETE_MS`, calls handoff.

### `runDecemberTakeoverSequence()`

1. Force December trim to `0` (full viewport).
2. Show signature layer.
3. Wait `SIGNATURE_FADE_MS + SIGNATURE_HOLD_MS`.
4. Hide signature.
5. Show January fade layer.
6. After settle budget, call `render()` (restarts Jan cycle).

### `render()`

1. Sets frame label/slider.
2. Avoids redundant base image reassignment:
   - only set `image.src` if URL changed.
3. If `index === 0`, schedules the sequence.
4. Else hides overlays.
5. Reapplies crop when image dimensions are available.

This `src` guard is what prevents obvious Jan duplication flicker at loop restart.

---

## 11. Rebuild Blueprint (From Scratch)

If you are coding this fresh (non-WordPress), use this plan.

### Step 1: HTML Skeleton

- Outer section (root) with custom crop variables.
- Stage > viewport > stack.
- Base image.
- Overlay images (absolute positioned, opacity 0).
- Optional signature image.
- January fade layer.
- Controls (play/prev/next, transition mode selector, replay, slider, label).

### Step 2: CSS

Required rules:

- `stack` is `position: relative`.
- overlays/signature/jan fade are `position: absolute; top:0; left:0`.
- overlays default hidden (`opacity:0`), visible state class toggles to `1`.
- transition uses CSS variables for mode presets.
- viewport is `overflow: hidden`.
- all stack images `width:100%; height:auto; display:block`.

### Step 3: Build Overlay Metadata

For each non-January frame:

- assign `data-overlay-index`
- assign `data-trim-left`
- assign `data-src`
- assign initial style `clip-path: inset(0 0 0 X%)`

### Step 4: JS State and Constants

Create:

- references to all DOM nodes
- `overlayLayers` array
- timing constants
- `overlayTimers` list for cancellation

### Step 5: Utility Functions

Implement:

- `applyViewportCrop()`
- `ensureLayerSource(frameIndex)`
- `startPreloadSequence()`
- `revealLayerWhenReady(layer, frameIndex)`
- `setLayerTrimLeft(layer, value)`
- `clearOverlayTimers()`
- `hideOverlays()`

### Step 6: Sequence Scheduler

Implement:

- `scheduleFirstOverlays()`
- `runDecemberTakeoverSequence()`
- `render()`
- `start()/stop()`

Use timeout cancellation aggressively to avoid race conditions when replaying.

### Step 7: Wire Controls

- Play toggles interval-lock to cycle.
- Prev/Next/scrub call `render()`.
- Transition select updates `data-transition-mode` and re-renders.
- Replay button resets `index=0` and re-renders.

---

## 12. Minimal Pseudocode

```text
onRender():
  if baseSrc changed -> set base image
  update label + slider
  if index == 0:
    clear timers/layers
    preload overlays
    for each overlay i:
      schedule reveal at i * LAYER_DELAY
    schedule decTakeover after lastReveal + HOLD_COMPLETE
  else:
    hide overlays

decTakeover():
  decLayer.trimLeft = 0
  show signature
  wait SIGNATURE_FADE + SIGNATURE_HOLD
  hide signature
  show janFadeLayer
  wait LOOP_RESTART_DELAY + JAN settle
  render()  # starts next cycle
```

---

## 13. WordPress-Specific Integration Pattern

Current implementation uses an MU plugin.

Recommended structure:

1. Shortcode renderer outputs HTML/CSS/JS inline.
2. PHP gathers existing assets and adds filemtime versioning.
3. Hook `template_redirect` for animation page:
   - set `DONOTCACHEPAGE`
   - call `nocache_headers()`
   - explicit no-store headers
4. Filter `wp_headers` as secondary cache defense.

Why both:

- some hosts/plugins ignore one layer of cache directives.

---

## 14. Cache Hardening Checklist

Use all of these:

- query-string versioning on assets (`?v=filemtime`)
- no-cache headers on animation page
- page cache bypass constant (`DONOTCACHEPAGE`)
- cache-busted browser URLs while testing (`?cb=timestamp`)

---

## 15. Common Failure Modes and Fixes

### 1) Jan appears duplicated/flickers at restart

Cause:

- base image re-assigned to same URL during fade handoff.

Fix:

- only assign `image.src` when URL actually changes.

### 2) Overlays pop before loading

Cause:

- reveal before `src` loaded.

Fix:

- lazy source assignment + reveal-on-load guard.

### 3) Crop drifts on resize

Cause:

- crop math not recomputed on image/viewport size change.

Fix:

- recalc on image load and window resize.

### 4) Signature never appears

Cause:

- signature file missing or wrong name.

Fix:

- support ordered fallback names and log chosen file in dev.

---

## 16. Parameter Tuning Guide

For faster overall rhythm:

- reduce `LAYER_DELAY_MS`.

For smoother transitions:

- increase `LAYER_FADE_MS`.

For stronger signature beat:

- increase `SIGNATURE_FADE_MS` and/or `SIGNATURE_HOLD_MS`.

For tighter restart:

- lower `LOOP_RESTART_DELAY_MS` and `JAN_FADE_SETTLE_MS`.

For different crop window:

- change `--ehden365-crop-top-pct` and `--ehden365-crop-bottom-pct`.

---

## 17. Replication Acceptance Tests

A rebuild is functionally equivalent if all checks pass:

- January base is visible at start.
- February appears at ~2.5s with left trim near 9%.
- Remaining overlays appear every ~2.5s in order through December.
- December can fill full width at handoff.
- Signature fades in after December completion and holds.
- Signature fades out; January fades in.
- Sequence restarts from January with no obvious Jan duplication flicker.
- Changing transition mode affects visual character but not sequence order.
- Crop remains stable on resize.

---

## 18. Suggested Enhancements (Optional)

- Expose all timings as URL params for live tuning.
- Add playhead timeline UI with phase labels.
- Add “safe mode” for low-power devices (disable filters).
- Persist chosen transition mode to localStorage.
- Add ARIA live announcements for current month/frame.

---

## 19. Quick Start Checklist

- Place month frames in order with exact names.
- Place `border signature.jpg` (or `signature.jpg`) in same folder.
- Build stack DOM with base + overlays + signature + jan fade.
- Implement trim math + overlay reveal scheduler.
- Implement signature handoff sequence.
- Implement crop math.
- Add cache busting and no-cache headers.
- Verify against acceptance tests.

---

This is enough detail for another engineer to reproduce the behavior from zero without access to the original file.

