<?php
declare(strict_types=1);

define('STORE_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'store.json');

function get_default_store(): array
{
    return [
        'inventory' => [
            ['id' => 'super_sinandomeng', 'name' => 'Trishia Super Sinandomeng', 'stock' => 48],
            ['id' => 'arroz_pandan', 'name' => 'Trishia Arroz Pandan', 'stock' => 36],
            ['id' => 'buko_pandan', 'name' => 'Trishia Buko Pandan', 'stock' => 24],
            ['id' => 'alliah_jade', 'name' => 'Alliah Jade Well Milled', 'stock' => 62],
            ['id' => 'trishia_premium', 'name' => 'Trishia Premium Rice', 'stock' => 15],
            ['id' => 'jasmine_denorado', 'name' => 'Jasmine Denorado', 'stock' => 11],
        ],
        'orders' => [
            [
                'id' => 'ORD-39418',
                'transactionRef' => 'TXN-20261116-01',
                'customerName' => 'Elena Villanueva',
                'customerPhone' => '0917 642 3810',
                'customerEmail' => 'elena.v@example.com',
                'userId' => '',
                'fulfillmentMethod' => 'Cash on Delivery',
                'deliveryAddress' => 'Brgy. Wawa, Balagtas, Bulacan',
                'notes' => 'Gate beside the green sari-sari store.',
                'paymentMethod' => 'Cash on Delivery (COD)',
                'paymentStatus' => 'Pending',
                'paidAt' => null,
                'items' => [
                    [
                        'productId' => 'super_sinandomeng',
                        'productName' => 'Trishia Super Sinandomeng',
                        'sizeKg' => 50,
                        'qty' => 1,
                        'unitPrice' => 2610,
                        'lineTotal' => 2610,
                    ],
                ],
                'summary' => '1x Trishia Super Sinandomeng (50kg)',
                'totalSacks' => 1,
                'totalKg' => 50,
                'totalAmount' => 2610,
                'total' => '₱2,610',
                'status' => 'Order placed',
                'firstProductId' => 'super_sinandomeng',
                'firstSizeKg' => 50,
                'createdAt' => '2026-11-16 08:30',
            ],
            [
                'id' => 'ORD-39104',
                'transactionRef' => 'TXN-20261114-02',
                'customerName' => 'Juan Dela Cruz',
                'customerPhone' => '0918 512 4901',
                'customerEmail' => 'juan@example.com',
                'userId' => 'USR-DEMO01',
                'fulfillmentMethod' => 'Cash on Pickup',
                'deliveryAddress' => 'Mill Pickup — San Juan, Balagtas, Bulacan',
                'notes' => 'Morning pickup around 10:00 AM.',
                'paymentMethod' => 'Cash on Pickup',
                'paymentStatus' => 'Pending',
                'paidAt' => null,
                'items' => [
                    [
                        'productId' => 'super_sinandomeng',
                        'productName' => 'Trishia Super Sinandomeng',
                        'sizeKg' => 25,
                        'qty' => 1,
                        'unitPrice' => 1450,
                        'lineTotal' => 1450,
                    ],
                    [
                        'productId' => 'buko_pandan',
                        'productName' => 'Trishia Buko Pandan',
                        'sizeKg' => 25,
                        'qty' => 1,
                        'unitPrice' => 1600,
                        'lineTotal' => 1600,
                    ],
                ],
                'summary' => '1x Trishia Super Sinandomeng (25kg), 1x Trishia Buko Pandan (25kg)',
                'totalSacks' => 2,
                'totalKg' => 50,
                'totalAmount' => 3050,
                'total' => '₱3,050',
                'status' => 'Milled and packed',
                'firstProductId' => 'super_sinandomeng',
                'firstSizeKg' => 25,
                'createdAt' => '2026-11-14 09:15',
            ],
            [
                'id' => 'ORD-38921',
                'transactionRef' => 'TXN-20261113-03',
                'customerName' => 'Ramon Bautista',
                'customerPhone' => '0927 308 7745',
                'customerEmail' => 'ramon.b@example.com',
                'userId' => '',
                'fulfillmentMethod' => 'Cash on Delivery',
                'deliveryAddress' => 'Brgy. Borol 1st, Balagtas, Bulacan',
                'notes' => 'Call upon arrival at the karinderya.',
                'paymentMethod' => 'Cash on Delivery (COD)',
                'paymentStatus' => 'Pending',
                'paidAt' => null,
                'items' => [
                    [
                        'productId' => 'alliah_jade',
                        'productName' => 'Alliah Jade Well Milled',
                        'sizeKg' => 50,
                        'qty' => 2,
                        'unitPrice' => 2430,
                        'lineTotal' => 4860,
                    ],
                ],
                'summary' => '2x Alliah Jade Well Milled (50kg)',
                'totalSacks' => 2,
                'totalKg' => 100,
                'totalAmount' => 4860,
                'total' => '₱4,860',
                'status' => 'Out for delivery',
                'firstProductId' => 'alliah_jade',
                'firstSizeKg' => 50,
                'createdAt' => '2026-11-13 15:40',
            ],
            [
                'id' => 'ORD-38655',
                'transactionRef' => 'TXN-20261112-04',
                'customerName' => 'Clarissa Mendoza',
                'customerPhone' => '0915 809 2213',
                'customerEmail' => 'clarissa.m@example.com',
                'userId' => '',
                'fulfillmentMethod' => 'Cash on Pickup',
                'deliveryAddress' => 'Mill Pickup — San Juan, Balagtas, Bulacan',
                'notes' => '',
                'paymentMethod' => 'Cash on Pickup',
                'paymentStatus' => 'Paid',
                'paidAt' => '2026-11-12 16:20',
                'items' => [
                    [
                        'productId' => 'trishia_premium',
                        'productName' => 'Trishia Premium Rice',
                        'sizeKg' => 50,
                        'qty' => 1,
                        'unitPrice' => 2700,
                        'lineTotal' => 2700,
                    ],
                ],
                'summary' => '1x Trishia Premium Rice (50kg)',
                'totalSacks' => 1,
                'totalKg' => 50,
                'totalAmount' => 2700,
                'total' => '₱2,700',
                'status' => 'Delivered',
                'firstProductId' => 'trishia_premium',
                'firstSizeKg' => 50,
                'createdAt' => '2026-11-12 14:05',
            ],
            [
                'id' => 'ORD-38410',
                'transactionRef' => 'TXN-20261111-05',
                'customerName' => 'Juan Dela Cruz',
                'customerPhone' => '0918 512 4901',
                'customerEmail' => 'juan@example.com',
                'userId' => 'USR-DEMO01',
                'fulfillmentMethod' => 'Cash on Delivery',
                'deliveryAddress' => 'Brgy. San Juan, Balagtas, Bulacan',
                'notes' => '',
                'paymentMethod' => 'Cash on Delivery (COD)',
                'paymentStatus' => 'Paid',
                'paidAt' => '2026-11-11 13:10',
                'items' => [
                    [
                        'productId' => 'arroz_pandan',
                        'productName' => 'Trishia Arroz Pandan',
                        'sizeKg' => 25,
                        'qty' => 1,
                        'unitPrice' => 1550,
                        'lineTotal' => 1550,
                    ],
                    [
                        'productId' => 'jasmine_denorado',
                        'productName' => 'Jasmine Denorado',
                        'sizeKg' => 25,
                        'qty' => 1,
                        'unitPrice' => 1650,
                        'lineTotal' => 1650,
                    ],
                ],
                'summary' => '1x Trishia Arroz Pandan (25kg), 1x Jasmine Denorado (25kg)',
                'totalSacks' => 2,
                'totalKg' => 50,
                'totalAmount' => 3200,
                'total' => '₱3,200',
                'status' => 'Delivered',
                'firstProductId' => 'arroz_pandan',
                'firstSizeKg' => 25,
                'createdAt' => '2026-11-11 11:05',
            ],
        ],
        'users' => [
            [
                'id' => 'USR-DEMO01',
                'name' => 'Juan Dela Cruz',
                'email' => 'juan@example.com',
                'phone' => '0918 512 4901',
                'defaultAddress' => 'Brgy. San Juan, Balagtas, Bulacan',
                'passwordHash' => '$2y$10$f69.r1bH2L8vY4.qO2y8H.wL3C5W6K9hQ1rY7vB5mN2xP8cD0eF1K',
                'demoPassword' => 'ricemill123',
                'createdAt' => '2026-11-01 08:00',
            ],
        ],
        'productOverrides' => [],
        'mediaAssets' => [
            [
                'media' => 'Variety Sacks & Grain Close-ups (6 Varieties)',
                'type' => 'Studio Photos (PNG)',
                'location' => 'Home Offerings, Shop Cards, Product Page & Raw Slider',
                'status' => 'Collected',
            ],
            [
                'media' => 'Warehouse Sack Stack (Packaging & Mill)',
                'type' => 'Warehouse Photo (PNG)',
                'location' => 'Journey Stage 7 (Packaging), Product Origin & Mill Showcase',
                'status' => 'Collected',
            ],
            [
                'media' => 'Dish Photography & YouTube Recipe Tutorials (6 Dishes)',
                'type' => 'High-Res Dish Photos + YouTube Embeds',
                'location' => 'Rice Kitchen Modal, Product Page & Order Confirmation',
                'status' => 'Collected',
            ],
            [
                'media' => 'Miller Clip (Interview)',
                'type' => 'Video + Voice',
                'location' => 'Mill Documentary Slot (Pending Actual Mill Footage)',
                'status' => 'Planned',
            ],
            [
                'media' => 'Pouring Sound Effect & UI Feedback',
                'type' => 'Audio (Web Audio Synth)',
                'location' => 'Home CTA, Shop & Product Add to Cart',
                'status' => 'Collected',
            ],
            [
                'media' => '3D Live Pot Preview & Water Absorption Simulation',
                'type' => 'WebGL Three.js + Real-Size Instanced Grains + Audio',
                'location' => 'Rice Kitchen Guide & Product Mini Water Tool',
                'status' => 'Collected',
            ],
            [
                'media' => 'Raw vs Cooked Grain Macro Photography',
                'type' => 'Macro Photos (JPG) + Interactive Drag Comparison',
                'location' => 'Product Detail Page',
                'status' => 'Collected',
            ],
            [
                'media' => 'Hero & Journey 30fps Video Clips + Synced Audio (Stages 1-8)',
                'type' => 'H.264/AAC MP4 Clips + WebP Posters',
                'location' => 'Home Hero & Journey of a Grain Stages 1-8',
                'status' => 'Collected',
            ],
        ],
    ];
}

function parse_peso_amount(mixed $raw): int
{
    if (is_int($raw) || is_float($raw)) {
        return max(0, (int) round((float) $raw));
    }
    $cleaned = preg_replace('/[^0-9.]/', '', (string) $raw) ?? '';
    return $cleaned !== '' ? max(0, (int) round((float) $cleaned)) : 0;
}

function normalize_order_record(array $ord): array
{
    $amount = isset($ord['totalAmount'])
        ? max(0, (int) $ord['totalAmount'])
        : parse_peso_amount($ord['total'] ?? 0);

    $items = isset($ord['items']) && is_array($ord['items']) ? $ord['items'] : [];
    $totalSacks = isset($ord['totalSacks']) ? max(0, (int) $ord['totalSacks']) : 0;
    $totalKg = isset($ord['totalKg']) ? max(0, (int) $ord['totalKg']) : 0;

    if ($totalSacks === 0 && !empty($items)) {
        foreach ($items as $it) {
            $q = max(1, (int) ($it['qty'] ?? 1));
            $kg = ((int) ($it['sizeKg'] ?? 25)) === 50 ? 50 : 25;
            $totalSacks += $q;
            $totalKg += ($q * $kg);
        }
    } elseif ($totalSacks === 0) {
        $totalSacks = 1;
        $totalKg = ((int) ($ord['firstSizeKg'] ?? 25)) === 50 ? 50 : 25;
    }

    $fulfillment = (string) ($ord['fulfillmentMethod'] ?? 'Cash on Pickup');
    if (!in_array($fulfillment, ['Cash on Pickup', 'Cash on Delivery'], true)) {
        $fulfillment = 'Cash on Pickup';
    }

    $paymentMethod = (string) ($ord['paymentMethod'] ?? ($fulfillment === 'Cash on Delivery' ? 'Cash on Delivery (COD)' : 'Cash on Pickup'));
    $status = (string) ($ord['status'] ?? 'Order placed');
    $paymentStatus = (string) ($ord['paymentStatus'] ?? ($status === 'Delivered' ? 'Paid' : 'Pending'));
    if (!in_array($paymentStatus, ['Pending', 'Paid'], true)) {
        $paymentStatus = 'Pending';
    }

    $id = (string) ($ord['id'] ?? 'ORD-00000');
    $txRef = (string) ($ord['transactionRef'] ?? ('TXN-' . str_replace('ORD-', '', $id)));

    return [
        'id' => $id,
        'transactionRef' => $txRef,
        'customerName' => (string) ($ord['customerName'] ?? 'Walk-in Customer'),
        'customerPhone' => (string) ($ord['customerPhone'] ?? '—'),
        'customerEmail' => (string) ($ord['customerEmail'] ?? ''),
        'userId' => (string) ($ord['userId'] ?? ''),
        'fulfillmentMethod' => $fulfillment,
        'deliveryAddress' => (string) ($ord['deliveryAddress'] ?? ($fulfillment === 'Cash on Pickup' ? 'Mill Pickup — San Juan, Balagtas, Bulacan' : '')),
        'notes' => (string) ($ord['notes'] ?? ''),
        'paymentMethod' => $paymentMethod,
        'paymentStatus' => $paymentStatus,
        'paidAt' => $ord['paidAt'] ?? null,
        'items' => $items,
        'summary' => (string) ($ord['summary'] ?? ''),
        'totalSacks' => $totalSacks,
        'totalKg' => $totalKg,
        'totalAmount' => $amount,
        'total' => '₱' . number_format($amount),
        'status' => $status,
        'firstProductId' => (string) ($ord['firstProductId'] ?? 'super_sinandomeng'),
        'firstSizeKg' => ((int) ($ord['firstSizeKg'] ?? 25)) === 50 ? 50 : 25,
        'createdAt' => (string) ($ord['createdAt'] ?? date('Y-m-d H:i')),
    ];
}

function load_store(): array
{
    $dir = dirname(STORE_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    if (!file_exists(STORE_FILE)) {
        $defaults = get_default_store();
        save_store($defaults);
        return $defaults;
    }

    $raw = file_get_contents(STORE_FILE);
    if ($raw === false) {
        return get_default_store();
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return get_default_store();
    }

    $defaults = get_default_store();
    $defaultIds = array_column($defaults['inventory'], 'id');
    $loadedInv = isset($decoded['inventory']) && is_array($decoded['inventory']) ? $decoded['inventory'] : $defaults['inventory'];
    $loadedIds = array_column($loadedInv, 'id');
    $inventoryMatchesCatalog = count($loadedIds) === count($defaultIds) && count(array_diff($defaultIds, $loadedIds)) === 0;

    $rawOrders = isset($decoded['orders']) && is_array($decoded['orders']) ? $decoded['orders'] : $defaults['orders'];
    $normalizedOrders = array_map('normalize_order_record', $rawOrders);

    $users = isset($decoded['users']) && is_array($decoded['users']) ? $decoded['users'] : $defaults['users'];
    $overrides = isset($decoded['productOverrides']) && is_array($decoded['productOverrides']) ? $decoded['productOverrides'] : [];

    return [
        'inventory' => $inventoryMatchesCatalog ? $loadedInv : $defaults['inventory'],
        'orders' => $normalizedOrders,
        'users' => $users,
        'productOverrides' => $overrides,
        'mediaAssets' => isset($decoded['mediaAssets']) && is_array($decoded['mediaAssets']) ? $decoded['mediaAssets'] : $defaults['mediaAssets'],
    ];
}

function save_store(array $data): bool
{
    $dir = dirname(STORE_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return file_put_contents(STORE_FILE, $json, LOCK_EX) !== false;
}

function get_inventory_map(?array $store = null): array
{
    $s = $store ?? load_store();
    $map = [];
    foreach (($s['inventory'] ?? []) as $row) {
        if (isset($row['id'])) {
            $map[(string) $row['id']] = max(0, (int) ($row['stock'] ?? 0));
        }
    }
    return $map;
}

function get_stock_meta(int $stock): array
{
    $s = max(0, $stock);
    if ($s === 0) {
        return ['stock' => 0, 'state' => 'out', 'label' => 'Out of Stock'];
    }
    if ($s < 20) {
        return ['stock' => $s, 'state' => 'low', 'label' => 'Low Stock · ' . $s . ' sacks left'];
    }
    return ['stock' => $s, 'state' => 'in', 'label' => 'In Stock · ' . $s . ' sacks'];
}

function find_order_by_id(string $orderId): ?array
{
    $target = strtoupper(trim($orderId));
    if ($target === '') {
        return null;
    }
    $store = load_store();
    foreach ($store['orders'] as $ord) {
        $id = strtoupper((string) ($ord['id'] ?? ''));
        $tx = strtoupper((string) ($ord['transactionRef'] ?? ''));
        if ($id === $target || $tx === $target) {
            return $ord;
        }
    }
    return null;
}

function sanitize_public_user(array $user): array
{
    return [
        'id' => (string) ($user['id'] ?? ''),
        'name' => (string) ($user['name'] ?? ''),
        'email' => (string) ($user['email'] ?? ''),
        'phone' => (string) ($user['phone'] ?? ''),
        'defaultAddress' => (string) ($user['defaultAddress'] ?? ''),
        'createdAt' => (string) ($user['createdAt'] ?? ''),
    ];
}

function get_current_customer(?array $store = null): ?array
{
    $uid = (string) ($_SESSION['customer_id'] ?? '');
    if ($uid === '') {
        return null;
    }
    $s = $store ?? load_store();
    foreach (($s['users'] ?? []) as $u) {
        if (($u['id'] ?? '') === $uid) {
            return sanitize_public_user($u);
        }
    }
    return null;
}

function get_customer_orders(array $customer, ?array $store = null): array
{
    $s = $store ?? load_store();
    $uid = (string) ($customer['id'] ?? '');
    $email = strtolower(trim((string) ($customer['email'] ?? '')));
    $matched = [];
    foreach (($s['orders'] ?? []) as $ord) {
        $ordUid = (string) ($ord['userId'] ?? '');
        $ordEmail = strtolower(trim((string) ($ord['customerEmail'] ?? '')));
        if (($uid !== '' && $ordUid === $uid) || ($email !== '' && $ordEmail === $email)) {
            $matched[] = $ord;
        }
    }
    return $matched;
}

function compute_sales_metrics(array $store, array $products): array
{
    $invMap = get_inventory_map($store);
    $byVariety = [];
    foreach ($products as $p) {
        $pid = (string) $p['id'];
        $byVariety[$pid] = [
            'id' => $pid,
            'name' => (string) $p['name'],
            'revenue' => 0,
            'sacks' => 0,
            'kg' => 0,
            'stock' => $invMap[$pid] ?? 0,
        ];
    }

    $byStatus = [
        'Order placed' => 0,
        'Milled and packed' => 0,
        'Out for delivery' => 0,
        'Delivered' => 0,
    ];
    $bySackSize = [
        '25' => ['sacks' => 0, 'revenue' => 0],
        '50' => ['sacks' => 0, 'revenue' => 0],
    ];
    $byFulfillment = [
        'Cash on Pickup' => 0,
        'Cash on Delivery' => 0,
    ];

    $totalRevenue = 0;
    $collectedRevenue = 0;
    $pendingRevenue = 0;
    $totalSacksSold = 0;
    $totalKgSold = 0;
    $paidOrders = 0;

    foreach (($store['orders'] ?? []) as $ord) {
        $amount = (int) ($ord['totalAmount'] ?? 0);
        $totalRevenue += $amount;
        if (($ord['paymentStatus'] ?? 'Pending') === 'Paid') {
            $collectedRevenue += $amount;
            $paidOrders += 1;
        } else {
            $pendingRevenue += $amount;
        }

        $st = (string) ($ord['status'] ?? 'Order placed');
        if (isset($byStatus[$st])) {
            $byStatus[$st] += 1;
        }

        $fm = (string) ($ord['fulfillmentMethod'] ?? 'Cash on Pickup');
        if (isset($byFulfillment[$fm])) {
            $byFulfillment[$fm] += 1;
        }

        $items = isset($ord['items']) && is_array($ord['items']) ? $ord['items'] : [];
        if (!empty($items)) {
            foreach ($items as $it) {
                $pid = (string) ($it['productId'] ?? '');
                $qty = max(1, (int) ($it['qty'] ?? 1));
                $kg = ((int) ($it['sizeKg'] ?? 25)) === 50 ? 50 : 25;
                $line = max(0, (int) ($it['lineTotal'] ?? 0));
                $totalSacksSold += $qty;
                $totalKgSold += ($qty * $kg);

                $sizeKey = (string) $kg;
                $bySackSize[$sizeKey]['sacks'] += $qty;
                $bySackSize[$sizeKey]['revenue'] += $line;

                if (isset($byVariety[$pid])) {
                    $byVariety[$pid]['revenue'] += $line;
                    $byVariety[$pid]['sacks'] += $qty;
                    $byVariety[$pid]['kg'] += ($qty * $kg);
                }
            }
        } else {
            $sacks = max(1, (int) ($ord['totalSacks'] ?? 1));
            $kg = ((int) ($ord['firstSizeKg'] ?? 25)) === 50 ? 50 : 25;
            $totalSacksSold += $sacks;
            $totalKgSold += ($sacks * $kg);
            $bySackSize[(string) $kg]['sacks'] += $sacks;
            $bySackSize[(string) $kg]['revenue'] += $amount;
            $pid = (string) ($ord['firstProductId'] ?? '');
            if (isset($byVariety[$pid])) {
                $byVariety[$pid]['revenue'] += $amount;
                $byVariety[$pid]['sacks'] += $sacks;
                $byVariety[$pid]['kg'] += ($sacks * $kg);
            }
        }
    }

    $lowStockItems = [];
    $outOfStockCount = 0;
    foreach (($store['inventory'] ?? []) as $row) {
        $stock = max(0, (int) ($row['stock'] ?? 0));
        if ($stock === 0) {
            $outOfStockCount += 1;
            $lowStockItems[] = $row;
        } elseif ($stock < 20) {
            $lowStockItems[] = $row;
        }
    }

    $varietyList = array_values($byVariety);
    usort($varietyList, static fn(array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

    return [
        'totalRevenue' => $totalRevenue,
        'collectedRevenue' => $collectedRevenue,
        'pendingRevenue' => $pendingRevenue,
        'totalOrders' => count($store['orders'] ?? []),
        'paidOrders' => $paidOrders,
        'deliveredOrders' => $byStatus['Delivered'],
        'activeOrders' => count($store['orders'] ?? []) - $byStatus['Delivered'],
        'totalSacksSold' => $totalSacksSold,
        'totalKgSold' => $totalKgSold,
        'lowStockCount' => count($lowStockItems),
        'outOfStockCount' => $outOfStockCount,
        'lowStockItems' => $lowStockItems,
        'byVariety' => $varietyList,
        'bySackSize' => $bySackSize,
        'byStatus' => $byStatus,
        'byFulfillment' => $byFulfillment,
    ];
}
