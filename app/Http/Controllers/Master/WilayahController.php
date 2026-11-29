<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use Illuminate\Contracts\View\View;

class WilayahController extends Controller
{
    public function index(): View
    {
        $kecamatans = Kecamatan::withCount(['desaKelurahans', 'users', 'keluargas', 'anaks'])
            ->orderBy('nama')
            ->get();

        return view('master.wilayah.index', [
            'kecamatans' => $kecamatans,
        ]);
    }

    public function show(Kecamatan $kecamatan): View
    {
        return view('master.wilayah.show', [
            'kecamatan' => $kecamatan,
            'kecamatans' => Kecamatan::orderBy('nama')->get(),
            'desaKelurahans' => $kecamatan->desaKelurahans()
                ->withCount(['users', 'keluargas', 'anaks'])
                ->orderBy('nama')
                ->get(),
        ]);
    }
}
