<?php
// Konfigurasi aplikasi. Sesuaikan dengan lingkungan lokal Anda.
// Jangan unggah kredensial database produksi ke repository publik.
return [
    "host"     => "localhost",
    "username" => "root",
    "password" => "",
    "db_name"  => "latihan_oop",
    // Path folder project di web server (tanpa slash di akhir).
    // Harus sama dengan RewriteBase pada .htaccess.
    // (LAB10_BASE_URL hanya diisi oleh router-dev.php saat memakai "php -S".)
    "base_url" => defined("LAB10_BASE_URL") ? LAB10_BASE_URL : "/Lab10Web",
];
