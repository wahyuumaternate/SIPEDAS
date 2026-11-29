@extends('layouts.app')

@section('title', 'Master Wilayah')

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-geo-alt',
        'eyebrow' => 'Master Data',
        'title' => 'Wilayah',
        'description' => 'Kelola data kecamatan. Desa/kelurahan dikelola di dalam detail masing-masing kecamatan.',
    ])

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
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

    <section class="panel mb-3">
        <div class="d-flex justify-content-between align-items-center p-3 pb-0">
            <h2 class="h5 mb-0">Kecamatan</h2>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKecamatan">
                <i class="bi bi-plus-lg"></i> Tambah Kecamatan
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Desa/Kelurahan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kecamatans as $kecamatan)
                        <tr>
                            <td>{{ $kecamatan->kode }}</td>
                            <td><a href="{{ route('master.wilayah.kecamatan.show', $kecamatan) }}" class="fw-semibold">{{ $kecamatan->nama }}</a></td>
                            <td>{{ $kecamatan->desa_kelurahans_count }}</td>
                            <td>
                                <span class="badge text-bg-{{ $kecamatan->is_active ? 'success' : 'secondary' }}">
                                    {{ $kecamatan->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('master.wilayah.kecamatan.show', $kecamatan) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-diagram-3"></i> Desa/Kelurahan
                                </a>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalEditKecamatan-{{ $kecamatan->id }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('master.wilayah.kecamatan.destroy', $kecamatan) }}"
                                    class="d-inline" data-konfirmasi="Kecamatan ini akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi." data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-judul="Hapus kecamatan?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kecamatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @foreach ($kecamatans as $kecamatan)
        <div class="modal fade" id="modalEditKecamatan-{{ $kecamatan->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('master.wilayah.kecamatan.update', $kecamatan) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    @php $iniForm = 'modalEditKecamatan-'.$kecamatan->id; @endphp
                    <input type="hidden" name="_form" value="{{ $iniForm }}">
                    <div class="modal-header">
                        <h5 class="modal-title">Ubah Kecamatan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Kode</label>
                            <input type="text" name="kode" class="form-control @error('kode') is-invalid @enderror"
                                value="{{ old('_form') === $iniForm ? old('kode') : $kecamatan->kode }}" required>
                            @error('kode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                                value="{{ old('_form') === $iniForm ? old('nama') : $kecamatan->nama }}" required>
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input"
                                id="editKecamatanAktif-{{ $kecamatan->id }}" @checked($kecamatan->is_active)>
                            <label class="form-check-label" for="editKecamatanAktif-{{ $kecamatan->id }}">Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Modal tambah kecamatan --}}
    <div class="modal fade" id="modalTambahKecamatan" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('master.wilayah.kecamatan.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_form" value="modalTambahKecamatan">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kecamatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode</label>
                        <input type="text" name="kode" class="form-control @error('kode') is-invalid @enderror"
                            value="{{ old('_form') === 'modalTambahKecamatan' ? old('kode') : '' }}" required>
                        @error('kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                            value="{{ old('_form') === 'modalTambahKecamatan' ? old('nama') : '' }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @if ($errors->any() && old('_form'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById(@json(old('_form')));
                if (el) {
                    new bootstrap.Modal(el).show();
                }
            });
        </script>
    @endif

@endsection
