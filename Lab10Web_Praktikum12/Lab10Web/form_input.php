<?php
// Bagian 4 & Latihan 2 - penggunaan class Form
require_once __DIR__ . '/class/Form.php';

$form = new Form("", "Simpan Data");
$form->addField("nama", "Nama Lengkap", "text", [], ["required" => true]);
$form->addField("email", "Email", "email", [], ["required" => true]);
$form->addField("pass", "Password", "password", [], ["required" => true]);
$form->addField("tgl_lahir", "Tanggal Lahir", "date", [], ["required" => true]);
$form->addField("jenis_kelamin", "Jenis Kelamin", "radio", [
    "L" => "Laki-laki", "P" => "Perempuan"
], ["required" => true]);
$form->addField("agama", "Agama", "select", [
    "Islam" => "Islam", "Kristen" => "Kristen", "Katolik" => "Katolik",
    "Hindu" => "Hindu", "Budha" => "Budha"
], ["default" => "Islam"]);
$form->addField("hobi", "Hobi", "checkbox", [
    "Membaca" => "Membaca", "Coding" => "Coding", "Traveling" => "Traveling"
]);
$form->addField("alamat", "Alamat Lengkap", "textarea", [], ["default" => ""]);

$diterima = null;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $diterima = $_POST;
    unset($diterima["pass"]);           // password tidak ditampilkan kembali
    $form->setValues($_POST);           // isi ulang form dengan data yang dikirim
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><title>Form Mahasiswa</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body style="padding:20px">
<h2>Form Input Mahasiswa</h2>
<?php $form->displayForm(); ?>

<?php if ($diterima !== null): ?>
<h3>Data yang diterima (sudah di-escape)</h3>
<table class="data-table">
<?php foreach ($diterima as $k => $v): ?>
<tr>
    <th><?= htmlspecialchars($k, ENT_QUOTES, "UTF-8") ?></th>
    <td><?= htmlspecialchars(is_array($v) ? implode(", ", $v) : $v, ENT_QUOTES, "UTF-8") ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</body>
</html>
