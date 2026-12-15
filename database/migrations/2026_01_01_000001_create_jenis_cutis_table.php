<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_cutis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_cuti')->unique();
            $table->string('name_cuti');
            $table->unsignedInteger('kuota_default')->nullable();
            $table->boolean('memotong_saldo')->default(false);
            $table->boolean('butuh_surat_dokter')->default(false);
            $table->boolean('apakah_wajib_dokumen')->default(false);
            $table->string('khusus_gender', 20)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_cutis');
    }
};
