<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/store.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$summary = get_cart_summary();
if ($summary['count'] === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Cart is empty']);
    exit;
}

$orderId = 'ORD-' . random_int(10000, 99999);
$firstItem = $summary['items'][0];

$summaryParts = [];
foreach ($summary['items'] as $item) {
    $summaryParts[] = $item['qty'] . 'x ' . $item['productName'] . ' (' . $item['sizeKg'] . 'kg)';
}

$order = [
    'id' => $orderId,
    'summary' => implode(', ', $summaryParts),
    'total' => 'PHP ' . $summary['subtotal'],
    'status' => 'Order placed',
    'firstProductId' => $firstItem['productId'],
    'firstSizeKg' => $firstItem['sizeKg'],
    'createdAt' => date('Y-m-d H:i'),
];

$store = load_store();
array_unshift($store['orders'], $order);

// Decrement sack inventory softly (floor at 0)
foreach ($summary['items'] as $item) {
    foreach ($store['inventory'] as &$inv) {
        if ($inv['id'] === $item['productId']) {
            $inv['stock'] = max(0, (int) $inv['stock'] - (int) $item['qty']);
            break;
        }
    }
    unset($inv);
}

save_store($store);

$_SESSION['last_order_id'] = $orderId;
$_SESSION['cart'] = [];

echo json_encode([
    'ok' => true,
    'order' => $order,
    'redirect' => 'confirmation.php?order=' . rawurlencode($orderId),
]);
