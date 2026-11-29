<?php

namespace App\Http\Controllers\Kemiskinan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kemiskinan\StoreVerifikasiRequest;
use App\Models\AuditLog;
use App\Models\Keluarga;
use App\Models\VerifikasiKemiskinan;
use App\Notifications\DataPerluPerbaikan;
use Illuminate\Http\RedirectResponse;

class VerifikasiKemiskinanController extends Controller
{
    /**
     * Status keluarga yang boleh ditransisikan dari status saat ini (PRD Bagian 25).
     *
     * @var array<string, array<int, string>>
     */
    private const TRANSISI_DIIZINKAN = [
        'dalam_verifikasi' => ['valid', 'perlu_perbaikan', 'tidak_valid'],
    ];

    public function store(StoreVerifikasiRequest $request, Keluarga $keluarga): RedirectResponse
    {
        $status = $request->validated('status');
        $statusLama = $keluarga->status_data;
        $diizinkan = self::TRANSISI_DIIZINKAN[$statusLama] ?? [];

        if (! in_array($status, $diizinkan, true)) {
            return back()->with('error', "Data berstatus \"{$keluarga->status_data}\" tidak dapat diubah menjadi \"{$status}\".");
        }

        $keluarga->update(['status_data' => $status]);

        VerifikasiKemiskinan::create([
            'keluarga_id' => $keluarga->id,
            'verifikator_id' => $request->user()->id,
            'status' => $status,
            'catatan' => $request->validated('catatan'),
            'tanggal_verifikasi' => now(),
        ]);

        if (in_array($status, ['perlu_perbaikan', 'tidak_valid'], true)) {
            $keluarga->petugas?->notify(new DataPerluPerbaikan($keluarga->nama_kepala_keluarga, $status, $request->validated('catatan'), route('kemiskinan.show', $keluarga)));
        }

        AuditLog::catat('verifikasi_kemiskinan', 'verify', $keluarga, ['status_data' => $statusLama], ['status_data' => $status], "Mengubah status verifikasi keluarga \"{$keluarga->nama_kepala_keluarga}\" dari {$statusLama} menjadi {$status}.");

        return redirect()->route('kemiskinan.show', $keluarga)->with('status', 'Status verifikasi berhasil diperbarui.');
    }
}
