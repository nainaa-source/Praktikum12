<?php
/**
 * REST API artikel - Praktikum 12.
 * Mendukung GET, POST, PUT, PATCH, dan DELETE dengan respons JSON murni.
 *
 * Hak akses:
 *   GET                     : publik
 *   POST                    : harus login (role apa pun)         -> 401 jika belum login
 *   PUT / PATCH / DELETE    : harus login dengan role admin      -> 403 jika bukan admin
 *   Semua method penulisan  : wajib header X-CSRF-Token valid    -> 403 jika salah
 */
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function apiResponse($status, array $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiReadJson()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        apiResponse(400, [
            'success' => false,
            'message' => 'Body harus berupa JSON object yang valid.'
        ]);
    }
    return $data;
}

/** Wajib login. Data akun dibaca ulang dari database agar role selalu terbaru. */
function apiRequireLogin(Database $db)
{
    if (!Auth::check()) {
        apiResponse(401, [
            'success' => false,
            'message' => 'Silakan login terlebih dahulu untuk melakukan perubahan data.'
        ]);
    }
    $akun = $db->getApiUserById((int) $_SESSION['user']['id']);
    if (!$akun) {
        Auth::logout();
        apiResponse(401, [
            'success' => false,
            'message' => 'Sesi tidak valid. Silakan login kembali.'
        ]);
    }
    return $akun;
}

/** Otorisasi: hanya role admin yang boleh mengubah/menghapus artikel. */
function apiRequireAdmin(array $akun)
{
    if ($akun['role'] !== 'admin') {
        apiResponse(403, [
            'success' => false,
            'message' => 'Akses ditolak. Hanya admin yang boleh mengubah atau menghapus artikel.'
        ]);
    }
}

function apiRequireCsrf()
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        apiResponse(403, [
            'success' => false,
            'message' => 'Token CSRF tidak valid. Muat ulang halaman dan coba lagi.'
        ]);
    }
}

function apiValidId()
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        apiResponse(400, ['success' => false, 'message' => 'ID artikel tidak valid.']);
    }
    return (int) $id;
}

function apiValidateArticle(array $input, $requireAll = true)
{
    $judulProvided = array_key_exists('judul', $input);
    $isiProvided = array_key_exists('isi', $input);

    if ($requireAll && (!$judulProvided || !$isiProvided)) {
        apiResponse(400, [
            'success' => false,
            'message' => 'Field judul dan isi wajib dikirim.'
        ]);
    }
    if (!$requireAll && !$judulProvided && !$isiProvided) {
        apiResponse(400, [
            'success' => false,
            'message' => 'Kirim minimal satu field: judul atau isi.'
        ]);
    }

    $data = [];
    if ($judulProvided) {
        if (!is_string($input['judul'])) {
            apiResponse(400, ['success' => false, 'message' => 'Judul harus berupa teks.']);
        }
        $data['judul'] = trim($input['judul']);
        if ($data['judul'] === '' || mb_strlen($data['judul']) > 200) {
            apiResponse(400, [
                'success' => false,
                'message' => 'Judul wajib diisi dan maksimal 200 karakter.'
            ]);
        }
    }
    if ($isiProvided) {
        if (!is_string($input['isi'])) {
            apiResponse(400, ['success' => false, 'message' => 'Isi artikel harus berupa teks.']);
        }
        $data['isi'] = trim($input['isi']);
        if ($data['isi'] === '') {
            apiResponse(400, ['success' => false, 'message' => 'Isi artikel wajib diisi.']);
        }
    }
    return $data;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$allowed = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
if (!in_array($method, $allowed, true)) {
    header('Allow: ' . implode(', ', $allowed));
    apiResponse(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

try {
    $db = new Database();

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = apiValidId();
            $artikel = $db->getArtikelApiById($id);
            if (!$artikel) {
                apiResponse(404, ['success' => false, 'message' => 'Artikel tidak ditemukan.']);
            }
            apiResponse(200, ['success' => true, 'data' => $artikel]);
        }
        apiResponse(200, ['success' => true, 'data' => $db->getArtikelApi()]);
    }

    // Semua method yang mengubah data wajib login (401) dan menyertakan CSRF token (403).
    $akun = apiRequireLogin($db);
    apiRequireCsrf();

    if ($method === 'POST') {
        $input = apiReadJson();
        $data = apiValidateArticle($input, true);
        $id = $db->insertArtikelApi($data['judul'], $data['isi']);
        apiResponse(201, [
            'success' => true,
            'message' => 'Artikel berhasil ditambahkan.',
            'id' => $id
        ]);
    }

    // PUT, PATCH, DELETE: otorisasi admin (403).
    apiRequireAdmin($akun);

    $id = apiValidId();
    $existing = $db->getArtikelApiById($id);
    if (!$existing) {
        apiResponse(404, ['success' => false, 'message' => 'Artikel tidak ditemukan.']);
    }

    if ($method === 'PUT') {
        $input = apiReadJson();
        $data = apiValidateArticle($input, true);
        $db->updateArtikelApi($id, $data['judul'], $data['isi']);
        apiResponse(200, [
            'success' => true,
            'message' => 'Artikel berhasil diperbarui seluruhnya.',
            'id' => $id
        ]);
    }

    if ($method === 'PATCH') {
        $input = apiReadJson();
        $data = apiValidateArticle($input, false);
        $judul = $data['judul'] ?? $existing['judul'];
        $isi = $data['isi'] ?? $existing['isi'];
        $db->updateArtikelApi($id, $judul, $isi);
        apiResponse(200, [
            'success' => true,
            'message' => 'Artikel berhasil diperbarui sebagian.',
            'id' => $id
        ]);
    }

    if ($method === 'DELETE') {
        $db->deleteArtikelApi($id);
        apiResponse(200, [
            'success' => true,
            'message' => 'Artikel berhasil dihapus.',
            'id' => $id
        ]);
    }
} catch (Throwable $e) {
    error_log('[API artikel] ' . $e->getMessage());
    apiResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan pada server. Periksa konfigurasi dan log PHP.'
    ]);
}
