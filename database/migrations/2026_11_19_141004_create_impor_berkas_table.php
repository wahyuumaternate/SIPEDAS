<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('tipe', ['dtsen', 'eppgbm']);
            $table->string('nama_file');
            $table->string('path');
            $table->string('path_galat')->nullable();
            $table->enum('status', ['pratinjau', 'antri', 'diproses', 'selesai', 'gagal'])->default('pratinjau');
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('baris_valid')->default(0);
            $table->unsignedInteger('baris_galat')->default(0);
            $table->unsignedInteger('baris_tersimpan')->default(0);
            $table->json('contoh_galat')->nullable();
            $table->text('pesan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impor_berkas');
    }
};
