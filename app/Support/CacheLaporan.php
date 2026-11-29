<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Cache hasil tabulasi laporan per filter dan wilayah user. Setiap perubahan data
 * menaikkan "versi" sehingga seluruh cache lama otomatis tidak terpakai.
 */
class CacheLaporan
{
    private const KUNCI_VERSI = 'laporan:versi';

    private const MASA_BERLAKU_MENIT = 30;

    private static int $versiTerakhirDiubah = 0;

    /**
     * @param  array<string, mixed>  $parameter
     */
    public static function ambil(string $nama, array $parameter, Closure $hitung): mixed
    {
        $user = Auth::user();
        $wilayah = $user && $user->membatasiWilayah() ? [$user->kecamatan_id, $user->desa_kelurahan_id] : null;
        $kunci = 'laporan:'.Cache::get(self::KUNCI_VERSI, 'awal').":{$nama}:".md5(json_encode([$parameter, $wilayah]));

        return Cache::remember($kunci, now()->addMinutes(self::MASA_BERLAKU_MENIT), $hitung);
    }

    /**
     * Dibatasi sekali per detik agar impor massal tidak menulis cache ribuan kali.
     */
    public static function kedaluwarsakan(): void
    {
        $sekarang = now()->getTimestamp();

        if ($sekarang === self::$versiTerakhirDiubah) {
            return;
        }

        self::$versiTerakhirDiubah = $sekarang;
        Cache::forever(self::KUNCI_VERSI, uniqid('v', true));
    }
}
