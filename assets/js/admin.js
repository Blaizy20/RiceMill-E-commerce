/* Admin Page Controller: Persistent Inventory, Orders & Media Library via api/admin.php */
(function (global) {
  function switchAdminTab(tab) {
    const inv = document.getElementById("admin-panel-inventory");
    const ord = document.getElementById("admin-panel-orders");
    const med = document.getElementById("admin-panel-media");

    if (inv) inv.style.display = tab === "inventory" ? "block" : "none";
    if (ord) ord.style.display = tab === "orders" ? "block" : "none";
    if (med) med.style.display = tab === "media" ? "block" : "none";

    const tInv = document.getElementById("admin-tab-inv");
    const tOrd = document.getElementById("admin-tab-ord");
    const tMed = document.getElementById("admin-tab-med");

    if (tInv) tInv.classList.toggle("btn-active", tab === "inventory");
    if (tOrd) tOrd.classList.toggle("btn-active", tab === "orders");
    if (tMed) tMed.classList.toggle("btn-active", tab === "media");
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
      let html = "";
      for (let i = 0; i < store.inventory.length; i++) {
        const row = store.inventory[i];
        const isLow = Number(row.stock) < 20;
        html +=
          '<tr class="' + (isLow ? 'row-low' : '') + '">' +
            '<td>' + escapeHtml(row.name) + '</td>' +
            '<td>' + Number(row.stock) + ' sacks</td>' +
            '<td>' + (isLow ? 'Low Stock (&lt; 20)' : 'In Stock') + '</td>' +
            '<td>' +
              '<div class="inline-controls">' +
                '<button type="button" onclick="playClick(); adjustAdminStock(' + i + ', -5)">-5</button>' +
                '<button type="button" onclick="playClick(); adjustAdminStock(' + i + ', 5)">+5</button>' +
              '</div>' +
            '</td>' +
          '</tr>';
      }
      invBody.innerHTML = html;
    }

    const ordBody = document.getElementById("admin-orders-tbody");
    if (ordBody && Array.isArray(store.orders)) {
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
            '<td><strong><a href="confirmation.php?order=' + encodeURIComponent(ord.id) + '" style="color:var(--accent-dark);">' + escapeHtml(ord.id) + '</a></strong></td>' +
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

  global.switchAdminTab = switchAdminTab;
  global.adjustAdminStock = adjustAdminStock;
  global.updateAdminOrderStatus = updateAdminOrderStatus;
  global.toggleMediaAssetStatus = toggleMediaAssetStatus;
})(window);
