<?php
/** @var array $d */
/** @var string $mode */
/** @var array $foto_ada */
/** @var string|null $form_action */
/** @var string|null $url_batal */
// Dipanggil oleh op_data_tambah.php, op_data_edit.php, dan adm_data_edit.php

$old  = $_SESSION['old_input'] ?? null;
$errs = $_SESSION['form_errors'] ?? [];
unset($_SESSION['old_input'], $_SESSION['form_errors']);

if (is_array($old)) {
    $d = array_merge($d, $old);
}
$v = function ($kunci) use ($d) { return e($d[$kunci] ?? ''); };
$wajib_foto = ($mode === 'tambah') ? 'required' : '';
?>

<?php if ($errs): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($form_action ?? BASE_URL . '/operator/op_data_simpan.php') ?>"
      enctype="multipart/form-data" autocomplete="off" id="form-pendataan"
      data-maks-mb="<?= FOTO_MAKS_BYTE / 1048576 ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <?php if ($mode === 'ubah'): ?>
        <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
    <?php endif; ?>

    <section class="kartu">
        <h3>Data Pemohon</h3>

        <label for="nama_pemohon">Nama Pemohon</label>
        <input type="text" id="nama_pemohon" name="nama_pemohon" maxlength="100"
               value="<?= $v('nama_pemohon') ?>" required>

        <label>Jenis Kelamin</label>
        <div class="baris-pilihan">
            <?php foreach (opsi_jenis_kelamin() as $nilai => $teks): ?>
                <label class="pilihan">
                    <input type="radio" name="jenis_kelamin" value="<?= e($nilai) ?>"
                        <?= (($d['jenis_kelamin'] ?? '') === $nilai) ? 'checked' : '' ?> required>
                    <?= e($teks) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <label for="no_kk">Nomor Kartu Keluarga (16 digit)</label>
        <input type="text" id="no_kk" name="no_kk" inputmode="numeric" maxlength="16"
               pattern="[0-9]{16}" value="<?= $v('no_kk') ?>" required>

        <label for="no_ktp">Nomor KTP / NIK (16 digit)</label>
        <input type="text" id="no_ktp" name="no_ktp" inputmode="numeric" maxlength="16"
               pattern="[0-9]{16}" value="<?= $v('no_ktp') ?>" required>

        <label for="no_hp">Nomor HP / WhatsApp Aktif</label>
        <input type="tel" id="no_hp" name="no_hp" maxlength="20"
               placeholder="08xxxxxxxxxx" value="<?= $v('no_hp') ?>" required>

        <label for="alamat">Alamat Lengkap Lokasi Rumah</label>
        <textarea id="alamat" name="alamat" rows="3" required><?= $v('alamat') ?></textarea>
    </section>

    <section class="kartu">
        <h3>Kondisi Rumah</h3>

        <label for="status_tanah">Status Kepemilikan Tanah</label>
        <select id="status_tanah" name="status_tanah" required>
            <option value="">-- Pilih --</option>
            <?= opsi_html(opsi_status_tanah(), $d['status_tanah'] ?? '') ?>
        </select>

        <label for="kondisi_atap">Kondisi Atap Rumah Saat Ini</label>
        <select id="kondisi_atap" name="kondisi_atap" required>
            <option value="">-- Pilih --</option>
            <?= opsi_html(opsi_kondisi_atap(), $d['kondisi_atap'] ?? '') ?>
        </select>

        <label for="kondisi_dinding">Kondisi Dinding Rumah Saat Ini</label>
        <select id="kondisi_dinding" name="kondisi_dinding" required>
            <option value="">-- Pilih --</option>
            <?= opsi_html(opsi_kondisi_dinding(), $d['kondisi_dinding'] ?? '') ?>
        </select>

        <div id="wrap-dinding-lain" style="display:none">
            <label for="dinding_lainnya">Sebutkan kondisi dinding lainnya</label>
            <input type="text" id="dinding_lainnya" name="dinding_lainnya" maxlength="150"
                   value="<?= $v('dinding_lainnya') ?>">
        </div>

        <label for="kondisi_lantai">Kondisi Lantai</label>
        <select id="kondisi_lantai" name="kondisi_lantai" required>
            <option value="">-- Pilih --</option>
            <?= opsi_html(opsi_kondisi_lantai(), $d['kondisi_lantai'] ?? '') ?>
        </select>
    </section>

    <section class="kartu">
        <h3>Titik Koordinat GPS (opsional)</h3>
        <div class="baris-dua">
            <div>
                <label for="latitude">Latitude</label>
                <input type="text" id="latitude" name="latitude" inputmode="decimal"
                       placeholder="contoh: 0.8330000" value="<?= $v('latitude') ?>">
            </div>
            <div>
                <label for="longitude">Longitude</label>
                <input type="text" id="longitude" name="longitude" inputmode="decimal"
                       placeholder="contoh: 103.4000000" value="<?= $v('longitude') ?>">
            </div>
        </div>
        <button type="button" id="btn-gps" class="tombol-sekunder">Ambil lokasi saat ini</button>
    </section>

    <section class="kartu">
        <h3>Foto Rumah</h3>
        <p class="catatan">
            Format JPG/PNG/WEBP, maksimal <?= FOTO_MAKS_BYTE / 1048576 ?> MB per foto.
            <?= $mode === 'ubah' ? 'Kosongkan jika tidak ingin mengganti foto.' : 'Kelima foto wajib diisi.' ?>
        </p>
        <div class="grid-foto">
            <?php foreach (opsi_posisi_foto() as $posisi => $teks): ?>
                <div class="kotak-foto">
                    <label for="foto_<?= e($posisi) ?>"><?= e($teks) ?></label>
                    <?php if (!empty($foto_ada[$posisi])): ?>
                        <img class="preview" id="prev_<?= e($posisi) ?>"
                             src="<?= BASE_URL ?>/api/api_foto.php?id=<?= (int)$foto_ada[$posisi] ?>"
                             alt="<?= e($teks) ?>">
                    <?php else: ?>
                        <img class="preview" id="prev_<?= e($posisi) ?>" alt="" style="display:none">
                    <?php endif; ?>
                    <input type="file" class="input-foto" id="foto_<?= e($posisi) ?>"
                           name="foto_<?= e($posisi) ?>" accept="image/jpeg,image/png,image/webp"
                           data-preview="prev_<?= e($posisi) ?>" <?= $wajib_foto ?>>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="aksi-form">
        <button type="submit">Simpan Data</button>
        <a class="tombol-sekunder" href="<?= e($url_batal ?? BASE_URL . '/operator/op_data_daftar.php') ?>">Batal</a>
    </div>
</form>

<script src="<?= BASE_URL ?>/assets/js/js_form_pendataan.js"></script>