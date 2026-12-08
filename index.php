<?php
require __DIR__ . '/config/config_app.php';

if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: ' . BASE_URL . '/admin/adm_dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/operator/op_dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(APP_NAMA) ?> - <?= htmlspecialchars(APP_DESKRIPSI) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/simapan_landing.css">
</head>
<body class="landing">

    <div class="langit">
        <div class="matahari"></div>
        <div class="awan a1"></div>
        <div class="awan a2"></div>
        <div class="awan a3"></div>
    </div>

    <div class="bukit b1"></div>
    <div class="bukit b2"></div>

    <main class="isi-landing">
        <svg class="rumah" viewBox="0 0 200 170" aria-hidden="true">
            <!-- pohon -->
            <rect x="26" y="108" width="8" height="40" rx="3" fill="#8d6e63"/>
            <circle cx="30" cy="98" r="24" fill="#66bb6a"/>
            <circle cx="18" cy="110" r="14" fill="#81c784"/>
            <!-- rumah -->
            <rect x="62" y="82" width="100" height="66" rx="4" fill="#fff3c4"/>
            <polygon points="52,86 112,34 172,86" fill="#ef7b45"/>
            <rect x="100" y="108" width="24" height="40" rx="3" fill="#8d6e63"/>
            <circle cx="119" cy="129" r="2" fill="#ffc82e"/>
            <rect x="70" y="98" width="20" height="20" rx="2" fill="#81d4fa"/>
            <line x1="80" y1="98" x2="80" y2="118" stroke="#fff" stroke-width="2"/>
            <line x1="70" y1="108" x2="90" y2="108" stroke="#fff" stroke-width="2"/>
            <rect x="136" y="98" width="20" height="20" rx="2" fill="#81d4fa"/>
            <!-- tanah -->
            <rect x="0" y="146" width="200" height="6" rx="3" fill="#43a047"/>
        </svg>

        <h1 class="judul"><span>SI</span> <span>MAPAN</span></h1>
        <p class="sub">Sistem Pendataan Rumah Tidak Layak Huni</p>
        <p class="sub kecil">Kabupaten Karimun</p>

        <div class="aksi-landing">
            <a id="btn-masuk" class="tombol-masuk" href="<?= BASE_URL ?>/login.php">Masuk ke Website</a>
            <a class="tombol-daftar" href="<?= BASE_URL ?>/register_operator.php">Daftar sebagai Operator</a>
        </div>
    </main>

    <div id="tirai" class="tirai"></div>

    <script src="<?= BASE_URL ?>/assets/js/js_landing.js"></script>
</body>
</html>