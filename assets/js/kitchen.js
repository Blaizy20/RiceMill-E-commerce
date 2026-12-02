/* Rice Kitchen Controller: Water Calculator, 6s Boil Simulator & Dish Pairing */
(function (global) {
  let kitchenCups = 2;
  let kitchenTexture = "Fluffy";
  let kitchenCookInterval = null;

  function getProducts() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.products) || [];
  }

  function changeKitchenCups(delta) {
    kitchenCups = global.clamp(kitchenCups + delta, 1, 10);
    const display = document.getElementById("kitchen-cups-display");
    if (display) {
      display.textContent = kitchenCups + (kitchenCups === 1 ? " cup" : " cups");
    }
    updateKitchenCalc();
  }

  function setKitchenTexture(tex) {
    kitchenTexture = tex;
    const btns = document.querySelectorAll("#kitchen-texture-btns button");
    for (let i = 0; i < btns.length; i++) {
      btns[i].classList.toggle("btn-active", btns[i].textContent === tex);
    }
    updateKitchenCalc();
  }

  function updateKitchenCalc() {
    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || "super_sinandomeng";
    const products = getProducts();
    const prod = products.find(function (p) { return p.id === prodId; }) || products[0];
    const calc = global.computeWater(prodId, kitchenCups, kitchenTexture);

    const ratioEl = document.getElementById("kitchen-res-ratio");
    const waterEl = document.getElementById("kitchen-res-water");
    const timeEl = document.getElementById("kitchen-res-time");
    const tipEl = document.getElementById("kitchen-variety-tip");

    if (ratioEl) ratioEl.textContent = "1 : " + calc.ratio;
    if (waterEl) waterEl.textContent = calc.waterCups + " cups (" + calc.waterMl + " ml)";
    if (timeEl) timeEl.textContent = calc.minutes + " mins";
    if (tipEl && prod) tipEl.textContent = prod.tip;

    global.renderPotSVG(document.getElementById("kitchen-pot-holder"), calc, kitchenCups, false);
  }

  function clearKitchenTimers() {
    if (kitchenCookInterval) {
      clearInterval(kitchenCookInterval);
      kitchenCookInterval = null;
    }
  }

  function startKitchenCooking() {
    global.playClick();
    clearKitchenTimers();

    const sel = document.getElementById("kitchen-variety-select");
    const prodId = (sel && sel.value) || "super_sinandomeng";
    const calc = global.computeWater(prodId, kitchenCups, kitchenTexture);
    const potHolder = document.getElementById("kitchen-pot-holder");
    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");
    const resultDesc = document.getElementById("kitchen-result-desc");
    const resultVisualSlot = document.getElementById("kitchen-result-visual-slot");

    if (resultCard) resultCard.style.display = "none";
    global.renderPotSVG(potHolder, calc, kitchenCups, true);

    let remaining = 6;
    if (timerReadout) timerReadout.textContent = "Simulating boil: " + remaining + "s remaining...";
    global.playBubble();

    kitchenCookInterval = setInterval(function () {
      remaining -= 1;
      if (remaining > 0) {
        if (timerReadout) timerReadout.textContent = "Simulating boil: " + remaining + "s remaining...";
        global.playBubble();
      } else {
        clearKitchenTimers();
        if (timerReadout) timerReadout.textContent = "Done!";
        global.renderPotSVG(potHolder, calc, kitchenCups, false);

        const texNotes = {
          Fluffy: "Fluffy texture achieved: distinct, tender kernels that separate cleanly on the fork.",
          Soft: "Soft texture achieved: extra hydration yields pillowy, moist grains ideal for bowls and soups.",
          Sticky: "Sticky texture achieved: reduced water keeps starch concentrated so grains cling together."
        };
        if (resultDesc) resultDesc.textContent = texNotes[kitchenTexture] || texNotes.Fluffy;
        if (resultVisualSlot) {
          resultVisualSlot.innerHTML = "";
          resultVisualSlot.appendChild(global.makeVisual("cooked", {
            texture: kitchenTexture,
            ratio: "16x9",
            mediaKey: "cooked-" + kitchenTexture
          }));
        }
        if (resultCard) resultCard.style.display = "block";
      }
    }, 1000);
  }

  function resetKitchenCooking() {
    clearKitchenTimers();
    const timerReadout = document.getElementById("kitchen-timer-readout");
    const resultCard = document.getElementById("kitchen-cook-result");
    if (timerReadout) timerReadout.textContent = "";
    if (resultCard) resultCard.style.display = "none";
    updateKitchenCalc();
  }

  function filterKitchenDishes(filterId) {
    const btns = document.querySelectorAll("#kitchen-filter-bar button");
    for (let i = 0; i < btns.length; i++) {
      btns[i].classList.toggle("btn-active", btns[i].getAttribute("data-filter") === filterId);
    }

    const cards = document.querySelectorAll("#kitchen-dishes-grid .dish-card");
    for (let i = 0; i < cards.length; i++) {
      const pid = cards[i].getAttribute("data-product-id");
      if (filterId === "all") {
        cards[i].classList.remove("dimmed", "highlighted");
      } else if (pid === filterId) {
        cards[i].classList.add("highlighted");
        cards[i].classList.remove("dimmed");
      } else {
        cards[i].classList.add("dimmed");
        cards[i].classList.remove("highlighted");
      }
    }
  }

  function hydrateDishVisuals() {
    const slots = document.querySelectorAll("[data-kitchen-dish-id]");
    for (let i = 0; i < slots.length; i++) {
      const el = slots[i];
      const dishId = el.getAttribute("data-kitchen-dish-id");
      const dishName = el.getAttribute("data-kitchen-dish-name") || dishId;
      el.innerHTML = "";
      el.appendChild(global.makeVisual("dish", {
        dishId: dishId,
        ratio: "16x9",
        mediaKey: "dish-" + dishId,
        mediaNote: "Sample visual - will be replaced with overhead photo of " + dishName
      }));
    }
  }

  function mountKitchen() {
    kitchenCups = 2;
    kitchenTexture = "Fluffy";
    clearKitchenTimers();
    hydrateDishVisuals();
    updateKitchenCalc();
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.kitchen = { mount: mountKitchen, unmount: clearKitchenTimers };

  global.changeKitchenCups = changeKitchenCups;
  global.setKitchenTexture = setKitchenTexture;
  global.updateKitchenCalc = updateKitchenCalc;
  global.startKitchenCooking = startKitchenCooking;
  global.resetKitchenCooking = resetKitchenCooking;
  global.filterKitchenDishes = filterKitchenDishes;
})(window);
