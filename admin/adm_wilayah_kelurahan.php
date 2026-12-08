<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();

$kec_id = (int)($_GET['kecamatan_id'] ?? $_POST['kecamatan_id'] ?? 0);
$balik  = 'admin/adm_wilayah_kelurahan.php?kecamatan_id=' . $kec_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();
    $aksi = $_POST['aksi'] ?? '';

    $stmt = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ?');
    $stmt->execute([$kec_id]);
    if (!$stmt->fetch()) {
        flash_error('Pilih kecamatan terlebih dahulu.');
        redirect('admin/adm_wilayah_kelurahan.php');
    }

    try {
        if ($aksi === 'tambah') {
            $baris = preg_split('/\r\n|\r|\n/', $_POST['nama_daftar'] ?? '');
            $stmt  = $pdo->prepare('INSERT IGNORE INTO kelurahan (kecamatan_id, nama) VALUES (?, ?)');
            $masuk = 0;
            foreach ($baris as $nama) {
                $nama = trim($nama);
                if ($nama === '' || mb_strlen($nama) > 100) continue;
                $stmt->execute([$kec_id, $nama]);
                $masuk += $stmt->rowCount();
            }
            flash_sukses("$masuk kelurahan/desa ditambahkan (nama yang sudah ada dilewati).");

        } elseif ($aksi === 'ubah') {
            $id   = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            if ($id < 1 || $nama === '' || mb_strlen($nama) > 100) {
                flash_error('Nama kelurahan/desa tidak valid.');
            } else {
                $pdo->prepare('UPDATE kelurahan SET nama = ? WHERE id = ? AND kecamatan_id = ?')
                    ->execute([$nama, $id, $kec_id]);
                flash_sukses('Kelurahan/desa berhasil diubah.');
            }

        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM pendataan WHERE kelurahan_id = ?');
            $stmt->execute([$id]);
            $jml_data = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE kelurahan_id = ?');
            $stmt->execute([$id]);
            $jml_user = (int)$stmt->fetchColumn();

            if ($jml_data > 0 || $jml_user > 0) {
                flash_error('Tidak bisa dihapus, masih ada data rumah atau akun operator di kelurahan/desa ini.');
            } else {
                $pdo->prepare('DELETE FROM kelurahan WHERE id = ? AND kecamatan_id = ?')->execute([$id, $kec_id]);
                flash_sukses('Kelurahan/desa berhasil dihapus.');
            }
        }
    } catch (PDOException $ex) {
        flash_error('Gagal menyimpan. Nama mungkin sudah ada di kecamatan ini.');
    }

    redirect($balik);
}

$semua_kec = $pdo->query('SELECT id, nama FROM kecamatan ORDER BY nama')->fetchAll();

$daftar = [];
$nama_kec = '';
if ($kec_id > 0) {
    foreach ($semua_kec as $k) {
        if ((int)$k['id'] === $kec_id) $nama_kec = $k['nama'];
    }
    $stmt = $pdo->prepare("SELECT kel.id, kel.nama,
        (SELECT COUNT(*) FROM pendataan WHERE kelurahan_id = kel.id) AS jml_data,
        (SELECT nama FROM users WHERE kelurahan_id = kel.id AND role = 'operator'
            AND status IN ('pending','aktif') LIMIT 1) AS operator
        FROM kelurahan kel WHERE kel.kecamatan_id = ? ORDER BY kel.nama");
    $stmt->execute([$kec_id]);
    $daftar = $stmt->fetchAll();
}

$judul_halaman = 'Data Kelurahan';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Data Kelurahan / Desa</h2>
    <?= flash_tampilkan() ?>

    <section class="kartu">
        <form method="get" class="filter-bar">
            <div>
                <label for="kecamatan_id">Pilih Kecamatan</label>
                <select id="kecamatan_id" name="kecamatan_id" data-auto-submit>
                    <option value="0">-- Pilih kecamatan --</option>
                    <?php foreach ($semua_kec as $k): ?>
                        <option value="<?= (int)$k['id'] ?>" <?= $kec_id === (int)$k['id'] ? 'selected' : '' ?>>
                            <?= e($k['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-aksi"><button type="submit">Tampilkan</button></div>
        </form>
    </section>

    <?php if ($kec_id > 0 && $nama_kec !== ''): ?>
        <section class="kartu">
            <h3>Tambah Kelurahan/Desa di <?= e($nama_kec) ?></h3>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="tambah">
                <input type="hidden" name="kecamatan_id" value="<?= $kec_id ?>">
                <label for="nama_daftar">Satu nama per baris. Boleh tempel puluhan nama sekaligus.</label>
                <textarea id="nama_daftar" name="nama_daftar" rows="8" required
                          placeholder="Contoh:&#10;Desa A&#10;Desa B&#10;Kelurahan C"></textarea>
                <button type="submit">Simpan</button>
            </form>
        </section>

        <section class="kartu">
            <h3>Daftar di <?= e($nama_kec) ?> (<?= count($daftar) ?>)</h3>
            <div class="tabel-gulir">
            <table class="tabel">
                <thead>
                    <tr><th>No</th><th>Kelurahan / Desa</th><th>Operator</th><th>Data</th><th>Ubah Nama</th><th>Hapus</th></tr>
                </thead>
                <tbody>
                <?php if (!$daftar): ?>
                    <tr><td colspan="6">Belum ada kelurahan/desa.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama']) ?></td>
                        <td><?= e($r['operator'] ?? '-') ?></td>
                        <td><?= (int)$r['jml_data'] ?></td>
                        <td>
                            <form method="post" class="form-baris">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="ubah">
                                <input type="hidden" name="kecamatan_id" value="<?= $kec_id ?>">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <input type="text" name="nama" value="<?= e($r['nama']) ?>" maxlength="100" required>
                                <button type="submit">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" data-konfirmasi="Hapus kelurahan/desa ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="kecamatan_id" value="<?= $kec_id ?>">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="tombol-bahaya">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>