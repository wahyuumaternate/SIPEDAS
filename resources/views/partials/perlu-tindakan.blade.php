{{-- Pekerjaan yang menunggu user, tiap kartu dan barisnya langsung bisa diklik. --}}
<section class="todo mb-4" aria-labelledby="judulPerluTindakan">
    <div class="todo-head">
        <h2 class="h5 mb-0" id="judulPerluTindakan">Perlu Tindakan Anda</h2>
        @if ($perluTindakan['total'] > 0)
            <span class="todo-total">{{ number_format($perluTindakan['total'], 0, ',', '.') }} item</span>
        @endif
    </div>

    @if ($perluTindakan['total'] === 0)
        <div class="panel todo-empty">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <div>
                <p class="fw-semibold mb-0">Semua sudah beres</p>
                <p class="small text-muted mb-0">Tidak ada data yang menunggu tindakan Anda saat ini.</p>
            </div>
        </div>
    @else
        <div class="todo-grid">
            @foreach ($perluTindakan['antrian'] as $antrian)
                <article class="panel todo-card todo-primary">
                    <header>
                        <span class="todo-icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
                        <div>
                            <h3>Verifikasi {{ $antrian['modul'] }}</h3>
                            <p>Menunggu keputusan Anda</p>
                        </div>
                        <strong class="todo-count">{{ number_format($antrian['jumlah'], 0, ',', '.') }}</strong>
                    </header>
                    @if ($antrian['hari_tertua'] !== null)
                        <p class="todo-note"><i class="bi bi-clock" aria-hidden="true"></i>
                            {{ $antrian['hari_tertua'] === 0 ? 'Antrian tertua masuk hari ini' : 'Antrian tertua sudah '.$antrian['hari_tertua'].' hari' }}</p>
                    @endif
                    <a class="btn btn-primary btn-sm todo-cta" href="{{ $antrian['url'] }}">Mulai verifikasi <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </article>
            @endforeach

            @if ($perluTindakan['jumlah_perbaikan'] > 0)
                <article class="panel todo-card todo-danger">
                    <header>
                        <span class="todo-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
                        <div>
                            <h3>Perlu diperbaiki</h3>
                            <p>Dikembalikan verifikator</p>
                        </div>
                        <strong class="todo-count">{{ number_format($perluTindakan['jumlah_perbaikan'], 0, ',', '.') }}</strong>
                    </header>
                    <ul class="todo-list">
                        @foreach ($perluTindakan['perbaikan'] as $item)
                            <li><a href="{{ $item['url'] }}"><span class="todo-name">{{ $item['nama'] }}</span><span class="todo-meta">{{ $item['jenis'] }}</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>
                        @endforeach
                    </ul>
                    @if ($perluTindakan['jumlah_perbaikan'] > count($perluTindakan['perbaikan']))
                        <p class="todo-note">dan {{ $perluTindakan['jumlah_perbaikan'] - count($perluTindakan['perbaikan']) }} data lainnya</p>
                    @endif
                </article>
            @endif

            @if ($perluTindakan['jumlah_jatuh_tempo'] > 0)
                <article class="panel todo-card todo-warning">
                    <header>
                        <span class="todo-icon"><i class="bi bi-rulers" aria-hidden="true"></i></span>
                        <div>
                            <h3>Perlu diukur ulang</h3>
                            <p>Melewati jadwal pengukuran</p>
                        </div>
                        <strong class="todo-count">{{ number_format($perluTindakan['jumlah_jatuh_tempo'], 0, ',', '.') }}</strong>
                    </header>
                    <ul class="todo-list">
                        @foreach ($perluTindakan['jatuh_tempo'] as $item)
                            <li><a href="{{ $item['url'] }}"><span class="todo-name">{{ $item['nama'] }}</span><span class="todo-meta">{{ $item['hari'] === null ? 'belum pernah' : $item['hari'].' hari lalu' }}</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>
                        @endforeach
                    </ul>
                    @if ($perluTindakan['jumlah_jatuh_tempo'] > count($perluTindakan['jatuh_tempo']))
                        <p class="todo-note">dan {{ $perluTindakan['jumlah_jatuh_tempo'] - count($perluTindakan['jatuh_tempo']) }} anak lainnya</p>
                    @endif
                </article>
            @endif

            @if ($perluTindakan['draft'] !== [])
                <article class="panel todo-card todo-neutral">
                    <header>
                        <span class="todo-icon"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                        <div>
                            <h3>Draft belum selesai</h3>
                            <p>Klik untuk melanjutkan</p>
                        </div>
                        <strong class="todo-count">{{ count($perluTindakan['draft']) }}</strong>
                    </header>
                    <ul class="todo-list">
                        @foreach (array_slice($perluTindakan['draft'], 0, 5) as $draft)
                            <li><a href="{{ $draft['url'] }}"><span class="todo-name">{{ $draft['label'] }}</span><span class="todo-meta">{{ $draft['disimpan_pada']->diffForHumans() }}</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>
                        @endforeach
                    </ul>
                </article>
            @endif
        </div>
    @endif
</section>
