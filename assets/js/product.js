/* Product Page Controller: Media Switcher, Pricing, Recipe Theater Tabs, Ask Butil Bridge, Mini Pot & Drag Comparison */
(function (global) {
  let activeProductId = "super_sinandomeng";
  let activeProductSizeKg = 25;
  let activeMediaMode = "photo";
  let activeRecipeTab = "video";
  let prodMiniCups = 2;
  let prodMiniTexture = "Fluffy";
  let currentComparePct = 50;

  function getActiveProduct() {
    const data = global.RICEMILL_DATA || {};
    if (data.activeProduct) return data.activeProduct;
    const products = data.products || [];
    return products.find(function (p) { return p.id === activeProductId; }) || products[0];
  }

  function formatPesoLocal(amount) {
    if (typeof global.formatPeso === "function") return global.formatPeso(amount);
    const num = Math.round(Number(amount || 0) * 100) / 100;
    const hasDec = Math.abs(num - Math.floor(num)) > 0.001;
    return "₱" + num.toLocaleString("en-PH", {
      minimumFractionDigits: hasDec ? 2 : 0,
      maximumFractionDigits: hasDec ? 2 : 0
    });
  }

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  /* 1. PRODUCT HERO VIDEO / PHOTO SWITCHER */
  function syncProdHeroVideoUI() {
    const video = document.getElementById("prod-hero-video");
    const playBtn = document.getElementById("prod-vid-play-btn");
    const muteBtn = document.getElementById("prod-vid-mute-btn");
    const fill = document.getElementById("prod-vid-fill");
    const timeEl = document.getElementById("prod-vid-time");
    const scrubber = document.getElementById("prod-vid-scrubber");
    if (!video) return;

    const dur = (isFinite(video.duration) && video.duration > 0) ? video.duration : 10;
    const cur = global.clamp(video.currentTime || 0, 0, dur);
    const pct = global.clamp((cur / dur) * 100, 0, 100);
    const playing = !video.paused && !video.ended;

    if (fill) fill.style.width = pct.toFixed(1) + "%";
    if (timeEl && typeof global.formatSeconds === "function") {
      timeEl.textContent = global.formatSeconds(cur) + " / " + global.formatSeconds(dur);
    }
    if (scrubber) {
      scrubber.setAttribute("aria-valuemax", String(Math.round(dur)));
      scrubber.setAttribute("aria-valuenow", String(Math.round(cur)));
    }
    if (playBtn) {
      playBtn.setAttribute("aria-label", playing ? "Pause product video" : "Play product video");
      playBtn.innerHTML = playing
        ? '<svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><rect x="2" y="1" width="2.2" height="8" rx="0.6" fill="currentColor"/><rect x="5.8" y="1" width="2.2" height="8" rx="0.6" fill="currentColor"/></svg>'
        : '<svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg>';
    }
    if (muteBtn) {
      muteBtn.setAttribute("aria-label", video.muted ? "Unmute product video" : "Mute product video");
      muteBtn.innerHTML = video.muted
        ? '<svg width="13" height="13" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5.5 L15 10.5 M15 5.5 L11.5 10.5" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>'
        : '<svg width="13" height="13" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M12 5 Q14 8 12 11" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>';
    }
  }

  function setProdMediaMode(mode, silent) {
    activeMediaMode = mode === "photo" ? "photo" : "video";
    const box = document.getElementById("prod-hero-media-box");
    const switcher = box ? box.querySelector(".prod-media-switcher") : null;
    const vidBtn = document.getElementById("prod-mode-video-btn");
    const photoBtn = document.getElementById("prod-mode-photo-btn");
    const video = document.getElementById("prod-hero-video");

    if (box) box.setAttribute("data-media-mode", activeMediaMode);
    if (vidBtn) {
      vidBtn.classList.toggle("is-active", activeMediaMode === "video");
      vidBtn.setAttribute("aria-pressed", activeMediaMode === "video" ? "true" : "false");
    }
    if (photoBtn) {
      photoBtn.classList.toggle("is-active", activeMediaMode === "photo");
      photoBtn.setAttribute("aria-pressed", activeMediaMode === "photo" ? "true" : "false");
    }
    if (switcher && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(switcher, !silent);
    }

    if (video) {
      if (activeMediaMode === "photo") {
        try { video.pause(); } catch (e) {}
      } else if (!isReducedMotion()) {
        const p = video.play();
        if (p && typeof p.catch === "function") p.catch(function () {});
      }
      syncProdHeroVideoUI();
    }
  }

  function toggleProdHeroVideo() {
    const video = document.getElementById("prod-hero-video");
    if (!video) return;
    if (video.paused) {
      const p = video.play();
      if (p && typeof p.catch === "function") p.catch(function () {});
    } else {
      video.pause();
    }
    syncProdHeroVideoUI();
  }

  function toggleProdHeroMute() {
    const video = document.getElementById("prod-hero-video");
    if (!video) return;
    video.muted = !video.muted;
    syncProdHeroVideoUI();
  }

  function wireProdHeroVideo() {
    const video = document.getElementById("prod-hero-video");
    const scrubber = document.getElementById("prod-vid-scrubber");
    if (!video || video.dataset.wired) return;
    video.dataset.wired = "1";

    video.addEventListener("loadedmetadata", syncProdHeroVideoUI);
    video.addEventListener("timeupdate", syncProdHeroVideoUI);
    video.addEventListener("play", syncProdHeroVideoUI);
    video.addEventListener("pause", syncProdHeroVideoUI);

    if (scrubber) {
      scrubber.addEventListener("click", function (e) {
        const r = scrubber.getBoundingClientRect();
        if (r.width <= 0) return;
        const dur = (isFinite(video.duration) && video.duration > 0) ? video.duration : 10;
        const ratio = global.clamp((e.clientX - r.left) / r.width, 0, 0.99);
        try { video.currentTime = ratio * dur; } catch (err) {}
        syncProdHeroVideoUI();
      });

      scrubber.addEventListener("keydown", function (e) {
        const dur = (isFinite(video.duration) && video.duration > 0) ? video.duration : 10;
        if (e.key === "ArrowRight" || e.key === "ArrowUp") {
          e.preventDefault();
          try { video.currentTime = global.clamp(video.currentTime + 2, 0, dur); } catch (err) {}
          syncProdHeroVideoUI();
        } else if (e.key === "ArrowLeft" || e.key === "ArrowDown") {
          e.preventDefault();
          try { video.currentTime = global.clamp(video.currentTime - 2, 0, dur); } catch (err) {}
          syncProdHeroVideoUI();
        }
      });
    }

    if (activeMediaMode === "video" && !isReducedMotion()) {
      const p = video.play();
      if (p && typeof p.catch === "function") p.catch(function () {});
    }
    syncProdHeroVideoUI();
  }

  /* 2. SACK SIZE & PRICING */
  function setProdPageSize(sizeKg) {
    if (sizeKg !== 25 && sizeKg !== 50) return;
    const prevSize = activeProductSizeKg;
    const changed = prevSize !== sizeKg;
    activeProductSizeKg = sizeKg;
    const prod = getActiveProduct();
    if (!prod) return;

    const price = global.computeSackPrice(prod.basePricePerKg, sizeKg);
    const perKg = price / sizeKg;
    const priceEl = document.getElementById("prod-price-display");
    const perKgEl = document.getElementById("prod-perkg-display");
    const discEl = document.getElementById("prod-discount-note");
    const mediaBox = document.getElementById("prod-hero-media-box");
    const weightBadge = document.getElementById("prod-hero-weight-badge");
    const toggleTrack = document.getElementById("prod-size-btns");
    const btns = document.querySelectorAll("#prod-size-btns button");
    const motion = global.RiceMotion;

    if (priceEl) {
      if (changed && motion) {
        motion.animateNumber(priceEl, price, formatPesoLocal, 290);
      } else {
        priceEl.textContent = formatPesoLocal(price);
      }
    }
    if (perKgEl) {
      if (changed && motion) {
        motion.animateNumber(perKgEl, perKg, function (v) { return formatPesoLocal(v) + "/kg"; }, 260);
      } else {
        perKgEl.textContent = formatPesoLocal(perKg) + "/kg";
      }
    }
    if (discEl) {
      discEl.textContent = sizeKg === 50 ? "Includes 10% bulk cavan discount" : "";
      if (changed && sizeKg === 50 && motion) {
        motion.pulse(discEl, "anim-note-reveal");
      }
    }
    if (mediaBox) mediaBox.setAttribute("data-sack-size", String(sizeKg));
    if (weightBadge) {
      weightBadge.textContent = sizeKg + " kg";
      if (changed && motion) motion.pulse(weightBadge, "anim-badge-pop");
    }

    for (let i = 0; i < btns.length; i++) {
      const isSelected = Number(btns[i].getAttribute("data-size-kg")) === sizeKg;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
    if (toggleTrack && motion) {
      motion.updateGlideTrack(toggleTrack, true);
    }
  }

  function addCurrentProductToCart(btnEl) {
    global.addToCart(activeProductId, activeProductSizeKg, 1, btnEl);
  }

  function scrollToCookingGuide(event) {
    if (event) event.preventDefault();
    const target = document.getElementById("cooking-media-guide");
    if (target) {
      target.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  /* 3. UNIFIED MULTIMEDIA RECIPE THEATER TABS + YOUTUBE CLICK-TO-PLAY PLAYER */
  let savedFacadeHTML = "";

  function loadRecipeYouTubePlayer() {
    const stage = document.getElementById("prod-recipe-video-stage");
    if (!stage) return;
    const ytId = stage.getAttribute("data-youtube-id") || "";
    const title = stage.getAttribute("data-video-title") || "Recipe tutorial video";
    if (!ytId) return;

    // Stop any running step voice narration so it never talks over YouTube video audio
    const clip = document.getElementById("prod-cook-clip-container");
    if (clip && typeof global.clearCookClipTimer === "function") {
      global.clearCookClipTimer(clip);
    }
    if (typeof global.cancelSpeech === "function") {
      global.cancelSpeech();
    }

    if (!savedFacadeHTML) {
      savedFacadeHTML = stage.innerHTML;
    }

    const iframe = document.createElement("iframe");
    iframe.className = "recipe-video-embed";
    iframe.src = "https://www.youtube.com/embed/" + encodeURIComponent(ytId) + "?autoplay=1&rel=0&modestbranding=1";
    iframe.title = title;
    iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = "strict-origin-when-cross-origin";
    stage.replaceChildren(iframe);
  }

  function resetRecipeYouTubePlayer() {
    const stage = document.getElementById("prod-recipe-video-stage");
    if (!stage || !savedFacadeHTML) return;
    if (stage.querySelector("iframe")) {
      stage.innerHTML = savedFacadeHTML;
    }
  }

  function selectRecipeTab(tabKey) {
    activeRecipeTab = tabKey === "steps" ? "steps" : "video";
    const tabVideo = document.getElementById("tab-recipe-video");
    const tabSteps = document.getElementById("tab-guided-steps");
    const panelVideo = document.getElementById("panel-recipe-video");
    const panelSteps = document.getElementById("panel-guided-steps");
    const recipeVidEl = document.getElementById("prod-recipe-video-el");
    const clipContainer = document.getElementById("prod-cook-clip-container");

    const isVideo = activeRecipeTab === "video";

    if (tabVideo) {
      tabVideo.setAttribute("aria-selected", isVideo ? "true" : "false");
      tabVideo.toggleAttribute("focusgroupstart", isVideo);
    }
    if (tabSteps) {
      tabSteps.setAttribute("aria-selected", isVideo ? "false" : "true");
      tabSteps.toggleAttribute("focusgroupstart", !isVideo);
    }
    if (panelVideo) {
      if (isVideo) panelVideo.removeAttribute("hidden");
      else panelVideo.setAttribute("hidden", "until-found");
    }
    if (panelSteps) {
      if (!isVideo) panelSteps.removeAttribute("hidden");
      else panelSteps.setAttribute("hidden", "until-found");
    }

    if (isVideo) {
      if (clipContainer && typeof global.clearCookClipTimer === "function") {
        global.clearCookClipTimer(clipContainer);
      }
      if (typeof global.cancelSpeech === "function") global.cancelSpeech();
    } else {
      resetRecipeYouTubePlayer();
      if (recipeVidEl && !recipeVidEl.paused) {
        try { recipeVidEl.pause(); } catch (e) {}
      }
    }
  }

  function wireRecipeTabs() {
    const panelVideo = document.getElementById("panel-recipe-video");
    const panelSteps = document.getElementById("panel-guided-steps");
    const tablist = document.querySelector(".recipe-tablist");

    if (panelVideo && !panelVideo.dataset.beforematchWired) {
      panelVideo.dataset.beforematchWired = "1";
      panelVideo.addEventListener("beforematch", function () {
        selectRecipeTab("video");
      });
    }
    if (panelSteps && !panelSteps.dataset.beforematchWired) {
      panelSteps.dataset.beforematchWired = "1";
      panelSteps.addEventListener("beforematch", function () {
        selectRecipeTab("steps");
      });
    }

    if (tablist && !tablist.dataset.keyWired) {
      tablist.dataset.keyWired = "1";
      tablist.addEventListener("keydown", function (e) {
        if (e.key === "ArrowRight" || e.key === "ArrowLeft") {
          e.preventDefault();
          const next = activeRecipeTab === "video" ? "steps" : "video";
          selectRecipeTab(next);
          const nextTabEl = document.getElementById(next === "video" ? "tab-recipe-video" : "tab-guided-steps");
          if (nextTabEl) nextTabEl.focus();
        }
      });
    }
  }

  /* 4. AI DISH DISCOVERY BRIDGE (ASK BUTIL) */
  function askButilFromProduct(btnEl) {
    if (!btnEl) return;
    const prompt = btnEl.getAttribute("data-butil-prompt") || "";
    const autoSubmit = btnEl.getAttribute("data-butil-autosubmit") !== "false";
    if (!prompt) return;

    if (autoSubmit && typeof global.askQuickPrompt === "function") {
      global.askQuickPrompt(prompt);
    } else if (typeof global.prefillChatPrompt === "function") {
      global.prefillChatPrompt(prompt);
    } else if (typeof global.toggleChatWidget === "function") {
      global.toggleChatWidget(true);
    }
  }

  /* 5. MINI WATER TOOL */
  function changeProdMiniCups(delta) {
    const prev = prodMiniCups;
    prodMiniCups = global.clamp(prodMiniCups + delta, 1, 10);
    const label = document.getElementById("prod-mini-cups-label");
    if (label) {
      label.textContent = prodMiniCups + (prodMiniCups === 1 ? " cup" : " cups");
      if (prodMiniCups !== prev && global.RiceMotion) {
        global.RiceMotion.pulse(label, delta > 0 ? "anim-tick-up" : "anim-tick-down");
      }
    }
    updateProdMiniPot();
  }

  function setProdMiniTexture(tex) {
    prodMiniTexture = tex;
    const track = document.getElementById("prod-mini-texture-btns");
    const btns = document.querySelectorAll("#prod-mini-texture-btns button");
    for (let i = 0; i < btns.length; i++) {
      const isSelected = btns[i].textContent.trim() === tex;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
    if (track && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(track, true);
    }
    updateProdMiniPot();
  }

  function updateProdMiniPot() {
    const calc = global.computeWater(activeProductId, prodMiniCups, prodMiniTexture);
    const summaryEl = document.getElementById("prod-mini-summary");
    const decBtn = document.getElementById("prod-mini-cups-dec");
    const incBtn = document.getElementById("prod-mini-cups-inc");

    if (decBtn) decBtn.disabled = prodMiniCups <= 1;
    if (incBtn) incBtn.disabled = prodMiniCups >= 10;

    if (summaryEl) {
      summaryEl.textContent =
        "Ratio 1 : " + calc.ratio + " · Water: " + calc.waterCups + " cups (" + calc.waterMl + " ml) · Cook time: " + calc.minutes + " mins";
    }
    global.renderPotSVG(document.getElementById("prod-mini-pot-holder"), calc, prodMiniCups, false);
  }

  /* 6. RAW VS COOKED COMPARISON SLIDER (CLIP-PATH ALIGNED) */
  function setComparisonPercent(pct) {
    const clamped = global.clamp(Number(pct), 5, 95);
    currentComparePct = clamped;
    const box = document.getElementById("compare-box");
    const handle = document.getElementById("compare-handle");
    const divider = document.getElementById("compare-divider-line");
    const range = document.getElementById("compare-range");

    if (box) box.style.setProperty("--compare-pct", clamped + "%");
    if (handle) {
      handle.style.left = clamped + "%";
      handle.setAttribute("aria-valuenow", String(Math.round(clamped)));
      handle.setAttribute(
        "aria-valuetext",
        Math.round(clamped) + " percent raw grain, " + Math.round(100 - clamped) + " percent cooked rice"
      );
    }
    if (divider) divider.style.left = clamped + "%";
    if (range) range.value = String(Math.round(clamped));
  }

  function initComparisonSliderDrag() {
    const box = document.getElementById("compare-box");
    const handle = document.getElementById("compare-handle");
    if (!box || box.dataset.dragWired) return;
    box.dataset.dragWired = "1";

    let dragging = false;
    let activePointerId = null;

    function updateFromPointer(clientX) {
      const rect = box.getBoundingClientRect();
      if (rect.width <= 0) return;
      const pct = ((clientX - rect.left) / rect.width) * 100;
      setComparisonPercent(pct);
    }

    function endDrag(e) {
      if (!dragging) return;
      dragging = false;
      if (e && activePointerId !== null && typeof box.releasePointerCapture === "function") {
        try {
          if (box.hasPointerCapture && box.hasPointerCapture(activePointerId)) {
            box.releasePointerCapture(activePointerId);
          }
        } catch (err) {}
      }
      activePointerId = null;
    }

    box.addEventListener("pointerdown", function (e) {
      dragging = true;
      activePointerId = e.pointerId;
      if (typeof box.setPointerCapture === "function") {
        try { box.setPointerCapture(e.pointerId); } catch (err) {}
      }
      updateFromPointer(e.clientX);
    });

    box.addEventListener("pointermove", function (e) {
      if (!dragging || (activePointerId !== null && e.pointerId !== activePointerId)) return;
      updateFromPointer(e.clientX);
    });

    box.addEventListener("pointerup", endDrag);
    box.addEventListener("pointercancel", endDrag);
    box.addEventListener("lostpointercapture", endDrag);
    window.addEventListener("blur", function () {
      dragging = false;
      activePointerId = null;
    });

    if (handle) {
      handle.addEventListener("keydown", function (e) {
        if (e.key === "ArrowLeft" || e.key === "ArrowDown") {
          e.preventDefault();
          setComparisonPercent(currentComparePct - 5);
        } else if (e.key === "ArrowRight" || e.key === "ArrowUp") {
          e.preventDefault();
          setComparisonPercent(currentComparePct + 5);
        } else if (e.key === "Home") {
          e.preventDefault();
          setComparisonPercent(5);
        } else if (e.key === "End") {
          e.preventDefault();
          setComparisonPercent(95);
        }
      });
    }
  }

  /* LIFECYCLE */
  function mountProduct() {
    const prod = getActiveProduct();
    if (!prod) return;
    activeProductId = prod.id;
    activeProductSizeKg = 25;
    activeMediaMode = "photo";
    activeRecipeTab = "video";
    savedFacadeHTML = "";
    prodMiniCups = 2;
    prodMiniTexture = "Fluffy";

    wireProdHeroVideo();
    setProdMediaMode("photo", true);
    wireRecipeTabs();

    updateProdMiniPot();
    setComparisonPercent(50);
    initComparisonSliderDrag();
    if (global.RiceMotion) {
      global.RiceMotion.syncGlideTracks(document.getElementById("main-content"), false);
    }
  }

  function unmountProduct() {
    resetRecipeYouTubePlayer();
    if (global.Pot3DStudio && typeof global.Pot3DStudio.dispose === "function") {
      global.Pot3DStudio.dispose(document.getElementById("prod-mini-pot-holder"));
    }
    const heroVid = document.getElementById("prod-hero-video");
    if (heroVid) {
      try { heroVid.pause(); } catch (e) {}
    }
    const recipeVid = document.getElementById("prod-recipe-video-el");
    if (recipeVid) {
      try { recipeVid.pause(); } catch (e) {}
    }
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.product = { mount: mountProduct, unmount: unmountProduct };

  global.setProdPageSize = setProdPageSize;
  global.setProdMediaMode = setProdMediaMode;
  global.toggleProdHeroVideo = toggleProdHeroVideo;
  global.toggleProdHeroMute = toggleProdHeroMute;
  global.addCurrentProductToCart = addCurrentProductToCart;
  global.scrollToCookingGuide = scrollToCookingGuide;
  global.selectRecipeTab = selectRecipeTab;
  global.loadRecipeYouTubePlayer = loadRecipeYouTubePlayer;
  global.askButilFromProduct = askButilFromProduct;
  global.changeProdMiniCups = changeProdMiniCups;
  global.setProdMiniTexture = setProdMiniTexture;
  global.setComparisonPercent = setComparisonPercent;
})(window);
