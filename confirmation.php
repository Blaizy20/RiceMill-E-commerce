<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$requestedOrderId = isset($_GET['order']) ? trim((string) $_GET['order']) : ((string) ($_SESSION['last_order_id'] ?? ''));
$notFoundQuery = '';
$order = $requestedOrderId !== '' ? find_order_by_id($requestedOrderId) : null;

if ($requestedOrderId !== '' && $order === null) {
    $notFoundQuery = $requestedOrderId;
}

if ($order === null) {
    $store = load_store();
    $order = $store['orders'][0] ?? normalize_order_record([
        'id' => 'ORD-00000',
        'summary' => '1x Trishia Super Sinandomeng (25kg)',
        'totalAmount' => 1450,
        'status' => 'Order placed',
        'firstProductId' => 'super_sinandomeng',
        'firstSizeKg' => DEFAULT_SACK_SIZE,
    ]);
}

$firstProduct = get_product_by_id((string) ($order['firstProductId'] ?? 'super_sinandomeng'));
$statusMap = [
    'Order placed' => 0,
    'Milled and packed' => 1,
    'Out for delivery' => 2,
    'Delivered' => 3,
];
$initialStep = $statusMap[$order['status'] ?? 'Order placed'] ?? 0;
$orderItems = isset($order['items']) && is_array($order['items']) ? $order['items'] : [];
$isPaid = ($order['paymentStatus'] ?? 'Pending') === 'Paid';

$activePage = 'confirmation';
$pageTitle = 'Order Tracker ' . $order['id'];
$pageScript = 'confirmation.js';
$extraClientData = [
    'confirmation' => [
        'orderId' => $order['id'],
        'transactionRef' => $order['transactionRef'] ?? '',
        'firstProductId' => $firstProduct['id'],
        'firstSizeKg' => in_array((int) ($order['firstSizeKg'] ?? DEFAULT_SACK_SIZE), ALLOWED_SACK_SIZES, true)
            ? (int) $order['firstSizeKg']
            : DEFAULT_SACK_SIZE,
        'dishId' => $firstProduct['dishId'],
        'initialStep' => $initialStep,
        'status' => $order['status'] ?? 'Order placed',
        'paymentStatus' => $order['paymentStatus'] ?? 'Pending',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <!-- ORDER REFERENCE LOOKUP STRIP -->
  <section class="conf-lookup-strip" aria-label="Look up order status">
    <search>
      <form class="conf-lookup-form" action="confirmation.php" method="GET" onsubmit="lookupOrderReference(event, 'conf-lookup-input', 'conf-lookup-feedback')">
        <label for="conf-lookup-input" class="control-label">Track Any Order Reference</label>
        <div class="order-lookup-row">
          <input
            type="search"
            id="conf-lookup-input"
            name="order"
            value="<?= h($notFoundQuery !== '' ? $notFoundQuery : '') ?>"
            placeholder="Enter ORD-XXXXX or TXN reference"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
            enterkeyhint="search"
            required>
          <button type="submit" class="btn-primary btn-pill">Find Order</button>
        </div>
        <p id="conf-lookup-feedback" class="field-error-msg<?= $notFoundQuery !== '' ? ' is-visible' : '' ?>" role="status" aria-live="polite">
          <?= $notFoundQuery !== '' ? ('No order found for "' . h($notFoundQuery) . '". Showing the latest mill order below.') : '' ?>
        </p>
      </form>
    </search>
  </section>

  <!-- ORDER STATUS TRACKER & TRANSACTION RECEIPT -->
  <section class="section-block" data-media="Animated Order Tracker - interactive post-purchase status progression with sack visual">
    <div class="kitchen-layout kitchen-layout-center conf-hero-layout">
      <div>
        <div class="conf-ref-badges">
          <span class="tag tabular-nums">Order <strong id="conf-order-id"><?= h($order['id']) ?></strong></span>
          <span class="conf-txn-pill tabular-nums" id="conf-txn-ref"><?= h((string) ($order['transactionRef'] ?? '')) ?></span>
          <span class="payment-badge <?= $isPaid ? 'payment-badge-paid' : 'payment-badge-pending' ?>" id="conf-payment-badge">
            <?= $isPaid ? 'Paid' : 'Pending · ' . h((string) ($order['paymentMethod'] ?? 'Cash on Pickup')) ?>
          </span>
        </div>

        <h1 class="section-title">Thank you for ordering from <?= h(SITE_NAME) ?></h1>
        <p class="text-muted text-sm tabular-nums">
          Placed <?= h((string) ($order['createdAt'] ?? '')) ?>
          &middot; <?= (int) ($order['totalSacks'] ?? 1) ?> <?= ((int) ($order['totalSacks'] ?? 1)) === 1 ? 'sack' : 'sacks' ?>
          (<?= (int) ($order['totalKg'] ?? 25) ?> kg)
          &middot; Total: <strong><?= h((string) ($order['total'] ?? '')) ?></strong>
        </p>

        <div class="tracker-steps" id="conf-tracker-steps" role="list" aria-label="Order fulfillment progress">
          <div class="tracker-step current" role="listitem">1. Order placed</div>
          <div class="tracker-step" role="listitem">2. Milled and packed</div>
          <div class="tracker-step" role="listitem">3. Out for delivery</div>
          <div class="tracker-step" role="listitem">4. Delivered</div>
        </div>

        <div class="inline-controls">
          <button type="button" class="btn-primary btn-pill" id="conf-refresh-btn" onclick="playClick(); refreshOrderTrackerStatus()">Refresh Live Status</button>
          <button type="button" class="btn-pill" id="conf-sim-btn" onclick="playClick(); advanceOrderTracker()">Preview Next Stage</button>
          <a href="shop.php" class="btn-link btn-pill">Continue Shopping</a>
          <a href="admin.php" class="btn-link btn-pill">View in Admin</a>
        </div>
      </div>

      <div id="conf-sack-visual-slot" class="conf-sack-holder"></div>
    </div>

    <!-- STRUCTURED TRANSACTION RECEIPT CARD -->
    <div class="card conf-receipt-card">
      <div class="conf-receipt-head">
        <div>
          <h2 class="section-heading-sm">Transaction Receipt</h2>
          <p class="text-muted text-xs">Payment is settled in cash upon pickup or delivery — no online payment gateway required.</p>
        </div>
        <strong class="conf-receipt-total tabular-nums"><?= h((string) ($order['total'] ?? '')) ?></strong>
      </div>

      <dl class="conf-meta-grid">
        <div class="conf-meta-item">
          <dt>Customer</dt>
          <dd><?= h((string) ($order['customerName'] ?? 'Walk-in Customer')) ?></dd>
        </div>
        <div class="conf-meta-item">
          <dt>Contact Number</dt>
          <dd class="tabular-nums"><?= h((string) ($order['customerPhone'] ?? '—')) ?></dd>
        </div>
        <div class="conf-meta-item">
          <dt>Fulfillment</dt>
          <dd><?= h((string) ($order['fulfillmentMethod'] ?? 'Cash on Pickup')) ?></dd>
        </div>
        <div class="conf-meta-item">
          <dt>Pickup / Delivery Address</dt>
          <dd><?= h((string) ($order['deliveryAddress'] ?? 'Mill Pickup — San Juan, Balagtas, Bulacan')) ?></dd>
        </div>
        <div class="conf-meta-item">
          <dt>Payment Method</dt>
          <dd><?= h((string) ($order['paymentMethod'] ?? 'Cash on Pickup')) ?></dd>
        </div>
        <div class="conf-meta-item">
          <dt>Payment Status</dt>
          <dd id="conf-receipt-payment-status"><?= $isPaid ? ('Paid' . (!empty($order['paidAt']) ? (' · ' . h((string) $order['paidAt'])) : '')) : 'Pending (Pay on Pickup / Delivery)' ?></dd>
        </div>
      </dl>

      <?php if (!empty($order['notes'])): ?>
        <p class="conf-order-notes"><strong>Customer Note:</strong> <?= h((string) $order['notes']) ?></p>
      <?php endif; ?>

      <?php if (!empty($orderItems)): ?>
        <div class="table-scroll-wrap" tabindex="0" role="region" aria-label="Ordered rice sacks breakdown">
          <table class="admin-table conf-items-table">
            <thead>
              <tr>
                <th scope="col">Rice Variety</th>
                <th scope="col">Sack Weight</th>
                <th scope="col">Qty</th>
                <th scope="col">Unit Price</th>
                <th scope="col">Line Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $it): ?>
                <tr>
                  <td><strong><?= h((string) ($it['productName'] ?? '')) ?></strong></td>
                  <td><?= (int) ($it['sizeKg'] ?? 25) ?> kg</td>
                  <td><?= (int) ($it['qty'] ?? 1) ?></td>
                  <td><?= h(format_peso((int) ($it['unitPrice'] ?? 0))) ?></td>
                  <td><strong><?= h(format_peso((int) ($it['lineTotal'] ?? 0))) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- RECOMMENDED DISH CLIP -->
  <section class="section-block" data-media="Cook Clip Simulator - post-checkout onboarding recipe video">
    <h2 class="section-title">Cook your rice first</h2>
    <p class="section-sub">While your <?= h($firstProduct['name']) ?> sack is being milled and packed, preview the signature dish for your selected grain:</p>
    <div id="conf-cook-clip-container"></div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
