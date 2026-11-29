@extends('layouts.app')

@section('title', 'Master Wilayah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
@endpush

@section('page-actions')
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKecamatan">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kecamatan
    </button>
@endsection

@section('content')

    @include('partials.page-heading', [
        'icon' => 'bi-geo-alt',
        'eyebrow' => 'Master Data',
        'title' => 'Wilayah',
        'description' => 'Kelola data kecamatan. Desa/kelurahan dikelola di dalam detail masing-masing kecamatan.',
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
        <div><span>Kecamatan</span><strong>{{ $kecamatans->count() }}</strong>
            <small class="text-muted">{{ $kecamatans->where('is_active', true)->count() }} aktif</small></div>
        <div><span>Desa/Kelurahan</span><strong>{{ number_format($kecamatans->sum('desa_kelurahans_count'), 0, ',', '.') }}</strong></div>
        <div><span>Keluarga Terdata</span><strong>{{ number_format($kecamatans->sum('keluargas_count'), 0, ',', '.') }}</strong></div>
        <div><span>Anak Terdata</span><strong>{{ number_format($kecamatans->sum('anaks_count'), 0, ',', '.') }}</strong></div>
    </div>

    <section class="panel data-panel">
        <div class="data-panel-header">
            <div>
                <h2>Daftar Kecamatan</h2>
                <p class="text-muted small mb-0">Klik nama kecamatan untuk mengelola desa/kelurahannya.</p>
            </div>
            @if ($kecamatans->count() > 5)
                <div class="filter-search" style="width: min(260px, 100%)">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" class="form-control form-control-sm" id="cariKecamatan"
                        placeholder="Cari kode atau nama…" aria-label="Cari kecamatan">
                </div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="tabelKecamatan">
                <thead>
                    <tr>
                        <th>Kecamatan</th>
                        <th>Desa/Kelurahan</th>
                        <th class="d-none d-md-table-cell">Data Terdata</th>
                        <th class="d-none d-lg-table-cell">Petugas</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kecamatans as $kecamatan)
                        <tr data-cari="{{ Str::lower($kecamatan->kode . ' ' . $kecamatan->nama) }}"
                            class="{{ $kecamatan->is_active ? '' : 'text-muted' }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="kk-avatar" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
                                    <div class="min-w-0">
                                        <a href="{{ route('master.wilayah.kecamatan.show', $kecamatan) }}"
                                            class="fw-semibold text-body d-block">{{ $kecamatan->nama }}</a>
                                        <span class="angka-id text-muted">Kode {{ $kecamatan->kode }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft">{{ $kecamatan->desa_kelurahans_count }} desa/kel.</span></td>
                            <td class="d-none d-md-table-cell small">
                                <span class="d-block"><i class="bi bi-house-heart text-muted me-1"
                                        aria-hidden="true"></i>{{ number_format($kecamatan->keluargas_count, 0, ',', '.') }}
                                    keluarga</span>
                                <span class="d-block"><i class="bi bi-heart-pulse text-muted me-1"
                                        aria-hidden="true"></i>{{ number_format($kecamatan->anaks_count, 0, ',', '.') }}
                                    anak</span>
                            </td>
                            <td class="d-none d-lg-table-cell">{{ $kecamatan->users_count }} orang</td>
                            <td>
                                <span class="badge text-bg-{{ $kecamatan->is_active ? 'success' : 'secondary' }}">
                                    {{ $kecamatan->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('master.wilayah.kecamatan.show', $kecamatan) }}"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-diagram-3" aria-hidden="true"></i><span class="d-none d-xl-inline ms-1">Desa/Kelurahan</span>
                                </a>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalEditKecamatan-{{ $kecamatan->id }}"
                                    aria-label="Ubah kecamatan {{ $kecamatan->nama }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </button>
                                <form method="POST" action="{{ route('master.wilayah.kecamatan.destroy', $kecamatan) }}"
                                    class="d-inline"
                                    data-konfirmasi="Kecamatan ini akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi."
                                    data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus"
                                    data-konfirmasi-judul="Hapus kecamatan?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                        aria-label="Hapus kecamatan {{ $kecamatan->nama }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="data-kosong">
                                <span class="ikon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                                <p class="fw-semibold mb-1">Belum ada data kecamatan.</p>
                                <p class="text-muted small mb-3">Tambahkan kecamatan agar dapat dipakai pada pendataan.</p>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalTambahKecamatan">
                                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kecamatan
                                </button>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="kecamatanTidakDitemukan" class="d-none">
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada kecamatan yang cocok.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @foreach ($kecamatans as $kecamatan)
        <div class="modal fade" id="modalEditKecamatan-{{ $kecamatan->id }}" tabindex="-1"
            aria-labelledby="judulEditKecamatan-{{ $kecamatan->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('master.wilayah.kecamatan.update', $kecamatan) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    @php $iniForm = 'modalEditKecamatan-'.$kecamatan->id; @endphp
                    <input type="hidden" name="_form" value="{{ $iniForm }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="judulEditKecamatan-{{ $kecamatan->id }}">
                            <i class="bi bi-pencil-square text-primary me-1" aria-hidden="true"></i> Ubah Kecamatan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label class="form-label" for="editKecamatanKode-{{ $kecamatan->id }}">Kode</label>
                                <input type="text" name="kode" id="editKecamatanKode-{{ $kecamatan->id }}"
                                    class="form-control @error('kode') is-invalid @enderror"
                                    value="{{ old('_form') === $iniForm ? old('kode') : $kecamatan->kode }}" required>
                                @error('kode')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-sm-8">
                                <label class="form-label" for="editKecamatanNama-{{ $kecamatan->id }}">Nama</label>
                                <input type="text" name="nama" id="editKecamatanNama-{{ $kecamatan->id }}"
                                    class="form-control @error('nama') is-invalid @enderror"
                                    value="{{ old('_form') === $iniForm ? old('nama') : $kecamatan->nama }}" required>
                                @error('nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input"
                                        role="switch" id="editKecamatanAktif-{{ $kecamatan->id }}" @checked($kecamatan->is_active)>
                                    <label class="form-check-label" for="editKecamatanAktif-{{ $kecamatan->id }}">Aktif
                                        <span class="d-block small text-muted">Kecamatan nonaktif tidak muncul di pilihan
                                            form pendataan.</span></label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i>
                            Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Modal tambah kecamatan --}}
    <div class="modal fade" id="modalTambahKecamatan" tabindex="-1" aria-labelledby="judulTambahKecamatan"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('master.wilayah.kecamatan.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_form" value="modalTambahKecamatan">
                <div class="modal-header">
                    <h5 class="modal-title" id="judulTambahKecamatan">
                        <i class="bi bi-plus-circle text-primary me-1" aria-hidden="true"></i> Tambah Kecamatan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="tambahKecamatanKode">Kode</label>
                            <input type="text" name="kode" id="tambahKecamatanKode"
                                class="form-control @error('kode') is-invalid @enderror"
                                value="{{ old('_form') === 'modalTambahKecamatan' ? old('kode') : '' }}" required>
                            @error('kode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label" for="tambahKecamatanNama">Nama</label>
                            <input type="text" name="nama" id="tambahKecamatanNama"
                                class="form-control @error('nama') is-invalid @enderror"
                                value="{{ old('_form') === 'modalTambahKecamatan' ? old('nama') : '' }}" required>
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i>
                        Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cari = document.getElementById('cariKecamatan');
            if (cari) {
                const baris = document.querySelectorAll('#tabelKecamatan tbody tr[data-cari]');
                const kosong = document.getElementById('kecamatanTidakDitemukan');
                cari.addEventListener('input', function() {
                    const kata = cari.value.trim().toLowerCase();
                    let tampil = 0;
                    baris.forEach(function(tr) {
                        const cocok = tr.dataset.cari.includes(kata);
                        tr.classList.toggle('d-none', !cocok);
                        tampil += cocok ? 1 : 0;
                    });
                    kosong.classList.toggle('d-none', tampil > 0);
                });
            }

            @if ($errors->any() && old('_form'))
                const modalGagal = document.getElementById(@json(old('_form')));
                if (modalGagal) {
                    new bootstrap.Modal(modalGagal).show();
                }
            @endif
        });
    </script>

@endsection
