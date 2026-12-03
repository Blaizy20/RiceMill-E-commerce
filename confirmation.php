<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/store.php';

$requestedOrderId = isset($_GET['order']) ? (string) $_GET['order'] : ((string) ($_SESSION['last_order_id'] ?? ''));
$order = $requestedOrderId !== '' ? find_order_by_id($requestedOrderId) : null;

if ($order === null) {
    $store = load_store();
    $order = $store['orders'][0] ?? [
        'id' => 'ORD-00000',
        'summary' => '1x Trishia Super Sinandomeng (25kg)',
        'total' => 'PHP 1450',
        'status' => 'Order placed',
        'firstProductId' => 'super_sinandomeng',
        'firstSizeKg' => DEFAULT_SACK_SIZE,
    ];
}

$firstProduct = get_product_by_id((string) ($order['firstProductId'] ?? 'super_sinandomeng'));
$statusMap = [
    'Order placed' => 0,
    'Milled and packed' => 1,
    'Out for delivery' => 2,
    'Delivered' => 3,
];
$initialStep = $statusMap[$order['status'] ?? 'Order placed'] ?? 0;

$activePage = 'confirmation';
$pageTitle = 'Order Confirmation ' . $order['id'];
$pageScript = 'confirmation.js';
$extraClientData = [
    'confirmation' => [
        'orderId' => $order['id'],
        'firstProductId' => $firstProduct['id'],
        'firstSizeKg' => in_array((int) ($order['firstSizeKg'] ?? DEFAULT_SACK_SIZE), ALLOWED_SACK_SIZES, true)
            ? (int) $order['firstSizeKg']
            : DEFAULT_SACK_SIZE,
        'dishId' => $firstProduct['dishId'],
        'initialStep' => $initialStep,
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <section class="section-block" data-media="Animated Order Tracker - interactive post-purchase status progression with sack visual">
    <div class="kitchen-layout kitchen-layout-center">
      <div>
        <h1 class="section-title">Thank you for ordering from <?= h(SITE_NAME) ?></h1>
        <p class="text-muted tabular-nums">
          Order Reference: <strong id="conf-order-id"><?= h($order['id']) ?></strong>
          &middot; <?= h($order['summary']) ?>
          &middot; <strong><?= h($order['total']) ?></strong>
        </p>

        <div class="tracker-steps" id="conf-tracker-steps" role="list" aria-label="Order fulfillment progress">
          <div class="tracker-step current" role="listitem">1. Order placed</div>
          <div class="tracker-step" role="listitem">2. Milled and packed</div>
          <div class="tracker-step" role="listitem">3. Out for delivery</div>
          <div class="tracker-step" role="listitem">4. Delivered</div>
        </div>

        <div class="inline-controls">
          <button type="button" class="btn-primary" id="conf-sim-btn" onclick="playClick(); advanceOrderTracker()">Simulate progress</button>
          <a href="shop.php" class="btn-link">Continue Shopping</a>
          <a href="admin.php" class="btn-link">View in Admin</a>
        </div>
      </div>
      <div id="conf-sack-visual-slot" class="conf-sack-holder"></div>
    </div>
  </section>

  <section class="section-block" data-media="Cook Clip Simulator - post-checkout onboarding recipe video">
    <h2 class="section-title">Cook your rice first</h2>
    <p class="section-sub">While your <?= h($firstProduct['name']) ?> sack is being milled and packed, preview the signature dish for your selected grain:</p>
    <div id="conf-cook-clip-container"></div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
