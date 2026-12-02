<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/store.php';

$store = load_store();
$orderStatuses = ['Order placed', 'Milled and packed', 'Out for delivery', 'Delivered'];

$activePage = 'admin';
$pageTitle = 'Mill & Media Admin';
$pageScript = 'admin.js';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
  <h1 class="section-title">Mill &amp; Media Administration</h1>
  <p class="section-sub">Persistent PHP-backed management panel for stock levels, customer orders, and multimedia production status (saved in <code>data/store.json</code>).</p>

  <div class="inline-controls" style="margin-bottom:1rem;" role="tablist" aria-label="Admin tabs">
    <button type="button" class="btn-active" id="admin-tab-inv" onclick="playClick(); switchAdminTab('inventory')">Inventory</button>
    <button type="button" id="admin-tab-ord" onclick="playClick(); switchAdminTab('orders')">Orders (<?= count($store['orders']) ?>)</button>
    <button type="button" id="admin-tab-med" onclick="playClick(); switchAdminTab('media')">Media Library</button>
  </div>

  <div id="admin-panel-inventory" class="card">
    <h3>Grain Inventory (Rows under 20 sacks highlighted as Low)</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Variety Name</th>
          <th>Stock (Sacks)</th>
          <th>Status</th>
          <th>Quick Adjust</th>
        </tr>
      </thead>
      <tbody id="admin-inv-tbody">
        <?php foreach ($store['inventory'] as $idx => $row):
          $isLow = ((int) $row['stock']) < 20;
        ?>
          <tr class="<?= $isLow ? 'row-low' : '' ?>">
            <td><?= h($row['name']) ?></td>
            <td><?= (int) $row['stock'] ?> sacks</td>
            <td><?= $isLow ? 'Low Stock (&lt; 20)' : 'In Stock' ?></td>
            <td>
              <div class="inline-controls">
                <button type="button" onclick="playClick(); adjustAdminStock(<?= (int) $idx ?>, -5)">-5</button>
                <button type="button" onclick="playClick(); adjustAdminStock(<?= (int) $idx ?>, 5)">+5</button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div id="admin-panel-orders" class="card" style="display:none;">
    <h3>Recent Orders</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Items Summary</th>
          <th>Total</th>
          <th>Fulfillment Status</th>
        </tr>
      </thead>
      <tbody id="admin-orders-tbody">
        <?php foreach ($store['orders'] as $idx => $ord): ?>
          <tr>
            <td><strong><a href="confirmation.php?order=<?= rawurlencode($ord['id']) ?>" style="color:var(--accent-dark);"><?= h($ord['id']) ?></a></strong></td>
            <td><?= h($ord['summary']) ?></td>
            <td><?= h($ord['total']) ?></td>
            <td>
              <select onchange="playClick(); updateAdminOrderStatus(<?= (int) $idx ?>, this.value)" aria-label="Order status for <?= h($ord['id']) ?>">
                <?php foreach ($orderStatuses as $st): ?>
                  <option value="<?= h($st) ?>"<?= ($ord['status'] ?? '') === $st ? ' selected' : '' ?>><?= h($st) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div id="admin-panel-media" class="card" style="display:none;" data-media="Production Checklist - tracks real media assets to replace sample visuals">
    <h3>Multimedia Production Library</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Media Asset</th>
          <th>Type</th>
          <th>Location on Site</th>
          <th>Status (Click to Toggle)</th>
        </tr>
      </thead>
      <tbody id="admin-media-tbody">
        <?php foreach ($store['mediaAssets'] as $idx => $m):
          $isCollected = ($m['status'] ?? '') === 'Collected';
        ?>
          <tr>
            <td><strong><?= h($m['media']) ?></strong></td>
            <td><?= h($m['type']) ?></td>
            <td><?= h($m['location']) ?></td>
            <td>
              <button type="button" class="<?= $isCollected ? 'btn-active' : '' ?>" onclick="playClick(); toggleMediaAssetStatus(<?= (int) $idx ?>)">
                <?= h($m['status']) ?>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
