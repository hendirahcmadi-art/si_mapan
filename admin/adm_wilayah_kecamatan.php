<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();

// Daftar bawaan untuk form tambah (hanya isian awal, tetap bisa diedit)
$kecamatan_bawaan = [
    'Karimun', 'Tebing', 'Meral', 'Meral Barat', 'Selat Gelam',
    'Buru', 'Kundur', 'Kundur Utara', 'Kundur Barat', 'Belat',
    'Ungar', 'Moro', 'Durai', 'Sugie Besar',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah') {
            // Satu nama per baris, bisa banyak sekaligus
            $baris = preg_split('/\r\n|\r|\n/', $_POST['nama_daftar'] ?? '');
            $stmt  = $pdo->prepare('INSERT IGNORE INTO kecamatan (nama) VALUES (?)');
            $masuk = 0;
            foreach ($baris as $nama) {
                $nama = trim($nama);
                if ($nama === '' || mb_strlen($nama) > 100) continue;
                $stmt->execute([$nama]);
                $masuk += $stmt->rowCount();
            }
            flash_sukses("$masuk kecamatan ditambahkan (nama yang sudah ada dilewati).");

        } elseif ($aksi === 'ubah') {
            $id   = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            if ($id < 1 || $nama === '' || mb_strlen($nama) > 100) {
                flash_error('Nama kecamatan tidak valid.');
            } else {
                $pdo->prepare('UPDATE kecamatan SET nama = ? WHERE id = ?')->execute([$nama, $id]);
                flash_sukses('Kecamatan berhasil diubah.');
            }

        } elseif ($aksi === 'hapus') {
            $id   = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kelurahan WHERE kecamatan_id = ?');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                flash_error('Tidak bisa dihapus, kecamatan ini masih punya kelurahan/desa.');
            } else {
                $pdo->prepare('DELETE FROM kecamatan WHERE id = ?')->execute([$id]);
                flash_sukses('Kecamatan berhasil dihapus.');
            }
        }
    } catch (PDOException $ex) {
        flash_error('Gagal menyimpan. Nama kecamatan mungkin sudah ada.');
    }

    redirect('admin/adm_wilayah_kecamatan.php');
}

$daftar = $pdo->query(
    'SELECT k.id, k.nama,
            (SELECT COUNT(*) FROM kelurahan WHERE kecamatan_id = k.id) AS jml_kel
     FROM kecamatan k ORDER BY k.id'
)->fetchAll();

$judul_halaman = 'Data Kecamatan';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Data Kecamatan (<?= count($daftar) ?>)</h2>
    <?= flash_tampilkan() ?>

    <section class="kartu">
        <h3>Tambah Kecamatan</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah">
            <label for="nama_daftar">Nama kecamatan (satu nama per baris). Sudah terisi 14 kecamatan Kabupaten Karimun, nama yang sudah ada otomatis dilewati.</label>
            <textarea id="nama_daftar" name="nama_daftar" rows="14" required><?= e(implode("\n", $kecamatan_bawaan)) ?></textarea>
            <button type="submit">Simpan</button>
        </form>
    </section>

    <section class="kartu">
        <div class="tabel-gulir">
        <table class="tabel">
            <thead>
                <tr><th>No</th><th>Nama Kecamatan</th><th>Kel/Desa</th><th>Ubah Nama</th><th>Hapus</th></tr>
            </thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="5">Belum ada kecamatan. Klik Simpan pada form di atas.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($k['nama']) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/adm_wilayah_kelurahan.php?kecamatan_id=<?= (int)$k['id'] ?>">
                            <?= (int)$k['jml_kel'] ?> (kelola)
                        </a>
                    </td>
                    <td>
                        <form method="post" class="form-baris">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="ubah">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="text" name="nama" value="<?= e($k['nama']) ?>" maxlength="100" required>
                            <button type="submit">Simpan</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" data-konfirmasi="Hapus kecamatan ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <button type="submit" class="tombol-bahaya">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>