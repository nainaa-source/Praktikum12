<?php
// Bagian 5.3 / Latihan 3 - uji koneksi dan operasi class Database
require_once __DIR__ . '/class/Database.php';

try {
    $db = new Database();
    echo "<p>Koneksi database berhasil.</p>";

    echo "<h3>Daftar users</h3><ul>";
    foreach ($db->getAllUsers() as $u) {
        echo "<li>" . htmlspecialchars($u["nama"]) . " (" . htmlspecialchars($u["email"]) . ")</li>";
    }
    echo "</ul>";
    $db->close();
} catch (Throwable $e) {
    error_log($e->getMessage());
    echo "Koneksi/operasi database gagal. Periksa config.php dan service MySQL.";
}
