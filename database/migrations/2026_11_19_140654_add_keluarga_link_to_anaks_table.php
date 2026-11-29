<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautan permanen anak ke keluarga (modul Kemiskinan) berdasarkan No. KK.
     */
    public function up(): void
    {
        Schema::table('anaks', function (Blueprint $table) {
            $table->foreignId('keluarga_id')->nullable()->after('nomor_kk')->constrained('keluargas')->nullOnDelete();
            $table->foreignId('anggota_keluarga_id')->nullable()->after('keluarga_id')->constrained('anggota_keluargas')->nullOnDelete();
        });

        // Hubungkan data anak yang sudah ada ke keluarga dengan No. KK yang sama (data terbaru).
        DB::table('anaks')->whereNull('keluarga_id')->orderBy('id')->each(function ($anak) {
            $keluargaId = DB::table('keluargas')->whereNull('deleted_at')
                ->where('nomor_kk', $anak->nomor_kk)->orderByDesc('id')->value('id');

            if ($keluargaId) {
                DB::table('anaks')->where('id', $anak->id)->update(['keluarga_id' => $keluargaId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('anaks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anggota_keluarga_id');
            $table->dropConstrainedForeignId('keluarga_id');
        });
    }
};
