<?php defined('APP') or exit;
$db = new Database();
$daftar = $db->getArtikel();
?>
<h2>Daftar Artikel</h2>
<p><a class="btn" href="<?= e(url('artikel/tambah')) ?>">Tambah Artikel</a></p>

<?php if (!$daftar): ?>
<p>Belum ada artikel.</p>
<?php else: ?>
<table class="data-table">
<tr><th>No</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Tag</th><th>Dibuat</th><th>Aksi</th></tr>
<?php foreach ($daftar as $i => $a): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= e($a['judul']) ?></td>
    <td><?= e($a['kategori'] ?? '-') ?></td>
    <td><span class="badge <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
    <td><?= e($a['tag']) ?></td>
    <td><?= e($a['created_at']) ?></td>
    <td>
        <a class="btn" href="<?= e(url('artikel/ubah')) ?>?id=<?= (int)$a['id'] ?>">Ubah</a>
        <form class="inline-form" method="post" action="<?= e(url('artikel/hapus')) ?>"
              onsubmit="return confirm('Hapus artikel ini?');">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="danger">Hapus</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
