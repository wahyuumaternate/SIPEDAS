@extends('layouts.app')

@section('title', 'Laporan')

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-file-earmark-bar-graph',
        'eyebrow' => 'Laporan',
        'title' => $modul === 'kemiskinan' ? 'Laporan Kemiskinan Ekstrem' : 'Laporan Stunting',
        'description' => $modul === 'kemiskinan' ? 'Tabulasi Data Tunggal Sosial dan Ekonomi Nasional (DTSEN) per kecamatan dan kelurahan.' : 'Tabulasi data percepatan pencegahan dan penurunan stunting per kecamatan dan kelurahan.',
    ])

    @if ($bisaLihatKemiskinan && $bisaLihatStunting)
        <div class="btn-group mb-3" role="group">
            <a href="{{ route('laporan.index', ['modul' => 'kemiskinan']) }}"
                class="btn btn-sm {{ $modul === 'kemiskinan' ? 'btn-primary' : 'btn-outline-primary' }}">Kemiskinan Ekstrem</a>
            <a href="{{ route('laporan.index', ['modul' => 'stunting']) }}"
                class="btn btn-sm {{ $modul === 'stunting' ? 'btn-primary' : 'btn-outline-primary' }}">Stunting</a>
        </div>
    @endif

    <section class="panel mb-3">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end p-3">
            <input type="hidden" name="modul" value="{{ $modul }}">
            <div class="col-6 col-md-3">
                <label class="form-label small" for="kecamatan_id">Kecamatan</label>
                <select class="form-select form-select-sm" id="kecamatan_id" name="kecamatan_id">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small" for="desa_kelurahan_id">Desa/Kelurahan</label>
                <select class="form-select form-select-sm" id="desa_kelurahan_id" name="desa_kelurahan_id">
                    <option value="">Semua Desa/Kelurahan</option>
                    @foreach ($desaKelurahans as $desaKelurahan)
                        <option value="{{ $desaKelurahan->id }}" data-kecamatan="{{ $desaKelurahan->kecamatan_id }}" @selected(($filters['desa_kelurahan_id'] ?? null) == $desaKelurahan->id)>{{ $desaKelurahan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="status_data">Status</label>
                <select class="form-select form-select-sm" id="status_data" name="status_data">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabel as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status_data'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="dari">Dari Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="dari" name="dari" value="{{ $filters['dari'] ?? '' }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="sampai">Sampai Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="sampai" name="sampai" value="{{ $filters['sampai'] ?? '' }}">
            </div>
            @if ($modul === 'kemiskinan' && $daftarPeriodeDesil->isNotEmpty())
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="periode_desil">Periode Desil</label>
                    <select class="form-select form-select-sm" id="periode_desil" name="periode_desil">
                        <option value="">Terkini</option>
                        @foreach ($daftarPeriodeDesil as $pilihan)
                            <option value="{{ $pilihan }}" @selected(($filters['periode_desil'] ?? null) === $pilihan)>{{ \App\Models\RiwayatDesil::label($pilihan) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($modul === 'stunting')
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="tahun">Tahun Sasaran</label>
                    <select class="form-select form-select-sm" id="tahun" name="tahun">
                        @foreach ($daftarTahun as $pilihan)
                            <option value="{{ $pilihan }}" @selected($pilihan === $tahun)>{{ $pilihan }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-12 col-md-3">
                <label class="form-label small" for="periode">Periode (judul PDF tabulasi)</label>
                <input type="text" class="form-control form-control-sm" id="periode" name="periode" maxlength="100"
                    placeholder="{{ $modul === 'kemiskinan' ? 'cth. Triwulan 3.2' : 'cth. Tahun 2026' }}" value="{{ request('periode') }}">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('laporan.index', ['modul' => $modul]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @if ($bisaExport)
                    <button type="submit" id="tombolExport" class="btn btn-outline-success btn-sm ms-auto" formaction="{{ route('laporan.export') }}">
                        <i class="bi bi-file-earmark-pdf"></i> Export PDF {{ $modul === 'kemiskinan' ? 'Tabulasi DTSEN' : 'Tabulasi Stunting' }}
                    </button>
                @endif
            </div>
        </form>
    </section>

    @if ($modul === 'kemiskinan')
        <section class="panel mb-3">
            <div class="p-3 pb-2 d-flex flex-wrap align-items-center gap-2">
                <h2 class="h6 mb-0">Tabulasi Data Tunggal Sosial dan Ekonomi Nasional (DTSEN)</h2>
                <span class="text-muted small">Jumlah KK/Jiwa hanya menghitung KK aktif; kolom Nonaktif ditampilkan terpisah.</span>
            </div>
            <div class="table-responsive">
                @include('laporan._tabulasi-dtsen', [
                    'tabulasi' => $tabulasiDtsen,
                    'tableClass' => 'table table-sm table-bordered align-middle mb-0 small text-nowrap',
                ])
            </div>
        </section>
    @else
        <section class="panel mb-3">
            <div class="p-3 pb-2">
                <h2 class="h6 mb-0">Tabulasi Data Stunting</h2>
            </div>
            <div class="px-3 pb-3 tabulasi-stunting">
                @include('laporan._tabulasi-stunting', [
                    'tabulasi' => $tabulasiStunting,
                    'periode' => $periode,
                    'tahun' => $tahun,
                    'tableClass' => 'table table-sm table-bordered align-middle mb-0 small',
                    'wrapClass' => 'table-responsive',
                ])
            </div>
        </section>
    @endif

@push('styles')
    <style>
        .tabel-dtsen thead th { background: var(--bs-tertiary-bg); text-align: center; vertical-align: middle; text-transform: uppercase; font-size: .72rem; }
        .tabel-dtsen td.angka { text-align: right; font-variant-numeric: tabular-nums; }
        .tabel-dtsen .tengah { text-align: center; }
        .tabel-dtsen td.kecamatan { font-weight: 600; }
        .tabel-dtsen tr.baris-jumlah td { background: #fde2c8; font-weight: 600; }
        .tabel-dtsen tr.baris-total td { background: #e26b0a; color: #fff; font-weight: 700; }
        .tabulasi-stunting h3.judul-tabel { font-size: .9rem; font-weight: 600; margin: 1.25rem 0 .5rem; }
        .tabulasi-stunting h3.judul-tabel:first-child { margin-top: 0; }
        .tabulasi-stunting h4.subjudul-tabel { font-size: .82rem; font-weight: 600; margin: 1rem 0 .4rem; }
        .tabulasi-stunting .tabel-ansit th { background: var(--bs-tertiary-bg); text-align: center; vertical-align: middle; font-size: .72rem; }
        .tabulasi-stunting .tabel-ansit td.angka { text-align: right; font-variant-numeric: tabular-nums; }
        .tabulasi-stunting .tabel-ansit tr.baris-total td { font-weight: 700; }
        .tabulasi-stunting .grafik-capaian { margin: .5rem 0 1rem; }
        .tabulasi-stunting .grafik-capaian-kanvas { position: relative; width: 100%; height: 480px; }
        .tabulasi-stunting p.keterangan { font-size: .75rem; color: var(--bs-secondary-color); font-style: italic; margin: .75rem 0 0; }
    </style>
@endpush

@push('scripts')
    @if ($modul === 'stunting')
        <script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>
        <script>
            (function () {
                const kanvas = document.getElementById('grafikCapaianStunting');

                if (!kanvas || typeof Chart === 'undefined') {
                    return;
                }

                const data = JSON.parse(kanvas.dataset.capaian);
                const kecamatanNama = Object.keys(data[0].kecamatan);
                const PALET = ['#2563eb', '#0891b2', '#7c3aed', '#db2777', '#ea580c', '#65a30d', '#0d9488', '#9333ea', '#ca8a04'];
                const warnaCapaian = (p) => (p >= 80 ? '#22c55e' : p >= 50 ? '#f59e0b' : '#ef4444');
                const persenTeks = (p) => `${p.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%`;
                const kendali = {
                    kelompok: document.getElementById('capaianKelompok'),
                    tampilan: document.getElementById('capaianTampilan'),
                    urut: document.getElementById('capaianUrut'),
                    tanpaSasaran: document.getElementById('capaianTanpaSasaran'),
                };

                /** Baris yang ditampilkan sesuai pilihan kelompok, urutan, dan penyaringan indikator tanpa sasaran. */
                function pilihBaris(opsi) {
                    let baris = data.filter((d) => (!opsi.kelompok || d.kelompok === opsi.kelompok)
                        && (opsi.tanpaSasaran || (d.total && d.total.sasaran > 0)));

                    if (opsi.urut !== 'laporan') {
                        const nilai = (d) => (d.total && d.total.sasaran > 0 ? d.total.persen : -1);
                        baris = [...baris].sort((a, b) => (opsi.urut === 'tertinggi' ? nilai(b) - nilai(a) : nilai(a) - nilai(b)));
                    }

                    return baris;
                }

                const namaBaris = (d) => (d.total && d.total.sasaran > 0 ? d.label : `${d.label} (belum ada sasaran)`);

                /** Pecah label panjang menjadi beberapa baris agar tidak terpotong. */
                const bungkus = (teks, maks = 34) => {
                    const hasil = [];
                    let sekarang = '';
                    String(teks).split(' ').forEach((kata) => {
                        if ((sekarang + ' ' + kata).trim().length > maks) {
                            hasil.push(sekarang.trim());
                            sekarang = kata;
                        } else {
                            sekarang = (sekarang + ' ' + kata).trim();
                        }
                    });
                    hasil.push(sekarang.trim());

                    return hasil;
                };

                function susunDataset(baris, opsi) {
                    const nilai = (x) => (x && x.sasaran > 0 ? x.persen : null);

                    if (opsi.tampilan === 'agregat') {
                        const angka = baris.map((d) => nilai(d.total));

                        return [{
                            label: 'Agregat kota',
                            data: angka,
                            backgroundColor: angka.map((p) => (p === null ? 'transparent' : warnaCapaian(p))),
                            meta: baris.map((d) => d.total),
                        }];
                    }

                    return [
                        { label: 'Agregat kota', data: baris.map((d) => nilai(d.total)), backgroundColor: '#111827', meta: baris.map((d) => d.total) },
                        ...kecamatanNama.map((nama, i) => ({
                            label: nama,
                            data: baris.map((d) => nilai(d.kecamatan[nama])),
                            backgroundColor: PALET[i % PALET.length],
                            meta: baris.map((d) => d.kecamatan[nama]),
                        })),
                    ];
                }

                /** Konfigurasi grafik; untukCetak = warna terang, latar putih, tanpa animasi (dipakai untuk PNG/PDF). */
                function konfigurasi(opsi, warnaTeks, untukCetak) {
                    const baris = pilihBaris(opsi);
                    const datasets = susunDataset(baris, opsi);

                    return {
                        type: 'bar',
                        data: { labels: baris.map((d) => bungkus(namaBaris(d))), datasets },
                        options: {
                            indexAxis: 'y',
                            responsive: !untukCetak,
                            maintainAspectRatio: false,
                            animation: untukCetak ? false : { duration: 400 },
                            devicePixelRatio: untukCetak ? 2 : undefined,
                            layout: { padding: { right: opsi.tampilan === 'agregat' ? 120 : 60 } },
                            categoryPercentage: 0.85,
                            plugins: {
                                legend: { display: opsi.tampilan === 'kecamatan', position: 'top', labels: { color: warnaTeks } },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const m = ctx.dataset.meta[ctx.dataIndex];

                                            return m && m.sasaran > 0
                                                ? `${ctx.dataset.label}: ${persenTeks(m.persen)} (${m.jml.toLocaleString('id-ID')} dari ${m.sasaran.toLocaleString('id-ID')})`
                                                : `${ctx.dataset.label}: belum ada sasaran`;
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: { min: 0, max: 100, ticks: { stepSize: 20, color: '#888', callback: (v) => `${v}%` }, grid: { color: 'rgba(136,136,136,.25)' } },
                                y: { ticks: { color: warnaTeks, font: { size: 11 } }, grid: { display: false } },
                            },
                        },
                        plugins: [
                            {
                                id: 'angkaDiUjung',
                                afterDatasetsDraw(chart) {
                                    const { ctx } = chart;
                                    ctx.save();
                                    ctx.font = '11px sans-serif';
                                    ctx.fillStyle = warnaTeks;
                                    ctx.textBaseline = 'middle';
                                    chart.data.datasets.forEach((set, di) => {
                                        chart.getDatasetMeta(di).data.forEach((bar, i) => {
                                            const m = set.meta[i];
                                            if (!m || m.sasaran <= 0) {
                                                return;
                                            }
                                            if (opsi.tampilan === 'agregat') {
                                                ctx.fillText(`${persenTeks(m.persen)} (${m.jml.toLocaleString('id-ID')}/${m.sasaran.toLocaleString('id-ID')})`, bar.x + 5, bar.y);
                                            } else if (m.persen > 0) {
                                                ctx.fillText(persenTeks(m.persen), bar.x + 5, bar.y);
                                            }
                                        });
                                    });
                                    ctx.restore();
                                },
                            },
                            ...(untukCetak ? [{
                                id: 'latarPutih',
                                beforeDraw: (chart) => {
                                    chart.ctx.save();
                                    chart.ctx.fillStyle = '#ffffff';
                                    chart.ctx.fillRect(0, 0, chart.width, chart.height);
                                    chart.ctx.restore();
                                },
                            }] : []),
                        ],
                    };
                }

                const bacaOpsi = () => ({
                    kelompok: kendali.kelompok.value,
                    tampilan: kendali.tampilan.value,
                    urut: kendali.urut.value,
                    tanpaSasaran: kendali.tanpaSasaran.checked,
                });

                /** Tinggi kanvas mengikuti jumlah batang agar tetap terbaca. */
                const tinggiUntuk = (opsi) => {
                    const jumlah = pilihBaris(opsi).length;
                    const perBaris = opsi.tampilan === 'kecamatan' ? 12 * (kecamatanNama.length + 1) + 16 : 34;

                    return Math.max(220, jumlah * perBaris + 70);
                };

                let grafik = null;
                function gambar() {
                    const opsi = bacaOpsi();
                    kanvas.parentElement.style.height = `${tinggiUntuk(opsi)}px`;
                    document.getElementById('capaianLegenda').style.display = opsi.tampilan === 'agregat' ? '' : 'none';
                    if (grafik) {
                        grafik.destroy();
                    }
                    grafik = new Chart(kanvas, konfigurasi(opsi, getComputedStyle(document.body).color, false));
                }

                Object.values(kendali).forEach((el) => el.addEventListener('change', gambar));
                gambar();

                /** Gambar PNG (latar putih) sesuai pilihan saat ini; dipakai tombol PNG dan export PDF. */
                function gambarCetak(opsi) {
                    const kanvasCetak = document.createElement('canvas');
                    kanvasCetak.width = 800;
                    kanvasCetak.height = tinggiUntuk(opsi);
                    const grafikCetak = new Chart(kanvasCetak, konfigurasi(opsi, '#333333', true));
                    const hasil = grafikCetak.toBase64Image('image/png', 1);
                    grafikCetak.destroy();

                    return hasil;
                }

                // PDF selalu memakai ringkasan agregat seluruh indikator ber-sasaran.
                window.gambarRadarUntukPdf = () => gambarCetak({ kelompok: '', tampilan: 'agregat', urut: 'laporan', tanpaSasaran: false });

                const unduh = (url, nama) => {
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = nama;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                };

                document.getElementById('capaianPng').addEventListener('click', () => unduh(gambarCetak(bacaOpsi()), 'capaian-layanan-stunting.png'));

                document.getElementById('capaianCsv').addEventListener('click', () => {
                    const opsi = bacaOpsi();
                    const sel = (v) => `"${String(v).replace(/"/g, '""')}"`;
                    const baris = [['Kelompok', 'Indikator', 'Wilayah', 'Jumlah', 'Sasaran', 'Persen'].map(sel).join(',')];
                    pilihBaris(opsi).forEach((d) => {
                        const tulis = (wilayah, x) => baris.push([d.kelompokLabel, d.label, wilayah, x ? x.jml : '', x ? x.sasaran : '', x && x.sasaran > 0 ? x.persen : ''].map(sel).join(','));
                        tulis('Agregat kota', d.total);
                        kecamatanNama.forEach((nama) => tulis(nama, d.kecamatan[nama]));
                    });
                    unduh(URL.createObjectURL(new Blob(['\ufeff' + baris.join('\r\n')], { type: 'text/csv;charset=utf-8' })), 'capaian-layanan-stunting.csv');
                });
            })();

            (function () {
                const tombol = document.getElementById('tombolExport');

                if (!tombol) {
                    return;
                }

                // Gambar Chart.js dikirim lewat POST agar ikut tercetak di PDF (dompdf tidak menjalankan JavaScript).
                tombol.addEventListener('click', function (event) {
                    if (typeof window.gambarRadarUntukPdf !== 'function') {
                        return;
                    }

                    event.preventDefault();

                    const formulir = document.createElement('form');
                    formulir.method = 'POST';
                    formulir.action = tombol.getAttribute('formaction');
                    formulir.style.display = 'none';

                    const tambah = (nama, nilai) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = nama;
                        input.value = nilai;
                        formulir.appendChild(input);
                    };

                    new FormData(tombol.form).forEach((nilai, nama) => tambah(nama, nilai));
                    tambah('_token', @json(csrf_token()));
                    tambah('grafik_radar', window.gambarRadarUntukPdf());

                    document.body.appendChild(formulir);
                    formulir.submit();
                    formulir.remove();
                });
            })();
        </script>
    @endif
    <script>
        (function () {
            const kecamatan = document.getElementById('kecamatan_id');
            const desa = document.getElementById('desa_kelurahan_id');

            function filterDesa() {
                Array.from(desa.options).forEach(function (opt) {
                    if (!opt.value) return;
                    const cocok = !kecamatan.value || opt.dataset.kecamatan === kecamatan.value;
                    opt.hidden = !cocok;
                    opt.disabled = !cocok;
                });

                if (desa.selectedOptions[0] && desa.selectedOptions[0].disabled) {
                    desa.value = '';
                }
            }

            kecamatan.addEventListener('change', filterDesa);
            filterDesa();
        })();
    </script>
@endpush

@endsection
