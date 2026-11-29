@php
    /**
     * Grafik batang capaian per indikator (SVG murni) sebagai cadangan di PDF.
     * $indikator: koleksi indikator ber-sasaran dengan kunci label, total{jml,sasaran,persen}.
     */
    $lebar = 640;
    $barisTinggi = 24;
    $atas = 40;
    $kiri = 250;
    $panjangMaks = 330;
    $tinggi = $atas + $indikator->count() * $barisTinggi + 20;
    $warna = fn (float $p) => $p >= 80 ? '#22c55e' : ($p >= 50 ? '#f59e0b' : '#ef4444');
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $lebar }}" height="{{ $tinggi }}" viewBox="0 0 {{ $lebar }} {{ $tinggi }}" font-family="Helvetica, Arial, sans-serif">
    <rect x="0" y="0" width="{{ $lebar }}" height="{{ $tinggi }}" fill="#ffffff"/>
    <text x="{{ $kiri }}" y="22" font-size="11" fill="#555555">Capaian (%) &#8212; target 100%</text>
    @foreach ([0, 25, 50, 75, 100] as $skala)
        @php
            $x = $kiri + $panjangMaks * $skala / 100;
        @endphp
        <line x1="{{ $x }}" y1="{{ $atas - 6 }}" x2="{{ $x }}" y2="{{ $tinggi - 14 }}" stroke="#dddddd" stroke-width="1"/>
        <text x="{{ $x }}" y="{{ $tinggi - 3 }}" font-size="9" fill="#888888" text-anchor="middle">{{ $skala }}</text>
    @endforeach
    @foreach ($indikator as $i => $d)
        @php
            $persen = (float) $d['total']['persen'];
            $y = $atas + $i * $barisTinggi;
            $panjang = $panjangMaks * max(0, min($persen, 100)) / 100;
        @endphp
        <text x="{{ $kiri - 8 }}" y="{{ $y + 14 }}" font-size="9.5" fill="#333333" text-anchor="end">{{ \Illuminate\Support\Str::limit($d['label'], 44) }}</text>
        <rect x="{{ $kiri }}" y="{{ $y + 3 }}" width="{{ max($panjang, 1) }}" height="15" fill="{{ $warna($persen) }}"/>
        <text x="{{ $kiri + $panjang + 5 }}" y="{{ $y + 15 }}" font-size="9.5" fill="#333333">{{ number_format($persen, 1, ',', '.') }}% ({{ $d['total']['jml'] }}/{{ $d['total']['sasaran'] }})</text>
    @endforeach
</svg>
