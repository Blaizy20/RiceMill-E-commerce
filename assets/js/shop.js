/* Shop Page Controller: 25/50 kg Pricing, Lightweight Video Preview Toggle & Cart Actions */
(function (global) {
  const selectedShopSizes = {
    super_sinandomeng: 25,
    arroz_pandan: 25,
    buko_pandan: 25,
    alliah_jade: 25,
    trishia_premium: 25,
    jasmine_denorado: 25
  };

  function normalizeSackSize(sizeKg) {
    return Number(sizeKg) === 50 ? 50 : 25;
  }

  function getProducts() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.products) || [];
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

  function stopShopPreview(productId) {
    const mediaBox = document.getElementById("shop-media-" + productId);
    const videoEl = document.getElementById("shop-preview-video-" + productId);
    const btn = document.getElementById("shop-preview-btn-" + productId);
    if (!mediaBox || !videoEl || !btn) return;

    try { videoEl.pause(); } catch (e) {}
    videoEl.hidden = true;
    mediaBox.setAttribute("data-preview-active", "false");
    btn.setAttribute("aria-pressed", "false");
    btn.classList.remove("is-active");
    btn.innerHTML =
      '<svg class="shop-preview-icon" width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">' +
        '<polygon points="2,1 9,5 2,9" fill="currentColor"/>' +
      '</svg>' +
      '<span class="shop-preview-label">Preview</span>';
  }

  function stopAllShopPreviews(exceptId) {
    const products = getProducts();
    for (let i = 0; i < products.length; i++) {
      if (products[i].id !== exceptId) {
        stopShopPreview(products[i].id);
      }
    }
  }

  function toggleShopVideoPreview(productId) {
    const mediaBox = document.getElementById("shop-media-" + productId);
    const videoEl = document.getElementById("shop-preview-video-" + productId);
    const btn = document.getElementById("shop-preview-btn-" + productId);
    if (!mediaBox || !videoEl || !btn) return;

    const currentlyActive = mediaBox.getAttribute("data-preview-active") === "true";
    if (currentlyActive) {
      stopShopPreview(productId);
      return;
    }

    stopAllShopPreviews(productId);

    const src = videoEl.getAttribute("data-src");
    if (src && !videoEl.getAttribute("src")) {
      videoEl.setAttribute("src", src);
      try { videoEl.load(); } catch (e) {}
    }

    videoEl.hidden = false;
    mediaBox.setAttribute("data-preview-active", "true");
    btn.setAttribute("aria-pressed", "true");
    btn.classList.add("is-active");
    btn.innerHTML =
      '<svg class="shop-preview-icon" width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">' +
        '<rect x="2" y="1.5" width="2.2" height="7" rx="0.6" fill="currentColor"/>' +
        '<rect x="5.8" y="1.5" width="2.2" height="7" rx="0.6" fill="currentColor"/>' +
      '</svg>' +
      '<span class="shop-preview-label">Photo</span>';

    const playPromise = videoEl.play();
    if (playPromise && typeof playPromise.catch === "function") {
      playPromise.catch(function () {});
    }
  }

  function hydrateShopVisuals() {
    // Sync initial states & honor ?variety=<id> deep-link from Rice Kitchen
    try {
      const params = new URLSearchParams(window.location.search);
      const targetVariety = params.get("variety");
      if (targetVariety) {
        const targetCard = document.getElementById("shop-card-" + targetVariety);
        if (targetCard) {
          targetCard.classList.add("shop-card-focused");
          setTimeout(function () {
            targetCard.scrollIntoView({ behavior: "smooth", block: "center" });
          }, 120);
        }
      }
    } catch (e) {}
  }

  function unmountShop() {
    stopAllShopPreviews(null);
  }

  function selectShopSize(productId, sizeKg) {
    if (sizeKg !== 25 && sizeKg !== 50) return;
    selectedShopSizes[productId] = sizeKg;
    const products = getProducts();
    const p = products.find(function (item) { return item.id === productId; });
    if (!p) return;

    const price = global.computeSackPrice(p.basePricePerKg, sizeKg);
    const perKg = price / sizeKg;
    const mediaBox = document.getElementById("shop-media-" + productId);
    const weightBadge = document.getElementById("shop-weight-badge-" + productId);
    const priceEl = document.getElementById("shop-price-" + productId);
    const perKgEl = document.getElementById("shop-perkg-" + productId);
    const discEl = document.getElementById("shop-disc-" + productId);
    const btns = document.querySelectorAll("#shop-sizes-" + productId + " button");

    if (mediaBox) mediaBox.setAttribute("data-sack-size", String(sizeKg));
    if (weightBadge) weightBadge.textContent = sizeKg + " kg";
    if (priceEl) priceEl.textContent = formatPesoLocal(price);
    if (perKgEl) perKgEl.textContent = formatPesoLocal(perKg) + "/kg";
    if (discEl) {
      discEl.textContent = sizeKg === 50 ? "10% bulk savings" : "";
    }
    for (let i = 0; i < btns.length; i++) {
      const isSelected = Number(btns[i].getAttribute("data-size-kg")) === sizeKg;
      btns[i].classList.toggle("btn-active", isSelected);
      btns[i].setAttribute("aria-pressed", isSelected ? "true" : "false");
    }
  }

  function addToCartFromShop(btnEl, productId) {
    const sizeKg = normalizeSackSize(selectedShopSizes[productId]);
    global.addToCart(productId, sizeKg, 1, btnEl);
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.shop = { mount: hydrateShopVisuals, unmount: unmountShop };

  global.selectShopSize = selectShopSize;
  global.toggleShopVideoPreview = toggleShopVideoPreview;
  global.addToCartFromShop = addToCartFromShop;
})(window);
