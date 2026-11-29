<?php

namespace App\Services;

use Carbon\CarbonInterface;

/**
 * Perhitungan Z-Score TB/U dan BB/TB berdasarkan Standar Antropometri Anak WHO 2006
 * (Permenkes No. 2 Tahun 2020), memakai parameter LMS WHO untuk anak 0-60 bulan.
 */
class AntropometriWho
{
    /** @var array<string, mixed> */
    private static array $cache = [];

    /**
     * Z-Score tinggi/panjang badan menurut umur (TB/U atau PB/U).
     */
    public function zScoreTbU(string $jenisKelamin, CarbonInterface $tanggalLahir, CarbonInterface $tanggalUkur, float $tinggi): ?float
    {
        $hari = (int) $tanggalLahir->copy()->startOfDay()->diffInDays($tanggalUkur->copy()->startOfDay());
        $tabel = $this->muat("tbu-{$jenisKelamin}");

        if ($tabel === null || $hari < 0 || ! isset($tabel['M'][$hari])) {
            return null;
        }

        return $this->bulatkan($this->zLms(1.0, $tabel['M'][$hari], $tabel['S'][$hari], $tinggi));
    }

    /**
     * Z-Score berat badan menurut panjang/tinggi badan (BB/PB atau BB/TB).
     */
    public function zScoreBbTb(string $jenisKelamin, CarbonInterface $tanggalLahir, CarbonInterface $tanggalUkur, float $tinggi, float $berat): ?float
    {
        $bulan = (int) $tanggalLahir->diffInMonths($tanggalUkur);

        if ($bulan < 0 || $bulan >= 60) {
            return null;
        }

        $tabel = $this->muat($bulan < 24 ? "bbtb-wfl-{$jenisKelamin}" : "bbtb-wfh-{$jenisKelamin}");
        $baris = $tabel[(string) (int) round($tinggi * 10)] ?? null;

        if ($baris === null) {
            return null;
        }

        [$l, $m, $s, $sd3neg, $sd2neg, $sd2, $sd3] = $baris;
        $z = $this->zLms($l, $m, $s, $berat);

        // Koreksi WHO untuk |z| > 3 agar tidak berlebihan di ekor distribusi.
        if ($z > 3) {
            $z = 3 + ($berat - $sd3) / ($sd3 - $sd2);
        } elseif ($z < -3) {
            $z = -3 + ($berat - $sd3neg) / ($sd2neg - $sd3neg);
        }

        return $this->bulatkan($z);
    }

    /**
     * Z-Score berat badan menurut umur (BB/U), anak 0-60 bulan.
     */
    public function zScoreBbU(string $jenisKelamin, CarbonInterface $tanggalLahir, CarbonInterface $tanggalUkur, float $berat): ?float
    {
        $hari = (int) $tanggalLahir->copy()->startOfDay()->diffInDays($tanggalUkur->copy()->startOfDay());
        $baris = $this->muat("bbu-{$jenisKelamin}")[$hari] ?? null;

        if ($baris === null || $hari < 0) {
            return null;
        }

        [$l, $m, $s, $sd3neg, $sd2neg, $sd2, $sd3] = $baris;
        $z = $this->zLms($l, $m, $s, $berat);

        if ($z > 3) {
            $z = 3 + ($berat - $sd3) / ($sd3 - $sd2);
        } elseif ($z < -3) {
            $z = -3 + ($berat - $sd3neg) / ($sd2neg - $sd3neg);
        }

        return $this->bulatkan($z);
    }

    /**
     * Kode status_bb_u (lihat config/referensi.php) dari Z-Score BB/U.
     */
    public function statusBbU(float $zScore): string
    {
        return match (true) {
            $zScore < -3 => 'bb_sangat_kurang',
            $zScore < -2 => 'bb_kurang',
            $zScore <= 1 => 'bb_normal',
            default => 'risiko_bb_lebih',
        };
    }

    /**
     * Koreksi WHO bila cara ukur tidak sesuai umur: anak <24 bulan seharusnya diukur terlentang
     * (berdiri: +0,7 cm), anak >=24 bulan berdiri (terlentang: -0,7 cm).
     */
    public function koreksiTinggi(float $tinggi, int $usiaBulan, ?string $caraUkur): float
    {
        return match (true) {
            $caraUkur === 'berdiri' && $usiaBulan < 24 => $tinggi + 0.7,
            $caraUkur === 'terlentang' && $usiaBulan >= 24 => $tinggi - 0.7,
            default => $tinggi,
        };
    }

    /**
     * Kurva standar WHO per bulan (0-60): [-3 SD, -2 SD, median, +2 SD] untuk TB/U dan BB/U.
     *
     * @return array{tbu: array<int, array<int, float>>, bbu: array<int, array<int, float>>}|null
     */
    public function kurva(string $jenisKelamin): ?array
    {
        return $this->muat("kurva-{$jenisKelamin}");
    }

    /**
     * Kategori TB/U yang dipakai pada kolom hasil_kategori.
     * Kurang dari -3 SD = sangat pendek, -3 s.d. kurang dari -2 SD = pendek.
     */
    public function kategoriStunting(float $zScore): string
    {
        return match (true) {
            $zScore < -3 => 'stunting_berat',
            $zScore < -2 => 'stunting_sedang',
            default => 'normal',
        };
    }

    /**
     * Status gizi BB/TB yang dipakai pada kolom status_gizi.
     * Lebih dari +1 s.d. +2 SD = risiko gizi lebih; lebih dari +2 SD = gizi lebih (termasuk obesitas).
     */
    public function statusGizi(float $zScore): string
    {
        return match (true) {
            $zScore < -3 => 'gizi_buruk',
            $zScore < -2 => 'gizi_kurang',
            $zScore <= 1 => 'gizi_baik',
            $zScore <= 2 => 'risiko_gizi_lebih',
            default => 'gizi_lebih',
        };
    }

    private function zLms(float $l, float $m, float $s, float $y): float
    {
        return $l == 0.0 ? log($y / $m) / $s : (($y / $m) ** $l - 1) / ($l * $s);
    }

    private function bulatkan(float $z): float
    {
        return round($z, 2);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function muat(string $nama): ?array
    {
        if (! array_key_exists($nama, self::$cache)) {
            $berkas = resource_path("data/who/{$nama}.json");
            self::$cache[$nama] = is_file($berkas) ? json_decode((string) file_get_contents($berkas), true) : null;
        }

        return self::$cache[$nama];
    }
}
