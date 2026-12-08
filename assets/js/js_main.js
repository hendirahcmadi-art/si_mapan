(function () {
    // Form dengan konfirmasi sebelum dikirim (tombol hapus, nonaktifkan, dll)
    document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!confirm(form.dataset.konfirmasi)) ev.preventDefault();
        });
    });

    // Select yang langsung mengirim form saat dipilih
    document.querySelectorAll('select[data-auto-submit]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    // Pesan sukses hilang otomatis
    document.querySelectorAll('.alert-sukses').forEach(function (el) {
        setTimeout(function () { el.style.display = 'none'; }, 6000);
    });
})();