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

<section class="container admin-page-container">
  <header class="admin-page-header">
    <div>
      <h1 class="section-title">Mill &amp; Media Administration</h1>
      <p class="section-sub">Manage sales performance, grain inventory alerts, customer transactions, product catalog pricing, and multimedia slots for <?= h(SITE_NAME) ?>.</p>
    </div>
  </header>

  <div class="admin-tablist-wrap">
    <div class="inline-controls admin-tablist" role="tablist" aria-label="Admin sections" id="admin-tablist">
      <button
        type="button"
        role="tab"
        aria-selected="true"
        tabindex="0"
        class="btn-active"
        id="admin-tab-dash"
        onclick="playClick(); switchAdminTab('dashboard')">Sales Dashboard</button>
      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        id="admin-tab-inv"
        onclick="playClick(); switchAdminTab('inventory')"><span>Inventory (<span id="admin-low-count" class="tabular-nums"><?= (int) $metrics['lowStockCount'] ?></span> low)</span></button>
      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        id="admin-tab-ord"
        onclick="playClick(); switchAdminTab('orders')"><span>Orders &amp; Transactions (<span id="admin-order-count" class="tabular-nums"><?= count($store['orders']) ?></span>)</span></button>
      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        id="admin-tab-prod"
        onclick="playClick(); switchAdminTab('products')"><span>Products (<span class="tabular-nums"><?= count($productRows) ?></span>)</span></button>
      <button
        type="button"
        role="tab"
        aria-selected="false"
        tabindex="-1"
        id="admin-tab-med"
        onclick="playClick(); switchAdminTab('media')"><span>Media Library (<span id="admin-media-live-count" class="tabular-nums"><?= $loadedMediaCount ?>/<?= $totalMediaSlots ?></span>)</span></button>
    </div>
  </div>

  <!-- TAB 1: SALES DASHBOARD WITH CHARTS -->
  <div id="admin-panel-dashboard" class="admin-panel-stack" role="tabpanel" aria-labelledby="admin-tab-dash">
    <div id="admin-low-stock-alert" class="admin-alert-banner"<?= $metrics['lowStockCount'] === 0 ? ' hidden' : '' ?>>
      <div>
        <strong>Low-Stock Alert:</strong>
        <span id="admin-low-stock-summary">
          <?php
            $lowNames = array_map(
                static fn(array $r): string => $r['name'] . ' (' . (int) $r['stock'] . ' left)',
                $metrics['lowStockItems']
            );
            echo h(implode(', ', $lowNames));
          ?>
        </span>
      </div>
      <button type="button" class="btn-pill" onclick="playClick(); switchAdminTab('inventory')">Restock Inventory &rarr;</button>
    </div>

    <div class="admin-kpi-grid" aria-label="Key mill metrics">
      <article class="card admin-kpi-card">
        <span class="admin-kpi-label">Total Sales Revenue</span>
        <strong class="admin-kpi-val tabular-nums" id="kpi-total-revenue"><?= h(format_peso((int) $metrics['totalRevenue'])) ?></strong>
        <span class="admin-kpi-sub tabular-nums" id="kpi-revenue-split">
          <?= h(format_peso((int) $metrics['collectedRevenue'])) ?> paid &middot; <?= h(format_peso((int) $metrics['pendingRevenue'])) ?> pending COD/pickup
        </span>
      </article>
      <article class="card admin-kpi-card">
        <span class="admin-kpi-label">Transactions</span>
        <strong class="admin-kpi-val tabular-nums" id="kpi-total-orders"><?= (int) $metrics['totalOrders'] ?></strong>
        <span class="admin-kpi-sub tabular-nums" id="kpi-orders-split">
          <?= (int) $metrics['deliveredOrders'] ?> delivered &middot; <?= (int) $metrics['activeOrders'] ?> in progress
        </span>
      </article>
      <article class="card admin-kpi-card">
        <span class="admin-kpi-label">Sacks Sold</span>
        <strong class="admin-kpi-val tabular-nums" id="kpi-total-sacks"><?= (int) $metrics['totalSacksSold'] ?> sacks</strong>
        <span class="admin-kpi-sub tabular-nums" id="kpi-total-kg">
          <?= number_format((int) $metrics['totalKgSold']) ?> kg milled total
        </span>
      </article>
      <article class="card admin-kpi-card">
        <span class="admin-kpi-label">Inventory Alerts</span>
        <strong class="admin-kpi-val tabular-nums<?= $metrics['lowStockCount'] > 0 ? ' kpi-warn' : '' ?>" id="kpi-low-stock"><?= (int) $metrics['lowStockCount'] ?> low</strong>
        <span class="admin-kpi-sub tabular-nums" id="kpi-out-stock">
          <?= (int) $metrics['outOfStockCount'] ?> out of stock (&lt; 20 threshold)
        </span>
      </article>
    </div>

    <div class="admin-charts-grid">
      <figure class="card admin-chart-card">
        <figcaption class="admin-chart-head">
          <div>
            <h2 class="section-heading-sm">Sales Revenue by Rice Variety</h2>
            <p class="text-muted text-xs">Peso volume and sack count across all six Bulacan varieties.</p>
          </div>
        </figcaption>
        <div id="admin-chart-variety" class="admin-chart-stage" aria-live="polite"></div>
      </figure>

      <figure class="card admin-chart-card">
        <figcaption class="admin-chart-head">
          <div>
            <h2 class="section-heading-sm">Order Pipeline &amp; Sack Weight Mix</h2>
            <p class="text-muted text-xs">Fulfillment stages, 25 kg vs 50 kg cavan split, and Cash on Pickup / COD ratio.</p>
          </div>
        </figcaption>
        <div id="admin-chart-breakdown" class="admin-chart-stage" aria-live="polite"></div>
      </figure>
    </div>

    <div class="card">
      <div class="admin-section-bar">
        <div>
          <h2 class="section-heading-sm">Recent Transactions</h2>
          <p class="text-muted text-xs">Live ledger of customer pickup and Cash on Delivery (COD) orders.</p>
        </div>
        <button type="button" class="btn-pill" onclick="playClick(); switchAdminTab('orders')">Manage All Transactions &rarr;</button>
      </div>
      <div class="table-scroll-wrap" tabindex="0" role="region" aria-label="Recent transactions summary">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Order / TXN</th>
              <th scope="col">Customer</th>
              <th scope="col">Fulfillment</th>
              <th scope="col">Total</th>
              <th scope="col">Payment</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody id="admin-recent-tx-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 2: GRAIN INVENTORY -->
  <div id="admin-panel-inventory" class="card" role="tabpanel" aria-labelledby="admin-tab-inv" hidden>
    <div class="admin-section-bar">
      <div>
        <h2 class="section-heading-sm">Grain Inventory &amp; Low-Stock Monitoring</h2>
        <p class="text-muted text-xs">Varieties under 20 sacks are highlighted as Low Stock. Stock updates immediately sync with Shop availability and Checkout validation.</p>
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
  <div id="admin-panel-orders" class="card" role="tabpanel" aria-labelledby="admin-tab-ord" hidden>
    <div class="admin-section-bar">
      <div>
        <h2 class="section-heading-sm">Orders &amp; Transactions Management</h2>
        <p class="text-muted text-xs">Track fulfillment progress and settle Cash on Pickup / COD payments. Marking an order Delivered automatically records payment as Paid.</p>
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
  <div id="admin-panel-products" class="card" role="tabpanel" aria-labelledby="admin-tab-prod" hidden>
    <div class="admin-section-bar">
      <div>
        <h2 class="section-heading-sm">Product Catalog Management</h2>
        <p class="text-muted text-xs">Edit per-kilogram pricing, paired dish tags, and water cooking ratios. Saved changes update Shop (25 kg &amp; 50 kg 10%-off cavans), Product pages, Rice Kitchen, and Ask Butil immediately.</p>
      </div>
    </div>
    <div id="admin-products-grid" class="admin-products-grid"></div>
  </div>

  <!-- TAB 5: MEDIA LIBRARY -->
  <div id="admin-panel-media" class="card" role="tabpanel" aria-labelledby="admin-tab-med" hidden data-media="Production Checklist - upload real photos and videos directly into media/">
    <h2 class="section-heading-sm">Upload Real Media to Any Slot</h2>
    <p class="text-muted text-sm">Upload a JPG, PNG, WEBP, MP4, or WEBM file to immediately replace any media slot across the site (files are saved in <code>media/</code> and auto-detected on every page).</p>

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
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
