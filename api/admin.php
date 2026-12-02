<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/store.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    echo json_encode([
        'ok' => true,
        'store' => load_store(),
    ]);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$action = (string) ($payload['action'] ?? '');
$store = load_store();

if ($action === 'adjust_stock') {
    $idx = (int) ($payload['index'] ?? -1);
    $delta = (int) ($payload['delta'] ?? 0);
    if (isset($store['inventory'][$idx])) {
        $store['inventory'][$idx]['stock'] = max(0, (int) $store['inventory'][$idx]['stock'] + $delta);
        save_store($store);
    }
} elseif ($action === 'update_order_status') {
    $idx = (int) ($payload['index'] ?? -1);
    $status = (string) ($payload['status'] ?? '');
    $allowed = ['Order placed', 'Milled and packed', 'Out for delivery', 'Delivered'];
    if (isset($store['orders'][$idx]) && in_array($status, $allowed, true)) {
        $store['orders'][$idx]['status'] = $status;
        save_store($store);
    }
} elseif ($action === 'toggle_media_status') {
    $idx = (int) ($payload['index'] ?? -1);
    if (isset($store['mediaAssets'][$idx])) {
        $cur = (string) ($store['mediaAssets'][$idx]['status'] ?? 'Planned');
        $store['mediaAssets'][$idx]['status'] = ($cur === 'Planned') ? 'Collected' : 'Planned';
        save_store($store);
    }
} else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Unknown admin action']);
    exit;
}

echo json_encode([
    'ok' => true,
    'store' => $store,
]);
