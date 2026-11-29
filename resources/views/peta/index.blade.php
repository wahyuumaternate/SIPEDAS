@extends('layouts.app')

@section('title', 'Peta Sebaran')

@php
    $metrikTersedia = array_filter([
        'kasus' => $bisaStunting ? ['Anak Stunting', 'bi-heart-pulse'] : null,
        'prevalensi' => $bisaStunting ? ['Prevalensi', 'bi-percent'] : null,
        'desil1' => $bisaKemiskinan ? ['KK Desil 1', 'bi-house-heart'] : null,
    ]);
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
    <style>
        .peta-panel {
            padding: 0;
            overflow: hidden;
        }

        .peta-panel:hover {
            border-color: var(--admin-border);
            box-shadow: var(--admin-shadow);
        }

        .peta-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--admin-border);
        }

        .peta-toolbar .btn-group .btn {
            font-weight: 600;
        }

        #petaSebaran {
            height: 70vh;
            min-height: 440px;
            background: var(--admin-surface-soft);
        }

        .peta-legenda {
            padding: 0.6rem 0.8rem;
            border: 1px solid var(--admin-border);
            border-radius: 8px;
            background: var(--admin-surface);
            color: var(--admin-text);
            box-shadow: var(--admin-shadow-sm);
            font-size: 0.78rem;
            line-height: 1.6;
        }

        .peta-legenda strong {
            display: block;
            margin-bottom: 0.2rem;
        }

        .peta-legenda i {
            display: inline-block;
            width: 14px;
            height: 14px;
            margin-right: 6px;
            vertical-align: -2px;
            border-radius: 3px;
            border: 1px solid rgba(0, 0, 0, 0.15);
        }

        .peta-catatan {
            display: flex;
            gap: 0.5rem;
            padding: 0.65rem 1rem;
            border-top: 1px solid var(--admin-border);
            color: var(--admin-muted);
            font-size: 0.78rem;
        }

        .peringkat-desa {
            max-height: calc(70vh - 120px);
            overflow-y: auto;
        }

        .peringkat-desa button {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            padding: 0.6rem 1rem;
            border: 0;
            border-top: 1px solid var(--admin-border);
            background: transparent;
            color: var(--admin-text);
            text-align: start;
        }

        .peringkat-desa button:hover,
        .peringkat-desa button:focus-visible {
            background: var(--admin-surface-soft);
        }

        .peringkat-desa .nomor {
            flex: 0 0 24px;
            color: var(--admin-muted);
            font-size: 0.78rem;
            font-weight: 700;
        }

        .peringkat-desa .warna {
            flex: 0 0 10px;
            height: 28px;
            border-radius: 3px;
        }

        .peringkat-desa .nilai {
            margin-left: auto;
            font-weight: 700;
            white-space: nowrap;
        }

        .leaflet-popup-content-wrapper,
        .leaflet-popup-tip {
            background: var(--admin-surface);
            color: var(--admin-text);
        }

        .leaflet-popup-content {
            margin: 0.8rem 1rem;
            min-width: 210px;
            font-size: 0.82rem;
        }

        .popup-desa dl {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 0.15rem 0.75rem;
            margin: 0.5rem 0;
        }

        .popup-desa dt {
            color: var(--admin-muted);
            font-weight: 500;
        }

        .popup-desa dd {
            margin: 0;
            font-weight: 700;
            text-align: end;
        }
    </style>
@endpush

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-map',
        'eyebrow' => 'Analitik',
        'title' => 'Peta Sebaran per Desa/Kelurahan',
        'description' => 'Warna menunjukkan jumlah anak stunting, prevalensi stunting, atau jumlah KK desil 1. Klik wilayah untuk rincian dan tautan ke laporan.',
    ])

    <div class="ringkasan-strip mb-3" id="ringkasanPeta" aria-live="polite">
        @if ($bisaStunting)
            <div><span>Anak Diukur</span><strong data-ringkasan="diukur">–</strong></div>
            <div><span>Anak Stunting</span><strong data-ringkasan="kasus">–</strong></div>
            <div><span>Prevalensi</span><strong data-ringkasan="prevalensi">–</strong></div>
        @endif
        @if ($bisaKemiskinan)
            <div><span>KK Aktif</span><strong data-ringkasan="kk">–</strong></div>
            <div><span>KK Desil 1</span><strong data-ringkasan="desil1">–</strong></div>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <section class="panel peta-panel">
                <div class="peta-toolbar">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Pilih indikator peta">
                        @foreach ($metrikTersedia as $kode => [$label, $ikon])
                            <input type="radio" class="btn-check" name="metrikPeta" id="metrik-{{ $kode }}"
                                value="{{ $kode }}" @checked($loop->first)>
                            <label class="btn btn-outline-primary" for="metrik-{{ $kode }}">
                                <i class="bi {{ $ikon }}" aria-hidden="true"></i> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="resetPeta">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> Tampilkan Semua
                    </button>
                </div>
                <div id="petaSebaran" aria-label="Peta sebaran per desa/kelurahan"></div>
                <div class="peta-catatan">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Batas wilayah bersumber dari GADM (kasar, hanya untuk gambaran sebaran). Wilayah abu-abu belum
                        punya data atau tidak ditemukan padanannya.</span>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel data-panel h-100">
                <div class="data-panel-header">
                    <div>
                        <h2 id="judulPeringkat">Peringkat Desa/Kelurahan</h2>
                        <p class="text-muted small mb-0">10 wilayah tertinggi. Klik untuk melihat di peta.</p>
                    </div>
                </div>
                <div class="peringkat-desa" id="peringkatDesa">
                    <p class="text-muted small p-3 mb-0">Memuat data…</p>
                </div>
            </section>
        </div>
    </div>

    <noscript><p class="text-muted mt-2">Peta membutuhkan JavaScript.</p></noscript>

@endsection

@push('scripts')
    <script src="{{ asset('assets/vendor/leaflet/leaflet.js') }}"></script>
    <script>
        (async function() {
            const wadahPeta = document.getElementById('petaSebaran');
            const daftarPeringkat = document.getElementById('peringkatDesa');
            const angka = (v) => Number(v).toLocaleString('id-ID');
            const escape = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

            const peta = L.map('petaSebaran', { zoomSnap: 0.25 }).setView([0.78, 127.37], 11);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap | Batas: GADM',
            }).addTo(peta);

            let geo;
            let nilai;
            try {
                [geo, nilai] = await Promise.all([
                    fetch(@json(asset('assets/data/ternate-desa.geojson'))).then((r) => {
                        if (!r.ok) {
                            throw new Error('geojson');
                        }
                        return r.json();
                    }),
                    fetch(@json(route('peta.data')), { headers: { Accept: 'application/json' } }).then((r) => r.json()),
                ]);
            } catch (e) {
                wadahPeta.innerHTML = e.message === 'geojson'
                    ? '<div class="data-kosong"><span class="ikon"><i class="bi bi-map"></i></span><p class="fw-semibold mb-1">Berkas batas wilayah belum tersedia.</p><p class="text-muted small mb-0">Salin GeoJSON ke <code>public/assets/data/ternate-desa.geojson</code>.</p></div>'
                    : '<div class="data-kosong"><p class="fw-semibold mb-0">Gagal memuat data peta. Muat ulang halaman.</p></div>';
                daftarPeringkat.innerHTML = '<p class="text-muted small p-3 mb-0">Data tidak tersedia.</p>';
                return;
            }

            const pilihanMetrik = Array.from(document.querySelectorAll('input[name="metrikPeta"]'));
            const metrikAktif = () => (pilihanMetrik.find((el) => el.checked) || {}).value;
            const laporanBase = @json(route('laporan.index'));
            const urlLaporan = (d, metrik) => `${laporanBase}?modul=${metrik === 'desil1' ? 'kemiskinan' : 'stunting'}&kecamatan_id=${d.kecamatan_id}&desa_kelurahan_id=${d.desa_id}`;

            const WARNA_PREVALENSI = [[30, '#7f1d1d'], [20, '#dc2626'], [10, '#f59e0b'], [0, '#facc15']];
            const WARNA_DESIL = ['#fef3c7', '#fcd34d', '#f59e0b', '#dc2626', '#7f1d1d'];
            const ABU = '#cbd5e1';
            const LABEL_METRIK = { kasus: 'Anak stunting', prevalensi: 'Prevalensi stunting', desil1: 'KK desil 1' };

            // ===== Ringkasan seluruh wilayah =====
            const semua = Object.values(nilai);
            const jumlah = (kolom) => semua.reduce((t, d) => t + (d[kolom] || 0), 0);
            const totalDiukur = jumlah('diukur');
            const ringkasan = {
                diukur: angka(totalDiukur),
                kasus: angka(jumlah('kasus')),
                prevalensi: totalDiukur ? `${(jumlah('kasus') / totalDiukur * 100).toFixed(1).replace('.', ',')}%` : '–',
                kk: angka(jumlah('kk')),
                desil1: angka(jumlah('desil1')),
            };
            document.querySelectorAll('[data-ringkasan]').forEach((el) => {
                el.textContent = ringkasan[el.dataset.ringkasan];
            });

            function skala(metrik) {
                if (metrik === 'prevalensi') {
                    return { warna: (v) => (v === null ? ABU : WARNA_PREVALENSI.find(([batas]) => v >= batas)[1]) };
                }
                const kolom = metrik === 'kasus' ? 'kasus' : 'desil1';
                const maks = Math.max(1, ...semua.map((d) => d[kolom]));
                const langkah = Math.ceil(maks / 5);
                return { langkah, warna: (v) => (v === null || v === 0 ? ABU : WARNA_DESIL[Math.min(4, Math.floor((v - 1) / langkah))]) };
            }

            const nilaiMetrik = (d, metrik) => (!d ? null : metrik === 'prevalensi' ? d.prevalensi : metrik === 'kasus' ? d.kasus : d.desil1);
            const formatNilai = (v, metrik) => (v === null ? '–' : metrik === 'prevalensi' ? `${String(v).replace('.', ',')}%` : angka(v));

            function isiPopup(fitur) {
                const d = nilai[fitur.properties.key];
                if (!d) {
                    return `<div class="popup-desa"><strong>${escape(fitur.properties.desa)}</strong><br><span class="text-muted">Belum ada padanan di master wilayah.</span></div>`;
                }
                const metrik = metrikAktif();
                return `<div class="popup-desa"><strong>${escape(d.nama)}</strong><br><span class="text-muted">Kec. ${escape(d.kecamatan)}</span><dl>`
                    + (@json($bisaStunting) ? `<dt>Anak diukur</dt><dd>${angka(d.diukur)}</dd><dt>Anak stunting</dt><dd>${angka(d.kasus)}</dd><dt>Prevalensi</dt><dd>${formatNilai(d.prevalensi, 'prevalensi')}</dd>` : '')
                    + (@json($bisaKemiskinan) ? `<dt>KK aktif</dt><dd>${angka(d.kk)}</dd><dt>KK desil 1</dt><dd>${angka(d.desil1)}</dd>` : '')
                    + `</dl><a href="${urlLaporan(d, metrik)}" class="fw-semibold">Buka laporan <i class="bi bi-arrow-right"></i></a></div>`;
            }

            const layerPerKunci = {};
            const gayaDasar = { weight: 1, color: '#475569', fillOpacity: 0.78 };
            const lapisan = L.geoJSON(geo, {
                style: () => ({ ...gayaDasar, fillColor: ABU }),
                onEachFeature(fitur, layer) {
                    layerPerKunci[fitur.properties.key] = layer;
                    layer.bindPopup(() => isiPopup(fitur));
                    layer.on({
                        mouseover: () => layer.setStyle({ weight: 2.5, color: '#1e293b', fillOpacity: 0.92 }),
                        mouseout: () => layer.setStyle({ weight: gayaDasar.weight, color: gayaDasar.color, fillOpacity: gayaDasar.fillOpacity }),
                    });
                },
            }).addTo(peta);

            const tampilkanSemua = () => {
                if (lapisan.getBounds().isValid()) {
                    peta.fitBounds(lapisan.getBounds(), { padding: [10, 10] });
                }
            };
            tampilkanSemua();
            document.getElementById('resetPeta').addEventListener('click', () => {
                peta.closePopup();
                tampilkanSemua();
            });

            const legenda = L.control({ position: 'bottomright' });
            legenda.onAdd = () => L.DomUtil.create('div', 'peta-legenda');
            legenda.addTo(peta);

            function gambarPeringkat(metrik, s) {
                const urut = Object.entries(nilai)
                    .map(([kunci, d]) => ({ kunci, d, v: nilaiMetrik(d, metrik) }))
                    .filter((x) => x.v !== null && x.v > 0)
                    .sort((a, b) => b.v - a.v)
                    .slice(0, 10);
                document.getElementById('judulPeringkat').textContent = `Peringkat: ${LABEL_METRIK[metrik]}`;
                if (!urut.length) {
                    daftarPeringkat.innerHTML = '<p class="text-muted small p-3 mb-0">Belum ada wilayah dengan nilai untuk indikator ini.</p>';
                    return;
                }
                daftarPeringkat.innerHTML = urut.map((x, i) => `
                    <button type="button" data-kunci="${escape(x.kunci)}">
                        <span class="nomor">${i + 1}</span>
                        <span class="warna" style="background:${s.warna(x.v)}"></span>
                        <span class="min-w-0"><span class="d-block fw-semibold text-truncate">${escape(x.d.nama)}</span>
                            <span class="d-block small text-muted">Kec. ${escape(x.d.kecamatan)}</span></span>
                        <span class="nilai">${formatNilai(x.v, metrik)}</span>
                    </button>`).join('');
            }

            daftarPeringkat.addEventListener('click', (event) => {
                const tombol = event.target.closest('button[data-kunci]');
                const layer = tombol && layerPerKunci[tombol.dataset.kunci];
                if (!layer) {
                    return;
                }
                peta.fitBounds(layer.getBounds(), { maxZoom: 14, padding: [30, 30] });
                layer.openPopup();
                wadahPeta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            function gambar() {
                const metrik = metrikAktif();
                const s = skala(metrik);
                lapisan.eachLayer((layer) => {
                    layer.setStyle({ fillColor: s.warna(nilaiMetrik(nilai[layer.feature.properties.key], metrik)) });
                });
                legenda.getContainer().innerHTML = metrik === 'prevalensi'
                    ? '<strong>Prevalensi stunting</strong>'
                        + WARNA_PREVALENSI.map(([b, w], i) => `<i style="background:${w}"></i>${i === 0 ? '≥ 30%' : `${b} – <${WARNA_PREVALENSI[i - 1][0]}%`}<br>`).join('')
                        + `<i style="background:${ABU}"></i>Tidak ada data`
                    : `<strong>${LABEL_METRIK[metrik]}</strong>`
                        + WARNA_DESIL.map((w, i) => `<i style="background:${w}"></i>${i * s.langkah + 1} – ${(i + 1) * s.langkah}<br>`).join('')
                        + `<i style="background:${ABU}"></i>0 / tidak ada data`;
                gambarPeringkat(metrik, s);
            }

            pilihanMetrik.forEach((el) => el.addEventListener('change', gambar));
            gambar();
        })();
    </script>
@endpush
