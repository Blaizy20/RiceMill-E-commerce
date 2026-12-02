/* Home Page Controller: Offerings, Apple-Style Scroll-Scrubbed Journey of a Grain & Redirect Visuals */
(function (global) {
  const FRAME_TOTAL = 200;       // 200 crisp WebP frames across Stages 1-4 (50 frames per stage)
  const HERO_FRAME_COUNT = 50;   // Frames 1..50 (golden morning dew panicles rising over sunrise paddy)
  const SCRUB_STAGES = 4;        // Stages 0..3 driven by the 200-frame canvas sequence
  const FRAME_LERP = 0.16;

  let currentStageIndex = 0;
  let isHomeMounted = false;
  let rafId = null;

  // Shared progressive frame cache across hero & journey
  const frameCache = new Array(FRAME_TOTAL);
  const frameRequested = new Array(FRAME_TOTAL);
  let preloaderStarted = false;

  // Hero scroll-scrub state
  let heroCanvas = null;
  let heroCtx = null;
  let heroTargetFrame = 0;
  let heroCurrentFrame = 0;
  let heroLastDrawn = -1;

  // Journey scroll-scrub state
  let journeyCanvas = null;
  let journeyCtx = null;
  let journeyTargetFrame = 0;
  let journeyCurrentFrame = 0;
  let journeyLastDrawn = -1;
  let journeyShowingCanvas = false;
  let journeyProgress = 0;

  function pad3(n) {
    const s = String(n);
    return s.length === 1 ? "00" + s : (s.length === 2 ? "0" + s : s);
  }

  function frameUrl(zeroIdx) {
    return "media/journey-frames/frame-" + pad3(zeroIdx + 1) + ".webp";
  }

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  function getStages() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.stages) || [];
  }

  function loadFrame(idx, onReady) {
    if (idx < 0 || idx >= FRAME_TOTAL) return;
    if (frameCache[idx] && frameCache[idx].complete && frameCache[idx].naturalWidth > 0) {
      if (onReady) onReady(idx);
      return;
    }
    if (frameRequested[idx]) return;
    frameRequested[idx] = true;

    const img = new Image();
    img.decoding = "async";
    img.onload = function () {
      frameCache[idx] = img;
      if (onReady) onReady(idx);
    };
    img.onerror = function () {
      frameRequested[idx] = false;
    };
    img.src = frameUrl(idx);
  }

  function findNearestLoaded(targetIdx, minIdx, maxIdx) {
    const lo = Math.max(0, minIdx || 0);
    const hi = Math.min(FRAME_TOTAL - 1, maxIdx !== undefined ? maxIdx : FRAME_TOTAL - 1);
    const t = Math.round(global.clamp(targetIdx, lo, hi));
    if (frameCache[t] && frameCache[t].complete && frameCache[t].naturalWidth > 0) return t;
    for (let d = 1; d <= (hi - lo); d++) {
      if (t - d >= lo && frameCache[t - d] && frameCache[t - d].complete && frameCache[t - d].naturalWidth > 0) return t - d;
      if (t + d <= hi && frameCache[t + d] && frameCache[t + d].complete && frameCache[t + d].naturalWidth > 0) return t + d;
    }
    return -1;
  }

  function drawCover(ctx, canvas, img) {
    if (!ctx || !canvas || !img || !img.naturalWidth) return;
    const cw = canvas.width;
    const ch = canvas.height;
    const iw = img.naturalWidth;
    const ih = img.naturalHeight;
    const scale = Math.max(cw / iw, ch / ih);
    const dw = iw * scale;
    const dh = ih * scale;
    const dx = (cw - dw) * 0.5;
    const dy = (ch - dh) * 0.5;
    ctx.drawImage(img, dx, dy, dw, dh);
  }

  function startProgressivePreload() {
    if (preloaderStarted) return;
    preloaderStarted = true;

    // 1. Load hero first frame + anchor keyframes across all 4 stages immediately
    const priorityQueue = [0, 24, 49, 54, 74, 99, 104, 124, 149, 159, 179, 199];
    for (let step = 4; step < FRAME_TOTAL; step += 5) {
      if (priorityQueue.indexOf(step) === -1) priorityQueue.push(step);
    }
    // 2. Then fill all remaining intermediate frames in order
    for (let i = 0; i < FRAME_TOTAL; i++) {
      if (priorityQueue.indexOf(i) === -1) priorityQueue.push(i);
    }

    let cursor = 0;
    const CONCURRENCY = 6;
    let active = 0;

    function pump() {
      if (!isHomeMounted) {
        preloaderStarted = false;
        return;
      }
      while (active < CONCURRENCY && cursor < priorityQueue.length) {
        const idx = priorityQueue[cursor++];
        if (frameCache[idx] && frameCache[idx].complete) continue;
        if (frameRequested[idx]) continue;
        frameRequested[idx] = true;
        active += 1;
        const img = new Image();
        img.decoding = "async";
        img.onload = function () {
          frameCache[idx] = img;
          active -= 1;
          if (idx === Math.round(heroCurrentFrame) && heroCanvas) {
            heroLastDrawn = -1;
          }
          if (idx === Math.round(journeyCurrentFrame) && journeyCanvas) {
            journeyLastDrawn = -1;
          }
          pump();
        };
        img.onerror = function () {
          frameRequested[idx] = false;
          active -= 1;
          pump();
        };
        img.src = frameUrl(idx);
      }
    }

    pump();
  }

  function createScrubStageElement(initialFrameIdx, ariaLabel) {
    const slot = document.createElement("div");
    slot.className = "visual-slot visual-ratio-16x9 scrub-stage-slot";

    const poster = document.createElement("img");
    poster.className = "real-media-el scrub-poster-fallback";
    poster.src = initialFrameIdx === 0 ? "media/hero-poster.webp" : frameUrl(initialFrameIdx);
    poster.alt = ariaLabel || "Rice grain journey stage";
    poster.loading = "eager";
    poster.decoding = "async";
    slot.appendChild(poster);

    const canvas = document.createElement("canvas");
    canvas.className = "scrub-canvas";
    canvas.width = 960;
    canvas.height = 540;
    canvas.setAttribute("role", "img");
    canvas.setAttribute("aria-label", ariaLabel || "Scroll-driven rice grain visual");
    slot.appendChild(canvas);

    return { slot: slot, canvas: canvas, ctx: canvas.getContext("2d") };
  }

  function renderHomeVisuals() {
    const heroSlot = document.getElementById("home-hero-visual-slot");
    if (heroSlot) {
      heroSlot.innerHTML = "";
      const built = createScrubStageElement(0, "Golden-hour sunrise over rice paddies");
      heroCanvas = built.canvas;
      heroCtx = built.ctx;
      heroLastDrawn = -1;
      heroCurrentFrame = isReducedMotion() ? 25 : 0;
      heroTargetFrame = heroCurrentFrame;
      heroSlot.appendChild(built.slot);

      loadFrame(0, function () {
        if (heroCtx && heroCanvas && frameCache[0]) {
          drawCover(heroCtx, heroCanvas, frameCache[0]);
          heroLastDrawn = 0;
        }
      });
    }

    const sackSlots = document.querySelectorAll("[data-home-sack-variety]");
    for (let i = 0; i < sackSlots.length; i++) {
      const slot = sackSlots[i];
      const varietyId = slot.getAttribute("data-home-sack-variety");
      const varietyName = slot.getAttribute("data-home-sack-name") || varietyId;
      slot.innerHTML = "";
      slot.appendChild(global.makeVisual("sack", {
        variety: varietyId,
        sizeKg: 5,
        ratio: "4x3",
        mediaKey: "sack-" + varietyId,
        label: varietyName + " sack"
      }));
    }

    const bowlSlot = document.getElementById("home-redirect-bowl-slot");
    if (bowlSlot) {
      bowlSlot.innerHTML = "";
      bowlSlot.appendChild(global.makeVisual("cooked", {
        texture: "Fluffy",
        ratio: "4x3",
        mediaKey: "cooked-Fluffy"
      }));
    }

    const redirectSackSlot = document.getElementById("home-redirect-sack-slot");
    if (redirectSackSlot) {
      redirectSackSlot.innerHTML = "";
      redirectSackSlot.appendChild(global.makeVisual("sack", {
        variety: "super_sinandomeng",
        sizeKg: 25,
        ratio: "4x3",
        mediaKey: "sack-super_sinandomeng"
      }));
    }
  }

  function scrollToJourney() {
    const wrap = document.getElementById("journey-wrapper");
    if (wrap) wrap.scrollIntoView({ behavior: "smooth" });
  }

  function renderJourneyDots() {
    const row = document.getElementById("journey-dots-row");
    const stages = getStages();
    if (!row || !stages.length) return;
    let html = "";
    for (let i = 0; i < stages.length; i++) {
      html +=
        '<button type="button" class="stage-dot-btn' + (i === 0 ? ' active' : '') + '"' + (i === 0 ? ' aria-current="step"' : '') + ' onclick="playClick(); goToStage(' + i + ')" aria-label="Go to Stage ' + (i + 1) + ': ' + stages[i].title + '">' +
          (i + 1) +
        '</button>';
    }
    row.innerHTML = html;
  }

  function mountJourneyCanvas(initialIdx) {
    const holder = document.getElementById("journey-visual-holder");
    if (!holder) return;
    holder.innerHTML = "";
    const built = createScrubStageElement(initialIdx, "Journey of a Grain scroll animation");
    journeyCanvas = built.canvas;
    journeyCtx = built.ctx;
    journeyLastDrawn = -1;
    journeyShowingCanvas = true;
    holder.appendChild(built.slot);

    const nearest = findNearestLoaded(initialIdx, 0, FRAME_TOTAL - 1);
    if (nearest >= 0) {
      drawCover(journeyCtx, journeyCanvas, frameCache[nearest]);
      journeyLastDrawn = nearest;
    } else {
      loadFrame(initialIdx, function () {
        if (journeyShowingCanvas && journeyCtx && journeyCanvas && frameCache[initialIdx]) {
          drawCover(journeyCtx, journeyCanvas, frameCache[initialIdx]);
          journeyLastDrawn = initialIdx;
        }
      });
    }
  }

  function setStage(index) {
    const stages = getStages();
    if (!stages.length) return;

    const clampedIdx = global.clamp(index, 0, stages.length - 1);
    currentStageIndex = clampedIdx;
    const stage = stages[clampedIdx];

    const counterEl = document.getElementById("journey-stage-counter");
    const titleEl = document.getElementById("journey-stage-title");
    const captionEl = document.getElementById("journey-stage-caption");
    const holder = document.getElementById("journey-visual-holder");
    const sticky = document.getElementById("journey-sticky");
    const infoPanel = document.querySelector(".journey-info-panel");

    if (counterEl) counterEl.textContent = "Stage " + (clampedIdx + 1) + " of " + stages.length;
    if (titleEl) titleEl.textContent = stage.title;
    if (captionEl) captionEl.textContent = stage.caption;

    if (infoPanel) {
      infoPanel.classList.remove("stage-copy-swap");
      void infoPanel.offsetWidth;
      infoPanel.classList.add("stage-copy-swap");
    }

    if (holder) {
      if (clampedIdx < SCRUB_STAGES) {
        const stageMidFrame = Math.min(FRAME_TOTAL - 1, clampedIdx * 50 + 12);
        if (!journeyShowingCanvas || !journeyCanvas || !holder.contains(journeyCanvas)) {
          mountJourneyCanvas(Math.round(journeyCurrentFrame || stageMidFrame));
        }
      } else {
        journeyShowingCanvas = false;
        journeyCanvas = null;
        journeyCtx = null;
        journeyLastDrawn = -1;
        holder.innerHTML = "";

        const vis = global.makeVisual("stage", {
          stageIndex: clampedIdx,
          ratio: "16x9",
          mediaKey: "stage-" + clampedIdx,
          label: stage.title,
          eager: true
        });
        vis.classList.add("journey-static-stage");
        holder.appendChild(vis);
      }
    }

    if (sticky) {
      const isDark = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches;
      const stageColor = isDark ? (stage.bgDark || "#19211b") : stage.bg;
      sticky.style.setProperty("--stage-bg", stageColor);
    }

    const dots = document.querySelectorAll("#journey-dots-row .stage-dot-btn");
    for (let i = 0; i < dots.length; i++) {
      const isCurrent = i === clampedIdx;
      dots[i].classList.toggle("active", isCurrent);
      if (isCurrent) dots[i].setAttribute("aria-current", "step");
      else dots[i].removeAttribute("aria-current");
    }
  }

  function updateProgressBar(pct) {
    const clamped = global.clamp(pct, 0, 100);
    const fill = document.getElementById("journey-progress-fill");
    const marker = document.getElementById("journey-grain-marker");
    if (fill) fill.style.width = clamped.toFixed(2) + "%";
    if (marker) marker.style.left = clamped.toFixed(2) + "%";
  }

  function goToStage(i) {
    const stages = getStages();
    const targetIdx = global.clamp(i, 0, stages.length - 1);
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const wrapperTop = wrapper.getBoundingClientRect().top + window.scrollY;
    const scrollable = wrapper.offsetHeight - window.innerHeight;
    const targetScroll = wrapperTop + ((targetIdx + 0.15) / stages.length) * scrollable;
    window.scrollTo({ top: targetScroll, behavior: "smooth" });
    if (targetIdx < SCRUB_STAGES) {
      journeyTargetFrame = Math.min(FRAME_TOTAL - 1, targetIdx * 50 + 8);
    }
    if (targetIdx !== currentStageIndex) {
      setStage(targetIdx);
    }
    updateProgressBar((targetIdx / (stages.length - 1)) * 100);
  }

  function stepStage(delta) {
    goToStage(currentStageIndex + delta);
  }

  function goToShopWithSound(e, href) {
    if (e) e.preventDefault();
    const target = href || "shop.php";
    if (typeof global.navigateTo === "function") {
      global.navigateTo(target);
    } else {
      window.location.href = target;
    }
  }

  function computeScrollTargets() {
    if (!isHomeMounted) return;
    const reduced = isReducedMotion();

    // 1. Hero scroll-driven scrub (frames 0..49 as the visitor scrolls past the hero)
    const heroWrap = document.querySelector(".hero-wrap");
    if (heroWrap && heroCanvas) {
      const hRect = heroWrap.getBoundingClientRect();
      const travel = Math.max(1, hRect.height + 120);
      const hp = global.clamp((80 - hRect.top) / travel, 0, 1);
      heroTargetFrame = reduced ? 25 : hp * (HERO_FRAME_COUNT - 1);
    }

    // 2. Journey of a Grain continuous scroll timeline across all 8 stages
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const rect = wrapper.getBoundingClientRect();
    const denom = rect.height - window.innerHeight;
    if (denom <= 0) return;

    const progress = global.clamp((-rect.top) / denom, 0, 1);
    journeyProgress = progress;

    const stages = getStages();
    const stageCount = stages.length || 8;
    const stageFloat = progress * stageCount;
    const stageIdx = Math.min(stageCount - 1, Math.floor(stageFloat));

    if (stageIdx !== currentStageIndex) {
      setStage(stageIdx);
    }

    updateProgressBar(progress * 100);

    // Map first 4 stages (progress 0..0.5) cleanly onto frames 0..199
    if (stageIdx < SCRUB_STAGES) {
      const scrubNorm = global.clamp(progress / (SCRUB_STAGES / stageCount), 0, 1);
      journeyTargetFrame = reduced
        ? Math.min(FRAME_TOTAL - 1, stageIdx * 50 + 20)
        : scrubNorm * (FRAME_TOTAL - 1);
      // Prioritize loading frames right around the playhead
      const center = Math.round(journeyTargetFrame);
      loadFrame(center);
      loadFrame(center + 1);
      loadFrame(center - 1);
    } else if (!reduced) {
      // Subtle scroll-linked parallax scale for non-canvas stages (e.g., Packaging warehouse wall)
      const staticImg = document.querySelector("#journey-visual-holder .journey-static-stage .real-media-el");
      if (staticImg) {
        const localP = global.clamp(stageFloat - stageIdx, 0, 1);
        const sc = 1 + localP * 0.08;
        staticImg.style.transform = "scale(" + sc.toFixed(4) + ")";
      }
    }
  }

  function tickPlayhead() {
    if (!isHomeMounted) {
      rafId = null;
      return;
    }

    const rate = isReducedMotion() ? 1 : FRAME_LERP;

    // Smooth hero playhead
    if (heroCanvas && heroCtx) {
      heroCurrentFrame += (heroTargetFrame - heroCurrentFrame) * rate;
      if (Math.abs(heroTargetFrame - heroCurrentFrame) < 0.05) {
        heroCurrentFrame = heroTargetFrame;
      }
      const idx = findNearestLoaded(heroCurrentFrame, 0, HERO_FRAME_COUNT - 1);
      if (idx >= 0 && idx !== heroLastDrawn) {
        drawCover(heroCtx, heroCanvas, frameCache[idx]);
        heroLastDrawn = idx;
      }
    }

    // Smooth journey playhead
    if (journeyShowingCanvas && journeyCanvas && journeyCtx) {
      journeyCurrentFrame += (journeyTargetFrame - journeyCurrentFrame) * rate;
      if (Math.abs(journeyTargetFrame - journeyCurrentFrame) < 0.05) {
        journeyCurrentFrame = journeyTargetFrame;
      }
      const idx = findNearestLoaded(journeyCurrentFrame, 0, FRAME_TOTAL - 1);
      if (idx >= 0 && idx !== journeyLastDrawn) {
        drawCover(journeyCtx, journeyCanvas, frameCache[idx]);
        journeyLastDrawn = idx;
      }
    }

    rafId = requestAnimationFrame(tickPlayhead);
  }

  function onScroll() {
    if (!isHomeMounted) return;
    computeScrollTargets();
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", onScroll, { passive: true });

  function mountHome() {
    isHomeMounted = true;
    currentStageIndex = 0;
    journeyShowingCanvas = false;
    journeyTargetFrame = 0;
    journeyCurrentFrame = 0;
    journeyLastDrawn = -1;
    heroTargetFrame = 0;
    heroCurrentFrame = 0;
    heroLastDrawn = -1;

    renderHomeVisuals();
    renderJourneyDots();
    setStage(0);
    computeScrollTargets();

    // Defer full frame preload slightly so HTML, fonts, and sack cards finish first
    setTimeout(startProgressivePreload, 120);

    if (rafId) cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(tickPlayhead);
  }

  function unmountHome() {
    isHomeMounted = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    heroCanvas = null;
    heroCtx = null;
    journeyCanvas = null;
    journeyCtx = null;
    journeyShowingCanvas = false;
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.home = { mount: mountHome, unmount: unmountHome };

  global.scrollToJourney = scrollToJourney;
  global.goToStage = goToStage;
  global.stepStage = stepStage;
  global.goToShopWithSound = goToShopWithSound;
})(window);
