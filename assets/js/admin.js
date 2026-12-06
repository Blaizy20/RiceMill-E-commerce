/* Admin Page Controller: 5-Module Portal (Sales Dashboard + Charts, Inventory, Orders/Transactions, Products, Media Library) */
(function (global) {
  const TAB_MAP = [
    { key: "dashboard", tabId: "admin-tab-dash", panelId: "admin-panel-dashboard" },
    { key: "inventory", tabId: "admin-tab-inv", panelId: "admin-panel-inventory" },
    { key: "orders", tabId: "admin-tab-ord", panelId: "admin-panel-orders" },
    { key: "products", tabId: "admin-tab-prod", panelId: "admin-panel-products" },
    { key: "media", tabId: "admin-tab-med", panelId: "admin-panel-media" }
  ];

  let adminState = {
    store: null,
    products: [],
    metrics: null
  };

  function escapeHtml(str) {
    return String(str == null ? "" : str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function fmtPeso(amount) {
    if (typeof global.formatPeso === "function") return global.formatPeso(amount);
    return "₱" + Math.round(Number(amount || 0)).toLocaleString("en-PH");
  }

  function switchAdminTab(tabKey, moveFocus) {
    let selectedTabEl = null;
    for (let i = 0; i < TAB_MAP.length; i++) {
      const entry = TAB_MAP[i];
      const isSelected = entry.key === tabKey;
      const tabEl = document.getElementById(entry.tabId);
      const panelEl = document.getElementById(entry.panelId);

      if (tabEl) {
        tabEl.classList.toggle("btn-active", isSelected);
        tabEl.setAttribute("aria-selected", isSelected ? "true" : "false");
        tabEl.setAttribute("tabindex", isSelected ? "0" : "-1");
        if (isSelected) {
          selectedTabEl = tabEl;
          if (moveFocus) tabEl.focus();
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

    if (selectedTabEl && typeof selectedTabEl.scrollIntoView === "function") {
      try {
        selectedTabEl.scrollIntoView({ block: "nearest", inline: "nearest", container: "nearest" });
      } catch (e) {
        try { selectedTabEl.scrollIntoView({ block: "nearest", inline: "nearest" }); } catch (err) {}
      }
    }

    const tablist = document.getElementById("admin-tablist");
    if (tablist && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(tablist, true);
    }
  }

  /* SALES DASHBOARD CHARTS (Responsive Pure-SVG + Accessible Semantics) */
  function renderVarietyRevenueChart(metrics) {
    const host = document.getElementById("admin-chart-variety");
    if (!host || !metrics || !Array.isArray(metrics.byVariety)) return;

    const rows = metrics.byVariety;
    const maxRev = Math.max(1, rows.reduce(function (m, r) { return Math.max(m, Number(r.revenue || 0)); }, 0));

    let html = '<div class="chart-bars-list" role="list" aria-label="Sales revenue by rice variety">';
    for (let i = 0; i < rows.length; i++) {
      const r = rows[i];
      const rev = Number(r.revenue || 0);
      const sacks = Number(r.sacks || 0);
      const pct = rev > 0 ? Math.max(6, Math.round((rev / maxRev) * 100)) : 0;
      const barTone = i === 0 ? "chart-bar-primary" : (i % 2 === 1 ? "chart-bar-sage" : "chart-bar-gold");
      html +=
        '<div class="chart-bar-row" role="listitem">' +
          '<div class="chart-bar-meta">' +
            '<span class="chart-bar-name">' + escapeHtml(r.name) + '</span>' +
            '<span class="chart-bar-val tabular-nums"><strong>' + fmtPeso(rev) + '</strong> · ' + sacks + ' ' + (sacks === 1 ? 'sack' : 'sacks') + '</span>' +
          '</div>' +
          '<div class="chart-bar-track" aria-hidden="true">' +
            '<div class="chart-bar-fill ' + barTone + '" style="width:' + pct + '%"></div>' +
          '</div>' +
        '</div>';
    }
    html += '</div>';
    host.innerHTML = html;
  }

  function renderBreakdownCharts(metrics) {
    const host = document.getElementById("admin-chart-breakdown");
    if (!host || !metrics) return;

    const statuses = [
      { key: "Order placed", label: "Order placed", cls: "pill-dot-gold" },
      { key: "Milled and packed", label: "Milled & packed", cls: "pill-dot-sage" },
      { key: "Out for delivery", label: "Out for delivery", cls: "pill-dot-deep" },
      { key: "Delivered", label: "Delivered", cls: "pill-dot-done" }
    ];
    const totalOrders = Math.max(1, Number(metrics.totalOrders || 0));
    const byStatus = metrics.byStatus || {};

    let statusHtml = '<div class="chart-subsection"><h3 class="chart-sub-label">Fulfillment Pipeline</h3><div class="pipeline-grid">';
    for (let i = 0; i < statuses.length; i++) {
      const st = statuses[i];
      const cnt = Number(byStatus[st.key] || 0);
      const pct = Math.round((cnt / totalOrders) * 100);
      statusHtml +=
        '<div class="pipeline-item">' +
          '<div class="pipeline-top">' +
            '<span class="pipeline-name"><span class="pipeline-dot ' + st.cls + '" aria-hidden="true"></span>' + escapeHtml(st.label) + '</span>' +
            '<strong class="tabular-nums">' + cnt + '</strong>' +
          '</div>' +
          '<div class="chart-bar-track chart-bar-track-sm" aria-hidden="true">' +
            '<div class="chart-bar-fill chart-bar-primary" style="width:' + (cnt > 0 ? Math.max(8, pct) : 0) + '%"></div>' +
          '</div>' +
        '</div>';
    }
    statusHtml += '</div></div>';

    const bySize = metrics.bySackSize || { "25": { sacks: 0, revenue: 0 }, "50": { sacks: 0, revenue: 0 } };
    const s25 = Number((bySize["25"] && bySize["25"].sacks) || 0);
    const s50 = Number((bySize["50"] && bySize["50"].sacks) || 0);
    const r25 = Number((bySize["25"] && bySize["25"].revenue) || 0);
    const r50 = Number((bySize["50"] && bySize["50"].revenue) || 0);
    const sTot = Math.max(1, s25 + s50);
    const pct25 = Math.round((s25 / sTot) * 100);
    const pct50 = (s25 + s50) > 0 ? (100 - pct25) : 0;

    const byFul = metrics.byFulfillment || {};
    const pickupCnt = Number(byFul["Cash on Pickup"] || 0);
    const codCnt = Number(byFul["Cash on Delivery"] || 0);

    const mixHtml =
      '<div class="chart-subsection">' +
        '<h3 class="chart-sub-label">25 kg Standard vs. 50 kg Cavan Split</h3>' +
        '<div class="stacked-bar-track" role="img" aria-label="' + pct25 + ' percent 25 kg sacks and ' + pct50 + ' percent 50 kg cavans">' +
          '<div class="stacked-seg stacked-seg-25" style="width:' + pct25 + '%"></div>' +
          '<div class="stacked-seg stacked-seg-50" style="width:' + pct50 + '%"></div>' +
        '</div>' +
        '<div class="stacked-legend tabular-nums">' +
          '<span><i class="legend-swatch swatch-25" aria-hidden="true"></i><strong>25 kg:</strong> ' + s25 + ' sacks (' + fmtPeso(r25) + ')</span>' +
          '<span><i class="legend-swatch swatch-50" aria-hidden="true"></i><strong>50 kg:</strong> ' + s50 + ' cavans (' + fmtPeso(r50) + ')</span>' +
        '</div>' +
        '<div class="fulfillment-split-row tabular-nums">' +
          '<span class="tag">Cash on Pickup: ' + pickupCnt + '</span>' +
          '<span class="tag tag-gold">Cash on Delivery (COD): ' + codCnt + '</span>' +
        '</div>' +
      '</div>';

    host.innerHTML = statusHtml + mixHtml;
  }

  function renderDashboard(store, metrics) {
    if (!metrics) return;

    const setEl = function (id, txt) {
      const el = document.getElementById(id);
      if (el) el.textContent = txt;
    };

    setEl("kpi-total-revenue", fmtPeso(metrics.totalRevenue));
    setEl("kpi-revenue-split", fmtPeso(metrics.collectedRevenue) + " paid · " + fmtPeso(metrics.pendingRevenue) + " pending COD/pickup");
    setEl("kpi-total-orders", String(metrics.totalOrders));
    setEl("kpi-orders-split", metrics.deliveredOrders + " delivered · " + metrics.activeOrders + " in progress");
    setEl("kpi-total-sacks", metrics.totalSacksSold + " sacks");
    setEl("kpi-total-kg", Number(metrics.totalKgSold || 0).toLocaleString("en-PH") + " kg milled total");
    setEl("kpi-low-stock", metrics.lowStockCount + " low");
    setEl("kpi-out-stock", metrics.outOfStockCount + " out of stock (< 20 threshold)");
    setEl("admin-low-count", String(metrics.lowStockCount));

    const kpiLow = document.getElementById("kpi-low-stock");
    if (kpiLow) kpiLow.classList.toggle("kpi-warn", Number(metrics.lowStockCount) > 0);

    const lowBanner = document.getElementById("admin-low-stock-alert");
    const lowSum = document.getElementById("admin-low-stock-summary");
    if (lowBanner && lowSum) {
      const items = metrics.lowStockItems || [];
      lowBanner.hidden = items.length === 0;
      lowSum.textContent = items.map(function (r) {
        return r.name + " (" + r.stock + " left)";
      }).join(", ");
    }

    renderVarietyRevenueChart(metrics);
    renderBreakdownCharts(metrics);

    const recentBody = document.getElementById("admin-recent-tx-tbody");
    if (recentBody && store && Array.isArray(store.orders)) {
      const top5 = store.orders.slice(0, 5);
      if (top5.length === 0 && typeof global.renderEmptyStateMarkup === "function") {
        recentBody.innerHTML =
          '<tr><td colspan="6" class="empty-state-table-cell">' +
            global.renderEmptyStateMarkup({
              title: "No transactions recorded yet",
              message: "Customer pickup and Cash on Delivery orders will populate this sales ledger automatically.",
              ctaLabel: "Open Shop",
              ctaHref: "shop.php"
            }) +
          '</td></tr>';
      } else {
        recentBody.innerHTML = top5.map(function (ord) {
          const isPaid = ord.paymentStatus === "Paid";
          return (
            '<tr>' +
              '<td><a href="confirmation.php?order=' + encodeURIComponent(ord.id) + '" class="admin-order-link">' + escapeHtml(ord.id) + '</a><div class="text-xs text-muted">' + escapeHtml(ord.transactionRef || '') + '</div></td>' +
              '<td><strong>' + escapeHtml(ord.customerName || 'Walk-in Customer') + '</strong><div class="text-xs text-muted">' + escapeHtml(ord.createdAt || '') + '</div></td>' +
              '<td>' + escapeHtml(ord.fulfillmentMethod || 'Cash on Pickup') + '</td>' +
              '<td><strong>' + escapeHtml(ord.total) + '</strong></td>' +
              '<td><span class="payment-badge ' + (isPaid ? 'payment-badge-paid' : 'payment-badge-pending') + '">' + escapeHtml(ord.paymentStatus || 'Pending') + '</span></td>' +
              '<td>' + escapeHtml(ord.status) + '</td>' +
            '</tr>'
          );
        }).join("");
      }
    }
  }

  function renderInventoryTable(store) {
    const invBody = document.getElementById("admin-inv-tbody");
    if (!invBody || !store || !Array.isArray(store.inventory)) return;

    if (store.inventory.length === 0 && typeof global.renderEmptyStateMarkup === "function") {
      invBody.innerHTML =
        '<tr><td colspan="4" class="empty-state-table-cell">' +
          global.renderEmptyStateMarkup({
            title: "No rice stock recorded",
            message: "Add inventory rows in the mill store to track 25 kg and 50 kg sack stock."
          }) +
        '</td></tr>';
      return;
    }

    let html = "";
    for (let i = 0; i < store.inventory.length; i++) {
      const row = store.inventory[i];
      const stock = Number(row.stock || 0);
      const isOut = stock === 0;
      const isLow = stock > 0 && stock < 20;
      const safeName = escapeHtml(row.name);
      const pillClass = isOut ? "stock-pill-out" : (isLow ? "stock-pill-low" : "stock-pill-in");
      const statusTxt = isOut ? "Out of Stock" : (isLow ? "Low Stock (< 20)" : "In Stock");

      html +=
        '<tr class="' + (isOut ? 'row-out' : (isLow ? 'row-low' : '')) + '">' +
          '<td><strong>' + safeName + '</strong></td>' +
          '<td class="tabular-nums"><strong>' + stock + '</strong> sacks</td>' +
          '<td><span class="stock-pill ' + pillClass + '"><span class="stock-dot" aria-hidden="true"></span>' + statusTxt + '</span></td>' +
          '<td>' +
            '<div class="inline-controls">' +
              '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', -5)" aria-label="Decrease ' + safeName + ' stock by 5">-5</button>' +
              '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', -1)" aria-label="Decrease ' + safeName + ' stock by 1">-1</button>' +
              '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', 5)" aria-label="Increase ' + safeName + ' stock by 5">+5</button>' +
              '<button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(' + i + ', 20)" aria-label="Restock ' + safeName + ' by 20 sacks">+20</button>' +
            '</div>' +
          '</td>' +
        '</tr>';
    }
    invBody.innerHTML = html;
  }

  function renderOrdersTable(store) {
    const orderCountEl = document.getElementById("admin-order-count");
    if (orderCountEl && store && Array.isArray(store.orders)) {
      orderCountEl.textContent = String(store.orders.length);
    }

    const ordBody = document.getElementById("admin-orders-tbody");
    if (!ordBody || !store || !Array.isArray(store.orders)) return;

    const searchInput = document.getElementById("admin-order-search");
    const statusSelect = document.getElementById("admin-order-status-filter");
    const q = searchInput ? searchInput.value.trim().toLowerCase() : "";
    const statusFilter = statusSelect ? statusSelect.value : "all";

    const filtered = store.orders.filter(function (ord) {
      if (statusFilter !== "all" && ord.status !== statusFilter) return false;
      if (q) {
        const hay = [
          ord.id, ord.transactionRef, ord.customerName, ord.customerPhone,
          ord.summary, ord.fulfillmentMethod, ord.deliveryAddress
        ].join(" ").toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    if (filtered.length === 0 && typeof global.renderEmptyStateMarkup === "function") {
      ordBody.innerHTML =
        '<tr><td colspan="5" class="empty-state-table-cell">' +
          global.renderEmptyStateMarkup({
            title: store.orders.length === 0 ? "No customer orders yet" : "No matching transactions",
            message: store.orders.length === 0
              ? "Orders placed from the Shop will appear here automatically."
              : "Try clearing the search query or selecting All Statuses.",
            ctaLabel: store.orders.length === 0 ? "Open Shop" : "",
            ctaHref: store.orders.length === 0 ? "shop.php" : ""
          }) +
        '</td></tr>';
      return;
    }

    const statuses = ["Order placed", "Milled and packed", "Out for delivery", "Delivered"];
    let html = "";
    for (let i = 0; i < filtered.length; i++) {
      const ord = filtered[i];
      const isPaid = ord.paymentStatus === "Paid";
      let opts = "";
      for (let s = 0; s < statuses.length; s++) {
        const st = statuses[s];
        opts += '<option value="' + escapeHtml(st) + '"' + (ord.status === st ? ' selected' : '') + '>' + escapeHtml(st) + '</option>';
      }
      const safeOrderId = escapeHtml(ord.id);
      const jsOrderId = ord.id.replace(/'/g, "\\'");

      html +=
        '<tr>' +
          '<td>' +
            '<a href="confirmation.php?order=' + encodeURIComponent(ord.id) + '" class="admin-order-link">' + safeOrderId + '</a>' +
            '<div class="text-xs text-muted">' + escapeHtml(ord.transactionRef || '') + '</div>' +
            '<div class="text-xs text-muted">' + escapeHtml(ord.createdAt || '') + '</div>' +
          '</td>' +
          '<td>' +
            '<strong>' + escapeHtml(ord.customerName || 'Walk-in Customer') + '</strong>' +
            '<div class="text-xs text-muted">' + escapeHtml(ord.customerPhone || '—') + '</div>' +
            '<div class="text-xs text-muted">' + escapeHtml(ord.fulfillmentMethod || 'Cash on Pickup') + ' · ' + escapeHtml(ord.deliveryAddress || '') + '</div>' +
          '</td>' +
          '<td>' +
            '<div>' + escapeHtml(ord.summary) + '</div>' +
            '<div class="text-xs text-muted">' + Number(ord.totalSacks || 1) + ' ' + (Number(ord.totalSacks || 1) === 1 ? 'sack' : 'sacks') + ' · ' + Number(ord.totalKg || 25) + ' kg</div>' +
          '</td>' +
          '<td>' +
            '<strong>' + escapeHtml(ord.total) + '</strong>' +
            '<div class="admin-payment-cell">' +
              '<button type="button" class="payment-toggle-btn ' + (isPaid ? 'payment-badge-paid' : 'payment-badge-pending') + '" onclick="playClick(); toggleAdminPaymentStatus(\'' + jsOrderId + '\')" aria-label="Toggle payment status for ' + safeOrderId + '">' +
                (isPaid ? 'Paid ✓' : 'Pending · Mark Paid') +
              '</button>' +
            '</div>' +
          '</td>' +
          '<td>' +
            '<select onchange="playClick(); updateAdminOrderStatus(\'' + jsOrderId + '\', this.value)" aria-label="Order status for ' + safeOrderId + '">' +
              opts +
            '</select>' +
          '</td>' +
        '</tr>';
    }
    ordBody.innerHTML = html;
  }

  function renderProductsManager(products) {
    const grid = document.getElementById("admin-products-grid");
    if (!grid || !Array.isArray(products)) return;

    grid.innerHTML = products.map(function (p) {
      const safeId = escapeHtml(p.id);
      const p25 = global.computeSackPrice(p.basePricePerKg, 25);
      const p50 = global.computeSackPrice(p.basePricePerKg, 50);
      return (
        '<form class="admin-product-card" data-product-id="' + safeId + '" onsubmit="saveAdminProduct(event, \'' + safeId + '\')">' +
          '<div class="admin-prod-head">' +
            (p.sackPhoto ? '<img src="' + escapeHtml(p.sackPhoto) + '" alt="' + escapeHtml(p.name) + '" class="admin-prod-thumb" loading="lazy">' : '') +
            '<div>' +
              '<h3 class="section-heading-sm">' + escapeHtml(p.name) + '</h3>' +
              '<p class="text-xs text-muted tabular-nums" id="admin-prod-preview-' + safeId + '">25 kg: <strong>' + fmtPeso(p25) + '</strong> · 50 kg (10% off): <strong>' + fmtPeso(p50) + '</strong></p>' +
            '</div>' +
          '</div>' +
          '<div class="admin-prod-fields">' +
            '<div class="form-row-2">' +
              '<div class="form-field">' +
                '<label for="ap-price-' + safeId + '">Price per kg (₱)</label>' +
                '<input type="number" id="ap-price-' + safeId + '" name="basePricePerKg" min="20" max="500" step="1" value="' + Number(p.basePricePerKg) + '" required oninput="previewAdminProductPrices(\'' + safeId + '\', this.value)">' +
              '</div>' +
              '<div class="form-field">' +
                '<label for="ap-best-' + safeId + '">Best For (Dish)</label>' +
                '<input type="text" id="ap-best-' + safeId + '" name="bestFor" maxlength="80" value="' + escapeHtml(p.bestFor) + '" required>' +
              '</div>' +
            '</div>' +
            '<div class="form-row-2">' +
              '<div class="form-field">' +
                '<label for="ap-ratio-' + safeId + '">Water Ratio (1 : X)</label>' +
                '<input type="number" id="ap-ratio-' + safeId + '" name="ratio" min="0.8" max="3" step="0.01" value="' + Number(p.ratio) + '" required>' +
              '</div>' +
              '<div class="form-field">' +
                '<label for="ap-mins-' + safeId + '">Cook Time (mins)</label>' +
                '<input type="number" id="ap-mins-' + safeId + '" name="cookMinutes" min="10" max="60" step="1" value="' + Number(p.cookMinutes) + '" required>' +
              '</div>' +
            '</div>' +
            '<div class="form-field">' +
              '<label for="ap-desc-' + safeId + '">Catalog Description</label>' +
              '<textarea id="ap-desc-' + safeId + '" name="description" rows="2" maxlength="320" required>' + escapeHtml(p.description) + '</textarea>' +
            '</div>' +
            '<div class="form-field">' +
              '<label for="ap-tip-' + safeId + '">Miller\'s Tip</label>' +
              '<input type="text" id="ap-tip-' + safeId + '" name="tip" maxlength="260" value="' + escapeHtml(p.tip) + '" required>' +
            '</div>' +
          '</div>' +
          '<div class="admin-prod-actions">' +
            '<a href="product.php?id=' + encodeURIComponent(p.id) + '" class="btn-link text-sm">Preview Page</a>' +
            '<button type="submit" class="btn-primary btn-pill">Save Variety</button>' +
          '</div>' +
        '</form>'
      );
    }).join("");
  }

  function renderMediaTable(store) {
    const medBody = document.getElementById("admin-media-tbody");
    if (!medBody || !store || !Array.isArray(store.mediaAssets)) return;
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

  function renderAllAdmin(payload) {
    if (!payload) return;
    if (payload.store) adminState.store = payload.store;
    if (Array.isArray(payload.products)) adminState.products = payload.products;
    if (payload.metrics) adminState.metrics = payload.metrics;

    renderDashboard(adminState.store, adminState.metrics);
    renderInventoryTable(adminState.store);
    renderOrdersTable(adminState.store);
    renderProductsManager(adminState.products);
    renderMediaTable(adminState.store);
  }

  function previewAdminProductPrices(productId, rawPricePerKg) {
    const preview = document.getElementById("admin-prod-preview-" + productId);
    const val = Math.max(20, Math.min(500, Math.round(Number(rawPricePerKg || 0))));
    if (!preview || !isFinite(val)) return;
    const p25 = global.computeSackPrice(val, 25);
    const p50 = global.computeSackPrice(val, 50);
    preview.innerHTML = "25 kg: <strong>" + fmtPeso(p25) + "</strong> · 50 kg (10% off): <strong>" + fmtPeso(p50) + "</strong>";
  }

  function postAdminAction(payload, successMsg) {
    return fetch("api/admin.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok) {
          renderAllAdmin(data);
          if (typeof global.invalidateRouteCache === "function") global.invalidateRouteCache();
          if (successMsg) global.showToast(successMsg);
        } else {
          global.showToast((data && data.error) || "Failed to save admin changes.");
        }
        return data;
      })
      .catch(function () {
        global.showToast("Failed to save admin changes.");
      });
  }

  function adjustAdminStock(idx, delta) {
    postAdminAction({ action: "adjust_stock", index: idx, delta: delta }, "Inventory updated and synced across Shop.");
  }

  function updateAdminOrderStatus(orderId, newStatus) {
    postAdminAction({ action: "update_order_status", orderId: orderId, status: newStatus }, "Order status saved.");
  }

  function toggleAdminPaymentStatus(orderId) {
    postAdminAction({ action: "toggle_payment_status", orderId: orderId }, "Transaction payment status updated.");
  }

  function saveAdminProduct(e, productId) {
    if (e) e.preventDefault();
    const form = e ? e.target : null;
    if (!form) return;
    const fd = new FormData(form);
    postAdminAction({
      action: "update_product",
      productId: productId,
      basePricePerKg: Number(fd.get("basePricePerKg") || 58),
      bestFor: String(fd.get("bestFor") || "").trim(),
      ratio: Number(fd.get("ratio") || 1.25),
      cookMinutes: Number(fd.get("cookMinutes") || 18),
      description: String(fd.get("description") || "").trim(),
      tip: String(fd.get("tip") || "").trim()
    }, "Product catalog updated live!");
  }

  function filterAdminOrders() {
    if (adminState.store) renderOrdersTable(adminState.store);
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

  function mountAdminPage() {
    const boot = global.RICEMILL_DATA && global.RICEMILL_DATA.admin;
    if (boot) {
      renderAllAdmin(boot);
    }

    const tablist = document.getElementById("admin-tablist");
    if (tablist && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(tablist, false);
    }
    if (tablist && !tablist.dataset.kbBound) {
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
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.admin = { mount: mountAdminPage };

  global.switchAdminTab = switchAdminTab;
  global.adjustAdminStock = adjustAdminStock;
  global.updateAdminOrderStatus = updateAdminOrderStatus;
  global.toggleAdminPaymentStatus = toggleAdminPaymentStatus;
  global.saveAdminProduct = saveAdminProduct;
  global.previewAdminProductPrices = previewAdminProductPrices;
  global.filterAdminOrders = filterAdminOrders;
  global.toggleMediaAssetStatus = toggleMediaAssetStatus;
  global.uploadSlotMedia = uploadSlotMedia;
})(window);
