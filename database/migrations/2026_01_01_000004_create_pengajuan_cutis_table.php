<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_cutis', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengajuan')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cutis');
            $table->foreignId('sub_cuti_id')->nullable()->constrained('sub_cutis')->nullOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedInteger('total_hari');
            $table->boolean('tunjangan_cuti')->nullable();
            $table->text('alasan_cuti');
            $table->foreignId('approver_level_1_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_level_2_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('menunggu_upload_ttd')->index();
            $table->string('scan_dokumen_path')->nullable();
            $table->string('scan_dokumen_original_name')->nullable();
            $table->timestamp('scan_uploaded_at')->nullable();
            $table->timestamp('submitted_to_hrd_at')->nullable();
            $table->boolean('ttd_atasan_verified')->default(false);
            $table->foreignId('hrd_validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hrd_approved_at')->nullable();
            $table->timestamp('hrd_rejected_at')->nullable();
            $table->text('catatan_hrd')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->boolean('is_saldo_deducted')->default(false);
            $table->unsignedInteger('saldo_tahun_lalu_snapshot')->nullable();
            $table->unsignedInteger('saldo_tahun_berjalan_snapshot')->nullable();
            $table->unsignedInteger('outstanding_snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cutis');
    }
};
