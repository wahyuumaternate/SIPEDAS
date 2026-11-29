<?php

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\Kecamatan;
use App\Models\User;
use App\Services\AntropometriWho;

it('menambahkan record pengukuran baru tanpa menimpa data lama', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create(['tanggal_lahir' => now()->subMonths(12)]);
    $anak->pengukurans()->create([
        'tanggal_pengukuran' => now()->subMonths(1),
        'berat_badan' => 8.0,
        'panjang_tinggi_badan' => 70,
        'petugas_pengukur_id' => $user->id,
    ]);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'),
        'berat_badan' => 8.5,
        'panjang_tinggi_badan' => 72,
    ])->assertRedirect();

    expect($anak->pengukurans()->count())->toBe(2);
    expect((float) $anak->pengukurans()->orderBy('tanggal_pengukuran')->first()->berat_badan)->toBe(8.0);
});

it('menghitung usia saat pengukuran secara otomatis', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create(['tanggal_lahir' => now()->subMonths(20)]);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'),
        'berat_badan' => 10,
        'panjang_tinggi_badan' => 80,
    ]);

    expect($anak->pengukurans()->latest()->first()->usia_saat_pengukuran_bulan)->toBe(20);
});

it('menghapus record pengukuran', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create();
    $pengukuran = $anak->pengukurans()->create([
        'tanggal_pengukuran' => now(),
        'berat_badan' => 9,
        'panjang_tinggi_badan' => 75,
        'petugas_pengukur_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->delete(route('stunting.pengukuran.destroy', [$anak, $pengukuran]))
        ->assertRedirect();

    expect($anak->pengukurans()->count())->toBe(0);
});

it('menghitung z-score serta kategori stunting dan status gizi otomatis dari standar WHO', function () {
    $user = User::factory()->create();
    // Laki-laki 12 bulan: median TB/U WHO ± 75,7 cm, median BB/PB ± 9,6 kg pada 75,7 cm.
    $anak = Anak::factory()->create(['jenis_kelamin' => 'laki-laki', 'tanggal_lahir' => now()->subMonths(12)]);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'),
        'berat_badan' => 9.6,
        'panjang_tinggi_badan' => 75.7,
    ]);
    $normal = $anak->pengukurans()->latest('id')->first();
    expect($normal->hasil_kategori)->toBe('normal');
    expect($normal->status_gizi)->toBe('gizi_baik');
    expect(abs((float) $normal->zscore_tb_u))->toBeLessThan(0.3);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'),
        'berat_badan' => 6.5,
        'panjang_tinggi_badan' => 66,
    ]);
    $buruk = $anak->pengukurans()->latest('id')->first();
    expect($buruk->hasil_kategori)->toBe('stunting_berat');
    expect($buruk->status_gizi)->toBe('gizi_baik');
    expect((float) $buruk->zscore_tb_u)->toBeLessThan(-3.0);
});

it('mengabaikan kategori manual dan mengosongkan hasil bila anak di luar rentang 0-60 bulan', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create(['tanggal_lahir' => now()->subYears(8)]);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'),
        'berat_badan' => 20,
        'panjang_tinggi_badan' => 115,
        'hasil_kategori' => 'stunting_berat',
    ]);

    $p = $anak->pengukurans()->latest('id')->first();
    expect($p->hasil_kategori)->toBeNull();
    expect($p->zscore_tb_u)->toBeNull();
});

it('menghitung z-score BB/U, status BB/U, dan penanda naik berat badan otomatis', function () {
    $user = User::factory()->create();
    $anak = Anak::factory()->create(['jenis_kelamin' => 'perempuan', 'tanggal_lahir' => now()->subMonths(12)]);

    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->subMonth()->format('Y-m-d'), 'berat_badan' => 8.0, 'panjang_tinggi_badan' => 72,
    ]);
    $this->actingAs($user)->post(route('stunting.pengukuran.store', $anak), [
        'tanggal_pengukuran' => now()->format('Y-m-d'), 'berat_badan' => 6.0, 'panjang_tinggi_badan' => 74,
    ]);

    [$pertama, $kedua] = $anak->pengukurans()->orderBy('tanggal_pengukuran')->get()->all();

    expect($pertama->naik_berat_badan)->toBeNull();
    expect($kedua->naik_berat_badan)->toBeFalse();
    expect($kedua->status_bb_u)->toBe('bb_sangat_kurang');
    expect((float) $kedua->zscore_bb_u)->toBeLessThan(-3.0);
    expect((float) $pertama->zscore_bb_u)->toBeGreaterThan(-2.0);
});

it('menerapkan koreksi WHO pada cara ukur yang tidak sesuai umur', function () {
    $who = new AntropometriWho;

    expect($who->koreksiTinggi(75.0, 12, 'berdiri'))->toBe(75.7);
    expect($who->koreksiTinggi(90.0, 30, 'terlentang'))->toBe(89.3);
    expect($who->koreksiTinggi(75.0, 12, 'terlentang'))->toBe(75.0);
    expect($who->koreksiTinggi(75.0, 12, null))->toBe(75.0);
});

it('menyimpan field tambahan ePPGBM saat pendataan anak', function () {
    $user = User::factory()->create();
    $kecamatan = Kecamatan::factory()->create();
    $desa = DesaKelurahan::factory()->create(['kecamatan_id' => $kecamatan->id]);

    $this->actingAs($user)->post(route('stunting.store'), [
        'nomor_kk' => '7171000000000001', 'nama_anak' => 'Ani', 'jenis_kelamin' => 'perempuan',
        'tempat_lahir' => 'Ternate', 'tanggal_lahir' => now()->subMonths(18)->format('Y-m-d'),
        'alamat' => 'Jl. A', 'rt' => '001', 'rw' => '002', 'puskesmas' => 'Kalumata', 'posyandu' => 'Melati',
        'kecamatan_id' => $kecamatan->id, 'desa_kelurahan_id' => $desa->id,
        'orang_tua' => ['nama_ayah_lengkap' => 'Ayah', 'nama_ibu_lengkap' => 'Ibu'],
        'riwayat_kelahiran' => ['tempat_lahir' => 'Puskesmas'],
        'pengukuran' => ['tanggal_pengukuran' => now()->format('Y-m-d'), 'berat_badan' => 9.5, 'panjang_tinggi_badan' => 76, 'cara_ukur' => 'berdiri'],
        'riwayat_kesehatan' => ['memiliki_buku_kia' => 1, 'ikut_kelas_ibu_balita' => 1, 'jumlah_vitamin_a' => 2, 'hasil_kpsp' => 'sesuai'],
    ])->assertSessionHasNoErrors();

    $anak = Anak::with(['riwayatKesehatan', 'pengukurans'])->sole();
    expect([$anak->rt, $anak->rw, $anak->puskesmas, $anak->posyandu])->toBe(['001', '002', 'Kalumata', 'Melati']);
    expect($anak->riwayatKesehatan->memiliki_buku_kia)->toBeTrue();
    expect($anak->riwayatKesehatan->penerima_mbg)->toBeFalse();
    expect([$anak->riwayatKesehatan->jumlah_vitamin_a, $anak->riwayatKesehatan->hasil_kpsp])->toBe([2, 'sesuai']);
    expect($anak->pengukurans->first()->cara_ukur)->toBe('berdiri');
});
