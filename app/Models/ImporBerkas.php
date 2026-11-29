<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporBerkas extends Model
{
    protected $table = 'impor_berkas';

    protected $fillable = [
        'user_id', 'tipe', 'nama_file', 'path', 'path_galat', 'status',
        'total_baris', 'baris_valid', 'baris_galat', 'baris_tersimpan', 'contoh_galat', 'pesan',
    ];

    protected function casts(): array
    {
        return ['contoh_galat' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labelTipe(): string
    {
        return $this->tipe === 'dtsen' ? 'DTSEN (Keluarga)' : 'ePPGBM (Anak)';
    }
}
