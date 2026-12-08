<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT u.id, u.nama, u.username, kel.nama AS kelurahan
                       FROM users u LEFT JOIN kelurahan kel ON kel.id = u.kelurahan_id
                       WHERE u.id = ? AND u.role = 'operator'");
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    flash_error('Akun operator tidak ditemukan.');
    redirect('admin/adm_operator_daftar.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();
    $baru       = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (strlen($baru) < 8)      $errors[] = 'Password baru minimal 8 karakter.';
    if ($baru !== $konfirmasi)  $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
        flash_sukses('Password ' . $u['nama'] . ' berhasil direset. Sampaikan password baru kepada operator.');
        redirect('admin/adm_operator_daftar.php');
    }
}

$judul_halaman = 'Reset Password';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Reset Password Operator</h2>

    <section class="kartu">
        <p>
            <strong><?= e($u['nama']) ?></strong> (<?= e($u['username']) ?>)<br>
            <small><?= e($u['kelurahan'] ?? '-') ?></small>
        </p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <label for="password_baru">Password baru (minimal 8 karakter)</label>
            <input type="text" id="password_baru" name="password_baru" minlength="8" required>

            <label for="konfirmasi">Ulangi password baru</label>
            <input type="text" id="konfirmasi" name="konfirmasi" minlength="8" required>

            <div class="aksi-form">
                <button type="submit">Reset Password</button>
                <a class="tombol-sekunder" href="<?= BASE_URL ?>/admin/adm_operator_daftar.php">Batal</a>
            </div>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>