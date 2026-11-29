@extends('layouts.app')

@section('title', 'Master Role')

@php
    $totalHakAkses = count(\App\Permission::all());
    $aksesRole = fn($role) => $role->slug === 'super-admin' ? \App\Permission::all() : $role->hak_akses ?? [];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/daftar-data.css') }}?v={{ filemtime(public_path('assets/css/daftar-data.css')) }}">
@endpush

@section('content')

    @section('page-actions')
        <a href="{{ route('master.role.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"
                aria-hidden="true"></i> Tambah Role</a>
    @endsection

    @include('partials.page-heading', [
        'icon' => 'bi-person-badge',
        'eyebrow' => 'Master Data',
        'title' => 'Role',
        'description' => 'Kelola role dan hak akses pengguna sistem.',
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

    <div class="ringkasan-strip mb-3">
        <div><span>Total Role</span><strong>{{ $roles->count() }}</strong></div>
        <div><span>Role Aktif</span><strong>{{ $roles->where('is_active', true)->count() }}</strong></div>
        <div><span>Pengguna Terdaftar</span><strong>{{ number_format($roles->sum('users_count'), 0, ',', '.') }}</strong>
        </div>
    </div>

    @if ($roles->isEmpty())
        <section class="panel data-kosong">
            <span class="ikon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
            <p class="fw-semibold mb-1">Belum ada data role.</p>
            <p class="text-muted small mb-3">Buat role untuk mengatur hak akses pengguna.</p>
            <a href="{{ route('master.role.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Role
            </a>
        </section>
    @else
        <div class="row g-3">
            @foreach ($roles as $role)
                @php
                    $akses = $aksesRole($role);
                    $jumlahAkses = count($akses);
                    $persenAkses = $totalHakAkses ? round(($jumlahAkses / $totalHakAkses) * 100) : 0;
                    $isSuperAdmin = $role->slug === 'super-admin';
                @endphp
                <div class="col-md-6 col-xl-4">
                    <article class="panel role-card h-100 {{ $role->is_active ? '' : 'role-nonaktif' }}">
                        <header class="d-flex align-items-start gap-3">
                            <span class="kk-avatar {{ $isSuperAdmin ? 'role-avatar-super' : '' }}" aria-hidden="true">
                                <i class="bi {{ $isSuperAdmin ? 'bi-shield-lock' : 'bi-person-badge' }}"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <h2 class="h6 fw-bold mb-1 text-truncate">{{ $role->nama }}</h2>
                                <code class="small">{{ $role->slug }}</code>
                            </div>
                            <span class="badge text-bg-{{ $role->is_active ? 'success' : 'secondary' }}">
                                {{ $role->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </header>

                        @if ($role->deskripsi)
                            <p class="text-muted small mt-3 mb-0">{{ $role->deskripsi }}</p>
                        @endif

                        <div class="role-stat mt-3">
                            <div>
                                <span>Hak Akses</span>
                                <strong>{{ $isSuperAdmin ? 'Semua' : $jumlahAkses . ' / ' . $totalHakAkses }}</strong>
                            </div>
                            <div>
                                <span>Pengguna</span>
                                <strong>{{ $role->users_count }} orang</strong>
                            </div>
                        </div>
                        <div class="progress mt-2" style="height:6px" role="progressbar"
                            aria-label="Cakupan hak akses {{ $role->nama }}" aria-valuenow="{{ $persenAkses }}"
                            aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $persenAkses }}%"></div>
                        </div>

                        <ul class="role-modul list-unstyled mt-3 mb-0">
                            @foreach ($permissionGroups as $grup => $daftarIzin)
                                @php
                                    $dimiliki = collect($daftarIzin)->filter(fn($izin) => in_array($izin->value, $akses, true));
                                    $tingkat = $dimiliki->isEmpty() ? 'kosong' : ($dimiliki->count() === count($daftarIzin) ? 'penuh' : 'sebagian');
                                @endphp
                                <li class="role-modul-{{ $tingkat }}"
                                    title="{{ $dimiliki->isEmpty() ? 'Tidak ada akses' : $dimiliki->map->label()->implode(', ') }}">
                                    <i class="bi {{ $tingkat === 'kosong' ? 'bi-dash-circle' : ($tingkat === 'penuh' ? 'bi-check-circle-fill' : 'bi-circle-half') }}"
                                        aria-hidden="true"></i>
                                    <span class="flex-grow-1">{{ $grup }}</span>
                                    <span class="small">{{ $dimiliki->count() }}/{{ count($daftarIzin) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <footer class="role-aksi">
                            <a href="{{ route('master.role.edit', $role) }}" class="btn btn-outline-primary btn-sm flex-fill">
                                <i class="bi bi-pencil" aria-hidden="true"></i> Ubah
                            </a>
                            @if (!$isSuperAdmin)
                                <form method="POST" action="{{ route('master.role.destroy', $role) }}" class="d-flex"
                                    data-konfirmasi="Role ini akan dihapus. Tindakan ini tidak dapat dibatalkan dari aplikasi."
                                    data-konfirmasi-tipe="bahaya" data-konfirmasi-tombol="Ya, hapus"
                                    data-konfirmasi-judul="Hapus role?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                        aria-label="Hapus role {{ $role->nama }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endif
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>
    @endif

@endsection
