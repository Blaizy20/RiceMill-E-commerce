<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('SITE_NAME', 'Jhosz Rice Mill');
define('CUP_ML', 240); // Editable: 1 rice cup measure in milliliters
define('ALLOWED_SACK_SIZES', [25, 50]);
define('DEFAULT_SACK_SIZE', 25);

// Real media files mapped from media/ (auto-discovery also checks media/<key>.<ext> for empty slots)
$MEDIA_FILES = [
    'hero' => 'media/hero-poster.webp',
    'sack-super_sinandomeng' => 'media/image_2026-11-20_230521648.png',
    'sack-arroz_pandan' => 'media/image_2026-11-20_230555786.png',
    'sack-buko_pandan' => 'media/image_2026-11-20_230603423.png',
    'sack-alliah_jade' => 'media/image_2026-11-20_230527905.png',
    'sack-trishia_premium' => 'media/image_2026-11-20_230542629.png',
    'sack-jasmine_denorado' => 'media/image_2026-11-20_230549357.png',
    'grains-super_sinandomeng' => 'media/image_2026-11-20_225835979.png',
    'grains-arroz_pandan' => 'media/image_2026-11-20_225941861.png',
    'grains-buko_pandan' => 'media/image_2026-11-20_225948888.png',
    'grains-alliah_jade' => 'media/image_2026-11-20_225934899.png',
    'grains-trishia_premium' => 'media/image_2026-11-20_225851842.png',
    'grains-jasmine_denorado' => 'media/image_2026-11-20_225859057.png',
    'stage-0' => 'media/journey-posters/stage-0.webp',
    'stage-1' => 'media/journey-posters/stage-1.webp',
    'stage-2' => 'media/journey-posters/stage-2.webp',
    'stage-3' => 'media/journey-posters/stage-3.webp',
    'stage-4' => 'media/journey-posters/stage-4.webp',
    'stage-5' => 'media/journey-posters/stage-5.webp',
    'stage-6' => 'media/journey-posters/stage-6.webp',
    'stage-7' => 'media/journey-posters/stage-7.webp',
    'dish-sinangag' => 'assets/img/dishes/sinangag.jpg',
    'dish-arroz_caldo' => 'assets/img/dishes/arroz_caldo.jpg',
    'dish-biko' => 'assets/img/dishes/biko.jpg',
    'dish-veggie_bowl' => 'assets/img/dishes/veggie_bowl.jpg',
    'dish-garlic_pilaf' => 'assets/img/dishes/garlic_pilaf.jpg',
    'dish-champorado' => 'assets/img/dishes/champorado.jpg',
    'cooked-Fluffy' => 'assets/img/dishes/cooked_rice_macro.jpg',
    'cooked-Soft' => 'assets/img/dishes/cooked_rice_macro.jpg',
    'cooked-Sticky' => 'assets/img/dishes/cooked_rice_macro.jpg',
    'raw-macro' => 'assets/img/dishes/raw_rice_macro.jpg',
    'miller' => '',
    'farm' => 'media/hero-poster.webp',
    'mill' => 'media/image_2026-11-20_230102894.png',
];

$PRODUCTS = [
    [
        'id' => 'super_sinandomeng',
        'name' => 'Trishia Super Sinandomeng',
        'bestFor' => 'Sinangag',
        'basePricePerKg' => 58,
        'description' => '100% whole-grain well-milled white rice from Jhosz Rice Mill that steams light, fluffy, and separate for everyday Filipino meals.',
        'dishId' => 'sinangag',
        'tip' => 'Rinse gently once or twice and let cooked grains rest 5 minutes before fluffing so each kernel stays separate.',
        'previewVideo' => 'media/journey-clips/stage-5.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
    [
        'id' => 'arroz_pandan',
        'name' => 'Trishia Arroz Pandan',
        'bestFor' => 'Arroz Caldo',
        'basePricePerKg' => 62,
        'description' => 'Fragrant pandan-scented long grain that cooks tender and velvety, absorbing ginger and garlic broth cleanly.',
        'dishId' => 'arroz_caldo',
        'tip' => 'Use a light single rinse to keep its natural pandan aroma and silky starch intact.',
        'previewVideo' => 'media/journey-clips/stage-6.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
    [
        'id' => 'buko_pandan',
        'name' => 'Trishia Buko Pandan',
        'bestFor' => 'Biko',
        'basePricePerKg' => 64,
        'description' => 'Soft, aromatic premium white variety with a mild sweet pandan finish that pairs naturally with coconut milk and kakanin.',
        'dishId' => 'biko',
        'tip' => 'Keep the water measure slightly restrained so the soft aromatic grains stay glossy and tender without turning mushy.',
        'previewVideo' => 'media/journey-clips/stage-5.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
    [
        'id' => 'alliah_jade',
        'name' => 'Alliah Jade Well Milled',
        'bestFor' => 'Veggie Rice Bowl',
        'basePricePerKg' => 54,
        'description' => 'Reliable everyday well-milled white rice from Jhosz Rice Mill with a clean, balanced bite for ulam and hearty bowls.',
        'dishId' => 'veggie_bowl',
        'tip' => 'Soak for 10 minutes before cooking if you want a softer everyday table texture with even hydration.',
        'previewVideo' => 'media/journey-clips/stage-6.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
    [
        'id' => 'trishia_premium',
        'name' => 'Trishia Premium Rice',
        'bestFor' => 'Garlic Herb Pilaf',
        'basePricePerKg' => 60,
        'description' => 'Polished select-grade grain milled for uniform length, bright finish, and consistent texture across large family pots.',
        'dishId' => 'garlic_pilaf',
        'tip' => 'Toast the drained grains briefly in oil or butter before adding stock for a savory pilaf finish.',
        'previewVideo' => 'media/journey-clips/stage-5.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
    [
        'id' => 'jasmine_denorado',
        'name' => 'Jasmine Denorado',
        'bestFor' => 'Champorado',
        'basePricePerKg' => 66,
        'description' => 'Plump, mildly sweet Denorado-style aromatic rice that turns soft and comforting in both steamed bowls and warm cocoa porridge.',
        'dishId' => 'champorado',
        'tip' => 'Simmer on low heat with a pinch of salt to highlight the grain\'s natural sweetness and creamy body.',
        'previewVideo' => 'media/journey-clips/stage-6.mp4',
        'raw_grain_photo' => 'assets/img/dishes/raw_rice_macro.jpg',
        'cooked_grain_photo' => 'assets/img/dishes/cooked_rice_macro.jpg',
    ],
];

// Verify ratios with Jhosz Rice Mill before presenting
$RATIOS = [
    'super_sinandomeng' => ['ratio' => 1.25, 'cookMinutes' => 18],
    'arroz_pandan' => ['ratio' => 1.35, 'cookMinutes' => 18],
    'buko_pandan' => ['ratio' => 1.2, 'cookMinutes' => 20],
    'alliah_jade' => ['ratio' => 1.5, 'cookMinutes' => 20],
    'trishia_premium' => ['ratio' => 1.3, 'cookMinutes' => 18],
    'jasmine_denorado' => ['ratio' => 1.25, 'cookMinutes' => 18],
];

$TEXTURE_ADJUST = [
    'Firm' => -0.1,
    'Fluffy' => 0,
    'Soft' => 0.15,
    'Sticky' => -0.1,
];

$DISHES = [
    'sinangag' => [
        'id' => 'sinangag',
        'name' => 'Sinangag',
        'productId' => 'super_sinandomeng',
        'varietyName' => 'Trishia Super Sinandomeng',
        'why' => 'Trishia Super Sinandomeng grains separate cleanly when chilled overnight, soaking up toasted garlic oil without clumping.',
        'steps' => [
            ['title' => 'Rinse Base Grain', 'text' => 'Swirl Trishia Super Sinandomeng in cool water once and drain well before initial steaming.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steam & Chill', 'text' => 'Simmer with a 1 : 1.25 ratio until fluffy, then cool completely so grains firm up.', 'seconds' => 6, 'scene' => 'cook'],
            ['title' => 'Loosen Clumps', 'text' => 'Gently fold the cooled rice in a wide bowl with a pinch of rock salt.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Garlic Wok Toss', 'text' => 'Toss briskly over golden crushed garlic oil until every grain glistens.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Mound & Garnish', 'text' => 'Pack into a warm dome and top with crisp garlic bits and fried egg.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'arroz_caldo' => [
        'id' => 'arroz_caldo',
        'name' => 'Arroz Caldo',
        'productId' => 'arroz_pandan',
        'varietyName' => 'Trishia Arroz Pandan',
        'why' => 'Trishia Arroz Pandan releases steady starch and a subtle pandan aroma into ginger-safflower broth while keeping a tender grain center.',
        'steps' => [
            ['title' => 'Quick Wash', 'text' => 'Rinse Trishia Arroz Pandan grains once to remove dust while keeping thickening starch.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Saute Aromatics', 'text' => 'Toss ginger julienne, garlic, onion, and raw grains in a warm pan.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Simmer in Broth', 'text' => 'Pour chicken stock and simmer gently until grains swell and turn velvety.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Fold Kasubha & Chicken', 'text' => 'Stir in shredded chicken and safflower strands until golden.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Ladle & Top', 'text' => 'Serve steaming hot with scallions, boiled egg, and calamansi.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'biko' => [
        'id' => 'biko',
        'name' => 'Biko',
        'productId' => 'buko_pandan',
        'varietyName' => 'Trishia Buko Pandan',
        'why' => 'Trishia Buko Pandan brings natural pandan sweetness and a soft, clingy bite that pairs cleanly with dark caramel latik.',
        'steps' => [
            ['title' => 'Wash Aromatic Grains', 'text' => 'Rinse Trishia Buko Pandan grains gently in cool water and drain completely.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steam at 1 : 1.2 Ratio', 'text' => 'Simmer covered until grains are tender and glossy before sweetening.', 'seconds' => 6, 'scene' => 'cook'],
            ['title' => 'Caramelize Coconut Milk', 'text' => 'Blend coconut cream and brown sugar in a wide pan until syrupy.', 'seconds' => 6, 'scene' => 'mix'],
            ['title' => 'Wooden Paddle Fold', 'text' => 'Fold steamed rice into the warm caramel until rich and cohesive.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Banana Leaf & Latik', 'text' => 'Press onto banana leaf and crown with golden toasted coconut curds.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'veggie_bowl' => [
        'id' => 'veggie_bowl',
        'name' => 'Veggie Rice Bowl',
        'productId' => 'alliah_jade',
        'varietyName' => 'Alliah Jade Well Milled',
        'why' => 'Alliah Jade Well Milled provides a clean, fluffy everyday rice bed that stays light underneath charred market vegetables and sesame glaze.',
        'steps' => [
            ['title' => 'Rinse & Brief Soak', 'text' => 'Wash Alliah Jade Well Milled thoroughly and rest 10 minutes for even hydration.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Steady Steam', 'text' => 'Cook covered at a 1 : 1.5 ratio for 20 minutes until light and tender.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Char Market Greens', 'text' => 'Sear broccoli florets, carrots, and mushrooms in a hot skillet.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Dress the Grain Base', 'text' => 'Fold toasted sesame oil and soy glaze lightly across the warm bowl.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Compose the Bowl', 'text' => 'Mound the steamed rice and arrange roasted vegetables around the rim.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'garlic_pilaf' => [
        'id' => 'garlic_pilaf',
        'name' => 'Garlic Herb Pilaf',
        'productId' => 'trishia_premium',
        'varietyName' => 'Trishia Premium Rice',
        'why' => 'Trishia Premium Rice holds its uniform, bright kernel shape when toasted with shallots, bay leaf, and savory stock.',
        'steps' => [
            ['title' => 'Wash Select Kernels', 'text' => 'Rinse Trishia Premium Rice until the water runs clear and drain dry.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Toast with Shallots', 'text' => 'Stir dry grains in olive oil with diced shallots, garlic, and bay leaf.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Braise in Herb Stock', 'text' => 'Add warm stock at a 1 : 1.3 ratio and simmer under a tight lid.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Fold Roasted Cashews', 'text' => 'Mix in toasted cashews, parsley, and cracked black pepper.', 'seconds' => 5, 'scene' => 'mix'],
            ['title' => 'Platter Presentation', 'text' => 'Fluff onto a warm platter so every glossy grain stands apart.', 'seconds' => 5, 'scene' => 'plate'],
        ],
    ],
    'champorado' => [
        'id' => 'champorado',
        'name' => 'Champorado',
        'productId' => 'jasmine_denorado',
        'varietyName' => 'Jasmine Denorado',
        'why' => 'Jasmine Denorado breaks down into a soft, naturally sweet porridge that carries rich tablea cocoa and coconut cream.',
        'steps' => [
            ['title' => 'Light Rinse', 'text' => 'Swish Jasmine Denorado once so its creamy surface starch helps thicken the pot.', 'seconds' => 5, 'scene' => 'rinse'],
            ['title' => 'Slow Pot Simmer', 'text' => 'Simmer grains in water until plump, soft, and fragrant.', 'seconds' => 7, 'scene' => 'cook'],
            ['title' => 'Melt Tablea Cocoa', 'text' => 'Stir in roasted cacao tablets and muscovado sugar until deeply glossy.', 'seconds' => 6, 'scene' => 'mix'],
            ['title' => 'Reduce to Velvet', 'text' => 'Stir gently over low heat until the cocoa porridge coats the spoon.', 'seconds' => 6, 'scene' => 'stir'],
            ['title' => 'Ladle & Swirl Cream', 'text' => 'Serve warm with a swirl of coconut milk or evaporated milk on top.', 'seconds' => 5, 'scene' => 'plate'],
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
        'caption' => 'Counter-rotating rubber rollers peel away the tough outer golden husk without crushing the inner kernel. Gentle roller pressure keeps each grain whole before the whitening pass.',
        'mood' => 4,
        'animType' => 'hulling',
        'bg' => '#ebe8e1',
        'bgDark' => '#1f1d19',
    ],
    [
        'title' => 'Milling and Polishing',
        'caption' => 'Precision friction whiteners and mist polishers buff away the outer bran layer to expose clean, translucent kernels across our Sinandomeng, Pandan, and Denorado lines.',
        'mood' => 5,
        'animType' => 'milling',
        'bg' => '#e9eee9',
        'bgDark' => '#1a201c',
    ],
    [
        'title' => 'Packaging',
        'caption' => 'Optical sorters inspect every kernel before calibrated scales weigh 25 kg and 50 kg Trishia and Alliah sacks at Jhosz Rice Mill in San Juan, Balagtas, Bulacan.',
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

function asset_url(string $relativePath): string
{
    $clean = ltrim($relativePath, '/');
    if ($clean === '' || str_contains($clean, '?')) {
        return $clean;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    $mtime = is_file($full) ? (int) @filemtime($full) : 0;
    return $mtime > 0 ? ($clean . '?v=' . $mtime) : $clean;
}

function resolve_media_files(array $configured): array
{
    $mediaDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'media';
    $videoFirstKeys = ['hero', 'miller'];
    $resolved = $configured;

    foreach ($configured as $key => $path) {
        if ($path !== '') {
            $resolved[$key] = asset_url($path);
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
                $resolved[$key] = asset_url('media/' . $key . '.' . $ext);
                break;
            }
        }
    }

    return $resolved;
}

$MEDIA_FILES = resolve_media_files($MEDIA_FILES);

// Merge any persisted Admin Product Management overrides from data/store.json
require_once __DIR__ . '/store.php';
$__STORE_BOOT = load_store();
$__PROD_OVERRIDES = isset($__STORE_BOOT['productOverrides']) && is_array($__STORE_BOOT['productOverrides'])
    ? $__STORE_BOOT['productOverrides']
    : [];

foreach ($PRODUCTS as $idx => $p) {
    $pid = (string) $p['id'];
    if (isset($__PROD_OVERRIDES[$pid]) && is_array($__PROD_OVERRIDES[$pid])) {
        $ov = $__PROD_OVERRIDES[$pid];
        if (isset($ov['basePricePerKg']) && is_numeric($ov['basePricePerKg'])) {
            $PRODUCTS[$idx]['basePricePerKg'] = max(20, min(500, (int) $ov['basePricePerKg']));
        }
        if (isset($ov['bestFor']) && is_string($ov['bestFor']) && trim($ov['bestFor']) !== '') {
            $PRODUCTS[$idx]['bestFor'] = trim($ov['bestFor']);
        }
        if (isset($ov['description']) && is_string($ov['description']) && trim($ov['description']) !== '') {
            $PRODUCTS[$idx]['description'] = trim($ov['description']);
        }
        if (isset($ov['tip']) && is_string($ov['tip']) && trim($ov['tip']) !== '') {
            $PRODUCTS[$idx]['tip'] = trim($ov['tip']);
        }
        if (isset($RATIOS[$pid])) {
            if (isset($ov['ratio']) && is_numeric($ov['ratio'])) {
                $RATIOS[$pid]['ratio'] = round(max(0.8, min(3.0, (float) $ov['ratio'])), 2);
            }
            if (isset($ov['cookMinutes']) && is_numeric($ov['cookMinutes'])) {
                $RATIOS[$pid]['cookMinutes'] = max(10, min(60, (int) $ov['cookMinutes']));
            }
        }
    }
    $PRODUCTS[$idx]['sackPhoto'] = $MEDIA_FILES['sack-' . $p['id']] ?? '';
    $PRODUCTS[$idx]['previewVideo'] = asset_url((string) ($p['previewVideo'] ?? 'media/journey-clips/stage-5.mp4'));
    $PRODUCTS[$idx]['raw_grain_photo'] = asset_url((string) ($p['raw_grain_photo'] ?? 'assets/img/dishes/raw_rice_macro.jpg'));
    $PRODUCTS[$idx]['cooked_grain_photo'] = asset_url((string) ($p['cooked_grain_photo'] ?? 'assets/img/dishes/cooked_rice_macro.jpg'));
}
unset($p, $__STORE_BOOT, $__PROD_OVERRIDES);

$RECIPE_YOUTUBE_MAP = [
    'sinangag' => [
        'youtubeId' => 't9pvEt0KHNE',
        'title' => 'Filipino-Style Garlic Fried Rice (Sinangag)',
        'channel' => "Jinwoo's Kitchen",
        'thumb' => 'https://i.ytimg.com/vi/t9pvEt0KHNE/maxresdefault.jpg',
    ],
    'arroz_caldo' => [
        'youtubeId' => '7lka80ZAays',
        'title' => 'Chicken Arroz Caldo',
        'channel' => 'Panlasang Pinoy',
        'thumb' => 'https://i.ytimg.com/vi/7lka80ZAays/sddefault.jpg',
    ],
    'biko' => [
        'youtubeId' => 'HMzxlWaITZ0',
        'title' => 'Classic Filipino Biko with Latik',
        'channel' => 'Mengay TV',
        'thumb' => 'https://i.ytimg.com/vi/HMzxlWaITZ0/maxresdefault.jpg',
    ],
    'veggie_bowl' => [
        'youtubeId' => 'ZuD-kDgHrfA',
        'title' => 'Flavorful Veggie Rice Bowl',
        'channel' => 'Food with Chetna',
        'thumb' => 'https://i.ytimg.com/vi/ZuD-kDgHrfA/maxresdefault.jpg',
    ],
    'garlic_pilaf' => [
        'youtubeId' => 'aQ8PznwhQK4',
        'title' => 'Garlic Herb Rice Pilaf',
        'channel' => 'Body and Soul',
        'thumb' => 'https://i.ytimg.com/vi/aQ8PznwhQK4/maxresdefault.jpg',
    ],
    'champorado' => [
        'youtubeId' => '7jXv9YZ8pPA',
        'title' => 'Classic Tablea Champorado',
        'channel' => 'Panlasang Pinoy',
        'thumb' => 'https://i.ytimg.com/vi/7jXv9YZ8pPA/hqdefault.jpg',
    ],
];

foreach ($DISHES as $dKey => $dVal) {
    $dishPoster = $MEDIA_FILES['dish-' . $dKey] ?? asset_url('assets/img/dishes/' . $dKey . '.jpg');
    $ytMeta = $RECIPE_YOUTUBE_MAP[$dKey] ?? ['youtubeId' => '', 'title' => $dVal['name'], 'channel' => 'YouTube', 'thumb' => ''];
    $ytId = (string) ($ytMeta['youtubeId'] ?? '');
    $ytThumb = (string) ($ytMeta['thumb'] ?? '');
    if ($ytThumb === '' && $ytId !== '') {
        $ytThumb = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
    }
    $DISHES[$dKey]['photo'] = $dishPoster;
    $DISHES[$dKey]['recipeVideo'] = [
        'type' => $ytId !== '' ? 'youtube' : 'video',
        'youtubeId' => $ytId,
        'title' => $ytMeta['title'],
        'channel' => $ytMeta['channel'],
        'watchUrl' => $ytId !== ''
            ? ('https://www.youtube.com/watch?v=' . $ytId)
            : ('https://www.youtube.com/results?search_query=' . rawurlencode($dVal['name'] . ' Filipino recipe tutorial')),
        'src' => asset_url('media/journey-clips/stage-7.mp4'),
        'poster' => $ytThumb !== '' ? $ytThumb : $dishPoster,
        'fallbackPoster' => $ytId !== ''
            ? ('https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg')
            : $dishPoster,
        'localPoster' => $dishPoster,
    ];
}
unset($dVal);

$STAGE_CLIPS = [
    0 => ['url' => asset_url('media/journey-clips/stage-0.mp4'), 'poster' => asset_url('media/journey-posters/stage-0.webp'), 'duration' => 9.85],
    1 => ['url' => asset_url('media/journey-clips/stage-1.mp4'), 'poster' => asset_url('media/journey-posters/stage-1.webp'), 'duration' => 9.8],
    2 => ['url' => asset_url('media/journey-clips/stage-2.mp4'), 'poster' => asset_url('media/journey-posters/stage-2.webp'), 'duration' => 9.8],
    3 => ['url' => asset_url('media/journey-clips/stage-3.mp4'), 'poster' => asset_url('media/journey-posters/stage-3.webp'), 'duration' => 9.8],
    4 => ['url' => asset_url('media/journey-clips/stage-4.mp4'), 'poster' => asset_url('media/journey-posters/stage-4.webp'), 'duration' => 9.05],
    5 => ['url' => asset_url('media/journey-clips/stage-5.mp4'), 'poster' => asset_url('media/journey-posters/stage-5.webp'), 'duration' => 9.97],
    6 => ['url' => asset_url('media/journey-clips/stage-6.mp4'), 'poster' => asset_url('media/journey-posters/stage-6.webp'), 'duration' => 9.05],
    7 => ['url' => asset_url('media/journey-clips/stage-7.mp4'), 'poster' => asset_url('media/journey-posters/stage-7.webp'), 'duration' => 9.92],
];

function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function str_len_safe(string $str): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($str, 'UTF-8');
    }
    $count = @preg_match_all('/./u', $str);
    return is_int($count) ? $count : strlen($str);
}

function str_cut_safe(string $str, int $max): string
{
    if ($max <= 0) {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($str, 0, $max, 'UTF-8');
    }
    if (preg_match('/^(.{0,' . $max . '})/u', $str, $m)) {
        return $m[1];
    }
    return substr($str, 0, $max);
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
    $normalized = in_array($sizeKg, ALLOWED_SACK_SIZES, true) ? $sizeKg : DEFAULT_SACK_SIZE;
    $raw = $basePricePerKg * $normalized;
    if ($normalized === 50) {
        return (int) round($raw * 0.90);
    }
    return (int) round($raw);
}

function format_peso(int|float $amount): string
{
    $rounded = round((float) $amount, 2);
    $hasDecimals = abs($rounded - floor($rounded)) > 0.001;
    return '₱' . number_format($rounded, $hasDecimals ? 2 : 0);
}

function format_per_kg_rate(int $basePricePerKg, int $sizeKg): string
{
    $normalized = in_array($sizeKg, ALLOWED_SACK_SIZES, true) ? $sizeKg : DEFAULT_SACK_SIZE;
    $total = compute_sack_price($basePricePerKg, $normalized);
    $rate = $total / $normalized;
    return format_peso($rate) . '/kg';
}

function get_cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    // Strictly enforce only 25 kg and 50 kg sacks in session cart
    $filtered = array_values(array_filter(
        $_SESSION['cart'],
        static fn($item): bool => is_array($item) && in_array((int) ($item['sizeKg'] ?? 0), ALLOWED_SACK_SIZES, true)
    ));
    if (count($filtered) !== count($_SESSION['cart'])) {
        $_SESSION['cart'] = $filtered;
    }
    return $_SESSION['cart'];
}

function get_cart_summary(): array
{
    $cart = get_cart();
    $invMap = get_inventory_map();
    $count = 0;
    $totalKg = 0;
    $subtotal = 0;
    $enriched = [];

    foreach ($cart as $index => $item) {
        $prod = get_product_by_id((string) ($item['productId'] ?? 'super_sinandomeng'));
        $sizeKg = (int) ($item['sizeKg'] ?? DEFAULT_SACK_SIZE);
        if (!in_array($sizeKg, ALLOWED_SACK_SIZES, true)) {
            continue;
        }
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $unitPrice = compute_sack_price((int) $prod['basePricePerKg'], $sizeKg);
        $lineTotal = $unitPrice * $qty;
        $availableStock = (int) ($invMap[$prod['id']] ?? 0);

        $count += $qty;
        $totalKg += ($qty * $sizeKg);
        $subtotal += $lineTotal;
        $enriched[] = [
            'index' => $index,
            'productId' => $prod['id'],
            'productName' => $prod['name'],
            'sizeKg' => $sizeKg,
            'qty' => $qty,
            'unitPrice' => $unitPrice,
            'lineTotal' => $lineTotal,
            'availableStock' => $availableStock,
        ];
    }

    return [
        'items' => $enriched,
        'count' => $count,
        'totalKg' => $totalKg,
        'subtotal' => $subtotal,
    ];
}
