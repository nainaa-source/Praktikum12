<?php defined('APP') or exit;
$user = Auth::currentUser();
?>
<h2>Profil Pengguna</h2>
<p>Data berikut berasal dari session aktif di server.</p>

<table class="data-table profil-table">
    <tr><th>ID</th><td><?= (int) $user['id'] ?></td></tr>
    <tr><th>Nama</th><td><?= e($user['nama']) ?></td></tr>
    <tr><th>Email</th><td><?= e($user['email']) ?></td></tr>
    <tr><th>Role</th><td><span class="badge <?= e($user['role']) ?>"><?= e($user['role']) ?></span></td></tr>
</table>

<p class="form-actions">
    <a class="btn secondary" href="<?= e(url('dashboard/index')) ?>">Kembali ke Dashboard</a>
</p>
