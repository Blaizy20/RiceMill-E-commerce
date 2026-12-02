/* Shop Page Controller: Dynamic Sack Scaling, Pricing & Cart Actions */
(function (global) {
  const selectedShopSizes = {
    jasmine: 5,
    premium_white: 5,
    brown: 5,
    red: 5,
    black: 5,
    malagkit: 5
  };

  function getProducts() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.products) || [];
  }

  function hydrateShopVisuals() {
    const products = getProducts();
    for (let i = 0; i < products.length; i++) {
      const p = products[i];
      const videoSlot = document.getElementById("shop-video-" + p.id);
      if (videoSlot) {
        videoSlot.innerHTML = "";
        videoSlot.appendChild(global.makeVideoFrame("grains", {
          variety: p.id,
          ratio: "16x9",
          mediaKey: "grains-" + p.id,
          durationSec: 18,
          initialSec: (i * 3) % 15,
          mediaNote: "Sample visual - will be replaced with macro video clip of " + p.name + " grains"
        }));
      }

      const sackHolder = document.getElementById("shop-sack-holder-" + p.id);
      if (sackHolder) {
        sackHolder.innerHTML = "";
        sackHolder.appendChild(global.makeVisual("sack", {
          variety: p.id,
          sizeKg: selectedShopSizes[p.id] || 5,
          ratio: "4x3",
          mediaKey: "sack-" + p.id,
          mediaNote: "Sample visual - scaled sack graphic for " + p.name
        }));
      }
    }
  }

  function selectShopSize(productId, sizeKg) {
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
      sackHolder.innerHTML = "";
      sackHolder.appendChild(global.makeVisual("sack", {
        variety: p.id,
        sizeKg: sizeKg,
        ratio: "4x3",
        mediaKey: "sack-" + p.id
      }));
    }
    if (priceEl) priceEl.textContent = "PHP " + price;
    if (discEl) {
      discEl.textContent = sizeKg === 10 ? "(5% bulk discount)" : (sizeKg === 25 ? "(10% bulk discount)" : "");
    }
    for (let i = 0; i < btns.length; i++) {
      btns[i].classList.toggle("btn-active", btns[i].textContent.trim() === (sizeKg + " kg"));
    }
  }

  function addToCartFromShop(btnEl, productId) {
    const sizeKg = selectedShopSizes[productId] || 5;
    global.addToCart(productId, sizeKg, 1, btnEl);
  }

  document.addEventListener("DOMContentLoaded", function () {
    hydrateShopVisuals();
  });

  global.selectShopSize = selectShopSize;
  global.addToCartFromShop = addToCartFromShop;
})(window);
