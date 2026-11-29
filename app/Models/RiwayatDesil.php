<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatDesil extends Model
{
    protected $fillable = ['keluarga_id', 'periode', 'desil', 'dicatat_pada'];

    protected function casts(): array
    {
        return ['dicatat_pada' => 'datetime', 'desil' => 'integer'];
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    /** Periode berjalan, mis. "2026-TW4". */
    public static function periodeSekarang(): string
    {
        return now()->year.'-TW'.now()->quarter;
    }

    /** "2026-TW4" menjadi "Triwulan 4 2026". */
    public static function label(string $periode): string
    {
        [$tahun, $tw] = explode('-TW', $periode) + [1 => '?'];

        return "Triwulan {$tw} {$tahun}";
    }
}
