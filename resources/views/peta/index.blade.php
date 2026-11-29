@extends('layouts.app')

@section('title', 'Peta Sebaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/leaflet/leaflet.css') }}">
    <style>
        #petaSebaran { height: 68vh; min-height: 420px; border-radius: .75rem; background: #eef2f7; }
        .peta-legenda { background: #fff; padding: .5rem .75rem; border-radius: .5rem; box-shadow: 0 1px 6px rgba(0,0,0,.25); line-height: 1.5; font-size: .8rem; }
        .peta-legenda i { display: inline-block; width: 14px; height: 14px; margin-right: 6px; vertical-align: -2px; border: 1px solid rgba(0,0,0,.2); }
    </style>
@endpush

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-map',
        'eyebrow' => 'Analitik',
        'title' => 'Peta Sebaran per Desa/Kelurahan',
        'description' => 'Warna menunjukkan jumlah anak stunting, prevalensi stunting, atau jumlah KK desil 1. Klik wilayah untuk rincian dan tautan ke laporan.',
    ])

    <section class="panel p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small" for="metrikPeta">Tampilkan</label>
                <select id="metrikPeta" class="form-select form-select-sm">
                    @if ($bisaStunting)<option value="kasus">Jumlah anak stunting</option><option value="prevalensi">Prevalensi stunting (%)</option>@endif
                    @if ($bisaKemiskinan)<option value="desil1">Jumlah KK desil 1</option>@endif
                </select>
            </div>
            <div class="col-md-8 small text-muted">
                Batas wilayah bersumber dari GADM (kasar, hanya untuk gambaran sebaran). Wilayah abu-abu belum punya data atau tidak ditemukan padanannya.
            </div>
        </div>
    </section>

    <div id="petaSebaran" aria-label="Peta sebaran per desa/kelurahan"></div>

    <noscript><p class="text-muted mt-2">Peta membutuhkan JavaScript.</p></noscript>

@endsection

@push('scripts')
    <script src="{{ asset('assets/vendor/leaflet/leaflet.js') }}"></script>
    <script>
        (async function () {
            const peta = L.map('petaSebaran', { zoomSnap: 0.25 }).setView([0.78, 127.37], 11);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18, attribution: '&copy; OpenStreetMap | Batas: GADM',
            }).addTo(peta);

            const [geo, nilai] = await Promise.all([
                fetch(@json(asset('assets/data/ternate-desa.geojson'))).then((r) => {
                    if (!r.ok) {
                        document.getElementById('petaSebaran').innerHTML = '<p class="p-3 mb-0">Berkas batas wilayah belum tersedia. Salin GeoJSON ke <code>public/assets/data/ternate-desa.geojson</code>.</p>';
                        throw new Error('GeoJSON batas wilayah tidak ditemukan.');
                    }
                    return r.json();
                }),
                fetch(@json(route('peta.data')), { headers: { Accept: 'application/json' } }).then((r) => r.json()),
            ]);

            const metrikEl = document.getElementById('metrikPeta');
            const laporanBase = @json(route('laporan.index'));
            const urlLaporan = (d, metrik) => `${laporanBase}?modul=${metrik === 'desil1' ? 'kemiskinan' : 'stunting'}&kecamatan_id=${d.kecamatan_id}&desa_kelurahan_id=${d.desa_id}`;

            const WARNA_PREVALENSI = [[30, '#7f1d1d'], [20, '#dc2626'], [10, '#f59e0b'], [0, '#facc15']];
            const WARNA_DESIL = ['#fef3c7', '#fcd34d', '#f59e0b', '#dc2626', '#7f1d1d'];
            const ABU = '#cbd5e1';

            function skala(metrik) {
                if (metrik === 'prevalensi') {
                    return { label: (v) => `${v}%`, warna: (v) => (v === null ? ABU : WARNA_PREVALENSI.find(([batas]) => v >= batas)[1]) };
                }
                const kolom = metrik === 'kasus' ? 'kasus' : 'desil1';
                const maks = Math.max(1, ...Object.values(nilai).map((d) => d[kolom]));
                const langkah = Math.ceil(maks / 5);
                return { langkah, warna: (v) => (v === null || v === 0 ? ABU : WARNA_DESIL[Math.min(4, Math.floor((v - 1) / langkah))]) };
            }

            const nilaiMetrik = (d, metrik) => (!d ? null : metrik === 'prevalensi' ? d.prevalensi : metrik === 'kasus' ? d.kasus : d.desil1);

            const lapisan = L.geoJSON(geo, {
                style: () => ({ weight: 1, color: '#475569', fillOpacity: 0.8, fillColor: ABU }),
                onEachFeature(fitur, layer) {
                    const d = nilai[fitur.properties.key];
                    const isi = d
                        ? `<strong>${d.nama}</strong><br><span class="text-muted">Kec. ${d.kecamatan}</span><br>`
                            + `Anak diukur: ${d.diukur} (stunting ${d.kasus}${d.prevalensi !== null ? `, ${d.prevalensi}%` : ''})<br>`
                            + `KK aktif: ${d.kk} (desil 1: ${d.desil1})<br>`
                            + `<a href="${urlLaporan(d, metrikEl.value)}">Buka laporan</a>`
                        : `<strong>${fitur.properties.desa}</strong><br><span class="text-muted">Belum ada padanan di master wilayah.</span>`;
                    layer.bindPopup(isi);
                },
            }).addTo(peta);
            if (lapisan.getBounds().isValid()) { peta.fitBounds(lapisan.getBounds(), { padding: [10, 10] }); }

            const legenda = L.control({ position: 'bottomright' });
            legenda.onAdd = () => L.DomUtil.create('div', 'peta-legenda');
            legenda.addTo(peta);

            function gambar() {
                const metrik = metrikEl.value;
                const s = skala(metrik);
                lapisan.eachLayer((layer) => {
                    layer.setStyle({ fillColor: s.warna(nilaiMetrik(nilai[layer.feature.properties.key], metrik)) });
                });
                const el = legenda.getContainer();
                el.innerHTML = metrik === 'prevalensi'
                    ? '<strong>Prevalensi stunting</strong><br>'
                        + WARNA_PREVALENSI.map(([b, w], i) => `<i style="background:${w}"></i>${i === 0 ? '≥ 30%' : `${b} – <${WARNA_PREVALENSI[i - 1][0]}%`}<br>`).join('')
                        + `<i style="background:${ABU}"></i>Tidak ada data`
                    : `<strong>${metrik === 'kasus' ? 'Anak stunting' : 'KK desil 1'}</strong><br>`
                        + WARNA_DESIL.map((w, i) => `<i style="background:${w}"></i>${i * s.langkah + 1} – ${(i + 1) * s.langkah}<br>`).join('')
                        + `<i style="background:${ABU}"></i>0 / tidak ada data`;
            }

            metrikEl.addEventListener('change', gambar);
            gambar();
        })();
    </script>
@endpush
