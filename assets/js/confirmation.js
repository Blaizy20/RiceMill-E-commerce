/* Order Confirmation Page Controller: Animated Tracker, Sack Preview & Cook Clip */
(function (global) {
  let currentTrackerStep = 0;

  function updateOrderTrackerUI() {
    const steps = document.querySelectorAll("#conf-tracker-steps .tracker-step");
    for (let i = 0; i < steps.length; i++) {
      steps[i].classList.remove("done", "current");
      if (i < currentTrackerStep) steps[i].classList.add("done");
      else if (i === currentTrackerStep) steps[i].classList.add("current");
    }
    const simBtn = document.getElementById("conf-sim-btn");
    if (simBtn) {
      simBtn.disabled = currentTrackerStep >= 3;
      simBtn.textContent = currentTrackerStep >= 3 ? "Delivery Complete" : "Simulate progress";
    }
  }

  function advanceOrderTracker() {
    if (currentTrackerStep < 3) {
      currentTrackerStep += 1;
      updateOrderTrackerUI();
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    const data = global.RICEMILL_DATA || {};
    const conf = data.confirmation || {
      firstProductId: "jasmine",
      firstSizeKg: 5,
      dishId: "sinangag",
      initialStep: 0
    };

    currentTrackerStep = conf.initialStep || 0;
    updateOrderTrackerUI();

    const sackSlot = document.getElementById("conf-sack-visual-slot");
    if (sackSlot) {
      sackSlot.innerHTML = "";
      sackSlot.appendChild(global.makeVisual("sack", {
        variety: conf.firstProductId,
        sizeKg: conf.firstSizeKg || 5,
        ratio: "4x3",
        mediaKey: "sack-" + conf.firstProductId,
        mediaNote: "Sample visual - ordered rice sack preview"
      }));
    }

    global.renderCookClip(document.getElementById("conf-cook-clip-container"), conf.dishId);
  });

  global.advanceOrderTracker = advanceOrderTracker;
})(window);
