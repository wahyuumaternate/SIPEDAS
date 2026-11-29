<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\DraftFormulir;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\Pengukuran;
use App\Models\User;
use App\Permission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABEL = [
        'dalam_verifikasi' => 'Dalam Verifikasi',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'valid' => 'Valid',
        'tidak_valid' => 'Tidak Valid',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_COLOR = [
        'dalam_verifikasi' => '#f59e0b',
        'perlu_perbaikan' => '#f97316',
        'valid' => '#22c55e',
        'tidak_valid' => '#ef4444',
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $bisaLihatKemiskinan = $user->hasPermission(Permission::KemiskinanView);
        $bisaLihatStunting = $user->hasPermission(Permission::StuntingView);

        $filters = $request->only(['kecamatan_id', 'desa_kelurahan_id', 'status_data', 'dari', 'sampai']);

        return view('dashboard', [
            'bisaLihatKemiskinan' => $bisaLihatKemiskinan,
            'bisaLihatStunting' => $bisaLihatStunting,
            'filters' => $filters,
            'statusOptions' => self::STATUS_LABEL,
            'kecamatans' => Kecamatan::where('is_active', true)->orderBy('nama')->get(),
            'desaKelurahans' => DesaKelurahan::where('is_active', true)->orderBy('nama')->get(),
            'perluTindakan' => $this->perluTindakan($request),
            'kpiPimpinan' => $this->kpiPimpinan($user),
            ...($bisaLihatKemiskinan ? $this->dataKemiskinan($filters) : []),
            ...($bisaLihatStunting ? $this->dataStunting($filters) : []),
        ]);
    }

    /**
     * Ringkasan pekerjaan yang menunggu user: antrian verifikasi, perbaikan data, pengukuran ulang, dan draft.
     *
     * @return array{
     *     antrian: array<int, array{modul: string, jumlah: int, hari_tertua: int|null, url: string}>,
     *     perbaikan: array<int, array{jenis: string, nama: string, url: string}>,
     *     jumlah_perbaikan: int,
     *     jatuh_tempo: array<int, array{nama: string, url: string, hari: int|null}>,
     *     jumlah_jatuh_tempo: int,
     *     draft: array<int, array{label: string, url: string, disimpan_pada: Carbon}>,
     *     total: int
     * }
     */
    private function perluTindakan(Request $request): array
    {
        $user = $request->user();
        $antrian = [];
        $perbaikan = collect();
        $jumlahPerbaikan = 0;

        $modul = [
            ['Kemiskinan', Keluarga::class, 'nama_kepala_keluarga', Permission::KemiskinanView, Permission::KemiskinanVerify, 'kemiskinan'],
            ['Stunting', Anak::class, 'nama_anak', Permission::StuntingView, Permission::StuntingVerify, 'stunting'],
        ];

        foreach ($modul as [$label, $model, $kolomNama, $izinLihat, $izinVerifikasi, $rute]) {
            if ($user->hasPermission($izinVerifikasi)) {
                $menunggu = $model::where('status_data', 'dalam_verifikasi');
                $jumlah = $menunggu->count();

                if ($jumlah > 0) {
                    $tertua = $menunggu->min('tanggal_pendataan');
                    $antrian[] = [
                        'modul' => $label,
                        'jumlah' => $jumlah,
                        'hari_tertua' => $tertua ? (int) Carbon::parse($tertua)->diffInDays(now()) : null,
                        'url' => route("{$rute}.verifikasi.index"),
                    ];
                }
            }

            if ($user->hasPermission($izinLihat)) {
                $milik = $model::where('petugas_id', $user->id)->where('status_data', 'perlu_perbaikan');
                $jumlahPerbaikan += $milik->count();
                $perbaikan = $perbaikan->concat($milik->latest('updated_at')->limit(5)->get()
                    ->map(fn (Keluarga|Anak $data) => ['jenis' => $label, 'nama' => $data->{$kolomNama}, 'url' => route("{$rute}.show", $data)]));
            }
        }

        $jatuhTempo = $this->anakPerluDiukur($user);
        $draft = $this->draftBelumSelesai($user);

        return [
            'antrian' => $antrian,
            'perbaikan' => $perbaikan->take(5)->all(),
            'jumlah_perbaikan' => $jumlahPerbaikan,
            'jatuh_tempo' => $jatuhTempo->take(5)->all(),
            'jumlah_jatuh_tempo' => $jatuhTempo->count(),
            'draft' => $draft,
            'total' => array_sum(array_column($antrian, 'jumlah')) + $jumlahPerbaikan + $jatuhTempo->count() + count($draft),
        ];
    }

    /**
     * Draft formulir milik user beserta tautan untuk langsung melanjutkannya. Draft ubah data
     * yang datanya sudah tidak ada, atau yang hak aksesnya sudah dicabut, dilewati.
     *
     * @return array<int, array{label: string, url: string, disimpan_pada: Carbon}>
     */
    private function draftBelumSelesai(User $user): array
    {
        return DraftFormulir::where('user_id', $user->id)->latest('disimpan_pada')->get()
            ->map(function (DraftFormulir $draft) use ($user) {
                [$modul, $aksi, $id] = explode('.', $draft->kunci) + [2 => null];

                if (! $user->hasPermission("{$modul}.{$aksi}")) {
                    return null;
                }

                $label = $modul === 'kemiskinan' ? 'Kemiskinan' : 'Stunting';

                if ($aksi === 'create') {
                    return ['label' => "Pendataan baru {$label}", 'url' => route("{$modul}.create", ['lanjutkan' => 1]), 'disimpan_pada' => $draft->disimpan_pada];
                }

                $data = $modul === 'kemiskinan' ? Keluarga::find($id) : Anak::find($id);

                return $data === null ? null : [
                    'label' => "Ubah data {$label}: ".($modul === 'kemiskinan' ? $data->nama_kepala_keluarga : $data->nama_anak),
                    'url' => route("{$modul}.edit", [$data, 'lanjutkan' => 1]),
                    'disimpan_pada' => $draft->disimpan_pada,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Ringkasan eksekutif untuk pimpinan (user yang bisa melihat kedua modul, mengekspor, dan tidak menginput data).
     *
     * @return array{kpi: array<string, mixed>, tren: array<int, array{bulan: string, keluarga: int, anak: int}>, desaTertinggi: Collection<int, object>}|null
     */
    private function kpiPimpinan(User $user): ?array
    {
        $pimpinan = $user->hasPermission(Permission::KemiskinanView) && $user->hasPermission(Permission::StuntingView)
            && $user->hasPermission(Permission::Export)
            && ! $user->hasPermission(Permission::KemiskinanCreate) && ! $user->hasPermission(Permission::StuntingCreate);

        if (! $pimpinan) {
            return null;
        }

        $anakDiukur = fn () => Anak::query()
            ->join('pengukurans as p', 'p.anak_id', '=', 'anaks.id')
            ->whereRaw('p.id = (select max(id) from pengukurans where anak_id = anaks.id)')
            ->where(fn (Builder $q) => $q->where('anaks.status_pemantauan', 'aktif')->orWhere('anaks.alasan_nonaktif', 'sudah_tidak_stunting'));

        $diukur = $anakDiukur()->count();
        $stunting = $anakDiukur()->where('p.hasil_kategori', 'like', 'stunting%')->count();
        $terpantau = $anakDiukur()->where('p.tanggal_pengukuran', '>=', today()->subDays(90))->count();

        $kkAktif = Keluarga::where('status_dtsen', 'aktif')->count();
        $kkDesil12 = Keluarga::where('status_dtsen', 'aktif')->whereIn('desil', [1, 2])->count();

        $totalData = Keluarga::count() + Anak::count();
        $dataValid = Keluarga::where('status_data', 'valid')->count() + Anak::where('status_data', 'valid')->count();
        $persen = fn (int $bagian, int $total): float => $total > 0 ? round($bagian / $total * 100, 1) : 0.0;

        $tren = collect(range(5, 0))->map(function (int $mundur) {
            $awal = now()->subMonths($mundur)->startOfMonth();
            $akhir = $awal->copy()->endOfMonth();

            return [
                'bulan' => $awal->translatedFormat('M Y'),
                'keluarga' => Keluarga::whereBetween('tanggal_input', [$awal, $akhir])->count(),
                'anak' => Anak::whereBetween('tanggal_input', [$awal, $akhir])->count(),
            ];
        })->all();

        $desaTertinggi = $anakDiukur()
            ->join('desa_kelurahans as d', 'd.id', '=', 'anaks.desa_kelurahan_id')
            ->selectRaw("d.nama as nama, count(*) as diukur, sum(case when p.hasil_kategori like 'stunting%' then 1 else 0 end) as kasus")
            ->groupBy('d.id', 'd.nama')
            ->get()
            ->map(fn ($r) => (object) ['nama' => $r->nama, 'diukur' => (int) $r->diukur, 'kasus' => (int) $r->kasus, 'persen' => $persen((int) $r->kasus, (int) $r->diukur)])
            ->filter(fn ($r) => $r->kasus > 0)
            ->sortByDesc('persen')
            ->take(5)
            ->values();

        return [
            'kpi' => [
                'prevalensi' => ['nilai' => $persen($stunting, $diukur), 'catatan' => "{$stunting} dari {$diukur} anak diukur"],
                'desil12' => ['nilai' => $persen($kkDesil12, $kkAktif), 'catatan' => number_format($kkDesil12).' dari '.number_format($kkAktif).' KK aktif'],
                'valid' => ['nilai' => $persen($dataValid, $totalData), 'catatan' => number_format($dataValid).' dari '.number_format($totalData).' data'],
                'terpantau' => ['nilai' => $persen($terpantau, $diukur), 'catatan' => 'anak diukur ≤ 90 hari terakhir'],
            ],
            'tren' => $tren,
            'desaTertinggi' => $desaTertinggi,
        ];
    }

    /**
     * Anak aktif milik petugas yang pengukuran terakhirnya melewati batas: 30 hari untuk anak
     * stunting, 90 hari untuk lainnya. Anak yang belum pernah diukur ikut ditampilkan.
     *
     * @return Collection<int, array{nama: string, url: string, hari: int|null}>
     */
    private function anakPerluDiukur(User $user): Collection
    {
        if (! $user->hasPermission(Permission::StuntingEdit)) {
            return collect();
        }

        return Anak::query()
            ->where('petugas_id', $user->id)
            ->where('status_pemantauan', 'aktif')
            ->with('pengukuranTerbaru')
            ->get()
            ->map(function (Anak $anak) {
                $terakhir = $anak->pengukuranTerbaru;
                $hari = $terakhir ? (int) $terakhir->tanggal_pengukuran->diffInDays(today()) : null;
                $batas = str_starts_with((string) $terakhir?->hasil_kategori, 'stunting') ? 30 : 90;

                return $hari === null || $hari > $batas
                    ? ['nama' => $anak->nama_anak, 'url' => route('stunting.show', $anak), 'hari' => $hari]
                    : null;
            })
            ->filter()
            ->sortByDesc(fn (array $a) => $a['hari'] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function dataKemiskinan(array $filters): array
    {
        $base = fn () => $this->terapkanFilter(Keluarga::query(), $filters);

        $statusCounts = collect(self::STATUS_LABEL)->mapWithKeys(
            fn ($label, $status) => [$status => (clone $base())->where('status_data', $status)->count()]
        );

        $kemiskinanStats = [
            'total_keluarga' => $statusCounts->sum(),
            'total_anggota' => (int) (clone $base())->sum('jumlah_anggota_keluarga'),
            'sedang_diverifikasi' => $statusCounts['dalam_verifikasi'],
            'valid' => $statusCounts['valid'],
            'perlu_perbaikan' => $statusCounts['perlu_perbaikan'],
            'tidak_valid' => $statusCounts['tidak_valid'],
        ];

        $perKecamatan = (clone $base())
            ->join('kecamatans', 'kecamatans.id', '=', 'keluargas.kecamatan_id')
            ->selectRaw('kecamatans.nama as label, count(*) as jumlah')
            ->groupBy('kecamatans.id', 'kecamatans.nama')
            ->orderByDesc('jumlah')
            ->get();
        $maxJumlah = $perKecamatan->max('jumlah') ?: 1;

        $keluargaPerKecamatan = $perKecamatan->map(fn ($row) => [
            'label' => $row->label,
            'percent' => (int) round(($row->jumlah / $maxJumlah) * 100),
        ])->all();

        $statusPipelineKemiskinan = collect(self::STATUS_LABEL)->map(fn ($label, $status) => [
            'label' => $label,
            'count' => $statusCounts[$status],
            'color' => self::STATUS_COLOR[$status],
        ])->values()->all();

        $rekapProgram = (clone $base())
            ->join('kepesertaan_programs', 'kepesertaan_programs.keluarga_id', '=', 'keluargas.id')
            ->where('kepesertaan_programs.status_penerima', 'penerima')
            ->selectRaw('kepesertaan_programs.nama_program as label, count(*) as jumlah')
            ->groupBy('kepesertaan_programs.nama_program')
            ->orderByDesc('jumlah')
            ->limit(5)
            ->get();

        $keluargaTerbaru = (clone $base())
            ->with(['kecamatan', 'desaKelurahan', 'petugas'])
            ->latest('tanggal_input')
            ->take(5)
            ->get()
            ->map(fn (Keluarga $k) => [
                'id' => $k->id,
                'nama' => $k->nama_kepala_keluarga,
                'nik' => $k->nik_kepala_keluarga,
                'kecamatan' => $k->kecamatan?->nama,
                'kelurahan' => $k->desaKelurahan?->nama,
                'jumlah_anggota' => $k->jumlah_anggota_keluarga,
                'petugas' => $k->petugas?->nama,
                'status' => self::STATUS_LABEL[$k->status_data] ?? $k->status_data,
                'tanggal' => optional($k->tanggal_input)->format('Y-m-d'),
            ])
            ->all();

        return compact('kemiskinanStats', 'keluargaPerKecamatan', 'statusPipelineKemiskinan', 'rekapProgram', 'keluargaTerbaru');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function dataStunting(array $filters): array
    {
        $base = fn () => $this->terapkanFilter(Anak::query(), $filters);

        $statusCounts = collect(self::STATUS_LABEL)->mapWithKeys(
            fn ($label, $status) => [$status => (clone $base())->where('status_data', $status)->count()]
        );

        $stuntingStats = [
            'total_anak' => $statusCounts->sum(),
            'sudah_diukur' => (clone $base())->has('pengukurans')->count(),
            'belum_diukur' => (clone $base())->doesntHave('pengukurans')->count(),
            'sedang_diverifikasi' => $statusCounts['dalam_verifikasi'],
            'valid' => $statusCounts['valid'],
            'perlu_perbaikan' => $statusCounts['perlu_perbaikan'],
            'tidak_valid' => $statusCounts['tidak_valid'],
        ];

        $perKecamatan = (clone $base())
            ->join('kecamatans', 'kecamatans.id', '=', 'anaks.kecamatan_id')
            ->selectRaw('kecamatans.nama as label, count(*) as jumlah')
            ->groupBy('kecamatans.id', 'kecamatans.nama')
            ->orderByDesc('jumlah')
            ->get();
        $maxJumlah = $perKecamatan->max('jumlah') ?: 1;

        $anakPerKecamatan = $perKecamatan->map(fn ($row) => [
            'label' => $row->label,
            'percent' => (int) round(($row->jumlah / $maxJumlah) * 100),
        ])->all();

        $statusPipelineStunting = collect(self::STATUS_LABEL)->map(fn ($label, $status) => [
            'label' => $label,
            'count' => $statusCounts[$status],
            'color' => self::STATUS_COLOR[$status],
        ])->values()->all();

        $rekapJenisKelamin = (clone $base())
            ->selectRaw('jenis_kelamin as label, count(*) as jumlah')
            ->groupBy('jenis_kelamin')
            ->get();

        $anakIds = (clone $base())->pluck('id');
        $pengukuranTerbaruIds = Pengukuran::query()
            ->whereIn('anak_id', $anakIds)
            ->selectRaw('MAX(id) as id')
            ->groupBy('anak_id')
            ->pluck('id');

        $jumlahPerStatusGizi = Pengukuran::query()
            ->whereIn('id', $pengukuranTerbaruIds)
            ->whereNotNull('status_gizi')
            ->selectRaw('status_gizi, count(*) as jumlah')
            ->groupBy('status_gizi')
            ->pluck('jumlah', 'status_gizi');

        $rekapStatusGizi = collect([
            'gizi_baik' => 'Gizi Baik',
            'gizi_kurang' => 'Gizi Kurang',
            'gizi_buruk' => 'Gizi Buruk',
            'risiko_gizi_lebih' => 'Risiko Gizi Lebih',
            'gizi_lebih' => 'Gizi Lebih',
        ])->map(fn (string $label, string $kode) => (object) ['label' => $label, 'jumlah' => (int) ($jumlahPerStatusGizi[$kode] ?? 0)])->values();

        $anakTerbaru = (clone $base())
            ->with(['kecamatan', 'desaKelurahan'])
            ->withCount('pengukurans')
            ->latest('tanggal_input')
            ->take(5)
            ->get()
            ->map(fn (Anak $a) => [
                'id' => $a->id,
                'nama' => $a->nama_anak,
                'nik' => $a->nik_anak,
                'usia' => $a->usia_terkini_bulan.' bln',
                'kecamatan' => $a->kecamatan?->nama,
                'kelurahan' => $a->desaKelurahan?->nama,
                'sudah_diukur' => $a->pengukurans_count > 0,
                'status' => self::STATUS_LABEL[$a->status_data] ?? $a->status_data,
                'tanggal' => optional($a->tanggal_input)->format('Y-m-d'),
            ])
            ->all();

        return compact('stuntingStats', 'anakPerKecamatan', 'statusPipelineStunting', 'rekapJenisKelamin', 'rekapStatusGizi', 'anakTerbaru');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function terapkanFilter(Builder $query, array $filters): Builder
    {
        $tabel = $query->getModel()->getTable();

        if ($kecamatanId = $filters['kecamatan_id'] ?? null) {
            $query->where("{$tabel}.kecamatan_id", $kecamatanId);
        }

        if ($desaKelurahanId = $filters['desa_kelurahan_id'] ?? null) {
            $query->where("{$tabel}.desa_kelurahan_id", $desaKelurahanId);
        }

        if ($status = $filters['status_data'] ?? null) {
            $query->where("{$tabel}.status_data", $status);
        }

        if ($dari = $filters['dari'] ?? null) {
            $query->whereDate("{$tabel}.tanggal_input", '>=', $dari);
        }

        if ($sampai = $filters['sampai'] ?? null) {
            $query->whereDate("{$tabel}.tanggal_input", '<=', $sampai);
        }

        return $query;
    }
}
