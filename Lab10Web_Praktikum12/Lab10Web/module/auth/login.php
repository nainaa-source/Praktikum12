<?php defined('APP') or exit;
if (Auth::check()) {
    redirect('dashboard/index');
}

$email = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Masukkan email dan password yang valid.';
    } else {
        try {
            $auth = new Auth(new Database());
            if ($auth->login($email, $password)) {
                // Kembali ke halaman yang tadi dituju (hanya route whitelist), jika ada.
                $tujuan = $_SESSION['intended'] ?? '';
                unset($_SESSION['intended']);
                if (!isset($routes[$tujuan]) || strpos($tujuan, 'auth/') === 0) {
                    $tujuan = 'dashboard/index';
                }
                flash('Login berhasil. Selamat datang, ' . Auth::currentUser()['nama'] . '.');
                redirect($tujuan);
            }
            $error = 'Email atau password salah.';
        } catch (Throwable $e) {
            error_log('[Login] ' . $e->getMessage());
            $error = 'Login gagal. Periksa koneksi database dan tabel api_users.';
        }
    }
}
?>
<h2>Login</h2>
<p>Login diperlukan untuk mengubah data (tambah/ubah/hapus). Data GET pada API tetap dapat dilihat tanpa login.</p>
<?php if ($error !== ''): ?>
    <div class="alert error-box" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<form method="post" action="">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
    </div>
    <div class="form-field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button type="submit">Login</button>
    <a class="btn secondary" href="<?= e(url('auth/register')) ?>">Daftar akun baru</a>
</form>
<div class="info-panel">
    <strong>Akun demo (dari database/praktikum12_auth.sql)</strong>
    <p>Admin: <code>admin@lab10web.test</code> / <code>praktikum12</code><br>
       User biasa: <code>user@lab10web.test</code> / <code>praktikum12</code></p>
    <small>Admin boleh POST, PUT, PATCH, DELETE. User biasa hanya boleh POST (PUT/PATCH/DELETE ditolak 403).
    Ganti atau hapus akun demo sebelum project dipasang di server publik.</small>
</div>
