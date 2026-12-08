<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_operator();
$kel_id = kelurahan_id_sesi();

$q   = trim($_GET['q'] ?? '');
$hal = max(1, (int)($_GET['hal'] ?? 1));

// Filter kelurahan SELALU ada, nilainya dari sesi
$where  = 'kelurahan_id = ?';
$params = [$kel_id];
if ($q !== '') {
    $where .= ' AND (nama_pemohon LIKE ? OR no_ktp LIKE ? OR no_kk LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pendataan WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$jumlah_hal = max(1, (int)ceil($total / PER_HALAMAN));
$hal    = min($hal, $jumlah_hal);
$offset = ($hal - 1) * PER_HALAMAN;

$stmt = $pdo->prepare("SELECT id, nama_pemohon, no_ktp, alamat, kondisi_atap, kondisi_dinding, created_at
                       FROM pendataan WHERE $where
                       ORDER BY id DESC LIMIT " . PER_HALAMAN . " OFFSET $offset");
$stmt->execute($params);
$daftar = $stmt->fetchAll();

$judul_halaman = 'Data Rumah';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Data Rumah Tidak Layak Huni (<?= $total ?>)</h2>
    <?= flash_tampilkan() ?>

    <div class="bar-atas">
        <form method="get" class="form-cari">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIK / No. KK">
            <button type="submit">Cari</button>
        </form>
        <a class="tombol" href="<?= BASE_URL ?>/operator/op_data_tambah.php">+ Tambah Data</a>
    </div>

    <div class="tabel-gulir">
    <table class="tabel">
        <thead>
            <tr><th>No</th><th>Nama Pemohon</th><th>NIK</th><th>Alamat</th>
                <th>Atap</th><th>Dinding</th><th>Diinput</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="8">Tidak ada data.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $i => $r): ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td>
                <td><?= e($r['nama_pemohon']) ?></td>
                <td><?= e($r['no_ktp']) ?></td>
                <td><?= e(mb_strimwidth($r['alamat'], 0, 50, '...')) ?></td>
                <td><?= e(label_opsi(opsi_kondisi_atap(), $r['kondisi_atap'])) ?></td>
                <td><?= e(label_opsi(opsi_kondisi_dinding(), $r['kondisi_dinding'])) ?></td>
                <td><?= e(tanggal_indo($r['created_at'])) ?></td>
                <td class="aksi">
                    <a href="<?= BASE_URL ?>/operator/op_data_detail.php?id=<?= (int)$r['id'] ?>">Detail</a>
                    <a href="<?= BASE_URL ?>/operator/op_data_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="<?= BASE_URL ?>/operator/op_data_hapus.php"
                          onsubmit="return confirm('Hapus data ini beserta fotonya?');" style="display:inline">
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
            <?php for ($p = 1; $p <= $jumlah_hal; $p++): ?>
                <a class="<?= $p === $hal ? 'aktif' : '' ?>"
                   href="?<?= e(http_build_query(['q' => $q, 'hal' => $p])) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>