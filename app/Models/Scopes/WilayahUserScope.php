<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class WilayahUserScope implements Scope
{
    /**
     * Kecamatan wajib sesuai wilayah user; desa/kelurahan ikut dibatasi
     * hanya bila user ditugaskan ke desa/kelurahan tertentu dan tabel memilikinya.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user || ! method_exists($user, 'membatasiWilayah') || ! $user->membatasiWilayah()) {
            return;
        }

        $tabel = $model->getTable();

        if ($user->kecamatan_id) {
            $builder->where("{$tabel}.kecamatan_id", $user->kecamatan_id);
        }

        if ($user->desa_kelurahan_id && $model->isFillable('desa_kelurahan_id')) {
            $builder->where("{$tabel}.desa_kelurahan_id", $user->desa_kelurahan_id);
        }
    }
}
