/* Shared Interactive Components: Pot SVG, Water Calculator, Cook Clip Simulator, Cart Drawer & Modals */
(function (global) {
  let toastTimeout = null;
  let millerVoiceOn = false;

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

  /* WATER RATIO CALCULATOR */
  function computeWater(productId, cups, texture) {
    const data = global.RICEMILL_DATA || {};
    const ratios = data.ratios || {};
    const texAdj = data.textureAdjust || { Fluffy: 0, Soft: 0.15, Sticky: -0.1 };
    const cupMl = data.cupMl || 240;

    const baseObj = ratios[productId] || ratios.jasmine || { ratio: 1.25, cookMinutes: 18 };
    const adj = typeof texAdj[texture] === "number" ? texAdj[texture] : 0;
    const ratio = Number((baseObj.ratio + adj).toFixed(2));
    const waterCups = Number((cups * ratio).toFixed(2));
    const waterMl = Math.round(waterCups * cupMl);
    const minutes = baseObj.cookMinutes;

    return {
      ratio: ratio,
      waterCups: waterCups,
      waterMl: waterMl,
      minutes: minutes
    };
  }

  function computeSackPrice(basePricePerKg, sizeKg) {
    const raw = basePricePerKg * sizeKg;
    if (sizeKg === 10) return Math.round(raw * 0.95);
    if (sizeKg === 25) return Math.round(raw * 0.90);
    return Math.round(raw);
  }

  /* SHARED ANIMATED POT SVG */
  function renderPotSVG(container, calc, cups, isBoiling) {
    if (!container) return;
    const maxPotHeight = 110;
    const potBottomY = 155;
    const fraction = global.clamp(calc.waterMl / 5000, 0.08, 0.95);
    const waterHeight = Math.round(fraction * maxPotHeight);
    const waterY = potBottomY - waterHeight;
    const riceHeight = Math.round(global.clamp(cups / 10, 0.08, 0.5) * 45);
    const riceY = potBottomY - riceHeight;

    let svg = container.querySelector("svg.shared-pot-svg");
    if (!svg) {
      container.innerHTML =
        '<svg class="shared-pot-svg" width="260" height="190" viewBox="0 0 260 190" aria-label="Animated rice cooking pot">' +
          '<g class="pot-steam-group" style="display:none;">' +
            '<path class="anim-steam-1" d="M95 36 Q90 20 98 8" stroke="#4f7a5a" stroke-width="2.5" fill="none" stroke-linecap="round"/>' +
            '<path class="anim-steam-2" d="M130 34 Q125 18 133 6" stroke="#4f7a5a" stroke-width="2.5" fill="none" stroke-linecap="round"/>' +
            '<path class="anim-steam-3" d="M165 36 Q160 20 168 8" stroke="#4f7a5a" stroke-width="2.5" fill="none" stroke-linecap="round"/>' +
          '</g>' +
          '<rect x="55" y="45" width="150" height="110" rx="8" fill="#f7f7f7" stroke="#262626" stroke-width="3"/>' +
          '<path d="M40 58 L55 58 M205 58 L220 58" stroke="#262626" stroke-width="4" stroke-linecap="round"/>' +
          '<rect class="pot-water-rect" x="57" y="' + waterY + '" width="146" height="' + waterHeight + '" fill="#cfe0d3"/>' +
          '<rect class="pot-rice-rect" x="57" y="' + riceY + '" width="146" height="' + riceHeight + '" fill="#e5e2d8" opacity="0.85"/>' +
          '<g class="pot-bubbles-group" style="display:none;">' +
            '<circle class="cook-bubble-1" cx="95" cy="140" r="4" fill="#4f7a5a"/>' +
            '<circle class="cook-bubble-2" cx="130" cy="145" r="5" fill="#4f7a5a"/>' +
            '<circle class="cook-bubble-3" cx="165" cy="142" r="4" fill="#4f7a5a"/>' +
          '</g>' +
          '<g class="pot-level-line" style="transform: translateY(' + waterY + 'px);">' +
            '<line x1="50" y1="0" x2="212" y2="0" stroke="#4f7a5a" stroke-width="2" stroke-dasharray="4 3"/>' +
            '<rect x="64" y="-18" width="132" height="16" rx="3" fill="#4f7a5a"/>' +
            '<text class="pot-level-text" x="130" y="-6" text-anchor="middle" font-size="10" font-weight="bold" fill="#ffffff"></text>' +
          '</g>' +
        '</svg>';
      svg = container.querySelector("svg.shared-pot-svg");
    }

    const waterRect = svg.querySelector(".pot-water-rect");
    const riceRect = svg.querySelector(".pot-rice-rect");
    const levelGroup = svg.querySelector(".pot-level-line");
    const levelText = svg.querySelector(".pot-level-text");
    const steamGroup = svg.querySelector(".pot-steam-group");
    const bubblesGroup = svg.querySelector(".pot-bubbles-group");

    waterRect.setAttribute("y", String(waterY));
    waterRect.setAttribute("height", String(waterHeight));
    riceRect.setAttribute("y", String(riceY));
    riceRect.setAttribute("height", String(riceHeight));
    levelGroup.style.transform = "translateY(" + waterY + "px)";
    levelText.textContent = calc.waterCups + " cups (" + calc.waterMl + " ml)";

    steamGroup.style.display = isBoiling ? "block" : "none";
    bubblesGroup.style.display = isBoiling ? "block" : "none";
  }

  /* COOK CLIP SIMULATOR */
  function getSceneSVG(scene) {
    if (scene === "rinse") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130">' +
          '<line class="anim-fall-1" x1="85" y1="10" x2="85" y2="45" stroke="#4f7a5a" stroke-width="3" stroke-linecap="round"/>' +
          '<line class="anim-fall-2" x1="110" y1="5" x2="110" y2="42" stroke="#4f7a5a" stroke-width="3" stroke-linecap="round"/>' +
          '<line class="anim-fall-3" x1="135" y1="12" x2="135" y2="46" stroke="#4f7a5a" stroke-width="3" stroke-linecap="round"/>' +
          '<path d="M55 65 L165 65 L148 112 Q110 120 72 112 Z" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
          '<circle cx="92" cy="95" r="4" fill="#888888"/><circle cx="106" cy="98" r="4" fill="#888888"/>' +
          '<circle cx="120" cy="94" r="4" fill="#888888"/><circle cx="112" cy="88" r="4" fill="#888888"/>' +
        '</svg>'
      );
    }
    if (scene === "cook") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130">' +
          '<path class="anim-steam-1" d="M88 32 Q84 18 90 8" stroke="#4f7a5a" stroke-width="2.5" fill="none"/>' +
          '<path class="anim-steam-2" d="M112 30 Q108 16 114 6" stroke="#4f7a5a" stroke-width="2.5" fill="none"/>' +
          '<path class="anim-steam-3" d="M134 32 Q130 18 136 8" stroke="#4f7a5a" stroke-width="2.5" fill="none"/>' +
          '<rect x="65" y="42" width="90" height="68" rx="6" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
          '<rect x="67" y="68" width="86" height="40" fill="#cfe0d3"/>' +
          '<circle class="cook-bubble-1" cx="90" cy="98" r="4" fill="#4f7a5a"/>' +
          '<circle class="cook-bubble-2" cx="112" cy="100" r="4.5" fill="#4f7a5a"/>' +
          '<circle class="cook-bubble-3" cx="132" cy="96" r="4" fill="#4f7a5a"/>' +
        '</svg>'
      );
    }
    if (scene === "mix") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130">' +
          '<g class="anim-spoon">' +
            '<rect x="106" y="18" width="7" height="58" rx="3" fill="#595959" stroke="#121212" stroke-width="1.5"/>' +
            '<ellipse cx="110" cy="78" rx="14" ry="8" fill="#8c8c8c" stroke="#121212" stroke-width="1.5"/>' +
          '</g>' +
          '<path d="M52 70 L168 70 L150 114 Q110 122 70 114 Z" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
          '<circle class="anim-polish" cx="90" cy="96" r="5" fill="#8c6d46"/>' +
          '<circle class="anim-polish" cx="110" cy="99" r="5" fill="#4f7a5a"/>' +
          '<circle class="anim-polish" cx="130" cy="95" r="5" fill="#8c6d46"/>' +
        '</svg>'
      );
    }
    if (scene === "stir") {
      return (
        '<svg width="240" height="135" viewBox="0 0 220 130">' +
          '<g class="anim-toss">' +
            '<circle cx="90" cy="58" r="4.5" fill="#4f7a5a"/>' +
            '<circle cx="110" cy="50" r="4.5" fill="#262626"/>' +
            '<circle cx="128" cy="56" r="4.5" fill="#4f7a5a"/>' +
            '<path d="M120 35 L152 18" stroke="#262626" stroke-width="3.5" stroke-linecap="round"/>' +
            '<polygon points="108,42 126,32 130,44" fill="#8c8c8c" stroke="#262626" stroke-width="1.5"/>' +
          '</g>' +
          '<path d="M48 78 L156 78 L142 104 L62 104 Z" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
          '<line x1="154" y1="82" x2="195" y2="72" stroke="#262626" stroke-width="4" stroke-linecap="round"/>' +
        '</svg>'
      );
    }
    return (
      '<svg width="240" height="135" viewBox="0 0 220 130">' +
        '<path class="anim-steam-1" d="M95 36 Q92 22 98 12" stroke="#4f7a5a" stroke-width="2.5" fill="none"/>' +
        '<path class="anim-steam-2" d="M122 36 Q119 22 125 12" stroke="#4f7a5a" stroke-width="2.5" fill="none"/>' +
        '<path d="M68 92 Q110 42 152 92 Z" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
        '<circle cx="96" cy="78" r="3.5" fill="#4f7a5a"/>' +
        '<circle cx="112" cy="70" r="3.5" fill="#4f7a5a"/>' +
        '<circle cx="124" cy="80" r="3.5" fill="#4f7a5a"/>' +
        '<ellipse cx="110" cy="95" rx="64" ry="9" fill="#d8d8d8" stroke="#262626" stroke-width="2"/>' +
      '</svg>'
    );
  }

  function clearCookClipTimer(containerElement) {
    if (containerElement && containerElement._clipInterval) {
      clearInterval(containerElement._clipInterval);
      containerElement._clipInterval = null;
    }
  }

  function renderCookClip(containerElement, dishId) {
    if (!containerElement) return;
    clearCookClipTimer(containerElement);
    global.cancelSpeech();

    const dishes = (global.RICEMILL_DATA && global.RICEMILL_DATA.dishes) || {};
    const dish = dishes[dishId] || dishes.sinangag;
    if (!dish) return;

    const steps = dish.steps;
    let totalSeconds = 0;
    const stepStartTimes = [];
    for (let i = 0; i < steps.length; i++) {
      stepStartTimes.push(totalSeconds);
      totalSeconds += steps[i].seconds;
    }

    const state = {
      playing: false,
      elapsed: 0,
      currentStepIdx: 0,
      autoVoice: false,
      finished: false,
      lastSpokenStep: -1
    };

    let stepsListHTML = "";
    for (let i = 0; i < steps.length; i++) {
      stepsListHTML +=
        '<li class="clip-step-item' + (i === 0 ? ' active' : '') + '" data-step-idx="' + i + '">' +
          '<strong>' + steps[i].title + ' (' + steps[i].seconds + 's):</strong> ' + steps[i].text +
        '</li>';
    }

    containerElement.innerHTML =
      '<div class="cook-clip-wrapper">' +
        '<div class="clip-dish-photo-slot"></div>' +
        '<div class="player-frame" data-media="Sample visual - will be replaced with real overhead recipe video of ' + dish.name + '">' +
          '<div class="player-titlebar">' +
            '<strong>' + dish.name + ' (' + dish.varietyName + ')</strong>' +
            '<span>Interactive Step-by-Step Recipe Clip</span>' +
          '</div>' +
          '<div class="player-aspect">' +
            '<div class="video-duration-badge">' + global.formatSeconds(totalSeconds) + '</div>' +
            '<div class="player-scene-stage"></div>' +
            '<div class="player-subtitles"></div>' +
          '</div>' +
          '<div class="player-controls">' +
            '<button type="button" class="btn-primary clip-play-btn">Play</button>' +
            '<button type="button" class="clip-restart-btn">Restart</button>' +
            '<div class="clip-progress-bar" role="slider" aria-label="Seek recipe step">' +
              '<div class="clip-progress-fill"></div>' +
            '</div>' +
            '<span class="clip-time-label" style="font-size:0.82rem; font-weight:600; min-width:74px;">0:00 / ' + global.formatSeconds(totalSeconds) + '</span>' +
            '<button type="button" class="clip-voice-btn">Auto Voice: Off</button>' +
          '</div>' +
        '</div>' +
        '<ol class="clip-steps-list">' + stepsListHTML + '</ol>' +
      '</div>';

    const photoSlot = containerElement.querySelector(".clip-dish-photo-slot");
    photoSlot.appendChild(global.makeVisual("dish", {
      dishId: dish.id,
      ratio: "16x9",
      mediaKey: "dish-" + dish.id,
      mediaNote: "Sample visual - will be replaced with overhead finished dish photo of " + dish.name
    }));

    const sceneStage = containerElement.querySelector(".player-scene-stage");
    const subtitleBox = containerElement.querySelector(".player-subtitles");
    const playBtn = containerElement.querySelector(".clip-play-btn");
    const restartBtn = containerElement.querySelector(".clip-restart-btn");
    const progressBar = containerElement.querySelector(".clip-progress-bar");
    const progressFill = containerElement.querySelector(".clip-progress-fill");
    const timeLabel = containerElement.querySelector(".clip-time-label");
    const voiceBtn = containerElement.querySelector(".clip-voice-btn");
    const stepItems = containerElement.querySelectorAll(".clip-step-item");

    function computeStepFromElapsed(elSec) {
      let idx = 0;
      for (let i = 0; i < steps.length; i++) {
        if (elSec >= stepStartTimes[i]) idx = i;
      }
      return idx;
    }

    function updateUI(forceSceneRender) {
      const idx = computeStepFromElapsed(state.elapsed);
      const stepChanged = (idx !== state.currentStepIdx) || forceSceneRender;
      state.currentStepIdx = idx;
      const stepObj = steps[idx];

      if (stepChanged) {
        sceneStage.innerHTML = getSceneSVG(stepObj.scene);
      }

      if (state.finished) {
        subtitleBox.innerHTML = "<strong>Finished:</strong> " + dish.name + " is ready to serve.";
        playBtn.textContent = "Replay";
      } else {
        subtitleBox.innerHTML = "<strong>Step " + (idx + 1) + " - " + stepObj.title + ":</strong> " + stepObj.text;
        playBtn.textContent = state.playing ? "Pause" : "Play";
      }

      const pct = global.clamp((state.elapsed / totalSeconds) * 100, 0, 100);
      progressFill.style.width = pct.toFixed(1) + "%";
      timeLabel.textContent = global.formatSeconds(state.elapsed) + " / " + global.formatSeconds(totalSeconds);

      for (let i = 0; i < stepItems.length; i++) {
        stepItems[i].classList.toggle("active", i === idx);
      }

      if (state.playing && state.autoVoice && state.lastSpokenStep !== idx && !state.finished) {
        state.lastSpokenStep = idx;
        global.speakText(stepObj.title + ". " + stepObj.text);
      }
    }

    function startInterval() {
      clearCookClipTimer(containerElement);
      containerElement._clipInterval = setInterval(function () {
        if (!state.playing) return;
        state.elapsed = Number((state.elapsed + 0.1).toFixed(2));
        if (state.elapsed >= totalSeconds) {
          state.elapsed = totalSeconds;
          state.playing = false;
          state.finished = true;
          clearCookClipTimer(containerElement);
        }
        updateUI(false);
      }, 100);
    }

    playBtn.onclick = function () {
      global.playClick();
      if (state.finished) {
        state.elapsed = 0;
        state.finished = false;
        state.lastSpokenStep = -1;
        state.playing = true;
        updateUI(true);
        startInterval();
        return;
      }
      state.playing = !state.playing;
      if (state.playing) {
        state.lastSpokenStep = -1;
        updateUI(false);
        startInterval();
      } else {
        clearCookClipTimer(containerElement);
        global.cancelSpeech();
        updateUI(false);
      }
    };

    restartBtn.onclick = function () {
      global.playClick();
      state.elapsed = 0;
      state.finished = false;
      state.lastSpokenStep = -1;
      state.playing = true;
      updateUI(true);
      startInterval();
    };

    voiceBtn.onclick = function () {
      global.playClick();
      state.autoVoice = !state.autoVoice;
      voiceBtn.textContent = state.autoVoice ? "Auto Voice: On" : "Auto Voice: Off";
      voiceBtn.classList.toggle("btn-active", state.autoVoice);
      if (!state.autoVoice) {
        global.cancelSpeech();
      } else if (state.playing) {
        state.lastSpokenStep = -1;
        updateUI(false);
      }
    };

    progressBar.onclick = function (e) {
      global.playClick();
      const rect = progressBar.getBoundingClientRect();
      const clickRatio = global.clamp((e.clientX - rect.left) / rect.width, 0, 0.99);
      const targetTime = clickRatio * totalSeconds;
      const targetStep = computeStepFromElapsed(targetTime);
      state.elapsed = stepStartTimes[targetStep];
      state.finished = false;
      state.lastSpokenStep = -1;
      updateUI(true);
    };

    for (let i = 0; i < stepItems.length; i++) {
      stepItems[i].onclick = function () {
        global.playClick();
        const stepIdx = Number(this.getAttribute("data-step-idx"));
        state.elapsed = stepStartTimes[stepIdx];
        state.finished = false;
        state.lastSpokenStep = -1;
        updateUI(true);
      };
    }

    updateUI(true);
  }

  /* FLYING GRAIN ANIMATION TO CART */
  function animateGrainToCart(sourceButton) {
    const cartBtn = document.getElementById("cart-nav-btn");
    if (!sourceButton || !cartBtn) return;

    const startRect = sourceButton.getBoundingClientRect();
    const endRect = cartBtn.getBoundingClientRect();

    const flyer = document.createElement("div");
    flyer.className = "flying-grain";
    flyer.style.left = (startRect.left + startRect.width / 2) + "px";
    flyer.style.top = (startRect.top + startRect.height / 2) + "px";
    flyer.innerHTML =
      '<svg width="28" height="18" viewBox="0 0 28 18">' +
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
    if (subtotalEl) subtotalEl.textContent = "PHP " + (summary.subtotal || 0);
    if (placeBtn) placeBtn.disabled = !summary.items || summary.items.length === 0;

    if (!container) return;
    if (!summary.items || summary.items.length === 0) {
      container.innerHTML = '<p style="color:var(--text-muted); text-align:center; margin-top:2rem;">Your cart is empty. Add a rice sack from the Shop to place an order.</p>';
      return;
    }

    let html = "";
    for (let i = 0; i < summary.items.length; i++) {
      const item = summary.items[i];
      html +=
        '<div class="card" style="padding:0.75rem;">' +
          '<div style="display:flex; justify-content:space-between; align-items:center;">' +
            '<strong>' + item.productName + ' (' + item.sizeKg + ' kg)</strong>' +
            '<span>PHP ' + item.lineTotal + '</span>' +
          '</div>' +
          '<div class="inline-controls" style="margin-top:0.5rem; justify-content:space-between;">' +
            '<div class="inline-controls">' +
              '<button type="button" onclick="changeCartItemQty(' + item.index + ', -1)" aria-label="Decrease quantity">-</button>' +
              '<span>Qty: ' + item.qty + '</span>' +
              '<button type="button" onclick="changeCartItemQty(' + item.index + ', 1)" aria-label="Increase quantity">+</button>' +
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
    if (drawer) drawer.classList.toggle("open", open);
    if (backdrop) backdrop.classList.toggle("open", open);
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
          window.location.href = data.redirect;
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

  /* SHARED MODALS */
  function openKitchenClipModal(dishId) {
    const modal = document.getElementById("kitchen-clip-modal");
    const body = document.getElementById("kitchen-modal-clip-body");
    if (!modal || !body) return;
    modal.classList.add("open");
    document.body.classList.add("modal-open");
    renderCookClip(body, dishId);
  }

  function closeKitchenClipModal() {
    const modal = document.getElementById("kitchen-clip-modal");
    const body = document.getElementById("kitchen-modal-clip-body");
    if (body) clearCookClipTimer(body);
    global.cancelSpeech();
    if (modal) modal.classList.remove("open");
    document.body.classList.remove("modal-open");
  }

  function openMillerModal() {
    const modal = document.getElementById("miller-modal");
    const vidSlot = document.getElementById("miller-modal-video-slot");
    const millSlot = document.getElementById("miller-modal-mill-slot");
    if (!modal || !vidSlot || !millSlot) return;

    vidSlot.innerHTML = "";
    millSlot.innerHTML = "";
    vidSlot.appendChild(global.makeVideoFrame("miller", {
      ratio: "16x9",
      mediaKey: "miller",
      durationSec: 45,
      initialSec: 12
    }));
    millSlot.appendChild(global.makeVisual("mill", {
      ratio: "4x3",
      mediaKey: "mill"
    }));
    modal.classList.add("open");
    document.body.classList.add("modal-open");
  }

  function closeMillerModal() {
    millerVoiceOn = false;
    const btn = document.getElementById("miller-voice-btn");
    if (btn) {
      btn.textContent = "Auto Voice: Off";
      btn.classList.remove("btn-active");
    }
    global.cancelSpeech();
    const modal = document.getElementById("miller-modal");
    if (modal) modal.classList.remove("open");
    document.body.classList.remove("modal-open");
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

  /* GLOBAL ESCAPE KEY & INITIAL CART HYDRATION */
  window.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      closeKitchenClipModal();
      closeMillerModal();
      toggleCartDrawer(false);
    }
  });

  document.addEventListener("DOMContentLoaded", function () {
    if (global.RICEMILL_DATA && global.RICEMILL_DATA.cart) {
      renderCartDrawer(global.RICEMILL_DATA.cart);
    }
  });

  global.showToast = showToast;
  global.toggleMediaNotes = toggleMediaNotes;
  global.computeWater = computeWater;
  global.computeSackPrice = computeSackPrice;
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
