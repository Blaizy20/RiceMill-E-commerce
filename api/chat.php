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

if (($payload['action'] ?? '') === 'reset') {
    unset($_SESSION['chat_interaction_id'], $_SESSION['chat_history']);
    echo json_encode(['ok' => true]);
    exit;
}

$message = trim((string) ($payload['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter a message.']);
    exit;
}

if (strlen($message) > 500) {
    $message = function_exists('mb_substr') ? mb_substr($message, 0, 500) : substr($message, 0, 500);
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
    $candidates = [
        getenv($key),
        $_ENV[$key] ?? false,
        $_SERVER[$key] ?? false,
    ];
    foreach ($candidates as $val) {
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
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
                    return trim($v, " \t\n\r\0\x0B\"'");
                }
            }
        }
    }

    $phpConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ai-config.php';
    if (is_file($phpConfig)) {
        $cfg = @include $phpConfig;
        if (is_array($cfg) && !empty($cfg[$key]) && is_string($cfg[$key])) {
            return trim($cfg[$key]);
        }
    }

    return '';
}

function build_catalog_context(array $products, array $ratios, array $dishes, array $stages, array $store): string
{
    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    $lines = [];
    $lines[] = 'You are the Jhosz Mill Guide, a warm, knowledgeable rice mill assistant for ' . SITE_NAME . ' located in San Juan, Balagtas, Bulacan, Philippines.';
    $lines[] = 'Style rules: Be helpful, concise (2 to 5 sentences unless asked for a full recipe), practical, and professional. Never use emojis. Reply in English, or in natural Taglish/Tagalog if the visitor writes in Tagalog.';
    $lines[] = 'Only quote varieties, prices, stock, ratios, and details from the catalog below. Never invent products, phone numbers, or delivery fees not listed here.';
    $lines[] = 'Bulk sack discounts: 1 kg and 5 kg are standard price; 10 kg gets 5% off; 25 kg gets 10% off. 1 rice cup = ' . CUP_ML . ' ml.';
    $lines[] = 'Website pages visitors can use: Home (index.php - 8-stage Journey of a Grain), Rice Kitchen (kitchen.php - water ratio calculator & dish pairing), Shop (shop.php - buy 1/5/10/25 kg sacks).';
    $lines[] = '';
    $lines[] = 'LIVE CATALOG & STOCK:';

    foreach ($products as $p) {
        $id = $p['id'];
        $r = $ratios[$id] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $p1 = compute_sack_price((int) $p['basePricePerKg'], 1);
        $p5 = compute_sack_price((int) $p['basePricePerKg'], 5);
        $p10 = compute_sack_price((int) $p['basePricePerKg'], 10);
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $stock = $invMap[$id] ?? 0;

        $lines[] = sprintf(
            '- %s (id: %s): %s | Best for: %s | Prices: 1kg PHP %d, 5kg PHP %d, 10kg PHP %d (5%% off), 25kg PHP %d (10%% off) | Water ratio 1:%s, Cook time %d mins | Stock: %d sacks | Miller tip: %s',
            $p['name'],
            $id,
            $p['description'],
            $p['bestFor'],
            $p1,
            $p5,
            $p10,
            $p25,
            (string) $r['ratio'],
            (int) $r['cookMinutes'],
            $stock,
            $p['tip']
        );
    }

    $lines[] = '';
    $lines[] = 'TEXTURE ADJUSTMENTS: Fluffy (+0), Soft (+0.15 cups water per cup rice), Sticky (-0.10 cups water per cup rice).';
    $lines[] = 'PAIRED DISHES:';
    foreach ($dishes as $d) {
        $lines[] = '- ' . $d['name'] . ' with ' . $d['varietyName'] . ': ' . $d['why'];
    }

    $stageNames = array_map(static fn(array $s): string => $s['title'], $stages);
    $lines[] = 'MILLING JOURNEY (8 stages): ' . implode(' -> ', $stageNames) . '.';

    return implode("\n", $lines);
}

function call_gemini_interactions(string $apiKey, string $model, string $systemInstruction, string $message, ?string $prevId): ?array
{
    $endpoint = 'https://generativelanguage.googleapis.com/v1/interactions';
    $body = [
        'model' => $model,
        'system_instruction' => $systemInstruction,
        'input' => $message,
        'generation_config' => [
            'max_output_tokens' => 360,
            'temperature' => 0.6,
        ],
    ];
    if ($prevId !== null && $prevId !== '') {
        $body['previous_interaction_id'] = $prevId;
    }

    $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($jsonBody === false) {
        return null;
    }

    $responseRaw = false;
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                ],
            ]);
            $responseRaw = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nx-goog-api-key: " . $apiKey . "\r\n",
                'content' => $jsonBody,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);
        $responseRaw = @file_get_contents($endpoint, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
    }

    if (!is_string($responseRaw) || $responseRaw === '' || $statusCode < 200 || $statusCode >= 300) {
        return null;
    }

    $decoded = json_decode($responseRaw, true);
    if (!is_array($decoded)) {
        return null;
    }

    $textParts = [];
    if (isset($decoded['steps']) && is_array($decoded['steps'])) {
        foreach ($decoded['steps'] as $step) {
            if (($step['type'] ?? '') === 'model_output' && isset($step['content']) && is_array($step['content'])) {
                foreach ($step['content'] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text']) && is_string($part['text'])) {
                        $textParts[] = $part['text'];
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
        return null;
    }

    return [
        'text' => $replyText,
        'id' => isset($decoded['id']) && is_string($decoded['id']) ? $decoded['id'] : null,
    ];
}

function detect_mentioned_products(string $lower, array $products): array
{
    $keywords = [
        'super_sinandomeng' => ['sinandomeng', 'sinangag', 'fried rice', 'garlic rice', 'silog'],
        'arroz_pandan' => ['arroz pandan', 'arroz caldo', 'lugaw', 'porridge'],
        'buko_pandan' => ['buko pandan', 'biko', 'kakanin', 'coconut'],
        'alliah_jade' => ['alliah', 'jade', 'well milled', 'everyday', 'budget', 'affordable', 'cheapest', 'mura', 'veggie'],
        'trishia_premium' => ['trishia premium', 'pilaf', 'herb'],
        'jasmine_denorado' => ['jasmine', 'denorado', 'champorado', 'cocoa', 'chocolate'],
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

function build_suggested_actions(string $lower, array $matchedProducts): array
{
    $actions = [];
    if (count($matchedProducts) === 1) {
        $p = $matchedProducts[0];
        $actions[] = ['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])];
    }
    if (preg_match('/water|ratio|cook|cups|tubig|luto|recipe|sinangag|arroz|biko|pilaf|champorado|veggie/', $lower)) {
        $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
    }
    if (preg_match('/price|cost|magkano|buy|order|sack|kg|kilo|stock|bulk|discount|shop|bili/', $lower) || count($matchedProducts) > 1) {
        $actions[] = ['label' => 'Browse Shop', 'href' => 'shop.php'];
    }
    return array_slice($actions, 0, 2);
}

function build_offline_reply(string $message, array $products, array $ratios, array $dishes, array $stages, array $store): array
{
    $lower = strtolower($message);
    $matched = detect_mentioned_products($lower, $products);
    $actions = build_suggested_actions($lower, $matched);

    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    // 1. Water ratio / cooking calculator queries
    if (preg_match('/water|ratio|tubig|how to cook|paano.*luto|cups?|takal/', $lower)) {
        $cups = 2;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:cups?|takal|baso)/i', $lower, $m)) {
            $cups = max(1, min(10, (int) round((float) $m[1])));
        }
        $target = $matched[0] ?? $products[0];
        $r = $ratios[$target['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $adj = 0.0;
        $texLabel = 'Fluffy';
        if (str_contains($lower, 'soft') || str_contains($lower, 'malambot')) {
            $adj = 0.15;
            $texLabel = 'Soft';
        } elseif (str_contains($lower, 'sticky') || str_contains($lower, 'malagkit')) {
            $adj = -0.10;
            $texLabel = 'Sticky';
        }
        $finalRatio = round($r['ratio'] + $adj, 2);
        $waterCups = round($cups * $finalRatio, 2);
        $waterMl = (int) round($waterCups * CUP_ML);

        $reply = sprintf(
            'For %d %s of %s (%s texture), use a 1 : %s ratio — that is %s cups of water (%d ml) and about %d minutes of cooking time. Miller tip: %s',
            $cups,
            $cups === 1 ? 'cup' : 'cups',
            $target['name'],
            $texLabel,
            (string) $finalRatio,
            (string) $waterCups,
            $waterMl,
            (int) $r['cookMinutes'],
            $target['tip']
        );
        if (empty($actions)) {
            $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
        }
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 2. Pricing, bulk discounts, or specific sack weights
    if (preg_match('/price|cost|magkano|presyo|bulk|discount|25\s*kg|10\s*kg|5\s*kg|1\s*kg|sack|sako|kilo/', $lower)) {
        if (count($matched) === 1) {
            $p = $matched[0];
            $p1 = compute_sack_price((int) $p['basePricePerKg'], 1);
            $p5 = compute_sack_price((int) $p['basePricePerKg'], 5);
            $p10 = compute_sack_price((int) $p['basePricePerKg'], 10);
            $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
            $stock = $invMap[$p['id']] ?? 0;
            $reply = sprintf(
                '%s is PHP %d (1 kg), PHP %d (5 kg), PHP %d (10 kg, 5%% bulk discount), and PHP %d (25 kg, 10%% bulk discount). We currently have %d sacks in stock.',
                $p['name'],
                $p1,
                $p5,
                $p10,
                $p25,
                $stock
            );
            return ['reply' => $reply, 'actions' => $actions];
        }

        $parts = [];
        foreach ($products as $p) {
            $parts[] = sprintf(
                '%s: PHP %d/kg (25 kg sack PHP %d)',
                $p['name'],
                (int) $p['basePricePerKg'],
                compute_sack_price((int) $p['basePricePerKg'], 25)
            );
        }
        $reply = 'Here are our current Jhosz Rice Mill prices (10 kg sacks save 5%, 25 kg sacks save 10%): ' . implode('; ', $parts) . '.';
        return ['reply' => $reply, 'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']]];
    }

    // 3. Stock / inventory check
    if (preg_match('/stock|available|inventory|meron/', $lower)) {
        $items = [];
        foreach ($products as $p) {
            $items[] = $p['name'] . ' (' . ($invMap[$p['id']] ?? 0) . ' sacks)';
        }
        return [
            'reply' => 'Current mill inventory at Jhosz Rice Mill: ' . implode(', ', $items) . '. You can select 1 kg, 5 kg, 10 kg, or 25 kg sacks directly in the Shop.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    // 4. Location / About Jhosz Rice Mill / Milling Process
    if (preg_match('/where|location|address|saan|balagtas|bulacan|who are you|about|mill|process|journey|stage|hull|polish/', $lower)) {
        return [
            'reply' => SITE_NAME . ' is located in San Juan, Balagtas, Bulacan. Every batch passes through our 8-stage Journey of a Grain — Field, Harvest, Drying, Pre-cleaning, Hulling, Milling and Polishing, Packaging, and Cooked Bowl — before being packed into our Trishia and Alliah sacks.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    // 5. Specific variety or dish match
    if (count($matched) >= 1) {
        $p = $matched[0];
        $dish = $dishes[$p['dishId']] ?? null;
        $p5 = compute_sack_price((int) $p['basePricePerKg'], 5);
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $reply = sprintf(
            '%s is ideal for %s. %s A 5 kg sack is PHP %d and a 25 kg sack is PHP %d (10%% off). %s',
            $p['name'],
            $p['bestFor'],
            $p['description'],
            $p5,
            $p25,
            $dish ? $dish['why'] : $p['tip']
        );
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 6. Greeting / General help
    if (preg_match('/^(hi|hello|hey|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang)/', $lower)) {
        return [
            'reply' => 'Welcome to ' . SITE_NAME . ' in San Juan, Balagtas, Bulacan. I can help you pick the right variety from our Trishia and Alliah lineup, check 1 kg to 25 kg prices, or calculate exact water ratios for your pot. What are you cooking today?',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
        ];
    }

    return [
        'reply' => 'At ' . SITE_NAME . ', our six varieties are Trishia Super Sinandomeng (Sinangag), Trishia Arroz Pandan (Arroz Caldo), Trishia Buko Pandan (Biko), Alliah Jade Well Milled (everyday bowls), Trishia Premium Rice (Garlic Herb Pilaf), and Jasmine Denorado (Champorado). Ask me about any variety, 1–25 kg pricing, stock, or exact water ratios.',
        'actions' => [
            ['label' => 'Browse Shop', 'href' => 'shop.php'],
            ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
        ],
    ];
}

$store = load_store();
$apiKey = load_env_secret('GEMINI_API_KEY');
$model = load_env_secret('GEMINI_MODEL');
if ($model === '') {
    $model = 'gemini-3.5-flash-lite';
}

$matchedProducts = detect_mentioned_products(strtolower($message), $PRODUCTS);
$suggestedActions = build_suggested_actions(strtolower($message), $matchedProducts);

$replyText = '';
$mode = 'catalog';

if ($apiKey !== '') {
    $systemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store);
    $prevId = isset($_SESSION['chat_interaction_id']) && is_string($_SESSION['chat_interaction_id'])
        ? $_SESSION['chat_interaction_id']
        : null;

    $aiResult = call_gemini_interactions($apiKey, $model, $systemInstruction, $message, $prevId);
    // If previous_interaction_id expired, retry once fresh without prevId
    if ($aiResult === null && $prevId !== null) {
        unset($_SESSION['chat_interaction_id']);
        $aiResult = call_gemini_interactions($apiKey, $model, $systemInstruction, $message, null);
    }

    if ($aiResult !== null) {
        $replyText = $aiResult['text'];
        if (!empty($aiResult['id'])) {
            $_SESSION['chat_interaction_id'] = $aiResult['id'];
        }
        $mode = 'gemini';
    }
}

if ($replyText === '') {
    $offline = build_offline_reply($message, $PRODUCTS, $RATIOS, $DISHES, $STAGES, $store);
    $replyText = $offline['reply'];
    if (!empty($offline['actions'])) {
        $suggestedActions = $offline['actions'];
    }
}

echo json_encode([
    'ok' => true,
    'reply' => $replyText,
    'actions' => $suggestedActions,
    'mode' => $mode,
]);
