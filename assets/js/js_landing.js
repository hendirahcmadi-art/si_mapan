(function () {
    var tombol = document.getElementById('btn-masuk');
    var tirai  = document.getElementById('tirai');
    if (!tombol || !tirai) return;

    tombol.addEventListener('click', function (ev) {
        // Biarkan klik dengan Ctrl/Cmd/tab baru berjalan normal
        if (ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button !== 0) return;
        ev.preventDefault();

        // Lingkaran hijau melebar dari posisi tombol
        var r = tombol.getBoundingClientRect();
        tirai.style.left = (r.left + r.width / 2) + 'px';
        tirai.style.top  = (r.top + r.height / 2) + 'px';
        document.body.classList.add('keluar');
        tirai.classList.add('jalan');

        var tujuan = tombol.href;
        setTimeout(function () { window.location.href = tujuan; }, 700);
    });

    // Tombol Kembali di browser: bersihkan transisi
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.body.classList.remove('keluar');
            tirai.classList.remove('jalan');
        }
    });
})();