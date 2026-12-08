<?php
require __DIR__ . '/config/config_app.php';
require __DIR__ . '/config/config_database.php';
require __DIR__ . '/includes/inc_fungsi.php';
require __DIR__ . '/includes/inc_csrf.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];

$kecamatan = $pdo->query('SELECT id, nama FROM kecamatan ORDER BY id')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $nama           = trim($_POST['nama'] ?? '');
    $username       = trim($_POST['username'] ?? '');
    $password       = $_POST['password'] ?? '';
    $konfirmasi     = $_POST['konfirmasi'] ?? '';
    $kecamatan_id   = (int)($_POST['kecamatan_id'] ?? 0);
    // Rapikan: hapus spasi di tepi, spasi ganda jadi satu
    $nama_kelurahan = preg_replace('/\s+/u', ' ', trim($_POST['nama_kelurahan'] ?? ''));

    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errors[] = 'Username 4-30 karakter, hanya huruf, angka, dan underscore.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }
    if (mb_strlen($nama_kelurahan) < 3 || mb_strlen($nama_kelurahan) > 100 ||
        !preg_match("/^[\p{L}\p{N} .,'\/\-]+$/u", $nama_kelurahan)) {
        $errors[] = 'Nama kelurahan/desa 3-100 karakter, hanya huruf, angka, spasi, titik, koma, apostrof, strip, dan garis miring.';
    }

    // Kecamatan harus ada
    $stmt = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ?');
    $stmt->execute([$kecamatan_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'Kecamatan wajib dipilih.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username sudah dipakai.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Cari kelurahan di kecamatan ini (tidak membedakan huruf besar/kecil)
            $stmt = $pdo->prepare('SELECT id FROM kelurahan WHERE kecamatan_id = ? AND nama = ? LIMIT 1');
            $stmt->execute([$kecamatan_id, $nama_kelurahan]);
            $kelurahan_id = $stmt->fetchColumn();

            // Belum ada: buat otomatis
            if ($kelurahan_id === false) {
                $pdo->prepare('INSERT IGNORE INTO kelurahan (kecamatan_id, nama) VALUES (?, ?)')
                    ->execute([$kecamatan_id, $nama_kelurahan]);
                $stmt->execute([$kecamatan_id, $nama_kelurahan]);
                $kelurahan_id = $stmt->fetchColumn();
            }
            $kelurahan_id = (int)$kelurahan_id;

            // Satu kelurahan hanya boleh punya satu operator
            $stmt = $pdo->prepare("SELECT id FROM users
                                   WHERE role = 'operator' AND kelurahan_id = ?
                                     AND status IN ('pending','aktif')");
            $stmt->execute([$kelurahan_id]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                $errors[] = 'Kelurahan/desa ini sudah punya operator. Hubungi admin.';
            } else {
                $pdo->prepare("INSERT INTO users (nama, username, password, role, kelurahan_id, status)
                               VALUES (?, ?, ?, 'operator', ?, 'pending')")
                    ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $kelurahan_id]);
                $pdo->commit();

                header('Location: ' . BASE_URL . '/login.php?daftar=1');
                exit;
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (($ex->errorInfo[1] ?? 0) == 1062) {
                $errors[] = 'Username sudah dipakai.';
            } else {
                $errors[] = MODE_DEBUG ? $ex->getMessage() : 'Terjadi kesalahan saat mendaftar. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Operator - SI MAPAN</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/simapan_style.css">
</head>
<body class="halaman-auth">
    <div class="kotak-auth">
        <h1>Daftar Operator</h1>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrf_field() ?>

            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" maxlength="100"
                   value="<?= e($_POST['nama'] ?? '') ?>" required>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="30"
                   value="<?= e($_POST['username'] ?? '') ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" required>

            <label for="konfirmasi">Ulangi Password</label>
            <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" required>

            <label for="kecamatan_id">Kecamatan</label>
            <select id="kecamatan_id" name="kecamatan_id" required>
                <option value="">-- Pilih Kecamatan --</option>
                <?php foreach ($kecamatan as $k): ?>
                    <option value="<?= (int)$k['id'] ?>"
                        <?= ((int)($_POST['kecamatan_id'] ?? 0) === (int)$k['id']) ? 'selected' : '' ?>>
                        <?= e($k['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="nama_kelurahan">Kelurahan / Desa</label>
            <input type="text" id="nama_kelurahan" name="nama_kelurahan" maxlength="100"
                   placeholder="Ketik nama kelurahan / desa"
                   value="<?= e($_POST['nama_kelurahan'] ?? '') ?>" required>
            <p class="catatan">Tulis dengan benar sesuai nama resmi. Admin akan memeriksa sebelum akunmu diaktifkan.</p>

            <button type="submit">Daftar</button>
        </form>

        <p class="tautan-bawah">
            Sudah punya akun? <a href="<?= BASE_URL ?>/login.php">Masuk</a>
        </p>
    </div>
</body>
</html>