<?php defined('APP') or exit;
// Pemeriksaan ganda (router sudah menjaga route ini): jangan pernah percaya satu lapis saja.
if (!Auth::isAdmin()) {
    http_response_code(403);
    echo '<h2>403 - Akses ditolak</h2>';
    return;
}

$db = new Database();
$saya = Auth::currentUser();
$pesan = '';
$galat = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId   = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $targetRole = $_POST['role'] ?? '';

    if (!csrf_check($_POST['csrf'] ?? '')) {
        $pesan = 'Token keamanan tidak valid. Muat ulang halaman.'; $galat = true;
    } elseif (!$targetId || $targetId === (int) $saya['id']) {
        $pesan = 'Anda tidak dapat mengubah role akun yang sedang Anda pakai.'; $galat = true;
    } elseif (!in_array($targetRole, ['user', 'admin'], true)) {
        $pesan = 'Role tidak valid.'; $galat = true;
    } elseif (!$db->getApiUserById($targetId)) {
        $pesan = 'Pengguna tidak ditemukan.'; $galat = true;
    } else {
        $db->updateApiUserRole($targetId, $targetRole);
        $pesan = 'Role pengguna berhasil diperbarui.';
    }
}

$daftar = $db->getAllApiUsers();
?>
<h2>Kelola Pengguna (khusus admin)</h2>
<?php if ($pesan !== ''): ?>
    <div class="alert <?= $galat ? 'error-box' : '' ?>"><?= e($pesan) ?></div>
<?php endif; ?>

<table class="data-table">
<tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th>Ubah role</th></tr>
<?php foreach ($daftar as $u): ?>
<tr>
    <td><?= (int) $u['id'] ?></td>
    <td><?= e($u['nama']) ?></td>
    <td><?= e($u['email']) ?></td>
    <td><span class="badge <?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
    <td><?= e($u['created_at']) ?></td>
    <td>
    <?php if ((int) $u['id'] === (int) $saya['id']): ?>
        <em>(akun Anda)</em>
    <?php else: ?>
        <form class="inline-form" method="post" action="">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
            <select name="role">
                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>user</option>
                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
            </select>
            <button type="submit">Simpan</button>
        </form>
    <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>
