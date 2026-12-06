<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$store = load_store();
$metrics = compute_sales_metrics($store, $PRODUCTS);
$orderStatuses = ['Order placed', 'Milled and packed', 'Out for delivery', 'Delivered'];
$loadedMediaCount = count(array_filter($MEDIA_FILES, static fn(string $v): bool => $v !== ''));
$totalMediaSlots = count($MEDIA_FILES);

$productRows = [];
foreach ($PRODUCTS as $p) {
    $pid = (string) $p['id'];
    $r = $RATIOS[$pid] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
    $productRows[] = [
        'id' => $pid,
        'name' => (string) $p['name'],
        'basePricePerKg' => (int) $p['basePricePerKg'],
        'price25' => compute_sack_price((int) $p['basePricePerKg'], 25),
        'price50' => compute_sack_price((int) $p['basePricePerKg'], 50),
        'bestFor' => (string) $p['bestFor'],
        'description' => (string) $p['description'],
        'tip' => (string) $p['tip'],
        'ratio' => (float) $r['ratio'],
        'cookMinutes' => (int) $r['cookMinutes'],
        'sackPhoto' => (string) ($p['sackPhoto'] ?? ''),
    ];
}

$totalRev = max(0, (int) $metrics['totalRevenue']);
$collectedRev = max(0, (int) $metrics['collectedRevenue']);
$collectionPct = $totalRev > 0 ? (int) round(($collectedRev / $totalRev) * 100) : 0;

$activePage = 'admin';
$pageTitle = 'Mill & Media Admin';
$extraClientData = [
    'admin' => [
        'store' => [
            'inventory' => $store['inventory'],
            'orders' => $store['orders'],
            'mediaAssets' => $store['mediaAssets'],
        ],
        'products' => $productRows,
        'metrics' => $metrics,
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-workspace">
  <!-- CALM LEFT VERTICAL SIDEBAR -->
  <aside class="admin-sidebar" aria-label="Mill administration navigation">
    <div class="admin-sidebar-brand">
      <strong class="admin-sidebar-title">Admin Portal</strong>
    </div>

    <div class="admin-nav-rail" role="tablist" aria-label="Admin modules" aria-orientation="vertical" id="admin-tablist">
      <button
        type="button"
        role="tab"
        aria-selected="true"
        tabindex="0"
        class="admin-nav-item btn-active"
        id="admin-tab-dash"
        onclick="playClick(); switchAdminTab('dashboard')">
        <span class="admin-nav-icon" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="12" width="4" height="9" rx="1"/>
            <rect x="10" y="7" width="4" height="14" rx="1"/>
            <rect x="17" y="3" width="4" height="18" rx="1"/>
          </svg>
        </span>
        <span class="admin-nav-label">Sales Dashboard</span>
      </button>

      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        class="admin-nav-item"
        id="admin-tab-inv"
        onclick="playClick(); switchAdminTab('inventory')">
        <span class="admin-nav-icon" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
            <path d="m3.3 7 8.7 5 8.7-5"/>
            <path d="M12 22V12"/>
          </svg>
        </span>
        <span class="admin-nav-label">Inventory</span>
        <span class="admin-nav-count<?= $metrics['lowStockCount'] > 0 ? ' is-warn' : '' ?> tabular-nums" id="admin-low-count"><?= (int) $metrics['lowStockCount'] ?> low</span>
      </button>

      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        class="admin-nav-item"
        id="admin-tab-ord"
        onclick="playClick(); switchAdminTab('orders')">
        <span class="admin-nav-icon" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
            <path d="M8 7h8"/>
            <path d="M8 11h8"/>
            <path d="M8 15h5"/>
          </svg>
        </span>
        <span class="admin-nav-label">Orders</span>
        <span class="admin-nav-count tabular-nums" id="admin-order-count"><?= count($store['orders']) ?></span>
      </button>

      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        class="admin-nav-item"
        id="admin-tab-prod"
        onclick="playClick(); switchAdminTab('products')">
        <span class="admin-nav-icon" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
            <path d="M7 7h.01"/>
          </svg>
        </span>
        <span class="admin-nav-label">Products</span>
        <span class="admin-nav-count tabular-nums"><?= count($productRows) ?></span>
      </button>

      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        class="admin-nav-item"
        id="admin-tab-med"
        onclick="playClick(); switchAdminTab('media')">
        <span class="admin-nav-icon" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect width="18" height="18" x="3" y="3" rx="2"/>
            <circle cx="9" cy="9" r="2"/>
            <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
          </svg>
        </span>
        <span class="admin-nav-label">Media Library</span>
        <span class="admin-nav-count tabular-nums" id="admin-media-live-count"><?= $loadedMediaCount ?>/<?= $totalMediaSlots ?></span>
      </button>
    </div>

    <div class="admin-sidebar-foot">
      <a href="shop.php" class="sidebar-back-link">&larr; Back to Shop</a>
    </div>
  </aside>

  <!-- MAIN CONTENT WORKSPACE -->
  <div class="admin-main-canvas">
    <header class="admin-topbar">
      <h1 class="admin-view-title" id="admin-active-title">Sales Dashboard</h1>
    </header>

    <!-- TAB 1: SPACIOUS, SCANNABLE ONE-SCREEN SALES DASHBOARD -->
    <div id="admin-panel-dashboard" class="admin-dash-layout" role="tabpanel" aria-labelledby="admin-tab-dash">
      <!-- BAND 1: CLEAN 4-METRIC HIERARCHY -->
      <div class="admin-kpi-grid" aria-label="Key mill statistics">
        <article class="admin-kpi-card kpi-card-hero">
          <span class="admin-kpi-label">Total Revenue</span>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-revenue"><?= h(format_peso($totalRev)) ?></strong>
          <div class="kpi-progress-track" aria-hidden="true">
            <div class="kpi-progress-fill" id="kpi-collection-bar" style="width: <?= $collectionPct ?>%"></div>
          </div>
          <span class="admin-kpi-sub tabular-nums" id="kpi-revenue-split">
            <?= h(format_peso($collectedRev)) ?> paid &middot; <?= h(format_peso((int) $metrics['pendingRevenue'])) ?> pending
          </span>
        </article>

        <article class="card admin-kpi-card">
          <span class="admin-kpi-label">Orders</span>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-orders"><?= (int) $metrics['totalOrders'] ?></strong>
          <span class="admin-kpi-sub tabular-nums" id="kpi-orders-split">
            <?= (int) $metrics['deliveredOrders'] ?> delivered &middot; <?= (int) $metrics['activeOrders'] ?> in progress
          </span>
        </article>

        <article class="card admin-kpi-card">
          <span class="admin-kpi-label">Volume Sold</span>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-sacks"><?= (int) $metrics['totalSacksSold'] ?> sacks</strong>
          <span class="admin-kpi-sub tabular-nums" id="kpi-sack-split-sub">
            <?= number_format((int) $metrics['totalKgSold']) ?> kg &middot; <?= (int) ($metrics['bySackSize']['25']['sacks'] ?? 0) ?>&times;25 kg, <?= (int) ($metrics['bySackSize']['50']['sacks'] ?? 0) ?>&times;50 kg
          </span>
        </article>

        <button type="button" class="card admin-kpi-card kpi-card-alert<?= $metrics['lowStockCount'] > 0 ? ' has-alert' : '' ?>" id="kpi-alert-card" onclick="playClick(); switchAdminTab('inventory')">
          <span class="admin-kpi-label">Low Stock</span>
          <strong class="admin-kpi-val tabular-nums<?= $metrics['lowStockCount'] > 0 ? ' kpi-warn' : '' ?>" id="kpi-low-stock"><?= (int) $metrics['lowStockCount'] ?> <?= ((int) $metrics['lowStockCount']) === 1 ? 'variety' : 'varieties' ?></strong>
          <span class="admin-kpi-sub" id="kpi-out-stock">
            <?= $metrics['lowStockCount'] > 0 ? 'Under 20 sacks &middot; Restock &rarr;' : 'All stock healthy &rarr;' ?>
          </span>
        </button>
      </div>

      <!-- BAND 2: TWO SPACIOUS SIDE-BY-SIDE CARDS -->
      <div class="admin-bento-grid">
        <!-- LEFT: RECENT TRANSACTIONS + COMPACT PIPELINE FOOTER -->
        <section class="card admin-surface-card admin-tx-card" aria-labelledby="dash-tx-heading">
          <div class="admin-card-head">
            <h2 class="admin-card-title" id="dash-tx-heading">Recent Transactions</h2>
            <button type="button" class="admin-inline-link" onclick="playClick(); switchAdminTab('orders')">View all &rarr;</button>
          </div>

          <div class="table-scroll-wrap table-wrap-clean" tabindex="0" role="region" aria-label="Recent transactions summary">
            <table class="admin-table admin-table-clean">
              <thead>
                <tr>
                  <th scope="col">Order</th>
                  <th scope="col">Customer</th>
                  <th scope="col">Total</th>
                  <th scope="col">Payment</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="admin-recent-tx-tbody"></tbody>
            </table>
          </div>

          <div class="admin-card-footer-strip tabular-nums" id="admin-pipeline-strip" aria-live="polite"></div>
        </section>

        <!-- RIGHT: SALES BY VARIETY + CAVAN SPLIT FOOTER -->
        <figure class="card admin-surface-card admin-variety-card">
          <figcaption class="admin-card-head">
            <h2 class="admin-card-title">Sales by Variety</h2>
            <span class="admin-head-meta tabular-nums" id="dash-top-variety-meta"></span>
          </figcaption>

          <div id="admin-chart-variety" class="admin-chart-stage-variety" aria-live="polite"></div>

          <div id="admin-cavan-mix" class="admin-cavan-footer" aria-live="polite"></div>
        </figure>
      </div>
    </div>

    <!-- TAB 2: GRAIN INVENTORY -->
    <div id="admin-panel-inventory" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-inv" hidden>
      <div class="admin-section-bar">
        <div>
          <h2 class="section-heading-sm">Grain Inventory</h2>
          <p class="text-muted text-xs">Varieties under 20 sacks are highlighted. Adjustments sync immediately with Shop and Checkout.</p>
        </div>
      </div>
      <div class="table-scroll-wrap" tabindex="0" role="region" aria-label="Grain inventory table">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Variety Name</th>
              <th scope="col">Stock (Sacks)</th>
              <th scope="col">Status</th>
              <th scope="col">Quick Adjust</th>
            </tr>
          </thead>
          <tbody id="admin-inv-tbody"></tbody>
        </table>
      </div>
    </div>

    <!-- TAB 3: ORDERS & TRANSACTIONS -->
    <div id="admin-panel-orders" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-ord" hidden>
      <div class="admin-section-bar">
        <div>
          <h2 class="section-heading-sm">All Orders &amp; Transactions</h2>
          <p class="text-muted text-xs">Settle Cash on Pickup / COD payments and update fulfillment stages.</p>
        </div>
        <search class="admin-orders-filter">
          <label for="admin-order-search" class="visually-hidden">Search orders by reference or customer name</label>
          <input type="search" id="admin-order-search" class="admin-search-input" placeholder="Search ORD / customer..." oninput="filterAdminOrders()">
          <label for="admin-order-status-filter" class="visually-hidden">Filter by fulfillment status</label>
          <select id="admin-order-status-filter" onchange="filterAdminOrders()">
            <option value="all">All Statuses</option>
            <?php foreach ($orderStatuses as $st): ?>
              <option value="<?= h($st) ?>"><?= h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </search>
      </div>

      <div class="table-scroll-wrap" tabindex="0" role="region" aria-label="Orders and transactions table">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Order &amp; Date</th>
              <th scope="col">Customer &amp; Fulfillment</th>
              <th scope="col">Items &amp; Weight</th>
              <th scope="col">Total &amp; Payment</th>
              <th scope="col">Fulfillment Status</th>
            </tr>
          </thead>
          <tbody id="admin-orders-tbody"></tbody>
        </table>
      </div>
    </div>

    <!-- TAB 4: PRODUCT MANAGEMENT -->
    <div id="admin-panel-products" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-prod" hidden>
      <div class="admin-section-bar">
        <div>
          <h2 class="section-heading-sm">Product Catalog</h2>
          <p class="text-muted text-xs">Changes update 25 kg &amp; 50 kg pricing, Rice Kitchen ratios, and Ask Butil immediately.</p>
        </div>
      </div>
      <div id="admin-products-grid" class="admin-products-grid"></div>
    </div>

    <!-- TAB 5: MEDIA LIBRARY -->
    <div id="admin-panel-media" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-med" hidden data-media="Production Checklist - upload real photos and videos directly into media/">
      <h2 class="section-heading-sm">Upload Real Media to Any Slot</h2>
      <p class="text-muted text-sm">Upload a JPG, PNG, WEBP, MP4, or WEBM file to replace any media slot across the site.</p>

      <form id="media-upload-form" class="media-upload-bar" onsubmit="uploadSlotMedia(event)">
        <div>
          <label for="media-slot-select" class="control-label">Target Media Slot</label>
          <select id="media-slot-select" name="slotKey" class="kitchen-select">
            <?php foreach ($MEDIA_FILES as $key => $val): ?>
              <option value="<?= h($key) ?>"><?= h($key) ?><?= $val !== '' ? ' (Loaded)' : ' (Empty Slot)' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="media-file-input" class="control-label">Image or Video File</label>
          <input type="file" id="media-file-input" name="mediaFile" class="media-file-input" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,image/*,video/*" required>
        </div>
        <div>
          <button type="submit" id="media-upload-btn" class="btn-primary">Upload Media</button>
        </div>
      </form>

      <h2 class="section-heading-sm">Multimedia Production Checklist</h2>
      <div class="table-scroll-wrap" tabindex="0" role="region" aria-label="Multimedia production checklist">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Media Asset</th>
              <th scope="col">Type</th>
              <th scope="col">Location on Site</th>
              <th scope="col">Status (Click to Toggle)</th>
            </tr>
          </thead>
          <tbody id="admin-media-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
