<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Field tambahan agar selaras dengan ePPGBM: wilayah kerja, cara ukur, Z-Score BB/U,
     * kenaikan berat badan, vitamin A, KPSP, buku KIA, kelas ibu balita, dan MBG.
     */
    public function up(): void
    {
        Schema::table('anaks', function (Blueprint $table) {
            $table->string('puskesmas')->nullable()->after('desa_kelurahan_id');
            $table->string('posyandu')->nullable()->after('puskesmas');
            $table->string('rt', 5)->nullable()->after('alamat');
            $table->string('rw', 5)->nullable()->after('rt');
        });

        Schema::table('pengukurans', function (Blueprint $table) {
            $table->string('cara_ukur', 20)->nullable()->after('tempat_pengukuran');
            $table->decimal('zscore_bb_u', 5, 2)->nullable()->after('zscore_tb_u');
            $table->boolean('naik_berat_badan')->nullable()->after('zscore_bb_tb');
        });

        Schema::table('riwayat_kesehatans', function (Blueprint $table) {
            $table->boolean('memiliki_buku_kia')->default(false);
            $table->boolean('ikut_kelas_ibu_balita')->default(false);
            $table->boolean('penerima_mbg')->default(false);
            $table->unsignedTinyInteger('jumlah_vitamin_a')->nullable();
            $table->string('hasil_kpsp', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_kesehatans', function (Blueprint $table) {
            $table->dropColumn(['memiliki_buku_kia', 'ikut_kelas_ibu_balita', 'penerima_mbg', 'jumlah_vitamin_a', 'hasil_kpsp']);
        });

        Schema::table('pengukurans', function (Blueprint $table) {
            $table->dropColumn(['cara_ukur', 'zscore_bb_u', 'naik_berat_badan']);
        });

        Schema::table('anaks', function (Blueprint $table) {
            $table->dropColumn(['puskesmas', 'posyandu', 'rt', 'rw']);
        });
    }
};
