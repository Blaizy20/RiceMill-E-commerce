/* Home Page Controller: 30fps RAM-Blob Stage Videos, Live Synced Progress Bar, Autoplay + Scroll-Scrub & Native Audio */
(function (global) {
  const DEFAULT_STAGE_CLIPS = {
    0: { url: "media/journey-clips/stage-0.mp4", poster: "media/journey-posters/stage-0.webp", duration: 9.85 }, // Field
    1: { url: "media/journey-clips/stage-1.mp4", poster: "media/journey-posters/stage-1.webp", duration: 9.8 },  // Harvest
    2: { url: "media/journey-clips/stage-2.mp4", poster: "media/journey-posters/stage-2.webp", duration: 9.8 },  // Drying
    3: { url: "media/journey-clips/stage-3.mp4", poster: "media/journey-posters/stage-3.webp", duration: 9.8 },  // Pre-cleaning
    4: { url: "media/journey-clips/stage-4.mp4", poster: "media/journey-posters/stage-4.webp", duration: 9.05 }, // Hulling
    5: { url: "media/journey-clips/stage-5.mp4", poster: "media/journey-posters/stage-5.webp", duration: 9.97 }, // Milling & Polishing
    6: { url: "media/journey-clips/stage-6.mp4", poster: "media/journey-posters/stage-6.webp", duration: 9.05 }  // Packaging
  };

  function getStageClip(stageIdx) {
    const fromData = global.RICEMILL_DATA && global.RICEMILL_DATA.stageClips;
    if (fromData && fromData[stageIdx]) return fromData[stageIdx];
    return DEFAULT_STAGE_CLIPS[stageIdx] || null;
  }

  const blobUrlCache = {};
  const blobPromises = {};

  let currentStageIndex = 0;
  let isHomeMounted = false;
  let rafId = null;

  // Hero state
  let heroVideo = null;
  let heroInView = true;
  let heroScrubUntil = 0;

  // Journey state
  let journeyVideo = null;
  let journeyPoster = null;
  let journeyAudioBtn = null;
  let journeyShowingVideo = false;
  let journeyInView = false;
  let journeyScrubUntil = 0;
  let isScrubbingBar = false;
  let activeVideoStage = -1;
  let staticStageStart = 0;

  // Scroll coordination
  let lastScrollY = 0;
  let ignoreScrollUntil = 0;

  // Audio preference (synced natively inside each MP4 clip)
  let audioUnlocked = false;
  let audioUserMuted = false;

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  function getStages() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.stages) || [];
  }

  function loadClipBlob(stageIdx) {
    const meta = getStageClip(stageIdx);
    if (!meta) return Promise.resolve("");
    const cacheKey = stageIdx + "|" + meta.url;
    if (blobUrlCache[cacheKey]) return Promise.resolve(blobUrlCache[cacheKey]);
    if (blobPromises[cacheKey]) return blobPromises[cacheKey];

    blobPromises[cacheKey] = fetch(meta.url)
      .then(function (res) {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.blob();
      })
      .then(function (blob) {
        const objUrl = URL.createObjectURL(blob);
        blobUrlCache[cacheKey] = objUrl;
        return objUrl;
      })
      .catch(function () {
        delete blobPromises[cacheKey];
        return meta.url;
      });

    return blobPromises[cacheKey];
  }

  function preloadClipsSequentially(order) {
    let idx = 0;
    function next() {
      if (!isHomeMounted || idx >= order.length) return;
      const st = order[idx++];
      loadClipBlob(st).then(function () {
        setTimeout(next, 60);
      });
    }
    next();
  }

  function updateAudioButtonUI() {
    if (!journeyAudioBtn) return;
    const isAudible = Boolean(
      audioUnlocked &&
      !audioUserMuted &&
      journeyVideo &&
      !journeyVideo.muted &&
      !journeyVideo.paused
    );
    journeyAudioBtn.classList.toggle("is-audible", isAudible);
    journeyAudioBtn.setAttribute("aria-pressed", isAudible ? "true" : "false");
    journeyAudioBtn.setAttribute("aria-label", isAudible ? "Mute stage audio" : "Enable stage audio");
    journeyAudioBtn.innerHTML = isAudible
      ? '<svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5 Q14 8 11.5 11" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'
      : '<svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5.5 L15 10.5 M15 5.5 L11.5 10.5" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  }

  function applyAudioMuteState() {
    if (!journeyVideo) return;
    const shouldUnmute = Boolean(audioUnlocked && !audioUserMuted && journeyInView && !isReducedMotion());
    journeyVideo.muted = !shouldUnmute;
    journeyVideo.volume = 0.85;
    updateAudioButtonUI();
  }

  function unlockStageAudioIfAllowed() {
    if (audioUserMuted || isReducedMotion()) return;
    audioUnlocked = true;
    applyAudioMuteState();
    if (journeyVideo && journeyInView && journeyVideo.paused) {
      const p = journeyVideo.play();
      if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
    }
  }

  function toggleStageAudio() {
    if (isReducedMotion() || !journeyVideo) return;
    const isAudible = audioUnlocked && !audioUserMuted && !journeyVideo.muted && !journeyVideo.paused;
    if (isAudible) {
      audioUserMuted = true;
      journeyVideo.muted = true;
      updateAudioButtonUI();
    } else {
      audioUserMuted = false;
      audioUnlocked = true;
      journeyVideo.muted = false;
      journeyVideo.volume = 0.85;
      if (journeyVideo.paused) {
        const p = journeyVideo.play();
        if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
      } else {
        updateAudioButtonUI();
      }
    }
  }

  function createVideoStageShell(posterSrc, altText, withAudioPill, isLcp) {
    const slot = document.createElement("div");
    slot.className = "visual-slot visual-ratio-16x9 scrub-stage-slot";

    const poster = document.createElement("img");
    poster.className = "real-media-el scrub-poster-fallback";
    poster.src = posterSrc;
    poster.alt = altText;
    poster.loading = "eager";
    if (isLcp) {
      poster.fetchPriority = "high";
    }
    poster.decoding = "async";
    slot.appendChild(poster);

    const vid = document.createElement("video");
    vid.className = "journey-stage-video";
    vid.muted = true;
    vid.defaultMuted = true;
    vid.playsInline = true;
    vid.setAttribute("playsinline", "");
    vid.setAttribute("muted", "");
    vid.preload = "auto";
    slot.appendChild(vid);

    let btn = null;
    if (withAudioPill) {
      btn = document.createElement("button");
      btn.type = "button";
      btn.className = "stage-audio-pill";
      btn.onclick = function (e) {
        e.stopPropagation();
        toggleStageAudio();
      };
      slot.appendChild(btn);
    }

    return { slot: slot, poster: poster, video: vid, audioBtn: btn };
  }

  function renderHomeVisuals() {
    const heroSlot = document.getElementById("home-hero-visual-slot");
    if (heroSlot) {
      const built = createVideoStageShell("media/hero-poster.webp", "Golden-hour sunrise over rice paddies", false, true);
      heroVideo = built.video;
      heroVideo.loop = true;
      heroSlot.replaceChildren(built.slot);

      heroVideo.addEventListener("loadeddata", function () {
        if (heroVideo) heroVideo.classList.add("is-ready");
      });

      function startHeroStream() {
        if (!isHomeMounted || !heroVideo || isReducedMotion()) return;
        loadClipBlob(0).then(function (blobUrl) {
          if (!isHomeMounted || !heroVideo || !blobUrl) return;
          heroVideo.src = blobUrl;
          heroVideo.load();
          if (heroInView) {
            const p = heroVideo.play();
            if (p && typeof p.catch === "function") p.catch(function () {});
          }
        });
      }

      if (document.readyState === "complete") {
        setTimeout(startHeroStream, 80);
      } else {
        window.addEventListener("load", function () {
          setTimeout(startHeroStream, 80);
        }, { once: true });
      }
    }

    const sackSlots = document.querySelectorAll("[data-home-sack-variety]");
    for (let i = 0; i < sackSlots.length; i++) {
      const slot = sackSlots[i];
      const varietyId = slot.getAttribute("data-home-sack-variety");
      const varietyName = slot.getAttribute("data-home-sack-name") || varietyId;
      slot.replaceChildren(global.makeVisual("sack", {
        variety: varietyId,
        sizeKg: 25,
        ratio: "4x3",
        mediaKey: "sack-" + varietyId,
        label: varietyName + " sack"
      }));
    }

    const bowlSlot = document.getElementById("home-redirect-bowl-slot");
    if (bowlSlot) {
      bowlSlot.replaceChildren(global.makeVisual("cooked", {
        texture: "Fluffy",
        ratio: "4x3",
        mediaKey: "cooked-Fluffy"
      }));
    }

    const redirectSackSlot = document.getElementById("home-redirect-sack-slot");
    if (redirectSackSlot) {
      redirectSackSlot.replaceChildren(global.makeVisual("sack", {
        variety: "super_sinandomeng",
        sizeKg: 50,
        ratio: "4x3",
        mediaKey: "sack-super_sinandomeng"
      }));
    }
  }

  function scrollToJourney() {
    unlockStageAudioIfAllowed();
    const wrap = document.getElementById("journey-wrapper");
    if (wrap) {
      ignoreScrollUntil = performance.now() + 900;
      wrap.scrollIntoView({ behavior: "smooth" });
    }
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

  function updateProgressBar(pct, skipValueWrite) {
    const clamped = global.clamp(Number(pct) || 0, 0, 100);
    const scrubber = document.getElementById("journey-scrubber");
    if (scrubber) {
      if (!skipValueWrite && !isScrubbingBar) {
        scrubber.value = clamped.toFixed(2);
      }
      scrubber.style.setProperty("--attr-min", scrubber.min || "0");
      scrubber.style.setProperty("--attr-max", scrubber.max || "100");
      scrubber.style.setProperty("--control-value", clamped.toFixed(2));
      const stages = getStages();
      const stage = stages[currentStageIndex];
      if (stage) {
        scrubber.setAttribute(
          "aria-valuetext",
          "Stage " + (currentStageIndex + 1) + " of " + stages.length + ": " + stage.title
        );
      }
    }
  }

  function scrubToTimelinePercent(pct, syncScrollNow) {
    const stages = getStages();
    const stageCount = stages.length || 8;
    const denomStages = Math.max(1, stageCount - 1);
    const clamped = global.clamp(Number(pct) || 0, 0, 100);

    let stageIdx = 0;
    let localRatio = 0;
    if (clamped >= 99.5) {
      stageIdx = stageCount - 1;
      localRatio = 0;
    } else {
      const stageFloat = (clamped / 100) * denomStages;
      stageIdx = Math.min(stageCount - 2, Math.floor(stageFloat));
      localRatio = global.clamp(stageFloat - stageIdx, 0, 0.98);
    }

    journeyScrubUntil = performance.now() + 450;

    if (stageIdx !== currentStageIndex) {
      setStage(stageIdx, localRatio, true);
    } else if (journeyVideo && !isReducedMotion() && journeyVideo.readyState >= 1 && isFinite(journeyVideo.duration)) {
      if (!journeyVideo.paused) journeyVideo.pause();
      try { journeyVideo.currentTime = localRatio * journeyVideo.duration; } catch (e) {}
    }

    updateProgressBar(clamped, true);

    if (syncScrollNow) {
      const wrapper = document.getElementById("journey-wrapper");
      if (wrapper) {
        const wrapperTop = wrapper.getBoundingClientRect().top + window.scrollY;
        const scrollable = wrapper.offsetHeight - window.innerHeight;
        if (scrollable > 0) {
          const scrollFraction = global.clamp((stageIdx + localRatio) / stageCount, 0, 0.995);
          const targetScroll = wrapperTop + scrollFraction * scrollable;
          ignoreScrollUntil = performance.now() + 300;
          window.scrollTo({ top: targetScroll, behavior: "auto" });
        }
      }
    }
  }

  function finishActiveScrub() {
    if (!isScrubbingBar) return;
    isScrubbingBar = false;
    const scrubber = document.getElementById("journey-scrubber");
    if (scrubber) {
      scrubToTimelinePercent(scrubber.value, true);
    }
    journeyScrubUntil = performance.now() + 180;
  }

  function wireJourneyScrubber() {
    const scrubber = document.getElementById("journey-scrubber");
    if (!scrubber || scrubber.dataset.wired) return;
    scrubber.dataset.wired = "1";

    scrubber.addEventListener("pointerdown", function () {
      isScrubbingBar = true;
      unlockStageAudioIfAllowed();
    });

    scrubber.addEventListener("input", function () {
      unlockStageAudioIfAllowed();
      scrubToTimelinePercent(scrubber.value, false);
    });

    scrubber.addEventListener("change", function () {
      isScrubbingBar = false;
      scrubToTimelinePercent(scrubber.value, true);
      journeyScrubUntil = performance.now() + 180;
    });
  }

  function mountJourneyVideoShell(stageIdx) {
    const holder = document.getElementById("journey-visual-holder");
    const meta = getStageClip(stageIdx);
    if (!holder || !meta) return;

    const built = createVideoStageShell(meta.poster, "Journey of a Grain video", true, false);
    journeyPoster = built.poster;
    journeyVideo = built.video;
    journeyAudioBtn = built.audioBtn;
    journeyShowingVideo = true;
    holder.replaceChildren(built.slot);

    journeyVideo.addEventListener("loadeddata", function () {
      if (journeyVideo) journeyVideo.classList.add("is-ready");
    });

    journeyVideo.addEventListener("play", updateAudioButtonUI);
    journeyVideo.addEventListener("pause", updateAudioButtonUI);

    // Smooth auto-advance to next stage when current clip finishes playing
    journeyVideo.addEventListener("ended", function () {
      if (!isHomeMounted || !journeyInView || isReducedMotion() || isScrubbingBar) return;
      if (performance.now() < journeyScrubUntil) return;
      const stages = getStages();
      const nextIdx = (currentStageIndex + 1) % (stages.length || 8);
      setStage(nextIdx, 0);
    });

    updateAudioButtonUI();
  }

  function loadStageClipIntoVideo(stageIdx, startRatio) {
    const meta = getStageClip(stageIdx);
    if (!meta || !journeyVideo) return;

    activeVideoStage = stageIdx;
    if (journeyPoster) journeyPoster.src = meta.poster;

    const targetRatio = typeof startRatio === "number" ? global.clamp(startRatio, 0, 0.96) : 0;

    function attachSource(srcUrl) {
      if (!isHomeMounted || !journeyVideo || activeVideoStage !== stageIdx) return;
      journeyVideo.classList.remove("is-ready");
      journeyVideo.src = srcUrl;
      journeyVideo.load();

      journeyVideo.onloadedmetadata = function () {
        if (!isHomeMounted || !journeyVideo || activeVideoStage !== stageIdx) return;
        const dur = isFinite(journeyVideo.duration) && journeyVideo.duration > 0 ? journeyVideo.duration : meta.duration;
        if (targetRatio > 0) {
          try { journeyVideo.currentTime = targetRatio * dur; } catch (e) {}
        }
        applyAudioMuteState();
        if (!isReducedMotion() && journeyInView && !isScrubbingBar && performance.now() >= journeyScrubUntil) {
          const p = journeyVideo.play();
          if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
        }
      };
    }

    const cacheKey = stageIdx + "|" + meta.url;
    if (blobUrlCache[cacheKey]) {
      attachSource(blobUrlCache[cacheKey]);
    } else if (document.readyState === "complete") {
      loadClipBlob(stageIdx).then(attachSource);
    } else {
      window.addEventListener("load", function () {
        setTimeout(function () {
          loadClipBlob(stageIdx).then(attachSource);
        }, 120);
      }, { once: true });
    }
  }

  function setStage(index, initialRatio, skipSliderSync) {
    const stages = getStages();
    if (!stages.length) return;

    const clampedIdx = global.clamp(index, 0, stages.length - 1);
    currentStageIndex = clampedIdx;
    const stage = stages[clampedIdx];
    const meta = getStageClip(clampedIdx);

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
        if (!journeyShowingVideo || !journeyVideo || !holder.contains(journeyVideo)) {
          mountJourneyVideoShell(clampedIdx);
        }
        loadStageClipIntoVideo(clampedIdx, initialRatio || 0);
        // Preload upcoming stage clip in background so transition has zero pause
        if (getStageClip(clampedIdx + 1)) {
          loadClipBlob(clampedIdx + 1);
        }
      } else {
        if (journeyVideo && !journeyVideo.paused) journeyVideo.pause();
        journeyShowingVideo = false;
        journeyVideo = null;
        journeyPoster = null;
        journeyAudioBtn = null;
        activeVideoStage = -1;
        staticStageStart = performance.now();

        const vis = global.makeVisual("stage", {
          stageIndex: clampedIdx,
          ratio: "16x9",
          mediaKey: "stage-" + clampedIdx,
          label: stage.title,
          eager: true
        });
        vis.classList.add("journey-static-stage");
        holder.replaceChildren(vis);
      }
    }

    if (sticky) {
      sticky.style.setProperty("--stage-bg-light", stage.bg);
      sticky.style.setProperty("--stage-bg-dark", stage.bgDark || "#19211b");
    }

    const dots = document.querySelectorAll("#journey-dots-row .stage-dot-btn");
    for (let i = 0; i < dots.length; i++) {
      const isCurrent = i === clampedIdx;
      dots[i].classList.toggle("active", isCurrent);
      if (isCurrent) dots[i].setAttribute("aria-current", "step");
      else dots[i].removeAttribute("aria-current");
    }

    if (!skipSliderSync) {
      const denomStages = Math.max(1, stages.length - 1);
      const startPct = ((clampedIdx + (initialRatio || 0)) / denomStages) * 100;
      updateProgressBar(startPct, false);
    }
  }

  function goToStage(i) {
    unlockStageAudioIfAllowed();
    const stages = getStages();
    const targetIdx = global.clamp(i, 0, stages.length - 1);
    const wrapper = document.getElementById("journey-wrapper");
    if (wrapper) {
      const wrapperTop = wrapper.getBoundingClientRect().top + window.scrollY;
      const scrollable = wrapper.offsetHeight - window.innerHeight;
      const targetScroll = wrapperTop + ((targetIdx + 0.04) / stages.length) * scrollable;
      ignoreScrollUntil = performance.now() + 850;
      window.scrollTo({ top: targetScroll, behavior: "smooth" });
    }
    journeyScrubUntil = 0;
    setStage(targetIdx, 0);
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

  function handleScroll(isUserScroll) {
    if (!isHomeMounted) return;
    const now = performance.now();
    const reduced = isReducedMotion();

    // 1. Hero visibility & scroll scrub
    const heroWrap = document.querySelector(".hero-wrap");
    if (heroWrap) {
      const hRect = heroWrap.getBoundingClientRect();
      const wasHeroIn = heroInView;
      heroInView = hRect.bottom > 40 && hRect.top < window.innerHeight - 40;
      if (heroVideo && !reduced) {
        if (!heroInView && !heroVideo.paused) {
          heroVideo.pause();
        } else if (heroInView && !wasHeroIn && heroVideo.src && heroVideo.paused) {
          const p = heroVideo.play();
          if (p && typeof p.catch === "function") p.catch(function () {});
        }
        if (isUserScroll && heroInView && window.scrollY > 4 && heroVideo.readyState >= 1 && isFinite(heroVideo.duration)) {
          const travel = Math.max(1, hRect.height + 120);
          const hp = global.clamp((80 - hRect.top) / travel, 0, 0.98);
          heroScrubUntil = now + 260;
          if (!heroVideo.paused) heroVideo.pause();
          try { heroVideo.currentTime = hp * heroVideo.duration; } catch (e) {}
        }
      }
    }

    // 2. Journey visibility
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const rect = wrapper.getBoundingClientRect();
    const wasInView = journeyInView;
    journeyInView = rect.top < window.innerHeight * 0.78 && rect.bottom > window.innerHeight * 0.22;

    if (!journeyInView && wasInView && journeyVideo && !journeyVideo.paused) {
      journeyVideo.pause();
      updateAudioButtonUI();
    } else if (journeyInView && !wasInView && journeyVideo && !reduced && journeyVideo.src) {
      applyAudioMuteState();
      const p = journeyVideo.play();
      if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
    }

    if (!isUserScroll || isScrubbingBar || now < ignoreScrollUntil) return;

    const denom = rect.height - window.innerHeight;
    if (denom <= 0 || !journeyInView) return;

    const progress = global.clamp((-rect.top) / denom, 0, 1);
    const stages = getStages();
    const stageCount = stages.length || 8;
    const stageFloat = progress * stageCount;
    const stageIdx = Math.min(stageCount - 1, Math.floor(stageFloat));
    const localProgress = global.clamp(stageFloat - stageIdx, 0, 0.98);

    journeyScrubUntil = now + 360;

    if (stageIdx !== currentStageIndex) {
      setStage(stageIdx, localProgress);
    } else if (journeyVideo && !reduced && journeyVideo.readyState >= 1 && isFinite(journeyVideo.duration)) {
      if (!journeyVideo.paused) journeyVideo.pause();
      try { journeyVideo.currentTime = localProgress * journeyVideo.duration; } catch (e) {}
    }

    const denomStages = Math.max(1, stageCount - 1);
    const syncedPct = stageIdx >= stageCount - 1
      ? 100
      : ((stageIdx + localProgress) / denomStages) * 100;
    updateProgressBar(syncedPct);
  }

  function tickLoop(now) {
    if (!isHomeMounted) {
      rafId = null;
      return;
    }

    const reduced = isReducedMotion();

    // Resume Hero smooth 30fps playback once scroll settles
    if (heroVideo && heroInView && !reduced && heroVideo.src && heroVideo.paused && now >= heroScrubUntil && heroVideo.readyState >= 2) {
      const p = heroVideo.play();
      if (p && typeof p.catch === "function") p.catch(function () {});
    }

    // Resume Journey smooth 30fps playback once scroll settles & keep bottom progress bar LIVE-SYNCED!
    const stages = getStages();
    const stageCount = stages.length || 8;
    const denomStages = Math.max(1, stageCount - 1);

    if (journeyInView && !reduced && !isScrubbingBar && now >= journeyScrubUntil) {
      if (journeyShowingVideo && journeyVideo && journeyVideo.src) {
        if (journeyVideo.paused && journeyVideo.readyState >= 2 && !journeyVideo.ended) {
          applyAudioMuteState();
          const p = journeyVideo.play();
          if (p && typeof p.then === "function") p.then(updateAudioButtonUI).catch(updateAudioButtonUI);
        }

        const meta = getStageClip(currentStageIndex);
        const dur = (isFinite(journeyVideo.duration) && journeyVideo.duration > 0)
          ? journeyVideo.duration
          : (meta ? meta.duration : 9.5);
        const localRatio = global.clamp((journeyVideo.currentTime || 0) / dur, 0, 1);
        const livePct = ((currentStageIndex + localRatio) / denomStages) * 100;
        updateProgressBar(livePct);
      } else if (!journeyShowingVideo && currentStageIndex === stageCount - 1) {
        // Stage 8 (Cooked Bowl SVG): hold at 100% for 6s then smoothly cycle back to Stage 1
        updateProgressBar(100);
        if (staticStageStart && now - staticStageStart > 6000) {
          setStage(0, 0);
        }
      }
    }

    rafId = requestAnimationFrame(tickLoop);
  }

  function onScroll() {
    if (!isHomeMounted) return;
    const y = window.scrollY;
    const moved = Math.abs(y - lastScrollY) > 1.5;
    lastScrollY = y;
    handleScroll(moved);
  }

  function onFirstInteraction() {
    if (!isHomeMounted) return;
    unlockStageAudioIfAllowed();
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", function () { handleScroll(false); }, { passive: true });
  document.addEventListener("pointerdown", onFirstInteraction, { passive: true });
  window.addEventListener("pointerup", finishActiveScrub);
  window.addEventListener("pointercancel", finishActiveScrub);

  function mountHome() {
    isHomeMounted = true;
    isScrubbingBar = false;
    currentStageIndex = 0;
    lastScrollY = window.scrollY;
    ignoreScrollUntil = 0;
    journeyShowingVideo = false;
    activeVideoStage = -1;
    heroScrubUntil = 0;
    journeyScrubUntil = 0;

    renderHomeVisuals();
    renderJourneyDots();
    wireJourneyScrubber();
    setStage(0, 0);
    handleScroll(false);

    // Preload all 7 lightweight (~2MB) MP4 stage clips into RAM Blob URLs after initial page load
    function kickOffPreload() {
      if (!isHomeMounted || isReducedMotion()) return;
      preloadClipsSequentially([0, 1, 2, 3, 4, 5, 6]);
    }
    if (document.readyState === "complete") {
      setTimeout(kickOffPreload, 150);
    } else {
      window.addEventListener("load", function () {
        setTimeout(kickOffPreload, 150);
      }, { once: true });
    }

    if (rafId) cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(tickLoop);
  }

  function unmountHome() {
    isHomeMounted = false;
    isScrubbingBar = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    if (heroVideo && !heroVideo.paused) heroVideo.pause();
    if (journeyVideo && !journeyVideo.paused) journeyVideo.pause();
    heroVideo = null;
    journeyVideo = null;
    journeyPoster = null;
    journeyAudioBtn = null;
    journeyShowingVideo = false;
    activeVideoStage = -1;
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.home = { mount: mountHome, unmount: unmountHome };

  global.scrollToJourney = scrollToJourney;
  global.goToStage = goToStage;
  global.stepStage = stepStage;
  global.goToShopWithSound = goToShopWithSound;
  global.toggleStageAudio = toggleStageAudio;
})(window);
