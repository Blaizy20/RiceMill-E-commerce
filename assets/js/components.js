/* Shared Interactive Components: Pot SVG, Water Calculator, Cook Clip Simulator, Cart Drawer & Modals */
(function (global) {
  let toastTimeout = null;
  let millerVoiceOn = false;
  let activeOverlay = null;
  let lastFocusedElement = null;

  function showToast(message) {
    const el = document.getElementById("site-toast");
    if (!el) return;
    el.textContent = message;
    el.classList.add("show");
    if (toastTimeout) clearTimeout(toastTimeout);
    toastTimeout = setTimeout(function () {
      el.classList.remove("show");
    }, 2600);
  }

  function toggleMediaNotes() {
    const active = document.body.classList.toggle("show-media-notes");
    const btn = document.getElementById("media-notes-btn");
    if (btn) btn.classList.toggle("btn-active", active);
  }

  /* FOCUS TRAP FOR MODALS & CART DRAWER */
  function getFocusableElements(container) {
    if (!container) return [];
    const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.prototype.slice.call(container.querySelectorAll(selector)).filter(function (el) {
      return el.offsetParent !== null;
    });
  }

  function activateOverlayFocus(container, preferredFocusEl) {
    lastFocusedElement = document.activeElement;
    activeOverlay = container;
    if (container) {
      container.removeAttribute("inert");
      const target = preferredFocusEl || getFocusableElements(container)[0];
      if (target && typeof target.focus === "function") {
        setTimeout(function () { target.focus(); }, 20);
      }
    }
  }

  function releaseOverlayFocus(container) {
    if (container) {
      container.setAttribute("inert", "");
    }
    if (activeOverlay === container) {
      activeOverlay = null;
    }
    if (lastFocusedElement && typeof lastFocusedElement.focus === "function") {
      const toRestore = lastFocusedElement;
      lastFocusedElement = null;
      toRestore.focus();
    }
  }

  window.addEventListener("keydown", function (e) {
    if (e.key === "Tab" && activeOverlay) {
      const focusables = getFocusableElements(activeOverlay);
      if (focusables.length === 0) return;
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (e.shiftKey) {
        if (document.activeElement === first || !activeOverlay.contains(document.activeElement)) {
          e.preventDefault();
          last.focus();
        }
      } else {
        if (document.activeElement === last || !activeOverlay.contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      }
    } else if (e.key === "Escape") {
      if (activeOverlay && activeOverlay.id === "cart-drawer") toggleCartDrawer(false);
    }
  });

  /* WATER RATIO CALCULATOR (supports 180 ml Filipino takal & 240 ml US cup, dynamic cook time) */
  function computeWater(productId, cups, texture, cupMlOverride) {
    const data = global.RICEMILL_DATA || {};
    const ratios = data.ratios || {};
    const texAdj = data.textureAdjust || { Firm: -0.1, Fluffy: 0, Soft: 0.15, Sticky: -0.1 };
    const cupMl = Number(cupMlOverride) === 180 ? 180 : (Number(cupMlOverride) || data.cupMl || 240);

    const baseObj = ratios[productId] || ratios.super_sinandomeng || { ratio: 1.25, cookMinutes: 18 };
    const adj = typeof texAdj[texture] === "number" ? texAdj[texture] : 0;
    const ratio = Number((baseObj.ratio + adj).toFixed(2));
    const waterCups = Number((cups * ratio).toFixed(2));
    const waterMl = Math.round(waterCups * cupMl);
    const batchDelta = Math.round((cups - 2) * 1.25);
    const texDelta = texture === "Soft" ? 2 : (texture === "Firm" ? -1 : 0);
    const minutes = global.clamp(baseObj.cookMinutes + batchDelta + texDelta, 14, 34);

    return {
      ratio: ratio,
      waterCups: waterCups,
      waterMl: waterMl,
      cupMl: cupMl,
      minutes: minutes
    };
  }

  function computeSackPrice(basePricePerKg, sizeKg) {
    const normalized = Number(sizeKg) === 50 ? 50 : 25;
    const raw = basePricePerKg * normalized;
    if (normalized === 50) return Math.round(raw * 0.90);
    return Math.round(raw);
  }

  function formatPeso(amount) {
    const num = Math.round(Number(amount || 0) * 100) / 100;
    const hasDec = Math.abs(num - Math.floor(num)) > 0.001;
    return "₱" + num.toLocaleString("en-PH", {
      minimumFractionDigits: hasDec ? 2 : 0,
      maximumFractionDigits: hasDec ? 2 : 0
    });
  }

  /* SHARED ANIMATED POT (upgrades to real-time 3D WebGL pot when supported, with 2D SVG fallback) */
  function renderPotSVG(container, calc, cups, isBoiling) {
    if (!container) return;

    if (global.Pot3DStudio && typeof global.Pot3DStudio.render === "function") {
      const rendered3D = global.Pot3DStudio.render(container, calc, cups, isBoiling);
      if (rendered3D) return;
    } else {
      container._pendingPot3D = { calc: calc, cups: cups, isBoiling: Boolean(isBoiling) };
      container.setAttribute("data-pot3d-pending", "1");
    }

    const potTopY = 54;
    const potBottomY = 198;
    const maxInteriorHeight = potBottomY - potTopY - 10;
    const cupFraction = global.clamp((cups - 1) / 9, 0, 1);
    const riceHeight = Math.round((0.12 + cupFraction * 0.34) * maxInteriorHeight);
    const riceY = potBottomY - riceHeight;
    const waterRatioSpan = global.clamp((calc.waterMl - 220) / 3800, 0, 1);
    const waterAboveHeight = Math.round((0.11 + waterRatioSpan * 0.36) * maxInteriorHeight);
    const waterY = Math.max(potTopY + 8, riceY - waterAboveHeight);
    const waterTotalHeight = potBottomY - waterY;
    const bubbleY1 = Math.round(global.clamp(riceY - Math.max(6, waterAboveHeight * 0.32), waterY + 8, riceY - 4));
    const bubbleY2 = Math.round(global.clamp(riceY - Math.max(8, waterAboveHeight * 0.48), waterY + 8, riceY - 4));
    const bubbleY3 = Math.round(global.clamp(riceY - Math.max(6, waterAboveHeight * 0.25), waterY + 8, riceY - 4));

    let svg = container.querySelector("svg.shared-pot-svg");
    if (!svg) {
      container.innerHTML =
        '<svg class="shared-pot-svg" viewBox="0 0 384 232" role="img" aria-label="Animated rice cooking pot showing rice bed and water level">' +
          '<defs>' +
            '<clipPath id="pot-interior-clip"><rect x="38" y="56" width="176" height="142" rx="12"/></clipPath>' +
          '</defs>' +
          '<g class="pot-steam-group" style="display:none;">' +
            '<path class="anim-steam-1" d="M88 42 Q82 24 92 10" stroke="#1F4E3D" stroke-width="2.8" fill="none" stroke-linecap="round" opacity="0.72"/>' +
            '<path class="anim-steam-2" d="M126 38 Q120 18 130 5" stroke="#1F4E3D" stroke-width="2.8" fill="none" stroke-linecap="round" opacity="0.82"/>' +
            '<path class="anim-steam-3" d="M164 42 Q158 24 168 10" stroke="#1F4E3D" stroke-width="2.8" fill="none" stroke-linecap="round" opacity="0.72"/>' +
          '</g>' +
          '<ellipse cx="126" cy="212" rx="94" ry="9.5" fill="rgba(28, 33, 30, 0.08)"/>' +
          '<path d="M18 76 H36 M216 76 H234" stroke="#1C211E" stroke-width="5.2" stroke-linecap="round"/>' +
          '<rect x="36" y="54" width="180" height="146" rx="16" fill="#FFFFFF" stroke="#1C211E" stroke-width="3"/>' +
          '<g clip-path="url(#pot-interior-clip)">' +
            '<rect class="pot-water-rect" x="38" y="' + waterY + '" width="176" height="' + waterTotalHeight + '" fill="#CFE3D8"/>' +
            '<line class="pot-water-meniscus" x1="38" y1="' + waterY + '" x2="214" y2="' + waterY + '" stroke="#1F4E3D" stroke-width="1.8" opacity="0.6"/>' +
            '<g class="pot-bubbles-group" style="display:none;">' +
              '<circle class="cook-bubble-1" cx="88" cy="' + bubbleY1 + '" r="4.2" fill="#1F4E3D" opacity="0.75"/>' +
              '<circle class="cook-bubble-2" cx="126" cy="' + bubbleY2 + '" r="4.8" fill="#1F4E3D" opacity="0.8"/>' +
              '<circle class="cook-bubble-3" cx="164" cy="' + bubbleY3 + '" r="4.2" fill="#1F4E3D" opacity="0.75"/>' +
            '</g>' +
            '<rect class="pot-rice-rect" x="38" y="' + riceY + '" width="176" height="' + riceHeight + '" fill="#EDE2CC"/>' +
            '<line class="pot-rice-surface" x1="38" y1="' + riceY + '" x2="214" y2="' + riceY + '" stroke="#C89B3C" stroke-width="2.2" opacity="0.85"/>' +
            '<g class="pot-rice-grains" fill="#FCF9F2" opacity="0.9">' +
              '<ellipse cx="66" cy="186" rx="6" ry="2.4" transform="rotate(-12 66 186)"/>' +
              '<ellipse cx="94" cy="189" rx="6" ry="2.4" transform="rotate(14 94 189)"/>' +
              '<ellipse cx="126" cy="185" rx="6" ry="2.4" transform="rotate(-6 126 185)"/>' +
              '<ellipse cx="158" cy="189" rx="6" ry="2.4" transform="rotate(16 158 189)"/>' +
              '<ellipse cx="186" cy="186" rx="6" ry="2.4" transform="rotate(-15 186 186)"/>' +
              '<ellipse cx="110" cy="178" rx="5.5" ry="2.1" transform="rotate(8 110 178)"/>' +
              '<ellipse cx="144" cy="179" rx="5.5" ry="2.1" transform="rotate(-10 144 179)"/>' +
            '</g>' +
          '</g>' +
          '<path d="M32 54 H220" stroke="#1C211E" stroke-width="3.8" stroke-linecap="round"/>' +
          '<g class="pot-level-line" style="transform: translateY(' + waterY + 'px);">' +
            '<line x1="216" y1="0" x2="238" y2="0" stroke="#1F4E3D" stroke-width="1.8" stroke-dasharray="3 3"/>' +
            '<circle cx="216" cy="0" r="3.2" fill="#1F4E3D"/>' +
            '<rect x="240" y="-18" width="136" height="36" rx="9" fill="#1F4E3D"/>' +
            '<text class="pot-level-text-top" x="308" y="-2" text-anchor="middle" font-size="12.5" font-weight="700" fill="#FFFFFF"></text>' +
            '<text class="pot-level-text-sub" x="308" y="12" text-anchor="middle" font-size="10.5" font-weight="500" fill="#D5E4DC"></text>' +
          '</g>' +
          '<g class="pot-rice-callout" style="transform: translateY(' + Math.round(riceY + riceHeight / 2) + 'px);">' +
            '<line x1="216" y1="0" x2="238" y2="0" stroke="#C89B3C" stroke-width="1.8" stroke-dasharray="3 3"/>' +
            '<circle cx="216" cy="0" r="3" fill="#C89B3C"/>' +
            '<text class="pot-rice-label-text" x="244" y="4" font-size="11.5" font-weight="600" fill="#5A635C"></text>' +
          '</g>' +
        '</svg>';
      svg = container.querySelector("svg.shared-pot-svg");
    }

    const waterRect = svg.querySelector(".pot-water-rect");
    const waterMeniscus = svg.querySelector(".pot-water-meniscus");
    const riceRect = svg.querySelector(".pot-rice-rect");
    const riceSurface = svg.querySelector(".pot-rice-surface");
    const levelGroup = svg.querySelector(".pot-level-line");
    const levelTop = svg.querySelector(".pot-level-text-top");
    const levelSub = svg.querySelector(".pot-level-text-sub");
    const riceCallout = svg.querySelector(".pot-rice-callout");
    const riceLabel = svg.querySelector(".pot-rice-label-text");
    const steamGroup = svg.querySelector(".pot-steam-group");
    const bubblesGroup = svg.querySelector(".pot-bubbles-group");
    const b1 = svg.querySelector(".cook-bubble-1");
    const b2 = svg.querySelector(".cook-bubble-2");
    const b3 = svg.querySelector(".cook-bubble-3");

    waterRect.setAttribute("y", String(waterY));
    waterRect.setAttribute("height", String(waterTotalHeight));
    if (waterMeniscus) {
      waterMeniscus.setAttribute("y1", String(waterY));
      waterMeniscus.setAttribute("y2", String(waterY));
    }
    riceRect.setAttribute("y", String(riceY));
    riceRect.setAttribute("height", String(riceHeight));
    if (riceSurface) {
      riceSurface.setAttribute("y1", String(riceY));
      riceSurface.setAttribute("y2", String(riceY));
    }
    if (b1) b1.setAttribute("cy", String(bubbleY1));
    if (b2) b2.setAttribute("cy", String(bubbleY2));
    if (b3) b3.setAttribute("cy", String(bubbleY3));

    const waterBadgeY = Math.max(potTopY + 14, waterY);
    levelGroup.style.transform = "translateY(" + waterBadgeY + "px)";
    if (levelTop) levelTop.textContent = calc.waterCups + " cups water";
    if (levelSub) levelSub.textContent = calc.waterMl + " ml";

    const riceMidY = Math.max(waterBadgeY + 34, Math.min(potBottomY - 12, Math.round(riceY + riceHeight / 2)));
    if (riceCallout) riceCallout.style.transform = "translateY(" + riceMidY + "px)";
    if (riceLabel) riceLabel.textContent = cups + (cups === 1 ? " cup rice" : " cups rice");

    svg.setAttribute(
      "aria-label",
      "Cooking pot with " + cups + (cups === 1 ? " cup" : " cups") + " dry rice and " + calc.waterCups + " cups (" + calc.waterMl + " ml) water" + (isBoiling ? ", simmering" : "")
    );

    steamGroup.style.display = isBoiling ? "block" : "none";
    bubblesGroup.style.display = isBoiling ? "block" : "none";
  }

  /* COOK CLIP SIMULATOR */
  function getSceneSVG(scene) {
    if (scene === "rinse") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130" aria-hidden="true">' +
          '<line class="anim-fall-1" x1="85" y1="10" x2="85" y2="45" stroke="var(--accent)" stroke-width="3" stroke-linecap="round"/>' +
          '<line class="anim-fall-2" x1="110" y1="5" x2="110" y2="42" stroke="var(--accent)" stroke-width="3" stroke-linecap="round"/>' +
          '<line class="anim-fall-3" x1="135" y1="12" x2="135" y2="46" stroke="var(--accent)" stroke-width="3" stroke-linecap="round"/>' +
          '<path d="M55 65 L165 65 L148 112 Q110 120 72 112 Z" fill="var(--pot-body)" stroke="var(--pot-stroke)" stroke-width="2.5"/>' +
          '<circle cx="92" cy="95" r="4" fill="var(--svg-grain-dot)"/><circle cx="106" cy="98" r="4" fill="var(--svg-grain-dot)"/>' +
          '<circle cx="120" cy="94" r="4" fill="var(--svg-grain-dot)"/><circle cx="112" cy="88" r="4" fill="var(--svg-grain-dot)"/>' +
        '</svg>'
      );
    }
    if (scene === "cook") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130" aria-hidden="true">' +
          '<path class="anim-steam-1" d="M88 32 Q84 18 90 8" stroke="var(--accent)" stroke-width="2.5" fill="none"/>' +
          '<path class="anim-steam-2" d="M112 30 Q108 16 114 6" stroke="var(--accent)" stroke-width="2.5" fill="none"/>' +
          '<path class="anim-steam-3" d="M134 32 Q130 18 136 8" stroke="var(--accent)" stroke-width="2.5" fill="none"/>' +
          '<rect x="65" y="42" width="90" height="68" rx="6" fill="var(--pot-body)" stroke="var(--pot-stroke)" stroke-width="2.5"/>' +
          '<rect x="67" y="68" width="86" height="40" fill="var(--pot-water)"/>' +
          '<circle class="cook-bubble-1" cx="90" cy="98" r="4" fill="var(--accent)"/>' +
          '<circle class="cook-bubble-2" cx="112" cy="100" r="4.5" fill="var(--accent)"/>' +
          '<circle class="cook-bubble-3" cx="132" cy="96" r="4" fill="var(--accent)"/>' +
        '</svg>'
      );
    }
    if (scene === "mix") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130" aria-hidden="true">' +
          '<g class="anim-spoon">' +
            '<rect x="106" y="18" width="7" height="58" rx="3" fill="var(--text-muted)" stroke="var(--pot-stroke)" stroke-width="1.5"/>' +
            '<ellipse cx="110" cy="78" rx="14" ry="8" fill="var(--svg-grain-dot)" stroke="var(--pot-stroke)" stroke-width="1.5"/>' +
          '</g>' +
          '<path d="M52 70 L168 70 L150 114 Q110 122 70 114 Z" fill="var(--pot-body)" stroke="var(--pot-stroke)" stroke-width="2.5"/>' +
          '<circle class="anim-polish" cx="90" cy="96" r="5" fill="var(--svg-warm-grain)"/>' +
          '<circle class="anim-polish" cx="110" cy="99" r="5" fill="var(--accent)"/>' +
          '<circle class="anim-polish" cx="130" cy="95" r="5" fill="var(--svg-warm-grain)"/>' +
        '</svg>'
      );
    }
    if (scene === "stir") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130" aria-hidden="true">' +
          '<g class="anim-toss">' +
            '<circle cx="90" cy="58" r="4.5" fill="var(--accent)"/>' +
            '<circle cx="110" cy="50" r="4.5" fill="var(--pot-stroke)"/>' +
            '<circle cx="128" cy="56" r="4.5" fill="var(--accent)"/>' +
            '<path d="M120 35 L152 18" stroke="var(--pot-stroke)" stroke-width="3.5" stroke-linecap="round"/>' +
            '<polygon points="108,42 126,32 130,44" fill="var(--svg-grain-dot)" stroke="var(--pot-stroke)" stroke-width="1.5"/>' +
          '</g>' +
          '<path d="M48 78 L156 78 L142 104 L62 104 Z" fill="var(--pot-body)" stroke="var(--pot-stroke)" stroke-width="2.5"/>' +
          '<line x1="154" y1="82" x2="195" y2="72" stroke="var(--pot-stroke)" stroke-width="4" stroke-linecap="round"/>' +
        '</svg>'
      );
    }
    return (
      '<svg width="240" height="135" viewBox="0 0 220 130" aria-hidden="true">' +
        '<path class="anim-steam-1" d="M95 36 Q92 22 98 12" stroke="var(--accent)" stroke-width="2.5" fill="none"/>' +
        '<path class="anim-steam-2" d="M122 36 Q119 22 125 12" stroke="var(--accent)" stroke-width="2.5" fill="none"/>' +
        '<path d="M68 92 Q110 42 152 92 Z" fill="var(--pot-body)" stroke="var(--pot-stroke)" stroke-width="2.5"/>' +
        '<circle cx="96" cy="78" r="3.5" fill="var(--accent)"/>' +
        '<circle cx="112" cy="70" r="3.5" fill="var(--accent)"/>' +
        '<circle cx="124" cy="80" r="3.5" fill="var(--accent)"/>' +
        '<ellipse cx="110" cy="95" rx="64" ry="9" fill="var(--svg-plate)" stroke="var(--pot-stroke)" stroke-width="2"/>' +
      '</svg>'
    );
  }

  function clearCookClipTimer(containerElement) {
    if (!containerElement) return;
    if (containerElement._clipInterval) {
      clearInterval(containerElement._clipInterval);
      containerElement._clipInterval = null;
    }
    if (containerElement._clipTimeout) {
      clearTimeout(containerElement._clipTimeout);
      containerElement._clipTimeout = null;
    }
    if (containerElement._clipWatchdog) {
      clearTimeout(containerElement._clipWatchdog);
      containerElement._clipWatchdog = null;
    }
  }

  function renderCookClip(containerElement, dishId, options) {
    if (!containerElement) return;
    clearCookClipTimer(containerElement);
    global.cancelSpeech();

    const opts = options || {};
    const compactChecklist = Boolean(opts.compactChecklist);
    const dishes = (global.RICEMILL_DATA && global.RICEMILL_DATA.dishes) || {};
    const mediaFiles = (global.RICEMILL_DATA && global.RICEMILL_DATA.mediaFiles) || {};
    const dish = dishes[dishId] || dishes.sinangag;
    if (!dish) return;

    const dishPhoto = dish.photo || mediaFiles["dish-" + dish.id] || ("assets/img/dishes/" + dish.id + ".jpg");
    const recipeVideo = dish.recipeVideo || {};
    const steps = dish.steps || [];
    if (steps.length === 0) return;

    const state = {
      playing: false,
      currentStepIdx: 0,
      autoVoice: compactChecklist ? Boolean(global.speechSupported) : false,
      finished: false,
      stepProgress: 0,
      speaking: false,
      runId: 0
    };

    function estimateReadingMs(stepObj) {
      const words = String((stepObj.title || "") + " " + (stepObj.text || "")).trim().split(/\s+/).filter(Boolean).length;
      return Math.max(5500, Math.min(12000, words * 380));
    }

    let stepsListHTML = "";
    for (let i = 0; i < steps.length; i++) {
      stepsListHTML +=
        '<li>' +
          '<button type="button" class="clip-step-btn' + (i === 0 ? ' active' : '') + '" data-step-idx="' + i + '"' + (i === 0 ? ' aria-current="step"' : '') + '>' +
            '<span class="clip-step-num">' + (i + 1) + '</span>' +
            '<span class="clip-step-copy"><strong>' + steps[i].title + '</strong> &mdash; ' + steps[i].text + '</span>' +
          '</button>' +
        '</li>';
    }

    const stageCropClasses = ["step-crop-0", "step-crop-1", "step-crop-2", "step-crop-3", "step-crop-4"];

    const modalYoutubeHTML = recipeVideo.watchUrl
      ? '<a href="' + recipeVideo.watchUrl + '" target="_blank" rel="noopener noreferrer" class="btn-pill clip-yt-btn">Watch YouTube Tutorial <span aria-hidden="true">&#8599;</span></a>'
      : '';

    const modalFooterHTML = opts.showModalActions
      ? '<div class="clip-modal-actions">' +
          '<div class="clip-modal-actions-left">' +
            modalYoutubeHTML +
            '<button type="button" class="btn-pill clip-load-guide-btn">Load ' + dish.varietyName + ' in Calculator</button>' +
          '</div>' +
          '<a href="shop.php?variety=' + encodeURIComponent(dish.productId) + '" class="dish-shop-link clip-shop-grain-link">Shop ' + dish.varietyName + ' <span aria-hidden="true">&rarr;</span></a>' +
        '</div>'
      : '';

    if (compactChecklist) {
      containerElement.innerHTML =
        '<div class="cook-clip-wrapper cook-checklist-companion">' +
          '<div class="cook-checklist-header">' +
            '<div class="cook-checklist-heading">' +
              '<h3 class="section-heading-sm cook-checklist-title">Grain Prep Checklist &middot; ' + dish.varietyName + '</h3>' +
              '<p class="text-muted text-sm cook-checklist-sub">Tap any step to follow along, or use Read Aloud for hands-free cooking (reads every step in full).</p>' +
            '</div>' +
            '<div class="cook-checklist-controls">' +
              '<span class="checklist-step-status" aria-live="polite">Step 1 of ' + steps.length + '</span>' +
              '<button type="button" class="btn-pill clip-play-btn">' + (global.speechSupported ? 'Read Aloud' : 'Step Guide') + '</button>' +
              '<button type="button" class="clip-prev-btn checklist-nav-btn" aria-label="Previous step">&larr;</button>' +
              '<button type="button" class="clip-next-btn checklist-nav-btn" aria-label="Next step">&rarr;</button>' +
            '</div>' +
          '</div>' +
          '<ol class="clip-steps-list">' + stepsListHTML + '</ol>' +
        '</div>';
    } else {
      containerElement.innerHTML =
        '<div class="cook-clip-wrapper">' +
          '<div class="player-frame">' +
            '<div class="player-titlebar">' +
              '<strong>' + dish.name + ' &middot; ' + dish.varietyName + '</strong>' +
              '<span>5-Step Recipe Walkthrough</span>' +
            '</div>' +
            '<div class="player-aspect player-photo-stage">' +
              '<img class="player-stage-photo step-crop-0" src="' + dishPhoto + '" alt="' + dish.name + ' prepared with ' + dish.varietyName + '" loading="eager" decoding="async">' +
              '<div class="player-stage-scrim" aria-hidden="true"></div>' +
              '<div class="player-stage-top">' +
                '<span class="player-step-pill"><span class="player-live-dot" aria-hidden="true"></span><span class="player-step-pill-text">Step 1 of ' + steps.length + ' &middot; ' + steps[0].title + '</span></span>' +
              '</div>' +
              '<div class="player-subtitles" aria-live="polite"></div>' +
            '</div>' +
            '<div class="player-controls">' +
              '<button type="button" class="btn-primary clip-play-btn">Play Steps</button>' +
              '<button type="button" class="clip-prev-btn" aria-label="Previous step">&larr;</button>' +
              '<button type="button" class="clip-next-btn" aria-label="Next step">&rarr;</button>' +
              '<button type="button" class="clip-restart-btn">Restart</button>' +
              '<div class="clip-progress-bar" role="slider" tabindex="0" aria-label="Select recipe step" aria-valuemin="1" aria-valuemax="' + steps.length + '" aria-valuenow="1" aria-valuetext="Step 1 of ' + steps.length + '">' +
                '<div class="clip-progress-rail"><div class="clip-progress-fill"></div></div>' +
              '</div>' +
              '<span class="clip-time-label">Step 1 / ' + steps.length + '</span>' +
              '<button type="button" class="clip-voice-btn" aria-pressed="false">' + (global.speechSupported ? 'Auto Voice: Off' : 'Voice Unavailable') + '</button>' +
            '</div>' +
          '</div>' +
          '<ol class="clip-steps-list">' + stepsListHTML + '</ol>' +
          modalFooterHTML +
        '</div>';
    }

    const playerFrame = containerElement.querySelector(".player-frame");
    const stagePhoto = containerElement.querySelector(".player-stage-photo");
    const stepPillText = containerElement.querySelector(".player-step-pill-text");
    const checklistStatus = containerElement.querySelector(".checklist-step-status");
    const subtitleBox = containerElement.querySelector(".player-subtitles");
    const playBtn = containerElement.querySelector(".clip-play-btn");
    const prevBtn = containerElement.querySelector(".clip-prev-btn");
    const nextBtn = containerElement.querySelector(".clip-next-btn");
    const restartBtn = containerElement.querySelector(".clip-restart-btn");
    const progressBar = containerElement.querySelector(".clip-progress-bar");
    const progressFill = containerElement.querySelector(".clip-progress-fill");
    const timeLabel = containerElement.querySelector(".clip-time-label");
    const voiceBtn = containerElement.querySelector(".clip-voice-btn");
    const stepBtns = containerElement.querySelectorAll(".clip-step-btn");

    function updateUI(forceSceneRender) {
      const idx = global.clamp(state.currentStepIdx, 0, steps.length - 1);
      const stepObj = steps[idx];

      if (playerFrame) {
        playerFrame.classList.toggle("is-playing", state.playing);
      }

      if (forceSceneRender && stagePhoto) {
        for (let c = 0; c < stageCropClasses.length; c++) {
          stagePhoto.classList.remove(stageCropClasses[c]);
        }
        stagePhoto.classList.add(stageCropClasses[idx % stageCropClasses.length]);
      }

      if (stepPillText) {
        if (state.finished) {
          stepPillText.textContent = "Complete · Ready to Serve";
        } else {
          const statePrefix = state.playing ? (state.speaking ? "Speaking · " : "Playing · ") : "";
          stepPillText.textContent = statePrefix + "Step " + (idx + 1) + " of " + steps.length + " · " + stepObj.title;
        }
      }

      if (checklistStatus) {
        if (state.finished) {
          checklistStatus.textContent = "All " + steps.length + " steps done";
        } else {
          checklistStatus.textContent = (state.playing && state.speaking ? "Reading · " : "") + "Step " + (idx + 1) + " of " + steps.length;
        }
      }

      if (subtitleBox) {
        if (state.finished) {
          subtitleBox.innerHTML = "<strong>Finished:</strong> " + dish.name + " is ready to serve.";
        } else {
          subtitleBox.innerHTML = "<strong>Step " + (idx + 1) + " &mdash; " + stepObj.title + ":</strong> " + stepObj.text;
        }
      }

      if (playBtn) {
        if (compactChecklist) {
          if (state.playing) {
            playBtn.textContent = "Stop Reading";
            playBtn.classList.add("btn-active");
          } else {
            playBtn.textContent = state.finished ? "Read Again" : (global.speechSupported ? "Read Aloud" : "Auto-Advance");
            playBtn.classList.remove("btn-active");
          }
          playBtn.setAttribute("aria-pressed", state.playing ? "true" : "false");
        } else {
          playBtn.textContent = state.finished ? "Replay" : (state.playing ? "Pause" : "Play Steps");
        }
      }

      if (prevBtn) prevBtn.disabled = idx <= 0;
      if (nextBtn) nextBtn.disabled = idx >= steps.length - 1;

      if (progressFill && progressBar && timeLabel) {
        const overallPct = state.finished
          ? 100
          : global.clamp(((idx + state.stepProgress) / steps.length) * 100, 0, 100);
        progressFill.style.width = overallPct.toFixed(1) + "%";
        timeLabel.textContent = "Step " + (idx + 1) + " / " + steps.length;
        progressBar.setAttribute("aria-valuenow", String(idx + 1));
        progressBar.setAttribute("aria-valuetext", "Step " + (idx + 1) + " of " + steps.length + ": " + stepObj.title);
      }

      for (let i = 0; i < stepBtns.length; i++) {
        const isCurrent = i === idx && !state.finished;
        stepBtns[i].classList.toggle("active", isCurrent);
        stepBtns[i].classList.toggle("is-done", state.finished || i < idx);
        if (isCurrent) stepBtns[i].setAttribute("aria-current", "step");
        else stepBtns[i].removeAttribute("aria-current");
      }
    }

    function stopPlayback() {
      state.runId += 1;
      state.playing = false;
      state.speaking = false;
      clearCookClipTimer(containerElement);
      global.cancelSpeech();
      updateUI(false);
    }

    function advanceOrFinish(myRunId) {
      if (!containerElement.isConnected || !state.playing || myRunId !== state.runId) return;
      clearCookClipTimer(containerElement);
      state.speaking = false;

      if (state.currentStepIdx < steps.length - 1) {
        state.currentStepIdx += 1;
        state.stepProgress = 0;
        runActiveStep(myRunId);
      } else {
        state.stepProgress = 1;
        state.playing = false;
        state.finished = true;
        updateUI(false);
      }
    }

    function runActiveStep(myRunId) {
      if (!containerElement.isConnected || !state.playing || myRunId !== state.runId) return;
      clearCookClipTimer(containerElement);
      const stepObj = steps[state.currentStepIdx];
      state.stepProgress = 0;
      const estimatedMs = estimateReadingMs(stepObj);
      const startedAt = Date.now();

      // Smooth progress visual without EVER forcing speech cutoff
      containerElement._clipInterval = setInterval(function () {
        if (!containerElement.isConnected || !state.playing || myRunId !== state.runId) {
          clearCookClipTimer(containerElement);
          return;
        }
        const elapsedMs = Date.now() - startedAt;
        if (state.autoVoice && global.speechSupported) {
          // Ease progress up to 92% while speech finishes naturally
          state.stepProgress = Math.min(0.92, elapsedMs / estimatedMs);
        } else {
          state.stepProgress = Math.min(1, elapsedMs / estimatedMs);
        }
        updateUI(false);
      }, 150);

      if (state.autoVoice && global.speechSupported) {
        state.speaking = true;
        updateUI(true);

        const spoken = "Step " + (state.currentStepIdx + 1) + ", " + stepObj.title + ". " + stepObj.text;
        const scheduleNextAfterSpeech = function () {
          if (!containerElement.isConnected || !state.playing || myRunId !== state.runId) return;
          state.speaking = false;
          state.stepProgress = 1;
          updateUI(false);
          clearCookClipTimer(containerElement);
          containerElement._clipTimeout = setTimeout(function () {
            advanceOrFinish(myRunId);
          }, 650);
        };

        // Safety watchdog only if a browser TTS engine stalls without emitting onend
        containerElement._clipWatchdog = setTimeout(scheduleNextAfterSpeech, 25000);

        global.speakText(spoken, {
          onEnd: scheduleNextAfterSpeech,
          onError: function () {
            if (!containerElement.isConnected || !state.playing || myRunId !== state.runId) return;
            clearCookClipTimer(containerElement);
            state.speaking = false;
            containerElement._clipTimeout = setTimeout(function () {
              advanceOrFinish(myRunId);
            }, estimatedMs);
          }
        });
      } else {
        state.speaking = false;
        updateUI(true);
        containerElement._clipTimeout = setTimeout(function () {
          advanceOrFinish(myRunId);
        }, estimatedMs);
      }
    }

    function startPlayback(fromStart) {
      state.runId += 1;
      const myRunId = state.runId;
      if (fromStart || state.finished) {
        state.currentStepIdx = 0;
        state.finished = false;
      }
      state.stepProgress = 0;
      state.playing = true;
      runActiveStep(myRunId);
    }

    function goToStep(stepIdx, speakIfPaused) {
      const clamped = global.clamp(stepIdx, 0, steps.length - 1);
      const wasPlaying = state.playing;
      state.runId += 1;
      clearCookClipTimer(containerElement);
      global.cancelSpeech();
      state.currentStepIdx = clamped;
      state.stepProgress = 0;
      state.finished = false;
      state.speaking = false;

      if (wasPlaying) {
        state.playing = true;
        runActiveStep(state.runId);
      } else {
        updateUI(true);
        if (speakIfPaused && state.autoVoice && global.speechSupported) {
          const stepObj = steps[clamped];
          state.speaking = true;
          updateUI(false);
          global.speakText("Step " + (clamped + 1) + ", " + stepObj.title + ". " + stepObj.text, {
            onEnd: function () { state.speaking = false; updateUI(false); },
            onError: function () { state.speaking = false; updateUI(false); }
          });
        }
      }
    }

    if (playBtn) {
      playBtn.onclick = function () {
        global.playClick();
        if (state.playing) {
          stopPlayback();
        } else {
          startPlayback(state.finished);
        }
      };
    }

    if (prevBtn) {
      prevBtn.onclick = function () {
        global.playClick();
        goToStep(state.currentStepIdx - 1, compactChecklist && state.speaking);
      };
    }

    if (nextBtn) {
      nextBtn.onclick = function () {
        global.playClick();
        goToStep(state.currentStepIdx + 1, compactChecklist && state.speaking);
      };
    }

    if (restartBtn) {
      restartBtn.onclick = function () {
        global.playClick();
        startPlayback(true);
      };
    }

    if (voiceBtn) {
      if (!global.speechSupported) {
        voiceBtn.disabled = true;
        voiceBtn.title = "Speech synthesis is not supported in this browser";
      }
      voiceBtn.onclick = function () {
        if (!global.speechSupported) return;
        global.playClick();
        state.autoVoice = !state.autoVoice;
        voiceBtn.textContent = state.autoVoice ? "Auto Voice: On" : "Auto Voice: Off";
        voiceBtn.classList.toggle("btn-active", state.autoVoice);
        voiceBtn.setAttribute("aria-pressed", state.autoVoice ? "true" : "false");

        if (!state.autoVoice) {
          global.cancelSpeech();
          state.speaking = false;
          if (state.playing) {
            state.runId += 1;
            runActiveStep(state.runId);
          } else {
            updateUI(false);
          }
        } else if (state.playing) {
          state.runId += 1;
          runActiveStep(state.runId);
        } else {
          goToStep(state.currentStepIdx, true);
        }
      };
    }

    if (progressBar) {
      function seekFromClientX(clientX) {
        const rect = progressBar.getBoundingClientRect();
        if (rect.width <= 0) return;
        const ratio = global.clamp((clientX - rect.left) / rect.width, 0, 0.999);
        const targetIdx = Math.floor(ratio * steps.length);
        goToStep(targetIdx, false);
      }

      progressBar.addEventListener("pointerdown", function (e) {
        global.playClick();
        seekFromClientX(e.clientX);
      });

      progressBar.addEventListener("keydown", function (e) {
        if (e.key === "ArrowRight" || e.key === "ArrowUp") {
          e.preventDefault();
          goToStep(state.currentStepIdx + 1, false);
        } else if (e.key === "ArrowLeft" || e.key === "ArrowDown") {
          e.preventDefault();
          goToStep(state.currentStepIdx - 1, false);
        } else if (e.key === "Home") {
          e.preventDefault();
          goToStep(0, false);
        } else if (e.key === "End") {
          e.preventDefault();
          goToStep(steps.length - 1, false);
        } else if (e.key === " " || e.key === "Spacebar") {
          e.preventDefault();
          if (playBtn) playBtn.click();
        }
      });
    }

    const loadGuideBtn = containerElement.querySelector(".clip-load-guide-btn");
    if (loadGuideBtn) {
      loadGuideBtn.onclick = function () {
        global.playClick();
        if (typeof global.loadVarietyInKitchen === "function") {
          global.loadVarietyInKitchen(dish.productId);
        }
        closeKitchenClipModal();
      };
    }

    for (let i = 0; i < stepBtns.length; i++) {
      stepBtns[i].onclick = function () {
        global.playClick();
        const targetIdx = Number(this.getAttribute("data-step-idx"));
        goToStep(targetIdx, false);
      };
    }

    updateUI(true);
  }

  /* FLYING GRAIN ANIMATION TO CART */
  function animateGrainToCart(sourceButton) {
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const cartBtn = document.getElementById("cart-nav-btn");
    if (!sourceButton || !cartBtn) return;

    const startRect = sourceButton.getBoundingClientRect();
    const endRect = cartBtn.getBoundingClientRect();

    const flyer = document.createElement("div");
    flyer.className = "flying-grain";
    flyer.style.left = (startRect.left + startRect.width / 2) + "px";
    flyer.style.top = (startRect.top + startRect.height / 2) + "px";
    flyer.innerHTML =
      '<svg width="28" height="18" viewBox="0 0 28 18" aria-hidden="true">' +
        '<ellipse cx="14" cy="9" rx="11" ry="6" fill="#4f7a5a" stroke="#121212" stroke-width="1.5"/>' +
      '</svg>';
    document.body.appendChild(flyer);

    const dx = (endRect.left + endRect.width / 2) - (startRect.left + startRect.width / 2);
    const dy = (endRect.top + endRect.height / 2) - (startRect.top + startRect.height / 2);

    requestAnimationFrame(function () {
      flyer.style.transform = "translate(" + dx + "px, " + dy + "px) scale(0.4)";
      flyer.style.opacity = "0.2";
    });

    setTimeout(function () {
      if (flyer.parentNode) flyer.parentNode.removeChild(flyer);
    }, 680);
  }

  /* PHP SESSION-BACKED CART DRAWER */
  function renderCartDrawer(cartSummary) {
    const summary = cartSummary || { items: [], count: 0, subtotal: 0 };
    const container = document.getElementById("cart-items-container");
    const countEl = document.getElementById("nav-cart-count");
    const subtotalEl = document.getElementById("cart-subtotal-display");
    const placeBtn = document.getElementById("place-order-btn");

    if (countEl) countEl.textContent = String(summary.count || 0);
    if (subtotalEl) subtotalEl.textContent = formatPeso(summary.subtotal || 0);
    if (placeBtn) placeBtn.disabled = !summary.items || summary.items.length === 0;

    if (!container) return;
    if (!summary.items || summary.items.length === 0) {
      container.innerHTML = '<p class="cart-empty-msg">Your cart is empty. Add a 25 kg or 50 kg rice sack from the <a href="shop.php" class="cart-empty-link">Shop</a> to place an order.</p>';
      return;
    }

    let html = "";
    for (let i = 0; i < summary.items.length; i++) {
      const item = summary.items[i];
      html +=
        '<div class="cart-item-row">' +
          '<div class="cart-item-head">' +
            '<strong>' + item.productName + ' (' + item.sizeKg + ' kg)</strong>' +
            '<span class="tabular-nums">' + formatPeso(item.lineTotal) + '</span>' +
          '</div>' +
          '<div class="cart-item-actions">' +
            '<div class="inline-controls">' +
              '<button type="button" class="btn-stepper" onclick="changeCartItemQty(' + item.index + ', -1)" aria-label="Decrease quantity of ' + item.productName + '">-</button>' +
              '<span class="tabular-nums">Qty: ' + item.qty + '</span>' +
              '<button type="button" class="btn-stepper" onclick="changeCartItemQty(' + item.index + ', 1)" aria-label="Increase quantity of ' + item.productName + '">+</button>' +
            '</div>' +
            '<button type="button" onclick="removeCartItem(' + item.index + ')">Remove</button>' +
          '</div>' +
        '</div>';
    }
    container.innerHTML = html;
  }

  function postCartAction(payload) {
    return fetch("api/cart.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok && data.cart) {
          renderCartDrawer(data.cart);
          if (typeof global.invalidateRouteCache === "function") global.invalidateRouteCache();
        }
        return data;
      })
      .catch(function () {
        showToast("Could not update cart. Please check server connection.");
      });
  }

  function addToCart(productId, sizeKg, qty, sourceBtn) {
    global.playPour();
    if (sourceBtn) animateGrainToCart(sourceBtn);
    return postCartAction({
      action: "add",
      productId: productId,
      sizeKg: sizeKg,
      qty: qty || 1
    }).then(function (data) {
      if (data && data.ok) {
        const navCartBtn = document.getElementById("cart-nav-btn");
        if (navCartBtn) {
          navCartBtn.classList.remove("cart-bump");
          requestAnimationFrame(function () { navCartBtn.classList.add("cart-bump"); });
        }
        showToast("Added " + sizeKg + " kg sack to cart.");
      }
    });
  }

  function changeCartItemQty(index, delta) {
    global.playClick();
    return postCartAction({ action: "update", index: index, delta: delta });
  }

  function removeCartItem(index) {
    global.playClick();
    return postCartAction({ action: "remove", index: index });
  }

  function toggleCartDrawer(open) {
    const drawer = document.getElementById("cart-drawer");
    const backdrop = document.getElementById("cart-backdrop");
    const navBtn = document.getElementById("cart-nav-btn");
    if (drawer) drawer.classList.toggle("open", open);
    if (backdrop) backdrop.classList.toggle("open", open);
    if (navBtn) navBtn.setAttribute("aria-expanded", open ? "true" : "false");
    document.body.classList.toggle("modal-open", open);

    if (open) {
      if (typeof global.toggleChatWidget === "function") global.toggleChatWidget(false);
      activateOverlayFocus(drawer, document.getElementById("cart-close-btn"));
    } else {
      releaseOverlayFocus(drawer);
    }
  }

  function placeOrder() {
    const btn = document.getElementById("place-order-btn");
    if (btn && btn.disabled) return;
    if (btn) btn.disabled = true;
    global.playPour();

    fetch("api/checkout.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" }
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok && data.redirect) {
          if (typeof global.invalidateRouteCache === "function") global.invalidateRouteCache();
          toggleCartDrawer(false);
          if (typeof global.navigateTo === "function") {
            global.navigateTo(data.redirect, { force: true });
          } else {
            window.location.href = data.redirect;
          }
        } else {
          if (btn) btn.disabled = false;
          showToast((data && data.error) || "Unable to complete checkout.");
        }
      })
      .catch(function () {
        if (btn) btn.disabled = false;
        showToast("Checkout failed. Please try again.");
      });
  }

  /* SHARED NATIVE <dialog> MODALS WITH TOP-LAYER EXIT & LIGHT-DISMISS FALLBACKS */
  let supportsDisplayTransition;
  function canTransitionDisplay() {
    if (supportsDisplayTransition !== undefined) return supportsDisplayTransition;
    if (!(window.CSS && typeof window.CSS.supports === "function" && window.CSS.supports("transition-behavior", "allow-discrete")) || !document.body) {
      return false;
    }
    const probe = document.createElement("div");
    probe.style.cssText = "transition: display 1s allow-discrete !important; display: block;";
    document.body.appendChild(probe);
    getComputedStyle(probe).display;
    probe.style.display = "none";
    supportsDisplayTransition = getComputedStyle(probe).display === "block";
    probe.remove();
    return supportsDisplayTransition;
  }

  function supportsTopLayerExit() {
    return Boolean(window.CSS && typeof window.CSS.supports === "function" && window.CSS.supports("overlay", "auto") && canTransitionDisplay());
  }

  function closeTopLayerDialog(dialogEl) {
    if (!dialogEl || !dialogEl.open) return;
    if (supportsTopLayerExit()) {
      dialogEl.close();
      return;
    }
    if (dialogEl.hasAttribute("data-closing")) return;
    dialogEl.setAttribute("data-closing", "");
    const animations = typeof dialogEl.getAnimations === "function" ? dialogEl.getAnimations({ subtree: true }) : [];
    const finish = function () {
      if (!dialogEl.hasAttribute("data-closing")) return;
      dialogEl.removeAttribute("data-closing");
      if (dialogEl.open) dialogEl.close();
    };
    if (animations.length > 0) {
      Promise.race([
        Promise.allSettled(animations.map(function (a) { return a.finished; })),
        new Promise(function (resolve) { setTimeout(resolve, 450); })
      ]).then(finish);
    } else {
      finish();
    }
  }

  function cleanupKitchenClipModal() {
    const body = document.getElementById("kitchen-modal-clip-body");
    if (body) clearCookClipTimer(body);
    global.cancelSpeech();
  }

  function cleanupMillerModal() {
    millerVoiceOn = false;
    const btn = document.getElementById("miller-voice-btn");
    if (btn) {
      btn.textContent = "Auto Voice: Off";
      btn.classList.remove("btn-active");
    }
    global.cancelSpeech();
  }

  function openKitchenClipModal(dishId) {
    const modal = document.getElementById("kitchen-clip-modal");
    const body = document.getElementById("kitchen-modal-clip-body");
    const titleEl = document.getElementById("kitchen-modal-title");
    if (!modal || !body) return;
    if (typeof global.toggleChatWidget === "function") global.toggleChatWidget(false);
    const dishes = (global.RICEMILL_DATA && global.RICEMILL_DATA.dishes) || {};
    const dish = dishes[dishId];
    if (titleEl && dish) titleEl.textContent = dish.name + " · Recipe Walkthrough";
    modal.removeAttribute("data-closing");
    renderCookClip(body, dishId, { showModalActions: true });
    if (!modal.open && typeof modal.showModal === "function") {
      modal.showModal();
    }
  }

  function closeKitchenClipModal() {
    const modal = document.getElementById("kitchen-clip-modal");
    cleanupKitchenClipModal();
    closeTopLayerDialog(modal);
  }

  function openMillerModal() {
    const modal = document.getElementById("miller-modal");
    const vidSlot = document.getElementById("miller-modal-video-slot");
    const millSlot = document.getElementById("miller-modal-mill-slot");
    if (!modal || !vidSlot || !millSlot) return;

    modal.removeAttribute("data-closing");
    vidSlot.replaceChildren(global.makeVideoFrame("miller", {
      ratio: "16x9",
      mediaKey: "miller",
      durationSec: 45,
      initialSec: 12
    }));
    millSlot.replaceChildren(global.makeVisual("mill", {
      ratio: "4x3",
      mediaKey: "mill"
    }));
    if (!modal.open && typeof modal.showModal === "function") {
      modal.showModal();
    }
  }

  function closeMillerModal() {
    const modal = document.getElementById("miller-modal");
    cleanupMillerModal();
    closeTopLayerDialog(modal);
  }

  function initNativeDialogs() {
    const kitchenModal = document.getElementById("kitchen-clip-modal");
    const millerModal = document.getElementById("miller-modal");
    const dialogs = [kitchenModal, millerModal].filter(Boolean);

    if (kitchenModal && !kitchenModal.dataset.wired) {
      kitchenModal.dataset.wired = "1";
      kitchenModal.addEventListener("close", cleanupKitchenClipModal);
    }
    if (millerModal && !millerModal.dataset.wired) {
      millerModal.dataset.wired = "1";
      millerModal.addEventListener("close", cleanupMillerModal);
    }

    dialogs.forEach(function (dialog) {
      if (dialog.dataset.cancelWired) return;
      dialog.dataset.cancelWired = "1";
      dialog.addEventListener("cancel", function (event) {
        if (!supportsTopLayerExit()) {
          event.preventDefault();
          closeTopLayerDialog(dialog);
        }
      });
    });

    // Safari fallback for closedby="any" light dismiss
    if (typeof HTMLDialogElement !== "undefined" && !("closedBy" in HTMLDialogElement.prototype)) {
      const isOutside = function (e, dialog) {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      dialogs.forEach(function (dialog) {
        if (dialog.getAttribute("closedby") !== "any" || dialog.dataset.lightDismissWired) return;
        dialog.dataset.lightDismissWired = "1";
        let pressedOutside = false;
        dialog.addEventListener("pointerdown", function (e) {
          pressedOutside = isOutside(e, dialog);
        });
        dialog.addEventListener("pointerup", function (e) {
          if (pressedOutside && isOutside(e, dialog)) {
            closeTopLayerDialog(dialog);
          }
        });
      });
    }
  }

  function toggleMillerVoice() {
    global.playClick();
    millerVoiceOn = !millerVoiceOn;
    const btn = document.getElementById("miller-voice-btn");
    if (btn) {
      btn.textContent = millerVoiceOn ? "Auto Voice: On" : "Auto Voice: Off";
      btn.classList.toggle("btn-active", millerVoiceOn);
    }
    if (millerVoiceOn) {
      const quote = document.getElementById("miller-quote-text");
      if (quote) global.speakText(quote.textContent);
    } else {
      global.cancelSpeech();
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    initNativeDialogs();
    if (global.RICEMILL_DATA && global.RICEMILL_DATA.cart) {
      renderCartDrawer(global.RICEMILL_DATA.cart);
    }
  });

  global.showToast = showToast;
  global.toggleMediaNotes = toggleMediaNotes;
  global.computeWater = computeWater;
  global.computeSackPrice = computeSackPrice;
  global.formatPeso = formatPeso;
  global.renderPotSVG = renderPotSVG;
  global.clearCookClipTimer = clearCookClipTimer;
  global.renderCookClip = renderCookClip;
  global.animateGrainToCart = animateGrainToCart;
  global.renderCartDrawer = renderCartDrawer;
  global.addToCart = addToCart;
  global.changeCartItemQty = changeCartItemQty;
  global.removeCartItem = removeCartItem;
  global.toggleCartDrawer = toggleCartDrawer;
  global.placeOrder = placeOrder;
  global.openKitchenClipModal = openKitchenClipModal;
  global.closeKitchenClipModal = closeKitchenClipModal;
  global.openMillerModal = openMillerModal;
  global.closeMillerModal = closeMillerModal;
  global.toggleMillerVoice = toggleMillerVoice;
})(window);
