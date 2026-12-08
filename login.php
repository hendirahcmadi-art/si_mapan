<?php
require __DIR__ . '/config/config_app.php';
require __DIR__ . '/config/config_database.php';
require __DIR__ . '/includes/inc_fungsi.php';
require __DIR__ . '/includes/inc_csrf.php';

// Kalau sudah login, arahkan ke dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, username, password, role, kelurahan_id, status
                               FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Username atau password salah.';
        } elseif ($user['status'] === 'pending') {
            $error = 'Akun kamu belum diaktifkan oleh admin.';
        } elseif ($user['status'] === 'nonaktif') {
            $error = 'Akun kamu dinonaktifkan. Hubungi admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['nama']         = $user['nama'];
            $_SESSION['role']         = $user['role'];
            $_SESSION['kelurahan_id'] = $user['kelurahan_id']; // NULL untuk admin

            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SI MAPAN Kabupaten Karimun</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/simapan_style.css">
</head>
<body class="halaman-auth">
    <div class="kotak-auth">
        <h1>SI MAPAN</h1>
        <p>Pendataan Rumah Tidak Layak Huni<br>Kabupaten Karimun</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($_GET['daftar'])): ?>
            <div class="alert alert-sukses">
                Pendaftaran berhasil. Tunggu admin mengaktifkan akun kamu.
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrf_field() ?>

            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= e($_POST['username'] ?? '') ?>" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Masuk</button>
        </form>

        <p class="tautan-bawah">
            Operator belum punya akun?
            <a href="<?= BASE_URL ?>/register_operator.php">Daftar di sini</a>
        </p>
    </div>
</body>
</html>