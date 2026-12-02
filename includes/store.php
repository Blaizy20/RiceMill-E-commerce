<?php
declare(strict_types=1);

define('STORE_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'store.json');

function get_default_store(): array
{
    return [
        'inventory' => [
            ['id' => 'jasmine', 'name' => 'Jasmine', 'stock' => 42],
            ['id' => 'premium_white', 'name' => 'Premium White', 'stock' => 58],
            ['id' => 'brown', 'name' => 'Brown', 'stock' => 16],
            ['id' => 'red', 'name' => 'Red', 'stock' => 12],
            ['id' => 'black', 'name' => 'Black', 'stock' => 9],
            ['id' => 'malagkit', 'name' => 'Malagkit', 'stock' => 27],
        ],
        'orders' => [
            [
                'id' => 'ORD-39104',
                'summary' => '2x Jasmine (5kg), 1x Malagkit (1kg)',
                'total' => 'PHP 690',
                'status' => 'Milled and packed',
                'firstProductId' => 'jasmine',
                'firstSizeKg' => 5,
                'createdAt' => '2026-11-14 09:15',
            ],
            [
                'id' => 'ORD-38921',
                'summary' => '1x Brown (10kg)',
                'total' => 'PHP 646',
                'status' => 'Out for delivery',
                'firstProductId' => 'brown',
                'firstSizeKg' => 10,
                'createdAt' => '2026-11-13 15:40',
            ],
            [
                'id' => 'ORD-38410',
                'summary' => '1x Black (5kg), 1x Red (5kg)',
                'total' => 'PHP 815',
                'status' => 'Delivered',
                'firstProductId' => 'black',
                'firstSizeKg' => 5,
                'createdAt' => '2026-11-12 11:05',
            ],
        ],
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
                'location' => 'Journey Stage 7 (Packaging), Product Origin & Miller Modal',
                'status' => 'Collected',
            ],
            [
                'media' => 'Dish Clip (6 Recipe Videos)',
                'type' => 'Video / SVG Sim',
                'location' => 'Rice Kitchen Modal, Product Page, Confirmation',
                'status' => 'Planned',
            ],
            [
                'media' => 'Miller Clip (Interview)',
                'type' => 'Video + Voice',
                'location' => 'Product Page - Meet the Miller Modal',
                'status' => 'Planned',
            ],
            [
                'media' => 'Pouring Sound Effect',
                'type' => 'Audio (Web Audio Synth)',
                'location' => 'Home Redirect Sack, Shop & Product Add to Cart',
                'status' => 'Collected',
            ],
            [
                'media' => 'Water Animation & Boil Sim',
                'type' => 'Interactive SVG + Audio',
                'location' => 'Rice Kitchen Guide & Product Mini Water Tool',
                'status' => 'Collected',
            ],
            [
                'media' => 'Narration Voice Track',
                'type' => 'Speech Synthesis / Voiceover',
                'location' => 'Home Journey Stages & Cook Clip Simulator',
                'status' => 'Collected',
            ],
            [
                'media' => 'Stage Videos (Field, Harvest, Milling Clips)',
                'type' => 'Video Loop + SVG',
                'location' => 'Home Part 2 - Journey of a Grain',
                'status' => 'Planned',
            ],
        ],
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
    return [
        'inventory' => isset($decoded['inventory']) && is_array($decoded['inventory']) ? $decoded['inventory'] : $defaults['inventory'],
        'orders' => isset($decoded['orders']) && is_array($decoded['orders']) ? $decoded['orders'] : $defaults['orders'],
        'mediaAssets' => isset($decoded['mediaAssets']) && is_array($decoded['mediaAssets']) ? $decoded['mediaAssets'] : $defaults['mediaAssets'],
    ];
}

function save_store(array $data): bool
{
    $dir = dirname(STORE_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return file_put_contents(STORE_FILE, $json, LOCK_EX) !== false;
}

function find_order_by_id(string $orderId): ?array
{
    $store = load_store();
    foreach ($store['orders'] as $ord) {
        if (($ord['id'] ?? '') === $orderId) {
            return $ord;
        }
    }
    return null;
}
