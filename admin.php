<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/store.php';

$store = load_store();
$orderStatuses = ['Order placed', 'Milled and packed', 'Out for delivery', 'Delivered'];
$loadedMediaCount = count(array_filter($MEDIA_FILES, static fn(string $v): bool => $v !== ''));
$totalMediaSlots = count($MEDIA_FILES);

$activePage = 'admin';
$pageTitle = 'Mill & Media Admin';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
  <h1 class="section-title">Mill &amp; Media Administration</h1>
  <p class="section-sub">Persistent PHP-backed management panel for stock levels, customer orders, and multimedia assets (saved in <code>data/store.json</code> and <code>media/</code>).</p>

  <div class="inline-controls stack-md" role="tablist" aria-label="Admin sections" id="admin-tablist">
    <button
      type="button"
      role="tab"
      aria-selected="true"
      aria-controls="admin-panel-inventory"
      tabindex="0"
      class="btn-active"
      id="admin-tab-inv"
      onclick="playClick(); switchAdminTab('inventory')">Inventory</button>
    <button
      type="button"
      role="tab"
      aria-selected="false"
      aria-controls="admin-panel-orders"
      tabindex="-1"
      id="admin-tab-ord"
      onclick="playClick(); switchAdminTab('orders')">Orders (<span id="admin-order-count" class="tabular-nums"><?= count($store['orders']) ?></span>)</button>
    <button
      type="button"
      role="tab"
      aria-selected="false"
      aria-controls="admin-panel-media"
      tabindex="-1"
      id="admin-tab-med"
      onclick="playClick(); switchAdminTab('media')">Media Library (<span id="admin-media-live-count" class="tabular-nums"><?= $loadedMediaCount ?>/<?= $totalMediaSlots ?></span>)</button>
  </div>

  <div id="admin-panel-inventory" class="card" role="tabpanel" aria-labelledby="admin-tab-inv">
    <h2 class="section-heading-sm">Grain Inventory (Rows under 20 sacks highlighted as Low)</h2>
    <div class="table-scroll-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th scope="col">Variety Name</th>
            <th scope="col">Stock (Sacks)</th>
            <th scope="col">Status</th>
            <th scope="col">Quick Adjust</th>
          </tr>
        </thead>
        <tbody id="admin-inv-tbody">
          <?php if (empty($store['inventory'])): ?>
            <tr>
              <td colspan="4" class="empty-state-table-cell">
                <div class="empty-state-box">
                  <div class="empty-state-emblem-wrap" aria-hidden="true">
                    <svg class="empty-state-emblem" width="48" height="48" viewBox="0 0 64 64" focusable="false">
                      <use href="#mill-empty-sack-mark"></use>
                    </svg>
                  </div>
                  <strong class="empty-state-title">No rice stock recorded</strong>
                  <p class="empty-state-copy">Add inventory rows in the mill store to track 25 kg and 50 kg sack stock.</p>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($store['inventory'] as $idx => $row):
              $isLow = ((int) $row['stock']) < 20;
            ?>
              <tr class="<?= $isLow ? 'row-low' : '' ?>">
                <td><?= h($row['name']) ?></td>
                <td><?= (int) $row['stock'] ?> sacks</td>
                <td><?= $isLow ? 'Low Stock (&lt; 20)' : 'In Stock' ?></td>
                <td>
                  <div class="inline-controls">
                    <button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(<?= (int) $idx ?>, -5)" aria-label="Decrease <?= h($row['name']) ?> stock by 5">-5</button>
                    <button type="button" class="btn-stepper" onclick="playClick(); adjustAdminStock(<?= (int) $idx ?>, 5)" aria-label="Increase <?= h($row['name']) ?> stock by 5">+5</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="admin-panel-orders" class="card" role="tabpanel" aria-labelledby="admin-tab-ord" hidden>
    <h2 class="section-heading-sm">Recent Orders</h2>
    <div class="table-scroll-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th scope="col">Order ID</th>
            <th scope="col">Items Summary</th>
            <th scope="col">Total</th>
            <th scope="col">Fulfillment Status</th>
          </tr>
        </thead>
        <tbody id="admin-orders-tbody">
          <?php if (empty($store['orders'])): ?>
            <tr>
              <td colspan="4" class="empty-state-table-cell">
                <div class="empty-state-box">
                  <div class="empty-state-emblem-wrap" aria-hidden="true">
                    <svg class="empty-state-emblem" width="48" height="48" viewBox="0 0 64 64" focusable="false">
                      <use href="#mill-empty-sack-mark"></use>
                    </svg>
                  </div>
                  <strong class="empty-state-title">No customer orders yet</strong>
                  <p class="empty-state-copy">Orders placed from the Shop will appear here automatically.</p>
                  <a href="shop.php" class="btn-link btn-primary btn-pill empty-state-cta">Open Shop <span aria-hidden="true">&rarr;</span></a>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($store['orders'] as $idx => $ord): ?>
              <tr>
                <td><a href="confirmation.php?order=<?= rawurlencode($ord['id']) ?>" class="admin-order-link"><?= h($ord['id']) ?></a></td>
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
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="admin-panel-media" class="card" role="tabpanel" aria-labelledby="admin-tab-med" hidden data-media="Production Checklist - upload real photos and videos directly into media/">
    <h2 class="section-heading-sm">Upload Real Media to Any Slot</h2>
    <p class="text-muted text-sm">Upload a JPG, PNG, WEBP, MP4, or WEBM file to immediately replace a sample SVG across the site (files are saved in <code>media/</code> and auto-detected on every page).</p>

    <form id="media-upload-form" class="media-upload-bar" onsubmit="uploadSlotMedia(event)">
      <div>
        <label for="media-slot-select" class="control-label">Target Media Slot</label>
        <select id="media-slot-select" name="slotKey" class="kitchen-select">
          <?php foreach ($MEDIA_FILES as $key => $val): ?>
            <option value="<?= h($key) ?>"><?= h($key) ?><?= $val !== '' ? ' (Loaded)' : ' (SVG Sample)' ?></option>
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
    <div class="table-scroll-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th scope="col">Media Asset</th>
            <th scope="col">Type</th>
            <th scope="col">Location on Site</th>
            <th scope="col">Status (Click to Toggle)</th>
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
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
