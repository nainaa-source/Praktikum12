<?php
/**
 * Uji otomatis REST API artikel (skenario tabel pengujian Praktikum 12).
 * Hanya untuk command line, tanpa ekstensi curl.
 *
 * Pemakaian (Apache/XAMPP):   php tests/api_smoke_test.php http://localhost/Lab10Web
 * Pemakaian (php -S):         php tests/api_smoke_test.php http://localhost:8000
 *
 * Prasyarat: database sudah diimpor (latihan_oop.sql + praktikum12_auth.sql) dan server berjalan.
 * Skrip membuat 2 artikel uji lalu menghapusnya kembali.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = rtrim($argv[1] ?? 'http://localhost/Lab10Web', '/');
$api  = $base . '/api/artikel.php';

/** Kirim request HTTP; kembalikan [status, header, body, cookies-baru]. Tidak mengikuti redirect. */
function http(string $method, string $url, array $opt = [], array &$jar = []): array
{
    $headers = $opt['headers'] ?? [];
    if ($jar) {
        $pairs = [];
        foreach ($jar as $k => $v) { $pairs[] = "$k=$v"; }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }
    $ctx = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $opt['body'] ?? '',
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 15,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false && empty($http_response_header)) {
        fwrite(STDERR, "Tidak dapat terhubung ke $url. Pastikan server berjalan.\n");
        exit(2);
    }
    $status = 0;
    foreach ($http_response_header as $i => $h) {
        if ($i === 0 && preg_match('#HTTP/\S+\s+(\d+)#', $h, $m)) { $status = (int) $m[1]; }
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            $jar[trim($m[1])] = $m[2];
        }
    }
    return [$status, $http_response_header, (string) $body];
}

function json_req(string $method, string $url, ?array $data, string $csrf, array &$jar): array
{
    $h = ['Accept: application/json'];
    $opt = [];
    if ($csrf !== '') { $h[] = 'X-CSRF-Token: ' . $csrf; }
    if ($data !== null) { $h[] = 'Content-Type: application/json'; $opt['body'] = json_encode($data); }
    $opt['headers'] = $h;
    [$st, , $body] = http($method, $url, $opt, $jar);
    return [$st, json_decode($body, true), $body];
}

/** Login via form HTML; kembalikan token CSRF untuk request API. */
function login(string $base, string $email, string $pass, array &$jar): string
{
    [, , $html] = http('GET', "$base/auth/login", [], $jar);
    preg_match('/name="csrf" value="([0-9a-f]+)"/', $html, $m);
    $form = http_build_query(['csrf' => $m[1] ?? '', 'email' => $email, 'password' => $pass]);
    [$st] = http('POST', "$base/auth/login", [
        'headers' => ['Content-Type: application/x-www-form-urlencoded'], 'body' => $form,
    ], $jar);
    if ($st !== 302) { return ''; }
    [, , $page] = http('GET', "$base/artikel/api-demo", [], $jar);
    preg_match('/data-csrf="([0-9a-f]+)"/', $page, $t);
    return $t[1] ?? '';
}

$fail = 0;
function cek(string $nama, $aktual, $harapan): void
{
    global $fail;
    $ok = $aktual === $harapan;
    if (!$ok) { $fail++; }
    printf("[%s] %-62s (hasil: %s, harapan: %s)\n", $ok ? 'LULUS' : 'GAGAL', $nama, json_encode($aktual), json_encode($harapan));
}

echo "Menguji $api\n\n";
$anon = [];

// --- GET (publik)
[$st, $j] = json_req('GET', $api, null, '', $anon);
cek('1. GET daftar artikel -> 200', $st, 200);
cek('   respons JSON memuat success=true dan data berupa array', $j['success'] === true && is_array($j['data']), true);
[$st] = json_req('GET', "$api?id=999999", null, '', $anon);
cek('   GET id tidak ada -> 404', $st, 404);
[$st] = json_req('GET', "$api?id=abc", null, '', $anon);
cek('   GET id bukan angka -> 400', $st, 400);

// --- belum login
[$st, $j] = json_req('POST', $api, ['judul' => 'x', 'isi' => 'y'], '', $anon);
cek('4. POST tanpa login -> 401 (JSON, bukan redirect)', $st, 401);
cek('   body berupa JSON success=false', $j['success'] ?? null, false);
[$st] = json_req('OPTIONS', $api, null, '', $anon);
cek('6. Method tidak didukung (OPTIONS) -> 405', $st, 405);

// --- admin
$admin = [];
$csrfA = login($base, 'admin@lab10web.test', 'praktikum12', $admin);
cek('   login admin berhasil dan token CSRF didapat', $csrfA !== '', true);

[$st] = json_req('POST', $api, ['judul' => 'x', 'isi' => 'y'], '', $admin);
cek('   POST login tetapi tanpa token CSRF -> 403', $st, 403);
[$st] = json_req('POST', $api, ['judul' => '', 'isi' => ''], $csrfA, $admin);
cek('3. POST judul/isi kosong -> 400', $st, 400);
[$st] = http('POST', $api, ['headers' => ['Content-Type: application/json', "X-CSRF-Token: $csrfA"], 'body' => '{rusak'], $admin);
cek('   POST body bukan JSON valid -> 400', $st, 400);

$xss = '<script>alert(1)</script>';
[$st, $j] = json_req('POST', $api, ['judul' => "Uji API $xss", 'isi' => 'Isi uji otomatis'], $csrfA, $admin);
cek('5. POST valid setelah login -> 201', $st, 201);
$id = (int) ($j['id'] ?? 0);
cek('   respons memuat id artikel baru', $id > 0, true);

[$st, $j] = json_req('GET', "$api?id=$id", null, '', $anon);
cek('   GET artikel baru -> 200 dan data tersimpan', $st === 200 && $j['data']['isi'] === 'Isi uji otomatis', true);
cek('9. karakter HTML disimpan sebagai teks (di-escape oleh JSON)', strpos($j['data']['judul'] ?? '', $xss) !== false, true);

[$st] = json_req('PATCH', "$api?id=$id", ['judul' => 'Judul PATCH'], $csrfA, $admin);
cek('   PATCH judul oleh admin -> 200', $st, 200);
[, $j] = json_req('GET', "$api?id=$id", null, '', $anon);
cek('   PATCH hanya mengubah judul (isi tetap)', [$j['data']['judul'], $j['data']['isi']], ['Judul PATCH', 'Isi uji otomatis']);
[$st] = json_req('PATCH', "$api?id=$id", [], $csrfA, $admin);
cek('   PATCH tanpa field -> 400', $st, 400);
[$st] = json_req('PUT', "$api?id=$id", ['judul' => 'Judul PUT', 'isi' => 'Isi PUT'], $csrfA, $admin);
cek('   PUT oleh admin -> 200', $st, 200);
[$st] = json_req('PUT', "$api?id=$id", ['judul' => 'Hanya judul'], $csrfA, $admin);
cek('   PUT tanpa field isi -> 400', $st, 400);
[$st] = json_req('PUT', "$api?id=999999", ['judul' => 'a', 'isi' => 'b'], $csrfA, $admin);
cek('   PUT id tidak ada -> 404', $st, 404);

// --- role user biasa
$user = [];
$csrfU = login($base, 'user@lab10web.test', 'praktikum12', $user);
cek('   login user biasa berhasil', $csrfU !== '', true);
[$st, $j] = json_req('POST', $api, ['judul' => 'Artikel dari user', 'isi' => 'Boleh menambah'], $csrfU, $user);
cek('   POST oleh role user -> 201', $st, 201);
$idU = (int) ($j['id'] ?? 0);
[$st] = json_req('PUT', "$api?id=$id", ['judul' => 'a', 'isi' => 'b'], $csrfU, $user);
cek('   PUT oleh role user -> 403', $st, 403);
[$st] = json_req('PATCH', "$api?id=$id", ['judul' => 'a'], $csrfU, $user);
cek('   PATCH oleh role user -> 403', $st, 403);
[$st] = json_req('DELETE', "$api?id=$id", null, $csrfU, $user);
cek('   DELETE oleh role user -> 403', $st, 403);

// --- bersihkan data uji
[$st] = json_req('DELETE', "$api?id=$id", null, $csrfA, $admin);
cek('   DELETE oleh admin -> 200', $st, 200);
[$st] = json_req('DELETE', "$api?id=$idU", null, $csrfA, $admin);
cek('   DELETE artikel uji kedua -> 200', $st, 200);
[$st] = json_req('DELETE', "$api?id=$id", null, $csrfA, $admin);
cek('   DELETE artikel yang sudah terhapus -> 404', $st, 404);
[$st] = json_req('DELETE', $api, null, $csrfA, $admin);
cek('   DELETE tanpa id -> 400', $st, 400);

// --- halaman Praktikum 10-11 tetap berjalan
foreach (['/artikel/index', '/kategori/index', '/artikel/api-demo', '/auth/login', '/auth/register'] as $p) {
    [$st] = http('GET', $base . $p, [], $anon);
    cek("   halaman $p -> 200", $st, 200);
}
[$st] = http('GET', "$base/dashboard/index", [], $anon);
cek('   dashboard tanpa login -> redirect 302 ke login', $st, 302);
[$st] = http('GET', "$base/admin/kelola", [], $user);
cek('   admin/kelola oleh role user -> 403', $st, 403);
[$st] = http('GET', "$base/admin/kelola", [], $admin);
cek('   admin/kelola oleh admin -> 200', $st, 200);

echo "\n" . ($fail === 0 ? "SEMUA PENGUJIAN LULUS" : "$fail PENGUJIAN GAGAL") . "\n";
exit($fail === 0 ? 0 : 1);
