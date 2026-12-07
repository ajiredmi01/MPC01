<?php
// public/api/upload-image.php

define('APP_PATH', dirname(__DIR__, 2));
require_once APP_PATH . '/config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$token = $_GET['token'] ?? '';
if ($token !== API_TOKEN) {
    echo json_encode(['error' => 'Invalid token']);
    exit;
}

$imageData = $_POST['image'] ?? '';
$title = trim($_POST['title'] ?? 'gambar');
$articleId = $_POST['id'] ?? 'temp'; // untuk edit, nanti diganti

if (!$imageData || strpos($imageData, 'data:image') !== 0) {
    echo json_encode(['error' => 'No image data']);
    exit;
}

// Bersihkan data URL
$imageData = preg_replace('#^data:image/\w+;base64,#i', '', $imageData);
$binary = base64_decode($imageData);
if ($binary === false) {
    echo json_encode(['error' => 'Invalid base64']);
    exit;
}

// Buat nama file SEO
$slug = slugify($title);
$filename = "{$slug}.png";
$filepath = APP_PATH . "/public/cdn/{$filename}";

// Simpan file
if (file_put_contents($filepath, $binary) === false) {
    echo json_encode(['error' => 'Failed to save image']);
    exit;
}

$publicUrl = BASE_URL . "cdn/{$filename}";
echo json_encode(['success' => true, 'url' => $publicUrl]);