<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WilayahUserScope;

/**
 * Membatasi query model ke kecamatan/desa milik user yang sedang login.
 */
trait MembatasiWilayah
{
    public static function bootMembatasiWilayah(): void
    {
        static::addGlobalScope(new WilayahUserScope);
    }
}
