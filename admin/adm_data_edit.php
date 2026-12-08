<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_upload.php';

wajib_admin();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM pendataan WHERE id = ?');
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) {
    flash_error('Data tidak ditemukan.');
    redirect('admin/adm_data_daftar.php');
}

$kel_id = (int)$d['kelurahan_id'];   // kelurahan tidak bisa diubah lewat form
$balik  = "admin/adm_data_edit.php?id=$id";

// ================= PROSES SIMPAN =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        flash_error('Total ukuran foto terlalu besar untuk server. Perkecil foto atau naikkan post_max_size.');
        redirect($balik);
    }
    csrf_verifikasi();

    $in = [
        'nama_pemohon'    => trim($_POST['nama_pemohon'] ?? ''),
        'jenis_kelamin'   => $_POST['jenis_kelamin'] ?? '',
        'no_kk'           => preg_replace('/\D/', '', $_POST['no_kk'] ?? ''),
        'no_ktp'          => preg_replace('/\D/', '', $_POST['no_ktp'] ?? ''),
        'no_hp'           => preg_replace('/[\s\-]/', '', trim($_POST['no_hp'] ?? '')),
        'alamat'          => trim($_POST['alamat'] ?? ''),
        'status_tanah'    => $_POST['status_tanah'] ?? '',
        'kondisi_atap'    => $_POST['kondisi_atap'] ?? '',
        'kondisi_dinding' => $_POST['kondisi_dinding'] ?? '',
        'dinding_lainnya' => trim($_POST['dinding_lainnya'] ?? ''),
        'kondisi_lantai'  => $_POST['kondisi_lantai'] ?? '',
        'latitude'        => trim($_POST['latitude'] ?? ''),
        'longitude'       => trim($_POST['longitude'] ?? ''),
    ];

    $errors = [];
    if ($in['nama_pemohon'] === '' || mb_strlen($in['nama_pemohon']) > 100) $errors[] = 'Nama pemohon wajib diisi (maksimal 100 karakter).';
    if (!isset(opsi_jenis_kelamin()[$in['jenis_kelamin']]))   $errors[] = 'Jenis kelamin wajib dipilih.';
    if (!preg_match('/^\d{16}$/', $in['no_kk']))              $errors[] = 'Nomor KK harus 16 digit angka.';
    if (!preg_match('/^\d{16}$/', $in['no_ktp']))             $errors[] = 'Nomor KTP harus 16 digit angka.';
    if (!preg_match('/^(\+62|62|0)8\d{8,12}$/', $in['no_hp'])) $errors[] = 'Nomor HP/WA tidak valid (contoh: 081234567890).';
    if ($in['alamat'] === '')                                 $errors[] = 'Alamat lengkap wajib diisi.';
    if (!isset(opsi_status_tanah()[$in['status_tanah']]))     $errors[] = 'Status kepemilikan tanah wajib dipilih.';
    if (!isset(opsi_kondisi_atap()[$in['kondisi_atap']]))     $errors[] = 'Kondisi atap wajib dipilih.';
    if (!isset(opsi_kondisi_dinding()[$in['kondisi_dinding']])) $errors[] = 'Kondisi dinding wajib dipilih.';
    if ($in['kondisi_dinding'] === 'lainnya' &&
        ($in['dinding_lainnya'] === '' || mb_strlen($in['dinding_lainnya']) > 150)) {
        $errors[] = 'Jelaskan kondisi dinding lainnya (maksimal 150 karakter).';
    }
    if (!isset(opsi_kondisi_lantai()[$in['kondisi_lantai']])) $errors[] = 'Kondisi lantai wajib dipilih.';

    $lat = null;
    $lng = null;
    if ($in['latitude'] !== '' || $in['longitude'] !== '') {
        if (!is_numeric($in['latitude']) || !is_numeric($in['longitude']) ||
            (float)$in['latitude'] < -90 || (float)$in['latitude'] > 90 ||
            (float)$in['longitude'] < -180 || (float)$in['longitude'] > 180) {
            $errors[] = 'Koordinat GPS tidak valid. Isi keduanya dengan benar, atau kosongkan keduanya.';
        } else {
            $lat = (float)$in['latitude'];
            $lng = (float)$in['longitude'];
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM pendataan WHERE no_ktp = ? AND id <> ?');
        $stmt->execute([$in['no_ktp'], $id]);
        if ($stmt->fetch()) $errors[] = 'Nomor KTP ini sudah pernah didata.';
    }

    if ($errors) {
        $_SESSION['old_input']   = $in;
        $_SESSION['form_errors'] = $errors;
        redirect($balik);
    }

    $dinding_lain = ($in['kondisi_dinding'] === 'lainnya') ? $in['dinding_lainnya'] : null;

    try {
        $pdo->beginTransaction();

        $pdo->prepare('UPDATE pendataan SET
                nama_pemohon = ?, jenis_kelamin = ?, no_kk = ?, no_ktp = ?, alamat = ?, no_hp = ?,
                status_tanah = ?, kondisi_atap = ?, kondisi_dinding = ?, dinding_lainnya = ?,
                kondisi_lantai = ?, latitude = ?, longitude = ?
            WHERE id = ?')
            ->execute([
                $in['nama_pemohon'], $in['jenis_kelamin'], $in['no_kk'], $in['no_ktp'],
                $in['alamat'], $in['no_hp'], $in['status_tanah'], $in['kondisi_atap'],
                $in['kondisi_dinding'], $dinding_lain, $in['kondisi_lantai'], $lat, $lng, $id,
            ]);

        $simpan_foto = $pdo->prepare('INSERT INTO foto_rumah (pendataan_id, posisi, nama_file)
                                      VALUES (?,?,?)
                                      ON DUPLICATE KEY UPDATE nama_file = VALUES(nama_file)');

        foreach (array_keys(opsi_posisi_foto()) as $p) {
            $berkas = $_FILES['foto_' . $p] ?? null;
            if (!$berkas || $berkas['error'] === UPLOAD_ERR_NO_FILE) continue;
            $hasil = simpan_foto($berkas, $kel_id, $id, $p);
            if (!$hasil['ok']) throw new RuntimeException($hasil['pesan']);
            $simpan_foto->execute([$id, $p, $hasil['nama']]);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        if ($ex instanceof PDOException && ($ex->errorInfo[1] ?? 0) == 1062) {
            $pesan = 'Nomor KTP ini sudah pernah didata.';
        } elseif ($ex instanceof RuntimeException) {
            $pesan = $ex->getMessage();
        } else {
            $pesan = MODE_DEBUG ? $ex->getMessage() : 'Terjadi kesalahan saat menyimpan data.';
        }
        $_SESSION['old_input']   = $in;
        $_SESSION['form_errors'] = [$pesan . ' (Pilih ulang foto jika ada yang diganti.)'];
        redirect($balik);
    }

    flash_sukses('Data berhasil diperbarui.');
    redirect("admin/adm_data_detail.php?id=$id");
}

// ================= TAMPIL FORM =================
$stmt = $pdo->prepare('SELECT posisi, id FROM foto_rumah WHERE pendataan_id = ?');
$stmt->execute([$id]);
$foto_ada = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$w = info_wilayah($pdo, $kel_id);

$mode        = 'ubah';
$form_action = BASE_URL . '/admin/adm_data_edit.php?id=' . $id;
$url_batal   = BASE_URL . '/admin/adm_data_detail.php?id=' . $id;

$judul_halaman = 'Edit Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Edit Data: <?= e($d['nama_pemohon']) ?></h2>
    <p class="catatan">Wilayah: <?= e($w['kelurahan']) ?>, <?= e($w['kecamatan']) ?> (tidak dapat diubah dari form ini)</p>
    <?= flash_tampilkan() ?>
    <?php include __DIR__ . '/../includes/inc_form_pendataan.php'; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>