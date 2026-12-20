<?php defined('APP') or exit;
require_once __DIR__ . '/_form.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$db = new Database();
$kategori = $id ? $db->getKategoriById($id) : null;

if (!$kategori) {
    http_response_code(404);
    echo '<h2>404 - Kategori tidak ditemukan</h2>';
    return;
}

$values = ['nama' => $kategori['nama']];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validasiKategori($_POST);
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors['_'] = 'Token keamanan tidak valid. Muat ulang halaman.';
    }
    if (!$errors) {
        $db->updateKategori($id, $values['nama']);
        flash('Kategori berhasil diperbarui.');
        redirect('kategori/index');
    }
}

$form = buatFormKategori('Perbarui');
$form->setValues($values);
$form->setErrors($errors);
?>
<h2>Ubah Kategori</h2>
<?php if (isset($errors['_'])): ?><div class="alert error-box"><?= e($errors['_']) ?></div><?php endif; ?>
<?php $form->displayForm(); ?>
