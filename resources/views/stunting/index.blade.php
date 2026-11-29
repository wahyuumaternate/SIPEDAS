@extends('layouts.app')

@section('title', 'Daftar Data Stunting')

@section('page-actions')
    <a class="btn btn-primary btn-sm" href="{{ route('stunting.create') }}">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Pendataan Baru
    </a>
@endsection

@php
    $statusBadgeMap = [
        'dalam_verifikasi' => 'warning',
        'perlu_perbaikan' => 'warning',
        'valid' => 'success',
        'tidak_valid' => 'danger',
    ];
    $statusLabelMap = [
        'dalam_verifikasi' => 'Dalam Verifikasi',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'valid' => 'Valid',
        'tidak_valid' => 'Tidak Valid',
    ];
    $jumlahFilterAktif = collect($filters)->filter(fn($nilai) => filled($nilai))->count();
    $inisial = fn(?string $nama) => collect(preg_split('/\s+/', trim((string) $nama)))
        ->filter()
        ->take(2)
        ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: '?';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
@endpush

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-heart-pulse',
        'eyebrow' => 'Stunting',
        'title' => 'Daftar Data Anak',
        'description' => 'Data pendataan stunting yang sudah tervalidasi.',
    ])

    @if (session('status'))
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-check-circle" aria-hidden="true"></i> {{ session('status') }}
        </div>
    @endif

    <section class="panel filter-panel mb-3">
        <form method="GET" action="{{ route('stunting.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label" for="q">Cari</label>
                <div class="filter-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" id="q" name="q" value="{{ $filters['q'] ?? '' }}"
                        placeholder="NIK, No. KK, atau nama anak">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <label class="form-label" for="kecamatan_id">Kecamatan</label>
                <select class="form-select" id="kecamatan_id" name="kecamatan_id">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>
                            {{ $kecamatan->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin">
                    <option value="">Semua</option>
                    <option value="laki-laki" @selected(($filters['jenis_kelamin'] ?? null) === 'laki-laki')>Laki-laki</option>
                    <option value="perempuan" @selected(($filters['jenis_kelamin'] ?? null) === 'perempuan')>Perempuan</option>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <label class="form-label" for="status_pemantauan">Pemantauan</label>
                <select class="form-select" id="status_pemantauan" name="status_pemantauan">
                    <option value="">Semua</option>
                    <option value="aktif" @selected(($filters['status_pemantauan'] ?? null) === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(($filters['status_pemantauan'] ?? null) === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-6 col-sm-4 col-lg-2">
                <label class="form-label" for="dari">Input Dari</label>
                <input type="date" class="form-control" id="dari" name="dari" value="{{ $filters['dari'] ?? '' }}">
            </div>
            <div class="col-6 col-sm-4 col-lg-2">
                <label class="form-label" for="sampai">Sampai</label>
                <input type="date" class="form-control" id="sampai" name="sampai"
                    value="{{ $filters['sampai'] ?? '' }}">
            </div>
            <div class="col-12 col-sm-4 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="bi bi-funnel" aria-hidden="true"></i> Terapkan
                </button>
            </div>
        </form>
        @if ($jumlahFilterAktif > 0)
            <div class="d-flex align-items-center gap-2 mt-3 small text-muted">
                <i class="bi bi-funnel-fill text-primary" aria-hidden="true"></i>
                {{ $jumlahFilterAktif }} filter aktif
                <a href="{{ route('stunting.index') }}" class="ms-1">Reset filter</a>
            </div>
        @endif
    </section>

    <section class="panel data-panel">
        <div class="data-panel-header">
            <div>
                <h2>Data Anak</h2>
                <p class="text-muted small mb-0">{{ number_format($anaks->total(), 0, ',', '.') }} anak tervalidasi</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nama Anak</th>
                        <th scope="col">Usia</th>
                        <th scope="col">Wilayah</th>
                        <th scope="col" class="d-none d-lg-table-cell">Petugas</th>
                        <th scope="col">Pengukuran</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="d-none d-md-table-cell">Tanggal Input</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($draftTertunda && $anaks->onFirstPage())
                        <tr class="baris-draft">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="kk-avatar"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                                    <div class="min-w-0">
                                        <p class="fw-semibold mb-0">{{ $ringkasanDraft['nama_anak'] ?? 'Nama belum diisi' }}</p>
                                        <p class="text-muted mb-0 angka-id">NIK: {{ $ringkasanDraft['nik_anak'] ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                {{ $ringkasanDraft['usia_bulan'] === null ? '-' : $ringkasanDraft['usia_bulan'] . ' bln' }}</td>
                            <td>
                                <p class="mb-0">{{ $wilayahDraft['kecamatan'] ?? '-' }}</p>
                                <p class="text-muted small mb-0">{{ $wilayahDraft['desa'] }}</p>
                            </td>
                            <td class="d-none d-lg-table-cell">{{ auth()->user()->nama }}</td>
                            <td><span class="badge badge-soft">{{ $ringkasanDraft['sudah_diukur'] ? 'Sudah Diisi' : 'Belum Diukur' }}</span></td>
                            <td><span class="badge text-bg-secondary">Draft</span></td>
                            <td class="d-none d-md-table-cell text-nowrap">
                                {{ $draftTertunda->disimpan_pada->translatedFormat('d M Y H:i') }}</td>
                            <td class="text-end">
                                <a class="btn btn-warning btn-sm text-nowrap"
                                    href="{{ route('stunting.create', ['lanjutkan' => 1]) }}">
                                    <i class="bi bi-arrow-right-circle" aria-hidden="true"></i> Lanjutkan Pengisian
                                </a>
                            </td>
                        </tr>
                    @endif
                    @forelse ($anaks as $anak)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="kk-avatar {{ $anak->jenis_kelamin === 'perempuan' ? 'kk-avatar-perempuan' : '' }}"
                                        aria-hidden="true">{{ $inisial($anak->nama_anak) }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('stunting.show', $anak) }}"
                                            class="fw-semibold text-body d-block">{{ $anak->nama_anak }}</a>
                                        <p class="text-muted mb-0 angka-id">NIK: {{ $anak->nik_anak ?: '-' }}
                                            @if ($anak->status_pemantauan === 'nonaktif')
                                                <span class="badge text-bg-secondary ms-1">Nonaktif</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">{{ $anak->usia_terkini_bulan }} bln</td>
                            <td>
                                <p class="mb-0"><i class="bi bi-geo-alt text-muted me-1"
                                        aria-hidden="true"></i>{{ $anak->kecamatan?->nama }}</p>
                                <p class="text-muted small mb-0 ps-3">{{ $anak->desaKelurahan?->nama }}</p>
                            </td>
                            <td class="d-none d-lg-table-cell">{{ $anak->petugas?->nama ?? '-' }}</td>
                            <td>
                                @if ($anak->pengukurans_count > 0)
                                    <span class="badge text-bg-success"><i class="bi bi-rulers me-1"
                                            aria-hidden="true"></i>{{ $anak->pengukurans_count }}x Diukur</span>
                                @else
                                    <span class="badge badge-soft">Belum Diukur</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $statusBadgeMap[$anak->status_data] ?? 'secondary' }}">
                                    {{ $statusLabelMap[$anak->status_data] ?? $anak->status_data }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell text-nowrap">{{ $anak->tanggal_input?->format('d M Y') }}</td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm text-nowrap"
                                    href="{{ route('stunting.show', $anak) }}">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        @unless ($draftTertunda)
                            <tr>
                                <td colspan="8" class="data-kosong">
                                    <span class="ikon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                                    @if ($jumlahFilterAktif > 0)
                                        <p class="fw-semibold mb-1">Tidak ada data yang cocok dengan filter.</p>
                                        <p class="text-muted small mb-3">Coba ubah kata kunci atau rentang tanggal.</p>
                                        <a href="{{ route('stunting.index') }}" class="btn btn-outline-secondary btn-sm">Reset
                                            Filter</a>
                                    @else
                                        <p class="fw-semibold mb-1">Belum ada data pendataan.</p>
                                        <p class="text-muted small mb-3">Data yang sudah divalidasi akan tampil di sini.</p>
                                        <a href="{{ route('stunting.create') }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Pendataan Baru
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endunless
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($anaks->total() > 0)
            <div class="data-panel-footer">
                <p class="text-muted small mb-0">
                    Menampilkan {{ $anaks->firstItem() }}–{{ $anaks->lastItem() }} dari
                    {{ number_format($anaks->total(), 0, ',', '.') }} data
                </p>
                {{ $anaks->onEachSide(1)->links() }}
            </div>
        @endif
    </section>

@endsection
