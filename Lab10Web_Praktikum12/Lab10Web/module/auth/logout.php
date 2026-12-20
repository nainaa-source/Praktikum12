<?php defined('APP') or exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? '')) {
    http_response_code(405);
    echo '<h2>Permintaan tidak valid</h2><p>Logout harus dikirim melalui form.</p>';
    return;
}

Auth::logout();
flash('Anda berhasil logout.');
redirect('auth/login');
