/* Rice Kitchen Controller: Water Calculator, Takal/US Cup Toggle, Live Pot Preview & Dish Pairing */
(function (global) {
  const STATE_STORAGE_KEY = "ricemill_kitchen_state_v1";
  const DEFAULT_VARIETY = "super_sinandomeng";
  const DEFAULT_CUPS = 2;
  const DEFAULT_TEXTURE = "Fluffy";
  const DEFAULT_CUP_ML = 240;

  let kitchenCups = DEFAULT_CUPS;
  let kitchenTexture = DEFAULT_TEXTURE;
  let kitchenCupMl = DEFAULT_CUP_ML;
  let activeDishFilter = "all";
  let kitchenCookInterval = null;
  let isCookingSimRunning = false;

  function getProducts() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.products) || [];
  }

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  function saveKitchenState() {
    try {
      const sel = document.getElementById("kitchen-variety-select");
      const payload = {
        variety: (sel && sel.value) || DEFAULT_VARIETY,
        cups: kitchenCups,
        texture: kitchenTexture,
        cupMl: kitchenCupMl,
        filter: activeDishFilter
      };
      sessionStorage.setItem(STATE_STORAGE_KEY, JSON.stringify(payload));
    } catch (e) {}
  }

  function loadKitchenState() {
    try {
      const raw = sessionStorage.getItem(STATE_STORAGE_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === "object" ? parsed : null;
    } catch (e) {
      return null;
    }
  }

  function setPotStageState(label, stateKey, progressPct) {
    const statusEl = document.getElementById("kitchen-pot-status");
    const wrapEl = document.getElementById("kitchen-pot-progress-wrap");
    const barEl = document.getElementById("kitchen-pot-progressbar");
    const fillEl = document.getElementById("kitchen-pot-progress-fill");
    const clamped = global.clamp(Number(progressPct) || 0, 0, 100);

    if (statusEl) {
      statusEl.textContent = label;
      statusEl.setAttribute("data-state", stateKey);
    }
    if (wrapEl) {
      wrapEl.hidden = stateKey === "ready";
    }
    if (fillEl) {
      fillEl.style.width = clamped + "%";
    }
    if (barEl) {
      barEl.setAttribute("aria-valuenow", String(Math.round(clamped)));
    }
  }

  function syncCookingControls() {
    const startBtn = document.getElementById("kitchen-start-cook-btn");
    const skipBtn = document.getElementById("kitchen-skip-cook-btn");
    const resetBtn = document.getElementById("kitchen-reset-btn");
    const sel = document.getElementById("kitchen-variety-select");
    const resultCard = document.getElementById("kitchen-cook-result");
    const isResultVisible = Boolean(resultCard && !resultCard.hidden);

    if (startBtn) {
      startBtn.textContent = isCookingSimRunning ? "Stop Preview" : "Preview Cooking";
      startBtn.setAttribute("aria-pressed", isCookingSimRunning ? "true" : "false");
    }
    if (skipBtn) {
      skipBtn.hidden = !isCookingSimRunning;
    }

    const currentVariety = (sel && sel.value) || DEFAULT_VARIETY;
    const isAtDefaults =
      currentVariety === DEFAULT_VARIETY &&
      kitchenCups === DEFAULT_CUPS &&
      kitchenTexture === DEFAULT_TEXTURE &&
      kitchenCupMl === DEFAULT_CUP_ML &&
      !isCookingSimRunning &&
      !isResultVisible;

    if (resetBtn) {
      resetBtn.disabled = isAtDefaults;
    }
  }

  function syncSoundButton() {
    const btn = document.getElementById("sound-toggle-btn");
    if (!btn || typeof global.isSoundMuted !== "function") return;
    const muted = global.isSoundMuted();
    btn.textContent = muted ? "Sound: Off" : "Sound: On";
    btn.classList.toggle("btn-active", !muted);
    btn.setAttribute("aria-pressed", muted ? "false" : "true");
  }

  function clearKitchenTimers() {
    if (kitchenCookInterval) {
      clearInterval(kitchenCookInterval);
      kitchenCookInterval = null;
    }
    isCookingSimRunning = false;
  }

  function cancelActiveSimulationIfAny() {
    if (!isCookingSimRunning) return;
    clearKitchenTimers();
    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");
    if (timerReadout) timerReadout.textContent = "";
    if (resultCard) resultCard.hidden = true;
    setPotStageState("Ready", "ready", 0);
  }

  function changeKitchenCups(delta) {
    const prev = kitchenCups;
    kitchenCups = global.clamp(kitchenCups + delta, 1, 10);
    const display = document.getElementById("kitchen-cups-display");
    if (display) {
      display.textContent = kitchenCups + (kitchenCups === 1 ? " cup" : " cups");
      if (kitchenCups !== prev && global.RiceMotion) {
        global.RiceMotion.pulse(display, delta > 0 ? "anim-tick-up" : "anim-tick-down");
      }
    }
    updateKitchenCalc(true);
  }

  function setKitchenCupMl(ml) {
    kitchenCupMl = Number(ml) === 180 ? 180 : 240;
    const track = document.getElementById("kitchen-cup-unit-toggle");
    const btns = document.querySelectorAll("#kitchen-cup-unit-toggle button");
    for (let i = 0; i < btns.length; i++) {
      const isSelected = Number(btns[i].getAttribute("data-cup-ml")) === kitchenCupMl;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
    if (track && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(track, true);
    }
    updateKitchenCalc(true);
  }

  function setKitchenTexture(tex) {
    const normalized = tex === "Sticky" ? "Firm" : tex;
    kitchenTexture = normalized;
    const track = document.getElementById("kitchen-texture-btns");
    const btns = document.querySelectorAll("#kitchen-texture-btns button");
    for (let i = 0; i < btns.length; i++) {
      const btnKey = btns[i].getAttribute("data-texture") || btns[i].textContent.trim();
      const isSelected = btnKey === kitchenTexture;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
    if (track && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(track, true);
    }
    updateKitchenCalc(true);
  }

  function updateKitchenCalc(animateValues) {
    cancelActiveSimulationIfAny();

    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || DEFAULT_VARIETY;
    const products = getProducts();
    const prod = products.find(function (p) { return p.id === prodId; }) || products[0];
    const calc = global.computeWater(prodId, kitchenCups, kitchenTexture, kitchenCupMl);

    const ratioEl = document.getElementById("kitchen-res-ratio");
    const waterEl = document.getElementById("kitchen-res-water");
    const timeEl = document.getElementById("kitchen-res-time");
    const tipEl = document.getElementById("kitchen-variety-tip");
    const bestForEl = document.getElementById("kitchen-variety-bestfor");
    const porridgeNoteEl = document.getElementById("kitchen-porridge-note");
    const potNameEl = document.getElementById("kitchen-pot-variety-name");
    const potLinkEl = document.getElementById("kitchen-pot-shop-link");
    const decBtn = document.getElementById("kitchen-cups-dec");
    const incBtn = document.getElementById("kitchen-cups-inc");
    const display = document.getElementById("kitchen-cups-display");
    const motion = global.RiceMotion;

    if (display) display.textContent = kitchenCups + (kitchenCups === 1 ? " cup" : " cups");
    if (decBtn) decBtn.disabled = kitchenCups <= 1;
    if (incBtn) incBtn.disabled = kitchenCups >= 10;

    const shouldAnimate = animateValues !== false;
    const nextRatioText = "1 : " + calc.ratio;
    const nextTimeText = calc.minutes + " mins";
    if (ratioEl) {
      const ratioChanged = ratioEl.textContent !== nextRatioText;
      ratioEl.textContent = nextRatioText;
      if (shouldAnimate && ratioChanged && motion) motion.pulse(ratioEl, "anim-metric-refresh");
    }
    if (waterEl) {
      if (shouldAnimate && motion) {
        motion.animateNumber(waterEl, calc.waterMl, function (v) {
          return calc.waterCups + " cups (" + Math.round(v) + " ml)";
        }, 240);
      } else {
        waterEl._animNumCurrent = calc.waterMl;
        waterEl.textContent = calc.waterCups + " cups (" + calc.waterMl + " ml)";
      }
    }
    if (timeEl) {
      const timeChanged = timeEl.textContent !== nextTimeText;
      timeEl.textContent = nextTimeText;
      if (shouldAnimate && timeChanged && motion) motion.pulse(timeEl, "anim-metric-refresh");
    }
    if (tipEl && prod) tipEl.textContent = prod.tip;
    if (bestForEl && prod) bestForEl.textContent = "Best for " + prod.bestFor;
    if (porridgeNoteEl && prod) {
      const isPorridgeVariety = /arroz\s*caldo|champorado/i.test(String(prod.bestFor || ""));
      porridgeNoteEl.hidden = !isPorridgeVariety;
      if (isPorridgeVariety) {
        porridgeNoteEl.textContent =
          "Steamed ratio — add extra broth or water while simmering for " + prod.bestFor + ".";
      }
    }
    if (potNameEl && prod) potNameEl.textContent = prod.name;
    if (potLinkEl && prod) potLinkEl.href = "shop.php?variety=" + encodeURIComponent(prod.id);

    const resultCard = document.getElementById("kitchen-cook-result");
    const timerReadout = document.getElementById("kitchen-timer-readout");
    if (resultCard) resultCard.hidden = true;
    if (timerReadout) timerReadout.textContent = "";
    setPotStageState("Ready", "ready", 0);

    global.renderPotSVG(document.getElementById("kitchen-pot-holder"), calc, kitchenCups, {
      isBoiling: false,
      cookProgress: 0,
      phase: "ready",
      texture: kitchenTexture
    });
    syncCookingControls();
    saveKitchenState();
  }

  function finishKitchenCooking(prodId, cupsAtRun, textureAtRun, cupMlAtRun) {
    clearKitchenTimers();
    const calc = global.computeWater(prodId, cupsAtRun, textureAtRun, cupMlAtRun);
    const potHolder = document.getElementById("kitchen-pot-holder");
    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");
    const resultDesc = document.getElementById("kitchen-result-desc");
    const resultVisualSlot = document.getElementById("kitchen-result-visual-slot");

    setPotStageState("Cooked!", "cooked", 100);
    if (timerReadout) timerReadout.textContent = "Cooked!";
    global.renderPotSVG(potHolder, calc, cupsAtRun, {
      isBoiling: false,
      cookProgress: 1,
      phase: "cooked",
      texture: textureAtRun
    });

    const texNotes = {
      Firm: "Firm, separate finish: restrained hydration keeps each kernel crisp and distinct—ideal for sinangag and pilaf.",
      Fluffy: "Fluffy finish: balanced steam yields light, tender kernels that lift cleanly with a fork.",
      Soft: "Soft, moist finish: extra hydration creates pillowy grains suited to bowls, soups, and comforting ulam."
    };
    if (resultDesc) resultDesc.textContent = texNotes[textureAtRun] || texNotes.Fluffy;
    if (resultVisualSlot) {
      const mediaTex = textureAtRun === "Firm" ? "Fluffy" : textureAtRun;
      resultVisualSlot.replaceChildren(global.makeVisual("cooked", {
        texture: mediaTex,
        ratio: "16x9",
        mediaKey: "cooked-" + mediaTex
      }));
    }
    if (resultCard) resultCard.hidden = false;
    syncCookingControls();
  }

  function startKitchenCooking() {
    global.playClick();

    // Clicking while already running stops cleanly
    if (isCookingSimRunning) {
      cancelActiveSimulationIfAny();
      updateKitchenCalc();
      return;
    }

    clearKitchenTimers();

    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || DEFAULT_VARIETY;
    const cupsAtRun = kitchenCups;
    const textureAtRun = kitchenTexture;
    const cupMlAtRun = kitchenCupMl;
    const calc = global.computeWater(prodId, cupsAtRun, textureAtRun, cupMlAtRun);
    const potHolder = document.getElementById("kitchen-pot-holder");
    const potCard = document.getElementById("kitchen-pot-card");
    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");

    if (resultCard) resultCard.hidden = true;

    // On mobile/tablet stacked layouts, bring the pot card into view so the animation is visible
    if (potCard && window.innerWidth <= 960) {
      potCard.scrollIntoView({ behavior: isReducedMotion() ? "auto" : "smooth", block: "nearest" });
    }

    // Under prefers-reduced-motion, jump straight to cooked result cleanly
    if (isReducedMotion()) {
      finishKitchenCooking(prodId, cupsAtRun, textureAtRun, cupMlAtRun);
      return;
    }

    isCookingSimRunning = true;
    const totalMs = 6000;
    const startedAt = Date.now();
    let lastBubbleSec = 0;

    global.renderPotSVG(potHolder, calc, cupsAtRun, {
      isBoiling: true,
      cookProgress: 0.04,
      phase: "simmering",
      texture: textureAtRun
    });
    syncCookingControls();
    setPotStageState("Simmering...", "simmering", 5);
    if (timerReadout) timerReadout.textContent = "Simmering: 6s left";
    global.playBubble();

    kitchenCookInterval = setInterval(function () {
      const elapsedMs = Date.now() - startedAt;
      const progress = global.clamp(elapsedMs / totalMs, 0, 1);
      const pct = Math.round(progress * 100);
      const remainingSec = Math.max(0, Math.ceil((totalMs - elapsedMs) / 1000));
      const elapsedSec = Math.floor(elapsedMs / 1000);

      if (progress >= 1) {
        finishKitchenCooking(prodId, cupsAtRun, textureAtRun, cupMlAtRun);
        return;
      }

      let stageLabel = "Simmering...";
      let stageKey = "simmering";
      if (progress >= 0.72) {
        stageLabel = "Steaming...";
        stageKey = "steaming";
      } else if (progress >= 0.25) {
        stageLabel = "Absorbing water...";
        stageKey = "simmering";
      }

      setPotStageState(stageLabel, stageKey, pct);
      if (timerReadout) {
        timerReadout.textContent = stageLabel.replace("...", "") + ": " + remainingSec + "s left";
      }

      global.renderPotSVG(potHolder, calc, cupsAtRun, {
        isBoiling: true,
        cookProgress: progress,
        phase: stageKey,
        texture: textureAtRun
      });

      if (elapsedSec > lastBubbleSec && progress < 0.85) {
        lastBubbleSec = elapsedSec;
        global.playBubble();
      }
    }, 100);
  }

  function skipKitchenCooking() {
    if (!isCookingSimRunning) return;
    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || DEFAULT_VARIETY;
    finishKitchenCooking(prodId, kitchenCups, kitchenTexture, kitchenCupMl);
  }

  function resetKitchenCooking() {
    clearKitchenTimers();
    kitchenCups = DEFAULT_CUPS;
    kitchenTexture = DEFAULT_TEXTURE;
    kitchenCupMl = DEFAULT_CUP_ML;

    const sel = document.getElementById("kitchen-variety-select");
    if (sel) sel.value = DEFAULT_VARIETY;

    const unitBtns = document.querySelectorAll("#kitchen-cup-unit-toggle button");
    for (let i = 0; i < unitBtns.length; i++) {
      const isSelected = Number(unitBtns[i].getAttribute("data-cup-ml")) === DEFAULT_CUP_ML;
      unitBtns[i].classList.toggle("btn-active", isSelected);
      unitBtns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }

    const texBtns = document.querySelectorAll("#kitchen-texture-btns button");
    for (let i = 0; i < texBtns.length; i++) {
      const isSelected = (texBtns[i].getAttribute("data-texture") || "") === DEFAULT_TEXTURE;
      texBtns[i].classList.toggle("btn-active", isSelected);
      texBtns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }

    if (global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(document.getElementById("kitchen-cup-unit-toggle"), true);
      global.RiceMotion.updateGlideTrack(document.getElementById("kitchen-texture-btns"), true);
    }

    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");
    if (timerReadout) timerReadout.textContent = "";
    if (resultCard) resultCard.hidden = true;
    setPotStageState("Ready", "ready", 0);
    updateKitchenCalc(true);
  }

  function filterKitchenDishes(filterId, silent) {
    activeDishFilter = filterId || "all";
    const bar = document.getElementById("kitchen-filter-bar");
    const btns = document.querySelectorAll("#kitchen-filter-bar button");
    let activeLabel = "";
    for (let i = 0; i < btns.length; i++) {
      const isSelected = btns[i].getAttribute("data-filter") === activeDishFilter;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
      if (isSelected) {
        activeLabel = btns[i].textContent.trim();
        if (bar && activeDishFilter !== "all") {
          const leftTarget = Math.max(0, btns[i].offsetLeft - 24);
          try { bar.scrollTo({ left: leftTarget, behavior: silent ? "auto" : "smooth" }); } catch (e) {}
        }
      }
    }
    if (bar && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(bar, !silent);
    }

    const cards = document.querySelectorAll("#kitchen-dishes-grid .dish-card");
    const applyCardFilter = function () {
      let visibleCount = 0;
      for (let i = 0; i < cards.length; i++) {
        const pid = cards[i].getAttribute("data-product-id");
        const isMatch = activeDishFilter === "all" || pid === activeDishFilter;
        cards[i].hidden = !isMatch;
        cards[i].classList.toggle("highlighted", activeDishFilter !== "all" && isMatch);
        cards[i].classList.remove("dimmed");
        if (isMatch) visibleCount += 1;
      }

      const statusBar = document.getElementById("kitchen-filter-status");
      const statusText = document.getElementById("kitchen-filter-status-text");
      if (statusBar && statusText) {
        if (activeDishFilter === "all") {
          statusBar.hidden = true;
          statusText.textContent = "";
        } else {
          statusBar.hidden = false;
          statusText.textContent =
            "Showing " + visibleCount + (visibleCount === 1 ? " dish" : " dishes") + " paired with " + activeLabel;
        }
      }
    };

    if (!silent && !isReducedMotion() && typeof document.startViewTransition === "function" && cards.length > 0) {
      for (let i = 0; i < cards.length; i++) {
        const pid = (cards[i].getAttribute("data-product-id") || String(i)).replace(/[^a-zA-Z0-9_-]/g, "");
        cards[i].style.viewTransitionName = "dish-card-" + pid;
      }
      document.documentElement.classList.add("vt-filter-active");
      const vt = document.startViewTransition(applyCardFilter);
      const cleanup = function () {
        document.documentElement.classList.remove("vt-filter-active");
        for (let i = 0; i < cards.length; i++) {
          cards[i].style.viewTransitionName = "";
        }
      };
      vt.finished.then(cleanup, cleanup);
    } else {
      applyCardFilter();
      if (!silent && !isReducedMotion()) {
        for (let i = 0; i < cards.length; i++) {
          if (!cards[i].hidden && typeof cards[i].animate === "function") {
            cards[i].animate(
              [
                { opacity: 0.4, transform: "translateY(8px) scale(0.985)" },
                { opacity: 1, transform: "translateY(0) scale(1)" }
              ],
              { duration: 260, easing: "cubic-bezier(0.16, 1, 0.3, 1)" }
            );
          }
        }
      }
    }

    saveKitchenState();
  }

  function askButilFromKitchen() {
    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || DEFAULT_VARIETY;
    const products = getProducts();
    const prod = products.find(function (p) { return p.id === prodId; }) || products[0];
    const varietyName = (prod && prod.name) || "this rice";
    const cupWord = kitchenCups === 1 ? "cup" : "cups";
    const prompt =
      "I'm cooking " +
      kitchenCups +
      " " +
      cupWord +
      " of " +
      varietyName +
      " (" +
      kitchenTexture +
      "). How should I adjust the water for stovetop kaldero, newly harvested rice, or porridge?";

    if (typeof global.prefillChatPrompt === "function") {
      global.prefillChatPrompt(prompt);
    } else if (typeof global.toggleChatWidget === "function") {
      global.toggleChatWidget(true);
    }
  }

  function openButilFromKitchenDishes() {
    if (typeof global.toggleChatWidget === "function") {
      global.toggleChatWidget(true);
    }
  }

  function syncDishFilterToSelected() {
    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || DEFAULT_VARIETY;
    filterKitchenDishes(prodId);
    const section = document.getElementById("kitchen-dishes-section");
    if (section) {
      section.scrollIntoView({ behavior: isReducedMotion() ? "auto" : "smooth", block: "start" });
    }
  }

  function loadVarietyInKitchen(productId) {
    const sel = document.getElementById("kitchen-variety-select");
    if (sel && productId) {
      sel.value = productId;
      updateKitchenCalc();
      const guide = document.querySelector(".kitchen-guide-card");
      if (guide) {
        guide.scrollIntoView({ behavior: isReducedMotion() ? "auto" : "smooth", block: "nearest" });
      }
    }
  }

  function hydrateDishVisuals() {
    const slots = document.querySelectorAll("[data-kitchen-dish-id]");
    for (let i = 0; i < slots.length; i++) {
      const el = slots[i];
      const dishId = el.getAttribute("data-kitchen-dish-id");
      const dishName = el.getAttribute("data-kitchen-dish-name") || dishId;
      el.replaceChildren(global.makeVisual("dish", {
        dishId: dishId,
        label: dishName,
        ratio: "16x9",
        mediaKey: "dish-" + dishId
      }));
    }
  }

  function mountKitchen() {
    clearKitchenTimers();
    const saved = loadKitchenState();

    kitchenCups = saved && Number(saved.cups) >= 1 && Number(saved.cups) <= 10 ? Number(saved.cups) : DEFAULT_CUPS;
    kitchenTexture = saved && (saved.texture === "Firm" || saved.texture === "Fluffy" || saved.texture === "Soft") ? saved.texture : DEFAULT_TEXTURE;
    kitchenCupMl = saved && Number(saved.cupMl) === 180 ? 180 : DEFAULT_CUP_ML;
    activeDishFilter = saved && typeof saved.filter === "string" ? saved.filter : "all";

    const sel = document.getElementById("kitchen-variety-select");
    if (sel && saved && saved.variety) {
      const exists = Array.prototype.some.call(sel.options, function (opt) { return opt.value === saved.variety; });
      if (exists) sel.value = saved.variety;
    }

    const unitBtns = document.querySelectorAll("#kitchen-cup-unit-toggle button");
    for (let i = 0; i < unitBtns.length; i++) {
      const isSelected = Number(unitBtns[i].getAttribute("data-cup-ml")) === kitchenCupMl;
      unitBtns[i].classList.toggle("btn-active", isSelected);
      unitBtns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }

    const texBtns = document.querySelectorAll("#kitchen-texture-btns button");
    for (let i = 0; i < texBtns.length; i++) {
      const isSelected = (texBtns[i].getAttribute("data-texture") || "") === kitchenTexture;
      texBtns[i].classList.toggle("btn-active", isSelected);
      texBtns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }

    setPotStageState("Ready", "ready", 0);
    syncSoundButton();
    hydrateDishVisuals();
    updateKitchenCalc(false);
    filterKitchenDishes(activeDishFilter, true);
    if (global.RiceMotion) {
      global.RiceMotion.syncGlideTracks(document.getElementById("main-content"), false);
      global.RiceMotion.initScrollSettlers(document);
    }
  }

  function unmountKitchen() {
    clearKitchenTimers();
    if (global.Pot3DStudio && typeof global.Pot3DStudio.dispose === "function") {
      global.Pot3DStudio.dispose(document.getElementById("kitchen-pot-holder"));
    }
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.kitchen = { mount: mountKitchen, unmount: unmountKitchen };

  global.changeKitchenCups = changeKitchenCups;
  global.setKitchenCupMl = setKitchenCupMl;
  global.setKitchenTexture = setKitchenTexture;
  global.updateKitchenCalc = updateKitchenCalc;
  global.startKitchenCooking = startKitchenCooking;
  global.skipKitchenCooking = skipKitchenCooking;
  global.resetKitchenCooking = resetKitchenCooking;
  global.filterKitchenDishes = filterKitchenDishes;
  global.syncDishFilterToSelected = syncDishFilterToSelected;
  global.askButilFromKitchen = askButilFromKitchen;
  global.openButilFromKitchenDishes = openButilFromKitchenDishes;
  global.loadVarietyInKitchen = loadVarietyInKitchen;
})(window);
