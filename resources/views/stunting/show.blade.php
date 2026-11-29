@extends('layouts.app')

@section('title', 'Detail Anak - ' . $anak->nama_anak)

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
    $transisiVerifikasi = [
        'dalam_verifikasi' => ['valid' => 'Setujui (Valid)', 'perlu_perbaikan' => 'Perlu Perbaikan', 'tidak_valid' => 'Tandai Tidak Valid'],
    ];
    $ikonTransisi = ['valid' => 'bi-check2-circle', 'perlu_perbaikan' => 'bi-arrow-repeat', 'tidak_valid' => 'bi-x-circle'];
    $warnaTransisi = ['valid' => 'success', 'perlu_perbaikan' => 'warning', 'tidak_valid' => 'danger'];

    $labelKode = fn(?string $kode) => $kode ? str($kode)->replace('_', ' ')->title() : '-';
    $warnaHasil = fn(?string $kode) => match (true) {
        !$kode => 'secondary',
        in_array($kode, ['normal', 'gizi_baik'], true) => 'success',
        in_array($kode, ['stunting_berat', 'gizi_buruk'], true) => 'danger',
        default => 'warning',
    };
    $yaTidak = fn($nilai) => $nilai
        ? '<span class="nilai-ya"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Ya</span>'
        : '<span class="nilai-tidak"><i class="bi bi-dash-circle" aria-hidden="true"></i> Tidak</span>';

    $terakhir = $anak->pengukurans->first();
    $inisial = collect(preg_split('/\s+/', trim((string) $anak->nama_anak)))
        ->filter()
        ->take(2)
        ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: '?';
    $adaGrafik = $kurvaWho && $titikPertumbuhan->isNotEmpty();
@endphp

@section('page-actions')
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('stunting.index') }}"><i class="bi bi-arrow-left"
            aria-hidden="true"></i> Kembali</a>
    <a class="btn btn-primary btn-sm" href="{{ route('stunting.edit', $anak) }}"><i class="bi bi-pencil"
            aria-hidden="true"></i> Ubah</a>
    <form method="POST" action="{{ route('stunting.destroy', $anak) }}" class="d-inline"
        data-konfirmasi="Data anak {{ $anak->nama_anak }} akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi."
        data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-judul="Hapus data anak?">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash" aria-hidden="true"></i>
            Hapus</button>
    </form>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
    <style>
        .profil-anak {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(260px, 360px);
            gap: 1.25rem;
        }

        .profil-anak .avatar-besar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 64px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: color-mix(in srgb, var(--admin-primary) 12%, transparent);
            color: var(--admin-primary);
            font-size: 1.35rem;
            font-weight: 700;
        }

        .profil-anak .avatar-besar.perempuan {
            background: color-mix(in srgb, #db2777 12%, transparent);
            color: #db2777;
        }

        .profil-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem 1.1rem;
            margin: 0.65rem 0 0;
            padding: 0;
            list-style: none;
            color: var(--admin-muted);
            font-size: 0.85rem;
        }

        .profil-meta i {
            margin-right: 0.3rem;
        }

        .profil-stat {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
            margin-top: 1.1rem;
        }

        .profil-stat > div {
            padding: 0.65rem 0.8rem;
            border-radius: 8px;
            background: var(--admin-surface-soft);
        }

        .profil-stat span,
        .ukur-terakhir .label {
            display: block;
            color: var(--admin-muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .ukur-terakhir {
            padding: 1rem 1.1rem;
            border: 1px solid var(--admin-border);
            border-radius: 10px;
            background: var(--admin-surface-soft);
        }

        .ukur-terakhir .angka {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.6rem;
            margin: 0.75rem 0;
        }

        .ukur-terakhir .angka strong {
            font-size: 1.2rem;
        }

        .ukur-terakhir .angka small {
            color: var(--admin-muted);
        }

        .bar-verifikasi {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1rem;
            padding: 0.85rem 1.1rem;
            border: 1px solid color-mix(in srgb, var(--admin-warning) 45%, transparent);
            border-radius: 10px;
            background: color-mix(in srgb, var(--admin-warning) 9%, transparent);
        }

        .tab-detail {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.25rem;
            width: fit-content;
            max-width: 100%;
            padding: 0.3rem;
            overflow-x: auto;
            scrollbar-width: none;
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            background: var(--admin-surface);
            box-shadow: var(--admin-shadow-sm);
        }

        .tab-detail .nav-item {
            flex: 0 0 auto;
        }

        .tab-detail .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 0.95rem;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: var(--admin-muted);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.2;
            white-space: nowrap;
            transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }

        .tab-detail .nav-link > i {
            font-size: 1rem;
        }

        .tab-detail .nav-link:hover {
            background: var(--admin-surface-soft);
            color: var(--admin-text);
        }

        .tab-detail .nav-link:focus-visible {
            outline: 0;
            box-shadow: var(--admin-ring);
        }

        .tab-detail .nav-link.active {
            background: var(--admin-primary);
            color: #fff;
            box-shadow: 0 6px 16px color-mix(in srgb, var(--admin-primary) 30%, transparent);
        }

        .tab-detail .jumlah-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.4rem;
            height: 1.4rem;
            padding: 0 0.4rem;
            border-radius: 999px;
            background: var(--admin-surface-soft);
            border: 1px solid var(--admin-border);
            color: var(--admin-text);
            font-size: 0.72rem;
            font-weight: 700;
        }

        .tab-detail .jumlah-tab.kosong {
            color: var(--admin-muted);
        }

        .tab-detail .nav-link.active .jumlah-tab {
            border-color: transparent;
            background: rgba(255, 255, 255, 0.22);
            color: #fff;
        }

        @media (max-width: 575.98px) {
            .tab-detail {
                width: 100%;
            }

            .tab-detail .nav-link {
                padding: 0.5rem 0.75rem;
            }
        }

        .kv {
            display: grid;
            grid-template-columns: minmax(120px, 40%) 1fr;
            gap: 0.6rem 1rem;
            margin: 0;
        }

        .kv dt {
            color: var(--admin-muted);
            font-weight: 500;
            font-size: 0.85rem;
        }

        .kv dd {
            margin: 0;
            font-weight: 500;
            word-break: break-word;
        }

        .sec-title {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
            font-size: 1rem;
            font-weight: 700;
        }

        .sec-title > i {
            display: inline-grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: color-mix(in srgb, var(--admin-primary) 12%, transparent);
            color: var(--admin-primary);
        }

        .sec-title .badge,
        .sec-title .sec-aksi {
            margin-left: auto;
        }

        .sub-title {
            margin: 0 0 0.6rem;
            color: var(--admin-muted);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .nilai-ya {
            color: var(--admin-success);
        }

        .nilai-tidak {
            color: var(--admin-muted);
        }

        .show-table th {
            padding: 0.65rem 0.75rem;
            background: var(--admin-surface-soft);
            color: var(--admin-muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .show-table td {
            min-width: 0;
            padding: 0.65rem 0.75rem;
            white-space: nowrap;
        }

        .doc-thumb {
            overflow: hidden;
            border: 1px solid var(--admin-border);
            border-radius: 8px;
            background: var(--admin-surface-soft);
        }

        .doc-thumb img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }

        .linimasa {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .linimasa li {
            position: relative;
            padding: 0 0 1.1rem 1.6rem;
        }

        .linimasa li::before {
            content: "";
            position: absolute;
            top: 0.35rem;
            left: 0.3rem;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--titik, var(--admin-muted));
        }

        .linimasa li:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 1.1rem;
            bottom: 0;
            left: calc(0.3rem + 4px);
            width: 2px;
            background: var(--admin-border);
        }

        @media (max-width: 991.98px) {
            .profil-anak {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 575.98px) {
            .profil-stat {
                grid-template-columns: 1fr 1fr;
            }

            .kv {
                grid-template-columns: 1fr;
                gap: 0.1rem;
            }

            .kv dd {
                margin-bottom: 0.5rem;
            }
        }
    </style>
@endpush

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-heart-pulse',
        'eyebrow' => 'Stunting · ' . $anak->kode_pendataan,
        'title' => 'Detail Data Anak',
        'description' => 'Profil, riwayat, dan pemantauan pertumbuhan anak.',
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

    {{-- ===== Profil singkat & pengukuran terakhir ===== --}}
    <section class="panel mb-3">
        <div class="profil-anak">
            <div>
                <div class="d-flex align-items-start gap-3">
                    <span class="avatar-besar {{ $anak->jenis_kelamin === 'perempuan' ? 'perempuan' : '' }}"
                        aria-hidden="true">{{ $inisial }}</span>
                    <div class="min-w-0">
                        <h2 class="h4 fw-bold mb-1">{{ $anak->nama_anak }}</h2>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge text-bg-{{ $statusBadgeMap[$anak->status_data] ?? 'secondary' }}">
                                {{ $statusLabelMap[$anak->status_data] ?? $anak->status_data }}</span>
                            @if ($anak->status_pemantauan === 'nonaktif')
                                <span class="badge text-bg-secondary">Pemantauan Nonaktif</span>
                            @else
                                <span class="badge badge-soft">Pemantauan Aktif</span>
                            @endif
                            <span class="badge badge-soft">
                                <i class="bi {{ $anak->jenis_kelamin === 'perempuan' ? 'bi-gender-female' : 'bi-gender-male' }}"
                                    aria-hidden="true"></i> {{ ucfirst($anak->jenis_kelamin) }}</span>
                        </div>
                        <ul class="profil-meta">
                            <li><i class="bi bi-person-vcard" aria-hidden="true"></i>NIK {{ $anak->nik_anak ?: 'belum ada' }}</li>
                            <li><i class="bi bi-cake2" aria-hidden="true"></i>{{ $anak->tempat_lahir }},
                                {{ optional($anak->tanggal_lahir)->translatedFormat('d M Y') }}</li>
                            <li><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $anak->desaKelurahan?->nama }},
                                {{ $anak->kecamatan?->nama }}</li>
                            @if ($anak->posyandu)
                                <li><i class="bi bi-hospital" aria-hidden="true"></i>Posyandu {{ $anak->posyandu }}</li>
                            @endif
                            @if ($anak->keluarga && auth()->user()->hasPermission(\App\Permission::KemiskinanView))
                                <li><i class="bi bi-house-heart" aria-hidden="true"></i><a
                                        href="{{ route('kemiskinan.show', $anak->keluarga) }}">Keluarga
                                        {{ $anak->keluarga->nama_kepala_keluarga }}</a>
                                    · Desil {{ $anak->keluarga->desil ?? '-' }}</li>
                            @endif
                        </ul>
                    </div>
                </div>
                <div class="profil-stat">
                    <div><span>Usia Saat Ini</span><strong>{{ $anak->usia_terkini_bulan }} bulan</strong></div>
                    <div><span>Pengukuran</span><strong>{{ $anak->pengukurans->count() }}x</strong></div>
                    <div><span>Petugas Pendata</span><strong class="d-block text-truncate">{{ $anak->petugas?->nama ?? '-' }}</strong>
                        <small class="text-muted">{{ $anak->tanggal_input?->format('d M Y') }}</small></div>
                </div>
            </div>

            <div class="ukur-terakhir">
                <span class="label">Pengukuran Terakhir</span>
                @if ($terakhir)
                    <p class="small text-muted mb-0">{{ optional($terakhir->tanggal_pengukuran)->translatedFormat('d M Y') }}
                        · usia {{ $terakhir->usia_saat_pengukuran_bulan }} bln</p>
                    <div class="angka">
                        <div><strong>{{ $terakhir->berat_badan }}</strong> <small>kg</small></div>
                        <div><strong>{{ $terakhir->panjang_tinggi_badan }}</strong> <small>cm</small></div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="badge text-bg-{{ $warnaHasil($terakhir->hasil_kategori) }}"
                            title="Kategori TB/U">TB/U: {{ $labelKode($terakhir->hasil_kategori) }}</span>
                        <span class="badge text-bg-{{ $warnaHasil($terakhir->status_gizi) }}"
                            title="Status gizi BB/TB">BB/TB: {{ $labelKode($terakhir->status_gizi) }}</span>
                    </div>
                @else
                    <p class="text-muted small mt-2 mb-3">Anak ini belum pernah diukur.</p>
                    <button type="button" class="btn btn-primary btn-sm" data-buka-tab="#tab-pertumbuhan">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Pengukuran
                    </button>
                @endif
            </div>
        </div>
    </section>

    @if (!empty($transisiVerifikasi[$anak->status_data]))
        <div class="bar-verifikasi mb-3">
            <span class="fw-semibold"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Data ini menunggu
                verifikasi.</span>
            <div class="d-flex flex-wrap gap-2 ms-auto">
                @foreach ($transisiVerifikasi[$anak->status_data] as $status => $label)
                    <button type="button" class="btn btn-{{ $status === 'valid' ? '' : 'outline-' }}{{ $warnaTransisi[$status] }} btn-sm"
                        data-bs-toggle="modal" data-bs-target="#modalVerifikasi-{{ $status }}">
                        <i class="bi {{ $ikonTransisi[$status] }}" aria-hidden="true"></i> {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @foreach ($transisiVerifikasi[$anak->status_data] ?? [] as $status => $label)
        <div class="modal fade" id="modalVerifikasi-{{ $status }}" tabindex="-1"
            aria-labelledby="judulVerifikasi-{{ $status }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('stunting.verifikasi.store', $anak) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="judulVerifikasi-{{ $status }}">
                            <i class="bi {{ $ikonTransisi[$status] }} text-{{ $warnaTransisi[$status] }} me-1"
                                aria-hidden="true"></i> {{ $label }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="catatanVerifikasi-{{ $status }}">Catatan
                            @if (in_array($status, ['perlu_perbaikan', 'tidak_valid']))
                                <span class="text-danger">*</span>
                            @endif
                        </label>
                        <textarea name="catatan" id="catatanVerifikasi-{{ $status }}" class="form-control" rows="3"
                            {{ in_array($status, ['perlu_perbaikan', 'tidak_valid']) ? 'required' : '' }}
                            placeholder="{{ $status === 'valid' ? 'Opsional' : 'Jelaskan bagian yang perlu diperbaiki' }}"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-{{ $warnaTransisi[$status] }}">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- ===== Tab detail ===== --}}
    <ul class="nav tab-detail mb-3" id="tabDetailAnak" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profil" type="button" role="tab" aria-controls="tab-profil">
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i> Profil &amp; Riwayat
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-pertumbuhan" type="button" role="tab" aria-controls="tab-pertumbuhan">
                <i class="bi bi-graph-up" aria-hidden="true"></i> Pertumbuhan
                <span class="jumlah-tab {{ $anak->pengukurans->isEmpty() ? 'kosong' : '' }}">{{ $anak->pengukurans->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dokumentasi" type="button" role="tab" aria-controls="tab-dokumentasi">
                <i class="bi bi-images" aria-hidden="true"></i> Dokumentasi
                <span class="jumlah-tab {{ $anak->dokumen->isEmpty() ? 'kosong' : '' }}">{{ $anak->dokumen->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-verifikasi" type="button" role="tab" aria-controls="tab-verifikasi">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat Verifikasi
                <span class="jumlah-tab {{ $anak->riwayatVerifikasi->isEmpty() ? 'kosong' : '' }}">{{ $anak->riwayatVerifikasi->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- ========== PROFIL & RIWAYAT ========== --}}
        <div class="tab-pane fade show active" id="tab-profil" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-card-text" aria-hidden="true"></i> Identitas</div>
                        <dl class="kv">
                            <dt>NIK Anak</dt>
                            <dd>{{ $anak->nik_anak ?: 'Belum ada' }}</dd>
                            <dt>Akta Kelahiran</dt>
                            <dd>{!! $yaTidak($anak->memiliki_akta_kelahiran) !!}</dd>
                            <dt>Nomor KK</dt>
                            <dd class="angka-id">{{ $anak->nomor_kk }}</dd>
                            <dt>Jenis Kelamin</dt>
                            <dd>{{ ucfirst($anak->jenis_kelamin) }}{{ $anak->anak_ke ? ' · anak ke-' . $anak->anak_ke : '' }}</dd>
                            <dt>Status Pemantauan</dt>
                            <dd>
                                @if ($anak->status_pemantauan === 'nonaktif')
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                    {{ config('referensi.alasan_nonaktif_stunting.' . $anak->alasan_nonaktif, $anak->alasan_nonaktif) }}
                                    {{ $anak->tanggal_nonaktif ? '(' . $anak->tanggal_nonaktif->translatedFormat('d M Y') . ')' : '' }}
                                @else
                                    <span class="badge text-bg-success">Aktif</span>
                                @endif
                            </dd>
                            <dt>Tempat, Tanggal Lahir</dt>
                            <dd>{{ $anak->tempat_lahir }}, {{ optional($anak->tanggal_lahir)->format('d M Y') }}</dd>
                            <dt>Nama Ayah / Ibu</dt>
                            <dd>{{ $anak->nama_ayah }} / {{ $anak->nama_ibu }}</dd>
                            <dt>Nomor HP Orang Tua</dt>
                            <dd>{{ $anak->nomor_hp_orang_tua ?: '-' }}</dd>
                            <dt>Alamat</dt>
                            <dd>{{ $anak->alamat }}@if ($anak->rt || $anak->rw)
                                    (RT {{ $anak->rt ?: '-' }}/RW {{ $anak->rw ?: '-' }})
                                @endif
                            </dd>
                            <dt>Puskesmas / Posyandu</dt>
                            <dd>{{ $anak->puskesmas ?: '-' }} / {{ $anak->posyandu ?: '-' }}</dd>
                            <dt>Wilayah</dt>
                            <dd>{{ $anak->desaKelurahan?->nama }}, {{ $anak->kecamatan?->nama }}</dd>
                        </dl>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-people" aria-hidden="true"></i> Orang Tua</div>
                        @php($ortu = $anak->orangTua)
                        @if ($ortu)
                            <div class="row g-4">
                                @foreach (['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $peran => $judulPeran)
                                    <div class="col-md-6">
                                        <p class="sub-title">{{ $judulPeran }}</p>
                                        <dl class="kv">
                                            <dt>NIK</dt>
                                            <dd class="angka-id">{{ $ortu->{"nik_{$peran}"} ?: '-' }}</dd>
                                            <dt>Nama</dt>
                                            <dd>{{ $ortu->{"nama_{$peran}_lengkap"} ?: '-' }}</dd>
                                            <dt>Pendidikan</dt>
                                            <dd>{{ $ortu->{"pendidikan_{$peran}_label"} ?: '-' }}</dd>
                                            <dt>Pekerjaan</dt>
                                            <dd>{{ $ortu->{"pekerjaan_{$peran}"} ?: '-' }}</dd>
                                            <dt>Penghasilan</dt>
                                            <dd>Rp {{ number_format($ortu->{"penghasilan_{$peran}"} ?? 0, 0, ',', '.') }}</dd>
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted mb-0">Belum ada data orang tua.</p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Riwayat Kehamilan
                        </div>
                        @php($hml = $anak->riwayatKehamilan)
                        @if ($hml)
                            <dl class="kv">
                                <dt>Usia Ibu Saat Hamil</dt>
                                <dd>{{ $hml->usia_ibu_saat_hamil }} tahun</dd>
                                <dt>Kehamilan Ke- / Jumlah</dt>
                                <dd>{{ $hml->kehamilan_ke }} / {{ $hml->jumlah_kehamilan }}</dd>
                                <dt>Jumlah Pemeriksaan</dt>
                                <dd>{{ $hml->jumlah_pemeriksaan_kehamilan }}x di {{ $hml->tempat_pemeriksaan }}</dd>
                                <dt>Kondisi Kehamilan</dt>
                                <dd>{{ $hml->kondisi_kehamilan }}
                                    @if ($hml->risiko_kehamilan)
                                        <span class="badge text-bg-warning">Berisiko</span>
                                    @endif
                                </dd>
                                <dt>Tablet Tambah Darah</dt>
                                <dd>{{ str($hml->konsumsi_tablet_tambah_darah ?? '-')->replace('_', ' ')->title() }}{{ $hml->jumlah_tablet_tambah_darah !== null ? ' (' . $hml->jumlah_tablet_tambah_darah . ' tablet)' : '' }}
                                </dd>
                                <dt>Status KEK / LILA</dt>
                                <dd>
                                    @if ($hml->status_kek)
                                        <span class="badge text-bg-warning">KEK</span>
                                    @else
                                        Tidak KEK
                                    @endif
                                    · {{ $hml->lila }} cm{{ $hml->status_kek ? ($hml->pmt_kek ? ' · mendapat PMT' : ' · belum mendapat PMT') : '' }}
                                </dd>
                                <dt>Makanan Bergizi Seimbang</dt>
                                <dd>{!! $yaTidak($hml->makanan_bergizi_seimbang) !!}</dd>
                                <dt>KB Pascapersalinan</dt>
                                <dd>{!! $yaTidak($hml->kb_pascapersalinan) !!}</dd>
                                <dt>Komplikasi</dt>
                                <dd>{{ $hml->komplikasi_kehamilan ?: '-' }}</dd>
                            </dl>
                        @else
                            <p class="text-muted mb-0">Belum ada data riwayat kehamilan.</p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-balloon-heart" aria-hidden="true"></i> Riwayat Kelahiran
                        </div>
                        @php($lhr = $anak->riwayatKelahiran)
                        @if ($lhr)
                            <dl class="kv">
                                <dt>Tempat Persalinan</dt>
                                <dd>{{ $lhr->tempat_lahir ?: '-' }}</dd>
                                <dt>Penolong / Cara</dt>
                                <dd>{{ str($lhr->penolong_persalinan ?? '-')->title() }} /
                                    {{ str($lhr->cara_persalinan ?? '-')->title() }}</dd>
                                <dt>Berat / Panjang Lahir</dt>
                                <dd>{{ $lhr->berat_badan_lahir }} kg / {{ $lhr->panjang_badan_lahir }} cm</dd>
                                <dt>Kondisi</dt>
                                <dd>
                                    @if ($lhr->status_prematur)
                                        <span class="badge text-bg-warning">Prematur</span>
                                    @endif
                                    @if ($lhr->status_bblr)
                                        <span class="badge text-bg-warning">BBLR</span>
                                    @endif
                                    @if ($lhr->imd)
                                        <span class="badge text-bg-success">IMD</span>
                                    @endif
                                    @if (!$lhr->status_prematur && !$lhr->status_bblr && !$lhr->imd)
                                        -
                                    @endif
                                </dd>
                                <dt>Kondisi Bayi Saat Lahir</dt>
                                <dd>{{ $lhr->kondisi_bayi_saat_lahir ?: '-' }}</dd>
                            </dl>
                        @else
                            <p class="text-muted mb-0">Belum ada data riwayat kelahiran.</p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Kesehatan</div>
                        @php($sht = $anak->riwayatKesehatan)
                        @if ($sht)
                            <dl class="kv">
                                <dt>Status Imunisasi</dt>
                                <dd>{{ str($sht->status_imunisasi ?? '-')->replace('_', ' ')->title() }}
                                    ({{ $sht->imunisasi_terakhir ?: '-' }})</dd>
                                <dt>Riwayat Penyakit</dt>
                                <dd>{{ $sht->riwayat_penyakit ?: '-' }}</dd>
                                <dt>Kondisi</dt>
                                <dd class="d-flex flex-wrap gap-1">
                                    @if ($sht->riwayat_diare)
                                        <span class="badge text-bg-warning">Riwayat Diare</span>
                                    @endif
                                    @if ($sht->riwayat_ispa)
                                        <span class="badge text-bg-warning">Riwayat ISPA</span>
                                    @endif
                                    @if ($sht->penyakit_kronis)
                                        <span class="badge text-bg-danger">Penyakit Kronis: {{ $sht->jenis_penyakit_kronis }}</span>
                                    @endif
                                    @if ($sht->penyakit_bawaan)
                                        <span class="badge text-bg-danger">Penyakit Bawaan: {{ $sht->jenis_penyakit_bawaan }}</span>
                                    @endif
                                    @if ($sht->riwayat_rawat_inap)
                                        <span class="badge text-bg-warning">Pernah Rawat Inap</span>
                                    @endif
                                </dd>
                                <dt>Vitamin A / KPSP</dt>
                                <dd>{{ $sht->jumlah_vitamin_a ?? '-' }}x /
                                    {{ $sht->hasil_kpsp ? ucfirst($sht->hasil_kpsp) : '-' }}</dd>
                                <dt>Akses Pelayanan Kesehatan</dt>
                                <dd>{!! $yaTidak($sht->akses_pelayanan_kesehatan) !!}</dd>
                                <dt>Layanan Diterima</dt>
                                <dd class="d-flex flex-wrap gap-1">
                                    @php(
    $layanan = collect([
        'tata_laksana_gizi_buruk' => 'Tata Laksana Gizi Buruk',
        'tambahan_asupan_gizi' => 'Tambahan Asupan Gizi',
        'oralit_zinc' => 'Oralit & Zinc',
        'obat_cacing' => 'Obat Cacing',
        'memiliki_jkn' => 'JKN',
        'memiliki_buku_kia' => 'Buku KIA',
        'ikut_kelas_ibu_balita' => 'Kelas Ibu Balita',
        'penerima_mbg' => 'MBG',
    ])->filter(fn($label, $kolom) => $sht->{$kolom})
)
                                    @forelse ($layanan as $label)
                                        <span class="badge text-bg-success">{{ $label }}</span>
                                    @empty
                                        -
                                    @endforelse
                                    @if ($sht->pneumonia)
                                        <span class="badge text-bg-warning">Pneumonia</span>
                                    @endif
                                </dd>
                            </dl>
                        @else
                            <p class="text-muted mb-0">Belum ada data riwayat kesehatan.</p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="panel h-100">
                        <div class="sec-title"><i class="bi bi-cup-hot" aria-hidden="true"></i> ASI &amp; MPASI</div>
                        @php($asi = $anak->asiMpasi)
                        @if ($asi)
                            <dl class="kv">
                                <dt>IMD / ASI Eksklusif</dt>
                                <dd>{!! $yaTidak($asi->imd) !!} / {!! $yaTidak($asi->asi_eksklusif) !!}</dd>
                                <dt>Masih Mendapat ASI</dt>
                                <dd>{!! $yaTidak($asi->masih_asi) !!}</dd>
                                <dt>Lama Pemberian ASI</dt>
                                <dd>{{ $asi->lama_pemberian_asi_bulan }} bulan</dd>
                                <dt>Kendala Pemberian ASI</dt>
                                <dd>{{ $asi->kendala_pemberian_asi ?: '-' }}</dd>
                                <dt>Usia Mulai MPASI</dt>
                                <dd>{{ $asi->usia_mulai_mpasi_bulan }} bulan</dd>
                                <dt>Frekuensi / Jenis Makanan</dt>
                                <dd>{{ $asi->frekuensi_makan }} - {{ $asi->jenis_makanan }}</dd>
                                <dt>Sumber Protein</dt>
                                <dd>{{ $asi->sumber_protein ?: '-' }}</dd>
                                <dt>Konsumsi Sayur / Buah</dt>
                                <dd>{!! $yaTidak($asi->konsumsi_sayur) !!} / {!! $yaTidak($asi->konsumsi_buah) !!}</dd>
                                <dt>Keragaman Makanan</dt>
                                <dd>{{ $asi->keragaman_makanan ?: '-' }}</dd>
                            </dl>
                        @else
                            <p class="text-muted mb-0">Belum ada data ASI &amp; MPASI.</p>
                        @endif
                    </div>
                </div>
                <div class="col-12">
                    <div class="panel">
                        <div class="sec-title"><i class="bi bi-droplet" aria-hidden="true"></i> Sanitasi &amp; Lingkungan
                        </div>
                        @php($san = $anak->sanitasi)
                        @if ($san)
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <dl class="kv">
                                        <dt>Sumber Air Minum / Memasak</dt>
                                        <dd>{{ $san->sumber_air_minum_label ?: '-' }} /
                                            {{ $san->sumber_air_memasak_label ?: '-' }}</dd>
                                        <dt>Jamban</dt>
                                        <dd>{{ $san->kepemilikan_jamban ? 'Ada' : 'Tidak Ada' }}
                                            ({{ $san->jenis_jamban_label ?: '-' }})
                                            {{ $san->septic_tank ? '+ Septic Tank' : '' }}</dd>
                                        <dt>Saluran Pembuangan</dt>
                                        <dd>{{ $san->saluran_pembuangan ?: '-' }}</dd>
                                    </dl>
                                </div>
                                <div class="col-lg-6">
                                    <dl class="kv">
                                        <dt>Pengelolaan Sampah</dt>
                                        <dd>{{ $san->pengelolaan_sampah_label ?: '-' }}</dd>
                                        <dt>Kondisi Rumah</dt>
                                        <dd>{{ str($san->kondisi_rumah ?? '-')->replace('_', ' ')->title() }}</dd>
                                        <dt>Kepadatan Hunian</dt>
                                        <dd>{{ $san->kepadatan_hunian }} m²/orang</dd>
                                    </dl>
                                </div>
                            </div>
                        @else
                            <p class="text-muted mb-0">Belum ada data sanitasi &amp; lingkungan.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ========== PERTUMBUHAN & PENGUKURAN ========== --}}
        <div class="tab-pane fade" id="tab-pertumbuhan" role="tabpanel">
            @if ($adaGrafik)
                <div class="panel mb-3">
                    <div class="sec-title"><i class="bi bi-graph-up" aria-hidden="true"></i> Grafik Pertumbuhan (Standar
                        WHO)</div>
                    <div class="row g-3">
                        <div class="col-lg-6"><canvas id="grafikTbU" height="260"
                                aria-label="Grafik tinggi badan menurut umur"></canvas></div>
                        <div class="col-lg-6"><canvas id="grafikBbU" height="260"
                                aria-label="Grafik berat badan menurut umur"></canvas></div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Garis putus-putus: −3 SD, −2 SD, median, dan +2 SD standar WHO.
                        Titik biru adalah hasil pengukuran anak.</p>
                </div>
            @endif

            <div class="panel data-panel mb-3">
                <div class="data-panel-header">
                    <div>
                        <h2>Riwayat Pengukuran</h2>
                        <p class="text-muted small mb-0">Kategori dan status gizi dihitung otomatis dengan standar WHO.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 show-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Usia</th>
                                <th>BB (kg)</th>
                                <th>TB/PB (cm)</th>
                                <th>LK (cm)</th>
                                <th>LILA (cm)</th>
                                <th>Kategori (TB/U)</th>
                                <th>Status Gizi (BB/TB)</th>
                                <th>BB/U</th>
                                <th>Cara Ukur</th>
                                <th>Naik BB</th>
                                <th>Petugas</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($anak->pengukurans as $p)
                                <tr>
                                    <td>{{ optional($p->tanggal_pengukuran)->format('d M Y') }}</td>
                                    <td>{{ $p->usia_saat_pengukuran_bulan }} bln</td>
                                    <td class="fw-semibold">{{ $p->berat_badan }}</td>
                                    <td class="fw-semibold">{{ $p->panjang_tinggi_badan }}</td>
                                    <td>{{ $p->lingkar_kepala ?? '-' }}</td>
                                    <td>{{ $p->lingkar_lengan_atas ?? '-' }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $warnaHasil($p->hasil_kategori) }}">{{ $labelKode($p->hasil_kategori) }}</span>
                                        @if ($p->zscore_tb_u !== null)
                                            <span class="text-muted small">z {{ $p->zscore_tb_u }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge text-bg-{{ $warnaHasil($p->status_gizi) }}">{{ $labelKode($p->status_gizi) }}</span>
                                        @if ($p->zscore_bb_tb !== null)
                                            <span class="text-muted small">z {{ $p->zscore_bb_tb }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $p->status_bb_u ? config('referensi.status_bb_u.' . $p->status_bb_u, $p->status_bb_u) : '-' }}
                                        @if ($p->zscore_bb_u !== null)
                                            <span class="text-muted small">z {{ $p->zscore_bb_u }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $p->cara_ukur ? ucfirst($p->cara_ukur) : '-' }}</td>
                                    <td>
                                        @if ($p->naik_berat_badan === null)
                                            -
                                        @elseif ($p->naik_berat_badan)
                                            <span class="nilai-ya" title="Naik"><i class="bi bi-arrow-up-circle-fill"
                                                    aria-hidden="true"></i> N</span>
                                        @else
                                            <span class="text-danger" title="Tidak naik"><i class="bi bi-arrow-down-circle"
                                                    aria-hidden="true"></i> T</span>
                                        @endif
                                    </td>
                                    <td>{{ $p->petugasPengukur?->nama }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('stunting.pengukuran.destroy', [$anak, $p]) }}"
                                            data-konfirmasi="Data pengukuran ini akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi."
                                            data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus"
                                            data-konfirmasi-judul="Hapus pengukuran?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                                aria-label="Hapus pengukuran {{ optional($p->tanggal_pengukuran)->format('d M Y') }}">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="data-kosong">
                                        <span class="ikon"><i class="bi bi-rulers" aria-hidden="true"></i></span>
                                        <p class="fw-semibold mb-1">Belum ada data pengukuran.</p>
                                        <p class="text-muted small mb-0">Tambahkan pengukuran pertama melalui form di bawah.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="sec-title"><i class="bi bi-plus-circle" aria-hidden="true"></i> Tambah Pengukuran</div>
                <form method="POST" action="{{ route('stunting.pengukuran.store', $anak) }}" class="row g-3 align-items-end"
                    id="formPengukuran">
                    @csrf
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurTanggal">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pengukuran" id="ukurTanggal" class="form-control"
                            max="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurBerat">Berat Badan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" step="0.01" name="berat_badan" id="ukurBerat"
                                class="form-control" required>
                            <span class="input-group-text">kg</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurTinggi">Panjang/Tinggi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" step="0.01" name="panjang_tinggi_badan" id="ukurTinggi"
                                class="form-control" required>
                            <span class="input-group-text">cm</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurKepala">Lingkar Kepala</label>
                        <div class="input-group">
                            <input type="number" min="0" step="0.01" name="lingkar_kepala" id="ukurKepala"
                                class="form-control">
                            <span class="input-group-text">cm</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurCara">Cara Ukur</label>
                        <select name="cara_ukur" id="ukurCara" class="form-select">
                            <option value="">Pilih</option>
                            <option value="terlentang">Terlentang</option>
                            <option value="berdiri">Berdiri</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="ukurBbU">Status BB/U</label>
                        <select name="status_bb_u" id="ukurBbU" class="form-select">
                            <option value="">Pilih</option>
                            @foreach (config('referensi.status_bb_u') as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <p class="text-muted small mb-0"><i class="bi bi-calculator text-primary" aria-hidden="true"></i>
                            Kategori stunting (TB/U) dan status gizi (BB/TB) dihitung otomatis dari umur, jenis kelamin,
                            berat, dan tinggi badan (standar WHO).</p>
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save" aria-hidden="true"></i>
                            Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ========== DOKUMENTASI ========== --}}
        <div class="tab-pane fade" id="tab-dokumentasi" role="tabpanel">
            <div class="panel">
                <div class="row g-3 mb-4">
                    @forelse ($anak->dokumen as $dok)
                        <div class="col-6 col-md-4 col-xl-3">
                            <div class="doc-thumb h-100">
                                <a href="{{ Storage::url($dok->path_file) }}" target="_blank" rel="noopener">
                                    <img src="{{ Storage::url($dok->path_file) }}" alt="{{ $dok->nama_file }}">
                                </a>
                                <div class="d-flex align-items-start gap-2 p-2">
                                    <div class="flex-grow-1 min-w-0">
                                        <p class="small fw-semibold mb-0 text-truncate">
                                            {{ str($dok->jenis_dokumentasi)->replace('_', ' ')->title() }}</p>
                                        <p class="text-muted small mb-0 text-truncate">{{ $dok->pengunggah?->nama }} ·
                                            {{ $dok->tanggal_upload?->format('d M Y') }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('stunting.dokumen.destroy', [$anak, $dok]) }}"
                                        data-konfirmasi="Dokumentasi ini akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi."
                                        data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus"
                                        data-konfirmasi-judul="Hapus dokumentasi?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                            aria-label="Hapus {{ $dok->nama_file }}">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 data-kosong py-4">
                            <span class="ikon"><i class="bi bi-images" aria-hidden="true"></i></span>
                            <p class="fw-semibold mb-0">Belum ada dokumentasi.</p>
                        </div>
                    @endforelse
                </div>

                <p class="sub-title">Unggah Dokumentasi</p>
                <form method="POST" action="{{ route('stunting.dokumen.store', $anak) }}" enctype="multipart/form-data"
                    class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="dokFile">Foto</label>
                        <input type="file" name="file" id="dokFile" accept="image/*" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="dokJenis">Jenis Dokumentasi</label>
                        <select name="jenis_dokumentasi" id="dokJenis" class="form-select" required>
                            <option value="foto_anak">Foto Anak</option>
                            <option value="foto_pengukuran">Foto Pengukuran</option>
                            <option value="foto_dokumen_pendukung">Foto Dokumen Pendukung</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="dokKeterangan">Keterangan</label>
                        <input type="text" name="keterangan" id="dokKeterangan" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload"
                                aria-hidden="true"></i> Unggah</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ========== RIWAYAT VERIFIKASI ========== --}}
        <div class="tab-pane fade" id="tab-verifikasi" role="tabpanel">
            <div class="panel">
                @if ($anak->riwayatVerifikasi->isEmpty())
                    <div class="data-kosong py-4">
                        <span class="ikon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                        <p class="fw-semibold mb-0">Belum ada riwayat verifikasi.</p>
                    </div>
                @else
                    <ol class="linimasa">
                        @foreach ($anak->riwayatVerifikasi->sortByDesc('tanggal_verifikasi') as $v)
                            @php($warnaStatus = $statusBadgeMap[$v->status] ?? 'secondary')
                            <li style="--titik: var(--bs-{{ $warnaStatus }})">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge text-bg-{{ $warnaStatus }}">{{ $statusLabelMap[$v->status] ?? $v->status }}</span>
                                    <span class="fw-semibold">{{ $v->verifikator?->nama }}</span>
                                    <span class="text-muted small">{{ $v->tanggal_verifikasi?->format('d M Y H:i') }}</span>
                                </div>
                                @if ($v->catatan)
                                    <p class="mb-0 mt-1 small">{{ $v->catatan }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    @if ($adaGrafik)
        <script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>
    @endif
    <script>
        (function() {
            const tombolTab = Array.from(document.querySelectorAll('#tabDetailAnak [data-bs-toggle="tab"]'));
            const kunciTab = 'tab-anak-{{ $anak->id }}';

            // ===== Grafik dibuat saat tab Pertumbuhan pertama kali tampil, agar ukurannya benar =====
            let grafikSiap = false;

            function gambarGrafik() {
                if (grafikSiap || typeof Chart === 'undefined' || !document.getElementById('grafikTbU')) {
                    return;
                }
                grafikSiap = true;
                const kurva = @json($kurvaWho);
                const titik = @json($titikPertumbuhan);
                const warna = ['#ef4444', '#f97316', '#22c55e', '#f97316'];
                const nama = ['−3 SD', '−2 SD', 'Median', '+2 SD'];

                function gambar(id, kunci, kolom, sumbuY) {
                    const datasets = [0, 1, 2, 3].map((i) => ({
                        label: nama[i],
                        data: kurva[kunci].map((v, bulan) => ({ x: bulan, y: v[i] })),
                        borderColor: warna[i],
                        borderDash: [5, 4],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false,
                    }));
                    datasets.push({
                        label: 'Anak',
                        data: titik.map((t) => ({ x: t.bulan, y: t[kolom] })),
                        borderColor: '#2563eb',
                        backgroundColor: '#2563eb',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        tension: 0.2,
                    });
                    new Chart(document.getElementById(id), {
                        type: 'line',
                        data: { datasets },
                        options: {
                            responsive: true,
                            parsing: false,
                            scales: {
                                x: { type: 'linear', min: 0, max: 60, title: { display: true, text: 'Umur (bulan)' } },
                                y: { title: { display: true, text: sumbuY } },
                            },
                            plugins: { legend: { position: 'bottom' } },
                        },
                    });
                }

                gambar('grafikTbU', 'tbu', 'tb', 'Tinggi/panjang badan (cm)');
                gambar('grafikBbU', 'bbu', 'bb', 'Berat badan (kg)');
            }

            tombolTab.forEach((btn) => btn.addEventListener('shown.bs.tab', function() {
                if (btn.dataset.bsTarget === '#tab-pertumbuhan') {
                    gambarGrafik();
                }
                try {
                    sessionStorage.setItem(kunciTab, btn.dataset.bsTarget);
                } catch (e) {}
            }));

            function bukaTab(target) {
                const btn = tombolTab.find((b) => b.dataset.bsTarget === target);
                if (btn) {
                    bootstrap.Tab.getOrCreateInstance(btn).show();
                }
            }

            document.querySelectorAll('[data-buka-tab]').forEach((el) => el.addEventListener('click', function() {
                bukaTab(el.dataset.bukaTab);
                document.getElementById('tabDetailAnak').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }));

            // Kembali ke tab terakhir setelah menyimpan pengukuran/dokumentasi (halaman dimuat ulang).
            let tabTersimpan = null;
            try {
                tabTersimpan = sessionStorage.getItem(kunciTab);
            } catch (e) {}
            if (tabTersimpan && tabTersimpan !== '#tab-profil') {
                bukaTab(tabTersimpan);
            }
        })();
    </script>
@endpush
