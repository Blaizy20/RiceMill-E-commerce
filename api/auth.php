<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$store = load_store();

if ($method === 'GET') {
    $customer = get_current_customer($store);
    echo json_encode([
        'ok' => true,
        'customer' => $customer,
        'orders' => $customer !== null ? get_customer_orders($customer, $store) : [],
    ]);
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

if ($action === 'logout') {
    unset($_SESSION['customer_id']);
    echo json_encode([
        'ok' => true,
        'customer' => null,
        'orders' => [],
    ]);
    exit;
}

if ($action === 'login') {
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $password = (string) ($payload['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Enter a valid email address.']);
        exit;
    }
    if ($password === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Enter your password to sign in.']);
        exit;
    }

    $matchedIdx = null;
    foreach ($store['users'] as $idx => $u) {
        if (strtolower(trim((string) ($u['email'] ?? ''))) === $email) {
            $hash = (string) ($u['passwordHash'] ?? '');
            $demoPw = (string) ($u['demoPassword'] ?? '');
            $valid = ($hash !== '' && password_verify($password, $hash))
                || ($demoPw !== '' && hash_equals($demoPw, $password));
            if ($valid) {
                $matchedIdx = $idx;
                break;
            }
        }
    }

    if ($matchedIdx === null) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Incorrect email or password. Try the demo account or create a new one.']);
        exit;
    }

    // Upgrade demo plaintext seed into a real password hash on first login
    if (($store['users'][$matchedIdx]['passwordHash'] ?? '') === '') {
        $store['users'][$matchedIdx]['passwordHash'] = password_hash($password, PASSWORD_DEFAULT);
        unset($store['users'][$matchedIdx]['demoPassword']);
        save_store($store);
    }

    $user = $store['users'][$matchedIdx];
    $_SESSION['customer_id'] = (string) $user['id'];
    $publicUser = sanitize_public_user($user);

    echo json_encode([
        'ok' => true,
        'customer' => $publicUser,
        'orders' => get_customer_orders($publicUser, $store),
    ]);
    exit;
}

if ($action === 'register') {
    $name = trim((string) ($payload['name'] ?? ''));
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $phone = trim((string) ($payload['phone'] ?? ''));
    $password = (string) ($payload['password'] ?? '');
    $address = trim((string) ($payload['defaultAddress'] ?? ''));

    if (str_len_safe($name) < 2) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Please enter your full name (at least 2 characters).']);
        exit;
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Enter a valid email address (e.g., name@example.com).']);
        exit;
    }
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Password must be at least 6 characters long.']);
        exit;
    }
    if ($phone !== '' && strlen(preg_replace('/[^0-9]/', '', $phone) ?? '') < 7) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Enter a valid mobile or landline number.']);
        exit;
    }

    foreach ($store['users'] as $u) {
        if (strtolower(trim((string) ($u['email'] ?? ''))) === $email) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'An account with this email already exists. Please sign in instead.']);
            exit;
        }
    }

    $newUser = [
        'id' => 'USR-' . strtoupper(bin2hex(random_bytes(3))),
        'name' => str_cut_safe($name, 100),
        'email' => $email,
        'phone' => str_cut_safe($phone, 32),
        'defaultAddress' => str_cut_safe($address, 300),
        'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => date('Y-m-d H:i'),
    ];

    $store['users'][] = $newUser;
    save_store($store);

    $_SESSION['customer_id'] = $newUser['id'];
    $publicUser = sanitize_public_user($newUser);

    echo json_encode([
        'ok' => true,
        'customer' => $publicUser,
        'orders' => get_customer_orders($publicUser, $store),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Invalid auth action']);
