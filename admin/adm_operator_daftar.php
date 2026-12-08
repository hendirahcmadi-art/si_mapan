<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();

$status = $_GET['status'] ?? '';
if (!in_array($status, ['pending', 'aktif', 'nonaktif'], true)) {
    $status = '';
}

$sql = "SELECT u.id, u.nama, u.username, u.status, u.created_at,
               kel.nama AS kelurahan, kec.nama AS kecamatan,
               (SELECT COUNT(*) FROM pendataan WHERE user_id = u.id) AS jml_data
        FROM users u
        LEFT JOIN kelurahan kel ON kel.id = u.kelurahan_id
        LEFT JOIN kecamatan kec ON kec.id = kel.kecamatan_id
        WHERE u.role = 'operator'";
$params = [];
if ($status !== '') {
    $sql .= ' AND u.status = ?';
    $params[] = $status;
}
$sql .= " ORDER BY FIELD(u.status, 'pending', 'aktif', 'nonaktif'), kec.nama, kel.nama";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar = $stmt->fetchAll();

$judul_halaman = 'Akun Operator';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Akun Operator (<?= count($daftar) ?>)</h2>
    <?= flash_tampilkan() ?>

    <div class="tab-status">
        <a class="<?= $status === '' ? 'aktif' : '' ?>" href="?">Semua</a>
        <a class="<?= $status === 'pending' ? 'aktif' : '' ?>" href="?status=pending">Menunggu</a>
        <a class="<?= $status === 'aktif' ? 'aktif' : '' ?>" href="?status=aktif">Aktif</a>
        <a class="<?= $status === 'nonaktif' ? 'aktif' : '' ?>" href="?status=nonaktif">Nonaktif</a>
    </div>

    <div class="tabel-gulir">
    <table class="tabel">
        <thead>
            <tr><th>Nama</th><th>Username</th><th>Kecamatan</th><th>Kel/Desa</th>
                <th>Data Diinput</th><th>Status</th><th>Daftar</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="8">Tidak ada akun operator.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['username']) ?></td>
                <td><?= e($r['kecamatan'] ?? '-') ?></td>
                <td><?= e($r['kelurahan'] ?? '-') ?></td>
                <td><?= (int)$r['jml_data'] ?></td>
                <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td><?= e(tanggal_indo($r['created_at'])) ?></td>
                <td class="aksi">
                    <?php if ($r['status'] !== 'aktif'): ?>
                        <form method="post" action="<?= BASE_URL ?>/admin/adm_operator_status.php" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="status" value="aktif">
                            <button type="submit">Aktifkan</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'aktif'): ?>
                        <form method="post" action="<?= BASE_URL ?>/admin/adm_operator_status.php" style="display:inline"
                              data-konfirmasi="Nonaktifkan akun ini? Operator langsung tidak bisa login.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="status" value="nonaktif">
                            <button type="submit" class="tombol-bahaya">Nonaktifkan</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/admin/adm_operator_reset.php?id=<?= (int)$r['id'] ?>">Reset password</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>