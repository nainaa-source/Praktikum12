<?php defined('APP') or exit;
require_once __DIR__ . '/_form.php';

$values = ['nama' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validasiKategori($_POST);
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors['_'] = 'Token keamanan tidak valid. Muat ulang halaman.';
    }
    if (!$errors) {
        (new Database())->insertKategori($values['nama']);
        flash('Kategori berhasil ditambahkan.');
        redirect('kategori/index');
    }
}

$form = buatFormKategori('Simpan');
$form->setValues($values);
$form->setErrors($errors);
?>
<h2>Tambah Kategori</h2>
<?php if (isset($errors['_'])): ?><div class="alert error-box"><?= e($errors['_']) ?></div><?php endif; ?>
<?php $form->displayForm(); ?>
