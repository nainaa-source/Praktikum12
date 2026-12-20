<?php
/**
 * OPSIONAL - router untuk server bawaan PHP (tanpa Apache/XAMPP):
 *
 *     php -S localhost:8000 router-dev.php
 *
 * lalu buka http://localhost:8000/ . Untuk XAMPP/Laragon file ini tidak dipakai.
 * Fungsinya meniru .htaccess: file fisik (api/, assets/) dilayani langsung,
 * sedangkan URL modul diteruskan ke index.php sebagai PATH_INFO.
 */
define('LAB10_BASE_URL', '');   // pada php -S project berada di root URL

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Samakan dengan aturan .htaccess: file sensitif tidak boleh diunduh.
if (preg_match('/\.(sql|md|ini|log)$/i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;               // layani file apa adanya (api/artikel.php, assets/*)
}

if ($path !== '/') {
    $_SERVER['PATH_INFO'] = $path;
}
require __DIR__ . '/index.php';
