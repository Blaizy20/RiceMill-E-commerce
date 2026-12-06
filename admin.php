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
$avgOrderVal = ((int) $metrics['totalOrders']) > 0 ? (int) round($totalRev / (int) $metrics['totalOrders']) : 0;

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
  <!-- LEFT VERTICAL NAVIGATION SIDEBAR -->
  <aside class="admin-sidebar" aria-label="Mill administration navigation">
    <div class="admin-sidebar-brand">
      <span class="admin-sidebar-eyebrow">Admin Workspace</span>
      <strong class="admin-sidebar-title">Mill &amp; Media Control</strong>
      <span class="admin-sidebar-loc">San Juan, Balagtas, Bulacan</span>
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
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
            <path d="m3.3 7 8.7 5 8.7-5"/>
            <path d="M12 22V12"/>
          </svg>
        </span>
        <span class="admin-nav-label">Inventory</span>
        <span class="admin-nav-badge<?= $metrics['lowStockCount'] > 0 ? ' is-warn' : '' ?> tabular-nums" id="admin-low-count"><?= (int) $metrics['lowStockCount'] ?> low</span>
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
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
            <path d="M8 7h8"/>
            <path d="M8 11h8"/>
            <path d="M8 15h5"/>
          </svg>
        </span>
        <span class="admin-nav-label">Orders</span>
        <span class="admin-nav-badge tabular-nums" id="admin-order-count"><?= count($store['orders']) ?></span>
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
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
            <path d="M7 7h.01"/>
          </svg>
        </span>
        <span class="admin-nav-label">Products</span>
        <span class="admin-nav-badge tabular-nums"><?= count($productRows) ?></span>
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
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect width="18" height="18" x="3" y="3" rx="2"/>
            <circle cx="9" cy="9" r="2"/>
            <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
          </svg>
        </span>
        <span class="admin-nav-label">Media Library</span>
        <span class="admin-nav-badge tabular-nums" id="admin-media-live-count"><?= $loadedMediaCount ?>/<?= $totalMediaSlots ?></span>
      </button>
    </div>

    <!-- SIDEBAR LIVE LOW-STOCK WATCH (Always visible without taking main canvas height) -->
    <div id="admin-low-stock-alert" class="sidebar-alert-card<?= $metrics['lowStockCount'] === 0 ? ' is-healthy' : '' ?>">
      <div class="sidebar-alert-head">
        <span class="sidebar-alert-dot" aria-hidden="true"></span>
        <strong id="sidebar-alert-heading"><?= $metrics['lowStockCount'] > 0 ? 'Low-Stock Watch' : 'Inventory Healthy' ?></strong>
      </div>
      <p class="sidebar-alert-copy" id="admin-low-stock-summary">
        <?php
          if ($metrics['lowStockCount'] > 0) {
              $lowNames = array_map(
                  static fn(array $r): string => $r['name'] . ' (' . (int) $r['stock'] . ' left)',
                  $metrics['lowStockItems']
              );
              echo h(implode(' · ', $lowNames));
          } else {
              echo 'All 6 varieties are stocked above the 20-sack threshold.';
          }
        ?>
      </p>
      <button type="button" class="sidebar-alert-btn" onclick="playClick(); switchAdminTab('inventory')">
        <?= $metrics['lowStockCount'] > 0 ? 'Restock Inventory &rarr;' : 'Inspect Stock &rarr;' ?>
      </button>
    </div>

    <div class="admin-sidebar-foot">
      <a href="shop.php" class="sidebar-back-link">&larr; View Storefront</a>
      <span class="sidebar-sync-pill"><span class="sync-live-dot" aria-hidden="true"></span>JSON Live</span>
    </div>
  </aside>

  <!-- RIGHT MAIN CONTENT CANVAS -->
  <div class="admin-main-canvas">
    <header class="admin-topbar">
      <div class="admin-topbar-title-group">
        <h1 class="admin-view-title" id="admin-active-title">Sales Dashboard</h1>
        <p class="admin-view-sub" id="admin-active-sub">Live sales performance, cash collection progress, and recent customer orders.</p>
      </div>
      <div class="admin-topbar-actions">
        <button type="button" class="btn-pill admin-quick-btn" id="admin-topbar-cta" onclick="playClick(); switchAdminTab('orders')">
          All Transactions &rarr;
        </button>
      </div>
    </header>

    <!-- TAB 1: ONE-SCREEN EXECUTIVE SALES DASHBOARD -->
    <div id="admin-panel-dashboard" class="admin-dash-layout" role="tabpanel" aria-labelledby="admin-tab-dash">
      <!-- BAND 1: HIERARCHICAL KPI STRIP -->
      <div class="admin-kpi-grid" aria-label="Key mill performance statistics">
        <!-- HERO PRIMARY METRIC: REVENUE & CASH COLLECTION -->
        <article class="admin-kpi-card kpi-card-hero">
          <div class="kpi-head-row">
            <span class="admin-kpi-label">Total Sales Revenue</span>
            <span class="kpi-hero-badge tabular-nums" id="kpi-collection-pct"><?= $collectionPct ?>% paid</span>
          </div>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-revenue"><?= h(format_peso($totalRev)) ?></strong>
          <div class="kpi-progress-track" aria-hidden="true">
            <div class="kpi-progress-fill" id="kpi-collection-bar" style="width: <?= $collectionPct ?>%"></div>
          </div>
          <span class="admin-kpi-sub tabular-nums" id="kpi-revenue-split">
            <?= h(format_peso($collectedRev)) ?> collected &middot; <?= h(format_peso((int) $metrics['pendingRevenue'])) ?> pending COD/pickup
          </span>
        </article>

        <!-- SECONDARY METRIC: ORDERS & AVERAGE TICKET -->
        <article class="card admin-kpi-card kpi-card-accent-green">
          <div class="kpi-head-row">
            <span class="admin-kpi-label">Transactions</span>
            <span class="kpi-chip tabular-nums" id="kpi-avg-order">Avg <?= h(format_peso($avgOrderVal)) ?></span>
          </div>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-orders"><?= (int) $metrics['totalOrders'] ?></strong>
          <div class="kpi-inline-pills tabular-nums" id="kpi-orders-split">
            <span class="kpi-dot-stat stat-good"><?= (int) $metrics['deliveredOrders'] ?> delivered</span>
            <span class="kpi-dot-stat stat-active"><?= (int) $metrics['activeOrders'] ?> in progress</span>
          </div>
        </article>

        <!-- SECONDARY METRIC: VOLUME MILLED & SOLD -->
        <article class="card admin-kpi-card kpi-card-accent-gold">
          <div class="kpi-head-row">
            <span class="admin-kpi-label">Volume Sold</span>
            <span class="kpi-chip kpi-chip-gold tabular-nums" id="kpi-total-kg"><?= number_format((int) $metrics['totalKgSold']) ?> kg</span>
          </div>
          <strong class="admin-kpi-val tabular-nums" id="kpi-total-sacks"><?= (int) $metrics['totalSacksSold'] ?> sacks</strong>
          <span class="admin-kpi-sub tabular-nums" id="kpi-sack-split-sub">
            <?= (int) ($metrics['bySackSize']['25']['sacks'] ?? 0) ?>&times; 25 kg &middot; <?= (int) ($metrics['bySackSize']['50']['sacks'] ?? 0) ?>&times; 50 kg cavans
          </span>
        </article>

        <!-- ACTIONABLE RISK METRIC: STOCK ALERTS -->
        <button type="button" class="card admin-kpi-card kpi-card-alert<?= $metrics['lowStockCount'] > 0 ? ' has-alert' : '' ?>" id="kpi-alert-card" onclick="playClick(); switchAdminTab('inventory')">
          <div class="kpi-head-row">
            <span class="admin-kpi-label">Stock Alerts</span>
            <span class="kpi-chip <?= $metrics['lowStockCount'] > 0 ? 'kpi-chip-warn' : 'kpi-chip-good' ?>" id="kpi-alert-pill">
              <?= $metrics['lowStockCount'] > 0 ? 'Restock &rarr;' : 'Healthy' ?>
            </span>
          </div>
          <strong class="admin-kpi-val tabular-nums<?= $metrics['lowStockCount'] > 0 ? ' kpi-warn' : '' ?>" id="kpi-low-stock"><?= (int) $metrics['lowStockCount'] ?> low</strong>
          <span class="admin-kpi-sub tabular-nums" id="kpi-out-stock">
            <?= (int) $metrics['outOfStockCount'] ?> out of stock (&lt; 20 threshold)
          </span>
        </button>
      </div>

      <!-- BAND 2: ONE-SCREEN BENTO WORKSPACE (RECENT TRANSACTIONS + PIPELINE LEFT | REVENUE LEADERS RIGHT) -->
      <div class="admin-bento-grid">
        <!-- LEFT COLUMN: RECENT TRANSACTIONS + FULFILLMENT PIPELINE & SACK MIX -->
        <div class="admin-bento-col-left">
          <section class="card admin-panel-compact admin-tx-card" aria-labelledby="dash-tx-heading">
            <div class="admin-card-head-compact">
              <div>
                <h2 class="admin-card-title" id="dash-tx-heading">Recent Transactions</h2>
                <p class="text-muted text-xs">Click Pending to settle cash on pickup or COD immediately.</p>
              </div>
              <button type="button" class="admin-inline-link" onclick="playClick(); switchAdminTab('orders')">Manage all &rarr;</button>
            </div>
            <div class="table-scroll-wrap table-wrap-compact" tabindex="0" role="region" aria-label="Recent transactions summary">
              <table class="admin-table admin-table-compact">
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
          </section>

          <figure class="card admin-panel-compact admin-mix-card">
            <figcaption class="admin-card-head-compact">
              <div>
                <h2 class="admin-card-title">Fulfillment Pipeline &amp; Cavan Share</h2>
                <p class="text-muted text-xs">Order flow stages and 25 kg vs. 50 kg bulk revenue share.</p>
              </div>
            </figcaption>
            <div id="admin-chart-breakdown" class="admin-chart-stage-compact" aria-live="polite"></div>
          </figure>
        </div>

        <!-- RIGHT COLUMN: REVENUE BY RICE VARIETY LEADERBOARD -->
        <figure class="card admin-panel-compact admin-variety-card">
          <figcaption class="admin-card-head-compact">
            <div>
              <h2 class="admin-card-title">Sales Revenue by Variety</h2>
              <p class="text-muted text-xs">Ranked by peso share with live stock health per grain.</p>
            </div>
            <span class="kpi-chip kpi-chip-gold tabular-nums" id="dash-top-variety-badge">Top Earner</span>
          </figcaption>
          <div id="admin-chart-variety" class="admin-chart-stage-variety" aria-live="polite"></div>
          <div class="admin-insight-strip" id="dash-revenue-insight"></div>
        </figure>
      </div>
    </div>

    <!-- TAB 2: GRAIN INVENTORY -->
    <div id="admin-panel-inventory" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-inv" hidden>
      <div class="admin-section-bar">
        <div>
          <h2 class="section-heading-sm">Grain Inventory &amp; Low-Stock Monitoring</h2>
          <p class="text-muted text-xs">Varieties under 20 sacks are flagged as Low Stock. Adjustments immediately sync with Shop availability and Checkout stock validation.</p>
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
          <h2 class="section-heading-sm">Orders &amp; Transactions Ledger</h2>
          <p class="text-muted text-xs">Update fulfillment stages and settle Cash on Pickup / COD payments. Marking an order Delivered records payment as Paid.</p>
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
          <h2 class="section-heading-sm">Product Catalog Management</h2>
          <p class="text-muted text-xs">Edit per-kilogram pricing, paired dish tags, and water cooking ratios. Saved changes update Shop (25 kg &amp; 50 kg 10%-off cavans), Product pages, Rice Kitchen, and Ask Butil live.</p>
        </div>
      </div>
      <div id="admin-products-grid" class="admin-products-grid"></div>
    </div>

    <!-- TAB 5: MEDIA LIBRARY -->
    <div id="admin-panel-media" class="card admin-module-card" role="tabpanel" aria-labelledby="admin-tab-med" hidden data-media="Production Checklist - upload real photos and videos directly into media/">
      <h2 class="section-heading-sm">Upload Real Media to Any Slot</h2>
      <p class="text-muted text-sm">Upload a JPG, PNG, WEBP, MP4, or WEBM file to replace any media slot across the site (files are saved in <code>media/</code> and auto-detected on every page).</p>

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
