<?php
/**
 * Front controller + router.
 * Semua request masuk lewat file ini (lihat .htaccess).
 */
ob_start();            // supaya header()/redirect tetap bisa dipakai setelah template dimuat
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}
define('APP', true);

$config = require __DIR__ . '/config.php';
define('BASE_URL', rtrim($config['base_url'], '/'));

require_once __DIR__ . '/class/Database.php';
require_once __DIR__ . '/class/Form.php';
require_once __DIR__ . '/class/Auth.php';

// ---------- fungsi bantu ----------
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

/** flash("pesan") untuk menyimpan, flash() untuk mengambil sekali pakai. */
function flash($msg = null)
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check($token)
{
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

// ---------- routing (whitelist) ----------
$path     = $_SERVER['PATH_INFO'] ?? '/artikel/index';
$segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
$module   = $segments[0] ?? 'artikel';
$page     = $segments[1] ?? 'index';

$routes = [
    'artikel/index'   => __DIR__ . '/module/artikel/index.php',
    'artikel/tambah'  => __DIR__ . '/module/artikel/tambah.php',
    'artikel/ubah'    => __DIR__ . '/module/artikel/ubah.php',
    'artikel/hapus'   => __DIR__ . '/module/artikel/hapus.php',
    'artikel/api-demo' => __DIR__ . '/module/artikel/api-demo.php',
    'kategori/index'  => __DIR__ . '/module/kategori/index.php',
    'kategori/tambah' => __DIR__ . '/module/kategori/tambah.php',
    'kategori/ubah'   => __DIR__ . '/module/kategori/ubah.php',
    'kategori/hapus'  => __DIR__ . '/module/kategori/hapus.php',
    'auth/login'      => __DIR__ . '/module/auth/login.php',
    'auth/register'   => __DIR__ . '/module/auth/register.php',
    'auth/logout'     => __DIR__ . '/module/auth/logout.php',
    'dashboard/index' => __DIR__ . '/module/dashboard/index.php',
    'profil/index'    => __DIR__ . '/module/profil/index.php',
    'admin/kelola'    => __DIR__ . '/module/admin/kelola.php',
];

// Hak akses per route: 'login' = harus login, 'admin' = harus login dengan role admin.
// Route yang tidak tercantum di sini bersifat publik.
$guards = [
    'artikel/tambah'  => 'login',
    'artikel/ubah'    => 'login',
    'artikel/hapus'   => 'login',
    'kategori/tambah' => 'login',
    'kategori/ubah'   => 'login',
    'kategori/hapus'  => 'login',
    'dashboard/index' => 'login',
    'profil/index'    => 'login',
    'admin/kelola'    => 'admin',
];

$routeKey = $module . '/' . $page;
$found    = count($segments) <= 2 && isset($routes[$routeKey]);

// ---------- pemeriksaan hak akses ----------
$denied = false;
if ($found && isset($guards[$routeKey])) {
    if (!Auth::check()) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['intended'] = $routeKey;   // kembali ke halaman ini setelah login
        }
        flash('Silakan login terlebih dahulu untuk membuka halaman tersebut.');
        redirect('auth/login');
    }
    if ($guards[$routeKey] === 'admin') {
        // Role dibaca ulang dari database agar perubahan role langsung berlaku.
        try {
            $akun = (new Database())->getApiUserById((int) Auth::currentUser()['id']);
            $denied = !$akun || $akun['role'] !== 'admin';
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $denied = true;
        }
    }
}

include __DIR__ . '/template/header.php';

if ($denied) {
    http_response_code(403);
    echo '<h2>403 - Akses ditolak</h2><p>Halaman ini hanya untuk pengguna dengan role admin.</p>';
} elseif ($found) {
    try {
        require $routes[$routeKey];
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        http_response_code(500);
        echo '<div class="alert error-box">Terjadi kesalahan pada aplikasi. '
           . 'Periksa koneksi database dan error log.</div>';
    }
} else {
    http_response_code(404);
    echo '<h2>404 - Modul atau halaman tidak ditemukan</h2>';
}

include __DIR__ . '/template/footer.php';
ob_end_flush();
