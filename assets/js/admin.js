/* Admin Page Controller: Accessible Tablist + Persistent Inventory, Orders & Direct Media Upload */
(function (global) {
  const TAB_MAP = [
    { key: "inventory", tabId: "admin-tab-inv", panelId: "admin-panel-inventory" },
    { key: "orders", tabId: "admin-tab-ord", panelId: "admin-panel-orders" },
    { key: "media", tabId: "admin-tab-med", panelId: "admin-panel-media" }
  ];

  function switchAdminTab(tabKey, moveFocus) {
    for (let i = 0; i < TAB_MAP.length; i++) {
      const entry = TAB_MAP[i];
      const isSelected = entry.key === tabKey;
      const tabEl = document.getElementById(entry.tabId);
      const panelEl = document.getElementById(entry.panelId);

      if (tabEl) {
        tabEl.classList.toggle("btn-active", isSelected);
        tabEl.setAttribute("aria-selected", isSelected ? "true" : "false");
        tabEl.setAttribute("tabindex", isSelected ? "0" : "-1");
        if (isSelected && moveFocus) {
          tabEl.focus();
        }
      }
      if (panelEl) {
        panelEl.hidden = !isSelected;
        if (isSelected) {
          panelEl.classList.remove("tab-panel-enter");
          void panelEl.offsetWidth;
          panelEl.classList.add("tab-panel-enter");
        }
      }
    }
    const tablist = document.getElementById("admin-tablist");
    if (tablist && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(tablist, true);
    }
  }

  function initAdminTabKeyboard() {
    const tablist = document.getElementById("admin-tablist");
    if (tablist && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(tablist, false);
    }
    if (!tablist || tablist.dataset.kbBound) return;
    tablist.dataset.kbBound = "1";
    tablist.addEventListener("keydown", function (e) {
      const currentIdx = TAB_MAP.findIndex(function (entry) {
        return document.activeElement && document.activeElement.id === entry.tabId;
      });
      if (currentIdx === -1) return;

      let nextIdx = -1;
      if (e.key === "ArrowRight") nextIdx = (currentIdx + 1) % TAB_MAP.length;
      else if (e.key === "ArrowLeft") nextIdx = (currentIdx - 1 + TAB_MAP.length) % TAB_MAP.length;
      else if (e.key === "Home") nextIdx = 0;
      else if (e.key === "End") nextIdx = TAB_MAP.length - 1;

      if (nextIdx !== -1) {
        e.preventDefault();
        global.playClick();
        switchAdminTab(TAB_MAP[nextIdx].key, true);
      }
    });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function renderAdminStore(store) {
    if (!store) return;

    const invBody = document.getElementById("admin-inv-tbody");
    if (invBody && Array.isArray(store.inventory)) {
      if (store.inventory.length === 0 && typeof global.renderEmptyStateMarkup === "function") {
        invBody.innerHTML =
          '<tr><td colspan="4" class="empty-state-table-cell">' +
            global.renderEmptyStateMarkup({
              title: "No rice stock recorded",
              message: "Add inventory rows in the mill store to track 25 kg and 50 kg sack stock."
            }) +
          '</td></tr>';
      } else {
        let html = "";
        for (let i = 0; i < store.inventory.length; i++) {
          const row = store.inventory[i];
          const isLow = Number(row.stock) < 20;
          const safeName = escapeHtml(row.name);
          html +=
            '<tr class="' + (isLow ? 'row-low' : '') + '">' +
              '<td>' + safeName + '</td>' +
              '<td>' + Number(row.stock) + ' sacks</td>' +
              '<td>' + (isLow ? 'Low Stock (&lt; 20)' : 'In Stock') + '</td>' +
              '<td>' +
                '<div class="inline-controls">' +
                  '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', -5)" aria-label="Decrease ' + safeName + ' stock by 5">-5</button>' +
                  '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', 5)" aria-label="Increase ' + safeName + ' stock by 5">+5</button>' +
                '</div>' +
              '</td>' +
            '</tr>';
        }
        invBody.innerHTML = html;
      }
    }

    const orderCountEl = document.getElementById("admin-order-count");
    if (orderCountEl && Array.isArray(store.orders)) {
      orderCountEl.textContent = String(store.orders.length);
    }

    const ordBody = document.getElementById("admin-orders-tbody");
    if (ordBody && Array.isArray(store.orders)) {
      if (store.orders.length === 0 && typeof global.renderEmptyStateMarkup === "function") {
        ordBody.innerHTML =
          '<tr><td colspan="4" class="empty-state-table-cell">' +
            global.renderEmptyStateMarkup({
              title: "No customer orders yet",
              message: "Orders placed from the Shop will appear here automatically.",
              ctaLabel: "Open Shop",
              ctaHref: "shop.php"
            }) +
          '</td></tr>';
      } else {
        const statuses = ["Order placed", "Milled and packed", "Out for delivery", "Delivered"];
        let html = "";
        for (let i = 0; i < store.orders.length; i++) {
          const ord = store.orders[i];
          let opts = "";
          for (let s = 0; s < statuses.length; s++) {
            const st = statuses[s];
            opts += '<option value="' + escapeHtml(st) + '"' + (ord.status === st ? ' selected' : '') + '>' + escapeHtml(st) + '</option>';
          }
          html +=
            '<tr>' +
              '<td><a href="confirmation.php?order=' + encodeURIComponent(ord.id) + '" class="admin-order-link">' + escapeHtml(ord.id) + '</a></td>' +
              '<td>' + escapeHtml(ord.summary) + '</td>' +
              '<td>' + escapeHtml(ord.total) + '</td>' +
              '<td>' +
                '<select onchange="playClick(); updateAdminOrderStatus(' + i + ', this.value)" aria-label="Order status for ' + escapeHtml(ord.id) + '">' +
                  opts +
                '</select>' +
              '</td>' +
            '</tr>';
        }
        ordBody.innerHTML = html;
      }
    }

    const medBody = document.getElementById("admin-media-tbody");
    if (medBody && Array.isArray(store.mediaAssets)) {
      let html = "";
      for (let i = 0; i < store.mediaAssets.length; i++) {
        const m = store.mediaAssets[i];
        const isCollected = m.status === "Collected";
        html +=
          '<tr>' +
            '<td><strong>' + escapeHtml(m.media) + '</strong></td>' +
            '<td>' + escapeHtml(m.type) + '</td>' +
            '<td>' + escapeHtml(m.location) + '</td>' +
            '<td>' +
              '<button type="button" class="' + (isCollected ? 'btn-active' : '') + '" onclick="playClick(); toggleMediaAssetStatus(' + i + ')">' +
                escapeHtml(m.status) +
              '</button>' +
            '</td>' +
          '</tr>';
      }
      medBody.innerHTML = html;
    }
  }

  function postAdminAction(payload, successMsg) {
    return fetch("api/admin.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok && data.store) {
          renderAdminStore(data.store);
          if (typeof global.invalidateRouteCache === "function") global.invalidateRouteCache();
          if (successMsg) global.showToast(successMsg);
        }
      })
      .catch(function () {
        global.showToast("Failed to save admin changes.");
      });
  }

  function adjustAdminStock(idx, delta) {
    postAdminAction({ action: "adjust_stock", index: idx, delta: delta }, "Inventory updated and saved.");
  }

  function updateAdminOrderStatus(idx, newStatus) {
    postAdminAction({ action: "update_order_status", index: idx, status: newStatus }, "Order status saved.");
  }

  function toggleMediaAssetStatus(idx) {
    postAdminAction({ action: "toggle_media_status", index: idx }, "Media library status updated.");
  }

  function uploadSlotMedia(e) {
    if (e) e.preventDefault();
    const form = document.getElementById("media-upload-form");
    const btn = document.getElementById("media-upload-btn");
    const sel = document.getElementById("media-slot-select");
    const fileInput = document.getElementById("media-file-input");
    if (!form || !sel || !fileInput || !fileInput.files || !fileInput.files.length) {
      global.showToast("Choose an image or video file first.");
      return;
    }

    const fd = new FormData(form);
    if (btn) {
      btn.disabled = true;
      btn.textContent = "Uploading...";
    }

    fetch("api/upload_media.php", {
      method: "POST",
      body: fd
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok) {
          if (global.RICEMILL_DATA && global.RICEMILL_DATA.mediaFiles) {
            global.RICEMILL_DATA.mediaFiles[data.slotKey] = data.path;
            const keys = Object.keys(global.RICEMILL_DATA.mediaFiles);
            const loaded = keys.filter(function (k) { return !!global.RICEMILL_DATA.mediaFiles[k]; }).length;
            const badge = document.getElementById("admin-media-live-count");
            if (badge) badge.textContent = loaded + "/" + keys.length;
          }
          const opt = sel.options[sel.selectedIndex];
          if (opt) opt.textContent = data.slotKey + " (Loaded)";
          fileInput.value = "";
          if (typeof global.invalidateRouteCache === "function") global.invalidateRouteCache();
          global.showToast("Uploaded " + data.slotKey + " — live across the site!");
        } else {
          global.showToast((data && data.error) || "Upload failed.");
        }
      })
      .catch(function () {
        global.showToast("Upload failed. Check file size and format.");
      })
      .finally(function () {
        if (btn) {
          btn.disabled = false;
          btn.textContent = "Upload Media";
        }
      });
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.admin = { mount: initAdminTabKeyboard };

  global.switchAdminTab = switchAdminTab;
  global.adjustAdminStock = adjustAdminStock;
  global.updateAdminOrderStatus = updateAdminOrderStatus;
  global.toggleMediaAssetStatus = toggleMediaAssetStatus;
  global.uploadSlotMedia = uploadSlotMedia;
})(window);
