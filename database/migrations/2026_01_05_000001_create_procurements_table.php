<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurements', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 10)->index();
            $table->string('nomor_pengajuan', 100)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_pengajuan');
            $table->string('priority', 100)->default('Normal');

            // Atribut khusus CAR (Cash Advance Request)
            $table->text('alasan_pembelian')->nullable();
            $table->text('note_explanation')->nullable();
            $table->string('receiving_account', 255)->nullable();

            // Atribut khusus MPR (Material/Service Procurement Request)
            $table->string('department', 100)->nullable();
            $table->string('delivery_point', 150)->nullable();
            $table->date('latest_mpr_date')->nullable();
            $table->text('keperluan_urgensi')->nullable();
            $table->string('dokumen_pendukung_path')->nullable();
            $table->string('dokumen_pendukung_original_name')->nullable();

            // Alur Pengajuan Manual -> Cetak -> Upload Scan TTD Pimpinan -> Verifikasi HRD
            $table->string('status', 40)->default('menunggu_upload_ttd')->index();
            $table->string('scan_dokumen_path')->nullable();
            $table->string('scan_dokumen_original_name')->nullable();
            $table->timestamp('scan_uploaded_at')->nullable();
            $table->timestamp('submitted_to_hrd_at')->nullable();

            $table->boolean('ttd_pimpinan_verified')->default(false);
            $table->foreignId('hrd_validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hrd_approved_at')->nullable();
            $table->timestamp('hrd_rejected_at')->nullable();
            $table->text('catatan_hrd')->nullable();
            $table->text('catatan_penolakan')->nullable();

            // Tahap 1 validasi CAR ("Diketahui") & target Finance
            $table->foreignId('known_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('known_at')->nullable();
            $table->text('known_note')->nullable();
            $table->foreignId('assigned_finance_id')->nullable()->constrained('users')->nullOnDelete();

            // Tahap 2 pencairan CAR oleh Finance
            $table->foreignId('finance_validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finance_disbursed_at')->nullable();
            $table->text('finance_note')->nullable();
            $table->string('bukti_transfer_path')->nullable();
            $table->string('bukti_transfer_original_name')->nullable();

            // Pemrosesan MPR oleh Procurement & Status PO
            $table->foreignId('procurement_validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('procurement_processed_at')->nullable();
            $table->string('po_number', 100)->nullable();
            $table->timestamp('po_issued_at')->nullable();
            $table->timestamp('mpr_completed_at')->nullable();
            $table->text('procurement_note')->nullable();

            $table->timestamps();

            $table->index(['tipe', 'user_id', 'status'], 'idx_procurements_tipe_user_status');
            $table->index(['tipe', 'status'], 'idx_procurements_tipe_status');
            $table->index(['tipe', 'status', 'assigned_finance_id'], 'idx_procurements_tipe_status_finance');
            $table->index('po_number', 'idx_procurements_po_number');
        });

        Schema::create('procurement_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained('procurements')->cascadeOnDelete();
            $table->string('nama_barang', 255);
            $table->text('keterangan_item')->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('satuan', 50)->default('PCS');
            $table->decimal('estimasi_harga', 15, 2)->default(0);
            $table->decimal('ongkir', 15, 2)->default(0);
            $table->decimal('total_harga', 15, 2)->default(0);
            $table->string('dokumen_nota_path')->nullable();
            $table->string('dokumen_nota_original_name')->nullable();
            $table->timestamps();

            $table->index('procurement_id', 'idx_procurement_details_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_details');
        Schema::dropIfExists('procurements');
    }
};
