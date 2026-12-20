<?php defined('APP') or exit;
require_once __DIR__ . '/_form.php';

$db     = new Database();
$opsi   = opsiKategori($db);
$values = ['judul' => '', 'kategori_id' => '', 'status' => 'draft', 'tag' => '', 'isi' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validasiArtikel($_POST, $opsi);
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors['_'] = 'Token keamanan tidak valid. Muat ulang halaman.';
    }
    if (!$errors) {
        $db->insertArtikel($values['judul'], (int)$values['kategori_id'],
                           $values['status'], $values['tag'], $values['isi']);
        flash('Artikel berhasil ditambahkan.');
        redirect('artikel/index');
    }
}

$form = buatFormArtikel($opsi, 'Simpan');
$form->setValues($values);
$form->setErrors($errors);
?>
<h2>Tambah Artikel</h2>
<?php if (isset($errors['_'])): ?><div class="alert error-box"><?= e($errors['_']) ?></div><?php endif; ?>
<?php $form->displayForm(); ?>
