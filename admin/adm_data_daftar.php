<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_filter_admin.php';

wajib_admin();

[$where, $params, $f] = bangun_filter_admin($_GET);
$hal = max(1, (int)($_GET['hal'] ?? 1));

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$jumlah_hal = max(1, (int)ceil($total / PER_HALAMAN));
$hal    = min($hal, $jumlah_hal);
$offset = ($hal - 1) * PER_HALAMAN;

$stmt = $pdo->prepare("SELECT p.id, p.nama_pemohon, p.no_ktp, p.alamat, p.kondisi_atap,
                              p.kondisi_dinding, p.created_at,
                              kel.nama AS kelurahan, kec.nama AS kecamatan
                       FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       JOIN kecamatan kec ON kec.id = kel.kecamatan_id
                       WHERE $where
                       ORDER BY p.id DESC
                       LIMIT " . PER_HALAMAN . " OFFSET $offset");
$stmt->execute($params);
$daftar = $stmt->fetchAll();

$judul_halaman = 'Semua Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Semua Data Rumah (<?= $total ?>)</h2>
    <?= flash_tampilkan() ?>

    <?php filter_admin_form($pdo, $f); ?>

    <div class="bar-atas">
        <span></span>
        <a class="tombol-sekunder"
           href="<?= BASE_URL ?>/admin/adm_export.php?<?= e(http_build_query($f)) ?>">Ekspor hasil filter</a>
    </div>

    <div class="tabel-gulir">
    <table class="tabel">
        <thead>
            <tr><th>No</th><th>Nama Pemohon</th><th>NIK</th><th>Kecamatan</th><th>Kel/Desa</th>
                <th>Atap</th><th>Dinding</th><th>Diinput</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="9">Tidak ada data.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $i => $r): ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td>
                <td><?= e($r['nama_pemohon']) ?></td>
                <td><?= e($r['no_ktp']) ?></td>
                <td><?= e($r['kecamatan']) ?></td>
                <td><?= e($r['kelurahan']) ?></td>
                <td><?= e(label_opsi(opsi_kondisi_atap(), $r['kondisi_atap'])) ?></td>
                <td><?= e(label_opsi(opsi_kondisi_dinding(), $r['kondisi_dinding'])) ?></td>
                <td><?= e(tanggal_indo($r['created_at'])) ?></td>
                <td class="aksi">
                    <a href="<?= BASE_URL ?>/admin/adm_data_detail.php?id=<?= (int)$r['id'] ?>">Detail</a>
                    <a href="<?= BASE_URL ?>/admin/adm_data_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="<?= BASE_URL ?>/admin/adm_data_hapus.php" style="display:inline"
                          data-konfirmasi="Hapus data ini beserta fotonya?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="tombol-bahaya">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php if ($jumlah_hal > 1): ?>
        <div class="paginasi">
        <?php
        $gap = false;
        for ($p = 1; $p <= $jumlah_hal; $p++) {
            if ($p === 1 || $p === $jumlah_hal || abs($p - $hal) <= 3) {
                $gap = false;
                $kelas = ($p === $hal) ? 'aktif' : '';
                echo '<a class="' . $kelas . '" href="?' . e(http_build_query($f + ['hal' => $p])) . '">' . $p . '</a>';
            } elseif (!$gap) {
                echo '<span>&hellip;</span>';
                $gap = true;
            }
        }
        ?>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>