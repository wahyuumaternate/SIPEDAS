<?php

use App\Models\Anak;
use App\Models\DraftFormulir;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\KepesertaanProgram;
use App\Models\Pengukuran;
use App\Models\Role;
use App\Models\User;
use App\Permission;
use App\Services\AntropometriWho;

function userDashboard(array $permissions): User
{
    $role = Role::factory()->create(['slug' => fake()->unique()->slug(2), 'hak_akses' => $permissions]);

    return User::factory()->create(['role_id' => $role->id]);
}

it('menampilkan dashboard tanpa data dummy ketika database kosong', function () {
    $user = userDashboard([Permission::KemiskinanView->value, Permission::StuntingView->value]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    expect($response->viewData('kemiskinanStats')['total_keluarga'])->toBe(0);
    expect($response->viewData('stuntingStats')['total_anak'])->toBe(0);
    $response->assertDontSee('Abdul Rasyid');
    $response->assertDontSee('Fatimah Az-Zahra');
});

it('menyembunyikan tab kemiskinan untuk user tanpa hak lihat kemiskinan', function () {
    $user = userDashboard([Permission::StuntingView->value]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    expect($response->viewData('bisaLihatKemiskinan'))->toBeFalse();
    $response->assertDontSee('Keluarga Berdasarkan Kecamatan');
    $response->assertSee('Anak Berdasarkan Kecamatan');
});

it('menampilkan pesan tidak ada akses jika user tidak punya hak lihat sama sekali', function () {
    $user = userDashboard([]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('belum memiliki hak akses');
});

it('menghitung statistik kemiskinan sesuai data asli di database', function () {
    $user = userDashboard([Permission::KemiskinanView->value, Permission::StuntingView->value]);
    Keluarga::factory()->create(['status_data' => 'valid', 'jumlah_anggota_keluarga' => 3]);
    Keluarga::factory()->dalamVerifikasi()->create(['jumlah_anggota_keluarga' => 4]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $stats = $response->viewData('kemiskinanStats');
    expect($stats['total_keluarga'])->toBe(2);
    expect($stats['total_anggota'])->toBe(7);
    expect($stats['valid'])->toBe(1);
    expect($stats['sedang_diverifikasi'])->toBe(1);
});

it('menerapkan filter kecamatan pada statistik dashboard', function () {
    $user = userDashboard([Permission::KemiskinanView->value, Permission::StuntingView->value]);
    $kecamatanA = Kecamatan::factory()->create();
    $kecamatanB = Kecamatan::factory()->create();
    Keluarga::factory()->create(['kecamatan_id' => $kecamatanA->id]);
    Keluarga::factory()->create(['kecamatan_id' => $kecamatanB->id]);

    $response = $this->actingAs($user)->get(route('dashboard', ['kecamatan_id' => $kecamatanA->id]));

    expect($response->viewData('kemiskinanStats')['total_keluarga'])->toBe(1);
});

it('merekap kepesertaan program hanya untuk status penerima di dashboard', function () {
    $user = userDashboard([Permission::KemiskinanView->value]);
    $keluarga = Keluarga::factory()->create();
    KepesertaanProgram::factory()->create(['keluarga_id' => $keluarga->id, 'nama_program' => 'PKH', 'status_penerima' => 'penerima']);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertSee('PKH');
});

it('merekap jenis kelamin dan kategori stunting di dashboard', function () {
    $user = userDashboard([Permission::StuntingView->value]);
    Anak::factory()->create(['jenis_kelamin' => 'laki-laki']);

    $response = $this->actingAs($user)->get(route('dashboard'));

    expect($response->viewData('rekapJenisKelamin')->pluck('label'))->toContain('laki-laki');
});

it('menampilkan KPI pimpinan hanya untuk user yang melihat tanpa menginput data', function () {
    $role = Role::factory()->create(['slug' => 'viewer-pimpinan', 'hak_akses' => [
        Permission::KemiskinanView->value, Permission::StuntingView->value, Permission::Export->value,
    ]]);
    $pimpinan = User::factory()->create(['role_id' => $role->id]);

    $anak = Anak::factory()->create(['status_pemantauan' => 'aktif']);
    Pengukuran::factory()->create(['anak_id' => $anak->id, 'hasil_kategori' => 'stunting_sedang']);
    Keluarga::factory()->create(['status_dtsen' => 'aktif', 'desil' => 1]);

    $respons = $this->actingAs($pimpinan)->get(route('dashboard'))->assertOk();
    $kpi = $respons->viewData('kpiPimpinan');

    expect($kpi['kpi']['prevalensi']['nilai'])->toBe(100.0);
    expect($kpi['kpi']['desil12']['nilai'])->toBe(100.0);
    expect($kpi['tren'])->toHaveCount(6);
    expect($kpi['desaTertinggi']->first()->persen)->toBe(100.0);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->viewData('kpiPimpinan');
    expect($this->actingAs(User::factory()->create())->get(route('dashboard'))->viewData('kpiPimpinan'))->toBeNull();
});

it('menampilkan rekap status gizi pengukuran terakhir pada dashboard stunting', function () {
    $user = User::factory()->create();
    foreach (['gizi_baik', 'gizi_baik', 'gizi_buruk', 'risiko_gizi_lebih'] as $status) {
        Pengukuran::factory()->create(['anak_id' => Anak::factory(), 'status_gizi' => $status]);
    }

    $rekap = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('rekapStatusGizi')->pluck('jumlah', 'label');

    expect($rekap->all())->toBe(['Gizi Baik' => 2, 'Gizi Kurang' => 0, 'Gizi Buruk' => 1, 'Risiko Gizi Lebih' => 1, 'Gizi Lebih' => 0]);
});

it('memetakan z-score BB/TB ke lima status gizi', function () {
    $who = new AntropometriWho;

    expect(array_map($who->statusGizi(...), [-3.5, -2.5, 0, 1.5, 2.5]))
        ->toBe(['gizi_buruk', 'gizi_kurang', 'gizi_baik', 'risiko_gizi_lebih', 'gizi_lebih']);
});

it('menautkan draft di perlu tindakan langsung ke formulir yang dipulihkan', function () {
    $user = User::factory()->create();
    $keluarga = Keluarga::factory()->create();
    DraftFormulir::factory()->create(['user_id' => $user->id, 'kunci' => 'stunting.create']);
    DraftFormulir::factory()->create(['user_id' => $user->id, 'kunci' => "kemiskinan.edit.{$keluarga->id}"]);
    DraftFormulir::factory()->create(['user_id' => $user->id, 'kunci' => 'kemiskinan.edit.999999']);

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSee(route('stunting.create', ['lanjutkan' => 1]), false)
        ->assertSee(route('kemiskinan.edit', [$keluarga, 'lanjutkan' => 1]));

    expect($response->viewData('perluTindakan')['draft'])->toHaveCount(2);
});

it('menampilkan keadaan beres bila tidak ada yang perlu ditindak', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Semua sudah beres');
});
