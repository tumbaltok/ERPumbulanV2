<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saldo_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cutis')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('kuota_awal')->default(12);
            $table->unsignedInteger('sisa_saldo')->default(12);
            $table->timestamps();

            $table->unique(['user_id', 'jenis_cuti_id', 'tahun'], 'saldo_user_jenis_tahun_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldo_cutis');
    }
};
