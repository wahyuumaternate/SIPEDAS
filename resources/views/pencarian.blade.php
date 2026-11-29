@extends('layouts.app')

@section('title', 'Pencarian')

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-search',
        'eyebrow' => 'Pencarian',
        'title' => 'Hasil pencarian',
        'description' => $kata !== '' ? 'Kata kunci: '.$kata : 'Masukkan minimal 3 karakter NIK, No. KK, atau nama.',
    ])

    <section class="panel mb-3">
        <div class="p-3 pb-0"><h2 class="h5 mb-0">Keluarga (Kemiskinan) <span class="badge text-bg-secondary">{{ $keluargas->count() }}</span></h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kepala Keluarga</th><th>No. KK</th><th>Wilayah</th><th></th></tr></thead>
                <tbody>
                    @forelse ($keluargas as $k)
                        <tr>
                            <td>{{ $k->nama_kepala_keluarga }}</td>
                            <td>{{ $k->nomor_kk }}</td>
                            <td>{{ $k->desaKelurahan?->nama }}, {{ $k->kecamatan?->nama }}</td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('kemiskinan.show', $k) }}">Buka</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada hasil.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="p-3 pb-0"><h2 class="h5 mb-0">Anak (Stunting) <span class="badge text-bg-secondary">{{ $anaks->count() }}</span></h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Nama Anak</th><th>NIK / No. KK</th><th>Wilayah</th><th></th></tr></thead>
                <tbody>
                    @forelse ($anaks as $a)
                        <tr>
                            <td>{{ $a->nama_anak }}</td>
                            <td>{{ $a->nik_anak ?? '-' }}<div class="text-muted small">KK {{ $a->nomor_kk }}</div></td>
                            <td>{{ $a->desaKelurahan?->nama }}, {{ $a->kecamatan?->nama }}</td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('stunting.show', $a) }}">Buka</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada hasil.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@endsection
