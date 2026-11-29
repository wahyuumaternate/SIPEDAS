@extends('layouts.app')

@section('title', 'Daftar Data Kemiskinan')

@section('page-actions')
    <a class="btn btn-primary btn-sm" href="{{ route('kemiskinan.create') }}">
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
        'icon' => 'bi-house-heart',
        'eyebrow' => 'Kemiskinan Ekstrem',
        'title' => 'Daftar Data Keluarga',
        'description' => 'Data pendataan kemiskinan ekstrem yang sudah tervalidasi.',
    ])

    @if (session('status'))
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-check-circle" aria-hidden="true"></i> {{ session('status') }}
        </div>
    @endif

    <section class="panel filter-panel mb-3">
        <form method="GET" action="{{ route('kemiskinan.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label" for="q">Cari</label>
                <div class="filter-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" id="q" name="q" value="{{ $filters['q'] ?? '' }}"
                        placeholder="NIK, No. KK, atau nama kepala keluarga">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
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
                <label class="form-label" for="dari">Input Dari</label>
                <input type="date" class="form-control" id="dari" name="dari" value="{{ $filters['dari'] ?? '' }}">
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <label class="form-label" for="sampai">Sampai</label>
                <input type="date" class="form-control" id="sampai" name="sampai"
                    value="{{ $filters['sampai'] ?? '' }}">
            </div>
            <div class="col-12 col-lg-1 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill" title="Terapkan filter">
                    <i class="bi bi-funnel" aria-hidden="true"></i><span class="d-lg-none ms-1">Terapkan Filter</span>
                </button>
            </div>
        </form>
        @if ($jumlahFilterAktif > 0)
            <div class="d-flex align-items-center gap-2 mt-3 small text-muted">
                <i class="bi bi-funnel-fill text-primary" aria-hidden="true"></i>
                {{ $jumlahFilterAktif }} filter aktif
                <a href="{{ route('kemiskinan.index') }}" class="ms-1">Reset filter</a>
            </div>
        @endif
    </section>

    <section class="panel data-panel">
        <div class="data-panel-header">
            <div>
                <h2>Data Keluarga</h2>
                <p class="text-muted small mb-0">{{ number_format($keluargas->total(), 0, ',', '.') }} keluarga
                    tervalidasi</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Kepala Keluarga</th>
                        <th scope="col">Wilayah</th>
                        <th scope="col">Anggota</th>
                        <th scope="col" class="d-none d-lg-table-cell">Petugas</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="d-none d-md-table-cell">Tanggal Input</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($draftTertunda && $keluargas->onFirstPage())
                        <tr class="baris-draft">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="kk-avatar"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                                    <div class="min-w-0">
                                        <p class="fw-semibold mb-0">
                                            {{ $ringkasanDraft['nama_kepala_keluarga'] ?? 'Nama belum diisi' }}</p>
                                        <p class="text-muted mb-0 angka-id">NIK:
                                            {{ $ringkasanDraft['nik_kepala_keluarga'] ?: '-' }} · KK:
                                            {{ $ringkasanDraft['nomor_kk'] ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="mb-0">{{ $wilayahDraft['kecamatan'] ?? '-' }}</p>
                                <p class="text-muted small mb-0">{{ $wilayahDraft['desa'] }}</p>
                            </td>
                            <td><span class="badge badge-soft">{{ $ringkasanDraft['jumlah_anggota'] }} orang</span></td>
                            <td class="d-none d-lg-table-cell">{{ auth()->user()->nama }}</td>
                            <td><span class="badge text-bg-secondary">Draft</span></td>
                            <td class="d-none d-md-table-cell text-nowrap">
                                {{ $draftTertunda->disimpan_pada->translatedFormat('d M Y H:i') }}</td>
                            <td class="text-end">
                                <a class="btn btn-warning btn-sm text-nowrap"
                                    href="{{ route('kemiskinan.create', ['lanjutkan' => 1]) }}">
                                    <i class="bi bi-arrow-right-circle" aria-hidden="true"></i> Lanjutkan Pengisian
                                </a>
                            </td>
                        </tr>
                    @endif
                    @forelse ($keluargas as $keluarga)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="kk-avatar" aria-hidden="true">{{ $inisial($keluarga->nama_kepala_keluarga) }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('kemiskinan.show', $keluarga) }}"
                                            class="fw-semibold text-body d-block">{{ $keluarga->nama_kepala_keluarga }}</a>
                                        <p class="text-muted mb-0 angka-id">NIK: {{ $keluarga->nik_kepala_keluarga }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="mb-0"><i class="bi bi-geo-alt text-muted me-1"
                                        aria-hidden="true"></i>{{ $keluarga->kecamatan?->nama }}</p>
                                <p class="text-muted small mb-0 ps-3">{{ $keluarga->desaKelurahan?->nama }}</p>
                            </td>
                            <td><span class="badge badge-soft">{{ $keluarga->anggota_keluarga_count }} orang</span></td>
                            <td class="d-none d-lg-table-cell">{{ $keluarga->petugas?->nama ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $statusBadgeMap[$keluarga->status_data] ?? 'secondary' }}">
                                    {{ $statusLabelMap[$keluarga->status_data] ?? $keluarga->status_data }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell text-nowrap">{{ $keluarga->tanggal_input?->format('d M Y') }}
                            </td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm text-nowrap"
                                    href="{{ route('kemiskinan.show', $keluarga) }}">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        @unless ($draftTertunda)
                            <tr>
                                <td colspan="7" class="data-kosong">
                                    <span class="ikon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                                    @if ($jumlahFilterAktif > 0)
                                        <p class="fw-semibold mb-1">Tidak ada data yang cocok dengan filter.</p>
                                        <p class="text-muted small mb-3">Coba ubah kata kunci atau rentang tanggal.</p>
                                        <a href="{{ route('kemiskinan.index') }}" class="btn btn-outline-secondary btn-sm">Reset
                                            Filter</a>
                                    @else
                                        <p class="fw-semibold mb-1">Belum ada data pendataan.</p>
                                        <p class="text-muted small mb-3">Data yang sudah divalidasi akan tampil di sini.</p>
                                        <a href="{{ route('kemiskinan.create') }}" class="btn btn-primary btn-sm">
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

        @if ($keluargas->total() > 0)
            <div class="data-panel-footer">
                <p class="text-muted small mb-0">
                    Menampilkan {{ $keluargas->firstItem() }}–{{ $keluargas->lastItem() }} dari
                    {{ number_format($keluargas->total(), 0, ',', '.') }} data
                </p>
                {{ $keluargas->onEachSide(1)->links() }}
            </div>
        @endif
    </section>

@endsection
