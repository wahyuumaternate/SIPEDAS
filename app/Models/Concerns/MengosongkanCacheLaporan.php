<?php

namespace App\Models\Concerns;

use App\Support\CacheLaporan;

/**
 * Menandai cache laporan kedaluwarsa setiap data sumbernya berubah.
 */
trait MengosongkanCacheLaporan
{
    public static function bootMengosongkanCacheLaporan(): void
    {
        $kedaluwarsakan = fn () => CacheLaporan::kedaluwarsakan();

        static::saved($kedaluwarsakan);
        static::deleted($kedaluwarsakan);
    }
}
