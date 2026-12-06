<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/store.php';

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

const CHAT_PERSONA_VERSION = 'butil-v6';

if (($_SESSION['chat_persona_version'] ?? '') !== CHAT_PERSONA_VERSION) {
    unset(
        $_SESSION['chat_interaction_id'],
        $_SESSION['chat_history'],
        $_SESSION['gemini_search_blocked_until'],
        $_SESSION['ai_cooldowns']
    );
    $_SESSION['chat_persona_version'] = CHAT_PERSONA_VERSION;
}

if (($payload['action'] ?? '') === 'reset') {
    unset(
        $_SESSION['chat_interaction_id'],
        $_SESSION['chat_history'],
        $_SESSION['gemini_search_blocked_until']
    );
    echo json_encode(['ok' => true]);
    exit;
}

$message = trim((string) ($payload['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter a message.']);
    exit;
}

if (str_len_safe($message) > 500) {
    $message = str_cut_safe($message, 500);
}

// Light per-session rate limiting (30 messages per 60 seconds)
$now = time();
$timestamps = isset($_SESSION['chat_rate']) && is_array($_SESSION['chat_rate']) ? $_SESSION['chat_rate'] : [];
$timestamps = array_values(array_filter($timestamps, static fn($t): bool => ($now - (int) $t) < 60));
if (count($timestamps) >= 30) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Please wait a moment before sending another question.']);
    exit;
}
$timestamps[] = $now;
$_SESSION['chat_rate'] = $timestamps;

function load_env_secret(string $key): string
{
    $sanitize = static function (string $raw): string {
        $v = trim($raw, " \t\n\r\0\x0B\"'");
        if (stripos($v, 'Bearer ') === 0) {
            $v = trim(substr($v, 7), " \t\n\r\0\x0B\"'");
        }
        return $v;
    };

    $candidates = [
        getenv($key),
        $_ENV[$key] ?? false,
        $_SERVER[$key] ?? false,
        $_SERVER['REDIRECT_' . $key] ?? false,
    ];
    foreach ($candidates as $val) {
        if (is_string($val)) {
            $clean = $sanitize($val);
            if ($clean !== '') {
                return $clean;
            }
        }
    }

    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (is_file($envFile)) {
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                if (trim($k) === $key) {
                    return $sanitize($v);
                }
            }
        }
    }

    $phpConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ai-config.php';
    if (is_file($phpConfig)) {
        $cfg = @include $phpConfig;
        if (is_array($cfg) && !empty($cfg[$key]) && is_string($cfg[$key])) {
            return $sanitize($cfg[$key]);
        }
    }

    return '';
}

function fmt_peso(int $amount): string
{
    return '₱' . number_format($amount);
}

function is_provider_on_cooldown(string $provider): bool
{
    $cooldowns = isset($_SESSION['ai_cooldowns']) && is_array($_SESSION['ai_cooldowns']) ? $_SESSION['ai_cooldowns'] : [];
    return time() < (int) ($cooldowns[$provider] ?? 0);
}

function set_provider_cooldown(string $provider, int $seconds = 300): void
{
    if (!isset($_SESSION['ai_cooldowns']) || !is_array($_SESSION['ai_cooldowns'])) {
        $_SESSION['ai_cooldowns'] = [];
    }
    $_SESSION['ai_cooldowns'][$provider] = time() + $seconds;
}

function extract_youtube_id(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (preg_match('#(?:youtube\.com/(?:watch\?(?:[^&]*&)*v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $url, $m)) {
        return $m[1];
    }
    return null;
}

function get_verified_video_library(array $dishes): array
{
    $videos = [];

    // 1. All 6 signature Rice Kitchen dishes from includes/config.php
    foreach ($dishes as $dKey => $dVal) {
        $rv = $dVal['recipeVideo'] ?? [];
        $ytId = trim((string) ($rv['youtubeId'] ?? ''));
        if ($ytId === '') {
            continue;
        }
        $videos[$dKey] = [
            'youtubeId' => $ytId,
            'title' => (string) ($rv['title'] ?? ($dVal['name'] . ' Recipe')),
            'channel' => (string) ($rv['channel'] ?? 'YouTube'),
            'thumb' => 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg',
            'fallbackThumb' => (string) ($rv['localPoster'] ?? $dVal['photo'] ?? ''),
            'watchUrl' => 'https://www.youtube.com/watch?v=' . $ytId,
            'productId' => (string) ($dVal['productId'] ?? 'super_sinandomeng'),
        ];
    }

    // 2. Additional oEmbed-verified embeddable YouTube cooking tutorials
    $curated = [
        'yang_chow' => [
            'youtubeId' => 'lyywU8dou3E',
            'title' => 'Yang Chow Fried Rice',
            'channel' => 'Panlasang Pinoy',
            'fallbackThumb' => asset_url('assets/img/dishes/sinangag.jpg'),
            'productId' => 'super_sinandomeng',
        ],
        'java_rice' => [
            'youtubeId' => 'gkvtjdoUuFk',
            'title' => 'Java Rice (Yellow Garlic Fried Rice)',
            'channel' => 'Pinoy Flavor',
            'fallbackThumb' => asset_url('assets/img/dishes/garlic_pilaf.jpg'),
            'productId' => 'trishia_premium',
        ],
        'kimchi_fried_rice' => [
            'youtubeId' => 'KolYV8I-Qow',
            'title' => 'Kimchi Fried Rice Recipe',
            'channel' => "Kuya Fern's Cooking",
            'fallbackThumb' => asset_url('assets/img/dishes/sinangag.jpg'),
            'productId' => 'super_sinandomeng',
        ],
        'hainanese' => [
            'youtubeId' => 'XPA3rn1XImY',
            'title' => 'Authentic Hainanese Chicken Rice',
            'channel' => 'Adam Liaw',
            'fallbackThumb' => asset_url('assets/img/dishes/arroz_caldo.jpg'),
            'productId' => 'arroz_pandan',
        ],
        'biryani' => [
            'youtubeId' => '6XlMguO9r-M',
            'title' => 'Chicken Biryani Step-by-Step',
            'channel' => 'Andy Cooks',
            'fallbackThumb' => asset_url('assets/img/dishes/garlic_pilaf.jpg'),
            'productId' => 'trishia_premium',
        ],
        'paella' => [
            'youtubeId' => 'vNBuXsTY15E',
            'title' => 'Authentic Spanish Seafood Paella',
            'channel' => 'Spain on a Fork',
            'fallbackThumb' => asset_url('assets/img/dishes/garlic_pilaf.jpg'),
            'productId' => 'trishia_premium',
        ],
        'sushi_rice' => [
            'youtubeId' => '-gsEDlfYxeU',
            'title' => 'How To Make Sushi Rice',
            'channel' => 'Just One Cookbook',
            'fallbackThumb' => asset_url('assets/img/dishes/cooked_rice_macro.jpg'),
            'productId' => 'jasmine_denorado',
        ],
        'adobo' => [
            'youtubeId' => 'vWt4rR4s6Io',
            'title' => 'Easy Chicken Adobo',
            'channel' => 'Panlasang Pinoy',
            'fallbackThumb' => asset_url('assets/img/dishes/veggie_bowl.jpg'),
            'productId' => 'alliah_jade',
        ],
        'tapsilog' => [
            'youtubeId' => 'E2uATy7iKkg',
            'title' => 'Tapsilog (Beef Tapa, Sinangag & Egg)',
            'channel' => 'Panlasang Pinoy',
            'fallbackThumb' => asset_url('assets/img/dishes/sinangag.jpg'),
            'productId' => 'super_sinandomeng',
        ],
        'congee' => [
            'youtubeId' => 'zXotgrBldbk',
            'title' => 'Silky, Savory Chinese Rice Porridge (Congee)',
            'channel' => "America's Test Kitchen",
            'fallbackThumb' => asset_url('assets/img/dishes/arroz_caldo.jpg'),
            'productId' => 'arroz_pandan',
        ],
        'risotto' => [
            'youtubeId' => 'epdEPRy_BxQ',
            'title' => 'Creamy Mushroom Risotto at Home',
            'channel' => 'Easy Yummy',
            'fallbackThumb' => asset_url('assets/img/dishes/cooked_rice_macro.jpg'),
            'productId' => 'jasmine_denorado',
        ],
        'stovetop_rice' => [
            'youtubeId' => 'KnBD57yN2Ow',
            'title' => 'How to Cook Rice Perfectly (Stovetop Method)',
            'channel' => 'Adam Liaw',
            'fallbackThumb' => asset_url('assets/img/dishes/cooked_rice_macro.jpg'),
            'productId' => 'super_sinandomeng',
        ],
    ];

    foreach ($curated as $key => $v) {
        $ytId = $v['youtubeId'];
        $videos[$key] = [
            'youtubeId' => $ytId,
            'title' => $v['title'],
            'channel' => $v['channel'],
            'thumb' => 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg',
            'fallbackThumb' => $v['fallbackThumb'],
            'watchUrl' => 'https://www.youtube.com/watch?v=' . $ytId,
            'productId' => $v['productId'],
        ];
    }

    return $videos;
}

/**
 * Rich culinary dish pairing brain (28+ Filipino, Asian & international dishes).
 * Checked BEFORE generic variety-comparison fallbacks so specific questions
 * like "which rice fits for yang chow fried rice" always get a tailored culinary answer.
 */
function get_culinary_dish_profiles(): array
{
    return [
        [
            'key' => 'yang_chow',
            'name' => 'Yang Chow Fried Rice',
            'aliases' => ['yang chow fried rice', 'yangchow fried rice', 'yeung chow fried rice', 'yang chow', 'yangchow', 'yeung chow', 'young chow'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'trishia_premium',
            'ratio' => '1 : 1.15 (firm)',
            'pairingReply' => 'For Yang Chow fried rice, Trishia Super Sinandomeng is the best match (with Trishia Premium Rice as a close second). Cook it slightly firm at a 1 : 1.15 water ratio and chill it overnight so every grain stays separate and bouncy when tossed over high heat with eggs, shrimp, char siu, and green peas.',
            'recipeReply' => 'Cook Trishia Super Sinandomeng slightly firm (1 : 1.15 water) and chill overnight. Scramble eggs first and set aside, sauté garlic, diced char siu, shrimp, and peas, then stir-fry the cold rice on high heat before tossing everything together with light soy sauce, white pepper, sesame oil, and scallions.',
            'videoKey' => 'yang_chow',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'kimchi_fried_rice',
            'name' => 'Kimchi Fried Rice',
            'aliases' => ['kimchi fried rice', 'kimchi rice', 'bokkeumbap'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 1.15 (firm)',
            'pairingReply' => 'Trishia Super Sinandomeng works best for kimchi fried rice because its firm, distinct grains absorb spicy kimchi juice and gochujang without turning mushy. Prefer a slightly chewier Korean-style bite? Try Jasmine Denorado chilled overnight.',
            'recipeReply' => 'Use chilled day-old Trishia Super Sinandomeng. Sauté chopped sour kimchi and pork or spam with a spoon of gochujang, add the cold rice and a splash of kimchi juice, stir-fry until lightly toasted, and finish with sesame oil, nori, and a sunny-side-up egg.',
            'videoKey' => 'kimchi_fried_rice',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'java_rice',
            'name' => 'Java Rice',
            'aliases' => ['java rice', 'yellow fried rice', 'achuete rice', 'annatto rice'],
            'productId' => 'trishia_premium',
            'altProductId' => 'super_sinandomeng',
            'ratio' => '1 : 1.2 (firm)',
            'pairingReply' => 'Trishia Premium Rice is ideal for Java rice—its uniform, bright whole kernels coat evenly in golden annatto (achuete) oil, garlic, and turmeric without clumping, making a restaurant-style side for grilled pork or chicken BBQ.',
            'recipeReply' => 'Cook Trishia Premium Rice slightly firm (1 : 1.2 water) and cool completely. Infuse oil with achuete seeds (strain seeds out), sauté garlic and onion with a touch of paprika or turmeric and banana ketchup, then toss the rice on medium-high heat until bright golden.',
            'videoKey' => 'java_rice',
            'dishImageKey' => 'dish-garlic_pilaf',
        ],
        [
            'key' => 'sinangag',
            'name' => 'Sinangag (Garlic Fried Rice)',
            'aliases' => ['sinangag', 'garlic fried rice', 'garlic rice'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'alliah_jade',
            'ratio' => '1 : 1.15–1.25',
            'pairingReply' => 'Trishia Super Sinandomeng is our signature match for sinangag. Chilling cooked grains overnight firms up the surface starch so they separate cleanly in toasted garlic oil and stay fragrant, never gummy.',
            'recipeReply' => 'Fluff chilled day-old Trishia Super Sinandomeng with a pinch of rock salt. Fry crushed garlic gently in oil until golden, reserve half for garnish, then toss the rice briskly in the garlic oil for 3–5 minutes until steaming and lightly toasted.',
            'videoKey' => 'sinangag',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'tapsilog',
            'name' => 'Silog Meals (Tapsilog, Bangsilog, Tosilog)',
            'aliases' => ['tapsilog', 'bangsilog', 'tosilog', 'longsilog', 'hotsilog', 'spamsilog', 'silog', 'beef tapa'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'alliah_jade',
            'ratio' => '1 : 1.25',
            'pairingReply' => 'Trishia Super Sinandomeng is the classic silog rice—light, fluffy, and separate for garlicky sinangag alongside savory tapa, bangus, tocino, or longganisa and a crispy fried egg.',
            'recipeReply' => 'Pair cured beef tapa (pan-seared until caramelized) with a sunny-side-up egg and sinangag made from day-old Trishia Super Sinandomeng tossed in golden garlic oil.',
            'videoKey' => 'tapsilog',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'fried_rice_generic',
            'name' => 'Fried Rice',
            'generic' => true,
            'aliases' => ['fried rice', 'shrimp fried rice', 'egg fried rice', 'bagoong rice', 'bagoong fried rice', 'crab fried rice', 'tinapa fried rice', 'chaufa'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'trishia_premium',
            'ratio' => '1 : 1.15 (firm)',
            'pairingReply' => 'For any fried rice, go with Trishia Super Sinandomeng (or Trishia Premium Rice for banquet platters). Cook with slightly less water (1 : 1.15) and chill uncovered or refrigerated overnight so the dry exterior sears cleanly in a hot wok without clumping.',
            'recipeReply' => 'Use chilled day-old Trishia Super Sinandomeng cooked firm (1 : 1.15). Fry aromatics and proteins first, crank the wok to high heat, press and toss the cold rice so every kernel coats evenly in oil and seasoning, then finish with scallions.',
            'videoKey' => 'yang_chow',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'arroz_caldo',
            'name' => 'Arroz Caldo / Lugaw / Goto',
            'aliases' => ['arroz caldo', 'arrozcaldo', 'lugaw', 'goto', 'pospas', 'chicken porridge'],
            'productId' => 'arroz_pandan',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 5 to 6 (broth)',
            'pairingReply' => 'Trishia Arroz Pandan is our best pick for arroz caldo, lugaw, and goto. Its fragrant long grain releases silky starch into ginger-garlic chicken broth while keeping a tender bite instead of turning pasty.',
            'recipeReply' => 'Give Trishia Arroz Pandan just 1 quick rinse to keep its thickening starch. Sauté ginger, garlic, onion, chicken, and raw rice briefly, then simmer in 5–6 cups chicken stock per cup of rice with kasubha and patis until velvety.',
            'videoKey' => 'arroz_caldo',
            'dishImageKey' => 'dish-arroz_caldo',
        ],
        [
            'key' => 'congee',
            'name' => 'Chinese Congee (Rice Porridge)',
            'aliases' => ['congee', 'jook', 'rice porridge', 'porridge', 'xifan'],
            'productId' => 'arroz_pandan',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 7 to 8 (broth)',
            'pairingReply' => 'Trishia Arroz Pandan or Jasmine Denorado makes silky, aromatic Chinese congee. Jasmine Denorado breaks down extra creamy and mildly sweet, while Arroz Pandan adds a light fragrant lift to ginger-chicken or century-egg congee.',
            'recipeReply' => 'Rinse 1 cup Jasmine Denorado or Arroz Pandan once (freezing the drained grains 30 mins helps them blossom faster), then simmer gently in 7–8 cups broth or water with ginger for 35–45 minutes, stirring occasionally until silky.',
            'videoKey' => 'congee',
            'dishImageKey' => 'dish-arroz_caldo',
        ],
        [
            'key' => 'champorado',
            'name' => 'Champorado',
            'aliases' => ['champorado', 'tsamporado', 'chocolate porridge', 'tablea porridge'],
            'productId' => 'jasmine_denorado',
            'altProductId' => 'buko_pandan',
            'ratio' => '1 : 4.5 to 5 (water)',
            'pairingReply' => 'Jasmine Denorado is our top match for champorado—its plump, mildly sweet kernels simmer down into a velvety, comforting cocoa porridge that balances dark tablea and salty tuyo.',
            'recipeReply' => 'Swish Jasmine Denorado once (keep the creamy starch), simmer 1 cup rice in 4.5–5 cups water until soft, melt in 4–5 pieces roasted tablea cacao and muscovado sugar with a pinch of salt, then finish with evaporated or coconut milk.',
            'videoKey' => 'champorado',
            'dishImageKey' => 'dish-champorado',
        ],
        [
            'key' => 'biko',
            'name' => 'Biko',
            'aliases' => ['biko', 'sinukmani', 'latik'],
            'productId' => 'buko_pandan',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 1.2',
            'pairingReply' => 'Trishia Buko Pandan pairs naturally with biko—its soft, aromatic texture and subtle sweet pandan finish meld smoothly with dark brown sugar caramel, coconut cream, and toasted latik. For extra-chewy traditional kakanin, you can blend it 50/50 with glutinous malagkit.',
            'recipeReply' => 'Steam Trishia Buko Pandan at a 1 : 1.2 ratio until glossy and tender, reduce coconut milk and muscovado sugar into a thick syrup, fold in the cooked rice over low heat until cohesive, then press onto banana leaf and top with golden latik.',
            'videoKey' => 'biko',
            'dishImageKey' => 'dish-biko',
        ],
        [
            'key' => 'kakanin_coconut',
            'name' => 'Kakanin, Suman & Coconut Rice',
            'aliases' => ['kakanin', 'suman', 'sapin-sapin', 'puto', 'bibingka', 'mango sticky', 'sticky rice', 'coconut rice', 'nasi lemak'],
            'productId' => 'buko_pandan',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 1.2',
            'pairingReply' => 'Trishia Buko Pandan is our top choice for coconut-based dishes like nasi lemak, sweet coconut rice, and light kakanin because its soft pandan-scented grains absorb gata cleanly. Note: for very chewy traditional suman or mango sticky rice, pair it with or use glutinous malagkit.',
            'recipeReply' => 'Rinse Trishia Buko Pandan gently once, then simmer at a 1 : 1.2 liquid ratio (half coconut milk, half water with a pinch of salt and pandan leaf) so the grains stay tender, glossy, and aromatic.',
            'videoKey' => 'biko',
            'dishImageKey' => 'dish-biko',
        ],
        [
            'key' => 'garlic_pilaf',
            'name' => 'Garlic Herb Pilaf / Buttered Rice',
            'aliases' => ['garlic herb pilaf', 'garlic pilaf', 'rice pilaf', 'pilaf', 'buttered rice', 'butter rice', 'herb rice'],
            'productId' => 'trishia_premium',
            'altProductId' => 'super_sinandomeng',
            'ratio' => '1 : 1.3',
            'pairingReply' => 'Trishia Premium Rice is built for pilaf and buttered rice—its uniform, polished grains toast cleanly in butter or olive oil with shallots and herbs, steaming up bright and separate on platters.',
            'recipeReply' => 'Rinse Trishia Premium Rice until clear and drain dry. Toast the grains 2 minutes in butter with minced shallots, garlic, and bay leaf, pour warm stock at 1 : 1.3, simmer covered ~18 mins, rest 5 mins, and fluff with parsley.',
            'videoKey' => 'garlic_pilaf',
            'dishImageKey' => 'dish-garlic_pilaf',
        ],
        [
            'key' => 'hainanese',
            'name' => 'Hainanese Chicken Rice',
            'aliases' => ['hainanese', 'chicken rice', 'singaporean chicken rice'],
            'productId' => 'arroz_pandan',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 1.25 (chicken stock)',
            'pairingReply' => 'Trishia Arroz Pandan is an outstanding fit for Hainanese chicken rice—its natural pandan aroma and slender grains soak up garlicky chicken fat, ginger, and poaching broth while staying tender and glossy.',
            'recipeReply' => 'Sauté crushed ginger, garlic, and pandan leaves in rendered chicken fat, toast rinsed Trishia Arroz Pandan for 2 minutes, then cook in seasoned chicken poaching broth at a 1 : 1.25 ratio until fragrant.',
            'videoKey' => 'hainanese',
            'dishImageKey' => 'dish-arroz_caldo',
        ],
        [
            'key' => 'biryani',
            'name' => 'Biryani',
            'aliases' => ['biryani', 'briyani', 'pulao', 'mandi', 'kabsa'],
            'productId' => 'trishia_premium',
            'altProductId' => 'super_sinandomeng',
            'ratio' => '1 : 1.2 (or parboil 70%)',
            'pairingReply' => 'While traditional biryani uses aged basmati, our best Jhosz Rice Mill match is Trishia Premium Rice (select-grade whole long grain). Rinse until clear and use slightly less water (1 : 1.2) or parboil to 70% before dum layering so grains stay separate and fluffy.',
            'recipeReply' => 'Rinse Trishia Premium Rice well and soak 20 mins. Parboil with cardamom, cloves, and bay leaf until 70% tender, drain, then layer over spiced marinated chicken or beef with fried onions and steam tightly covered 20 mins on low heat.',
            'videoKey' => 'biryani',
            'dishImageKey' => 'dish-garlic_pilaf',
        ],
        [
            'key' => 'paella',
            'name' => 'Paella / Arroz Valenciana / Bringhe',
            'aliases' => ['paella', 'valenciana', 'bringhe', 'seafood rice'],
            'productId' => 'trishia_premium',
            'altProductId' => 'buko_pandan',
            'ratio' => '1 : 2 (wide pan stock)',
            'pairingReply' => 'For Spanish seafood paella, Trishia Premium Rice holds its kernel structure cleanly as it absorbs saffron-tomato sofrito and builds crisp socarrat at the pan base. For richer Filipino bringhe or arroz valenciana, Trishia Buko Pandan adds cozy softness and aroma.',
            'recipeReply' => 'Sauté garlic, onion, bell pepper, and grated tomato in a wide flat pan, stir in dry Trishia Premium Rice to coat, add hot saffron seafood stock (about 2 cups stock per cup rice), and simmer undisturbed until absorbed and lightly crisp underneath.',
            'videoKey' => 'paella',
            'dishImageKey' => 'dish-garlic_pilaf',
        ],
        [
            'key' => 'sushi_japanese',
            'name' => 'Sushi, Onigiri & Japanese Rice Bowls',
            'aliases' => ['sushi', 'onigiri', 'kimbap', 'gimbap', 'maki', 'katsudon', 'gyudon', 'donburi', 'omurice', 'teriyaki', 'japanese rice', 'bento'],
            'productId' => 'jasmine_denorado',
            'altProductId' => 'buko_pandan',
            'ratio' => '1 : 1.15 (sticky/cohesive)',
            'pairingReply' => 'Among our milled varieties, Jasmine Denorado is the closest match for sushi, onigiri, kimbap, and Japanese donburi bowls—its plump, mildly sweet kernels cook soft and naturally cohesive so they hold shape cleanly when seasoned with rice vinegar.',
            'recipeReply' => 'Rinse Jasmine Denorado gently until water is lightly milky, soak 15 minutes, cook at a slightly firmer 1 : 1.15 ratio, then fold warm rice gently with seasoned rice vinegar (3 tbsp vinegar, 1.5 tbsp sugar, 1 tsp salt per 2 cups dry rice) while fanning to cool.',
            'videoKey' => 'sushi_rice',
            'dishImageKey' => 'cooked-Fluffy',
        ],
        [
            'key' => 'risotto',
            'name' => 'Risotto',
            'aliases' => ['risotto'],
            'productId' => 'jasmine_denorado',
            'altProductId' => 'arroz_pandan',
            'ratio' => '1 : 3.5 (warm ladled stock)',
            'pairingReply' => 'Traditional risotto uses Arborio or Carnaroli, but if cooking from our mill catalog, Jasmine Denorado is the best substitute—skip rinsing so its plump grains release creamy starch as you ladle warm stock in gradually.',
            'recipeReply' => 'Do NOT rinse Jasmine Denorado. Toast dry grains in butter with shallots, deglaze with broth or white wine, then ladle hot stock 1/2 cup at a time while stirring until creamy and tender, finishing off heat with butter and parmesan.',
            'videoKey' => 'risotto',
            'dishImageKey' => 'cooked-Soft',
        ],
        [
            'key' => 'bibimbap_korean',
            'name' => 'Bibimbap & Korean BBQ',
            'aliases' => ['bibimbap', 'samgyupsal', 'samgyup', 'korean bbq', 'bulgogi', 'k-bbq'],
            'productId' => 'jasmine_denorado',
            'altProductId' => 'super_sinandomeng',
            'ratio' => '1 : 1.25',
            'pairingReply' => 'Jasmine Denorado is our top match for bibimbap, bulgogi, and samgyupsal—its plump, soft, slightly sticky texture clings cleanly to gochujang, sesame oil, and marinated meats, and crisps up nicely in a hot dolsot bowl.',
            'recipeReply' => 'Steam Jasmine Denorado at 1 : 1.25 until plump and tender. Serve hot topped with seasoned spinach, carrots, mushrooms, bulgogi beef, a fried egg, sesame oil, and gochujang.',
            'videoKey' => 'sushi_rice',
            'dishImageKey' => 'dish-veggie_bowl',
        ],
        [
            'key' => 'curry',
            'name' => 'Curry (Filipino, Japanese, Thai & Indian)',
            'aliases' => ['curry', 'kare', 'chicken curry', 'katsu curry', 'massaman', 'tikka masala'],
            'productId' => 'arroz_pandan',
            'altProductId' => 'buko_pandan',
            'ratio' => '1 : 1.3',
            'pairingReply' => 'Trishia Arroz Pandan (or Buko Pandan for coconut-milk curries) pairs wonderfully with chicken curry, Thai curry, and Japanese katsu curry—its fragrant long grains soak up rich spiced sauce without losing their shape.',
            'recipeReply' => 'Cook Trishia Arroz Pandan at a 1 : 1.3 ratio (single light rinse to preserve aroma), rest 5 minutes covered, and mound alongside hot curry so the fragrant grains absorb the spiced gravy.',
            'videoKey' => 'garlic_pilaf',
            'dishImageKey' => 'dish-garlic_pilaf',
        ],
        [
            'key' => 'adobo',
            'name' => 'Chicken or Pork Adobo',
            'aliases' => ['adobo', 'adobong'],
            'productId' => 'alliah_jade',
            'altProductId' => 'super_sinandomeng',
            'ratio' => '1 : 1.5 (Alliah Jade) / 1 : 1.25 (Sinandomeng)',
            'pairingReply' => 'Alliah Jade Well Milled or Trishia Super Sinandomeng is the ultimate partner for chicken or pork adobo—clean, fluffy everyday grains that soak up rich soy-vinegar-garlic sauce without feeling heavy.',
            'recipeReply' => 'Simmer chicken or pork with soy sauce, crushed garlic, bay leaves, peppercorns, and vinegar (let vinegar boil uncovered before stirring) until tender and glossy, then serve piping hot over fluffy Alliah Jade or Super Sinandomeng.',
            'videoKey' => 'adobo',
            'dishImageKey' => 'dish-veggie_bowl',
        ],
        [
            'key' => 'sinigang_sour_stews',
            'name' => 'Sinigang, Tinola & Bulalo',
            'aliases' => ['sinigang', 'tinola', 'nilaga', 'bulalo', 'paksiw', 'pesang', 'soup', 'sabaw'],
            'productId' => 'alliah_jade',
            'altProductId' => 'arroz_pandan',
            'ratio' => '1 : 1.5 (Alliah Jade)',
            'pairingReply' => 'Alliah Jade Well Milled is our everyday favorite for sabaw dishes like sinigang, tinola, and bulalo—it stays clean and fluffy even when drizzled with hot broth. Want extra fragrance? Try Trishia Arroz Pandan.',
            'recipeReply' => 'Cook Alliah Jade Well Milled at a 1 : 1.5 ratio (soak 10 minutes first for extra tenderness) so each spoonful holds up cleanly with tangy sinigang or ginger tinola broth.',
            'videoKey' => 'stovetop_rice',
            'dishImageKey' => 'dish-veggie_bowl',
        ],
        [
            'key' => 'rich_filipino_ulam',
            'name' => 'Kare-Kare, Caldereta, Sisig & Bistek',
            'generic' => true,
            'aliases' => ['kare-kare', 'kare kare', 'caldereta', 'kaldereta', 'menudo', 'mechado', 'afritada', 'sisig', 'bistek', 'humba', 'dinuguan', 'beef pares', 'pares', 'lechon', 'crispy pata', 'liempo', 'inasal', 'inihaw', 'bbq', 'barbecue', 'pinakbet', 'laing', 'bicol express', 'longganisa', 'tocino', 'tapa', 'ulam'],
            'productId' => 'super_sinandomeng',
            'altProductId' => 'jasmine_denorado',
            'ratio' => '1 : 1.25',
            'pairingReply' => 'For savory, sauce-rich Filipino ulam (like sisig, kare-kare, caldereta, inasal, or bistek), Trishia Super Sinandomeng gives a light, fluffy bite that balances rich sauces—or pick Jasmine Denorado if your family prefers softer, sweeter aromatic rice.',
            'recipeReply' => 'Steam Trishia Super Sinandomeng at a 1 : 1.25 ratio (18 mins) and rest 5 minutes covered before fluffing so the grains stay airy and soak up every drop of savory sauce.',
            'videoKey' => 'stovetop_rice',
            'dishImageKey' => 'dish-sinangag',
        ],
        [
            'key' => 'veggie_bowl',
            'name' => 'Veggie Rice Bowl / Poke / Burrito Bowl',
            'aliases' => ['veggie rice bowl', 'veggie bowl', 'vegetable bowl', 'poke bowl', 'burrito bowl', 'rice bowl', 'meal prep'],
            'productId' => 'alliah_jade',
            'altProductId' => 'trishia_premium',
            'ratio' => '1 : 1.5',
            'pairingReply' => 'Alliah Jade Well Milled is our go-to for veggie bowls, poke bowls, and weekly meal prep—affordable, clean-tasting, and evenly fluffy underneath roasted vegetables, tofu, or sesame-soy glazes.',
            'recipeReply' => 'Soak Alliah Jade Well Milled for 10 minutes, steam at a 1 : 1.5 ratio for 20 minutes, fluff gently, and top with charred broccoli, carrots, mushrooms, and a light sesame-soy dressing.',
            'videoKey' => 'veggie_bowl',
            'dishImageKey' => 'dish-veggie_bowl',
        ],
    ];
}

function find_matching_dish_profile(string $text): ?array
{
    $lower = strtolower($text);
    $profiles = get_culinary_dish_profiles();
    $bestMatch = null;
    $bestScore = 0;

    foreach ($profiles as $profile) {
        $isGeneric = !empty($profile['generic']);
        foreach ($profile['aliases'] as $alias) {
            if (preg_match('/\b' . preg_quote($alias, '/') . '\b/i', $lower)) {
                // Specific named dishes always outrank broad catch-all groups like "fried rice" or "ulam"
                $score = strlen($alias) + ($isGeneric ? 0 : 100);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestMatch = $profile;
                }
            }
        }
    }
    return $bestMatch;
}

function find_recent_dish_from_history(array $history): ?array
{
    foreach (array_reverse($history) as $turn) {
        $text = (string) ($turn['text'] ?? '');
        if ($text === '') {
            continue;
        }
        $match = find_matching_dish_profile($text);
        if ($match !== null) {
            return $match;
        }
    }
    return null;
}

function build_product_embed(array $product, array $ratios, array $invMap, array $mediaFiles): array
{
    $id = (string) $product['id'];
    $p25 = compute_sack_price((int) $product['basePricePerKg'], 25);
    $p50 = compute_sack_price((int) $product['basePricePerKg'], 50);
    $stock = (int) ($invMap[$id] ?? 0);
    $r = $ratios[$id] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
    $sackImg = (string) ($product['sackPhoto'] ?? ($mediaFiles['sack-' . $id] ?? ''));
    $grainImg = (string) ($mediaFiles['grains-' . $id] ?? ($product['raw_grain_photo'] ?? ''));

    return [
        'type' => 'product',
        'id' => $id,
        'name' => (string) $product['name'],
        'image' => $sackImg !== '' ? $sackImg : $grainImg,
        'grainImage' => $grainImg,
        'bestFor' => (string) ($product['bestFor'] ?? ''),
        'price25' => fmt_peso($p25),
        'price50' => fmt_peso($p50),
        'ratio' => '1 : ' . (string) $r['ratio'],
        'cookMinutes' => (int) $r['cookMinutes'],
        'stock' => $stock,
        'stockState' => $stock === 0 ? 'out' : ($stock < 20 ? 'low' : 'in'),
        'href' => 'product.php?id=' . rawurlencode($id),
    ];
}

function build_youtube_embed(array $video, string $caption = ''): array
{
    return [
        'type' => 'youtube',
        'youtubeId' => (string) $video['youtubeId'],
        'title' => (string) $video['title'],
        'channel' => (string) ($video['channel'] ?? 'YouTube'),
        'thumb' => (string) ($video['thumb'] ?? ('https://i.ytimg.com/vi/' . $video['youtubeId'] . '/hqdefault.jpg')),
        'fallbackThumb' => (string) ($video['fallbackThumb'] ?? ''),
        'watchUrl' => (string) ($video['watchUrl'] ?? ('https://www.youtube.com/watch?v=' . $video['youtubeId'])),
        'caption' => $caption,
    ];
}

function build_catalog_context(array $products, array $ratios, array $dishes, array $stages, array $store, bool $searchEnabled = true): string
{
    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    $lines = [];
    $lines[] = 'You are Butil, the friendly rice & culinary guide of ' . SITE_NAME . ' (San Juan, Balagtas, Bulacan).';
    $lines[] = 'SCOPE & OFF-TOPIC DECLINE: Help with ALL rice, grain, and cooking questions—including which rice fits any Filipino, Asian, or world dish (e.g., Yang Chow fried rice, sushi, paella, biryani, risotto, adobo, sinigang, kakanin, congee), recipes, water ratios, stovetop kaldero, rice cookers, rinsing, soaking, fixing mushy/hard/burnt rice, nutrition/calories, storage, bukbok prevention, leftovers, new-harvest vs aged rice, and Jhosz Rice Mill (prices, 25/50 kg sacks, stock, milling, Bulacan location). Only if the visitor asks about topics clearly unrelated to rice, food, cooking, or Jhosz Rice Mill (such as coding, math homework, politics, sports, movies, crypto, general trivia, or medical/legal advice), politely decline in 1 sentence: "Sorry, I can only help with Jhosz Rice Mill, rice varieties, cooking tips, and recipes. Try asking about sack prices, water ratios, or dish ideas!"';
    $lines[] = 'STYLE & SPECIFICITY: Be warm, specific, and practical. Directly answer the EXACT dish or question asked—never give a generic catalog summary when the user asked about a specific dish or cooking problem! Never use emojis or markdown asterisks (**). Reply in English, or Taglish/Tagalog if they write in Tagalog. Keep text speech-friendly because users can click Listen to hear your reply aloud.';
    $lines[] = 'LENGTH LIMITS BY QUESTION TYPE:';
    $lines[] = '- Greetings ("hi", "hello", "kumusta"): 1 short sentence, max 14 words.';
    $lines[] = '- Direct facts (price / "hm", stock, water ratio, address): 1–2 crisp sentences, max 35 words. Format prices as ₱1,450 / ₱2,610.';
    $lines[] = '- Specific dish pairings, recipes, cooking troubleshooting, or general rice Q&A: 2–4 concise, genuinely helpful sentences (max 75 words) naming the best matching Jhosz Rice Mill variety, water/texture tip, and culinary reasoning.';
    $lines[] = 'Inline media note: Relevant product cards, photos, and playable YouTube recipe embeds are automatically rendered below your reply—never say you cannot show videos or images, and never invent fake URLs.';
    if ($searchEnabled) {
        $lines[] = 'Live web & YouTube search: Google Search grounding is enabled when needed. Rely on grounded links returned and never fabricate URLs.';
    }
    $lines[] = 'Catalog rules: Use only verified facts below. Strictly 25 kg (standard) and 50 kg (full cavan, 10% off) sacks ONLY—no 1/5/10 kg packs. 1 US cup = ' . CUP_ML . ' ml (1 Filipino takal = 180 ml). Never invent phone numbers or delivery fees.';
    $lines[] = '';
    $lines[] = 'LIVE CATALOG & STOCK:';

    foreach ($products as $p) {
        $id = $p['id'];
        $r = $ratios[$id] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        $stock = $invMap[$id] ?? 0;

        $lines[] = sprintf(
            '- %s (id: %s): %s | Best for: %s | 25kg %s, 50kg %s (10%% off) | Ratio 1:%s, %d mins | Stock: %d sacks | Tip: %s',
            $p['name'],
            $id,
            $p['description'],
            $p['bestFor'],
            fmt_peso($p25),
            fmt_peso($p50),
            (string) $r['ratio'],
            (int) $r['cookMinutes'],
            $stock,
            $p['tip']
        );
    }

    $lines[] = '';
    $lines[] = 'TEXTURES: Fluffy (+0), Soft (+0.15/cup), Firm/Sticky (-0.10/cup).';
    $lines[] = 'PAIRED DISHES:';
    foreach ($dishes as $d) {
        $lines[] = '- ' . $d['name'] . ' (' . $d['varietyName'] . '): ' . $d['why'];
    }

    $stageNames = array_map(static fn(array $s): string => $s['title'], $stages);
    $lines[] = 'MILLING (8 stages): ' . implode(' -> ', $stageNames) . '.';

    return implode("\n", $lines);
}

function http_post_json(string $url, array $body, array $headers, int $timeoutSec = 14): array
{
    $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($jsonBody === false) {
        return ['status' => 0, 'body' => ''];
    }

    $hasUserAgent = false;
    $hasAccept = false;
    foreach ($headers as $hLine) {
        if (stripos($hLine, 'User-Agent:') === 0) {
            $hasUserAgent = true;
        } elseif (stripos($hLine, 'Accept:') === 0) {
            $hasAccept = true;
        }
    }
    if (!$hasUserAgent) {
        $headers[] = 'User-Agent: JhoszRiceMill-Butil/1.0';
    }
    if (!$hasAccept) {
        $headers[] = 'Accept: application/json';
    }

    $responseRaw = false;
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeoutSec,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_USERAGENT => 'JhoszRiceMill-Butil/1.0',
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $responseRaw = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'protocol_version' => 1.1,
                'header' => implode("\r\n", $headers) . "\r\nConnection: close\r\n",
                'content' => $jsonBody,
                'timeout' => $timeoutSec,
                'ignore_errors' => true,
            ],
        ]);
        $responseRaw = @file_get_contents($url, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
    }

    return [
        'status' => $statusCode,
        'body' => is_string($responseRaw) ? $responseRaw : '',
    ];
}

function http_get_json(string $url, int $timeoutSec = 6, array $headers = []): array
{
    $headers[] = 'User-Agent: JhoszRiceMill-Butil/1.0';
    $headers[] = 'Accept: application/json';
    $responseRaw = false;
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeoutSec,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_USERAGENT => 'JhoszRiceMill-Butil/1.0',
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $responseRaw = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'protocol_version' => 1.1,
                'header' => implode("\r\n", $headers) . "\r\nConnection: close\r\n",
                'timeout' => $timeoutSec,
                'ignore_errors' => true,
            ],
        ]);
        $responseRaw = @file_get_contents($url, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
    }

    return [
        'status' => $statusCode,
        'body' => is_string($responseRaw) ? $responseRaw : '',
    ];
}

/**
 * Dynamically query /models on an OpenAI-compatible provider (e.g. Groq) to find
 * an active chat model ID for the user's account when hardcoded defaults return 404.
 */
function discover_groq_chat_models(string $apiKey): array
{
    if ($apiKey === '') {
        return [];
    }
    $res = http_get_json('https://api.groq.com/openai/v1/models', 6, [
        'Authorization: Bearer ' . $apiKey,
    ]);
    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        return [];
    }
    $decoded = json_decode($res['body'], true);
    $items = $decoded['data'] ?? [];
    if (!is_array($items)) {
        return [];
    }

    $skipPattern = '/whisper|tts|playai|orpheus|guard|safeguard|embed|moderation|audio|speech|vision-preview/i';
    $scored = [];
    foreach ($items as $item) {
        if (!is_array($item) || empty($item['id']) || !is_string($item['id'])) {
            continue;
        }
        if (isset($item['active']) && $item['active'] === false) {
            continue;
        }
        $id = trim($item['id']);
        if ($id === '' || preg_match($skipPattern, $id)) {
            continue;
        }
        // Rank fast general chat models highest
        $score = 10;
        if (preg_match('/gpt-oss-20b/i', $id)) {
            $score = 100;
        } elseif (preg_match('/llama-3\.3-70b/i', $id)) {
            $score = 95;
        } elseif (preg_match('/llama-3\.1-8b/i', $id)) {
            $score = 90;
        } elseif (preg_match('/qwen/i', $id)) {
            $score = 85;
        } elseif (preg_match('/gpt-oss-120b/i', $id)) {
            $score = 80;
        } elseif (preg_match('/llama|gemma|mixtral|kimi|deepseek/i', $id)) {
            $score = 70;
        }
        $scored[] = ['id' => $id, 'score' => $score];
    }

    usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
    return array_slice(array_column($scored, 'id'), 0, 4);
}

/**
 * OpenAI-compatible Chat Completions caller (supports Groq, Cerebras, OpenRouter, Mistral, Ollama, custom).
 */
function call_openai_compat_chat(
    string $endpoint,
    string $apiKey,
    string $model,
    string $systemInstruction,
    array $history,
    string $message,
    array $extraHeaders = [],
    int $timeoutSec = 12
): array {
    $messages = [
        ['role' => 'system', 'content' => $systemInstruction],
    ];
    foreach (array_slice($history, -8) as $turn) {
        if (!isset($turn['role'], $turn['text'])) {
            continue;
        }
        $messages[] = [
            'role' => $turn['role'] === 'model' ? 'assistant' : 'user',
            'content' => (string) $turn['text'],
        ];
    }
    $messages[] = ['role' => 'user', 'content' => $message];

    $headers = array_merge(['Content-Type: application/json'], $extraHeaders);
    if ($apiKey !== '') {
        $headers[] = 'Authorization: Bearer ' . $apiKey;
    }

    $body = [
        'model' => $model,
        'messages' => $messages,
        'max_tokens' => 900,
        'temperature' => 0.65,
    ];

    $res = http_post_json($endpoint, $body, $headers, $timeoutSec);
    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        $errCode = '';
        if ($res['body'] !== '') {
            $errJson = json_decode($res['body'], true);
            if (is_array($errJson)) {
                $rawCode = $errJson['error']['code'] ?? $errJson['error']['type'] ?? '';
                if (is_string($rawCode) && $rawCode !== '') {
                    $errCode = preg_replace('/[^a-zA-Z0-9_\-]/', '', $rawCode);
                }
            }
        }
        return ['ok' => false, 'status' => $res['status'], 'errCode' => $errCode];
    }

    $decoded = json_decode($res['body'], true);
    $content = $decoded['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') {
        return ['ok' => false, 'status' => $res['status']];
    }

    // Strip any <think>...</think> reasoning tags emitted by reasoning-capable open models
    $cleaned = (string) preg_replace('#<think>.*?</think>#is', '', $content);
    $cleaned = trim($cleaned);
    if ($cleaned === '') {
        return ['ok' => false, 'status' => $res['status']];
    }

    return [
        'ok' => true,
        'status' => $res['status'],
        'text' => $cleaned,
        'sources' => [],
    ];
}

function normalize_web_sources(array $rawSources, bool $preferYouTube = false): array
{
    $seen = [];
    $clean = [];
    foreach ($rawSources as $src) {
        $url = trim((string) ($src['href'] ?? ''));
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            continue;
        }
        if (isset($seen[$url])) {
            continue;
        }
        $seen[$url] = true;

        $title = trim((string) ($src['label'] ?? ''));
        $isYouTube = (bool) preg_match('#youtube\.com|youtu\.be#i', $url)
            || (bool) preg_match('/youtube/i', $title);
        if ($title === '') {
            $host = parse_url($url, PHP_URL_HOST) ?: 'Source';
            $title = preg_replace('/^www\./i', '', (string) $host);
        }
        if (str_len_safe($title) > 46) {
            $title = rtrim(str_cut_safe($title, 43)) . '...';
        }

        $clean[] = [
            'label' => $title,
            'href' => $url,
            'external' => true,
            'isYouTube' => $isYouTube,
        ];
    }

    if ($preferYouTube && count($clean) > 1) {
        usort($clean, static fn(array $a, array $b): int => ((int) $b['isYouTube']) <=> ((int) $a['isYouTube']));
    }

    return array_slice($clean, 0, 3);
}

function extract_dish_topic(string $message, array $history): string
{
    $cleaned = ' ' . strtolower($message) . ' ';

    $phrases = [
        'sounds nice', 'sounds good', 'sounds great', 'sounds delicious', 'sounds yummy',
        'looks good', 'looks great', 'can you', 'could you', 'would you', 'will you',
        'do you have', 'is there', 'are there', 'i would like', 'i want to', 'i want',
        'i can', 'can i', 'where can i', 'how do i', 'how to', 'provide me', 'give me',
        'send me', 'share me', 'show me', 'find me', 'get me', 'recommend me', 'suggest me',
        'looking for', 'trying to', 'want to', 'for a', 'for an', 'for the',
        'paano magluto ng', 'paano lutuin ang', 'paano gumawa ng', 'mayroon bang', 'meron bang',
        'pwede bang', 'puwede bang', 'pahingi ng', 'penge ng', 'bigyan mo ako ng',
    ];
    foreach ($phrases as $phrase) {
        $cleaned = preg_replace('/\b' . preg_quote($phrase, '/') . '\b/i', ' ', (string) $cleaned);
    }

    $cleaned = (string) preg_replace('/[^a-z0-9\s\-]+/i', ' ', (string) $cleaned);

    $stopWords = [
        'a', 'an', 'the', 'any', 'some', 'me', 'my', 'you', 'your', 'please', 'pls', 'plz',
        'po', 'nga', 'ba', 'naman', 'lang', 'din', 'rin', 'ko', 'mo', 'ako', 'may', 'ng', 'na', 'sa', 'ang',
        'youtube', 'yt', 'video', 'videos', 'tutorial', 'tutorials', 'link', 'links', 'url',
        'watch', 'clip', 'clips', 'recipe', 'recipes', 'guide', 'guides', 'panoorin', 'embed',
        'for', 'of', 'on', 'in', 'to', 'or', 'and', 'with', 'about', 'that', 'this', 'it', 'what', 'which',
        'good', 'nice', 'great', 'best', 'easy', 'simple', 'quick', 'delicious', 'yummy', 'fits', 'fit',
        'cook', 'cooking', 'make', 'making', 'luto', 'magluto',
        'provide', 'share', 'send', 'give', 'find', 'show', 'recommend', 'suggest', 'search', 'browse',
        'sounds', 'looks', 'thanks', 'thank', 'hey', 'hi', 'hello', 'butil',
        'can', 'could', 'would', 'will', 'do', 'does', 'is', 'are', 'there', 'have', 'get', 'here',
    ];
    $stopPattern = '/\b(?:' . implode('|', $stopWords) . ')\b/i';
    $cleaned = (string) preg_replace($stopPattern, ' ', $cleaned);
    $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

    if ($cleaned !== '') {
        $words = array_values(array_filter(explode(' ', $cleaned), static fn(string $w): bool => strlen($w) > 1));
        if (count($words) > 4) {
            $words = array_slice($words, 0, 4);
        }
        $cleaned = implode(' ', $words);
    }

    if ($cleaned === '' && !empty($history)) {
        $recentDish = find_recent_dish_from_history($history);
        if ($recentDish !== null) {
            $cleaned = $recentDish['name'];
        }
    }

    return $cleaned;
}

function fetch_youtube_data_api_video(string $ytApiKey, string $topic): ?array
{
    if ($ytApiKey === '' || $topic === '') {
        return null;
    }
    $q = $topic . ' recipe tutorial';
    $url = 'https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&videoEmbeddable=true&maxResults=1&q='
        . rawurlencode($q)
        . '&key=' . rawurlencode($ytApiKey);
    $res = http_get_json($url, 6);
    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        return null;
    }
    $decoded = json_decode($res['body'], true);
    $item = $decoded['items'][0] ?? null;
    $videoId = is_array($item) ? (string) ($item['id']['videoId'] ?? '') : '';
    if ($videoId === '') {
        return null;
    }
    $title = html_entity_decode((string) ($item['snippet']['title'] ?? $topic), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $channel = html_entity_decode((string) ($item['snippet']['channelTitle'] ?? 'YouTube'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (str_len_safe($title) > 54) {
        $title = rtrim(str_cut_safe($title, 51)) . '...';
    }
    return [
        'youtubeId' => $videoId,
        'title' => $title,
        'channel' => $channel,
        'thumb' => 'https://i.ytimg.com/vi/' . rawurlencode($videoId) . '/hqdefault.jpg',
        'fallbackThumb' => '',
        'watchUrl' => 'https://www.youtube.com/watch?v=' . rawurlencode($videoId),
    ];
}

function build_youtube_search_fallback(string $message, array $history): ?array
{
    $lower = strtolower($message);
    if (!preg_match('/youtube|video|tutorial|watch|clip|panoorin/', $lower)) {
        return null;
    }

    $topic = extract_dish_topic($message, $history);
    if ($topic === '') {
        $topic = 'Filipino rice dish';
    }

    $displayTopic = ucwords(strtolower($topic));
    if (str_len_safe($displayTopic) > 30) {
        $displayTopic = rtrim(str_cut_safe($displayTopic, 27)) . '...';
    }

    $query = $topic . ' recipe tutorial';
    return [
        'label' => 'Search YouTube: ' . $displayTopic,
        'href' => 'https://www.youtube.com/results?search_query=' . rawurlencode($query),
        'external' => true,
        'isYouTube' => true,
    ];
}

function call_gemini_interactions(string $apiKey, string $model, string $systemInstruction, string $message, ?string $prevId, bool $enableSearch = false): array
{
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    $body = [
        'model' => $model,
        'system_instruction' => $systemInstruction,
        'input' => $message,
        'generation_config' => [
            'max_output_tokens' => 640,
            'temperature' => 0.7,
        ],
    ];
    if ($enableSearch) {
        $body['tools'] = [['type' => 'google_search']];
    }
    if ($prevId !== null && $prevId !== '') {
        $body['previous_interaction_id'] = $prevId;
    }

    $res = http_post_json($endpoint, $body, [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey,
        'Api-Revision: 2026-05-20',
    ], $enableSearch ? 14 : 11);

    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        return [
            'ok' => false,
            'status' => $res['status'],
            'searchRejected' => $enableSearch && in_array($res['status'], [400, 403, 429], true),
        ];
    }

    $decoded = json_decode($res['body'], true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'status' => $res['status'], 'searchRejected' => false];
    }

    $textParts = [];
    $rawSources = [];
    if (isset($decoded['steps']) && is_array($decoded['steps'])) {
        foreach ($decoded['steps'] as $step) {
            if (($step['type'] ?? '') === 'model_output' && isset($step['content']) && is_array($step['content'])) {
                foreach ($step['content'] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text']) && is_string($part['text'])) {
                        $textParts[] = $part['text'];
                        if (isset($part['annotations']) && is_array($part['annotations'])) {
                            foreach ($part['annotations'] as $ann) {
                                if (($ann['type'] ?? '') === 'url_citation' && !empty($ann['url'])) {
                                    $rawSources[] = [
                                        'label' => (string) ($ann['title'] ?? ''),
                                        'href' => (string) $ann['url'],
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    if (empty($textParts) && isset($decoded['outputs']) && is_array($decoded['outputs'])) {
        foreach ($decoded['outputs'] as $out) {
            if (($out['type'] ?? '') === 'text' && isset($out['text']) && is_string($out['text'])) {
                $textParts[] = $out['text'];
            }
        }
    }

    $replyText = trim(implode("\n\n", $textParts));
    if ($replyText === '') {
        return ['ok' => false, 'status' => $res['status'], 'searchRejected' => false];
    }

    return [
        'ok' => true,
        'status' => $res['status'],
        'text' => $replyText,
        'sources' => $rawSources,
        'id' => isset($decoded['id']) && is_string($decoded['id']) ? $decoded['id'] : null,
    ];
}

function call_gemini_generate_content(string $apiKey, string $model, string $systemInstruction, array $history, string $message, bool $enableSearch = false): array
{
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $contents = [];
    foreach (array_slice($history, -8) as $turn) {
        if (!isset($turn['role'], $turn['text'])) {
            continue;
        }
        $contents[] = [
            'role' => $turn['role'] === 'model' ? 'model' : 'user',
            'parts' => [['text' => (string) $turn['text']]],
        ];
    }
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $message]],
    ];

    $body = [
        'system_instruction' => [
            'parts' => [['text' => $systemInstruction]],
        ],
        'contents' => $contents,
        'generationConfig' => [
            'maxOutputTokens' => 640,
            'temperature' => 0.7,
        ],
    ];
    if ($enableSearch) {
        $body['tools'] = [['google_search' => new stdClass()]];
    }

    $res = http_post_json($endpoint, $body, [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey,
    ], $enableSearch ? 14 : 11);

    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        return [
            'ok' => false,
            'status' => $res['status'],
            'searchRejected' => $enableSearch && in_array($res['status'], [400, 403, 429], true),
        ];
    }

    $decoded = json_decode($res['body'], true);
    $candidate = $decoded['candidates'][0] ?? [];
    $parts = $candidate['content']['parts'] ?? [];
    $textParts = [];
    if (is_array($parts)) {
        foreach ($parts as $part) {
            if (!empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $textParts[] = $part['text'];
            }
        }
    }

    $rawSources = [];
    $chunks = $candidate['groundingMetadata']['groundingChunks'] ?? [];
    if (is_array($chunks)) {
        foreach ($chunks as $chunk) {
            $web = $chunk['web'] ?? null;
            if (is_array($web) && !empty($web['uri'])) {
                $rawSources[] = [
                    'label' => (string) ($web['title'] ?? ''),
                    'href' => (string) $web['uri'],
                ];
            }
        }
    }

    $replyText = trim(implode("\n\n", $textParts));
    if ($replyText === '') {
        return ['ok' => false, 'status' => $res['status'], 'searchRejected' => false];
    }

    return [
        'ok' => true,
        'status' => $res['status'],
        'text' => $replyText,
        'sources' => $rawSources,
    ];
}

const OFF_TOPIC_DECLINE_MSG = 'Sorry, I can only help with Jhosz Rice Mill, rice varieties, cooking tips, and recipes. Try asking about sack prices, water ratios, or dish ideas!';

function has_rice_or_food_signal(string $lower): bool
{
    return (bool) preg_match(
        '/\b(rice|bigas|kanin|palay|grain|grains|mill|jhosz|trishia|alliah|sinandomeng|pandan|denorado|dinorado|jasmine|jade|well[\s\-]*milled|basmati|arborio|brown rice|white rice|red rice|black rice|malagkit|glutinous|sack|sako|cavan|kilo|kilos|kg|price|prices|cost|hm|how much|magkano|mgkano|presyo|stock|inventory|order|cart|shop|buy|bili|bulacan|balagtas|cook|cooking|luto|magluto|water|tubig|ratio|cup|cups|takal|kaldero|rice cooker|pot|wok|pan|steam|simmer|boil|rinse|wash|soak|fluff|knuckle|finger method|mushy|soggy|undercooked|burnt|tutong|leftover|reheat|store|storage|shelf life|bukbok|weevil|laon|bagong ani|harvest|calorie|calories|carb|carbs|glycemic|diabetic|nutrition|protein|fiber|serving|servings|family|catering|carinderia|restaurant|dish|dishes|recipe|recipes|ulam|meal|food|breakfast|lunch|dinner|merienda|eat|taste|texture|fluffy|soft|firm|sticky|fragrant|aromatic|sweet|cheapest|budget|affordable|mura|sinangag|arroz|caldo|lugaw|goto|biko|suman|kakanin|puto|bibingka|champorado|pilaf|veggie|adobo|sinigang|kare[\s\-]*kare|tinola|bulalo|nilaga|sisig|silog|bangsilog|tapsilog|tosilog|longsilog|hotsilog|spamsilog|yang\s*chow|yeung\s*chow|fried rice|java rice|kimchi|bibimbap|samgyupsal|samgyup|bulgogi|sushi|onigiri|kimbap|gimbap|katsudon|gyudon|donburi|omurice|bento|curry|bistek|inasal|inihaw|bbq|caldereta|kaldereta|menudo|mechado|afritada|lechon|crispy pata|liempo|humba|laing|pinakbet|dinuguan|pares|paella|valenciana|bringhe|biryani|briyani|pulao|congee|jook|hainanese|risotto|nasi lemak|poke|burrito|garlic|egg|pork|chicken|beef|fish|shrimp|coconut|gata|tablea|soy sauce|youtube|video|tutorial|watch|clip|kitchen|variet(?:y|ies)|milling|hulling|polishing|drying|stage|stages|journey)\b/i',
        $lower
    );
}

function is_clearly_off_topic(string $message): bool
{
    $lower = trim(strtolower($message));
    if ($lower === '') {
        return false;
    }

    if (preg_match('/^(hi|hello|hey|yo|sup|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang|thanks|thank you|ty|salamat|bye|goodbye|help|what can you do|who are you|your name|sino ka)\b/i', $lower)) {
        return false;
    }

    if (has_rice_or_food_signal($lower)) {
        return false;
    }

    $offTopicPattern = '/\b(python|javascript|typescript|html|css|php|sql|code|coding|program|programming|algorithm|debug|github|react|math|algebra|calculus|equation|solve|derivative|integral|homework|essay|poem|story|president|election|politics|senate|government|bitcoin|crypto|ethereum|stock market|stocks|forex|nba|basketball|football|soccer|valorant|minecraft|roblox|anime|movie|movies|netflix|celebrity|singer|song|lyrics|weather|forecast|capital of|who invented|world war|planet|galaxy|physics|chemistry|biology|medicine|doctor|symptom|headache|fever|prescription|lawyer|lawsuit|legal advice|translate|horoscope|zodiac)\b|\d+\s*[\+\-\*\/\^]\s*\d+/i';
    return (bool) preg_match($offTopicPattern, $lower);
}

function detect_mentioned_products(string $lower, array $products): array
{
    $keywords = [
        'super_sinandomeng' => ['sinandomeng', 'super sinandomeng', 'sinangag', 'garlic fried rice', 'yang chow', 'yangchow', 'yeung chow', 'kimchi fried rice', 'silog', 'bangsilog', 'tapsilog', 'tosilog', 'longsilog'],
        'arroz_pandan' => ['arroz pandan', 'arroz caldo', 'lugaw', 'porridge', 'goto', 'tinola', 'hainanese', 'congee', 'curry'],
        'buko_pandan' => ['buko pandan', 'biko', 'kakanin', 'coconut rice', 'suman', 'laing', 'nasi lemak'],
        'alliah_jade' => ['alliah', 'jade', 'well milled', 'well-milled', 'veggie bowl', 'veggie rice bowl', 'adobo', 'sinigang'],
        'trishia_premium' => ['trishia premium', 'pilaf', 'herb rice', 'java rice', 'paella', 'biryani', 'briyani'],
        'jasmine_denorado' => ['jasmine', 'denorado', 'dinorado', 'champorado', 'tablea', 'sushi', 'onigiri', 'bibimbap', 'risotto'],
    ];

    $matched = [];
    foreach ($products as $p) {
        $id = $p['id'];
        if (str_contains($lower, strtolower($p['name']))) {
            $matched[$id] = $p;
            continue;
        }
        foreach ($keywords[$id] ?? [] as $kw) {
            if (str_contains($lower, $kw)) {
                $matched[$id] = $p;
                break;
            }
        }
    }
    return array_values($matched);
}

function resolve_context_product(array $matched, array $history, array $products): ?array
{
    if (!empty($matched)) {
        return $matched[0];
    }
    foreach (array_reverse($history) as $turn) {
        $text = strtolower((string) ($turn['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $prevMatched = detect_mentioned_products($text, $products);
        if (!empty($prevMatched)) {
            return $prevMatched[0];
        }
    }
    return null;
}

function build_suggested_actions(string $lower, array $matchedProducts, ?array $dishProfile = null): array
{
    $actions = [];
    if ($dishProfile !== null) {
        $prod = get_product_by_id((string) $dishProfile['productId']);
        $actions[] = ['label' => 'View ' . $prod['name'], 'href' => 'product.php?id=' . rawurlencode($prod['id'])];
        $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
        return $actions;
    }

    if (count($matchedProducts) === 1) {
        $p = $matchedProducts[0];
        $actions[] = ['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])];
    } elseif (preg_match('/\bhm\b|how much|price|cost|magkano|mgkano|presyo|buy|order|sack|kg|kilo|stock|bulk|discount|shop|bili/', $lower) || count($matchedProducts) > 1) {
        $actions[] = ['label' => 'Browse Shop', 'href' => 'shop.php'];
    }
    if (preg_match('/water|ratio|cook|cups|tubig|luto|recipe|kaldero|sinangag|arroz|biko|pilaf|champorado|veggie|mushy|soggy|knuckle|takal/', $lower)) {
        $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
    }
    return array_slice($actions, 0, 2);
}

function build_offline_reply(
    string $message,
    array $products,
    array $ratios,
    array $dishes,
    array $stages,
    array $store,
    array $history,
    array $videoLibrary,
    array $mediaFiles
): array {
    $lower = trim(strtolower($message));
    $matched = detect_mentioned_products($lower, $products);
    $dishProfile = find_matching_dish_profile($message);
    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    $askedForVideo = (bool) preg_match('/youtube|video|tutorial|watch|clip|panoorin|embed/i', $lower);
    $askedHowToMake = (bool) preg_match('/how to (?:cook|make|prepare)|paano (?:magluto|lutuin|gumawa)|recipe|steps|ingredients|guide/i', $lower);

    // 1. SPECIFIC DISH PAIRING, RECIPE OR VIDEO (checked FIRST so Yang Chow / Paella / Sushi / etc. NEVER fall into generic variety fallback!)
    if ($dishProfile !== null) {
        $targetProd = get_product_by_id((string) $dishProfile['productId']);
        $embeds = [];
        $embeds[] = build_product_embed($targetProd, $ratios, $invMap, $mediaFiles);

        $videoKey = (string) ($dishProfile['videoKey'] ?? '');
        if ($videoKey !== '' && isset($videoLibrary[$videoKey])) {
            $embeds[] = build_youtube_embed(
                $videoLibrary[$videoKey],
                'Best paired with ' . $targetProd['name'] . ' · ' . $dishProfile['ratio']
            );
        } elseif (!empty($dishProfile['dishImageKey']) && !empty($mediaFiles[$dishProfile['dishImageKey']])) {
            $embeds[] = [
                'type' => 'image',
                'src' => (string) $mediaFiles[$dishProfile['dishImageKey']],
                'alt' => $dishProfile['name'] . ' paired with ' . $targetProd['name'],
                'title' => $dishProfile['name'],
                'caption' => 'Paired with ' . $targetProd['name'] . ' · ' . $dishProfile['ratio'],
                'href' => 'kitchen.php',
            ];
        }

        if ($askedForVideo) {
            $reply = sprintf(
                'For %s, pair it with %s (%s). Press play on the tutorial video right below!',
                $dishProfile['name'],
                $targetProd['name'],
                $dishProfile['ratio']
            );
        } elseif ($askedHowToMake) {
            $reply = (string) $dishProfile['recipeReply'];
        } else {
            $reply = (string) $dishProfile['pairingReply'];
        }

        return [
            'reply' => $reply,
            'actions' => [
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
            'embeds' => $embeds,
        ];
    }

    // 2. Follow-up YouTube / Video request referencing a dish from recent history
    if ($askedForVideo) {
        $recentDish = find_recent_dish_from_history($history);
        if ($recentDish !== null) {
            $targetProd = get_product_by_id((string) $recentDish['productId']);
            $embeds = [];
            $videoKey = (string) ($recentDish['videoKey'] ?? '');
            if ($videoKey !== '' && isset($videoLibrary[$videoKey])) {
                $embeds[] = build_youtube_embed(
                    $videoLibrary[$videoKey],
                    'Paired with ' . $targetProd['name'] . ' · ' . $recentDish['ratio']
                );
            }
            return [
                'reply' => sprintf(
                    'Here is a step-by-step video for %s—best cooked with %s (%s). Press play below!',
                    $recentDish['name'],
                    $targetProd['name'],
                    $recentDish['ratio']
                ),
                'actions' => [
                    ['label' => 'View ' . $targetProd['name'], 'href' => 'product.php?id=' . rawurlencode($targetProd['id'])],
                ],
                'embeds' => $embeds,
            ];
        }

        $target = resolve_context_product($matched, $history, $products) ?? $products[0];
        $r = $ratios[$target['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $topic = extract_dish_topic($message, $history);
        $dishLabel = $topic !== '' ? ucwords(strtolower($topic)) : 'perfect steamed rice';
        $embeds = [];
        if ($topic === '' || preg_match('/\b(rice|white rice|steamed|stovetop|kaldero)\b/i', $topic)) {
            if (isset($videoLibrary['stovetop_rice'])) {
                $embeds[] = build_youtube_embed(
                    $videoLibrary['stovetop_rice'],
                    'Great with ' . $target['name'] . ' (1 : ' . (string) $r['ratio'] . ')'
                );
            }
        } else {
            $embeds[] = build_product_embed($target, $ratios, $invMap, $mediaFiles);
        }

        return [
            'reply' => sprintf(
                'Pair %s with %s (1 : %s water ratio, ~%d mins). Watch the preview below or open more tutorials directly.',
                $dishLabel,
                $target['name'],
                (string) $r['ratio'],
                (int) $r['cookMinutes']
            ),
            'actions' => [['label' => 'View ' . $target['name'], 'href' => 'product.php?id=' . rawurlencode($target['id'])]],
            'embeds' => $embeds,
        ];
    }

    // 3. Rice cooking troubleshooting, storage, stovetop, knuckle method, takal vs US cup
    if (preg_match('/store|storage|shelf life|bukbok|weevil|leftover|reheat|fridge|refrigerat|spoil/i', $lower)) {
        if (preg_match('/leftover|reheat|cooked|fridge|refrigerat|spoil/i', $lower)) {
            return [
                'reply' => 'Cool cooked rice within 2 hours, store in an airtight container in the fridge for 3–4 days, and reheat with 1–2 tbsp water covered (microwave or steamer) so it steams back soft and fluffy. Chilled day-old rice is also ideal for fried rice!',
                'actions' => [],
                'embeds' => [],
            ];
        }
        return [
            'reply' => 'Store dry rice sacks or loose grains in a cool, dry airtight bin off the floor for 6–12 months. Tucking a dried bay leaf (laurel) or unpeeled garlic cloves inside naturally helps repel bukbok (rice weevils).',
            'actions' => [],
            'embeds' => [],
        ];
    }

    if (preg_match('/mushy|soggy|too wet|too soft|malata|basa/i', $lower)) {
        return [
            'reply' => 'Uncover the pot right away, fluff gently with a rice paddle, and let excess steam evaporate for 5–10 minutes (or press a clean paper towel under the lid on warm for 5 mins). Next batch, reduce water by 0.1–0.15 cups per cup of rice.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/undercooked|still hard|hilaw|matigas|crunchy|dry rice/i', $lower)) {
        return [
            'reply' => 'Sprinkle 2–3 tablespoons of hot water evenly over the rice, poke a few steam holes with a fork, cover tightly, and steam on very low heat (or press Cook again) for 5–8 minutes before resting and fluffing.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/burnt|burn|tutong|scorch|smoky/i', $lower)) {
        return [
            'reply' => 'Turn off the heat immediately, place a slice of plain white bread on top of the rice, and cover for 5 minutes to absorb the smoky odor—then scoop only the unburnt upper layer into a clean serving bowl.',
            'actions' => [],
            'embeds' => [],
        ];
    }

    if (preg_match('/knuckle|finger method|first line|daliri/i', $lower)) {
        $embeds = isset($videoLibrary['stovetop_rice'])
            ? [build_youtube_embed($videoLibrary['stovetop_rice'], 'Visual stovetop rice guide')]
            : [];
        return [
            'reply' => 'For the Filipino knuckle method, level the washed rice flat, touch the surface with your fingertip, and add water up to your first knuckle line (~2 cm above the rice). For exact repeatability across pot widths, use our Rice Kitchen water ratio calculator.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => $embeds,
        ];
    }

    if (preg_match('/takal|180\s*ml|240\s*ml|us cup|rice cooker cup/i', $lower)) {
        return [
            'reply' => 'A standard Filipino rice cooker cup (takal) holds 180 ml, while a US measuring cup holds 240 ml. Our Rice Kitchen calculator lets you toggle between 180 ml takal and 240 ml US cups so your water ratio stays exact either way.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/kaldero|stovetop|stove|gas stove|open pot/i', $lower)) {
        $embeds = isset($videoLibrary['stovetop_rice'])
            ? [build_youtube_embed($videoLibrary['stovetop_rice'], 'Stovetop rice cooking tutorial')]
            : [];
        return [
            'reply' => 'For stovetop kaldero cooking, add about 0.15 cups extra water per cup of rice for evaporation: bring to a boil uncovered until surface steam holes appear, then cover tightly on lowest heat for 12–15 minutes and rest 5 minutes off heat.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => $embeds,
        ];
    }

    if (preg_match('/new harvest|bagong ani|laon|aged rice|old rice|newly harvested/i', $lower)) {
        return [
            'reply' => 'Newly harvested (bagong ani) rice holds higher natural moisture—reduce water by ~0.15 cups per cup so it does not turn sticky. Aged (laon) rice is drier and expands more, so add ~0.15 cups more water per cup.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/rinse|wash|soak|hugas|fluff/i', $lower)) {
        return [
            'reply' => 'Swirl dry rice gently in cool water 1–2 times until lightly cloudy (no need to scrub completely clear, which washes away Pandan and Denorado aroma). Resting cooked rice covered for 5 minutes before fluffing keeps grains intact.',
            'actions' => [],
            'embeds' => [],
        ];
    }

    // 4. Rice science, nutrition, sack servings & household planning
    if (preg_match('/how many (?:cups|servings|meals)|how long (?:does|will).*(?:sack|25\s*kg|50\s*kg|cavan)|family of/i', $lower)) {
        return [
            'reply' => '1 kg of milled rice yields about 5 to 5.5 standard 180 g cups (roughly 12–14 cooked servings). A 25 kg sack gives ~135 cups (~4–6 weeks for a family of 4), while a 50 kg full cavan gives ~270 cups (~2–3 months) and saves 10%.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/calorie|calories|carb|carbs|nutrition|protein|fiber|brown rice|red rice|black rice|glycemic|diabetic|healthy|diet/i', $lower)) {
        return [
            'reply' => 'One cup of cooked white rice has roughly 200–205 calories, 44 g carbs, and 4 g protein. Cooking rice and cooling it in the fridge before reheating increases resistant starch, which gently softens blood-sugar spikes; pairing with fiber-rich veggies and lean ulam balances meals well.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/what is (?:sinandomeng|denorado|dinorado|jasmine|pandan|well[\s\-]*milled)|meaning of/i', $lower)) {
        if (!empty($matched)) {
            $p = $matched[0];
            $r = $ratios[$p['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
            return [
                'reply' => sprintf(
                    '%s: %s Standard ratio is 1 : %s (~%d mins) and it shines in %s.',
                    $p['name'],
                    $p['description'],
                    (string) $r['ratio'],
                    (int) $r['cookMinutes'],
                    $p['bestFor']
                ),
                'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]],
                'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
            ];
        }
    }

    // 5. Preference / Budget / Texture / Audience recommendations (BEFORE generic comparison!)
    if (preg_match('/cheapest|budget|affordable|mura|pinakamura|carinderia|canteen|sulit|everyday/i', $lower)) {
        $p = get_product_by_id('alliah_jade');
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        return [
            'reply' => sprintf(
                'Our most budget-friendly everyday rice is %s at %s (25 kg) or %s (50 kg, 10%% off). It yields generous fluffy volume (1 : 1.5 water), making it popular for households and carinderias.',
                $p['name'],
                fmt_peso($p25),
                fmt_peso($p50)
            ),
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=alliah_jade']],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    if (preg_match('/softest|malambot|sweetest|babies|toddler|kids|senior|elderly/i', $lower)) {
        $p = get_product_by_id('jasmine_denorado');
        return [
            'reply' => 'For the softest, mildly sweet bite (great for kids, seniors, or comforting bowls), pick Jasmine Denorado or Trishia Buko Pandan. Cook Jasmine Denorado with +0.15 cups extra water (1 : 1.4) for an extra-pillowy texture.',
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=jasmine_denorado']],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    if (preg_match('/fragrant|mabango|aromatic|scented|smell good/i', $lower)) {
        $p = get_product_by_id('arroz_pandan');
        return [
            'reply' => 'For the most fragrant steam, choose Trishia Arroz Pandan (light pandan aroma, tender long grain), Trishia Buko Pandan (sweeter coconut-friendly pandan note), or Jasmine Denorado (plump, mildly sweet aroma).',
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=arroz_pandan']],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    if (preg_match('/fluffiest|separate|buhaghag|not sticky|firmest|catering|banquet|party|fiesta/i', $lower)) {
        $p = preg_match('/catering|banquet|party|fiesta/i', $lower)
            ? get_product_by_id('trishia_premium')
            : get_product_by_id('super_sinandomeng');
        return [
            'reply' => sprintf(
                'For light, separate, non-sticky grains (%s), choose %s. Rinse once or twice, use the Firm setting (-0.10 water), and rest covered 5 minutes before fluffing.',
                $p['id'] === 'trishia_premium' ? 'ideal for catering and large platters' : 'ideal for everyday ulam and fried rice',
                $p['name']
            ),
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    // 6. Water ratio / cooking calculator queries (multi-turn context aware!)
    if (preg_match('/water|ratio|tubig|how to cook|paano.*luto|cups?|takal/', $lower)) {
        $cups = 2;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:cups?|takal|baso)/i', $lower, $m)) {
            $cups = max(1, min(10, (int) round((float) $m[1])));
        }
        $target = resolve_context_product($matched, $history, $products) ?? $products[0];
        $r = $ratios[$target['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $adj = 0.0;
        $texLabel = 'Fluffy';
        if (str_contains($lower, 'soft') || str_contains($lower, 'malambot')) {
            $adj = 0.15;
            $texLabel = 'Soft';
        } elseif (str_contains($lower, 'firm') || str_contains($lower, 'sticky') || str_contains($lower, 'malagkit')) {
            $adj = -0.10;
            $texLabel = str_contains($lower, 'firm') ? 'Firm' : 'Sticky';
        }
        $cupMl = str_contains($lower, 'takal') ? 180 : CUP_ML;
        $finalRatio = round($r['ratio'] + $adj, 2);
        $waterCups = round($cups * $finalRatio, 2);
        $waterMl = (int) round($waterCups * $cupMl);

        $reply = sprintf(
            '%s (%d %s, %s): %s cups water (%d ml), 1 : %s ratio, ~%d mins. Tip: %s',
            $target['name'],
            $cups,
            $cups === 1 ? 'cup' : 'cups',
            $texLabel,
            (string) $waterCups,
            $waterMl,
            (string) $finalRatio,
            (int) $r['cookMinutes'],
            $target['tip']
        );
        return [
            'reply' => $reply,
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
            'embeds' => [build_product_embed($target, $ratios, $invMap, $mediaFiles)],
        ];
    }

    // 7. Pricing, bulk discounts, or specific sack weights (strictly 25 kg & 50 kg only, multi-turn aware!)
    if (preg_match('/\bhm\b|how much|price|cost|rate|magkano|mgkano|presyo|bulk|discount|50\s*kg|25\s*kg|10\s*kg|5\s*kg|1\s*kg|cavan|sack|sako|kilo/', $lower)) {
        $askedOtherWeight = (bool) preg_match('/\b(1|2|3|5|10|15|20)\s*(kg|kilo|kilos)\b/', $lower);
        $asked25Only = (bool) preg_match('/\b25\s*kg\b/', $lower) && !preg_match('/\b50\s*kg\b/', $lower);
        $asked50Only = (bool) preg_match('/\b50\s*kg\b/', $lower) && !preg_match('/\b25\s*kg\b/', $lower);
        $weightPrefix = $askedOtherWeight ? 'We only sell 25 kg and 50 kg sacks. ' : '';

        $targetProd = count($matched) === 1
            ? $matched[0]
            : (preg_match('/\b(that|it|this|one)\b/i', $lower) ? resolve_context_product($matched, $history, $products) : null);

        if ($targetProd !== null) {
            $p25 = compute_sack_price((int) $targetProd['basePricePerKg'], 25);
            $p50 = compute_sack_price((int) $targetProd['basePricePerKg'], 50);
            $stock = $invMap[$targetProd['id']] ?? 0;

            if ($asked25Only) {
                $reply = $weightPrefix . sprintf(
                    '%s (25 kg): %s (%s/kg). %d sacks in stock.',
                    $targetProd['name'],
                    fmt_peso($p25),
                    fmt_peso((int) $targetProd['basePricePerKg']),
                    $stock
                );
            } elseif ($asked50Only) {
                $perKg50 = (int) round($p50 / 50);
                $reply = $weightPrefix . sprintf(
                    '%s (50 kg, 10%% off): %s (%s/kg). %d sacks in stock.',
                    $targetProd['name'],
                    fmt_peso($p50),
                    fmt_peso($perKg50),
                    $stock
                );
            } else {
                $reply = $weightPrefix . sprintf(
                    '%s: %s (25 kg) or %s (50 kg, 10%% off). %d sacks in stock.',
                    $targetProd['name'],
                    fmt_peso($p25),
                    fmt_peso($p50),
                    $stock
                );
            }
            return [
                'reply' => $reply,
                'actions' => [['label' => 'View ' . $targetProd['name'], 'href' => 'product.php?id=' . rawurlencode($targetProd['id'])]],
                'embeds' => [build_product_embed($targetProd, $ratios, $invMap, $mediaFiles)],
            ];
        }

        if ($askedOtherWeight && !preg_match('/\bhm\b|how much|price|cost|rate|magkano|mgkano|presyo/', $lower)) {
            return [
                'reply' => 'We only sell 25 kg standard sacks and 50 kg cavans (10% off)—no smaller retail kilos. Which variety would you like prices for?',
                'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
                'embeds' => [],
            ];
        }

        $lines = [$weightPrefix . 'Sack prices (25 kg / 50 kg with 10% off):'];
        foreach ($products as $p) {
            $lines[] = sprintf(
                '• %s: %s / %s',
                $p['name'],
                fmt_peso(compute_sack_price((int) $p['basePricePerKg'], 25)),
                fmt_peso(compute_sack_price((int) $p['basePricePerKg'], 50))
            );
        }
        return [
            'reply' => implode("\n", $lines),
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => [],
        ];
    }

    // 8. Live Stock / inventory check
    if (preg_match('/stock|available|inventory|meron/', $lower)) {
        $targetProd = count($matched) === 1
            ? $matched[0]
            : (preg_match('/\b(that|it|this)\b/i', $lower) ? resolve_context_product($matched, $history, $products) : null);

        if ($targetProd !== null) {
            $stock = $invMap[$targetProd['id']] ?? 0;
            return [
                'reply' => sprintf('%s: %d sacks in stock (25 kg or 50 kg).', $targetProd['name'], $stock),
                'actions' => [['label' => 'View ' . $targetProd['name'], 'href' => 'product.php?id=' . rawurlencode($targetProd['id'])]],
                'embeds' => [build_product_embed($targetProd, $ratios, $invMap, $mediaFiles)],
            ];
        }
        $lines = ['Current mill stock:'];
        foreach ($products as $p) {
            $lines[] = sprintf('• %s: %d sacks', $p['name'], $invMap[$p['id']] ?? 0);
        }
        return [
            'reply' => implode("\n", $lines),
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => [],
        ];
    }

    // 9. Location (+ Mill facility photo embed) & 8-Stage Milling Process (+ local MP4 video embed)
    if (preg_match('/where|location|address|saan|balagtas|bulacan|pickup|pick up/', $lower)) {
        $embeds = [];
        if (!empty($mediaFiles['mill'])) {
            $embeds[] = [
                'type' => 'image',
                'src' => (string) $mediaFiles['mill'],
                'alt' => 'Jhosz Rice Mill in San Juan, Balagtas, Bulacan',
                'title' => 'Jhosz Rice Mill · Balagtas, Bulacan',
                'caption' => 'San Juan, Balagtas, Bulacan · Cash on Pickup & Bulacan COD',
                'href' => 'shop.php',
            ];
        }
        return [
            'reply' => SITE_NAME . ' is located in San Juan, Balagtas, Bulacan. You can order 25 kg or 50 kg sacks for Cash on Pickup at the mill or Cash on Delivery (COD).',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => $embeds,
        ];
    }

    if (preg_match('/process|journey|stage|hull|polish|milling/', $lower)) {
        $embeds = [
            [
                'type' => 'video',
                'src' => asset_url('media/journey-clips/stage-5.mp4'),
                'poster' => asset_url('media/journey-posters/stage-5.webp'),
                'title' => 'Milling & Polishing at Jhosz Rice Mill',
                'caption' => 'Stage 6 of 8 — Precision friction whitening & mist polishing',
                'href' => 'index.php#journey',
            ],
        ];
        return [
            'reply' => 'Our 8-stage milling journey: Field → Harvest → Drying → Pre-cleaning → Hulling → Milling & Polishing → Packaging → Cooked Bowl. Watch a quick clip from the milling line below!',
            'actions' => [['label' => 'Explore Full Journey', 'href' => 'index.php#journey']],
            'embeds' => $embeds,
        ];
    }

    // 10. Dish ideas for a specific variety (including "excluding X")
    if (count($matched) >= 1 && preg_match('/dish|cook|meal|ulam|recipe|pair|aside|other than|exclud|besides|bukod|what can i make/', $lower)) {
        $p = $matched[0];
        $extraDishes = [
            'super_sinandomeng' => ['Yang Chow fried rice', 'Pork or Chicken Adobo', 'Bistek Tagalog', 'Chicken Inasal'],
            'arroz_pandan' => ['Hainanese chicken rice', 'Chicken Tinola', 'Garlic butter shrimp bowls', 'Goto & Congee'],
            'buko_pandan' => ['Chicken curry', 'Sweet coconut rice (Nasi Lemak)', 'Ginataang bilo-bilo', 'Laing'],
            'alliah_jade' => ['Sinigang na baboy', 'Pinakbet & grilled liempo', 'Beef caldereta', 'Stir-fried veggie bowls'],
            'trishia_premium' => ['Java rice', 'Seafood paella', 'Chicken biryani', 'Beef pares bowls'],
            'jasmine_denorado' => ['Sushi & onigiri', 'Bibimbap & samgyupsal', 'Pork sisig bowls', 'Warm congee'],
        ];
        $ideas = $extraDishes[$p['id']] ?? ['Adobo', 'Sinigang', 'Inihaw na liempo', 'Fried rice'];
        $excludingBestFor = preg_match('/exclud|except|aside|other than|besides|without|bukod/', $lower);
        $lead = $excludingBestFor
            ? sprintf('Beyond %s, pair %s with: ', $p['bestFor'], $p['name'])
            : sprintf('Great matches for %s: ', $p['name']);
        $reply = $lead . implode(', ', $ideas) . '. Ask about any of those for a cooking tip or video!';
        return [
            'reply' => $reply,
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    // 11. Specific variety info (checked BEFORE generic comparison when a variety was named!)
    if (count($matched) === 1 && !preg_match('/compare|difference|vs\b/i', $lower)) {
        $p = $matched[0];
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        $r = $ratios[$p['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $reply = sprintf(
            '%s — %s Best for %s (1 : %s water, ~%d mins). %s (25 kg) or %s (50 kg, 10%% off).',
            $p['name'],
            $p['description'],
            $p['bestFor'],
            (string) $r['ratio'],
            (int) $r['cookMinutes'],
            fmt_peso($p25),
            fmt_peso($p50)
        );
        return [
            'reply' => $reply,
            'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]],
            'embeds' => [build_product_embed($p, $ratios, $invMap, $mediaFiles)],
        ];
    }

    // 12. Two varieties compared head-to-head
    if (count($matched) >= 2) {
        $a = $matched[0];
        $b = $matched[1];
        $ra = $ratios[$a['id']]['ratio'] ?? 1.25;
        $rb = $ratios[$b['id']]['ratio'] ?? 1.25;
        $reply = sprintf(
            '%s (%s/25kg, 1:%s water) shines in %s, while %s (%s/25kg, 1:%s water) shines in %s. Tell me the dish you\'re cooking and I\'ll pick the closer match!',
            $a['name'],
            fmt_peso(compute_sack_price((int) $a['basePricePerKg'], 25)),
            (string) $ra,
            $a['bestFor'],
            $b['name'],
            fmt_peso(compute_sack_price((int) $b['basePricePerKg'], 25)),
            (string) $rb,
            $b['bestFor']
        );
        return [
            'reply' => $reply,
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => [build_product_embed($a, $ratios, $invMap, $mediaFiles)],
        ];
    }

    // 13. Broad variety comparison / general recommendation (ONLY when no specific dish, preference, or variety was asked)
    if (preg_match('/best rice|which rice|recommend|suggest|what rice|difference|compare|anong bigas|varieties|what do you sell/i', $lower)) {
        return [
            'reply' => 'It depends on your dish! Fluffy & everyday: Alliah Jade Well Milled or Trishia Super Sinandomeng. Soft & fragrant: Trishia Arroz Pandan, Buko Pandan, or Jasmine Denorado. Banquet & pilaf platters: Trishia Premium Rice. Tell me what dish you\'re cooking for an exact match!',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
            'embeds' => [],
        ];
    }

    if (preg_match('/^(thanks|thank you|ty|salamat|maraming salamat|bye|goodbye|see you)\b/i', $lower)) {
        return [
            'reply' => 'You\'re welcome! Ask anytime if you need rice pairings, cooking tips, videos, or sack prices.',
            'actions' => [],
            'embeds' => [],
        ];
    }

    if (preg_match('/what can you do|how can you help|help me|menu|options/i', $lower)) {
        return [
            'reply' => 'I can match our rice varieties to any dish (like Yang Chow, sushi, paella, or adobo), show inline cooking videos and product cards, calculate water ratios, fix cooking issues, and share live 25/50 kg prices. You can also press Listen on any reply!',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
            'embeds' => [],
        ];
    }

    // 14. Greeting / Who are you
    if (preg_match('/^(hi|hello|hey|yo|sup|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang\s*(araw|umaga|hapon|gabi))\b/', $lower)) {
        $isTagalog = (bool) preg_match('/kumusta|kamusta|magandang/', $lower);
        return [
            'reply' => $isTagalog
                ? 'Kumusta! I\'m Butil. Anong ulam, bigas, presyo, o cooking video ang hanap mo?'
                : 'Hi! I\'m Butil. Ask me about rice pairings for any dish, water ratios, cooking videos, or sack prices!',
            'actions' => [],
            'embeds' => [],
        ];
    }
    if (preg_match('/who are you|your name|sino ka/', $lower)) {
        return [
            'reply' => 'I\'m Butil, the rice & culinary guide for ' . SITE_NAME . ' in Balagtas, Bulacan.',
            'actions' => [],
            'embeds' => [],
        ];
    }

    if (has_rice_or_food_signal($lower)) {
        return [
            'reply' => 'Tell me the exact dish, texture (fluffy, soft, or firm), or rice variety you have in mind—I\'ll match you with the best Jhosz Rice Mill grain, exact water ratio, and a recipe video!',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
            'embeds' => [],
        ];
    }

    return [
        'reply' => OFF_TOPIC_DECLINE_MSG,
        'actions' => [],
        'embeds' => [],
    ];
}

/**
 * Attach relevant rich inline embeds (product cards, playable YouTube embeds, mill video/photo)
 * even when a live AI provider generated the text reply.
 */
function enrich_embeds_for_reply(
    string $message,
    string $replyText,
    array $existingEmbeds,
    array $webSources,
    ?array $dishProfile,
    array $matchedProducts,
    array $ratios,
    array $invMap,
    array $mediaFiles,
    array $videoLibrary,
    string $youtubeApiKey,
    array $history,
    bool $askedForVideo
): array {
    $embeds = $existingEmbeds;
    $hasYoutube = false;
    $hasProduct = false;
    $hasMedia = false;

    foreach ($embeds as $e) {
        if (($e['type'] ?? '') === 'youtube') {
            $hasYoutube = true;
            $hasMedia = true;
        } elseif (($e['type'] ?? '') === 'product') {
            $hasProduct = true;
        } elseif (in_array(($e['type'] ?? ''), ['image', 'video'], true)) {
            $hasMedia = true;
        }
    }

    // 1. Promote any grounded YouTube video URL returned by Gemini Search into an inline playable embed!
    if (!$hasYoutube) {
        foreach ($webSources as $ws) {
            $ytId = extract_youtube_id((string) ($ws['href'] ?? ''));
            if ($ytId !== null) {
                $embeds[] = [
                    'type' => 'youtube',
                    'youtubeId' => $ytId,
                    'title' => (string) ($ws['label'] ?? 'Recipe Tutorial'),
                    'channel' => 'YouTube',
                    'thumb' => 'https://i.ytimg.com/vi/' . rawurlencode($ytId) . '/hqdefault.jpg',
                    'fallbackThumb' => '',
                    'watchUrl' => 'https://www.youtube.com/watch?v=' . rawurlencode($ytId),
                    'caption' => 'Playable tutorial video',
                ];
                $hasYoutube = true;
                $hasMedia = true;
                break;
            }
        }
    }

    // 2. If a curated dish matched (e.g., Yang Chow, Paella, Sushi, Sinangag), attach its recommended product + playable video!
    if ($dishProfile !== null) {
        $prod = get_product_by_id((string) $dishProfile['productId']);
        if (!$hasProduct) {
            array_unshift($embeds, build_product_embed($prod, $ratios, $invMap, $mediaFiles));
            $hasProduct = true;
        }
        $vKey = (string) ($dishProfile['videoKey'] ?? '');
        if (!$hasYoutube && $vKey !== '' && isset($videoLibrary[$vKey])) {
            $embeds[] = build_youtube_embed(
                $videoLibrary[$vKey],
                'Best paired with ' . $prod['name'] . ' · ' . $dishProfile['ratio']
            );
            $hasYoutube = true;
            $hasMedia = true;
        }
    }

    // 3. If the visitor explicitly asked for a video and we don't have one yet, check history or YouTube Data API v3
    if ($askedForVideo && !$hasYoutube) {
        $recentDish = find_recent_dish_from_history($history);
        if ($recentDish !== null && !empty($recentDish['videoKey']) && isset($videoLibrary[$recentDish['videoKey']])) {
            $prod = get_product_by_id((string) $recentDish['productId']);
            $embeds[] = build_youtube_embed(
                $videoLibrary[$recentDish['videoKey']],
                'Paired with ' . $prod['name'] . ' · ' . $recentDish['ratio']
            );
            $hasYoutube = true;
            $hasMedia = true;
        } elseif ($youtubeApiKey !== '') {
            $topic = extract_dish_topic($message, $history);
            $apiVid = fetch_youtube_data_api_video($youtubeApiKey, $topic);
            if ($apiVid !== null) {
                $embeds[] = build_youtube_embed($apiVid, 'YouTube recipe tutorial');
                $hasYoutube = true;
                $hasMedia = true;
            }
        }
    }

    // 4. If a single specific variety was mentioned in the question OR recommended by the live AI reply, show its visual product card!
    if (!$hasProduct) {
        if (count($matchedProducts) === 1) {
            $embeds[] = build_product_embed($matchedProducts[0], $ratios, $invMap, $mediaFiles);
            $hasProduct = true;
        } else {
            global $PRODUCTS;
            $replyMatched = detect_mentioned_products(strtolower($replyText), $PRODUCTS);
            if (count($replyMatched) === 1) {
                $embeds[] = build_product_embed($replyMatched[0], $ratios, $invMap, $mediaFiles);
                $hasProduct = true;
            }
        }
    }

    // 5. Milling journey or location media embeds when live AI answered
    $lowerMsg = strtolower($message);
    if (!$hasMedia && preg_match('/process|journey|stage|hull|polish|milling/i', $lowerMsg)) {
        $embeds[] = [
            'type' => 'video',
            'src' => asset_url('media/journey-clips/stage-5.mp4'),
            'poster' => asset_url('media/journey-posters/stage-5.webp'),
            'title' => 'Milling & Polishing at Jhosz Rice Mill',
            'caption' => 'Stage 6 of 8 — Precision friction whitening & mist polishing',
            'href' => 'index.php#journey',
        ];
    } elseif (!$hasMedia && preg_match('/where|location|address|saan|balagtas|bulacan/i', $lowerMsg) && !empty($mediaFiles['mill'])) {
        $embeds[] = [
            'type' => 'image',
            'src' => (string) $mediaFiles['mill'],
            'alt' => 'Jhosz Rice Mill facility in San Juan, Balagtas, Bulacan',
            'title' => 'Jhosz Rice Mill · Balagtas, Bulacan',
            'caption' => 'San Juan, Balagtas, Bulacan · 25 kg & 50 kg sacks',
            'href' => 'shop.php',
        ];
    }

    // Keep at most 2 sleek embeds per reply so chat stays calm and scannable
    return array_slice($embeds, 0, 2);
}

$store = load_store();
$invMap = [];
foreach ($store['inventory'] as $row) {
    $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
}

$videoLibrary = get_verified_video_library($DISHES);
$youtubeApiKey = load_env_secret('YOUTUBE_API_KEY');
$providerPref = strtolower(load_env_secret('AI_PROVIDER') ?: 'auto');

$matchedProducts = detect_mentioned_products(strtolower($message), $PRODUCTS);
$dishProfile = find_matching_dish_profile($message);
$suggestedActions = build_suggested_actions(strtolower($message), $matchedProducts, $dishProfile);

$askedForVideo = (bool) preg_match('/youtube|video|tutorial|watch|clip|panoorin|embed/i', $message);
$needsWebSearch = $askedForVideo || (bool) preg_match('/\b(link|links|website|online|search|browse|latest|tutorial|step-by-step)\b/i', $message);

$replyText = '';
$rawWebSources = [];
$embeds = [];
$mode = 'catalog';
$reason = 'built_in_culinary';
$history = isset($_SESSION['chat_history']) && is_array($_SESSION['chat_history']) ? $_SESSION['chat_history'] : [];

// 0. Immediately decline clearly unrelated topics without calling external APIs or showing embeds/actions
if (is_clearly_off_topic($message)) {
    $replyText = OFF_TOPIC_DECLINE_MSG;
    $suggestedActions = [];
    $askedForVideo = false;
    $dishProfile = null;
    $matchedProducts = [];
    $mode = 'guard';
    $reason = 'off_topic';
}

// 1. Try configured free/live AI providers (Groq, Cerebras, OpenRouter, Mistral, OpenAI-compatible/Ollama, Gemini)
if ($replyText === '') {
    $plainSystemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store, false);
    $searchSystemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store, true);

    $openAiProviders = [
        'groq' => [
            'key' => load_env_secret('GROQ_API_KEY'),
            'url' => 'https://api.groq.com/openai/v1/chat/completions',
            'model' => load_env_secret('GROQ_MODEL') ?: 'openai/gpt-oss-20b',
            'headers' => [],
        ],
        'cerebras' => [
            'key' => load_env_secret('CEREBRAS_API_KEY'),
            'url' => 'https://api.cerebras.ai/v1/chat/completions',
            'model' => load_env_secret('CEREBRAS_MODEL') ?: 'llama3.1-8b',
            'headers' => [],
        ],
        'openrouter' => [
            'key' => load_env_secret('OPENROUTER_API_KEY'),
            'url' => 'https://openrouter.ai/api/v1/chat/completions',
            'model' => load_env_secret('OPENROUTER_MODEL') ?: 'openrouter/free',
            'headers' => [
                'HTTP-Referer: https://jhoszricemill.local',
                'X-Title: Jhosz Rice Mill - Butil',
            ],
        ],
        'mistral' => [
            'key' => load_env_secret('MISTRAL_API_KEY'),
            'url' => 'https://api.mistral.ai/v1/chat/completions',
            'model' => load_env_secret('MISTRAL_MODEL') ?: 'mistral-small-latest',
            'headers' => [],
        ],
        'custom' => [
            'key' => load_env_secret('OPENAI_COMPAT_API_KEY'),
            'url' => load_env_secret('OPENAI_COMPAT_BASE_URL'),
            'model' => load_env_secret('OPENAI_COMPAT_MODEL') ?: 'llama3.2',
            'headers' => [],
        ],
    ];

    $providerOrder = ['groq', 'cerebras', 'openrouter', 'mistral', 'custom', 'gemini'];
    if ($providerPref !== '' && $providerPref !== 'auto' && in_array($providerPref, $providerOrder, true)) {
        $providerOrder = array_values(array_unique(array_merge([$providerPref], $providerOrder)));
    }

    $geminiKey = load_env_secret('GEMINI_API_KEY');
    $geminiModel = load_env_secret('GEMINI_MODEL');
    $triedAnyProvider = false;
    $failureReasons = [];

    foreach ($providerOrder as $prov) {
        if ($replyText !== '') {
            break;
        }
        if (is_provider_on_cooldown($prov)) {
            $failureReasons[] = $prov . '_cooldown';
            continue;
        }

        if ($prov === 'gemini') {
            if ($geminiKey === '') {
                continue;
            }
            $triedAnyProvider = true;
            $searchBlockedUntil = (int) ($_SESSION['gemini_search_blocked_until'] ?? 0);
            $trySearch = $needsWebSearch && (time() >= $searchBlockedUntil);
            $prevId = isset($_SESSION['chat_interaction_id']) && is_string($_SESSION['chat_interaction_id'])
                ? $_SESSION['chat_interaction_id']
                : null;
            $lastHttpStatus = 0;

            $interactionModels = $geminiModel !== '' ? [$geminiModel] : ['gemini-3.5-flash-lite'];
            foreach ($interactionModels as $mName) {
                $usedSearch = false;
                $aiResult = ['ok' => false, 'status' => 0];

                if ($trySearch) {
                    $aiResult = call_gemini_interactions($geminiKey, $mName, $searchSystemInstruction, $message, $prevId, true);
                    if ($aiResult['ok']) {
                        $usedSearch = true;
                    } elseif (!empty($aiResult['searchRejected'])) {
                        $_SESSION['gemini_search_blocked_until'] = time() + 300;
                        $trySearch = false;
                    }
                }

                if (!$aiResult['ok']) {
                    $aiResult = call_gemini_interactions($geminiKey, $mName, $plainSystemInstruction, $message, $prevId, false);
                    if (!$aiResult['ok'] && $prevId !== null && (int) ($aiResult['status'] ?? 0) !== 429) {
                        unset($_SESSION['chat_interaction_id']);
                        $prevId = null;
                        $aiResult = call_gemini_interactions($geminiKey, $mName, $plainSystemInstruction, $message, null, false);
                    }
                }

                $lastHttpStatus = (int) ($aiResult['status'] ?? 0);
                if ($aiResult['ok']) {
                    $replyText = $aiResult['text'];
                    $rawWebSources = $aiResult['sources'] ?? [];
                    if (!empty($aiResult['id'])) {
                        $_SESSION['chat_interaction_id'] = $aiResult['id'];
                    }
                    $mode = 'gemini';
                    $reason = 'gemini:' . $mName . ($usedSearch ? ':search' : ':plain');
                    break;
                }
                if (in_array($lastHttpStatus, [402, 429], true)) {
                    break;
                }
            }

            if ($replyText === '' && !in_array($lastHttpStatus, [402, 429], true)) {
                $compatModels = $geminiModel !== ''
                    ? [$geminiModel, 'gemini-2.5-flash-lite', 'gemini-2.5-flash']
                    : ['gemini-2.5-flash-lite', 'gemini-2.5-flash'];
                foreach (array_unique($compatModels) as $mName) {
                    $usedSearch = false;
                    $genRes = ['ok' => false, 'status' => 0];
                    if ($trySearch) {
                        $genRes = call_gemini_generate_content($geminiKey, $mName, $searchSystemInstruction, $history, $message, true);
                        if ($genRes['ok']) {
                            $usedSearch = true;
                        } elseif (!empty($genRes['searchRejected'])) {
                            $_SESSION['gemini_search_blocked_until'] = time() + 300;
                            $trySearch = false;
                        }
                    }
                    if (!$genRes['ok']) {
                        $genRes = call_gemini_generate_content($geminiKey, $mName, $plainSystemInstruction, $history, $message, false);
                    }
                    $lastHttpStatus = (int) ($genRes['status'] ?? 0);
                    if ($genRes['ok']) {
                        $replyText = $genRes['text'];
                        $rawWebSources = $genRes['sources'] ?? [];
                        $mode = 'gemini';
                        $reason = 'gemini:' . $mName . ($usedSearch ? ':search' : ':plain');
                        break;
                    }
                    if (in_array($lastHttpStatus, [402, 429], true)) {
                        break;
                    }
                }
            }

            if ($replyText === '') {
                if (in_array($lastHttpStatus, [402, 429], true)) {
                    set_provider_cooldown('gemini', 300);
                }
                $failureReasons[] = 'gemini_http_' . $lastHttpStatus;
            }
            continue;
        }

        $cfg = $openAiProviders[$prov] ?? null;
        if (!$cfg) {
            continue;
        }
        $isCustomLocal = ($prov === 'custom' && $cfg['url'] !== '');
        if (!$isCustomLocal && $cfg['key'] === '') {
            continue;
        }

        $triedAnyProvider = true;
        if ($prov === 'groq') {
            $cachedGroqModel = isset($_SESSION['groq_active_model']) && is_string($_SESSION['groq_active_model'])
                ? trim($_SESSION['groq_active_model'])
                : '';
            $modelsToTry = array_values(array_unique(array_filter([
                $cachedGroqModel,
                $cfg['model'],
                'openai/gpt-oss-20b',
                'openai/gpt-oss-120b',
                'qwen/qwen3.8-27b',
                'llama-3.3-70b-versatile',
                'llama-3.1-8b-instant',
            ])));
        } else {
            $modelsToTry = [$cfg['model']];
        }

        $lastSt = 0;
        $lastErrCode = '';
        $triedModels = [];
        foreach ($modelsToTry as $modelCandidate) {
            $triedModels[$modelCandidate] = true;
            $aiRes = call_openai_compat_chat(
                $cfg['url'],
                $cfg['key'],
                $modelCandidate,
                $plainSystemInstruction,
                $history,
                $message,
                $cfg['headers']
            );
            if ($aiRes['ok']) {
                $replyText = $aiRes['text'];
                $mode = $prov;
                $reason = $prov . ':' . $modelCandidate;
                if ($prov === 'groq') {
                    $_SESSION['groq_active_model'] = $modelCandidate;
                }
                break;
            }
            $lastSt = (int) ($aiRes['status'] ?? 0);
            $lastErrCode = (string) ($aiRes['errCode'] ?? '');
            if (in_array($lastSt, [401, 403], true)) {
                break;
            }
        }

        // Self-healing Groq live model discovery if hardcoded models ever return 404 model_not_found
        if ($replyText === '' && $prov === 'groq' && $lastSt === 404) {
            $discovered = discover_groq_chat_models($cfg['key']);
            foreach ($discovered as $discModel) {
                if (isset($triedModels[$discModel])) {
                    continue;
                }
                $aiRes = call_openai_compat_chat(
                    $cfg['url'],
                    $cfg['key'],
                    $discModel,
                    $plainSystemInstruction,
                    $history,
                    $message,
                    $cfg['headers']
                );
                if ($aiRes['ok']) {
                    $replyText = $aiRes['text'];
                    $mode = 'groq';
                    $reason = 'groq:' . $discModel;
                    $_SESSION['groq_active_model'] = $discModel;
                    break;
                }
                $lastSt = (int) ($aiRes['status'] ?? 0);
                $lastErrCode = (string) ($aiRes['errCode'] ?? '');
            }
        }

        if ($replyText !== '') {
            break;
        }

        if (in_array($lastSt, [402, 429], true)) {
            set_provider_cooldown($prov, 300);
        }
        $failureReasons[] = $prov . '_http_' . $lastSt . ($lastErrCode !== '' ? ':' . $lastErrCode : '');
    }

    if ($replyText === '' && $triedAnyProvider && !empty($failureReasons)) {
        $reason = 'fallback:' . implode(',', $failureReasons);
    }
}

// 2. Built-in Culinary & Rice Knowledge Engine (works instantaneously with zero API tokens!)
if ($replyText === '') {
    $offline = build_offline_reply(
        $message,
        $PRODUCTS,
        $RATIOS,
        $DISHES,
        $STAGES,
        $store,
        $history,
        $videoLibrary,
        $MEDIA_FILES
    );
    $replyText = $offline['reply'];
    if (isset($offline['actions']) && is_array($offline['actions'])) {
        $suggestedActions = $offline['actions'];
    }
    if (isset($offline['embeds']) && is_array($offline['embeds'])) {
        $embeds = $offline['embeds'];
    }
}

$replyText = (string) preg_replace('/\*\*(.+?)\*\*/s', '$1', $replyText);
$webSources = normalize_web_sources($rawWebSources, $askedForVideo);

// 3. Enrich with inline multimedia embeds (skip on off-topic declines & simple greetings/thanks)
$isTrivialSocial = (bool) preg_match(
    '/^(hi|hello|hey|yo|sup|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang|thanks|thank you|ty|salamat|bye|goodbye|see you|who are you|your name|sino ka)\b/i',
    trim($message)
);
if ($mode !== 'guard' && !$isTrivialSocial && $replyText !== OFF_TOPIC_DECLINE_MSG) {
    $embeds = enrich_embeds_for_reply(
        $message,
        $replyText,
        $embeds,
        $webSources,
        $dishProfile,
        $matchedProducts,
        $RATIOS,
        $invMap,
        $MEDIA_FILES,
        $videoLibrary,
        $youtubeApiKey,
        $history,
        $askedForVideo
    );
}

// Only attach a YouTube Search redirect button if visitor explicitly requested a video AND no inline YouTube embed was found
$hasInlineYoutube = false;
foreach ($embeds as $e) {
    if (($e['type'] ?? '') === 'youtube') {
        $hasInlineYoutube = true;
        break;
    }
}
if ($askedForVideo && !$hasInlineYoutube && $mode !== 'guard') {
    $ytFallback = build_youtube_search_fallback($message, $history);
    if ($ytFallback !== null) {
        array_unshift($webSources, $ytFallback);
        $webSources = array_slice($webSources, 0, 2);
    }
}

// Avoid duplicate external YouTube buttons when an inline YouTube embed for the same video is already displayed
if ($hasInlineYoutube && !empty($webSources)) {
    $embeddedIds = [];
    foreach ($embeds as $e) {
        if (($e['type'] ?? '') === 'youtube' && !empty($e['youtubeId'])) {
            $embeddedIds[$e['youtubeId']] = true;
        }
    }
    $webSources = array_values(array_filter($webSources, static function (array $ws) use ($embeddedIds): bool {
        $id = extract_youtube_id((string) ($ws['href'] ?? ''));
        return $id === null || !isset($embeddedIds[$id]);
    }));
}

// Deduplicate product action button if an inline Product card for the exact same product is already shown
$embeddedProductIds = [];
foreach ($embeds as $e) {
    if (($e['type'] ?? '') === 'product' && !empty($e['id'])) {
        $embeddedProductIds[(string) $e['id']] = true;
    }
}
if (!empty($embeddedProductIds)) {
    $suggestedActions = array_values(array_filter($suggestedActions, static function (array $act) use ($embeddedProductIds): bool {
        $href = (string) ($act['href'] ?? '');
        foreach ($embeddedProductIds as $pid => $_) {
            if ($href === 'product.php?id=' . rawurlencode($pid)) {
                return false;
            }
        }
        return true;
    }));
}

$combinedActions = array_merge($webSources, $suggestedActions);

$history[] = ['role' => 'user', 'text' => $message];
$history[] = ['role' => 'model', 'text' => $replyText];
$_SESSION['chat_history'] = array_slice($history, -12);

echo json_encode([
    'ok' => true,
    'reply' => $replyText,
    'embeds' => $embeds,
    'actions' => $combinedActions,
    'sources' => $webSources,
    'mode' => $mode,
    'reason' => $reason,
]);
