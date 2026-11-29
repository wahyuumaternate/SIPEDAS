<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\Keluarga;
use App\Permission;
use App\Support\CacheLaporan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetaController extends Controller
{
    /**
     * Padanan nama kecamatan/desa di master dengan batas wilayah GeoJSON (GADM), bila penulisannya berbeda.
     *
     * @var array<string, string>
     */
    private const ALIAS = [
        'moti|motikota' => 'moti|kotamoti',
        'pulauternate|jambulapulauternate' => 'pulauternate|jambula',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('peta.index', [
            'bisaStunting' => $user->hasPermission(Permission::StuntingView),
            'bisaKemiskinan' => $user->hasPermission(Permission::KemiskinanView),
        ]);
    }

    /**
     * Nilai per desa/kelurahan, dikunci dengan "kecamatan|desa" ter-normalisasi agar cocok dengan GeoJSON.
     */
    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission(Permission::StuntingView) || $user->hasPermission(Permission::KemiskinanView), 403);

        $data = CacheLaporan::ambil('peta', [
            $user->hasPermission(Permission::StuntingView),
            $user->hasPermission(Permission::KemiskinanView),
        ], fn () => $this->hitung($user->hasPermission(Permission::StuntingView), $user->hasPermission(Permission::KemiskinanView)));

        return response()->json($data);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function hitung(bool $stunting, bool $kemiskinan): array
    {
        $stuntingPerDesa = collect();
        if ($stunting) {
            $stuntingPerDesa = Anak::query()
                ->join('pengukurans as p', 'p.anak_id', '=', 'anaks.id')
                ->whereRaw('p.id = (select max(id) from pengukurans where anak_id = anaks.id)')
                ->where(fn ($q) => $q->where('anaks.status_pemantauan', 'aktif')->orWhere('anaks.alasan_nonaktif', 'sudah_tidak_stunting'))
                ->selectRaw("anaks.desa_kelurahan_id as desa_id, count(*) as diukur, sum(case when p.hasil_kategori like 'stunting%' then 1 else 0 end) as kasus")
                ->groupBy('anaks.desa_kelurahan_id')
                ->get()->keyBy('desa_id');
        }

        $kkPerDesa = collect();
        if ($kemiskinan) {
            $kkPerDesa = Keluarga::query()
                ->where('status_dtsen', 'aktif')
                ->selectRaw('desa_kelurahan_id as desa_id, count(*) as kk, sum(case when desil = 1 then 1 else 0 end) as desil1')
                ->groupBy('desa_kelurahan_id')
                ->get()->keyBy('desa_id');
        }

        $hasil = [];
        foreach (DesaKelurahan::with('kecamatan')->get() as $desa) {
            $kunci = $this->normal($desa->kecamatan->nama).'|'.$this->normal($desa->nama);
            $kunci = self::ALIAS[$kunci] ?? $kunci;
            $s = $stuntingPerDesa->get($desa->id);
            $k = $kkPerDesa->get($desa->id);
            $diukur = (int) ($s->diukur ?? 0);
            $kasus = (int) ($s->kasus ?? 0);

            $hasil[$kunci] = [
                'desa_id' => $desa->id,
                'nama' => $desa->nama,
                'kecamatan' => $desa->kecamatan->nama,
                'kecamatan_id' => $desa->kecamatan_id,
                'diukur' => $diukur,
                'kasus' => $kasus,
                'prevalensi' => $diukur > 0 ? round($kasus / $diukur * 100, 1) : null,
                'kk' => (int) ($k->kk ?? 0),
                'desil1' => (int) ($k->desil1 ?? 0),
            ];
        }

        return $hasil;
    }

    private function normal(string $teks): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($teks));
    }
}
