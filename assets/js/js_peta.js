(function () {
    var el = document.getElementById('peta');
    if (!el || typeof L === 'undefined') return;

    var titik = [];
    try { titik = JSON.parse(el.dataset.titik || '[]'); } catch (e) {}

    var peta = L.map('peta').setView([1.0, 103.4], 10);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(peta);

    var warna = { baik: '#2e7d32', rusak_ringan: '#ef6c00', rusak_berat: '#c62828' };
    var batas = [];

    titik.forEach(function (t) {
        var m = L.circleMarker([t.lat, t.lng], {
            radius: 8, color: '#ffffff', weight: 1.5,
            fillColor: warna[t.atap] || '#1565c0', fillOpacity: 0.9
        }).addTo(peta);

        // Popup dibuat lewat DOM (textContent) supaya aman dari XSS
        var box = document.createElement('div');
        var judul = document.createElement('strong');
        judul.textContent = t.nama;
        box.appendChild(judul);
        box.appendChild(document.createElement('br'));
        box.appendChild(document.createTextNode(t.alamat));
        box.appendChild(document.createElement('br'));
        box.appendChild(document.createTextNode('Atap: ' + t.atap_label));
        box.appendChild(document.createElement('br'));
        var a = document.createElement('a');
        a.href = t.url;
        a.textContent = 'Lihat detail';
        box.appendChild(a);

        m.bindPopup(box);
        batas.push([t.lat, t.lng]);
    });

    if (batas.length) peta.fitBounds(batas, { padding: [30, 30], maxZoom: 16 });
})();