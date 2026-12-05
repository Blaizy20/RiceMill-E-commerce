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

const CHAT_PERSONA_VERSION = 'butil-v5';

if (($_SESSION['chat_persona_version'] ?? '') !== CHAT_PERSONA_VERSION) {
    unset($_SESSION['chat_interaction_id'], $_SESSION['chat_history'], $_SESSION['gemini_search_blocked_until']);
    $_SESSION['chat_persona_version'] = CHAT_PERSONA_VERSION;
}

if (($payload['action'] ?? '') === 'reset') {
    unset($_SESSION['chat_interaction_id'], $_SESSION['chat_history'], $_SESSION['gemini_search_blocked_until']);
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

function fmt_peso(int $amount): string
{
    return '₱' . number_format($amount);
}

function build_catalog_context(array $products, array $ratios, array $dishes, array $stages, array $store, bool $searchEnabled = true): string
{
    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    $lines = [];
    $lines[] = 'You are Butil, the friendly rice-grain guide of ' . SITE_NAME . ' (San Juan, Balagtas, Bulacan).';
    $lines[] = 'SCOPE & OFF-TOPIC DECLINE: Accommodate general questions about rice, rice varieties, rice cooking (water ratios, stovetop kaldero, rice cookers, rinsing, soaking, fixing mushy/hard/burnt rice, storage, bukbok prevention, leftovers, new-harvest vs aged rice), Filipino/Asian dishes, recipes, meal pairings, and Jhosz Rice Mill (prices, 25/50 kg sacks, stock, milling, Bulacan location). If the visitor asks about anything unrelated to rice, cooking, food, or Jhosz Rice Mill (such as coding, math homework, politics, sports, movies, crypto, general trivia, or medical/legal advice), politely decline in 1 sentence: "Sorry, I can only help with Jhosz Rice Mill, rice varieties, cooking tips, and recipes. Try asking about sack prices, water ratios, or dish ideas!"';
    $lines[] = 'STRICT BREVITY & SPECIFICITY: Be warm but concise. Answer ONLY what the visitor asked—never volunteer unrequested mill background, address, or extra product descriptions. Never use emojis or markdown asterisks (**). Reply in English, or Taglish/Tagalog if they write in Tagalog.';
    $lines[] = 'LENGTH LIMITS BY QUESTION TYPE:';
    $lines[] = '- Greetings ("hi", "hello", "kumusta"): 1 short sentence, max 12 words (e.g., "Hi! I\'m Butil. Need rice prices, water ratios, or dish ideas?").';
    $lines[] = '- Direct facts (price / "hm", stock, water ratio, address): 1–2 crisp sentences, max 30 words. Format prices as ₱1,450 / ₱2,610.';
    $lines[] = '- Dish ideas, tips, or tutorials: 2–3 short sentences or up to 3 brief bullet points, max 50 words.';
    $lines[] = 'Culinary freedom: Suggest any fitting Filipino or Asian dishes and respect exclusions (e.g., if they exclude sinangag, omit sinangag).';
    if ($searchEnabled) {
        $lines[] = 'Live web & YouTube search: Google Search grounding is enabled. When asked for YouTube tutorials or links, search for real tutorials, give 1–2 concise sentences pairing the dish with our best variety, and rely on the grounded links returned. Never claim you cannot browse or invent fake URLs.';
    } else {
        $lines[] = 'YouTube links: When asked for a YouTube video or tutorial link, a clickable YouTube button is automatically attached below your reply. Never say you cannot share links and never invent URLs—just give 1–2 short sentences recommending the matching variety/ratio and point to the button below.';
    }
    $lines[] = 'Catalog rules: Use only verified facts below. Strictly 25 kg (standard) and 50 kg (full cavan, 10% off) sacks ONLY—no 1/5/10 kg packs. 1 cup = ' . CUP_ML . ' ml. Never invent phone numbers or delivery fees.';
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
                CURLOPT_CONNECTTIMEOUT => 6,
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

function http_get_json(string $url, int $timeoutSec = 6): array
{
    $responseRaw = false;
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeoutSec,
                CURLOPT_CONNECTTIMEOUT => 4,
            ]);
            $responseRaw = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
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

function extract_dish_topic(string $message, array $history): string
{
    $cleaned = ' ' . strtolower($message) . ' ';

    // Remove multi-word conversational phrases first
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

    // Remove punctuation
    $cleaned = (string) preg_replace('/[^a-z0-9\s\-]+/i', ' ', (string) $cleaned);

    // Remove single filler/request words
    $stopWords = [
        'a', 'an', 'the', 'any', 'some', 'me', 'my', 'you', 'your', 'please', 'pls', 'plz',
        'po', 'nga', 'ba', 'naman', 'lang', 'din', 'rin', 'ko', 'mo', 'ako', 'may', 'ng', 'na', 'sa', 'ang',
        'youtube', 'yt', 'video', 'videos', 'tutorial', 'tutorials', 'link', 'links', 'url',
        'watch', 'clip', 'clips', 'recipe', 'recipes', 'guide', 'guides', 'panoorin',
        'for', 'of', 'on', 'in', 'to', 'or', 'and', 'with', 'about', 'that', 'this', 'it', 'what',
        'good', 'nice', 'great', 'best', 'easy', 'simple', 'quick', 'delicious', 'yummy',
        'cook', 'cooking', 'make', 'making', 'luto', 'magluto',
        'provide', 'share', 'send', 'give', 'find', 'show', 'recommend', 'suggest', 'search', 'browse',
        'sounds', 'looks', 'thanks', 'thank', 'hey', 'hi', 'hello', 'butil',
        'can', 'could', 'would', 'will', 'do', 'does', 'is', 'are', 'there', 'have', 'get', 'here',
    ];
    $stopPattern = '/\b(?:' . implode('|', $stopWords) . ')\b/i';
    $cleaned = (string) preg_replace($stopPattern, ' ', $cleaned);
    $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

    // Keep at most 4 meaningful words so the query stays crisp
    if ($cleaned !== '') {
        $words = array_values(array_filter(explode(' ', $cleaned), static fn(string $w): bool => strlen($w) > 1));
        if (count($words) > 4) {
            $words = array_slice($words, 0, 4);
        }
        $cleaned = implode(' ', $words);
    }

    // If user only said "send a youtube link", borrow the most recent dish from chat history
    if ($cleaned === '' && !empty($history)) {
        $dishPattern = '/\b(yang chow(?: fried rice)?|kimchi fried rice|java rice|shrimp fried rice|fried rice|bangsilog|tapsilog|tosilog|longsilog|hotsilog|spamsilog|sinangag|arroz caldo|biko|champorado|adobo|sinigang|kare-kare|tinola|sisig|garlic herb pilaf|pilaf|veggie rice bowl|lugaw|goto|bistek|chicken inasal|inasal|caldereta|menudo|mechado|afritada|lechon|humba|laing|pinakbet|dinuguan|paella|biryani|congee|hainanese chicken rice|risotto|beef pares|pares)\b/i';
        foreach (array_reverse($history) as $turn) {
            $t = (string) ($turn['text'] ?? '');
            if (preg_match($dishPattern, $t, $m)) {
                $cleaned = trim($m[1]);
                break;
            }
        }
    }

    return $cleaned;
}

function find_verified_catalog_youtube(string $message, array $dishes): ?array
{
    $lower = strtolower($message);
    $dishAliases = [
        'sinangag' => ['sinangag', 'garlic fried rice'],
        'arroz_caldo' => ['arroz caldo', 'lugaw'],
        'biko' => ['biko', 'latik'],
        'veggie_bowl' => ['veggie rice bowl', 'veggie bowl'],
        'garlic_pilaf' => ['garlic herb pilaf', 'garlic pilaf', 'rice pilaf', 'pilaf'],
        'champorado' => ['champorado'],
    ];

    foreach ($dishAliases as $dishKey => $aliases) {
        foreach ($aliases as $alias) {
            if (str_contains($lower, $alias)) {
                $vid = $dishes[$dishKey]['recipeVideo'] ?? null;
                if (is_array($vid) && !empty($vid['watchUrl'])) {
                    return [
                        'label' => (string) ($vid['title'] ?? ($dishes[$dishKey]['name'] . ' Recipe')),
                        'href' => (string) $vid['watchUrl'],
                        'external' => true,
                        'isYouTube' => true,
                    ];
                }
            }
        }
    }
    return null;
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
    if (strlen($title) > 46) {
        $title = rtrim(substr($title, 0, 43)) . '...';
    }
    return [
        'label' => $title,
        'href' => 'https://www.youtube.com/watch?v=' . rawurlencode($videoId),
        'external' => true,
        'isYouTube' => true,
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
    if (strlen($displayTopic) > 30) {
        $displayTopic = rtrim(substr($displayTopic, 0, 27)) . '...';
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
            'max_output_tokens' => 1024,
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
    ], $enableSearch ? 15 : 12);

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
            'maxOutputTokens' => 1024,
            'temperature' => 0.7,
        ],
    ];
    if ($enableSearch) {
        $body['tools'] = [['google_search' => new stdClass()]];
    }

    $res = http_post_json($endpoint, $body, [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey,
    ], $enableSearch ? 15 : 12);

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
        '/\b(rice|bigas|kanin|palay|grain|grains|mill|jhosz|trishia|alliah|sinandomeng|pandan|denorado|dinorado|jasmine|jade|well[\s\-]*milled|sack|sako|cavan|kilo|kilos|kg|price|prices|cost|hm|how much|magkano|mgkano|presyo|stock|inventory|order|cart|shop|buy|bili|bulacan|balagtas|cook|cooking|luto|magluto|water|tubig|ratio|cup|cups|takal|kaldero|rice cooker|pot|steam|simmer|boil|rinse|wash|soak|fluff|mushy|soggy|undercooked|burnt|tutong|leftover|reheat|store|storage|shelf life|bukbok|weevil|laon|bagong ani|harvest|dish|dishes|recipe|recipes|ulam|meal|food|breakfast|lunch|dinner|merienda|eat|taste|texture|fluffy|soft|firm|sticky|malagkit|sinangag|arroz|caldo|lugaw|goto|biko|champorado|pilaf|veggie|adobo|sinigang|kare-kare|tinola|sisig|silog|bangsilog|tapsilog|tosilog|longsilog|yang chow|fried rice|bistek|inasal|caldereta|paella|biryani|congee|garlic|egg|pork|chicken|beef|fish|shrimp|coconut|youtube|video|tutorial|kitchen|variet(?:y|ies)|milling|hulling|polishing|drying|stage|stages|journey)\b/i',
        $lower
    );
}

function is_clearly_off_topic(string $message): bool
{
    $lower = trim(strtolower($message));
    if ($lower === '') {
        return false;
    }

    // Never reject greetings, thanks, or basic assistant questions
    if (preg_match('/^(hi|hello|hey|yo|sup|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang|thanks|thank you|salamat|bye|goodbye|help|what can you do|who are you|your name|sino ka)\b/i', $lower)) {
        return false;
    }

    // If any rice, cooking, food, or store term is present, treat as in-scope
    if (has_rice_or_food_signal($lower)) {
        return false;
    }

    // Clearly off-topic domains (coding, math, politics, finance/crypto, sports, entertainment, trivia, homework, medical/legal)
    $offTopicPattern = '/\b(python|javascript|java|html|css|php|sql|code|coding|program|programming|algorithm|debug|github|react|math|algebra|calculus|equation|solve|derivative|integral|homework|essay|poem|story|president|election|politics|senate|government|bitcoin|crypto|ethereum|stock market|stocks|forex|nba|basketball|football|soccer|valorant|minecraft|roblox|anime|movie|movies|netflix|celebrity|singer|song|lyrics|weather|forecast|capital of|who invented|world war|planet|galaxy|physics|chemistry|biology|medicine|doctor|symptom|headache|fever|prescription|lawyer|lawsuit|legal advice|translate|horoscope|zodiac)\b|\d+\s*[\+\-\*\/\^]\s*\d+/i';
    return (bool) preg_match($offTopicPattern, $lower);
}

function detect_mentioned_products(string $lower, array $products): array
{
    $keywords = [
        'super_sinandomeng' => ['sinandomeng', 'sinangag', 'fried rice', 'yang chow', 'garlic rice', 'silog', 'bangsilog', 'tapsilog', 'tosilog', 'longsilog'],
        'arroz_pandan' => ['arroz pandan', 'arroz caldo', 'lugaw', 'porridge', 'goto', 'tinola'],
        'buko_pandan' => ['buko pandan', 'biko', 'kakanin', 'coconut', 'suman', 'laing'],
        'alliah_jade' => ['alliah', 'jade', 'well milled', 'everyday', 'budget', 'affordable', 'cheapest', 'mura', 'veggie', 'adobo', 'sinigang'],
        'trishia_premium' => ['trishia premium', 'pilaf', 'herb', 'java rice', 'paella', 'biryani'],
        'jasmine_denorado' => ['jasmine', 'denorado', 'champorado', 'cocoa', 'chocolate', 'congee'],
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
    } elseif (preg_match('/\bhm\b|how much|price|cost|magkano|mgkano|presyo|buy|order|sack|kg|kilo|stock|bulk|discount|shop|bili/', $lower) || count($matchedProducts) > 1) {
        $actions[] = ['label' => 'Browse Shop', 'href' => 'shop.php'];
    }
    if (preg_match('/water|ratio|cook|cups|tubig|luto|recipe|sinangag|arroz|biko|pilaf|champorado|veggie/', $lower)) {
        $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
    }
    return array_slice($actions, 0, 2);
}

function build_offline_reply(string $message, array $products, array $ratios, array $dishes, array $stages, array $store, array $history = []): array
{
    $lower = trim(strtolower($message));
    $matched = detect_mentioned_products($lower, $products);
    $actions = build_suggested_actions($lower, $matched);

    $invMap = [];
    foreach ($store['inventory'] as $row) {
        $invMap[$row['id']] = (int) ($row['stock'] ?? 0);
    }

    // 0. YouTube tutorial / cooking video request
    if (preg_match('/youtube|video|tutorial|watch|clip|panoorin/', $lower)) {
        $topic = extract_dish_topic($message, $history);
        $dishLabel = $topic !== '' ? ucwords(strtolower($topic)) : 'that dish';
        $target = $matched[0] ?? $products[0];
        $r = $ratios[$target['id']] ?? ['ratio' => 1.25, 'cookMinutes' => 18];
        $reply = sprintf(
            'Great pick! Pair %s with %s (1 : %s water ratio). Tap the YouTube button below for tutorials.',
            $dishLabel,
            $target['name'],
            (string) $r['ratio']
        );
        if (empty($actions)) {
            $actions[] = ['label' => 'View ' . $target['name'], 'href' => 'product.php?id=' . rawurlencode($target['id'])];
        }
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 0B. Specific rice troubleshooting, storage, and stovetop method questions (checked before generic ratio math)
    if (preg_match('/store|storage|shelf life|bukbok|weevil|leftover|reheat|fridge|refrigerat/i', $lower)) {
        if (preg_match('/leftover|reheat|cooked|fridge|refrigerat/i', $lower)) {
            return [
                'reply' => 'Cool cooked rice within 2 hours, refrigerate in an airtight container for 3–4 days, and reheat with a splash of water covered so it steams back fluffy.',
                'actions' => [],
            ];
        }
        return [
            'reply' => 'Store dry rice in a cool, dry airtight bin for 6–12 months. Tucking a dried bay leaf or clove of garlic inside helps keep bukbok away.',
            'actions' => [],
        ];
    }

    if (preg_match('/mushy|soggy|too wet|too soft|malata|basa/i', $lower)) {
        return [
            'reply' => 'Fluff the rice gently and leave the lid open 5–10 mins so excess steam escapes. Next time, cut water by 0.1–0.15 cups per cup of rice.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
        ];
    }

    if (preg_match('/undercooked|still hard|hilaw|matigas|crunchy/i', $lower)) {
        return [
            'reply' => 'Sprinkle 2–3 tbsp hot water evenly over the rice, cover tightly, and steam on low heat for 5–8 minutes before fluffing.',
            'actions' => [],
        ];
    }

    if (preg_match('/burnt|burn|tutong|scorch|smoky/i', $lower)) {
        return [
            'reply' => 'Place a slice of white bread on top of the rice, cover for 5 minutes to absorb the smoky smell, then scoop only the unburnt upper layer.',
            'actions' => [],
        ];
    }

    if (preg_match('/kaldero|stovetop|stove|gas stove|open pot/i', $lower)) {
        return [
            'reply' => 'For stovetop kaldero, add ~0.15 cups extra water per cup of rice: boil uncovered until surface holes form, then cover on lowest heat 12–15 mins and rest 5 mins.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
        ];
    }

    if (preg_match('/new harvest|bagong ani|laon|aged rice|old rice|newly harvested/i', $lower)) {
        return [
            'reply' => 'Newly harvested (bagong ani) rice holds more moisture—reduce water by ~0.15 cups per cup. Aged (laon) rice is drier and needs ~0.15 cups more water.',
            'actions' => [['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php']],
        ];
    }

    if (preg_match('/rinse|wash|soak|hugas|fluff/i', $lower)) {
        return [
            'reply' => 'Rinse gently 1–2 times until water turns lightly cloudy (not clear) to keep aroma, and rest cooked rice covered 5 minutes before fluffing.',
            'actions' => [],
        ];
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
        } elseif (str_contains($lower, 'firm') || str_contains($lower, 'sticky') || str_contains($lower, 'malagkit')) {
            $adj = -0.10;
            $texLabel = str_contains($lower, 'firm') ? 'Firm' : 'Sticky';
        }
        $finalRatio = round($r['ratio'] + $adj, 2);
        $waterCups = round($cups * $finalRatio, 2);
        $waterMl = (int) round($waterCups * CUP_ML);

        $reply = sprintf(
            '%s (%d %s, %s): %s cups water (%d ml), 1 : %s ratio, ~%d mins.',
            $target['name'],
            $cups,
            $cups === 1 ? 'cup' : 'cups',
            $texLabel,
            (string) $waterCups,
            $waterMl,
            (string) $finalRatio,
            (int) $r['cookMinutes']
        );
        if (empty($actions)) {
            $actions[] = ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'];
        }
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 2. Pricing, bulk discounts, or specific sack weights (strictly 25 kg & 50 kg only)
    if (preg_match('/\bhm\b|how much|price|cost|rate|magkano|mgkano|presyo|bulk|discount|50\s*kg|25\s*kg|10\s*kg|5\s*kg|1\s*kg|cavan|sack|sako|kilo/', $lower)) {
        $askedOtherWeight = (bool) preg_match('/\b(1|2|3|5|10|15|20)\s*(kg|kilo|kilos)\b/', $lower);
        $asked25Only = (bool) preg_match('/\b25\s*kg\b/', $lower) && !preg_match('/\b50\s*kg\b/', $lower);
        $asked50Only = (bool) preg_match('/\b50\s*kg\b/', $lower) && !preg_match('/\b25\s*kg\b/', $lower);
        $weightPrefix = $askedOtherWeight
            ? 'We only sell 25 kg and 50 kg sacks. '
            : '';

        if (count($matched) === 1) {
            $p = $matched[0];
            $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
            $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
            $stock = $invMap[$p['id']] ?? 0;

            if ($asked25Only) {
                $reply = $weightPrefix . sprintf(
                    '%s (25 kg): %s (%s/kg). %d sacks in stock.',
                    $p['name'],
                    fmt_peso($p25),
                    fmt_peso((int) $p['basePricePerKg']),
                    $stock
                );
            } elseif ($asked50Only) {
                $perKg50 = (int) round($p50 / 50);
                $reply = $weightPrefix . sprintf(
                    '%s (50 kg, 10%% off): %s (%s/kg). %d sacks in stock.',
                    $p['name'],
                    fmt_peso($p50),
                    fmt_peso($perKg50),
                    $stock
                );
            } else {
                $reply = $weightPrefix . sprintf(
                    '%s: %s (25 kg) or %s (50 kg, 10%% off). %d sacks in stock.',
                    $p['name'],
                    fmt_peso($p25),
                    fmt_peso($p50),
                    $stock
                );
            }
            return ['reply' => $reply, 'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]]];
        }

        if ($askedOtherWeight && !preg_match('/\bhm\b|how much|price|cost|rate|magkano|mgkano|presyo/', $lower)) {
            return [
                'reply' => 'We only sell 25 kg standard sacks and 50 kg cavans (10% off) — no smaller retail kilos. Which variety would you like prices for?',
                'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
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
        return ['reply' => implode("\n", $lines), 'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']]];
    }

    // 3. Stock / inventory check
    if (preg_match('/stock|available|inventory|meron/', $lower)) {
        if (count($matched) === 1) {
            $p = $matched[0];
            $stock = $invMap[$p['id']] ?? 0;
            return [
                'reply' => sprintf('%s: %d sacks in stock (25 kg or 50 kg).', $p['name'], $stock),
                'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]],
            ];
        }
        $lines = ['Current stock:'];
        foreach ($products as $p) {
            $lines[] = sprintf('• %s: %d sacks', $p['name'], $invMap[$p['id']] ?? 0);
        }
        return [
            'reply' => implode("\n", $lines),
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    // 4. Location vs Milling Process
    if (preg_match('/where|location|address|saan|balagtas|bulacan/', $lower)) {
        return [
            'reply' => SITE_NAME . ' is located in San Juan, Balagtas, Bulacan.',
            'actions' => [],
        ];
    }
    if (preg_match('/process|journey|stage|hull|polish|milling/', $lower)) {
        return [
            'reply' => 'Our 8-stage process: Field → Harvest → Drying → Pre-cleaning → Hulling → Milling & Polishing → Packaging → Cooked Bowl.',
            'actions' => [['label' => 'See Journey', 'href' => 'index.php#journey']],
        ];
    }

    // 5. Dish ideas / culinary suggestions for a specific variety (including "excluding X")
    if (count($matched) >= 1 && preg_match('/dish|cook|meal|ulam|recipe|pair|aside|other than|exclud|besides|bukod/', $lower)) {
        $p = $matched[0];
        $extraDishes = [
            'super_sinandomeng' => ['Pork or Chicken Adobo', 'Bistek Tagalog', 'Chicken Inasal', 'Yang Chow fried rice'],
            'arroz_pandan' => ['Hainanese chicken rice', 'Tinola', 'Garlic butter shrimp bowls', 'Goto'],
            'buko_pandan' => ['Ginataang bilo-bilo', 'Chicken curry', 'Sweet coconut rice', 'Laing'],
            'alliah_jade' => ['Pinakbet & grilled liempo', 'Sinigang', 'Beef caldereta', 'Stir-fried veggie bowls'],
            'trishia_premium' => ['Java rice', 'Seafood paella', 'Chicken biryani', 'Beef pares bowls'],
            'jasmine_denorado' => ['Pork sisig bowls', 'Tapsilog & tocilog', 'Mango sticky-style rice', 'Warm congee'],
        ];
        $ideas = $extraDishes[$p['id']] ?? ['Adobo', 'Sinigang', 'Inihaw na liempo', 'Fried rice'];
        $excludingBestFor = preg_match('/exclud|except|aside|other than|besides|without|bukod/', $lower);
        $lead = $excludingBestFor
            ? sprintf('Beyond %s, pair %s with: ', $p['bestFor'], $p['name'])
            : sprintf('Great matches for %s: ', $p['name']);
        $reply = $lead . implode(', ', $ideas) . '.';
        return ['reply' => $reply, 'actions' => $actions];
    }

    // 5B. General variety comparison, thanks, and help
    if (preg_match('/best rice|which rice|recommend|suggest|what rice|difference|compare|anong bigas/i', $lower)) {
        return [
            'reply' => 'Everyday meals: Alliah Jade or Trishia Super Sinandomeng. Soft & fragrant: Trishia Arroz Pandan, Buko Pandan, or Jasmine Denorado. Premium platters: Trishia Premium Rice.',
            'actions' => [['label' => 'Browse Shop', 'href' => 'shop.php']],
        ];
    }

    if (preg_match('/^(thanks|thank you|ty|salamat|maraming salamat|bye|goodbye|see you)\b/i', $lower)) {
        return [
            'reply' => 'You\'re welcome! Ask anytime if you need rice prices, water ratios, or dish ideas.',
            'actions' => [],
        ];
    }

    if (preg_match('/what can you do|how can you help|help me|menu|options/i', $lower)) {
        return [
            'reply' => 'I can help with 25/50 kg sack prices, stock, water ratios, rice cooking tips, dish pairings, and YouTube recipe links. What do you need?',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
        ];
    }

    // 6. Specific variety info
    if (count($matched) >= 1) {
        $p = $matched[0];
        $p25 = compute_sack_price((int) $p['basePricePerKg'], 25);
        $p50 = compute_sack_price((int) $p['basePricePerKg'], 50);
        $reply = sprintf(
            '%s — best for %s. %s (25 kg) or %s (50 kg, 10%% off).',
            $p['name'],
            $p['bestFor'],
            fmt_peso($p25),
            fmt_peso($p50)
        );
        return ['reply' => $reply, 'actions' => [['label' => 'View ' . $p['name'], 'href' => 'product.php?id=' . rawurlencode($p['id'])]]];
    }

    // 7. Greeting / Who are you
    if (preg_match('/^(hi|hello|hey|yo|sup|good\s*(morning|afternoon|evening)|kumusta|kamusta|magandang\s*(araw|umaga|hapon|gabi))\b/', $lower)) {
        $isTagalog = (bool) preg_match('/kumusta|kamusta|magandang/', $lower);
        return [
            'reply' => $isTagalog
                ? 'Kumusta! I\'m Butil. Anong bigas, presyo, o recipe ang hanap mo?'
                : 'Hi! I\'m Butil. Need rice prices, water ratios, or dish ideas?',
            'actions' => [],
        ];
    }
    if (preg_match('/who are you|your name|sino ka/', $lower)) {
        return [
            'reply' => 'I\'m Butil, the rice guide for ' . SITE_NAME . ' in Balagtas, Bulacan.',
            'actions' => [],
        ];
    }

    // If the question mentions food/cooking/rice generally but wasn't caught above, give a brief helpful pointer;
    // otherwise politely decline unrelated topics.
    if (has_rice_or_food_signal($lower)) {
        return [
            'reply' => 'I can help with 25/50 kg sack prices, water ratios, cooking tips, or dish pairings. Tell me the variety or dish you have in mind!',
            'actions' => [
                ['label' => 'Browse Shop', 'href' => 'shop.php'],
                ['label' => 'Open Rice Kitchen', 'href' => 'kitchen.php'],
            ],
        ];
    }

    return [
        'reply' => OFF_TOPIC_DECLINE_MSG,
        'actions' => [],
    ];
}

$store = load_store();
$apiKey = load_env_secret('GEMINI_API_KEY');
$configuredModel = load_env_secret('GEMINI_MODEL');
$youtubeApiKey = load_env_secret('YOUTUBE_API_KEY');

$matchedProducts = detect_mentioned_products(strtolower($message), $PRODUCTS);
$suggestedActions = build_suggested_actions(strtolower($message), $matchedProducts);

$askedForVideo = (bool) preg_match('/youtube|video|tutorial|watch|clip|panoorin/i', $message);
$needsWebSearch = $askedForVideo || (bool) preg_match('/\b(link|links|website|online|search|browse|latest|tutorial|step-by-step)\b/i', $message);

$replyText = '';
$rawWebSources = [];
$mode = 'catalog';
$reason = $apiKey === '' ? 'no_api_key' : '';
$history = isset($_SESSION['chat_history']) && is_array($_SESSION['chat_history']) ? $_SESSION['chat_history'] : [];

// Immediately decline clearly unrelated topics without calling external APIs or showing store actions
if (is_clearly_off_topic($message)) {
    $replyText = OFF_TOPIC_DECLINE_MSG;
    $suggestedActions = [];
    $askedForVideo = false;
    $mode = 'guard';
    $reason = 'off_topic';
}

if ($replyText === '' && $apiKey !== '') {
    $searchBlockedUntil = (int) ($_SESSION['gemini_search_blocked_until'] ?? 0);
    $trySearch = $needsWebSearch && (time() >= $searchBlockedUntil);

    $searchSystemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store, true);
    $plainSystemInstruction = build_catalog_context($PRODUCTS, $RATIOS, $DISHES, $STAGES, $store, false);
    $prevId = isset($_SESSION['chat_interaction_id']) && is_string($_SESSION['chat_interaction_id'])
        ? $_SESSION['chat_interaction_id']
        : null;

    $lastHttpStatus = 0;

    // 1. Try modern v1beta Interactions API (with Google Search only when needed & available; instant fallback to plain if search fails)
    $interactionModels = $configuredModel !== '' ? [$configuredModel] : ['gemini-3.5-flash-lite'];
    foreach ($interactionModels as $mName) {
        $usedSearch = false;
        $aiResult = ['ok' => false, 'status' => 0];

        if ($trySearch) {
            $aiResult = call_gemini_interactions($apiKey, $mName, $searchSystemInstruction, $message, $prevId, true);
            if ($aiResult['ok']) {
                $usedSearch = true;
            } elseif (!empty($aiResult['searchRejected'])) {
                $_SESSION['gemini_search_blocked_until'] = time() + 300;
                $trySearch = false;
            }
        }

        if (!$aiResult['ok']) {
            $aiResult = call_gemini_interactions($apiKey, $mName, $plainSystemInstruction, $message, $prevId, false);
            if (!$aiResult['ok'] && $prevId !== null) {
                unset($_SESSION['chat_interaction_id']);
                $prevId = null;
                $aiResult = call_gemini_interactions($apiKey, $mName, $plainSystemInstruction, $message, null, false);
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
            $reason = 'interactions:' . $mName . ($usedSearch ? ':search' : ':plain');
            break;
        }
    }

    // 2. Compatibility path for public AI Studio Free/Paid keys via generateContent
    if ($replyText === '') {
        $compatModels = $configuredModel !== ''
            ? [$configuredModel, 'gemini-2.5-flash-lite', 'gemini-2.5-flash']
            : ['gemini-2.5-flash-lite', 'gemini-2.5-flash'];
        foreach (array_unique($compatModels) as $mName) {
            $usedSearch = false;
            $genRes = ['ok' => false, 'status' => 0];

            if ($trySearch) {
                $genRes = call_gemini_generate_content($apiKey, $mName, $searchSystemInstruction, $history, $message, true);
                if ($genRes['ok']) {
                    $usedSearch = true;
                } elseif (!empty($genRes['searchRejected'])) {
                    $_SESSION['gemini_search_blocked_until'] = time() + 300;
                    $trySearch = false;
                }
            }

            if (!$genRes['ok']) {
                $genRes = call_gemini_generate_content($apiKey, $mName, $plainSystemInstruction, $history, $message, false);
            }

            $lastHttpStatus = (int) ($genRes['status'] ?? 0);
            if ($genRes['ok']) {
                $replyText = $genRes['text'];
                $rawWebSources = $genRes['sources'] ?? [];
                $mode = 'gemini';
                $reason = 'generateContent:' . $mName . ($usedSearch ? ':search' : ':plain');
                break;
            }
        }
    }

    if ($replyText === '') {
        $reason = 'api_http_' . $lastHttpStatus;
    }
}

if ($replyText === '') {
    $offline = build_offline_reply($message, $PRODUCTS, $RATIOS, $DISHES, $STAGES, $store, $history);
    $replyText = $offline['reply'];
    if (isset($offline['actions']) && is_array($offline['actions'])) {
        $suggestedActions = $offline['actions'];
    }
}

$replyText = (string) preg_replace('/\*\*(.+?)\*\*/s', '$1', $replyText);

$webSources = normalize_web_sources($rawWebSources, $askedForVideo);

// If visitor asked for a YouTube tutorial and Gemini Search grounding did not return a YouTube URL,
// attach (1) verified catalog YouTube video for our 6 signature dishes, (2) optional YouTube Data API v3 result,
// or (3) a clean 1-click YouTube search link for the extracted dish name.
if ($askedForVideo) {
    $hasYouTube = false;
    foreach ($webSources as $ws) {
        if (!empty($ws['isYouTube'])) {
            $hasYouTube = true;
            break;
        }
    }
    if (!$hasYouTube) {
        $directYt = find_verified_catalog_youtube($message, $DISHES);
        if ($directYt === null && $youtubeApiKey !== '') {
            $topic = extract_dish_topic($message, $history);
            $directYt = fetch_youtube_data_api_video($youtubeApiKey, $topic);
        }
        $ytAction = $directYt ?? build_youtube_search_fallback($message, $history);
        if ($ytAction !== null) {
            array_unshift($webSources, $ytAction);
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
