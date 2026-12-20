<?php
// Bagian 6 - integrasi class Form dan Database
require_once __DIR__ . '/class/Form.php';
require_once __DIR__ . '/class/Database.php';

$pesan = "";
$errors = [];
$values = ["nama" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $values["nama"]  = trim($_POST["nama"] ?? "");
    $values["email"] = trim($_POST["email"] ?? "");

    if ($values["nama"] === "") {
        $errors["nama"] = "Nama wajib diisi.";
    }
    if (!filter_var($values["email"], FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Email harus valid.";
    }

    if (!$errors) {
        try {
            $db = new Database();
            $db->insertUser($values["nama"], $values["email"]);
            $pesan = "Data berhasil disimpan.";
            $values = ["nama" => "", "email" => ""];
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $pesan = ($e->getCode() === 1062)
                ? "Email sudah terdaftar."
                : "Data gagal disimpan.";
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $pesan = "Terjadi kesalahan saat menyimpan data.";
        }
    }
}

$form = new Form("", "Simpan Pengguna");
$form->addField("nama", "Nama Lengkap", "text", [], ["required" => true]);
$form->addField("email", "Email", "email", [], ["required" => true]);
$form->setValues($values);
$form->setErrors($errors);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><title>Tambah Pengguna</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body style="padding:20px">
<h2>Form Input User (OOP)</h2>
<?php if ($pesan !== ""): ?>
<p class="alert"><?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?></p>
<?php endif; ?>
<?php $form->displayForm(); ?>
</body>
</html>
