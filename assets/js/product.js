/* Product Page Controller: Size Switcher, Cook Clip, Mini Pot, Drag Comparison, Timeline & Miller */
(function (global) {
  let activeProductId = "jasmine";
  let activeProductSizeKg = 5;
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
    slot.innerHTML = "";
    slot.appendChild(global.makeVideoFrame("sack", {
      variety: activeProductId,
      sizeKg: activeProductSizeKg,
      ratio: "4x3",
      mediaKey: "sack-" + activeProductId,
      durationSec: 20,
      initialSec: 5
    }));
  }

  function renderOriginTimeline() {
    const wrap = document.getElementById("prod-origin-timeline");
    if (!wrap) return;
    wrap.innerHTML = "";

    const stepsData = [
      {
        step: "Step 1",
        title: "Farm",
        sub: "Partner Plots, Nueva Ecija - Oct 02",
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
        sub: "Single-pass rubber roll - Oct 18",
        vType: "mill",
        vOpts: { ratio: "16x9", mediaKey: "mill", mediaNote: "Sample visual - will be replaced with mill interior machinery photo" }
      },
      {
        step: "Step 4",
        title: "Packing",
        sub: "Sealed batch lot #RM-204 - Oct 19",
        vType: "sack",
        vOpts: { variety: activeProductId, sizeKg: activeProductSizeKg, ratio: "16x9", mediaKey: "sack-" + activeProductId, mediaNote: "Sample visual - will be replaced with stamped batch sack photo" }
      }
    ];

    for (let i = 0; i < stepsData.length; i++) {
      const s = stepsData[i];
      const card = document.createElement("div");
      card.className = "card timeline-step";
      const vis = global.makeVisual(s.vType, s.vOpts);
      vis.style.marginBottom = "0.65rem";
      card.appendChild(vis);

      const txt = document.createElement("div");
      txt.innerHTML =
        '<span class="tag">' + s.step + '</span>' +
        '<h4 style="margin-top:0.4rem;">' + s.title + '</h4>' +
        '<p style="font-size:0.85rem; color:var(--text-muted);">' + s.sub + '</p>';
      card.appendChild(txt);
      wrap.appendChild(card);
    }

    wrap.classList.remove("timeline-animate");
    void wrap.offsetWidth;
    wrap.classList.add("timeline-animate");
  }

  function setProdPageSize(sizeKg) {
    activeProductSizeKg = sizeKg;
    const prod = getActiveProduct();
    if (!prod) return;

    const price = global.computeSackPrice(prod.basePricePerKg, sizeKg);
    const priceEl = document.getElementById("prod-price-display");
    const discEl = document.getElementById("prod-discount-note");
    const btns = document.querySelectorAll("#prod-size-btns button");

    if (priceEl) priceEl.textContent = "PHP " + price;
    if (discEl) {
      discEl.textContent =
        sizeKg === 10 ? "Includes 5% bulk sack discount" :
        (sizeKg === 25 ? "Includes 10% bulk sack discount" : "");
    }
    for (let i = 0; i < btns.length; i++) {
      btns[i].classList.toggle("btn-active", btns[i].textContent.trim() === (sizeKg + " kg"));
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
      btns[i].classList.toggle("btn-active", btns[i].textContent === tex);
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

    function updateFromPointer(clientX) {
      const rect = box.getBoundingClientRect();
      if (rect.width <= 0) return;
      const pct = ((clientX - rect.left) / rect.width) * 100;
      setComparisonPercent(pct);
    }

    box.addEventListener("pointerdown", function (e) {
      dragging = true;
      updateFromPointer(e.clientX);
    });

    window.addEventListener("pointermove", function (e) {
      if (!dragging) return;
      updateFromPointer(e.clientX);
    });

    window.addEventListener("pointerup", function () {
      dragging = false;
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    const prod = getActiveProduct();
    if (!prod) return;
    activeProductId = prod.id;

    renderProdHeaderVisual();

    // Cook Clip Simulator
    global.renderCookClip(document.getElementById("prod-cook-clip-container"), prod.dishId);

    // Mini Water Tool
    updateProdMiniPot();

    // Raw vs Cooked Comparison Slider
    const rawLayer = document.getElementById("compare-raw-layer");
    const cookedLayer = document.getElementById("compare-cooked-layer");
    if (rawLayer && cookedLayer) {
      rawLayer.innerHTML = "";
      cookedLayer.innerHTML = "";
      rawLayer.appendChild(global.makeVisual("grains", {
        variety: prod.id,
        ratio: "16x9",
        mediaKey: "grains-" + prod.id
      }));
      cookedLayer.appendChild(global.makeVisual("cooked", {
        variety: prod.id,
        texture: "Fluffy",
        ratio: "16x9",
        mediaKey: "cooked-Fluffy"
      }));
    }
    setComparisonPercent(50);
    initComparisonSliderDrag();

    // Batch Origin Timeline
    renderOriginTimeline();

    // Meet the Miller preview
    const millerPrev = document.getElementById("prod-miller-preview-slot");
    if (millerPrev) {
      millerPrev.innerHTML = "";
      millerPrev.appendChild(global.makeVisual("miller", {
        ratio: "16x9",
        mediaKey: "miller"
      }));
    }
  });

  global.setProdPageSize = setProdPageSize;
  global.addCurrentProductToCart = addCurrentProductToCart;
  global.changeProdMiniCups = changeProdMiniCups;
  global.setProdMiniTexture = setProdMiniTexture;
  global.setComparisonPercent = setComparisonPercent;
})(window);
