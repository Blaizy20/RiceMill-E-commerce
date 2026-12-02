<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('SITE_NAME', 'Jhosz Rice Mill');
define('CUP_ML', 240); // Editable: 1 rice cup measure in milliliters

// Real media files mapped from media/ (auto-discovery also checks media/<key>.<ext> for empty slots)
$MEDIA_FILES = [
    'hero' => '',
    'sack-jasmine' => 'media/image_2026-11-20_230549357.png',
    'sack-premium_white' => 'media/image_2026-11-20_230521648.png',
    'sack-brown' => 'media/image_2026-11-20_230527905.png',
    'sack-red' => 'media/image_2026-11-20_230501908.png',
    'sack-black' => 'media/image_2026-11-20_230542629.png',
    'sack-malagkit' => 'media/image_2026-11-20_230603423.png',
    'grains-jasmine' => 'media/image_2026-11-20_225859057.png',
    'grains-premium_white' => 'media/image_2026-11-20_225835979.png',
    'grains-brown' => 'media/image_2026-11-20_225934899.png',
    'grains-red' => 'media/image_2026-11-20_225851842.png',
    'grains-black' => 'media/image_2026-11-20_225941861.png',
    'grains-malagkit' => 'media/image_2026-11-20_225948888.png',
    'stage-0' => '',
    'stage-1' => '',
    'stage-2' => '',
    'stage-3' => '',
    'stage-4' => '',
    'stage-5' => '',
    'stage-6' => 'media/image_2026-11-20_230102894.png',
    'stage-7' => '',
    'dish-sinangag' => '',
    'dish-arroz_caldo' => '',
    'dish-veggie_bowl' => '',
    'dish-red_pilaf' => '',
    'dish-black_pudding' => '',
    'dish-biko' => '',
    'cooked-Fluffy' => '',
    'cooked-Soft' => '',
    'cooked-Sticky' => '',
    'miller' => '',
    'farm' => '',
    'mill' => 'media/image_2026-11-20_230102894.png',
];

$PRODUCTS = [
    [
        'id' => 'jasmine',
        'name' => 'Jasmine',
        'bestFor' => 'Sinangag',
        'basePricePerKg' => 62,
        'description' => 'Fragrant long-grain white rice with a soft, aromatic finish when steamed.',
        'dishId' => 'sinangag',
        'tip' => 'Rinse gently once or twice so you remove surface starch while keeping its natural pandan-like aroma.',
    ],
    [
        'id' => 'premium_white',
        'name' => 'Premium White',
        'bestFor' => 'Arroz Caldo',
        'basePricePerKg' => 54,
        'description' => 'Well-milled everyday white grain that absorbs ginger broth cleanly while holding its body.',
        'dishId' => 'arroz_caldo',
        'tip' => 'Let the pot rest covered for 5 minutes after switching off the heat so moisture evens out from top to bottom.',
    ],
    [
        'id' => 'brown',
        'name' => 'Brown',
        'bestFor' => 'Brown Rice Veggie Bowl',
        'basePricePerKg' => 68,
        'description' => 'Unpolished whole grain retaining its nutrient-rich bran layer and hearty nutty chew.',
        'dishId' => 'veggie_bowl',
        'tip' => 'Soak brown grains for 20 minutes before simmering to soften the outer bran coat evenly.',
    ],
    [
        'id' => 'red',
        'name' => 'Red',
        'bestFor' => 'Red Rice Pilaf',
        'basePricePerKg' => 75,
        'description' => 'Upland-style heirloom grain with a russet bran coat, earthy aroma, and firm bite.',
        'dishId' => 'red_pilaf',
        'tip' => 'Fluff with a fork right after steaming so the firm russet grains stay separate for pilaf.',
    ],
    [
        'id' => 'black',
        'name' => 'Black',
        'bestFor' => 'Black Rice Pudding',
        'basePricePerKg' => 88,
        'description' => 'Deep-pigmented whole grain that cooks into an indigo hue with a mildly sweet berry note.',
        'dishId' => 'black_pudding',
        'tip' => 'Simmer on low heat with a pinch of salt to bring out the natural anthocyanin sweetness.',
    ],
    [
        'id' => 'malagkit',
        'name' => 'Malagkit',
        'bestFor' => 'Biko',
        'basePricePerKg' => 70,
        'description' => 'Opaque glutinous rice that binds tightly when cooked, ideal for native kakanin delicacies.',
        'dishId' => 'biko',
        'tip' => 'Use less water than regular white rice so the glutinous grains stay glossy and chewy before mixing with coconut milk.',
    ],
];

// Verify ratios with the mill before presenting
$RATIOS = [
    'jasmine' => ['ratio' => 1.25, 'cookMinutes' => 18],
    'premium_white' => ['ratio' => 1.5, 'cookMinutes' => 20],
    'brown' => ['ratio' => 2.0, 'cookMinutes' => 45],
    'red' => ['ratio' => 2.0, 'cookMinutes' => 40],
    'black' => ['ratio' => 2.0, 'cookMinutes' => 40],
    'malagkit' => ['ratio' => 1.0, 'cookMinutes' => 25],
];

$TEXTURE_ADJUST = [
    'Fluffy' => 0,
    'Soft' => 0.15,
    'Sticky' => -0.1,
];

$DISHES = [
    'sinangag' => [
        'id' => 'sinangag',
        'name' => 'Sinangag',
        'productId' => 'jasmine',
        'varietyName' => 'Jasmine',
        'why' => 'Jasmine grains separate cleanly when chilled overnight, soaking up toasted garlic oil without clumping.',
        'steps' => [
            ['title' => 'Rinse Base Grain', 'text' => 'Swirl Jasmine rice in cool water once and drain well before initial steaming.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steam & Chill', 'text' => 'Simmer with a 1 : 1.25 ratio until fluffy, then cool completely so grains firm up.', 'seconds' => 6, 'scene' => 'cook'],
            ['title' => 'Loosen Clumps', 'text' => 'Gently fold the cooled rice in a wide bowl with a pinch of rock salt.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Garlic Wok Toss', 'text' => 'Toss briskly over golden crushed garlic oil until every grain glistens.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Mound & Garnish', 'text' => 'Pack into a warm dome and top with crisp garlic bits and fried egg.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'arroz_caldo' => [
        'id' => 'arroz_caldo',
        'name' => 'Arroz Caldo',
        'productId' => 'premium_white',
        'varietyName' => 'Premium White',
        'why' => 'Premium White releases steady starch into ginger-safflower broth while keeping a tender grain center.',
        'steps' => [
            ['title' => 'Quick Wash', 'text' => 'Rinse Premium White grains once to remove dust while keeping thickening starch.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Saute Aromatics', 'text' => 'Toss ginger julienne, garlic, onion, and raw grains in a warm pan.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Simmer in Broth', 'text' => 'Pour chicken stock and simmer gently until grains swell and split.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Fold Kasubha & Chicken', 'text' => 'Stir in shredded chicken and safflower strands until golden.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Ladle & Top', 'text' => 'Serve steaming hot with scallions, boiled egg, and calamansi.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'veggie_bowl' => [
        'id' => 'veggie_bowl',
        'name' => 'Brown Rice Veggie Bowl',
        'productId' => 'brown',
        'varietyName' => 'Brown',
        'why' => 'Whole-bran Brown rice provides a firm, nutty foundation that stays crisp underneath roasted vegetables and sesame dressing.',
        'steps' => [
            ['title' => 'Rinse & Soak Bran', 'text' => 'Wash Brown rice thoroughly and soak briefly to hydrate the outer bran.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steady Whole-Grain Boil', 'text' => 'Cook covered at a 1 : 2.0 ratio for 45 minutes until tender.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Char Market Greens', 'text' => 'Sear broccoli florets, carrots, and mushrooms in a hot skillet.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Dress the Grain Base', 'text' => 'Fold toasted sesame oil and soy glaze through the warm brown grains.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Compose the Bowl', 'text' => 'Mound the nutty rice and arrange roasted vegetables around the rim.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'red_pilaf' => [
        'id' => 'red_pilaf',
        'name' => 'Red Rice Pilaf',
        'productId' => 'red',
        'varietyName' => 'Red',
        'why' => 'Heirloom Red rice holds its distinct russet kernel shape when toasted with aromatics and herbs.',
        'steps' => [
            ['title' => 'Wash Red Kernels', 'text' => 'Rinse Red rice under running water until the crimson dust clears.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Toast with Shallots', 'text' => 'Stir dry red grains in olive oil with diced shallots and bay leaf.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Braise in Herb Stock', 'text' => 'Add vegetable broth at a 1 : 2.0 ratio and simmer under a tight lid.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Fold Roasted Nuts', 'text' => 'Mix in toasted cashews, parsley, and cracked black pepper.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Platter Presentation', 'text' => 'Fluff onto a warm platter so the ruby grains stand apart.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'black_pudding' => [
        'id' => 'black_pudding',
        'name' => 'Black Rice Pudding',
        'productId' => 'black',
        'varietyName' => 'Black',
        'why' => 'Pigmented Black rice infuses coconut cream with a deep violet color and subtle natural sweetness.',
        'steps' => [
            ['title' => 'Light Indigo Rinse', 'text' => 'Swish Black rice briefly so you preserve the water-soluble purple bran pigment.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Slow Purple Simmer', 'text' => 'Cook with water at a 1 : 2.0 ratio until grains turn soft and fragrant.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Swirl Coconut Cream', 'text' => 'Fold rich coconut milk and raw muscovado sugar into the warm pot.', 'seconds' => 6, 'scene' => 'mix'],
            ['title' => 'Reduce to Velvet Coat', 'text' => 'Stir gently over low heat until the purple glaze thickens around each grain.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Spoon & Drizzle', 'text' => 'Plate warm pudding and finish with a thick coconut cream swirl on top.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'biko' => [
        'id' => 'biko',
        'name' => 'Biko',
        'productId' => 'malagkit',
        'varietyName' => 'Malagkit',
        'why' => 'Malagkit has high amylopectin starch that binds tightly into a chewy rice cake when folded with dark caramel latik.',
        'steps' => [
            ['title' => 'Wash Glutinous Grains', 'text' => 'Rinse opaque Malagkit grains in cool water and drain completely.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steam at 1:1 Ratio', 'text' => 'Simmer with equal parts water so grains cook al dente before sweetening.', 'seconds' => 6, 'scene' => 'cook'],
            ['title' => 'Caramelize Coconut Milk', 'text' => 'Blend coconut cream and brown sugar in a wide pan until syrupy.', 'seconds' => 6, 'scene' => 'mix'],
            ['title' => 'Vigorous Wooden Paddle Stir', 'text' => 'Fold steamed Malagkit into the caramel until heavy and cohesive.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Banana Leaf & Latik', 'text' => 'Press onto banana leaf and crown with golden toasted coconut curds.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
];

$STAGES = [
    [
        'title' => 'Field',
        'caption' => 'Irrigated lowland and upland paddies nurture six distinct grain varieties under open sunlight. Farmers monitor soil minerals and water depth as panicles turn golden.',
        'mood' => 0,
        'animType' => 'field',
        'bg' => '#eef3ef',
        'bgDark' => '#19211b',
    ],
    [
        'title' => 'Harvest',
        'caption' => 'Mature panicles are reaped at peak field moisture so kernels do not shatter in the sun. Freshly threshed paddy grains are gathered into woven baskets for immediate transport.',
        'mood' => 1,
        'animType' => 'harvest',
        'bg' => '#f3f0e7',
        'bgDark' => '#211f19',
    ],
    [
        'title' => 'Drying',
        'caption' => 'Freshly harvested palay holds over twenty percent moisture and must be gently dried down to fourteen percent. Controlled airflow prevents thermal cracks inside the kernel.',
        'mood' => 2,
        'animType' => 'drying',
        'bg' => '#f5eee5',
        'bgDark' => '#231e18',
    ],
    [
        'title' => 'Pre-cleaning',
        'caption' => 'Vibrating sieves and air aspirators separate straw, chaff, pebbles, and dust from the dried paddy. Only uniform, heavy rough rice moves forward to the hulling chamber.',
        'mood' => 3,
        'animType' => 'pre-cleaning',
        'bg' => '#ededeb',
        'bgDark' => '#1c1d1c',
    ],
    [
        'title' => 'Hulling',
        'caption' => 'Counter-rotating rubber rollers peel away the tough outer golden husk without crushing the inner kernel. This stage reveals nutrient-dense unpolished brown, red, or black rice.',
        'mood' => 4,
        'animType' => 'hulling',
        'bg' => '#ebe8e1',
        'bgDark' => '#1f1d19',
    ],
    [
        'title' => 'Milling and Polishing',
        'caption' => 'For white varieties, gentle friction whiteners buff away the outer bran coat to expose the translucent pearl core. Whole-grain brown, red, and black varieties bypass this step.',
        'mood' => 5,
        'animType' => 'milling',
        'bg' => '#e9eee9',
        'bgDark' => '#1a201c',
    ],
    [
        'title' => 'Packaging',
        'caption' => 'Optical sorters inspect every kernel before automated scales weigh 1 kg to 25 kg woven sacks. Each sack is stamped with its harvest batch QR code for full kitchen traceability.',
        'mood' => 6,
        'animType' => 'packaging',
        'bg' => '#eef0ed',
        'bgDark' => '#1b1e1b',
    ],
    [
        'title' => 'Cooked Bowl',
        'caption' => 'Measured water and gentle heat transform dry milled kernels into a fragrant, steaming centerpiece. Your meal connects directly back to the farmers and millers who cared for every grain.',
        'mood' => 7,
        'animType' => 'cooked',
        'bg' => '#e6efe8',
        'bgDark' => '#18221b',
    ],
];

function resolve_media_files(array $configured): array
{
    $mediaDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'media';
    $videoFirstKeys = ['hero', 'miller'];
    $resolved = $configured;

    foreach ($configured as $key => $path) {
        if ($path !== '') {
            continue;
        }
        $preferVideo = in_array($key, $videoFirstKeys, true)
            || str_starts_with($key, 'stage-')
            || str_starts_with($key, 'grains-');
        $exts = $preferVideo
            ? ['mp4', 'webm', 'jpg', 'jpeg', 'png', 'webp']
            : ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm'];

        foreach ($exts as $ext) {
            $candidate = $mediaDir . DIRECTORY_SEPARATOR . $key . '.' . $ext;
            if (is_file($candidate)) {
                $mtime = (int) @filemtime($candidate);
                $resolved[$key] = 'media/' . $key . '.' . $ext . ($mtime > 0 ? '?v=' . $mtime : '');
                break;
            }
        }
    }

    return $resolved;
}

$MEDIA_FILES = resolve_media_files($MEDIA_FILES);

function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function get_product_by_id(string $id): array
{
    global $PRODUCTS;
    foreach ($PRODUCTS as $p) {
        if ($p['id'] === $id) {
            return $p;
        }
    }
    return $PRODUCTS[0];
}

function get_dish_by_id(string $id): array
{
    global $DISHES;
    return $DISHES[$id] ?? $DISHES['sinangag'];
}

function compute_sack_price(int $basePricePerKg, int $sizeKg): int
{
    $raw = $basePricePerKg * $sizeKg;
    if ($sizeKg === 10) {
        return (int) round($raw * 0.95);
    }
    if ($sizeKg === 25) {
        return (int) round($raw * 0.90);
    }
    return (int) round($raw);
}

function get_cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function get_cart_summary(): array
{
    $cart = get_cart();
    $count = 0;
    $subtotal = 0;
    $enriched = [];

    foreach ($cart as $index => $item) {
        $prod = get_product_by_id((string) ($item['productId'] ?? 'jasmine'));
        $sizeKg = (int) ($item['sizeKg'] ?? 5);
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $unitPrice = compute_sack_price((int) $prod['basePricePerKg'], $sizeKg);
        $lineTotal = $unitPrice * $qty;

        $count += $qty;
        $subtotal += $lineTotal;
        $enriched[] = [
            'index' => $index,
            'productId' => $prod['id'],
            'productName' => $prod['name'],
            'sizeKg' => $sizeKg,
            'qty' => $qty,
            'unitPrice' => $unitPrice,
            'lineTotal' => $lineTotal,
        ];
    }

    return [
        'items' => $enriched,
        'count' => $count,
        'subtotal' => $subtotal,
    ];
}
