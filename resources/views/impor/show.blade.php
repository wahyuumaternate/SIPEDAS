@extends('layouts.app')

@section('title', 'Detail Impor')

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-file-earmark-arrow-up',
        'eyebrow' => 'Impor Data',
        'title' => $berkas->nama_file,
        'description' => $berkas->labelTipe().' · diunggah '.$berkas->created_at->format('d M Y H:i').' oleh '.$berkas->user?->nama,
    ])

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($berkas->status === 'gagal')
        <div class="alert alert-danger">{{ $berkas->pesan ?? 'Impor gagal.' }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="panel p-3"><p class="text-muted small mb-1">Total baris</p><p class="h4 mb-0">{{ number_format($berkas->total_baris) }}</p></div></div>
        <div class="col-6 col-lg-3"><div class="panel p-3"><p class="text-muted small mb-1">Baris valid</p><p class="h4 mb-0 text-success">{{ number_format($berkas->baris_valid) }}</p></div></div>
        <div class="col-6 col-lg-3"><div class="panel p-3"><p class="text-muted small mb-1">Baris bermasalah</p><p class="h4 mb-0 text-danger">{{ number_format($berkas->baris_galat) }}</p></div></div>
        <div class="col-6 col-lg-3"><div class="panel p-3"><p class="text-muted small mb-1">Tersimpan</p><p class="h4 mb-0">{{ number_format($berkas->baris_tersimpan) }}</p></div></div>
    </div>

    <section class="panel p-3 mb-3">
        <p class="mb-2">Status: <strong>{{ ucfirst($berkas->status) }}</strong></p>
        <div class="d-flex flex-wrap gap-2">
            @if ($berkas->status === 'pratinjau' && $berkas->baris_valid > 0)
                <form method="POST" action="{{ route('impor.proses', $berkas) }}" data-konfirmasi="{{ $berkas->baris_valid }} baris valid akan disimpan. Baris bermasalah dilewati." data-konfirmasi-tipe="sukses" data-konfirmasi-tombol="Ya, simpan" data-konfirmasi-judul="Simpan hasil impor?">
                    @csrf
                    <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Simpan {{ number_format($berkas->baris_valid) }} baris valid</button>
                </form>
            @endif
            @if ($berkas->path_galat)
                <a class="btn btn-outline-danger" href="{{ route('impor.galat', $berkas) }}"><i class="bi bi-download"></i> Unduh baris bermasalah</a>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('impor.index') }}">Kembali</a>
        </div>
        @if (in_array($berkas->status, ['antri', 'diproses']))
            <p class="text-muted small mt-3 mb-0">Sedang diproses di latar belakang. Muat ulang halaman ini untuk melihat kemajuannya.</p>
        @endif
    </section>

    @if (! empty($berkas->contoh_galat))
        <section class="panel p-3">
            <h2 class="h6">Contoh baris bermasalah @if ($berkas->baris_galat > count($berkas->contoh_galat)) <span class="text-muted">(menampilkan {{ count($berkas->contoh_galat) }} pertama)</span>@endif</h2>
            <ul class="mb-0">
                @foreach ($berkas->contoh_galat as $g)
                    <li>Baris {{ $g['baris'] }}: {{ $g['pesan'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

@endsection
