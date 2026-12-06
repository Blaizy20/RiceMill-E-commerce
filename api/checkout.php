<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$summary = get_cart_summary();
if ($summary['count'] === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Your sack cart is empty. Add a 25 kg or 50 kg sack first.']);
    exit;
}

$store = load_store();
$customer = get_current_customer($store);

$customerName = trim((string) ($payload['customerName'] ?? ($customer['name'] ?? '')));
$customerPhone = trim((string) ($payload['customerPhone'] ?? ($customer['phone'] ?? '')));
$customerEmail = trim((string) ($payload['customerEmail'] ?? ($customer['email'] ?? '')));
$fulfillmentMethod = (string) ($payload['fulfillmentMethod'] ?? 'Cash on Pickup');
$deliveryAddress = trim((string) ($payload['deliveryAddress'] ?? ($customer['defaultAddress'] ?? '')));
$notes = trim((string) ($payload['notes'] ?? ''));

if (!in_array($fulfillmentMethod, ['Cash on Pickup', 'Cash on Delivery'], true)) {
    $fulfillmentMethod = 'Cash on Pickup';
}

if (str_len_safe($customerName) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'field' => 'customerName', 'error' => 'Please enter your full name for the order receipt.']);
    exit;
}

$phoneDigits = preg_replace('/[^0-9]/', '', $customerPhone) ?? '';
if (strlen($phoneDigits) < 7) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'field' => 'customerPhone', 'error' => 'Please enter a valid contact number so the mill can confirm pickup or delivery.']);
    exit;
}

if ($fulfillmentMethod === 'Cash on Delivery' && str_len_safe($deliveryAddress) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'field' => 'deliveryAddress', 'error' => 'Please enter a complete delivery address for Cash on Delivery.']);
    exit;
}

// Strict live stock validation per Flowchart Figure 1 ("Stock available? -> No -> Show out-of-stock message")
$requestedByProduct = [];
$productNames = [];
foreach ($summary['items'] as $item) {
    $pid = (string) $item['productId'];
    $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0) + (int) $item['qty'];
    $productNames[$pid] = (string) $item['productName'];
}

$invMap = get_inventory_map($store);
$shortages = [];
foreach ($requestedByProduct as $pid => $needed) {
    $available = (int) ($invMap[$pid] ?? 0);
    if ($needed > $available) {
        $shortages[] = [
            'productId' => $pid,
            'productName' => $productNames[$pid] ?? $pid,
            'requested' => $needed,
            'available' => $available,
            'message' => $available === 0
                ? (($productNames[$pid] ?? $pid) . ' is currently out of stock.')
                : (($productNames[$pid] ?? $pid) . ': requested ' . $needed . ' sacks, only ' . $available . ' left in stock.'),
        ];
    }
}

if (!empty($shortages)) {
    http_response_code(409);
    $firstMsg = $shortages[0]['message'];
    echo json_encode([
        'ok' => false,
        'outOfStock' => true,
        'shortages' => $shortages,
        'error' => count($shortages) === 1
            ? $firstMsg
            : ('Some items exceed available mill stock: ' . implode(' ', array_column($shortages, 'message'))),
        'cart' => $summary,
        'inventory' => $invMap,
    ]);
    exit;
}

// Generate unique Order & Transaction references
$existingIds = array_column($store['orders'], 'id');
do {
    $orderId = 'ORD-' . random_int(10000, 99999);
} while (in_array($orderId, $existingIds, true));

$txSeq = str_pad((string) (count($store['orders']) + 1), 2, '0', STR_PAD_LEFT);
$txRef = 'TXN-' . date('Ymd') . '-' . $txSeq . strtoupper(bin2hex(random_bytes(1)));

$firstItem = $summary['items'][0];
$summaryParts = [];
$cleanItems = [];
foreach ($summary['items'] as $item) {
    $summaryParts[] = $item['qty'] . 'x ' . $item['productName'] . ' (' . $item['sizeKg'] . 'kg)';
    $cleanItems[] = [
        'productId' => $item['productId'],
        'productName' => $item['productName'],
        'sizeKg' => (int) $item['sizeKg'],
        'qty' => (int) $item['qty'],
        'unitPrice' => (int) $item['unitPrice'],
        'lineTotal' => (int) $item['lineTotal'],
    ];
}

$totalAmount = (int) $summary['subtotal'];
$paymentMethod = $fulfillmentMethod === 'Cash on Delivery'
    ? 'Cash on Delivery (COD)'
    : 'Cash on Pickup';
$finalAddress = $fulfillmentMethod === 'Cash on Delivery'
    ? str_cut_safe($deliveryAddress, 300)
    : 'Mill Pickup — San Juan, Balagtas, Bulacan';

$order = [
    'id' => $orderId,
    'transactionRef' => $txRef,
    'customerName' => str_cut_safe($customerName, 100),
    'customerPhone' => str_cut_safe($customerPhone, 32),
    'customerEmail' => str_cut_safe($customerEmail, 120),
    'userId' => $customer !== null ? (string) $customer['id'] : '',
    'fulfillmentMethod' => $fulfillmentMethod,
    'deliveryAddress' => $finalAddress,
    'notes' => str_cut_safe($notes, 240),
    'paymentMethod' => $paymentMethod,
    'paymentStatus' => 'Pending',
    'paidAt' => null,
    'items' => $cleanItems,
    'summary' => implode(', ', $summaryParts),
    'totalSacks' => (int) $summary['count'],
    'totalKg' => (int) $summary['totalKg'],
    'totalAmount' => $totalAmount,
    'total' => '₱' . number_format($totalAmount),
    'status' => 'Order placed',
    'firstProductId' => (string) $firstItem['productId'],
    'firstSizeKg' => (int) $firstItem['sizeKg'],
    'createdAt' => date('Y-m-d H:i'),
];

array_unshift($store['orders'], $order);

// Deduct confirmed sack quantities from mill inventory
foreach ($requestedByProduct as $pid => $deduct) {
    foreach ($store['inventory'] as &$inv) {
        if ($inv['id'] === $pid) {
            $inv['stock'] = max(0, (int) $inv['stock'] - $deduct);
            break;
        }
    }
    unset($inv);
}

// Update signed-in customer's saved phone / delivery address for convenience on future orders
if ($customer !== null) {
    foreach ($store['users'] as &$u) {
        if (($u['id'] ?? '') === $customer['id']) {
            if ($customerPhone !== '') {
                $u['phone'] = str_cut_safe($customerPhone, 32);
            }
            if ($fulfillmentMethod === 'Cash on Delivery' && $deliveryAddress !== '') {
                $u['defaultAddress'] = str_cut_safe($deliveryAddress, 300);
            }
            break;
        }
    }
    unset($u);
}

save_store($store);

$_SESSION['last_order_id'] = $orderId;
$_SESSION['cart'] = [];

echo json_encode([
    'ok' => true,
    'order' => $order,
    'inventory' => get_inventory_map($store),
    'redirect' => 'confirmation.php?order=' . rawurlencode($orderId),
]);
