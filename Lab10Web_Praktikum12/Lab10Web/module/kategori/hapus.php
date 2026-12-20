<?php defined('APP') or exit;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? '')) {
    http_response_code(405);
    echo '<h2>Permintaan tidak valid</h2><p>Penghapusan harus melalui tombol Hapus.</p>';
    return;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id) {
    (new Database())->deleteKategori($id);
    flash('Kategori berhasil dihapus. Artikel terkait menjadi tanpa kategori.');
}
redirect('kategori/index');
