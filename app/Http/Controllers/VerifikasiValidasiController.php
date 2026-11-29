<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\AuditLog;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\VerifikasiKemiskinan;
use App\Models\VerifikasiStunting;
use App\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifikasiValidasiController extends Controller
{
    /**
     * Status yang berarti data masih dalam antrian verifikasi (PRD Bagian 34).
     *
     * @var array<int, string>
     */
    private const STATUS_ANTRIAN = ['dalam_verifikasi'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $modul = $request->route('modul');
        $lihatKemiskinan = $modul === 'kemiskinan' && $user->hasPermission(Permission::KemiskinanVerify);
        $lihatStunting = $modul === 'stunting' && $user->hasPermission(Permission::StuntingVerify);

        $filters = $request->only(['status_data', 'kecamatan_id']);

        $tab = $modul;

        $antrianKemiskinan = null;
        $antrianStunting = null;

        if ($lihatKemiskinan) {
            $queryKeluarga = Keluarga::query()
                ->with(['kecamatan', 'desaKelurahan', 'petugas'])
                ->whereIn('status_data', self::STATUS_ANTRIAN);

            $this->terapkanFilter($queryKeluarga, $filters);

            $antrianKemiskinan = $queryKeluarga->oldest('tanggal_pendataan')
                ->paginate(10, ['*'], 'halaman_kemiskinan')->withQueryString();

        }

        if ($lihatStunting) {
            $queryAnak = Anak::query()
                ->with(['kecamatan', 'desaKelurahan', 'petugas'])
                ->whereIn('status_data', self::STATUS_ANTRIAN);

            $this->terapkanFilter($queryAnak, $filters);

            $antrianStunting = $queryAnak->oldest('tanggal_pendataan')
                ->paginate(10, ['*'], 'halaman_stunting')->withQueryString();

        }

        return view('verifikasi-validasi.index', [
            'tab' => $tab,
            'lihatKemiskinan' => $lihatKemiskinan,
            'lihatStunting' => $lihatStunting,
            'antrianKemiskinan' => $antrianKemiskinan,
            'antrianStunting' => $antrianStunting,
            'ringkasan' => [
                'kemiskinan_dalam_verifikasi' => $lihatKemiskinan ? Keluarga::where('status_data', 'dalam_verifikasi')->count() : 0,
                'stunting_dalam_verifikasi' => $lihatStunting ? Anak::where('status_data', 'dalam_verifikasi')->count() : 0,
            ],
            'kecamatans' => Kecamatan::where('is_active', true)->orderBy('nama')->get(),
            'filters' => $filters,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function terapkanFilter(Builder $query, array $filters): void
    {
        if ($status = $filters['status_data'] ?? null) {
            $query->where('status_data', $status);
        }

        if ($kecamatanId = $filters['kecamatan_id'] ?? null) {
            $query->where('kecamatan_id', $kecamatanId);
        }
    }

    /**
     * Menyetujui (valid) beberapa data dalam antrian sekaligus.
     */
    public function setujuiMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:kemiskinan,stunting'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $user = $request->user();
        $izin = $data['tipe'] === 'kemiskinan' ? Permission::KemiskinanVerify : Permission::StuntingVerify;
        abort_unless($user->hasPermission($izin), 403);

        $kemiskinan = $data['tipe'] === 'kemiskinan';
        $model = $kemiskinan ? Keluarga::class : Anak::class;

        $jumlah = 0;
        foreach ($model::whereIn('id', $data['ids'])->whereIn('status_data', self::STATUS_ANTRIAN)->get() as $item) {
            $item->update(['status_data' => 'valid']);

            $kemiskinan
                ? VerifikasiKemiskinan::create(['keluarga_id' => $item->id, 'verifikator_id' => $user->id, 'status' => 'valid', 'catatan' => null, 'tanggal_verifikasi' => now()])
                : VerifikasiStunting::create(['anak_id' => $item->id, 'verifikator_id' => $user->id, 'status' => 'valid', 'catatan' => null, 'tanggal_verifikasi' => now()]);

            AuditLog::catat($kemiskinan ? 'verifikasi_kemiskinan' : 'verifikasi_stunting', 'verify', $item, ['status_data' => 'dalam_verifikasi'], ['status_data' => 'valid'], 'Menyetujui data secara massal.');
            $jumlah++;
        }

        return back()->with('status', "{$jumlah} data berhasil disetujui.");
    }
}
