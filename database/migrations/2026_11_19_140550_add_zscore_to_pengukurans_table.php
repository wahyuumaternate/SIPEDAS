<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Z-Score TB/U dan BB/TB hasil perhitungan otomatis standar WHO.
     */
    public function up(): void
    {
        Schema::table('pengukurans', function (Blueprint $table) {
            $table->decimal('zscore_tb_u', 5, 2)->nullable()->after('status_bb_u');
            $table->decimal('zscore_bb_tb', 5, 2)->nullable()->after('zscore_tb_u');
        });
    }

    public function down(): void
    {
        Schema::table('pengukurans', function (Blueprint $table) {
            $table->dropColumn(['zscore_tb_u', 'zscore_bb_tb']);
        });
    }
};
