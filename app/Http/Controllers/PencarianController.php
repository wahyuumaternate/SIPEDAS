<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\Keluarga;
use App\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PencarianController extends Controller
{
    private const BATAS = 20;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $kata = $request->string('q')->trim()->limit(100, '')->value();
        $like = '%'.addcslashes($kata, '%_\\').'%';

        $keluargas = collect();
        $anaks = collect();

        if (mb_strlen($kata) >= 3) {
            if ($user->hasPermission(Permission::KemiskinanView)) {
                $keluargas = Keluarga::with(['kecamatan', 'desaKelurahan'])
                    ->where(fn ($q) => $q->where('nomor_kk', 'like', $like)
                        ->orWhere('nik_kepala_keluarga', 'like', $like)
                        ->orWhere('nama_kepala_keluarga', 'like', $like)
                        ->orWhereHas('anggotaKeluarga', fn ($a) => $a->where('nik', 'like', $like)->orWhere('nama_lengkap', 'like', $like)))
                    ->limit(self::BATAS)->get();
            }

            if ($user->hasPermission(Permission::StuntingView)) {
                $anaks = Anak::with(['kecamatan', 'desaKelurahan'])
                    ->where(fn ($q) => $q->where('nik_anak', 'like', $like)
                        ->orWhere('nomor_kk', 'like', $like)
                        ->orWhere('nama_anak', 'like', $like)
                        ->orWhere('nama_ibu', 'like', $like))
                    ->limit(self::BATAS)->get();
            }
        }

        if ($keluargas->count() + $anaks->count() === 1) {
            return $keluargas->isNotEmpty()
                ? redirect()->route('kemiskinan.show', $keluargas->first())
                : redirect()->route('stunting.show', $anaks->first());
        }

        return view('pencarian', compact('kata', 'keluargas', 'anaks'));
    }
}
