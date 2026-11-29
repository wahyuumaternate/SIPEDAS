<?php

use App\Models\Anak;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\Pengukuran;
use App\Models\Role;
use App\Models\User;
use App\Notifications\DataBaruMenungguVerifikasi;
use App\Notifications\DataPerluPerbaikan;
use App\Permission;

it('memberi notifikasi ke petugas saat data dikembalikan untuk diperbaiki', function () {
    $petugas = User::factory()->create();
    $keluarga = Keluarga::factory()->dalamVerifikasi()->create(['petugas_id' => $petugas->id]);

    $this->actingAs(User::factory()->create())
        ->post(route('kemiskinan.verifikasi.store', $keluarga), ['status' => 'perlu_perbaikan', 'catatan' => 'NIK salah'])
        ->assertRedirect();

    $notif = $petugas->notifications()->sole();
    expect($notif->type)->toBe(DataPerluPerbaikan::class);
    expect($notif->data['pesan'])->toBe('NIK salah');

    $this->actingAs($petugas)->get(route('notifikasi.buka', $notif->id))->assertRedirect(route('kemiskinan.show', $keluarga));
    expect($petugas->unreadNotifications()->count())->toBe(0);
});

it('hanya memberi notifikasi data baru ke verifikator di wilayah yang sama', function () {
    $keluarga = Keluarga::factory()->create();
    $role = Role::factory()->create(['slug' => 'admin-kecamatan', 'hak_akses' => [Permission::KemiskinanVerify->value]]);
    $sewilayah = User::factory()->create(['role_id' => $role->id, 'kecamatan_id' => $keluarga->kecamatan_id]);
    $lain = User::factory()->create(['role_id' => $role->id, 'kecamatan_id' => Kecamatan::factory()->create()->id]);

    DataBaruMenungguVerifikasi::kirim($keluarga, 'Budi', 'kemiskinan', Permission::KemiskinanVerify->value, '/x');

    expect($sewilayah->notifications()->count())->toBe(1);
    expect($lain->notifications()->count())->toBe(0);
});

it('mencari di kedua modul dan langsung membuka bila hasilnya tunggal', function () {
    $user = User::factory()->create();
    $keluarga = Keluarga::factory()->create(['nomor_kk' => '7171999900001111']);

    $this->actingAs($user)->get(route('pencarian', ['q' => '7171999900001111']))
        ->assertRedirect(route('kemiskinan.show', $keluarga));

    Anak::factory()->create(['nama_anak' => 'Zahra Uji', 'nomor_kk' => '7171999900002222']);
    Anak::factory()->create(['nama_anak' => 'Zahra Dua', 'nomor_kk' => '7171999900003333']);

    $this->actingAs($user)->get(route('pencarian', ['q' => 'Zahra']))
        ->assertOk()->assertSee('Zahra Uji')->assertSee('Zahra Dua');
});

it('menampilkan grafik pertumbuhan dan panel perlu tindakan', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create(['tanggal_lahir' => now()->subMonths(10)]);
    Pengukuran::factory()->create(['anak_id' => $anak->id]);
    Keluarga::factory()->create(['petugas_id' => $user->id, 'status_data' => 'perlu_perbaikan', 'nama_kepala_keluarga' => 'Pak Perbaiki']);

    $this->actingAs($user)->get(route('stunting.show', $anak))->assertOk()->assertSee('grafikTbU');
    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Pak Perbaiki');
});
