<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function build_admin_payload(array $store, array $products, array $ratios): array
{
    $productRows = [];
    foreach ($products as $p) {
        $pid = (string) $p['id'];
        $r = $ratios[$pid] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $productRows[] = [
            'id' => $pid,
            'name' => (string) $p['name'],
            'basePricePerKg' => (int) $p['basePricePerKg'],
            'price25' => compute_sack_price((int) $p['basePricePerKg'], 25),
            'price50' => compute_sack_price((int) $p['basePricePerKg'], 50),
            'bestFor' => (string) $p['bestFor'],
            'description' => (string) $p['description'],
            'tip' => (string) $p['tip'],
            'ratio' => (float) $r['ratio'],
            'cookMinutes' => (int) $r['cookMinutes'],
            'sackPhoto' => (string) ($p['sackPhoto'] ?? ''),
        ];
    }

    return [
        'ok' => true,
        'store' => [
            'inventory' => $store['inventory'],
            'orders' => $store['orders'],
            'mediaAssets' => $store['mediaAssets'],
            'productOverrides' => $store['productOverrides'] ?? [],
        ],
        'products' => $productRows,
        'metrics' => compute_sales_metrics($store, $products),
    ];
}

if ($method === 'GET') {
    $store = load_store();
    echo json_encode(build_admin_payload($store, $PRODUCTS, $RATIOS), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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
} elseif ($action === 'set_stock') {
    $idx = (int) ($payload['index'] ?? -1);
    $stock = max(0, min(9999, (int) ($payload['stock'] ?? 0)));
    if (isset($store['inventory'][$idx])) {
        $store['inventory'][$idx]['stock'] = $stock;
        save_store($store);
    }
} elseif ($action === 'update_order_status') {
    $orderId = (string) ($payload['orderId'] ?? '');
    $idx = isset($payload['index']) ? (int) $payload['index'] : -1;
    $status = (string) ($payload['status'] ?? '');
    $allowed = ['Order placed', 'Milled and packed', 'Out for delivery', 'Delivered'];

    $targetIdx = -1;
    if ($orderId !== '') {
        foreach ($store['orders'] as $k => $o) {
            if (($o['id'] ?? '') === $orderId) {
                $targetIdx = (int) $k;
                break;
            }
        }
    } elseif (isset($store['orders'][$idx])) {
        $targetIdx = $idx;
    }

    if ($targetIdx >= 0 && in_array($status, $allowed, true)) {
        $store['orders'][$targetIdx]['status'] = $status;
        // When an order is marked Delivered, mark payment settled automatically if still pending
        if ($status === 'Delivered' && ($store['orders'][$targetIdx]['paymentStatus'] ?? 'Pending') !== 'Paid') {
            $store['orders'][$targetIdx]['paymentStatus'] = 'Paid';
            $store['orders'][$targetIdx]['paidAt'] = date('Y-m-d H:i');
        }
        save_store($store);
    }
} elseif ($action === 'toggle_payment_status') {
    $orderId = (string) ($payload['orderId'] ?? '');
    $idx = isset($payload['index']) ? (int) $payload['index'] : -1;
    $targetIdx = -1;
    if ($orderId !== '') {
        foreach ($store['orders'] as $k => $o) {
            if (($o['id'] ?? '') === $orderId) {
                $targetIdx = (int) $k;
                break;
            }
        }
    } elseif (isset($store['orders'][$idx])) {
        $targetIdx = $idx;
    }

    if ($targetIdx >= 0) {
        $cur = (string) ($store['orders'][$targetIdx]['paymentStatus'] ?? 'Pending');
        if ($cur === 'Paid') {
            $store['orders'][$targetIdx]['paymentStatus'] = 'Pending';
            $store['orders'][$targetIdx]['paidAt'] = null;
        } else {
            $store['orders'][$targetIdx]['paymentStatus'] = 'Paid';
            $store['orders'][$targetIdx]['paidAt'] = date('Y-m-d H:i');
        }
        save_store($store);
    }
} elseif ($action === 'update_product') {
    $pid = (string) ($payload['productId'] ?? '');
    $validIds = array_column($PRODUCTS, 'id');
    if (!in_array($pid, $validIds, true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid product variety ID.']);
        exit;
    }

    $pricePerKg = max(20, min(500, (int) ($payload['basePricePerKg'] ?? 58)));
    $bestFor = trim((string) ($payload['bestFor'] ?? ''));
    $description = trim((string) ($payload['description'] ?? ''));
    $tip = trim((string) ($payload['tip'] ?? ''));
    $ratio = round(max(0.8, min(3.0, (float) ($payload['ratio'] ?? 1.25))), 2);
    $cookMinutes = max(10, min(60, (int) ($payload['cookMinutes'] ?? 18)));

    if (!isset($store['productOverrides']) || !is_array($store['productOverrides'])) {
        $store['productOverrides'] = [];
    }

    $store['productOverrides'][$pid] = [
        'basePricePerKg' => $pricePerKg,
        'bestFor' => str_cut_safe($bestFor, 80),
        'description' => str_cut_safe($description, 320),
        'tip' => str_cut_safe($tip, 260),
        'ratio' => $ratio,
        'cookMinutes' => $cookMinutes,
    ];
    save_store($store);

    // Reflect updated values immediately in response arrays
    foreach ($PRODUCTS as $i => $p) {
        if ($p['id'] === $pid) {
            $PRODUCTS[$i]['basePricePerKg'] = $pricePerKg;
            if ($bestFor !== '') $PRODUCTS[$i]['bestFor'] = str_cut_safe($bestFor, 80);
            if ($description !== '') $PRODUCTS[$i]['description'] = str_cut_safe($description, 320);
            if ($tip !== '') $PRODUCTS[$i]['tip'] = str_cut_safe($tip, 260);
            break;
        }
    }
    if (isset($RATIOS[$pid])) {
        $RATIOS[$pid]['ratio'] = $ratio;
        $RATIOS[$pid]['cookMinutes'] = $cookMinutes;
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

echo json_encode(build_admin_payload($store, $PRODUCTS, $RATIOS), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
