<?php

namespace App\Http\Controllers;

use App\Jobs\ProsesImporJob;
use App\Models\AuditLog;
use App\Models\ImporBerkas;
use App\Services\ImporData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImporController extends Controller
{
    public function index(): View
    {
        return view('impor.index', [
            'riwayat' => ImporBerkas::with('user')->latest()->paginate(10),
        ]);
    }

    public function store(Request $request, ImporData $impor): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:dtsen,eppgbm'],
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:20480'],
        ]);

        $file = $data['berkas'];
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $ekstensi = $ekstensi === 'txt' ? 'csv' : $ekstensi;

        $berkas = ImporBerkas::create([
            'user_id' => $request->user()->id,
            'tipe' => $data['tipe'],
            'nama_file' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.'.$ekstensi,
            'path' => $file->storeAs('impor', uniqid('berkas-', true).'.'.$ekstensi, 'local'),
        ]);

        set_time_limit(300);

        try {
            $impor->proses($berkas, simpan: false);
        } catch (\Throwable $e) {
            report($e);
            $berkas->update(['status' => 'gagal', 'pesan' => 'Berkas tidak dapat dibaca. Pastikan memakai template dan baris judul kolom di baris pertama.']);
        }

        return redirect()->route('impor.show', $berkas);
    }

    public function show(ImporBerkas $impor): View
    {
        return view('impor.show', ['berkas' => $impor->load('user')]);
    }

    public function proses(Request $request, ImporBerkas $impor): RedirectResponse
    {
        if ($impor->status !== 'pratinjau' || $impor->baris_valid === 0) {
            return back()->with('error', 'Berkas ini tidak dapat diproses.');
        }

        $impor->update(['status' => 'antri']);
        AuditLog::catat('impor', 'create', null, null, ['berkas' => $impor->nama_file, 'tipe' => $impor->tipe, 'baris_valid' => $impor->baris_valid], "Memulai impor {$impor->labelTipe()} dari berkas \"{$impor->nama_file}\" ({$impor->baris_valid} baris valid).");

        ProsesImporJob::dispatch($impor->id);

        return redirect()->route('impor.show', $impor)->with('status', 'Impor sedang diproses di latar belakang. Muat ulang halaman ini untuk melihat kemajuannya.');
    }

    public function galat(ImporBerkas $impor): StreamedResponse
    {
        abort_unless($impor->path_galat && Storage::disk('local')->exists($impor->path_galat), 404);

        return Storage::disk('local')->download($impor->path_galat, "galat-{$impor->nama_file}.csv");
    }

    public function template(string $tipe): StreamedResponse
    {
        abort_unless(isset(ImporData::KOLOM[$tipe]), 404);

        return response()->streamDownload(function () use ($tipe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ImporData::KOLOM[$tipe]);
            fclose($out);
        }, "template-impor-{$tipe}.csv", ['Content-Type' => 'text/csv']);
    }
}
