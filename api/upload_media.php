<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$slotKey = isset($_POST['slotKey']) ? (string) $_POST['slotKey'] : '';
if ($slotKey === '' || !array_key_exists($slotKey, $MEDIA_FILES)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid media slot key']);
    exit;
}

if (!isset($_FILES['mediaFile']) || !is_array($_FILES['mediaFile']) || (int) $_FILES['mediaFile']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please choose a valid image or video file to upload.']);
    exit;
}

$file = $_FILES['mediaFile'];
$maxBytes = 40 * 1024 * 1024; // 40 MB
if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'File must be between 1 byte and 40 MB.']);
    exit;
}

$origName = (string) ($file['name'] ?? '');
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm'];
if (!in_array($ext, $allowedExts, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Allowed formats: JPG, PNG, WEBP, MP4, WEBM.']);
    exit;
}

$mediaDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'media';
if (!is_dir($mediaDir)) {
    mkdir($mediaDir, 0775, true);
}

// Remove any older file for the same slot key with a different extension
foreach ($allowedExts as $oldExt) {
    $oldPath = $mediaDir . DIRECTORY_SEPARATOR . $slotKey . '.' . $oldExt;
    if (is_file($oldPath)) {
        @unlink($oldPath);
    }
}

$targetPath = $mediaDir . DIRECTORY_SEPARATOR . $slotKey . '.' . $ext;
if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save uploaded file to media/.']);
    exit;
}

$publicPath = 'media/' . $slotKey . '.' . $ext . '?v=' . time();

echo json_encode([
    'ok' => true,
    'slotKey' => $slotKey,
    'path' => $publicPath,
]);
