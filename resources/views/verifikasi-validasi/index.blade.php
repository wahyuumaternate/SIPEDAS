@extends('layouts.app')

@section('title', 'Verifikasi')

@php
    $statusBadgeMap = [
        'dalam_verifikasi' => 'info',
    ];
    $statusLabelMap = [
        'dalam_verifikasi' => 'Dalam Verifikasi',
    ];
@endphp

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-patch-check',
        'eyebrow' => $tab === 'kemiskinan' ? 'Kemiskinan Ekstrem' : 'Stunting',
        'title' => 'Verifikasi Data '.($tab === 'kemiskinan' ? 'Kemiskinan Ekstrem' : 'Stunting'),
        'description' => 'Data yang menunggu atau sedang diverifikasi. Setujui satu per satu dari halaman detail, atau beberapa sekaligus dari daftar ini.',
    ])

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <section class="panel mb-3">
        <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end p-3">
            <div class="col-6 col-md-4">
                <label class="form-label small" for="status_data">Status</label>
                <select class="form-select form-select-sm" id="status_data" name="status_data">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabelMap as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status_data'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small" for="kecamatan_id">Kecamatan</label>
                <select class="form-select form-select-sm" id="kecamatan_id" name="kecamatan_id">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </section>

    @if ($tab === 'kemiskinan')
        <section class="panel mb-3">
            <div class="p-3 pb-0 d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Kemiskinan Ekstrem</h2>
            </div>
            <form method="POST" action="{{ route('verifikasi-validasi.massal') }}" data-massal>
                @csrf
                <input type="hidden" name="tipe" value="kemiskinan">
                <div class="px-3 pt-3">
                    <button type="submit" class="btn btn-success btn-sm" data-konfirmasi="{jumlah} data yang dipilih akan disetujui." data-konfirmasi-tipe="sukses" data-konfirmasi-tombol="Ya, setujui" data-konfirmasi-judul="Setujui data terpilih?" data-konfirmasi-pilihan="ids[]"><i class="bi bi-check2-all"></i> Setujui yang dipilih</button>
                </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:1%"><input type="checkbox" class="form-check-input" aria-label="Pilih semua" onclick="this.closest('form').querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = this.checked)"></th>
                            <th>Kepala Keluarga</th>
                            <th>Wilayah</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th>Tanggal Dikirim</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($antrianKemiskinan as $keluarga)
                            <tr>
                                <td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $keluarga->id }}" aria-label="Pilih data"></td>
                                <td>
                                    <p class="fw-semibold mb-0">{{ $keluarga->nama_kepala_keluarga }}</p>
                                    <p class="text-muted small mb-0">
                                        {{ $keluarga->kode_pendataan }}
                                    </p>
                                </td>
                                <td>{{ $keluarga->kecamatan?->nama }}, {{ $keluarga->desaKelurahan?->nama }}</td>
                                <td>{{ $keluarga->petugas?->nama }}</td>
                                <td><span class="badge text-bg-{{ $statusBadgeMap[$keluarga->status_data] ?? 'secondary' }}">{{ $statusLabelMap[$keluarga->status_data] ?? $keluarga->status_data }}</span></td>
                                <td>{{ optional($keluarga->tanggal_pendataan)->format('d M Y') }}</td>
                                <td class="text-end">
                                    <a class="btn btn-primary btn-sm" href="{{ route('kemiskinan.show', $keluarga) }}">Verifikasi</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data dalam antrian verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>
            <div class="p-3">{{ $antrianKemiskinan->links() }}</div>
        </section>
    @endif

    @if ($tab === 'stunting')
        <section class="panel">
            <div class="p-3 pb-0 d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Stunting</h2>
            </div>
            <form method="POST" action="{{ route('verifikasi-validasi.massal') }}" data-massal>
                @csrf
                <input type="hidden" name="tipe" value="stunting">
                <div class="px-3 pt-3">
                    <button type="submit" class="btn btn-success btn-sm" data-konfirmasi="{jumlah} data yang dipilih akan disetujui." data-konfirmasi-tipe="sukses" data-konfirmasi-tombol="Ya, setujui" data-konfirmasi-judul="Setujui data terpilih?" data-konfirmasi-pilihan="ids[]"><i class="bi bi-check2-all"></i> Setujui yang dipilih</button>
                </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:1%"><input type="checkbox" class="form-check-input" aria-label="Pilih semua" onclick="this.closest('form').querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = this.checked)"></th>
                            <th>Anak</th>
                            <th>Wilayah</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th>Tanggal Dikirim</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($antrianStunting as $anak)
                            <tr>
                                <td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $anak->id }}" aria-label="Pilih data"></td>
                                <td>
                                    <p class="fw-semibold mb-0">{{ $anak->nama_anak }}</p>
                                    <p class="text-muted small mb-0">
                                        {{ $anak->kode_pendataan }}
                                    </p>
                                </td>
                                <td>{{ $anak->kecamatan?->nama }}, {{ $anak->desaKelurahan?->nama }}</td>
                                <td>{{ $anak->petugas?->nama }}</td>
                                <td><span class="badge text-bg-{{ $statusBadgeMap[$anak->status_data] ?? 'secondary' }}">{{ $statusLabelMap[$anak->status_data] ?? $anak->status_data }}</span></td>
                                <td>{{ optional($anak->tanggal_pendataan)->format('d M Y') }}</td>
                                <td class="text-end">
                                    <a class="btn btn-primary btn-sm" href="{{ route('stunting.show', $anak) }}">Verifikasi</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data dalam antrian verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>
            <div class="p-3">{{ $antrianStunting->links() }}</div>
        </section>
    @endif

@endsection
