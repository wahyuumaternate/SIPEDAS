<?php

namespace App\Http\Controllers\Stunting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stunting\StoreVerifikasiStuntingRequest;
use App\Models\Anak;
use App\Models\AuditLog;
use App\Models\VerifikasiStunting;
use App\Notifications\DataPerluPerbaikan;
use Illuminate\Http\RedirectResponse;

class VerifikasiStuntingController extends Controller
{
    /**
     * Status anak yang boleh ditransisikan dari status saat ini (PRD Bagian 34).
     *
     * @var array<string, array<int, string>>
     */
    private const TRANSISI_DIIZINKAN = [
        'dalam_verifikasi' => ['valid', 'perlu_perbaikan', 'tidak_valid'],
    ];

    public function store(StoreVerifikasiStuntingRequest $request, Anak $anak): RedirectResponse
    {
        $status = $request->validated('status');
        $statusLama = $anak->status_data;
        $diizinkan = self::TRANSISI_DIIZINKAN[$statusLama] ?? [];

        if (! in_array($status, $diizinkan, true)) {
            return back()->with('error', "Data berstatus \"{$anak->status_data}\" tidak dapat diubah menjadi \"{$status}\".");
        }

        $anak->update(['status_data' => $status]);

        VerifikasiStunting::create([
            'anak_id' => $anak->id,
            'verifikator_id' => $request->user()->id,
            'status' => $status,
            'catatan' => $request->validated('catatan'),
            'tanggal_verifikasi' => now(),
        ]);

        if (in_array($status, ['perlu_perbaikan', 'tidak_valid'], true)) {
            $anak->petugas?->notify(new DataPerluPerbaikan($anak->nama_anak, $status, $request->validated('catatan'), route('stunting.show', $anak)));
        }

        AuditLog::catat('verifikasi_stunting', 'verify', $anak, ['status_data' => $statusLama], ['status_data' => $status], "Mengubah status verifikasi anak \"{$anak->nama_anak}\" dari {$statusLama} menjadi {$status}.");

        return redirect()->route('stunting.show', $anak)->with('status', 'Status verifikasi berhasil diperbarui.');
    }
}
