<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'atasan_langsung_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('atasan_langsung_id');
            });
        }

        if (Schema::hasColumn('users', 'atasan_dua_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('atasan_dua_id');
            });
        }

        if (Schema::hasColumn('pengajuan_cutis', 'approver_level_1_id')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table) {
                $table->dropConstrainedForeignId('approver_level_1_id');
            });
        }

        if (Schema::hasColumn('pengajuan_cutis', 'approver_level_2_id')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table) {
                $table->dropConstrainedForeignId('approver_level_2_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'atasan_langsung_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('atasan_langsung_id')->nullable()->after('station_id')->constrained('users')->nullOnDelete();
                $table->foreignId('atasan_dua_id')->nullable()->after('atasan_langsung_id')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('pengajuan_cutis', 'approver_level_1_id')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table) {
                $table->foreignId('approver_level_1_id')->nullable()->after('alasan_cuti')->constrained('users')->nullOnDelete();
                $table->foreignId('approver_level_2_id')->nullable()->after('approver_level_1_id')->constrained('users')->nullOnDelete();
            });
        }
    }
};
