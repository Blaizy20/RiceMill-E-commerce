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
        'summary' => '1x Jasmine (5kg)',
        'total' => 'PHP 310',
        'status' => 'Order placed',
        'firstProductId' => 'jasmine',
        'firstSizeKg' => 5,
    ];
}

$firstProduct = get_product_by_id((string) ($order['firstProductId'] ?? 'jasmine'));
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
        'firstSizeKg' => (int) ($order['firstSizeKg'] ?? 5),
        'dishId' => $firstProduct['dishId'],
        'initialStep' => $initialStep,
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="card" style="margin-bottom:1.5rem;" data-media="Animated Order Tracker - interactive post-purchase status progression with sack visual">
    <div class="kitchen-layout" style="align-items:center;">
      <div>
        <span class="tag">Order Confirmed</span>
        <h1 class="section-title" style="margin-top:0.4rem;">Thank you for ordering from <?= h(SITE_NAME) ?></h1>
        <p style="color:var(--text-muted);">
          Order Reference: <strong id="conf-order-id"><?= h($order['id']) ?></strong>
          &middot; <?= h($order['summary']) ?>
          &middot; <strong><?= h($order['total']) ?></strong>
        </p>

        <div class="tracker-steps" id="conf-tracker-steps">
          <div class="tracker-step current">1. Order placed</div>
          <div class="tracker-step">2. Milled and packed</div>
          <div class="tracker-step">3. Out for delivery</div>
          <div class="tracker-step">4. Delivered</div>
        </div>

        <div class="inline-controls">
          <button type="button" class="btn-primary" id="conf-sim-btn" onclick="playClick(); advanceOrderTracker()">Simulate progress</button>
          <a href="shop.php" class="btn-link">Continue Shopping</a>
          <a href="admin.php" class="btn-link">View in Admin</a>
        </div>
      </div>
      <div id="conf-sack-visual-slot" style="max-width:260px; width:100%; margin:0 auto;"></div>
    </div>
  </div>

  <div class="card" data-media="Cook Clip Simulator - post-checkout onboarding recipe video">
    <h2 class="section-title">Cook your rice first</h2>
    <p class="section-sub">While your <?= h($firstProduct['name']) ?> sack is being milled and packed, preview the signature dish for your selected grain:</p>
    <div id="conf-cook-clip-container"></div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
