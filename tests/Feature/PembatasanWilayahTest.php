<?php

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\Role;
use App\Models\User;
use App\Permission;

function userWilayah(string $slug, ?Kecamatan $kecamatan = null, ?DesaKelurahan $desa = null): User
{
    $role = Role::factory()->create([
        'slug' => $slug,
        'hak_akses' => [Permission::KemiskinanView->value, Permission::StuntingView->value],
    ]);

    return User::factory()->create([
        'role_id' => $role->id,
        'kecamatan_id' => $kecamatan?->id,
        'desa_kelurahan_id' => $desa?->id,
    ]);
}

it('membatasi daftar keluarga dan anak ke kecamatan milik admin kecamatan', function () {
    $milik = Kecamatan::factory()->create();
    $lain = Kecamatan::factory()->create();
    $keluargaMilik = Keluarga::factory()->create(['kecamatan_id' => $milik->id]);
    $keluargaLain = Keluarga::factory()->create(['kecamatan_id' => $lain->id]);
    Anak::factory()->create(['kecamatan_id' => $lain->id]);

    $admin = userWilayah('admin-kecamatan', $milik);

    $this->actingAs($admin);
    expect(Keluarga::pluck('id')->all())->toBe([$keluargaMilik->id]);
    expect(Anak::count())->toBe(0);

    $this->get(route('kemiskinan.show', $keluargaMilik))->assertOk();
    $this->get(route('kemiskinan.show', $keluargaLain))->assertNotFound();
});

it('membatasi ke desa/kelurahan bila user ditugaskan ke desa', function () {
    $kecamatan = Kecamatan::factory()->create();
    $desaMilik = DesaKelurahan::factory()->create(['kecamatan_id' => $kecamatan->id]);
    $desaLain = DesaKelurahan::factory()->create(['kecamatan_id' => $kecamatan->id]);
    Keluarga::factory()->create(['kecamatan_id' => $kecamatan->id, 'desa_kelurahan_id' => $desaMilik->id]);
    Keluarga::factory()->create(['kecamatan_id' => $kecamatan->id, 'desa_kelurahan_id' => $desaLain->id]);

    $this->actingAs(userWilayah('admin-desa-kelurahan', $kecamatan, $desaMilik));

    expect(Keluarga::count())->toBe(1);
});

it('tidak membatasi super admin, bappelitbangda, dan pimpinan', function (string $slug) {
    $kecamatan = Kecamatan::factory()->create();
    Keluarga::factory()->count(2)->create();

    $this->actingAs(userWilayah($slug, $kecamatan));

    expect(Keluarga::count())->toBe(2);
})->with(['super-admin', 'admin-bappelitbangda', 'viewer-pimpinan']);
