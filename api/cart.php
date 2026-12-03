<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    echo json_encode([
        'ok' => true,
        'cart' => get_cart_summary(),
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
$cart = get_cart();
$allowedSizes = ALLOWED_SACK_SIZES;

if ($action === 'add') {
    $productId = (string) ($payload['productId'] ?? 'super_sinandomeng');
    $prod = get_product_by_id($productId);
    $sizeKg = array_key_exists('sizeKg', $payload) ? (int) $payload['sizeKg'] : DEFAULT_SACK_SIZE;
    if (!in_array($sizeKg, $allowedSizes, true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Only 25 kg and 50 kg sacks are available.']);
        exit;
    }
    $qty = max(1, min(99, (int) ($payload['qty'] ?? 1)));

    $found = false;
    foreach ($cart as &$item) {
        if ($item['productId'] === $prod['id'] && (int) $item['sizeKg'] === $sizeKg) {
            $item['qty'] = min(99, (int) $item['qty'] + $qty);
            $found = true;
            break;
        }
    }
    unset($item);

    if (!$found) {
        $cart[] = [
            'productId' => $prod['id'],
            'sizeKg' => $sizeKg,
            'qty' => $qty,
        ];
    }
    $_SESSION['cart'] = array_values($cart);
} elseif ($action === 'update') {
    $index = (int) ($payload['index'] ?? -1);
    $delta = (int) ($payload['delta'] ?? 0);
    if (isset($cart[$index])) {
        $newQty = (int) $cart[$index]['qty'] + $delta;
        if ($newQty <= 0) {
            array_splice($cart, $index, 1);
        } else {
            $cart[$index]['qty'] = min(99, $newQty);
        }
        $_SESSION['cart'] = array_values($cart);
    }
} elseif ($action === 'remove') {
    $index = (int) ($payload['index'] ?? -1);
    if (isset($cart[$index])) {
        array_splice($cart, $index, 1);
        $_SESSION['cart'] = array_values($cart);
    }
} elseif ($action === 'clear') {
    $_SESSION['cart'] = [];
} else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid cart action']);
    exit;
}

echo json_encode([
    'ok' => true,
    'cart' => get_cart_summary(),
]);
