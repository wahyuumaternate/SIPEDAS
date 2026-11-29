<?php

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\Pengukuran;
use App\Models\Role;
use App\Models\User;
use App\Permission;

it('menyediakan nilai per desa untuk peta, dikunci dengan nama kecamatan|desa', function () {
    $kecamatan = Kecamatan::factory()->create(['nama' => 'Ternate Utara']);
    $desa = DesaKelurahan::factory()->create(['kecamatan_id' => $kecamatan->id, 'nama' => 'Dufa-Dufa']);
    foreach (['stunting_sedang', 'normal'] as $kategori) {
        $anak = Anak::factory()->create(['kecamatan_id' => $kecamatan->id, 'desa_kelurahan_id' => $desa->id, 'status_pemantauan' => 'aktif']);
        Pengukuran::factory()->create(['anak_id' => $anak->id, 'hasil_kategori' => $kategori]);
    }
    Keluarga::factory()->create(['kecamatan_id' => $kecamatan->id, 'desa_kelurahan_id' => $desa->id, 'status_dtsen' => 'aktif', 'desil' => 1]);

    $data = $this->actingAs(User::factory()->create())->get(route('peta.data'))->assertOk()->json();

    expect($data['ternateutara|dufadufa'])->toMatchArray(['diukur' => 2, 'kasus' => 1, 'prevalensi' => 50.0, 'kk' => 1, 'desil1' => 1]);
});

it('hanya mengizinkan user yang bisa melihat salah satu modul', function () {
    $role = Role::factory()->create(['hak_akses' => [Permission::Export->value]]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('peta.index'))->assertForbidden();
    $this->actingAs($user)->get(route('peta.data'))->assertForbidden();
});

it('menampilkan halaman peta dan memiliki berkas batas wilayah yang valid', function () {
    $this->actingAs(User::factory()->create())->get(route('peta.index'))->assertOk()->assertSee('petaSebaran');

    $geo = json_decode(file_get_contents(public_path('assets/data/ternate-desa.geojson')), true);
    expect($geo['type'])->toBe('FeatureCollection');
    expect(count($geo['features']))->toBeGreaterThan(50);
    expect($geo['features'][0]['properties'])->toHaveKeys(['kec', 'desa', 'key']);
})->skip(fn () => ! file_exists(public_path('assets/data/ternate-desa.geojson')), 'Berkas batas wilayah tidak disertakan di repositori (lisensi).');
