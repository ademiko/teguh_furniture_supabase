<?php
// Pintu masuk tunggal: meneruskan permintaan ke file PHP di folder app/
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
if ($path === '') { 
    $path = 'index.php'; 
} elseif (!preg_match('/\.php$/i', $path) && preg_match('/^[A-Za-z0-9_]+$/', $path)) {
    // Dukung URL clean tanpa akhiran .php (mis. /admin_ulasan -> admin_ulasan.php)
    $path .= '.php';
}

if (!preg_match('/^[A-Za-z0-9_]+\.php$/', $path)) {
    http_response_code(404);
    echo 'Halaman tidak ditemukan';
    exit;
}

$file = __DIR__ . '/../app/' . $path;
if (!is_file($file)) {
    http_response_code(404);
    echo 'Halaman tidak ditemukan';
    exit;
}

chdir(dirname($file));
require $file;
