<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'cuti_quota_year')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedSmallInteger('cuti_quota_year')->nullable()->after('sisa_cuti_tahun_berjalan');
            });
        }

        // Pastikan tahun kuota terisi dan tidak ada saldo akumulasi tahun lalu
        DB::table('users')->update([
            'sisa_cuti_tahun_lalu' => 0,
            'cuti_quota_year' => (int) now()->year,
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'cuti_quota_year')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('cuti_quota_year');
            });
        }
    }
};
