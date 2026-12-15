<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cutis')->cascadeOnDelete();
            $table->string('nama_sub_cuti');
            $table->unsignedInteger('durasi_default')->nullable();
            $table->boolean('memotong_saldo')->nullable();
            $table->boolean('butuh_surat_dokter')->default(false);
            $table->boolean('apakah_wajib_dokumen')->default(false);
            $table->string('khusus_gender', 20)->nullable();
            $table->string('keterangan_opsional')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_cutis');
    }
};
