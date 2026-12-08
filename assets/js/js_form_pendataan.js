(function () {
    var form = document.getElementById('form-pendataan');
    if (!form) return;
    var maksMB = parseFloat(form.dataset.maksMb) || 5;

    // NIK dan KK: hanya angka, maksimal 16
    ['no_kk', 'no_ktp'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 16);
        });
    });

    // No HP: angka, +, spasi, strip
    var hp = document.getElementById('no_hp');
    if (hp) {
        hp.addEventListener('input', function () {
            this.value = this.value.replace(/[^\d+\s\-]/g, '');
        });
    }

    // Kolom "lainnya" untuk dinding
    var selDinding = document.getElementById('kondisi_dinding');
    var wrapLain   = document.getElementById('wrap-dinding-lain');
    function aturDinding() {
        wrapLain.style.display = (selDinding.value === 'lainnya') ? 'block' : 'none';
    }
    selDinding.addEventListener('change', aturDinding);
    aturDinding();

    // Preview foto + cek ukuran sebelum diunggah
    document.querySelectorAll('.input-foto').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var img = document.getElementById(inp.dataset.preview);
            var file = inp.files && inp.files[0];
            if (!file) return;
            if (file.size > maksMB * 1048576) {
                alert('Ukuran foto maksimal ' + maksMB + ' MB. Foto ini ' +
                      (file.size / 1048576).toFixed(1) + ' MB.');
                inp.value = '';
                return;
            }
            img.src = URL.createObjectURL(file);
            img.style.display = 'block';
        });
    });

    // Ambil koordinat GPS (butuh HTTPS atau localhost)
    var btnGps = document.getElementById('btn-gps');
    if (btnGps) {
        btnGps.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Perangkat ini tidak mendukung GPS.');
                return;
            }
            btnGps.disabled = true;
            btnGps.textContent = 'Mengambil lokasi...';
            navigator.geolocation.getCurrentPosition(function (p) {
                document.getElementById('latitude').value  = p.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = p.coords.longitude.toFixed(7);
                btnGps.disabled = false;
                btnGps.textContent = 'Ambil lokasi saat ini';
            }, function () {
                alert('Gagal mengambil lokasi. Pastikan izin lokasi diaktifkan.');
                btnGps.disabled = false;
                btnGps.textContent = 'Ambil lokasi saat ini';
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    }

    // Validasi akhir sebelum dikirim
    form.addEventListener('submit', function (ev) {
        var kk  = document.getElementById('no_kk').value;
        var ktp = document.getElementById('no_ktp').value;
        if (kk.length !== 16 || ktp.length !== 16) {
            alert('Nomor KK dan nomor KTP harus 16 digit.');
            ev.preventDefault();
        }
    });
})();