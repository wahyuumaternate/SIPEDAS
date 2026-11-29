<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot desil keluarga per periode (triwulan), mis. "2026-TW4".
     */
    public function up(): void
    {
        Schema::create('riwayat_desils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('keluargas')->cascadeOnDelete();
            $table->string('periode', 10);
            $table->unsignedTinyInteger('desil')->nullable();
            $table->timestamp('dicatat_pada')->useCurrent();
            $table->timestamps();

            $table->unique(['keluarga_id', 'periode']);
            $table->index('periode');
        });

        $periode = now()->year.'-TW'.now()->quarter;
        DB::table('keluargas')->whereNotNull('desil')->orderBy('id')->each(function ($k) use ($periode) {
            DB::table('riwayat_desils')->insert([
                'keluarga_id' => $k->id, 'periode' => $periode, 'desil' => $k->desil,
                'dicatat_pada' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_desils');
    }
};
