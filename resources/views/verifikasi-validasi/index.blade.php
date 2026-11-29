@extends('layouts.app')

@section('title', 'Verifikasi')

@php
    $modulKemiskinan = $tab === 'kemiskinan';
    $namaModul = $modulKemiskinan ? 'Kemiskinan Ekstrem' : 'Stunting';
    $antrian = $modulKemiskinan ? $antrianKemiskinan : $antrianStunting;
    $totalAntrian = $antrian?->total() ?? 0;
    $tertua = $antrian && $antrian->onFirstPage() ? $antrian->first() : null;
    $jumlahFilterAktif = collect($filters)->only('kecamatan_id')->filter(fn($nilai) => filled($nilai))->count();
    $inisial = fn(?string $nama) => collect(preg_split('/\s+/', trim((string) $nama)))
        ->filter()
        ->take(2)
        ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: '?';
    $lamaMenunggu = fn($tanggal) => $tanggal ? (int) $tanggal->copy()->startOfDay()->diffInDays(now()->startOfDay()) : null;
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
    <style>
        .bar-massal {
            position: sticky;
            top: 72px;
            z-index: 5;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem 1rem;
            padding: 0.7rem 1.25rem;
            border-bottom: 1px solid var(--admin-border);
            background: var(--admin-surface);
        }

        .bar-massal.ada-pilihan {
            background: color-mix(in srgb, var(--admin-success) 9%, var(--admin-surface));
        }

        .data-panel .table tbody tr.terpilih {
            background: color-mix(in srgb, var(--admin-primary) 7%, transparent);
        }

        .kolom-pilih {
            width: 1%;
            padding-right: 0 !important;
        }

        .kolom-pilih .form-check-input {
            width: 1.15rem;
            height: 1.15rem;
            cursor: pointer;
        }

        .menunggu-lama {
            color: var(--admin-danger);
            font-weight: 600;
        }
    </style>
@endpush

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-patch-check',
        'eyebrow' => $namaModul,
        'title' => 'Verifikasi Data ' . $namaModul,
        'description' => 'Data yang menunggu verifikasi. Periksa dan setujui satu per satu dari halaman detail, atau beberapa sekaligus dari daftar ini.',
    ])

    @if (session('status'))
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-check-circle" aria-hidden="true"></i> {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ringkasan-strip mb-3">
        <div>
            <span>Menunggu Verifikasi</span>
            <strong>{{ number_format($ringkasan[$modulKemiskinan ? 'kemiskinan_dalam_verifikasi' : 'stunting_dalam_verifikasi'], 0, ',', '.') }}</strong>
            <small class="text-muted">{{ $modulKemiskinan ? 'keluarga' : 'anak' }}</small>
        </div>
        @if ($jumlahFilterAktif > 0)
            <div><span>Sesuai Filter</span><strong>{{ number_format($totalAntrian, 0, ',', '.') }}</strong></div>
        @endif
        <div>
            <span>Antrian Tertua</span>
            @if ($tertua && ($hari = $lamaMenunggu($tertua->tanggal_pendataan)) !== null)
                <strong class="{{ $hari > 7 ? 'menunggu-lama' : '' }}">{{ $hari === 0 ? 'Hari ini' : $hari . ' hari' }}</strong>
                <small class="text-muted">sejak {{ $tertua->tanggal_pendataan->translatedFormat('d M Y') }}</small>
            @else
                <strong>–</strong>
            @endif
        </div>
    </div>

    <section class="panel filter-panel mb-3">
        <form method="GET" action="{{ url()->current() }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-8 col-lg-5">
                <label class="form-label" for="kecamatan_id">Kecamatan</label>
                <select class="form-select" id="kecamatan_id" name="kecamatan_id">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-4 col-lg-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel" aria-hidden="true"></i>
                    Terapkan</button>
            </div>
            @if ($jumlahFilterAktif > 0)
                <div class="col-12 col-lg-auto">
                    <a href="{{ url()->current() }}" class="small"><i class="bi bi-x-circle" aria-hidden="true"></i> Reset
                        filter</a>
                </div>
            @endif
        </form>
    </section>

    @if ($antrian)
        <section class="panel data-panel">
            <form method="POST" action="{{ route('verifikasi-validasi.massal') }}" data-massal id="formMassal">
                @csrf
                <input type="hidden" name="tipe" value="{{ $tab }}">

                <div class="data-panel-header">
                    <div>
                        <h2>Antrian {{ $namaModul }}</h2>
                        <p class="text-muted small mb-0">Diurutkan dari yang paling lama menunggu.</p>
                    </div>
                </div>

                @if ($totalAntrian > 0)
                    <div class="bar-massal" id="barMassal">
                        <span class="small" id="infoPilihan">Centang data untuk disetujui sekaligus.</span>
                        <button type="submit" class="btn btn-success btn-sm" id="tombolMassal" disabled
                            data-konfirmasi="{jumlah} data yang dipilih akan disetujui." data-konfirmasi-tipe="sukses"
                            data-konfirmasi-tombol="Ya, setujui" data-konfirmasi-judul="Setujui data terpilih?"
                            data-konfirmasi-pilihan="ids[]">
                            <i class="bi bi-check2-all" aria-hidden="true"></i> Setujui yang dipilih
                        </button>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="kolom-pilih">
                                    @if ($totalAntrian > 0)
                                        <input type="checkbox" class="form-check-input" id="pilihSemua"
                                            aria-label="Pilih semua data di halaman ini">
                                    @endif
                                </th>
                                <th>{{ $modulKemiskinan ? 'Kepala Keluarga' : 'Anak' }}</th>
                                <th>Wilayah</th>
                                <th class="d-none d-lg-table-cell">Petugas</th>
                                <th>Dikirim</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($antrian as $item)
                                @php
                                    $nama = $modulKemiskinan ? $item->nama_kepala_keluarga : $item->nama_anak;
                                    $hari = $lamaMenunggu($item->tanggal_pendataan);
                                    $urlDetail = $modulKemiskinan ? route('kemiskinan.show', $item) : route('stunting.show', $item);
                                @endphp
                                <tr>
                                    <td class="kolom-pilih">
                                        <input type="checkbox" class="form-check-input" name="ids[]" value="{{ $item->id }}"
                                            aria-label="Pilih {{ $nama }}">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="kk-avatar {{ !$modulKemiskinan && $item->jenis_kelamin === 'perempuan' ? 'kk-avatar-perempuan' : '' }}"
                                                aria-hidden="true">{{ $inisial($nama) }}</span>
                                            <div class="min-w-0">
                                                <a href="{{ $urlDetail }}" class="fw-semibold text-body d-block">{{ $nama }}</a>
                                                <span class="angka-id text-muted">{{ $item->kode_pendataan }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="mb-0"><i class="bi bi-geo-alt text-muted me-1"
                                                aria-hidden="true"></i>{{ $item->kecamatan?->nama }}</p>
                                        <p class="text-muted small mb-0 ps-3">{{ $item->desaKelurahan?->nama }}</p>
                                    </td>
                                    <td class="d-none d-lg-table-cell">{{ $item->petugas?->nama ?? '-' }}</td>
                                    <td class="text-nowrap">
                                        <p class="mb-0">{{ optional($item->tanggal_pendataan)->format('d M Y') }}</p>
                                        @if ($hari !== null)
                                            <p class="small mb-0 {{ $hari > 7 ? 'menunggu-lama' : 'text-muted' }}">
                                                @if ($hari > 7)
                                                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                                @endif
                                                {{ $hari === 0 ? 'hari ini' : $hari . ' hari menunggu' }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-primary btn-sm text-nowrap" href="{{ $urlDetail }}">
                                            <i class="bi bi-search" aria-hidden="true"></i> Periksa
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="data-kosong">
                                        <span class="ikon"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
                                        @if ($jumlahFilterAktif > 0)
                                            <p class="fw-semibold mb-1">Tidak ada antrian di kecamatan ini.</p>
                                            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm mt-2">Reset
                                                Filter</a>
                                        @else
                                            <p class="fw-semibold mb-1">Tidak ada data dalam antrian verifikasi.</p>
                                            <p class="text-muted small mb-0">Semua data sudah diperiksa. Kerja bagus!</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if ($totalAntrian > 0)
                <div class="data-panel-footer">
                    <p class="text-muted small mb-0">
                        Menampilkan {{ $antrian->firstItem() }}–{{ $antrian->lastItem() }} dari
                        {{ number_format($totalAntrian, 0, ',', '.') }} data
                    </p>
                    {{ $antrian->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    @endif

@endsection

@push('scripts')
    <script>
        (function() {
            const form = document.getElementById('formMassal');
            const pilihSemua = document.getElementById('pilihSemua');
            if (!form || !pilihSemua) {
                return;
            }
            const kotak = Array.from(form.querySelectorAll('input[name="ids[]"]'));
            const tombol = document.getElementById('tombolMassal');
            const info = document.getElementById('infoPilihan');
            const bar = document.getElementById('barMassal');

            function perbarui() {
                const jumlah = kotak.filter((el) => el.checked).length;
                kotak.forEach((el) => el.closest('tr').classList.toggle('terpilih', el.checked));
                pilihSemua.checked = jumlah > 0 && jumlah === kotak.length;
                pilihSemua.indeterminate = jumlah > 0 && jumlah < kotak.length;
                tombol.disabled = jumlah === 0;
                bar.classList.toggle('ada-pilihan', jumlah > 0);
                info.innerHTML = jumlah > 0
                    ? `<strong>${jumlah}</strong> data dipilih`
                    : 'Centang data untuk disetujui sekaligus.';
            }

            pilihSemua.addEventListener('change', function() {
                kotak.forEach((el) => {
                    el.checked = pilihSemua.checked;
                });
                perbarui();
            });
            kotak.forEach((el) => el.addEventListener('change', perbarui));
            perbarui();
        })();
    </script>
@endpush
