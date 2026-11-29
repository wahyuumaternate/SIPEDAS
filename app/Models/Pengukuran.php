<?php

namespace App\Models;

use App\Models\Concerns\MengosongkanCacheLaporan;
use App\Services\AntropometriWho;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengukuran extends Model
{
    use HasFactory, MengosongkanCacheLaporan;

    protected $fillable = [
        'anak_id', 'tanggal_pengukuran', 'berat_badan', 'panjang_tinggi_badan',
        'lingkar_kepala', 'lingkar_lengan_atas', 'petugas_pengukur_id', 'tempat_pengukuran',
        'usia_saat_pengukuran_bulan', 'indikator_antropometri', 'hasil_kategori', 'status_gizi', 'status_bb_u',
        'zscore_tb_u', 'zscore_bb_tb', 'zscore_bb_u', 'cara_ukur', 'naik_berat_badan',
    ];

    protected $casts = [
        'tanggal_pengukuran' => 'date',
        'berat_badan' => 'decimal:2',
        'panjang_tinggi_badan' => 'decimal:2',
        'lingkar_kepala' => 'decimal:2',
        'lingkar_lengan_atas' => 'decimal:2',
        'zscore_tb_u' => 'decimal:2',
        'zscore_bb_tb' => 'decimal:2',
        'zscore_bb_u' => 'decimal:2',
        'naik_berat_badan' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Usia saat pengukuran dihitung otomatis dari tanggal lahir anak (PRD Bagian 21).
        static::saving(function (self $model) {
            if ($model->anak_id && $model->tanggal_pengukuran && $model->anak?->tanggal_lahir) {
                $model->usia_saat_pengukuran_bulan = (int) $model->anak->tanggal_lahir
                    ->diffInMonths($model->tanggal_pengukuran);

                $model->hitungStatusAntropometri();
            }
        });
    }

    /**
     * Hitung Z-Score serta kategori stunting (TB/U) dan status gizi (BB/TB) otomatis.
     * Kategori yang sudah terisi dari kode (mis. impor) tidak ditimpa; form tidak lagi menerima input manual.
     */
    public function hitungStatusAntropometri(): void
    {
        $anak = $this->anak;

        if (! $anak?->tanggal_lahir || ! $anak->jenis_kelamin || ! $this->panjang_tinggi_badan) {
            return;
        }

        $who = app(AntropometriWho::class);
        $bulan = (int) $anak->tanggal_lahir->diffInMonths($this->tanggal_pengukuran);
        $tinggi = $who->koreksiTinggi((float) $this->panjang_tinggi_badan, $bulan, $this->cara_ukur);

        $zTbU = $who->zScoreTbU($anak->jenis_kelamin, $anak->tanggal_lahir, $this->tanggal_pengukuran, $tinggi);
        $this->zscore_tb_u = $zTbU;
        if ($zTbU !== null && blank($this->hasil_kategori)) {
            $this->hasil_kategori = $who->kategoriStunting($zTbU);
        }

        $zBbTb = $this->berat_badan
            ? $who->zScoreBbTb($anak->jenis_kelamin, $anak->tanggal_lahir, $this->tanggal_pengukuran, $tinggi, (float) $this->berat_badan)
            : null;
        $this->zscore_bb_tb = $zBbTb;
        if ($zBbTb !== null && blank($this->status_gizi)) {
            $this->status_gizi = $who->statusGizi($zBbTb);
        }

        $zBbU = $this->berat_badan
            ? $who->zScoreBbU($anak->jenis_kelamin, $anak->tanggal_lahir, $this->tanggal_pengukuran, (float) $this->berat_badan)
            : null;
        $this->zscore_bb_u = $zBbU;
        if ($zBbU !== null && blank($this->status_bb_u)) {
            $this->status_bb_u = $who->statusBbU($zBbU);
        }

        if ($this->naik_berat_badan === null && $this->berat_badan) {
            $sebelumnya = static::where('anak_id', $this->anak_id)
                ->where('tanggal_pengukuran', '<', $this->tanggal_pengukuran)
                ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
                ->latest('tanggal_pengukuran')->latest('id')->first();

            $this->naik_berat_badan = $sebelumnya ? (float) $this->berat_badan > (float) $sebelumnya->berat_badan : null;
        }
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class);
    }

    public function petugasPengukur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_pengukur_id');
    }
}
