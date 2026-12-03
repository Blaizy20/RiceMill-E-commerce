/* Shop Page Controller: Dynamic Sack Scaling, Lazy Grain Preview Hydration & Cart Actions */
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

  function mountShopCardVisuals(p, index) {
    const videoSlot = document.getElementById("shop-video-" + p.id);
    if (videoSlot && !videoSlot.dataset.hydrated) {
      videoSlot.dataset.hydrated = "1";
      videoSlot.replaceChildren(global.makeVideoFrame("grains", {
        variety: p.id,
        ratio: "16x9",
        mediaKey: "grains-" + p.id,
        durationSec: 18,
        initialSec: (index * 3) % 15,
        mediaNote: "Sample visual - will be replaced with macro video clip of " + p.name + " grains"
      }));
    }

    const sackHolder = document.getElementById("shop-sack-holder-" + p.id);
    if (sackHolder && !sackHolder.dataset.hydrated) {
      sackHolder.dataset.hydrated = "1";
      sackHolder.replaceChildren(global.makeVisual("sack", {
        variety: p.id,
        sizeKg: normalizeSackSize(selectedShopSizes[p.id]),
        showWeightBadge: true,
        ratio: "4x3",
        mediaKey: "sack-" + p.id,
        mediaNote: "Sample visual - scaled sack graphic for " + p.name
      }));
    }
  }

  function hydrateShopVisuals() {
    const products = getProducts();
    if ("IntersectionObserver" in window) {
      const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          const idx = Number(entry.target.getAttribute("data-shop-index"));
          if (products[idx]) {
            mountShopCardVisuals(products[idx], idx);
          }
          observer.unobserve(entry.target);
        });
      }, { rootMargin: "200px 0px" });

      for (let i = 0; i < products.length; i++) {
        const card = document.getElementById("shop-card-" + products[i].id);
        if (card) {
          card.setAttribute("data-shop-index", String(i));
          if (i < 3) {
            mountShopCardVisuals(products[i], i);
          } else {
            observer.observe(card);
          }
        }
      }
    } else {
      for (let i = 0; i < products.length; i++) {
        mountShopCardVisuals(products[i], i);
      }
    }
  }

  function selectShopSize(productId, sizeKg) {
    if (sizeKg !== 25 && sizeKg !== 50) return;
    selectedShopSizes[productId] = sizeKg;
    const products = getProducts();
    const p = products.find(function (item) { return item.id === productId; });
    if (!p) return;

    const price = global.computeSackPrice(p.basePricePerKg, sizeKg);
    const sackHolder = document.getElementById("shop-sack-holder-" + productId);
    const priceEl = document.getElementById("shop-price-" + productId);
    const discEl = document.getElementById("shop-disc-" + productId);
    const btns = document.querySelectorAll("#shop-sizes-" + productId + " button");

    if (sackHolder) {
      sackHolder.dataset.hydrated = "1";
      sackHolder.replaceChildren(global.makeVisual("sack", {
        variety: p.id,
        sizeKg: sizeKg,
        showWeightBadge: true,
        ratio: "4x3",
        mediaKey: "sack-" + p.id
      }));
    }
    if (priceEl) priceEl.textContent = "PHP " + price;
    if (discEl) {
      discEl.textContent = sizeKg === 50 ? "(10% bulk discount)" : "";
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
  global.RICEMILL_PAGES.shop = { mount: hydrateShopVisuals };

  global.selectShopSize = selectShopSize;
  global.addToCartFromShop = addToCartFromShop;
})(window);
