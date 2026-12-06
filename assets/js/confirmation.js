/* Order Confirmation Page Controller: Live Synced Tracker, Receipt, Sack Preview & Cook Clip */
(function (global) {
  let currentTrackerStep = 0;
  let activeOrderId = "";

  const STATUS_STEP_MAP = {
    "Order placed": 0,
    "Milled and packed": 1,
    "Out for delivery": 2,
    "Delivered": 3
  };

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
      simBtn.textContent = currentTrackerStep >= 3 ? "Delivery Complete" : "Preview Next Stage";
    }
  }

  function advanceOrderTracker() {
    if (currentTrackerStep < 3) {
      currentTrackerStep += 1;
      updateOrderTrackerUI();
    }
  }

  function refreshOrderTrackerStatus() {
    if (!activeOrderId) return;
    const btn = document.getElementById("conf-refresh-btn");
    if (btn) {
      btn.disabled = true;
      btn.textContent = "Checking...";
    }

    fetch("api/orders.php?id=" + encodeURIComponent(activeOrderId), {
      credentials: "same-origin"
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok && data.order) {
          const ord = data.order;
          const nextStep = typeof STATUS_STEP_MAP[ord.status] === "number" ? STATUS_STEP_MAP[ord.status] : 0;
          currentTrackerStep = nextStep;
          updateOrderTrackerUI();

          const payBadge = document.getElementById("conf-payment-badge");
          const payDetail = document.getElementById("conf-receipt-payment-status");
          const isPaid = ord.paymentStatus === "Paid";
          if (payBadge) {
            payBadge.className = "payment-badge " + (isPaid ? "payment-badge-paid" : "payment-badge-pending");
            payBadge.textContent = isPaid ? "Paid" : ("Pending · " + (ord.paymentMethod || "Cash on Pickup"));
          }
          if (payDetail) {
            payDetail.textContent = isPaid
              ? ("Paid" + (ord.paidAt ? (" · " + ord.paidAt) : ""))
              : "Pending (Pay on Pickup / Delivery)";
          }
          if (typeof global.showToast === "function") {
            global.showToast("Live status: " + ord.status + " · Payment: " + ord.paymentStatus);
          }
        }
      })
      .catch(function () {
        if (typeof global.showToast === "function") {
          global.showToast("Could not refresh order status.");
        }
      })
      .finally(function () {
        if (btn) {
          btn.disabled = false;
          btn.textContent = "Refresh Live Status";
        }
      });
  }

  function mountConfirmation() {
    const data = global.RICEMILL_DATA || {};
    const conf = data.confirmation || {
      orderId: "",
      firstProductId: "super_sinandomeng",
      firstSizeKg: 25,
      dishId: "sinangag",
      initialStep: 0
    };

    activeOrderId = conf.orderId || "";
    currentTrackerStep = conf.initialStep || 0;
    updateOrderTrackerUI();

    const sackSlot = document.getElementById("conf-sack-visual-slot");
    if (sackSlot) {
      sackSlot.replaceChildren(global.makeVisual("sack", {
        variety: conf.firstProductId,
        sizeKg: conf.firstSizeKg === 50 ? 50 : 25,
        showWeightBadge: true,
        ratio: "4x3",
        mediaKey: "sack-" + conf.firstProductId,
        mediaNote: "Ordered rice sack preview"
      }));
    }

    global.renderCookClip(document.getElementById("conf-cook-clip-container"), conf.dishId);
  }

  function unmountConfirmation() {
    const clip = document.getElementById("conf-cook-clip-container");
    if (clip && typeof global.clearCookClipTimer === "function") {
      global.clearCookClipTimer(clip);
    }
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.confirmation = { mount: mountConfirmation, unmount: unmountConfirmation };

  global.advanceOrderTracker = advanceOrderTracker;
  global.refreshOrderTrackerStatus = refreshOrderTrackerStatus;
})(window);
