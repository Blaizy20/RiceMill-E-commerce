/* Home Page Controller: Hybrid Autoplay + Scroll-Scrubbed Canvas Sequence & Frame-Synced Audio */
(function (global) {
  const FRAME_TOTAL = 500;
  const STAGE_MEDIA = {
    0: { start: 0, count: 100, audio: "media/journey-audio/stage-0.wav", duration: 9.9 },   // Stage 1: Field
    1: { start: 100, count: 100, audio: "media/journey-audio/stage-1.wav", duration: 9.9 }, // Stage 2: Harvest
    2: { start: 200, count: 100, audio: "media/journey-audio/stage-2.wav", duration: 9.9 }, // Stage 3: Drying
    3: { start: 300, count: 100, audio: "media/journey-audio/stage-3.wav", duration: 9.9 }, // Stage 4: Pre-cleaning
    6: { start: 400, count: 100, audio: "media/journey-audio/stage-6.wav", duration: 9.2 }  // Stage 7: Packaging
  };

  const HERO_COUNT = 100;
  const HERO_DURATION = 9.9;
  const SCRUB_LERP = 0.2;

  let currentStageIndex = 0;
  let isHomeMounted = false;
  let rafId = null;
  let lastTickTime = 0;

  // Shared WebP frame cache
  const frameCache = new Array(FRAME_TOTAL);
  const frameRequested = new Array(FRAME_TOTAL);
  let preloadQueue = [];
  let preloadActive = 0;
  const PRELOAD_CONCURRENCY = 6;

  // Hero state (autoplays at 10fps + responds smoothly to scroll)
  let heroCanvas = null;
  let heroCtx = null;
  let heroLocalFrame = 0;
  let heroTargetFrame = 0;
  let heroLastDrawn = -1;
  let heroInView = true;
  let heroScrubUntil = 0;

  // Journey state (autoplays at 10fps + scrubs seamlessly on scroll)
  let journeyCanvas = null;
  let journeyCtx = null;
  let journeyLocalFrame = 0;
  let journeyTargetFrame = 0;
  let journeyLastDrawn = -1;
  let journeyShowingCanvas = false;
  let journeyInView = false;
  let journeyScrubUntil = 0;

  // Frame-synced stage audio
  let journeyAudio = null;
  let activeAudioStage = -1;
  let audioUnlocked = false;
  let audioUserMuted = false;
  let audioSeekTimer = null;
  let audioToggleBtn = null;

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

  function isFrameReady(idx) {
    return Boolean(frameCache[idx] && frameCache[idx].complete && frameCache[idx].naturalWidth > 0);
  }

  function loadFrameImmediate(idx, onReady) {
    if (idx < 0 || idx >= FRAME_TOTAL) return;
    if (isFrameReady(idx)) {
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

  function pumpPreload() {
    if (!isHomeMounted) return;
    while (preloadActive < PRELOAD_CONCURRENCY && preloadQueue.length > 0) {
      const idx = preloadQueue.shift();
      if (idx < 0 || idx >= FRAME_TOTAL || isFrameReady(idx) || frameRequested[idx]) continue;
      frameRequested[idx] = true;
      preloadActive += 1;
      const img = new Image();
      img.decoding = "async";
      img.onload = function () {
        frameCache[idx] = img;
        preloadActive -= 1;
        pumpPreload();
      };
      img.onerror = function () {
        frameRequested[idx] = false;
        preloadActive -= 1;
        pumpPreload();
      };
      img.src = frameUrl(idx);
    }
  }

  function prioritizeStageFrames(stageIdx) {
    const meta = STAGE_MEDIA[stageIdx];
    if (!meta) return;
    const front = [];
    // Anchor keyframes first (every 5th frame) so instant play/scrub never stalls
    for (let i = 0; i < meta.count; i += 5) {
      const gIdx = meta.start + i;
      if (!isFrameReady(gIdx) && !frameRequested[gIdx]) front.push(gIdx);
    }
    // Then remaining frames of this stage in playback order
    for (let i = 0; i < meta.count; i++) {
      if (i % 5 === 0) continue;
      const gIdx = meta.start + i;
      if (!isFrameReady(gIdx) && !frameRequested[gIdx]) front.push(gIdx);
    }
    if (front.length > 0) {
      preloadQueue = front.concat(preloadQueue);
      pumpPreload();
    }
  }

  function queueAllRemainingFrames() {
    const rest = [];
    const keys = [0, 1, 2, 3, 6];
    for (let k = 0; k < keys.length; k++) {
      const m = STAGE_MEDIA[keys[k]];
      for (let i = 0; i < m.count; i += 10) {
        const gIdx = m.start + i;
        if (!isFrameReady(gIdx) && !frameRequested[gIdx]) rest.push(gIdx);
      }
    }
    for (let i = 0; i < FRAME_TOTAL; i++) {
      if (!isFrameReady(i) && !frameRequested[i]) rest.push(i);
    }
    preloadQueue = preloadQueue.concat(rest);
    pumpPreload();
  }

  function findNearestLoaded(globalTarget, minIdx, maxIdx) {
    const t = Math.round(global.clamp(globalTarget, minIdx, maxIdx));
    if (isFrameReady(t)) return t;
    for (let d = 1; d <= (maxIdx - minIdx); d++) {
      if (t - d >= minIdx && isFrameReady(t - d)) return t - d;
      if (t + d <= maxIdx && isFrameReady(t + d)) return t + d;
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

  /* FRAME-SYNCED STAGE AUDIO */
  function ensureAudioElement() {
    if (!journeyAudio) {
      journeyAudio = new Audio();
      journeyAudio.loop = true;
      journeyAudio.preload = "auto";
      journeyAudio.volume = 0.85;
    }
    return journeyAudio;
  }

  function updateAudioButtonUI() {
    if (!audioToggleBtn) return;
    const isAudible = audioUnlocked && !audioUserMuted && journeyAudio && !journeyAudio.paused;
    audioToggleBtn.classList.toggle("is-audible", Boolean(isAudible));
    audioToggleBtn.setAttribute("aria-pressed", isAudible ? "true" : "false");
    audioToggleBtn.setAttribute("aria-label", isAudible ? "Mute stage audio" : "Enable stage audio");
    audioToggleBtn.innerHTML = isAudible
      ? '<svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5 Q14 8 11.5 11" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'
      : '<svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5.5 L15 10.5 M15 5.5 L11.5 10.5" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  }

  function syncAudioToStage(stageIdx, localFrame, shouldPlay) {
    const meta = STAGE_MEDIA[stageIdx];
    if (!meta || !meta.audio || isReducedMotion()) {
      if (journeyAudio && !journeyAudio.paused) journeyAudio.pause();
      activeAudioStage = -1;
      updateAudioButtonUI();
      return;
    }

    const aud = ensureAudioElement();
    const targetSec = global.clamp((localFrame / Math.max(1, meta.count - 1)) * meta.duration, 0, Math.max(0.1, meta.duration - 0.15));

    if (activeAudioStage !== stageIdx) {
      activeAudioStage = stageIdx;
      aud.src = meta.audio;
      aud.load();
      aud.onloadedmetadata = function () {
        try { aud.currentTime = targetSec; } catch (e) {}
        if (audioUnlocked && !audioUserMuted && journeyInView && isHomeMounted && activeAudioStage === stageIdx) {
          aud.volume = 0.85;
          const p = aud.play();
          if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
        }
      };
    } else if (aud.readyState >= 1) {
      if (Math.abs((aud.currentTime || 0) - targetSec) > 0.25) {
        try { aud.currentTime = targetSec; } catch (e) {}
      }
    }

    if (shouldPlay && audioUnlocked && !audioUserMuted && journeyInView && isHomeMounted) {
      aud.volume = 0.85;
      if (aud.paused) {
        const p = aud.play();
        if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
      } else {
        updateAudioButtonUI();
      }
    } else if (!shouldPlay || audioUserMuted || !journeyInView) {
      if (!aud.paused) aud.pause();
      updateAudioButtonUI();
    }
  }

  function unlockJourneyAudioIfAllowed() {
    if (audioUserMuted || isReducedMotion()) return;
    audioUnlocked = true;
    if (journeyInView && STAGE_MEDIA[currentStageIndex]) {
      syncAudioToStage(currentStageIndex, journeyLocalFrame, true);
    }
  }

  function toggleStageAudio() {
    if (isReducedMotion()) return;
    const isCurrentlyPlaying = audioUnlocked && !audioUserMuted && journeyAudio && !journeyAudio.paused;
    if (isCurrentlyPlaying) {
      audioUserMuted = true;
      if (journeyAudio) journeyAudio.pause();
      updateAudioButtonUI();
    } else {
      audioUserMuted = false;
      audioUnlocked = true;
      syncAudioToStage(currentStageIndex, journeyLocalFrame, true);
    }
  }

  function createScrubStageElement(initialGlobalIdx, ariaLabel, withAudioToggle) {
    const slot = document.createElement("div");
    slot.className = "visual-slot visual-ratio-16x9 scrub-stage-slot";

    const poster = document.createElement("img");
    poster.className = "real-media-el scrub-poster-fallback";
    poster.src = initialGlobalIdx === 0 ? "media/hero-poster.webp" : frameUrl(initialGlobalIdx);
    poster.alt = ariaLabel || "Rice grain journey stage";
    poster.loading = "eager";
    poster.decoding = "async";
    slot.appendChild(poster);

    const canvas = document.createElement("canvas");
    canvas.className = "scrub-canvas";
    canvas.width = 800;
    canvas.height = 450;
    canvas.setAttribute("role", "img");
    canvas.setAttribute("aria-label", ariaLabel || "Animated rice grain visual");
    slot.appendChild(canvas);

    if (withAudioToggle) {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "stage-audio-pill";
      btn.onclick = function (e) {
        e.stopPropagation();
        toggleStageAudio();
      };
      audioToggleBtn = btn;
      slot.appendChild(btn);
      updateAudioButtonUI();
    }

    return { slot: slot, canvas: canvas, ctx: canvas.getContext("2d") };
  }

  function renderHomeVisuals() {
    const heroSlot = document.getElementById("home-hero-visual-slot");
    if (heroSlot) {
      heroSlot.innerHTML = "";
      const built = createScrubStageElement(0, "Golden-hour sunrise over rice paddies", false);
      heroCanvas = built.canvas;
      heroCtx = built.ctx;
      heroLastDrawn = -1;
      heroLocalFrame = isReducedMotion() ? 50 : 0;
      heroTargetFrame = heroLocalFrame;
      heroSlot.appendChild(built.slot);

      loadFrameImmediate(0, function () {
        if (heroCtx && heroCanvas && isFrameReady(0)) {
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
    unlockJourneyAudioIfAllowed();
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
        '<button type="button" class="stage-dot-btn' + (i === 0 ? ' active' : '') + '"' + (i === 0 ? ' aria-current="step"' : '') + ' onclick="goToStage(' + i + ')" aria-label="Go to Stage ' + (i + 1) + ': ' + stages[i].title + '">' +
          (i + 1) +
        '</button>';
    }
    row.innerHTML = html;
  }

  function mountJourneyCanvas(stageIdx) {
    const holder = document.getElementById("journey-visual-holder");
    const meta = STAGE_MEDIA[stageIdx];
    if (!holder || !meta) return;

    holder.innerHTML = "";
    const initialGlobal = meta.start + Math.round(global.clamp(journeyLocalFrame, 0, meta.count - 1));
    const built = createScrubStageElement(initialGlobal, "Journey of a Grain animated stage", true);
    journeyCanvas = built.canvas;
    journeyCtx = built.ctx;
    journeyLastDrawn = -1;
    journeyShowingCanvas = true;
    holder.appendChild(built.slot);

    const nearest = findNearestLoaded(initialGlobal, meta.start, meta.start + meta.count - 1);
    if (nearest >= 0) {
      drawCover(journeyCtx, journeyCanvas, frameCache[nearest]);
      journeyLastDrawn = nearest;
    } else {
      loadFrameImmediate(initialGlobal, function () {
        if (journeyShowingCanvas && journeyCtx && journeyCanvas && isFrameReady(initialGlobal)) {
          drawCover(journeyCtx, journeyCanvas, frameCache[initialGlobal]);
          journeyLastDrawn = initialGlobal;
        }
      });
    }
  }

  function setStage(index, initialLocalFrame) {
    const stages = getStages();
    if (!stages.length) return;

    const clampedIdx = global.clamp(index, 0, stages.length - 1);
    currentStageIndex = clampedIdx;
    const stage = stages[clampedIdx];
    const meta = STAGE_MEDIA[clampedIdx];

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
      if (meta) {
        journeyLocalFrame = typeof initialLocalFrame === "number" ? global.clamp(initialLocalFrame, 0, meta.count - 1) : 0;
        journeyTargetFrame = journeyLocalFrame;
        journeyLastDrawn = -1;

        if (!journeyShowingCanvas || !journeyCanvas || !holder.contains(journeyCanvas)) {
          mountJourneyCanvas(clampedIdx);
        } else {
          const fallbackImg = holder.querySelector(".scrub-poster-fallback");
          if (fallbackImg) fallbackImg.src = frameUrl(meta.start);
        }
        prioritizeStageFrames(clampedIdx);
        syncAudioToStage(clampedIdx, journeyLocalFrame, journeyInView && !audioUserMuted && audioUnlocked);
      } else {
        journeyShowingCanvas = false;
        journeyCanvas = null;
        journeyCtx = null;
        journeyLastDrawn = -1;
        audioToggleBtn = null;
        if (journeyAudio && !journeyAudio.paused) journeyAudio.pause();
        activeAudioStage = -1;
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
    unlockJourneyAudioIfAllowed();
    const stages = getStages();
    const targetIdx = global.clamp(i, 0, stages.length - 1);
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const wrapperTop = wrapper.getBoundingClientRect().top + window.scrollY;
    const scrollable = wrapper.offsetHeight - window.innerHeight;
    const targetScroll = wrapperTop + ((targetIdx + 0.08) / stages.length) * scrollable;
    window.scrollTo({ top: targetScroll, behavior: "smooth" });
    if (targetIdx !== currentStageIndex) {
      setStage(targetIdx, 0);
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

  function computeScrollTargets(fromScrollEvent) {
    if (!isHomeMounted) return;
    const now = performance.now();
    const reduced = isReducedMotion();

    // 1. Hero visibility & scroll nudge
    const heroWrap = document.querySelector(".hero-wrap");
    if (heroWrap && heroCanvas) {
      const hRect = heroWrap.getBoundingClientRect();
      heroInView = hRect.bottom > 40 && hRect.top < window.innerHeight - 40;
      if (fromScrollEvent && heroInView && window.scrollY > 4 && !reduced) {
        const travel = Math.max(1, hRect.height + 120);
        const hp = global.clamp((80 - hRect.top) / travel, 0, 1);
        heroTargetFrame = hp * (HERO_COUNT - 1);
        heroScrubUntil = now + 280;
      }
    }

    // 2. Journey of a Grain visibility & scroll scrub
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const rect = wrapper.getBoundingClientRect();
    const wasInView = journeyInView;
    journeyInView = rect.top < window.innerHeight * 0.75 && rect.bottom > window.innerHeight * 0.25;

    if (!journeyInView && wasInView && journeyAudio && !journeyAudio.paused) {
      journeyAudio.pause();
      updateAudioButtonUI();
    } else if (journeyInView && !wasInView && audioUnlocked && !audioUserMuted && STAGE_MEDIA[currentStageIndex]) {
      syncAudioToStage(currentStageIndex, journeyLocalFrame, true);
    }

    const denom = rect.height - window.innerHeight;
    if (denom <= 0) return;

    const progress = global.clamp((-rect.top) / denom, 0, 1);
    const stages = getStages();
    const stageCount = stages.length || 8;
    const stageFloat = progress * stageCount;
    const stageIdx = Math.min(stageCount - 1, Math.floor(stageFloat));
    const localProgress = global.clamp(stageFloat - stageIdx, 0, 1);

    const meta = STAGE_MEDIA[stageIdx];
    const desiredLocal = meta ? localProgress * (meta.count - 1) : 0;

    if (stageIdx !== currentStageIndex) {
      setStage(stageIdx, fromScrollEvent ? desiredLocal : 0);
    }

    updateProgressBar(progress * 100);

    if (fromScrollEvent && journeyInView && meta && !reduced) {
      journeyTargetFrame = desiredLocal;
      journeyScrubUntil = now + 320;

      // Soften audio while actively scrubbing and resync cleanly once scroll pauses
      if (journeyAudio && !journeyAudio.paused) {
        journeyAudio.volume = 0.2;
      }
      if (audioSeekTimer) clearTimeout(audioSeekTimer);
      audioSeekTimer = setTimeout(function () {
        if (!isHomeMounted || !journeyInView || !STAGE_MEDIA[currentStageIndex]) return;
        if (audioUnlocked && !audioUserMuted && journeyAudio) {
          const m = STAGE_MEDIA[currentStageIndex];
          const sec = global.clamp((journeyLocalFrame / Math.max(1, m.count - 1)) * m.duration, 0, Math.max(0.1, m.duration - 0.15));
          if (journeyAudio.readyState >= 1) {
            try { journeyAudio.currentTime = sec; } catch (e) {}
          }
          journeyAudio.volume = 0.85;
          if (journeyAudio.paused) {
            const p = journeyAudio.play();
            if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
          }
        }
      }, 200);
    }
  }

  function tickLoop(now) {
    if (!isHomeMounted) {
      rafId = null;
      return;
    }

    const dt = lastTickTime ? Math.min(0.1, (now - lastTickTime) / 1000) : 0.016;
    lastTickTime = now;
    const reduced = isReducedMotion();

    // 1. Update Hero canvas (hybrid: autoplays at 10fps when idle, scrubs smoothly on scroll)
    if (heroCanvas && heroCtx && heroInView) {
      if (reduced) {
        heroLocalFrame = 50;
      } else if (now < heroScrubUntil) {
        heroLocalFrame += (heroTargetFrame - heroLocalFrame) * SCRUB_LERP;
      } else {
        const heroFps = (HERO_COUNT - 1) / HERO_DURATION;
        heroLocalFrame = (heroLocalFrame + dt * heroFps) % HERO_COUNT;
        heroTargetFrame = heroLocalFrame;
      }
      const gIdx = findNearestLoaded(heroLocalFrame, 0, HERO_COUNT - 1);
      if (gIdx >= 0 && gIdx !== heroLastDrawn) {
        drawCover(heroCtx, heroCanvas, frameCache[gIdx]);
        heroLastDrawn = gIdx;
      }
    }

    // 2. Update Journey canvas (hybrid: autoplays locked to audio at 10fps, scrubs smoothly on scroll)
    const meta = STAGE_MEDIA[currentStageIndex];
    if (journeyShowingCanvas && journeyCanvas && journeyCtx && meta && journeyInView) {
      const stageFps = (meta.count - 1) / meta.duration;
      if (reduced) {
        journeyLocalFrame = Math.floor(meta.count * 0.25);
      } else if (now < journeyScrubUntil) {
        journeyLocalFrame += (journeyTargetFrame - journeyLocalFrame) * SCRUB_LERP;
      } else if (
        journeyAudio &&
        !journeyAudio.paused &&
        activeAudioStage === currentStageIndex &&
        isFinite(journeyAudio.currentTime)
      ) {
        // Lock frame directly to real audio clock for 1:1 A/V sync
        const audioRatio = (journeyAudio.currentTime % meta.duration) / meta.duration;
        journeyLocalFrame = audioRatio * (meta.count - 1);
        journeyTargetFrame = journeyLocalFrame;
      } else {
        journeyLocalFrame = (journeyLocalFrame + dt * stageFps) % meta.count;
        journeyTargetFrame = journeyLocalFrame;
      }

      const globalTarget = meta.start + journeyLocalFrame;
      const gIdx = findNearestLoaded(globalTarget, meta.start, meta.start + meta.count - 1);
      if (gIdx >= 0 && gIdx !== journeyLastDrawn) {
        drawCover(journeyCtx, journeyCanvas, frameCache[gIdx]);
        journeyLastDrawn = gIdx;
      }
    }

    rafId = requestAnimationFrame(tickLoop);
  }

  function onScroll() {
    if (!isHomeMounted) return;
    computeScrollTargets(true);
  }

  function onFirstInteraction() {
    if (!isHomeMounted) return;
    unlockJourneyAudioIfAllowed();
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", function () { computeScrollTargets(false); }, { passive: true });
  document.addEventListener("pointerdown", onFirstInteraction, { passive: true });

  function mountHome() {
    isHomeMounted = true;
    currentStageIndex = 0;
    lastTickTime = 0;
    journeyShowingCanvas = false;
    journeyLocalFrame = 0;
    journeyTargetFrame = 0;
    journeyLastDrawn = -1;
    heroLocalFrame = 0;
    heroTargetFrame = 0;
    heroLastDrawn = -1;
    activeAudioStage = -1;
    preloadQueue = [];

    renderHomeVisuals();
    renderJourneyDots();
    setStage(0, 0);
    computeScrollTargets(false);

    // Prioritize hero & Stage 1 immediately, then load remaining stages progressively
    setTimeout(function () {
      prioritizeStageFrames(0);
      queueAllRemainingFrames();
    }, 80);

    if (rafId) cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(tickLoop);
  }

  function unmountHome() {
    isHomeMounted = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    if (audioSeekTimer) {
      clearTimeout(audioSeekTimer);
      audioSeekTimer = null;
    }
    if (journeyAudio && !journeyAudio.paused) {
      journeyAudio.pause();
    }
    activeAudioStage = -1;
    heroCanvas = null;
    heroCtx = null;
    journeyCanvas = null;
    journeyCtx = null;
    audioToggleBtn = null;
    journeyShowingCanvas = false;
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.home = { mount: mountHome, unmount: unmountHome };

  global.scrollToJourney = scrollToJourney;
  global.goToStage = goToStage;
  global.stepStage = stepStage;
  global.goToShopWithSound = goToShopWithSound;
  global.toggleStageAudio = toggleStageAudio;
})(window);
