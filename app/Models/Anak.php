<?php

namespace App\Models;

use App\Models\Concerns\MembatasiWilayah;
use App\Models\Concerns\MengosongkanCacheLaporan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Anak extends Model
{
    use HasFactory, MembatasiWilayah, MengosongkanCacheLaporan, SoftDeletes;

    protected $fillable = [
        'kode_pendataan', 'nik_anak', 'memiliki_akta_kelahiran', 'nomor_kk', 'keluarga_id', 'anggota_keluarga_id', 'nama_anak', 'jenis_kelamin', 'anak_ke',
        'tempat_lahir', 'tanggal_lahir', 'usia_bulan',
        'nama_ayah', 'nama_ibu', 'nomor_hp_orang_tua',
        'alamat', 'rt', 'rw', 'kecamatan_id', 'desa_kelurahan_id', 'puskesmas', 'posyandu',
        'petugas_id', 'tanggal_input', 'status_data', 'tanggal_pendataan',
        'status_pemantauan', 'alasan_nonaktif', 'tanggal_nonaktif',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'memiliki_akta_kelahiran' => 'boolean',
        'anak_ke' => 'integer',
        'tanggal_nonaktif' => 'date',
        'tanggal_input' => 'datetime',
        'tanggal_pendataan' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Tautkan ke keluarga (modul Kemiskinan) berdasarkan No. KK, serta ke anggota yang cocok bila ada.
        static::saving(function (self $anak) {
            if (! $anak->nomor_kk || (! $anak->isDirty('nomor_kk') && $anak->keluarga_id)) {
                return;
            }

            $keluarga = Keluarga::withoutGlobalScopes()->where('nomor_kk', $anak->nomor_kk)->latest('id')->first();
            $anak->keluarga_id = $keluarga?->id;
            $anak->anggota_keluarga_id = $keluarga?->anggotaKeluarga()
                ->where('hubungan_keluarga', 'anak')
                ->where(fn ($q) => $q->when($anak->nik_anak, fn ($q) => $q->where('nik', $anak->nik_anak))
                    ->orWhere(fn ($q) => $q->where('nama_lengkap', $anak->nama_anak)->whereDate('tanggal_lahir', $anak->tanggal_lahir)))
                ->value('id');
        });
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class)->withoutGlobalScopes();
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function orangTua(): HasOne
    {
        return $this->hasOne(OrangTua::class);
    }

    public function riwayatKehamilan(): HasOne
    {
        return $this->hasOne(RiwayatKehamilan::class);
    }

    public function riwayatKelahiran(): HasOne
    {
        return $this->hasOne(RiwayatKelahiran::class);
    }

    /** Semua record pengukuran; data lama tidak pernah ditimpa (PRD Bagian 21). */
    public function pengukurans(): HasMany
    {
        return $this->hasMany(Pengukuran::class);
    }

    public function pengukuranTerbaru(): HasOne
    {
        return $this->hasOne(Pengukuran::class)->latestOfMany('tanggal_pengukuran');
    }

    public function riwayatKesehatan(): HasOne
    {
        return $this->hasOne(RiwayatKesehatan::class);
    }

    public function asiMpasi(): HasOne
    {
        return $this->hasOne(AsiMpasi::class);
    }

    public function sanitasi(): HasOne
    {
        return $this->hasOne(Sanitasi::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenAnak::class);
    }

    public function riwayatVerifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiStunting::class);
    }

    public function verifikasiTerbaru(): HasOne
    {
        return $this->hasOne(VerifikasiStunting::class)->latestOfMany();
    }

    /** Usia terkini dalam bulan, dihitung otomatis dari tanggal_lahir. */
    public function getUsiaTerkiniBulanAttribute(): ?int
    {
        return $this->tanggal_lahir
            ? (int) floor(Carbon::parse($this->tanggal_lahir)->diffInMonths(now()))
            : null;
    }
}
