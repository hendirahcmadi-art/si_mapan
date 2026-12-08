<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT p.*, kel.nama AS kelurahan, kec.nama AS kecamatan, u.nama AS operator_nama
                       FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       JOIN kecamatan kec ON kec.id = kel.kecamatan_id
                       LEFT JOIN users u ON u.id = p.user_id
                       WHERE p.id = ?');
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) {
    flash_error('Data tidak ditemukan.');
    redirect('admin/adm_data_daftar.php');
}

$stmt = $pdo->prepare('SELECT posisi, id FROM foto_rumah WHERE pendataan_id = ?');
$stmt->execute([$id]);
$foto = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$dinding = label_opsi(opsi_kondisi_dinding(), $d['kondisi_dinding']);
if ($d['kondisi_dinding'] === 'lainnya' && $d['dinding_lainnya']) {
    $dinding .= ': ' . $d['dinding_lainnya'];
}

$baris = [
    'Kecamatan'           => $d['kecamatan'],
    'Kelurahan / Desa'    => $d['kelurahan'],
    'Nama Pemohon'        => $d['nama_pemohon'],
    'Jenis Kelamin'       => label_opsi(opsi_jenis_kelamin(), $d['jenis_kelamin']),
    'Nomor KK'            => $d['no_kk'],
    'Nomor KTP'           => $d['no_ktp'],
    'Nomor HP / WA'       => $d['no_hp'],
    'Alamat Lokasi Rumah' => $d['alamat'],
    'Status Tanah'        => label_opsi(opsi_status_tanah(), $d['status_tanah']),
    'Kondisi Atap'        => label_opsi(opsi_kondisi_atap(), $d['kondisi_atap']),
    'Kondisi Dinding'     => $dinding,
    'Kondisi Lantai'      => label_opsi(opsi_kondisi_lantai(), $d['kondisi_lantai']),
    'Diinput oleh'        => $d['operator_nama'] ?: '(akun sudah dihapus)',
    'Diinput'             => tanggal_indo($d['created_at']),
    'Terakhir diubah'     => tanggal_indo($d['updated_at']),
];

$judul_halaman = 'Detail Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Detail: <?= e($d['nama_pemohon']) ?></h2>
    <?= flash_tampilkan() ?>

    <div class="bar-atas">
        <a class="tombol-sekunder" href="<?= BASE_URL ?>/admin/adm_data_daftar.php">&larr; Kembali</a>
        <span>
            <a class="tombol" href="<?= BASE_URL ?>/admin/adm_data_edit.php?id=<?= (int)$d['id'] ?>">Edit</a>
            <form method="post" action="<?= BASE_URL ?>/admin/adm_data_hapus.php" style="display:inline"
                  data-konfirmasi="Hapus data ini beserta fotonya?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                <button type="submit" class="tombol-bahaya">Hapus</button>
            </form>
        </span>
    </div>

    <section class="kartu">
        <table class="tabel tabel-detail">
            <?php foreach ($baris as $label => $nilai): ?>
                <tr><th><?= e($label) ?></th><td><?= nl2br(e($nilai)) ?></td></tr>
            <?php endforeach; ?>
            <tr>
                <th>Koordinat GPS</th>
                <td>
                    <?php if ($d['latitude'] !== null && $d['longitude'] !== null): ?>
                        <?= e($d['latitude']) ?>, <?= e($d['longitude']) ?>
                        &nbsp;<a target="_blank" rel="noopener"
                           href="https://www.openstreetmap.org/?mlat=<?= e($d['latitude']) ?>&amp;mlon=<?= e($d['longitude']) ?>#map=18/<?= e($d['latitude']) ?>/<?= e($d['longitude']) ?>">Lihat di peta</a>
                    <?php else: ?>
                        Tidak diisi
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </section>

    <section class="kartu">
        <h3>Foto Rumah</h3>
        <div class="grid-foto">
            <?php foreach (opsi_posisi_foto() as $posisi => $teks): ?>
                <div class="kotak-foto">
                    <strong><?= e($teks) ?></strong>
                    <?php if (!empty($foto[$posisi])): ?>
                        <a target="_blank" href="<?= BASE_URL ?>/api/api_foto.php?id=<?= (int)$foto[$posisi] ?>">
                            <img class="preview" src="<?= BASE_URL ?>/api/api_foto.php?id=<?= (int)$foto[$posisi] ?>"
                                 alt="<?= e($teks) ?>">
                        </a>
                    <?php else: ?>
                        <p class="catatan">Belum ada foto.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>