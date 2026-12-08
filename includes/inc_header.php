<?php
$judul_tab = isset($judul_halaman) ? $judul_halaman . ' - ' . APP_NAMA : APP_NAMA;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_tab) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/simapan_style.css">
</head>
<body>
<header class="topbar">
    <span class="brand"><?= e(APP_NAMA) ?></span>
    <span class="pengguna">
        <?= e($_SESSION['nama'] ?? '') ?> (<?= e($_SESSION['role'] ?? '') ?>)
        &nbsp;|&nbsp; <a href="<?= BASE_URL ?>/logout.php">Keluar</a>
    </span>
</header>
<div class="layout">