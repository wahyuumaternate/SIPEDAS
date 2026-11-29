<?php

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\ImporBerkas;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\Role;
use App\Models\User;
use App\Permission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->kecamatan = Kecamatan::factory()->create(['nama' => 'Ternate Utara']);
    $this->desa = DesaKelurahan::factory()->create(['kecamatan_id' => $this->kecamatan->id, 'nama' => 'Dufa-Dufa']);
    $role = Role::factory()->create(['slug' => 'pengimpor', 'hak_akses' => [Permission::Import->value]]);
    $this->user = User::factory()->create(['role_id' => $role->id]);
});

function berkasCsv(array $baris): UploadedFile
{
    $isi = implode("\n", array_map(fn ($b) => implode(',', $b), $baris));

    return UploadedFile::fake()->createWithContent('data.csv', $isi);
}

$headerDtsen = ['nomor_kk', 'nik_kepala_keluarga', 'nama_kepala_keluarga', 'alamat', 'rt', 'rw', 'kecamatan', 'desa_kelurahan', 'desil', 'nomor_hp', 'jumlah_anggota'];

it('menolak impor tanpa hak akses', function () {
    $tanpaHak = User::factory()->create(['role_id' => Role::factory()->create(['hak_akses' => [Permission::KemiskinanView->value]])->id]);

    $this->actingAs($tanpaHak)->get(route('impor.index'))->assertForbidden();
});

it('memvalidasi per baris, menandai duplikat dan wilayah salah, lalu menyimpan yang valid', function () use ($headerDtsen) {
    Keluarga::factory()->create(['nomor_kk' => '7171000000000002']);

    $file = berkasCsv([
        $headerDtsen,
        ['7171000000000001', '7171000000000011', 'Budi', 'Jl. A', '1', '2', 'Ternate Utara', 'Dufa-Dufa', '3', '0812', '4'],
        ['7171000000000002', '7171000000000012', 'Sudah Ada', 'Jl. B', '1', '2', 'Ternate Utara', 'Dufa-Dufa', '3', '', '4'],
        ['7171000000000003', '7171000000000013', 'Salah Wilayah', 'Jl. C', '1', '2', 'Tidak Ada', 'X', '3', '', '4'],
        ['7171000000000001', '7171000000000014', 'Dobel Di File', 'Jl. D', '1', '2', 'Ternate Utara', 'Dufa-Dufa', '3', '', '4'],
    ]);

    $this->actingAs($this->user)->post(route('impor.store'), ['tipe' => 'dtsen', 'berkas' => $file])->assertRedirect();

    $berkas = ImporBerkas::sole();
    expect([$berkas->total_baris, $berkas->baris_valid, $berkas->baris_galat, $berkas->status])->toBe([4, 1, 3, 'pratinjau']);
    expect(Keluarga::where('nomor_kk', '7171000000000001')->exists())->toBeFalse();
    Storage::disk('local')->assertExists($berkas->path_galat);

    $this->actingAs($this->user)->post(route('impor.proses', $berkas))->assertRedirect();

    $keluarga = Keluarga::where('nomor_kk', '7171000000000001')->sole();
    expect($berkas->fresh()->status)->toBe('selesai');
    expect($berkas->fresh()->baris_tersimpan)->toBe(1);
    expect([$keluarga->desil, $keluarga->kecamatan_id, $keluarga->petugas_id])->toBe([3, $this->kecamatan->id, $this->user->id]);
});

it('mengimpor data anak beserta pengukuran dan menghitung status gizi otomatis', function () {
    $file = berkasCsv([
        ['nomor_kk', 'nik_anak', 'nama_anak', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu', 'alamat', 'kecamatan', 'desa_kelurahan', 'nomor_hp_orang_tua', 'tanggal_ukur', 'berat_badan', 'tinggi_badan'],
        ['7171000000000001', '', 'Ani', 'P', 'Ternate', now()->subMonths(12)->format('Y-m-d'), 'Ayah', 'Ibu', 'Jl. A', 'Ternate Utara', 'Dufa-Dufa', '', now()->format('Y-m-d'), '9', '74'],
        ['7171000000000001', '', 'Rusak', 'X', 'Ternate', 'bukan-tanggal', 'Ayah', 'Ibu', 'Jl. A', 'Ternate Utara', 'Dufa-Dufa', '', '', '', ''],
    ]);

    $this->actingAs($this->user)->post(route('impor.store'), ['tipe' => 'eppgbm', 'berkas' => $file]);
    $berkas = ImporBerkas::sole();
    expect([$berkas->baris_valid, $berkas->baris_galat])->toBe([1, 1]);

    $this->actingAs($this->user)->post(route('impor.proses', $berkas));

    $anak = Anak::with('pengukurans')->sole();
    expect($anak->jenis_kelamin)->toBe('perempuan');
    expect($anak->pengukurans)->toHaveCount(1);
    expect($anak->pengukurans->first()->hasil_kategori)->not->toBeNull();
});

it('menyediakan template impor', function () {
    $this->actingAs($this->user)->get(route('impor.template', 'dtsen'))->assertOk();
    $this->actingAs($this->user)->get(route('impor.template', 'lain'))->assertNotFound();
});
