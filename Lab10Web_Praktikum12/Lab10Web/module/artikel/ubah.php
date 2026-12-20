<?php defined('APP') or exit;
require_once __DIR__ . '/_form.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$db = new Database();
$artikel = $id ? $db->getArtikelById($id) : null;

if (!$artikel) {
    http_response_code(404);
    echo '<h2>404 - Artikel tidak ditemukan</h2>';
    return;
}

$opsi   = opsiKategori($db);
$values = [
    'judul'       => $artikel['judul'],
    'kategori_id' => (string)$artikel['kategori_id'],
    'status'      => $artikel['status'],
    'tag'         => $artikel['tag'],
    'isi'         => $artikel['isi'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validasiArtikel($_POST, $opsi);
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors['_'] = 'Token keamanan tidak valid. Muat ulang halaman.';
    }
    if (!$errors) {
        $db->updateArtikel($id, $values['judul'], (int)$values['kategori_id'],
                           $values['status'], $values['tag'], $values['isi']);
        flash('Artikel berhasil diperbarui.');
        redirect('artikel/index');
    }
}

$form = buatFormArtikel($opsi, 'Perbarui');
$form->setValues($values);
$form->setErrors($errors);
?>
<h2>Ubah Artikel</h2>
<?php if (isset($errors['_'])): ?><div class="alert error-box"><?= e($errors['_']) ?></div><?php endif; ?>
<?php $form->displayForm(); ?>
