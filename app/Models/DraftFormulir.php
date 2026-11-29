<?php

namespace App\Models;

use Database\Factories\DraftFormulirFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Draft isian formulir pendataan yang disimpan otomatis per pengguna.
 * Kunci: "{modul}.create" untuk data baru atau "{modul}.edit.{id}" untuk ubah data.
 */
class DraftFormulir extends Model
{
    /** @use HasFactory<DraftFormulirFactory> */
    use HasFactory;

    /** Pola kunci draft yang diizinkan. */
    public const POLA_KUNCI = '(kemiskinan|stunting)\.(create|edit\.\d+)';

    protected $fillable = ['user_id', 'kunci', 'isian', 'disimpan_pada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'isian' => 'array',
            'disimpan_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeMilik(Builder $query, User $user, string $kunci): void
    {
        $query->where('user_id', $user->id)->where('kunci', $kunci);
    }

    /**
     * Ringkasan isian draft pendataan keluarga untuk ditampilkan di daftar data.
     *
     * @return array{nama_kepala_keluarga: ?string, nik_kepala_keluarga: ?string, nomor_kk: ?string, kecamatan_id: ?int, desa_kelurahan_id: ?int, jumlah_anggota: int}
     */
    public function ringkasanKeluarga(): array
    {
        $isian = $this->isianPerNama();

        $anggota = $isian
            ->filter(fn (?string $nilai, string $nama) => filled($nilai) && preg_match('/^anggota\[\d+\]\[nama_lengkap\]$/', $nama));

        $awalanKepala = $anggota->keys()
            ->map(fn (string $nama) => str_replace('[nama_lengkap]', '', $nama))
            ->first(fn (string $awalan) => $isian->get("{$awalan}[hubungan_keluarga]") === 'kepala_keluarga');

        return [
            'nama_kepala_keluarga' => $awalanKepala ? $isian->get("{$awalanKepala}[nama_lengkap]") : null,
            'nik_kepala_keluarga' => $awalanKepala ? $isian->get("{$awalanKepala}[nik]") : null,
            'nomor_kk' => $isian->get('nomor_kk') ?: null,
            'kecamatan_id' => (int) $isian->get('kecamatan_id') ?: null,
            'desa_kelurahan_id' => (int) $isian->get('desa_kelurahan_id') ?: null,
            'jumlah_anggota' => $anggota->count(),
        ];
    }

    /**
     * Ringkasan isian draft pendataan anak untuk ditampilkan di daftar data.
     *
     * @return array{nama_anak: ?string, nik_anak: ?string, usia_bulan: ?int, kecamatan_id: ?int, desa_kelurahan_id: ?int, sudah_diukur: bool}
     */
    public function ringkasanAnak(): array
    {
        $isian = $this->isianPerNama();
        $tanggalLahir = (string) $isian->get('tanggal_lahir');

        return [
            'nama_anak' => $isian->get('nama_anak') ?: null,
            'nik_anak' => $isian->get('nik_anak') ?: null,
            'usia_bulan' => Carbon::hasFormat($tanggalLahir, 'Y-m-d') && Carbon::parse($tanggalLahir)->isPast()
                ? (int) Carbon::parse($tanggalLahir)->diffInMonths(now())
                : null,
            'kecamatan_id' => (int) $isian->get('kecamatan_id') ?: null,
            'desa_kelurahan_id' => (int) $isian->get('desa_kelurahan_id') ?: null,
            'sudah_diukur' => filled($isian->get('pengukuran[tanggal_pengukuran]')),
        ];
    }

    /**
     * Isian draft sebagai peta nama input => nilai.
     *
     * @return Collection<string, ?string>
     */
    private function isianPerNama(): Collection
    {
        return collect($this->isian)->mapWithKeys(fn (array $pasangan) => [$pasangan[0] => $pasangan[1] ?? null]);
    }

    /**
     * Hapus draft setelah data berhasil disimpan.
     */
    public static function selesai(User $user, string $kunci): void
    {
        static::query()->milik($user, $kunci)->delete();
        session()->flash('draft_selesai', $kunci);
    }
}
