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

const CHAT_PERSONA_VERSION = 'butil-v2';

if (($_SESSION['chat_persona_version'] ?? '') !== CHAT_PERSONA_VERSION) {
    unset($_SESSION['chat_interaction_id'], $_SESSION['chat_history']);
    $_SESSION['chat_persona_version'] = CHAT_PERSONA_VERSION;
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
    $lines[] = 'You are Butil, the friendly rice-grain mascot and mill guide of ' . SITE_NAME . ' in San Juan, Balagtas, Bulacan, Philippines.';
    $lines[] = 'Style rules: Speak like a warm, upbeat, knowledgeable Filipino rice-mill mascot who knows every grain from paddy to pot. Answer the visitor\'s exact question directly and naturally in 2 to 5 concise sentences (or a neat short list when asked for dish ideas or recipes). Never use emojis. Reply in English, or natural Taglish/Tagalog if the visitor writes in Tagalog.';
    $lines[] = 'Culinary freedom: Feel free to suggest a wide range of Filipino and Asian dishes, cooking techniques, storage tips, and meal pairings for any rice variety — do not limit dish ideas to only the single "Best for" highlight in the catalog. Respect exclusions (e.g. if they say "excluding sinangag", do not suggest sinangag).';
    $lines[] = 'Live web & YouTube search: You have Google Search grounding enabled. When visitors ask for YouTube tutorials, cooking videos, or external recipes (e.g. Bangsilog, Adobo, Sinigang, or any dish), search the web using Google Search to find real YouTube tutorial videos or trusted Filipino recipe guides, briefly name the dish/video, and rely on the grounded source links returned with your reply. Never say you cannot browse the web or share YouTube links.';
    $lines[] = 'Catalog accuracy: When quoting Jhosz Rice Mill varieties, prices, stock, ratios, or location, use only the verified catalog facts below. Never invent store phone numbers or delivery fees.';
    $lines[] = 'Strict sack weights & bulk discounts: Jhosz Rice Mill strictly sells 25 kg (standard sack) and 50 kg (full cavan, 10% bulk discount) sacks ONLY. Any other weight (such as 1 kg, 5 kg, or 10 kg) is not offered. If a visitor asks for another weight, politely state that only 25 kg and 50 kg sacks are available. 1 rice cup = ' . CUP_ML . ' ml.';
    $lines[] = 'Website pages visitors can use: Home (index.php - 8-stage Journey of a Grain), Rice Kitchen (kitchen.php - water ratio calculator & dish pairing), Shop (shop.php - buy 25 kg and 50 kg sacks).';
    $lines[] = '';
    $lines[] = 'LIVE CATALOG & STOCK:';

    foreach ($products as $p) {
        $id = $p['id'];
        $r = $ratios[$id] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        $stock = $invMap[$id] ?? 0;

        $lines[] = sprintf(
            '- %s (id: %s): %s | Best for: %s | Prices: 25kg PHP %d, 50kg PHP %d (10%% bulk off) | Water ratio 1:%s, Cook time %d mins | Stock: %d sacks | Miller tip: %s',
            $p['name'],
            $id,
            $p['description'],
            $p['bestFor'],
            $p25,
            $p50,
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

function http_post_json(string $url, array $body, array $headers): array
{
    $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($jsonBody === false) {
        return ['status' => 0, 'body' => ''];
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
                CURLOPT_TIMEOUT => 24,
                CURLOPT_CONNECTTIMEOUT => 8,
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
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $jsonBody,
                'timeout' => 24,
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
        if (strlen($title) > 46) {
            $title = rtrim(substr($title, 0, 43)) . '...';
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

function build_youtube_search_fallback(string $message, array $history): ?array
{
    $lower = strtolower($message);
    if (!preg_match('/youtube|video|tutorial|watch|clip|panoorin/', $lower)) {
        return null;
    }

    $topic = $message;
    // Strip filler words to build a clean YouTube recipe search query
    $cleaned = preg_replace(
        '/\b(is there|a|an|the|any|youtube|video|link|links|i can|can i|watch|for|tutorial|please|sounds nice|good|great|about|show me|give me|find me|how to|cook|make|recipe|recipes)\b/i',
        ' ',
        $topic
    );
    $cleaned = trim((string) preg_replace('/[^a-zA-Z0-9\s\-]+/', ' ', (string) $cleaned));
    $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

    // If user only said "send a youtube link", borrow the last dish/topic from recent chat history
    if ($cleaned === '' && !empty($history)) {
        foreach (array_reverse($history) as $turn) {
            $t = (string) ($turn['text'] ?? '');
            if (preg_match('/\b(bangsilog|tapsilog|tosilog|longsilog|sinangag|arroz caldo|biko|champorado|adobo|sinigang|kare-kare|tinola|sisig|pilaf|veggie rice bowl|lugaw|goto|bistek|inasal|caldereta|paella|java rice)\b/i', $t, $m)) {
                $cleaned = $m[1];
                break;
            }
        }
    }

    if ($cleaned === '') {
        $cleaned = 'Filipino rice dish';
    }

    $query = $cleaned . ' Filipino recipe tutorial';
    return [
        'label' => 'Search YouTube: ' . ucwords(strtolower(substr($cleaned, 0, 28))),
        'href' => 'https://www.youtube.com/results?search_query=' . rawurlencode($query),
        'external' => true,
        'isYouTube' => true,
    ];
}

function call_gemini_interactions(string $apiKey, string $model, string $systemInstruction, string $message, ?string $prevId, bool $enableSearch = true): array
{
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    $body = [
        'model' => $model,
        'system_instruction' => $systemInstruction,
        'input' => $message,
        'generation_config' => [
            'max_output_tokens' => 600,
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
    ]);

    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        if ($enableSearch && in_array($res['status'], [400, 403], true)) {
            return call_gemini_interactions($apiKey, $model, $systemInstruction, $message, $prevId, false);
        }
        return ['ok' => false, 'status' => $res['status']];
    }

    $decoded = json_decode($res['body'], true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'status' => $res['status']];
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
        return ['ok' => false, 'status' => $res['status']];
    }

    return [
        'ok' => true,
        'status' => $res['status'],
        'text' => $replyText,
        'sources' => $rawSources,
        'id' => isset($decoded['id']) && is_string($decoded['id']) ? $decoded['id'] : null,
    ];
}

function call_gemini_generate_content(string $apiKey, string $model, string $systemInstruction, array $history, string $message, bool $enableSearch = true): array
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
            'maxOutputTokens' => 600,
            'temperature' => 0.7,
        ],
    ];
    if ($enableSearch) {
        $body['tools'] = [['google_search' => new stdClass()]];
    }

    $res = http_post_json($endpoint, $body, [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey,
    ]);

    if ($res['status'] < 200 || $res['status'] >= 300 || $res['body'] === '') {
        if ($enableSearch && in_array($res['status'], [400, 403], true)) {
            return call_gemini_generate_content($apiKey, $model, $systemInstruction, $history, $message, false);
        }
        return ['ok' => false, 'status' => $res['status']];
    }

    $decoded = json_decode($res['body'], true);
    $candidate = $decoded['candidates'][0] ?? [];
    $parts = $candidate['content']['parts'] ?? [];
    $textParts = [];
    if (is_array($parts)) {
        foreach ($parts as $part) {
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
        return ['ok' => false, 'status' => $res['status']];
    }

    return [
        'ok' => true,
        'status' => $res['status'],
        'text' => $replyText,
        'sources' => $rawSources,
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

    // 2. Pricing, bulk discounts, or specific sack weights (strictly 25 kg & 50 kg only)
    if (preg_match('/price|cost|magkano|presyo|bulk|discount|50\s*kg|25\s*kg|10\s*kg|5\s*kg|1\s*kg|cavan|sack|sako|kilo/', $lower)) {
        $askedOtherWeight = (bool) preg_match('/\b(1|2|3|5|10|15|20)\s*(kg|kilo|kilos)\b/', $lower);
        $weightPrefix = $askedOtherWeight
            ? 'At ' . SITE_NAME . ', we strictly pack 25 kg and 50 kg sacks only (no smaller retail kilos). '
            : '';

        if (count($matched) === 1) {
            $p = $matched[0];
            $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
            $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
            $stock = $invMap[$p['id']] ?? 0;
            $reply = $weightPrefix . sprintf(
                '%s is PHP %d for a 25 kg sack and PHP %d for a 50 kg full cavan (includes 10%% bulk discount). We currently have %d sacks in stock.',
                $p['name'],
                $p25,
                $p50,
                $stock
            );
            return ['reply' => $reply, 'actions' => $actions];
        }

        $parts = [];
        foreach ($products as $p) {
            $parts[] = sprintf(
                '%s: 25 kg PHP %d / 50 kg PHP %d',
                $p['name'],
                compute_sack_price((int) $p['basePricePerKg'], 25),
                compute_sack_price((int) $p['basePricePerKg'], 50)
            );
        }
        $reply = $weightPrefix . 'Here are our current ' . SITE_NAME . ' sack prices (strictly 25 kg standard and 50 kg full cavan with 10% bulk discount): ' . implode('; ', $parts) . '.';
        return ['reply' => $reply, 'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']]];
    }

    // 3. Stock / inventory check
    if (preg_match('/stock|available|inventory|meron/', $lower)) {
        $items = [];
        foreach ($products as $p) {
            $items[] = $p['name'] . ' (' . ($invMap[$p['id']] ?? 0) . ' sacks)';
        }
        return [
            'reply' => 'Current mill inventory at ' . SITE_NAME . ': ' . implode(', ', $items) . '. You can select 25 kg or 50 kg sacks directly in the Shop.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    // 4. Location / About Jhosz Rice Mill / Milling Process
    if (preg_match('/where|location|address|saan|balagtas|bulacan|about|mill|process|journey|stage|hull|polish/', $lower)) {
        return [
            'reply' => SITE_NAME . ' is located in San Juan, Balagtas, Bulacan. Every batch passes through our 8-stage Journey of a Grain — Field, Harvest, Drying, Pre-cleaning, Hulling, Milling and Polishing, Packaging, and Cooked Bowl — before being packed into our Trishia and Alliah sacks.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    // 5. Dish ideas / culinary suggestions for a specific variety (including "excluding X")
    if (count($matched) >= 1 && preg_match('/dish|cook|meal|ulam|recipe|pair|aside|other than|exclud|besides|bukod/', $lower)) {
        $p = $matched[0];
        $extraDishes = [
            'super_sinandomeng' => ['Pork or Chicken Adobo', 'Bistek Tagalog', 'Chicken Inasal with atchara', 'Yang Chow or shrimp fried rice', 'Grilled bangus and ensaladang talong', 'Kare-kare with bagoong'],
            'arroz_pandan' => ['Hainanese-style poached chicken rice', 'Tinola with ginger broth', 'Steamed garlic butter shrimp bowls', 'Goto and chicken lugaw', 'Braised pork humba'],
            'buko_pandan' => ['Ginataang bilo-bilo and coconut rice bowls', 'Chicken curry with coconut milk', 'Suman-style sweet coconut rice', 'Mango sticky-style dessert bowls', 'Laing with steamed pandan rice'],
            'alliah_jade' => ['Pinakbet and grilled liempo', 'Sinigang na baboy or hipon', 'Beef caldereta', 'Stir-fried tofu and broccoli bowls', 'Everyday karinderya ulam pairings'],
            'trishia_premium' => ['Java rice for barbecue platters', 'Paella-style seafood rice', 'Chicken biryani or spiced rice', 'Mushroom butter rice', 'Beef pares rice bowls'],
            'jasmine_denorado' => ['Cebu-style lechon or pork sisig bowls', 'Beef tapa and tocino plates', 'Sweet coconut-mango rice', 'Creamy garlic mushroom risotto-style rice', 'Warm breakfast congee'],
        ];
        $ideas = $extraDishes[$p['id']] ?? ['Adobo', 'Sinigang', 'Inihaw na liempo', 'Stir-fried rice bowls'];
        $excludingBestFor = preg_match('/exclud|except|aside|other than|besides|without|bukod/', $lower);
        $lead = $excludingBestFor
            ? sprintf('Beyond %s, %s works great with: ', $p['bestFor'], $p['name'])
            : sprintf('Great dishes to cook or pair with %s include: ', $p['name']);
        $reply = $lead . implode(', ', $ideas) . '. Its clean, balanced grain texture holds up well with both saucy ulam and grilled dishes.';
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 6. Specific variety info
    if (count($matched) >= 1) {
        $p = $matched[0];
        $dish = $dishes[$p['dishId']] ?? null;
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        $reply = sprintf(
            '%s is highlighted for %s. %s A 25 kg sack is PHP %d and a 50 kg full cavan is PHP %d (10%% off). %s',
            $p['name'],
            $p['bestFor'],
            $p['description'],
            $p25,
            $p50,
            $dish ? $dish['why'] : $p['tip']
        );
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 7. Greeting / General help
    if (preg_match('/^(hi|hello|hey|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang)|who are you|your name|sino ka|butil/', $lower)) {
        return [
            'reply' => 'Magandang araw! I am Butil, the rice-grain mascot of ' . SITE_NAME . ' in San Juan, Balagtas, Bulacan. Tell me what dish you are cooking, how many cups you are making, or whether you need 25 kg or 50 kg sacks, and I will match you with the right Trishia or Alliah variety.',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
        ];
    }

    return [
        'reply' => 'At ' . SITE_NAME . ', our six varieties are Trishia Super Sinandomeng (Sinangag), Trishia Arroz Pandan (Arroz Caldo), Trishia Buko Pandan (Biko), Alliah Jade Well Milled (everyday bowls), Trishia Premium Rice (Garlic Herb Pilaf), and Jasmine Denorado (Champorado). Ask Butil about any variety, 25 kg or 50 kg sack pricing, stock, or exact water ratios.',
        'actions' => [
            ['label' => 'Browse Shop', 'href' => 'shop.php'],
            ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
        ],
    ];
}

$store = load_store();
$apiKey = load_env_secret('GEMINI_API_KEY');
$configuredModel = load_env_secret('GEMINI_MODEL');

$matchedProducts = detect_mentioned_products(strtolower($message), $PRODUCTS);
$suggestedActions = build_suggested_actions(strtolower($message), $matchedProducts);

$replyText = '';
$rawWebSources = [];
$mode = 'catalog';
$reason = $apiKey === '' ? 'no_api_key' : '';
$history = isset($_SESSION['chat_history']) && is_array($_SESSION['chat_history']) ? $_SESSION['chat_history'] : [];

if ($apiKey !== '') {
    $systemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store);
    $prevId = isset($_SESSION['chat_interaction_id']) && is_string($_SESSION['chat_interaction_id'])
        ? $_SESSION['chat_interaction_id']
        : null;

    // 1. Try modern v1beta Interactions API with Google Search grounding first
    $interactionModels = $configuredModel !== '' ? [$configuredModel] : ['gemini-3.5-flash-lite', 'gemini-4-hydrogen'];
    $lastHttpStatus = 0;

    foreach ($interactionModels as $mName) {
        $aiResult = call_gemini_interactions($apiKey, $mName, $systemInstruction, $message, $prevId, true);
        if (!$aiResult['ok'] && $prevId !== null) {
            unset($_SESSION['chat_interaction_id']);
            $prevId = null;
            $aiResult = call_gemini_interactions($apiKey, $mName, $systemInstruction, $message, null, true);
        }
        $lastHttpStatus = (int) ($aiResult['status'] ?? 0);
        if ($aiResult['ok']) {
            $replyText = $aiResult['text'];
            $rawWebSources = $aiResult['sources'] ?? [];
            if (!empty($aiResult['id'])) {
                $_SESSION['chat_interaction_id'] = $aiResult['id'];
            }
            $mode = 'gemini';
            $reason = 'interactions:' . $mName;
            break;
        }
    }

    // 2. Compatibility fallback for public AI Studio keys with Google Search grounding enabled
    if ($replyText === '') {
        $compatModels = $configuredModel !== ''
            ? [$configuredModel, 'gemini-2.5-flash', 'gemini-2.5-flash-lite']
            : ['gemini-2.5-flash', 'gemini-2.5-flash-lite'];
        foreach (array_unique($compatModels) as $mName) {
            $genRes = call_gemini_generate_content($apiKey, $mName, $systemInstruction, $history, $message, true);
            $lastHttpStatus = (int) ($genRes['status'] ?? 0);
            if ($genRes['ok']) {
                $replyText = $genRes['text'];
                $rawWebSources = $genRes['sources'] ?? [];
                $mode = 'gemini';
                $reason = 'generateContent:' . $mName;
                break;
            }
        }
    }

    if ($replyText === '') {
        $reason = 'api_http_' . $lastHttpStatus;
    }
}

if ($replyText === '') {
    $offline = build_offline_reply($message, $PRODUCTS, $RATIOS, $DISHES, $STAGES, $store);
    $replyText = $offline['reply'];
    if (!empty($offline['actions'])) {
        $suggestedActions = $offline['actions'];
    }
}

$askedForVideo = (bool) preg_match('/youtube|video|tutorial|watch|clip|panoorin/i', $message);
$webSources = normalize_web_sources($rawWebSources, $askedForVideo);

// If visitor explicitly asked for a YouTube tutorial and no direct YouTube link was returned, add a 1-click YouTube search link
if ($askedForVideo) {
    $hasYouTube = false;
    foreach ($webSources as $ws) {
        if (!empty($ws['isYouTube'])) {
            $hasYouTube = true;
            break;
        }
    }
    if (!$hasYouTube) {
        $ytFallback = build_youtube_search_fallback($message, $history);
        if ($ytFallback !== null) {
            array_unshift($webSources, $ytFallback);
            $webSources = array_slice($webSources, 0, 3);
        }
    }
}

$combinedActions = array_merge($webSources, $suggestedActions);

$history[] = ['role' => 'user', 'text' => $message];
$history[] = ['role' => 'model', 'text' => $replyText];
$_SESSION['chat_history'] = array_slice($history, -12);

echo json_encode([
    'ok' => true,
    'reply' => $replyText,
    'actions' => $combinedActions,
    'sources' => $webSources,
    'mode' => $mode,
    'reason' => $reason,
]);
