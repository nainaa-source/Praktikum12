<?php defined('APP') or exit;
if (Auth::check()) {
    redirect('dashboard/index');
}

$nama = '';
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } elseif ($nama === '' || mb_strlen($nama) > 100) {
        $error = 'Nama wajib diisi (maksimal 100 karakter).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $error = 'Masukkan email yang valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        try {
            $db = new Database();
            if ($db->apiUserEmailExists($email)) {
                $error = 'Email sudah terdaftar.';
            } else {
                $db->registerApiUser($nama, $email, password_hash($password, PASSWORD_DEFAULT));
                flash('Registrasi berhasil. Silakan login.');
                redirect('auth/login');
            }
        } catch (Throwable $e) {
            error_log('[Register] ' . $e->getMessage());
            $error = 'Registrasi gagal. Periksa koneksi database dan tabel api_users.';
        }
    }
}
?>
<h2>Registrasi Akun</h2>
<p>Akun baru otomatis berstatus <code>user</code>. Hanya admin yang dapat mengangkat akun menjadi admin.</p>
<?php if ($error !== ''): ?>
    <div class="alert error-box" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<form method="post" action="">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-field">
        <label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required>
    </div>
    <div class="form-field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" value="<?= e($email) ?>" autocomplete="username" required>
    </div>
    <div class="form-field">
        <label for="password">Password (minimal 8 karakter)</label>
        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
    </div>
    <div class="form-field">
        <label for="konfirmasi">Konfirmasi password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" autocomplete="new-password" required>
    </div>
    <button type="submit">Daftar</button>
    <a class="btn secondary" href="<?= e(url('auth/login')) ?>">Sudah punya akun? Login</a>
</form>
