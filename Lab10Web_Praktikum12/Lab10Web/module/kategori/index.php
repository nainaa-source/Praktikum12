<?php defined('APP') or exit;
$db = new Database();
$daftar = $db->getKategori();
?>
<h2>Daftar Kategori</h2>
<p><a class="btn" href="<?= e(url('kategori/tambah')) ?>">Tambah Kategori</a></p>

<?php if (!$daftar): ?>
<p>Belum ada kategori.</p>
<?php else: ?>
<table class="data-table">
<tr><th>No</th><th>Nama</th><th>Aksi</th></tr>
<?php foreach ($daftar as $i => $k): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= e($k['nama']) ?></td>
    <td>
        <a class="btn" href="<?= e(url('kategori/ubah')) ?>?id=<?= (int)$k['id'] ?>">Ubah</a>
        <form class="inline-form" method="post" action="<?= e(url('kategori/hapus')) ?>"
              onsubmit="return confirm('Hapus kategori ini?');">
            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="danger">Hapus</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
