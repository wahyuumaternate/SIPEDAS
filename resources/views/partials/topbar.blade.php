<nav class="navbar admin-navbar navbar-expand bg-white">
    <div class="container-fluid px-3 px-lg-4">
        <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="adminSidebar" aria-expanded="true"
            aria-label="Toggle sidebar">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <form method="GET" action="{{ route('pencarian') }}" class="topbar-search d-none d-md-flex ms-3" role="search">
            <input type="search" name="q" id="pencarianGlobal" class="form-control form-control-sm" style="min-width:280px"
                placeholder="Cari NIK / No. KK / nama  ( tekan / )" minlength="3" required aria-label="Pencarian cepat">
        </form>
        <script>
            document.addEventListener('keydown', function (e) {
                const aktif = document.activeElement;
                if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(aktif?.tagName) && !aktif?.isContentEditable) {
                    e.preventDefault();
                    document.getElementById('pencarianGlobal')?.focus();
                }
            });
        </script>

        <div class="navbar-actions ms-auto">
            <button class="icon-button theme-toggle" type="button" data-theme-toggle aria-label="Switch color theme"
                title="Switch color theme">
                <i class="bi bi-moon-stars" data-theme-icon aria-hidden="true"></i>
            </button>

            @php($notifikasiBelumDibaca = auth()->user()->unreadNotifications()->latest()->limit(8)->get())
            @php($jumlahBelumDibaca = auth()->user()->unreadNotifications()->count())
            <div class="dropdown">
                <button class="icon-button position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Notifikasi">
                    @if ($jumlahBelumDibaca > 0)
                        <span class="notification-dot"></span>
                    @endif
                    <i class="bi bi-bell" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end notification-menu">
                    <div class="dropdown-header fw-bold text-body d-flex justify-content-between align-items-center">
                        <span>Notifikasi @if ($jumlahBelumDibaca > 0)<span class="badge text-bg-danger">{{ $jumlahBelumDibaca }}</span>@endif</span>
                        @if ($jumlahBelumDibaca > 0)
                            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">@csrf
                                <button class="btn btn-link btn-sm p-0">Tandai dibaca</button>
                            </form>
                        @endif
                    </div>

                    @forelse ($notifikasiBelumDibaca as $notifikasi)
                        <a class="dropdown-item" href="{{ route('notifikasi.buka', $notifikasi->id) }}">
                            <span class="notification-title">{{ $notifikasi->data['judul'] ?? 'Notifikasi' }}</span>
                            @if (! empty($notifikasi->data['pesan']))
                                <span class="d-block small text-muted text-wrap">{{ \Illuminate\Support\Str::limit($notifikasi->data['pesan'], 90) }}</span>
                            @endif
                            <span class="notification-time">{{ $notifikasi->created_at->diffForHumans() }}</span>
                        </a>
                    @empty
                        <span class="dropdown-item-text text-muted small">Tidak ada notifikasi baru.</span>
                    @endforelse
                </div>
            </div>

            <div class="dropdown">
                <button class="profile-button dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <img class="avatar-img avatar-sm"
                        src="{{ auth()->user()->avatar_url ?? asset('assets/images/avatar/avatar.jpg') }}"
                        alt="{{ auth()->user()->nama }}">
                    <span class="profile-name d-none d-sm-inline">{{ auth()->user()->nama }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ url('/profile') }}">Profile</a></li>

                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <form method="POST" action="{{ url('/logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">Sign out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
