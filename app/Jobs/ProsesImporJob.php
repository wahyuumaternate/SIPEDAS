<?php

namespace App\Jobs;

use App\Models\ImporBerkas;
use App\Services\ImporData;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProsesImporJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $imporBerkasId) {}

    public function handle(ImporData $impor): void
    {
        $berkas = ImporBerkas::findOrFail($this->imporBerkasId);
        $berkas->update(['status' => 'diproses']);

        $impor->proses($berkas, simpan: true);

        $berkas->update(['status' => 'selesai']);
    }

    public function failed(Throwable $e): void
    {
        ImporBerkas::whereKey($this->imporBerkasId)->update(['status' => 'gagal', 'pesan' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
