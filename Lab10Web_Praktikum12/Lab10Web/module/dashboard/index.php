<?php defined('APP') or exit;
$user = Auth::currentUser();
$totalArtikel = (new Database())->countArtikel();
?>
<h2>Dashboard</h2>
<p>Selamat datang, <strong><?= e($user['nama']) ?></strong>.</p>

<div class="info-grid">
    <div class="info-box"><span>Email</span><strong><?= e($user['email']) ?></strong></div>
    <div class="info-box"><span>Role</span><strong><span class="badge <?= e($user['role']) ?>"><?= e($user['role']) ?></span></strong></div>
    <div class="info-box"><span>Total artikel</span><strong><?= (int) $totalArtikel ?></strong></div>
</div>

<div class="form-actions">
    <a class="btn" href="<?= e(url('artikel/tambah')) ?>">Tambah Artikel</a>
    <a class="btn" href="<?= e(url('artikel/api-demo')) ?>">Demo REST API</a>
    <a class="btn secondary" href="<?= e(url('profil/index')) ?>">Lihat Profil</a>
    <?php if (Auth::isAdmin()): ?>
        <a class="btn secondary" href="<?= e(url('admin/kelola')) ?>">Kelola Pengguna</a>
    <?php endif; ?>
</div>
