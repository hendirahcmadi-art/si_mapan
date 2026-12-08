<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_operator();
$kel_id = kelurahan_id_sesi();

$stmt = $pdo->prepare('SELECT nama, username, created_at FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$akun = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $lama       = $_POST['password_lama'] ?? '';
    $baru       = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($lama, $hash)) {
        $errors[] = 'Password lama salah.';
    }
    if (strlen($baru) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }
    if ($baru !== $konfirmasi) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }

    if (!$errors) {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        session_regenerate_id(true);
        flash_sukses('Password berhasil diganti.');
        redirect('operator/op_profil.php');
    }
}

$w = info_wilayah($pdo, $kel_id);

$judul_halaman = 'Profil Akun';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Profil Akun</h2>
    <?= flash_tampilkan() ?>

    <section class="kartu">
        <table class="tabel tabel-detail">
            <tr><th>Nama</th><td><?= e($akun['nama']) ?></td></tr>
            <tr><th>Username</th><td><?= e($akun['username']) ?></td></tr>
            <tr><th>Kelurahan / Desa</th><td><?= e($w['kelurahan']) ?></td></tr>
            <tr><th>Kecamatan</th><td><?= e($w['kecamatan']) ?></td></tr>
            <tr><th>Terdaftar sejak</th><td><?= e(tanggal_indo($akun['created_at'])) ?></td></tr>
        </table>
    </section>

    <section class="kartu">
        <h3>Ganti Password</h3>
        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <label for="password_lama">Password lama</label>
            <input type="password" id="password_lama" name="password_lama" required>

            <label for="password_baru">Password baru (minimal 8 karakter)</label>
            <input type="password" id="password_baru" name="password_baru" minlength="8" required>

            <label for="konfirmasi">Ulangi password baru</label>
            <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" required>

            <button type="submit">Simpan Password</button>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>