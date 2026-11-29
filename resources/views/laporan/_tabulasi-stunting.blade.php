{{-- Tabulasi stunting format Laporan Analisis Situasi, dipakai di halaman laporan dan export PDF. --}}
@php
    $kolomDemografi = \App\Http\Controllers\LaporanController::KOLOM_DEMOGRAFI;
    $kelompokSasaran = \App\Http\Controllers\LaporanController::INDIKATOR_STUNTING;
    $angka = fn (?int $n) => $n === null ? '–' : number_format($n, 0, ',', '.');
    $persen = fn (?float $n) => $n === null ? '–' : number_format($n, 2, ',', '.');
    $judulTahun = '('.($periode !== '' ? $periode : 'Tahun '.($tahun ?? now()->year)).')';
@endphp

<h3 class="judul-tabel">Tabel 1: Data Demografi per Kecamatan di Kota Ternate</h3>
<div class="{{ $wrapClass ?? '' }}">
    <table class="tabel-ansit {{ $tableClass ?? '' }}">
        <thead>
            <tr>
                <th rowspan="2" class="kol-no">No</th>
                <th rowspan="2" class="kol-kecamatan">Kecamatan</th>
                <th colspan="{{ count($kolomDemografi) }}">Jumlah</th>
            </tr>
            <tr>
                @foreach ($kolomDemografi as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($tabulasi['demografi'] as $kecamatan)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>Kecamatan {{ $kecamatan['nama'] }}</td>
                    @foreach (array_keys($kolomDemografi) as $kunci)
                        <td class="angka">{{ $angka($kecamatan['nilai'][$kunci]) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 2 + count($kolomDemografi) }}" class="tengah">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h3 class="judul-tabel">Tabel 2: Prevalensi Stunting dan Masalah Gizi Berdasarkan Desa/Kelurahan di Kota Ternate {{ $judulTahun }}</h3>
@php
    $kategoriPrevalensi = \App\Http\Controllers\LaporanController::KATEGORI_PREVALENSI;
@endphp
<div class="{{ $wrapClass ?? '' }}">
    <table class="tabel-ansit {{ $tableClass ?? '' }}">
        <thead>
            <tr>
                <th rowspan="2" class="kol-desa">Desa/Kelurahan</th>
                <th rowspan="2">Jumlah Anak Diukur</th>
                @foreach ($kategoriPrevalensi as $label)
                    <th colspan="2">{{ $label }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($kategoriPrevalensi as $label)
                    <th>Jumlah Kasus</th>
                    <th>Prevalensi (%)</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($tabulasi['prevalensi']['desa'] as $desa)
                <tr>
                    <td>{{ ucfirst($desa['jenis'] ?? 'kelurahan') }} {{ $desa['nama'] }}</td>
                    <td class="angka">{{ $angka($desa['diukur']) }}</td>
                    @foreach (array_keys($kategoriPrevalensi) as $kunci)
                        <td class="angka">{{ $angka($desa['kategori'][$kunci]['kasus']) }}</td>
                        <td class="angka">{{ $persen($desa['kategori'][$kunci]['persen']) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 2 + count($kategoriPrevalensi) * 2 }}" class="tengah">Belum ada data.</td></tr>
            @endforelse
        </tbody>
        @if ($tabulasi['prevalensi']['desa']->isNotEmpty())
            <tfoot>
                <tr class="baris-total">
                    <td>Jumlah Kota Ternate</td>
                    <td class="angka">{{ $angka($tabulasi['prevalensi']['total']['diukur']) }}</td>
                    @foreach (array_keys($kategoriPrevalensi) as $kunci)
                        <td class="angka">{{ $angka($tabulasi['prevalensi']['total']['kategori'][$kunci]['kasus']) }}</td>
                        <td class="angka">{{ $persen($tabulasi['prevalensi']['total']['kategori'][$kunci]['persen']) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</div>
<p class="keterangan">Stunting dari tinggi badan menurut umur (TB/U), gizi buruk & gizi kurang dari berat badan menurut tinggi
    badan (BB/TB), berat badan kurang dari berat badan menurut umur (BB/U). Anak nonaktif karena usia lewat, pindah, atau
    meninggal tidak dihitung.</p>

@php
    // Data grafik capaian: tiap indikator beserta nilai agregat kota dan per kecamatan.
    $dataCapaian = collect(\App\Http\Controllers\LaporanController::RADAR_STUNTING)
        ->map(function (array $sumbu, string $kunci) use ($tabulasi, $kelompokSasaran) {
            [$kelompok, $indikator] = explode('.', $kunci);

            return [
                'kunci' => $kunci,
                'kelompok' => $kelompok,
                'kelompokLabel' => $kelompokSasaran[$kelompok]['label'] ?? $kelompok,
                'label' => $sumbu['label'],
                'target' => (float) $sumbu['target'],
                'total' => $tabulasi['capaian']['total'][$kelompok][$indikator] ?? null,
                'kecamatan' => collect($tabulasi['capaian']['kecamatans'])
                    ->mapWithKeys(fn (array $kec) => [$kec['nama'] => $kec['nilai'][$kelompok][$indikator] ?? null])
                    ->all(),
            ];
        })
        ->values();
    $indikatorBerSasaran = $dataCapaian->filter(fn (array $d) => ($d['total']['sasaran'] ?? 0) > 0)->values();
    $daftarKelompok = $dataCapaian->pluck('kelompokLabel', 'kelompok')->all();
@endphp
<h3 class="judul-tabel">Capaian Layanan Per Kelompok Sasaran Per Kecamatan dan Agregat Kota</h3>
@if ($indikatorBerSasaran->isNotEmpty())
    <div class="grafik-capaian">
        @if ($untukPdf ?? false)
            {{-- PDF: gambar Chart.js yang dikirim browser saat export; SVG sebagai cadangan. --}}
            <img src="{{ $grafikRadar ?? 'data:image/svg+xml;base64,'.base64_encode(view('laporan._capaian-stunting-svg', ['indikator' => $indikatorBerSasaran])->render()) }}"
                alt="Grafik capaian layanan per indikator" style="width: 100%; max-width: 600px; height: auto;">
        @else
            <div class="row g-2 align-items-end mb-2" id="kendaliCapaian">
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="capaianKelompok">Kelompok sasaran</label>
                    <select id="capaianKelompok" class="form-select form-select-sm">
                        <option value="">Semua kelompok</option>
                        @foreach ($daftarKelompok as $kunci => $label)
                            <option value="{{ $kunci }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="capaianTampilan">Tampilan</label>
                    <select id="capaianTampilan" class="form-select form-select-sm">
                        <option value="agregat">Agregat kota</option>
                        <option value="kecamatan">Per kecamatan</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="capaianUrut">Urutkan</label>
                    <select id="capaianUrut" class="form-select form-select-sm">
                        <option value="laporan">Urutan laporan</option>
                        <option value="tertinggi">Capaian tertinggi</option>
                        <option value="terendah">Capaian terendah</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-1">
                    <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="capaianPng"><i class="bi bi-image"></i> PNG</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="capaianCsv"><i class="bi bi-filetype-csv"></i> CSV</button>
                </div>
                <div class="col-12">
                    <div class="form-check form-check-inline small">
                        <input class="form-check-input" type="checkbox" id="capaianTanpaSasaran">
                        <label class="form-check-label" for="capaianTanpaSasaran">Tampilkan indikator yang belum punya sasaran</label>
                    </div>
                    <span class="small text-muted ms-2" id="capaianLegenda">
                        <span class="badge" style="background:#22c55e">≥ 80%</span>
                        <span class="badge" style="background:#f59e0b">50 – &lt; 80%</span>
                        <span class="badge" style="background:#ef4444">&lt; 50%</span>
                        <span class="ms-1">target 100%</span>
                    </span>
                </div>
            </div>
            <div class="grafik-capaian-kanvas">
                <canvas id="grafikCapaianStunting" data-capaian='@json($dataCapaian)'
                    aria-label="Grafik capaian layanan per indikator" role="img"></canvas>
            </div>
        @endif
    </div>
@else
    <p class="keterangan">Belum ada indikator yang memiliki sasaran untuk digambarkan.</p>
@endif

<h3 class="judul-tabel">Tabel 3: Capaian Layanan Kesehatan Per Kecamatan di Kota Ternate {{ $judulTahun }}</h3>
@foreach ($kelompokSasaran as $kunciKelompok => $kelompok)
    @php($satuKolom = count($kelompok['indikator']) === 1 && reset($kelompok['indikator']) === $kelompok['label'])
    <h4 class="subjudul-tabel">{{ $kelompok['judul'] }}</h4>
    <div class="{{ $wrapClass ?? '' }}">
        <table class="tabel-ansit {{ ($kelompok['kecil'] ?? false) ? 'kecil' : '' }} {{ $tableClass ?? '' }}">
            <thead>
                <tr>
                    <th rowspan="{{ $satuKolom ? 2 : 3 }}" class="kol-kecamatan">Kecamatan</th>
                    <th colspan="{{ count($kelompok['indikator']) * 2 }}">{{ $kelompok['label'] }}</th>
                </tr>
                @unless ($satuKolom)
                    <tr>
                        @foreach ($kelompok['indikator'] as $label)
                            <th colspan="2">{{ $label }}</th>
                        @endforeach
                    </tr>
                @endunless
                <tr>
                    @foreach ($kelompok['indikator'] as $label)
                        <th>Jml</th>
                        <th>%</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tabulasi['capaian']['kecamatans'] as $kecamatan)
                    <tr>
                        <td>Kecamatan {{ $kecamatan['nama'] }}</td>
                        @foreach (array_keys($kelompok['indikator']) as $kunci)
                            @php($nilai = $kecamatan['nilai'][$kunciKelompok][$kunci])
                            <td class="angka">{{ $angka($nilai['jml'] ?? null) }}</td>
                            <td class="angka">{{ $persen($nilai['persen'] ?? null) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ 1 + count($kelompok['indikator']) * 2 }}" class="tengah">Belum ada data.</td></tr>
                @endforelse
            </tbody>
            @if ($tabulasi['capaian']['kecamatans']->isNotEmpty())
                <tfoot>
                    <tr class="baris-total">
                        <td>KOTA TERNATE</td>
                        @foreach (array_keys($kelompok['indikator']) as $kunci)
                            @php($nilai = $tabulasi['capaian']['total'][$kunciKelompok][$kunci])
                            <td class="angka">{{ $angka($nilai['jml'] ?? null) }}</td>
                            <td class="angka">{{ $persen($nilai['persen'] ?? null) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endforeach

<p class="keterangan">Keterangan: – = data belum diisi (lihat menu Stunting › Data Sasaran tahun {{ $tahun ?? now()->year }}).</p>
