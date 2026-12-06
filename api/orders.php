<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$orderId = trim((string) ($_GET['id'] ?? ''));

if ($orderId !== '') {
    $order = find_order_by_id($orderId);
    if ($order === null) {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'No order found for reference "' . $orderId . '". Double-check your ORD-XXXXX or TXN reference.',
        ]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'order' => $order,
    ]);
    exit;
}

$store = load_store();
$customer = get_current_customer($store);
$orders = $customer !== null ? get_customer_orders($customer, $store) : [];

echo json_encode([
    'ok' => true,
    'customer' => $customer,
    'orders' => $orders,
]);
