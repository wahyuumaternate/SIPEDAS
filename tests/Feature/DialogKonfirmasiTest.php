<?php

use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Support\Facades\File;

it('tidak memakai dialog bawaan peramban di view maupun skrip aplikasi', function () {
    $berkas = collect(File::allFiles(resource_path('views')))
        ->merge(File::files(public_path('assets/js')))
        ->reject(fn ($file) => str_ends_with($file->getFilename(), '.min.js'));

    $pelanggar = $berkas
        ->filter(fn ($file) => preg_match('/(?<![\w.])(window\.)?(alert|confirm|prompt)\(\s*[\'"`{$]/', $file->getContents()))
        ->map(fn ($file) => $file->getFilename());

    expect($pelanggar->values()->all())->toBe([]);
});

it('memasang dialog aplikasi dan atribut konfirmasi pada aksi hapus', function () {
    Kecamatan::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('master.wilayah.index'))
        ->assertOk()
        ->assertSee('assets/js/dialog.js', false)
        ->assertSee('assets/css/dialog.css', false)
        ->assertSee('data-konfirmasi-judul="Hapus kecamatan?"', false);
});
