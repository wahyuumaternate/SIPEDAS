<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data dari ePPGBM tidak memuat No. KK (NIK pun tersensor), sehingga No. KK anak boleh kosong
     * dan dilengkapi petugas kemudian. Form pendataan tetap mewajibkannya.
     */
    public function up(): void
    {
        Schema::table('anaks', function (Blueprint $table) {
            $table->string('nomor_kk', 16)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('anaks', function (Blueprint $table) {
            $table->string('nomor_kk', 16)->nullable(false)->change();
        });
    }
};
