@extends('layouts.app')

@section('title', 'Impor Data')

@php
    $badge = ['pratinjau' => 'secondary', 'antri' => 'info', 'diproses' => 'info', 'selesai' => 'success', 'gagal' => 'danger'];
@endphp

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-file-earmark-arrow-up',
        'eyebrow' => 'Administrasi',
        'title' => 'Impor Data dari Excel',
        'description' => 'Unggah data DTSEN (keluarga) atau ePPGBM (anak). Setiap baris divalidasi lebih dulu; hanya baris valid yang disimpan.',
    ])

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <section class="panel p-3 mb-3">
        <form method="POST" action="{{ route('impor.store') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small" for="tipe">Jenis data</label>
                <select class="form-select" id="tipe" name="tipe" required>
                    <option value="dtsen">DTSEN (Keluarga)</option>
                    <option value="eppgbm">ePPGBM (Anak/Stunting)</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small" for="berkas">Berkas (.xlsx, .xls, .csv, maks. 20 MB)</label>
                <input type="file" class="form-control" id="berkas" name="berkas" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Unggah &amp; Periksa</button>
            </div>
        </form>
        <p class="small text-muted mt-3 mb-0">
            Baris pertama berisi judul kolom. Unduh template:
            <a href="{{ route('impor.template', 'dtsen') }}">DTSEN</a> ·
            <a href="{{ route('impor.template', 'eppgbm') }}">ePPGBM</a>.
            Kecamatan dan desa/kelurahan diisi dengan nama persis seperti di Master Wilayah. Untuk file puluhan ribu baris, gunakan format CSV agar lebih cepat.
        </p>
    </section>

    <section class="panel">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Berkas</th><th>Jenis</th><th>Status</th><th class="text-end">Baris</th><th class="text-end">Valid</th><th class="text-end">Galat</th><th class="text-end">Tersimpan</th><th>Oleh</th><th></th></tr></thead>
                <tbody>
                    @forelse ($riwayat as $b)
                        <tr>
                            <td>{{ $b->nama_file }}<div class="text-muted small">{{ $b->created_at->format('d M Y H:i') }}</div></td>
                            <td>{{ $b->labelTipe() }}</td>
                            <td><span class="badge text-bg-{{ $badge[$b->status] ?? 'secondary' }}">{{ ucfirst($b->status) }}</span></td>
                            <td class="text-end">{{ number_format($b->total_baris) }}</td>
                            <td class="text-end">{{ number_format($b->baris_valid) }}</td>
                            <td class="text-end">{{ number_format($b->baris_galat) }}</td>
                            <td class="text-end">{{ number_format($b->baris_tersimpan) }}</td>
                            <td>{{ $b->user?->nama }}</td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('impor.show', $b) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $riwayat->links() }}</div>
    </section>

@endsection
