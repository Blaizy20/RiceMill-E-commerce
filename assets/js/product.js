/* Product Page Controller: Size Switcher, Cook Clip, Mini Pot, Drag Comparison, Timeline & Miller */
(function (global) {
  let activeProductId = "super_sinandomeng";
  let activeProductSizeKg = 25;
  let prodMiniCups = 2;
  let prodMiniTexture = "Fluffy";

  function getActiveProduct() {
    const data = global.RICEMILL_DATA || {};
    if (data.activeProduct) return data.activeProduct;
    const products = data.products || [];
    return products.find(function (p) { return p.id === activeProductId; }) || products[0];
  }

  function renderProdHeaderVisual() {
    const slot = document.getElementById("prod-header-visual-slot");
    if (!slot) return;
    slot.replaceChildren(global.makeVideoFrame("sack", {
      variety: activeProductId,
      sizeKg: activeProductSizeKg,
      showWeightBadge: true,
      ratio: "4x3",
      mediaKey: "sack-" + activeProductId,
      durationSec: 20,
      initialSec: 5,
      eager: true,
      fetchPriority: "high"
    }));
  }

  function renderOriginTimeline() {
    const wrap = document.getElementById("prod-origin-timeline");
    if (!wrap) return;
    wrap.replaceChildren();

    const stepsData = [
      {
        step: "Step 1",
        title: "Farm",
        sub: "Partner Plots, Bulacan & Nueva Ecija - Oct 02",
        vType: "farm",
        vOpts: { ratio: "16x9", mediaKey: "farm", mediaNote: "Sample visual - will be replaced with partner farm field photo" }
      },
      {
        step: "Step 2",
        title: "Harvest",
        sub: "Reaped at 21% moisture - Oct 14",
        vType: "stage",
        vOpts: { stageIndex: 1, ratio: "16x9", mediaKey: "stage-1", mediaNote: "Sample visual - will be replaced with harvest batch photo" }
      },
      {
        step: "Step 3",
        title: "Milling",
        sub: "Jhosz Rice Mill, San Juan, Balagtas, Bulacan - Oct 18",
        vType: "mill",
        vOpts: { ratio: "16x9", mediaKey: "mill", mediaNote: "Sample visual - will be replaced with mill interior machinery photo" }
      },
      {
        step: "Step 4",
        title: "Packing",
        sub: "Sealed batch lot #JRM-204 - Oct 19",
        vType: "sack",
        vOpts: { variety: activeProductId, sizeKg: activeProductSizeKg, ratio: "16x9", mediaKey: "sack-" + activeProductId, mediaNote: "Sample visual - will be replaced with stamped batch sack photo" }
      }
    ];

    for (let i = 0; i < stepsData.length; i++) {
      const s = stepsData[i];
      const card = document.createElement("article");
      card.className = "card timeline-step";
      const vis = global.makeVisual(s.vType, s.vOpts);
      vis.classList.add("stack-sm");
      card.appendChild(vis);

      const txt = document.createElement("div");
      txt.innerHTML =
        '<div class="timeline-step-meta">' +
          '<h3 class="timeline-step-title">' + s.title + '</h3>' +
          '<span class="tag">' + s.step + '</span>' +
        '</div>' +
        '<p class="text-muted text-sm">' + s.sub + '</p>';
      card.appendChild(txt);
      wrap.appendChild(card);
    }

    wrap.classList.remove("timeline-animate");
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        wrap.classList.add("timeline-animate");
      });
    });
  }

  function setProdPageSize(sizeKg) {
    if (sizeKg !== 25 && sizeKg !== 50) return;
    activeProductSizeKg = sizeKg;
    const prod = getActiveProduct();
    if (!prod) return;

    const price = global.computeSackPrice(prod.basePricePerKg, sizeKg);
    const priceEl = document.getElementById("prod-price-display");
    const discEl = document.getElementById("prod-discount-note");
    const btns = document.querySelectorAll("#prod-size-btns button");

    if (priceEl) priceEl.textContent = "PHP " + price;
    if (discEl) {
      discEl.textContent = sizeKg === 50 ? "Includes 10% bulk sack discount" : "";
    }
    for (let i = 0; i < btns.length; i++) {
      const isSelected = Number(btns[i].getAttribute("data-size-kg")) === sizeKg;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }

    renderProdHeaderVisual();
    renderOriginTimeline();
  }

  function addCurrentProductToCart(btnEl) {
    global.addToCart(activeProductId, activeProductSizeKg, 1, btnEl);
  }

  function changeProdMiniCups(delta) {
    prodMiniCups = global.clamp(prodMiniCups + delta, 1, 10);
    const label = document.getElementById("prod-mini-cups-label");
    if (label) {
      label.textContent = prodMiniCups + (prodMiniCups === 1 ? " cup" : " cups");
    }
    updateProdMiniPot();
  }

  function setProdMiniTexture(tex) {
    prodMiniTexture = tex;
    const btns = document.querySelectorAll("#prod-mini-texture-btns button");
    for (let i = 0; i < btns.length; i++) {
      const isSelected = btns[i].textContent === tex;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
    updateProdMiniPot();
  }

  function updateProdMiniPot() {
    const calc = global.computeWater(activeProductId, prodMiniCups, prodMiniTexture);
    const summaryEl = document.getElementById("prod-mini-summary");
    if (summaryEl) {
      summaryEl.textContent =
        "Ratio 1 : " + calc.ratio + " | Water: " + calc.waterCups + " cups (" + calc.waterMl + " ml) | Cook time: " + calc.minutes + " mins";
    }
    global.renderPotSVG(document.getElementById("prod-mini-pot-holder"), calc, prodMiniCups, false);
  }

  function setComparisonPercent(pct) {
    const clamped = global.clamp(Number(pct), 5, 95);
    const rawLayer = document.getElementById("compare-raw-layer");
    const handle = document.getElementById("compare-handle");
    const range = document.getElementById("compare-range");
    if (rawLayer) rawLayer.style.width = clamped + "%";
    if (handle) handle.style.left = clamped + "%";
    if (range) range.value = String(Math.round(clamped));
  }

  function initComparisonSliderDrag() {
    const box = document.getElementById("compare-box");
    if (!box) return;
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
  }

  function mountProduct() {
    const prod = getActiveProduct();
    if (!prod) return;
    activeProductId = prod.id;
    activeProductSizeKg = 25;
    prodMiniCups = 2;
    prodMiniTexture = "Fluffy";

    renderProdHeaderVisual();
    global.renderCookClip(document.getElementById("prod-cook-clip-container"), prod.dishId);
    updateProdMiniPot();

    const rawLayer = document.getElementById("compare-raw-layer");
    const cookedLayer = document.getElementById("compare-cooked-layer");
    if (rawLayer && cookedLayer) {
      rawLayer.replaceChildren(global.makeVisual("grains", {
        variety: prod.id,
        ratio: "16x9",
        mediaKey: "grains-" + prod.id
      }));
      cookedLayer.replaceChildren(global.makeVisual("cooked", {
        variety: prod.id,
        texture: "Fluffy",
        ratio: "16x9",
        mediaKey: "cooked-Fluffy"
      }));
    }
    setComparisonPercent(50);
    initComparisonSliderDrag();
    renderOriginTimeline();

    const millerPrev = document.getElementById("prod-miller-preview-slot");
    if (millerPrev) {
      millerPrev.replaceChildren(global.makeVisual("miller", {
        ratio: "16x9",
        mediaKey: "miller"
      }));
    }
  }

  function unmountProduct() {
    const clip = document.getElementById("prod-cook-clip-container");
    if (clip && typeof global.clearCookClipTimer === "function") {
      global.clearCookClipTimer(clip);
    }
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.product = { mount: mountProduct, unmount: unmountProduct };

  global.setProdPageSize = setProdPageSize;
  global.addCurrentProductToCart = addCurrentProductToCart;
  global.changeProdMiniCups = changeProdMiniCups;
  global.setProdMiniTexture = setProdMiniTexture;
  global.setComparisonPercent = setComparisonPercent;
})(window);
