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
                'id' => 'ORD-39104',
                'summary' => '2x Trishia Super Sinandomeng (5kg), 1x Trishia Buko Pandan (5kg)',
                'total' => 'PHP 900',
                'status' => 'Milled and packed',
                'firstProductId' => 'super_sinandomeng',
                'firstSizeKg' => 5,
                'createdAt' => '2026-11-14 09:15',
            ],
            [
                'id' => 'ORD-38921',
                'summary' => '1x Alliah Jade Well Milled (25kg)',
                'total' => 'PHP 1215',
                'status' => 'Out for delivery',
                'firstProductId' => 'alliah_jade',
                'firstSizeKg' => 25,
                'createdAt' => '2026-11-13 15:40',
            ],
            [
                'id' => 'ORD-38410',
                'summary' => '1x Trishia Arroz Pandan (10kg), 1x Jasmine Denorado (5kg)',
                'total' => 'PHP 919',
                'status' => 'Delivered',
                'firstProductId' => 'arroz_pandan',
                'firstSizeKg' => 10,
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
                'media' => 'Hero & Journey Scroll-Scrub Sequence (200 Frames: Field, Harvest, Drying, Pre-cleaning)',
                'type' => 'WebP Frame Sequence',
                'location' => 'Home Hero, Journey of a Grain Stages 1-4 & Product Origin Timeline',
                'status' => 'Collected',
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
    $defaultIds = array_column($defaults['inventory'], 'id');
    $loadedInv = isset($decoded['inventory']) && is_array($decoded['inventory']) ? $decoded['inventory'] : $defaults['inventory'];
    $loadedIds = array_column($loadedInv, 'id');
    $inventoryMatchesCatalog = count($loadedIds) === count($defaultIds) && count(array_diff($defaultIds, $loadedIds)) === 0;

    return [
        'inventory' => $inventoryMatchesCatalog ? $loadedInv : $defaults['inventory'],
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
