<?php defined('APP') or exit; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lab10Web - Praktikum Pemrograman Web</title>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/style.css">
</head>
<body>
<header><h1>Lab10Web - Aplikasi Modular PHP</h1></header>
<div class="layout">
<?php include __DIR__ . "/sidebar.php"; ?>
<main>
<?php if ($msg = flash()): ?>
<div class="alert"><?= e($msg) ?></div>
<?php endif; ?>
