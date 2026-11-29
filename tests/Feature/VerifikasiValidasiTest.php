<?php

use App\Models\Anak;
use App\Models\Keluarga;
use App\Models\Role;
use App\Models\User;
use App\Permission;

function userVerifikasi(array $permissions): User
{
    $role = Role::factory()->create(['slug' => fake()->unique()->slug(2), 'hak_akses' => $permissions]);

    return User::factory()->create(['role_id' => $role->id]);
}

it('menolak akses antrian verifikasi untuk user tanpa hak verifikasi modul tersebut', function () {
    $petugas = userVerifikasi([Permission::KemiskinanCreate->value, Permission::StuntingVerify->value]);

    $this->actingAs($petugas)->get(route('kemiskinan.verifikasi.index'))->assertForbidden();
});

it('menampilkan hanya antrian kemiskinan pada menu verifikasi kemiskinan', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanVerify->value, Permission::StuntingVerify->value]);
    Keluarga::factory()->dalamVerifikasi()->create();
    Anak::factory()->dalamVerifikasi()->create();

    $response = $this->actingAs($verifikator)->get(route('kemiskinan.verifikasi.index'));

    $response->assertOk();
    expect($response->viewData('lihatKemiskinan'))->toBeTrue();
    expect($response->viewData('lihatStunting'))->toBeFalse();
    expect($response->viewData('antrianKemiskinan')->total())->toBe(1);
    expect($response->viewData('antrianStunting'))->toBeNull();
});

it('menampilkan hanya antrian stunting pada menu verifikasi stunting', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanVerify->value, Permission::StuntingVerify->value]);
    Keluarga::factory()->dalamVerifikasi()->create();
    Anak::factory()->dalamVerifikasi()->create();

    $response = $this->actingAs($verifikator)->get(route('stunting.verifikasi.index'));

    $response->assertOk();
    expect($response->viewData('lihatStunting'))->toBeTrue();
    expect($response->viewData('antrianKemiskinan'))->toBeNull();
    expect($response->viewData('antrianStunting')->total())->toBe(1);
});

it('menerapkan filter status pada antrian verifikasi', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanVerify->value]);
    $keluargaDikirim = Keluarga::factory()->dalamVerifikasi()->create();
    Keluarga::factory()->create(['status_data' => 'valid']);

    $response = $this->actingAs($verifikator)
        ->get(route('kemiskinan.verifikasi.index', ['status_data' => 'dalam_verifikasi']));

    expect($response->viewData('antrianKemiskinan')->total())->toBe(1);
    expect($response->viewData('antrianKemiskinan')->first()->id)->toBe($keluargaDikirim->id);
});

it('menampilkan menu verifikasi di sidebar masing-masing modul dan tanpa menu terpisah', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanView->value, Permission::KemiskinanVerify->value, Permission::StuntingView->value, Permission::StuntingVerify->value]);

    $html = $this->actingAs($verifikator)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain(route('kemiskinan.verifikasi.index'))
        ->toContain(route('stunting.verifikasi.index'))
        ->not->toContain('Verifikasi &amp; Validasi');
});

it('menyetujui data terpilih secara massal dan mencatat riwayat', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanVerify->value]);
    $dikirim = Keluarga::factory()->dalamVerifikasi()->create();
    $final = Keluarga::factory()->create(['status_data' => 'perlu_perbaikan']);

    $this->actingAs($verifikator)
        ->post(route('verifikasi-validasi.massal'), ['tipe' => 'kemiskinan', 'ids' => [$dikirim->id, $final->id]])
        ->assertRedirect();

    expect($dikirim->fresh()->status_data)->toBe('valid');
    expect($final->fresh()->status_data)->toBe('perlu_perbaikan');
    $this->assertDatabaseHas('verifikasi_kemiskinans', ['keluarga_id' => $dikirim->id, 'status' => 'valid']);
});

it('menolak persetujuan massal tanpa hak verifikasi untuk tipe tersebut', function () {
    $verifikator = userVerifikasi([Permission::KemiskinanVerify->value]);
    $anak = Anak::factory()->dalamVerifikasi()->create();

    $this->actingAs($verifikator)
        ->post(route('verifikasi-validasi.massal'), ['tipe' => 'stunting', 'ids' => [$anak->id]])
        ->assertForbidden();
});
