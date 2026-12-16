<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('schedule_type', 30)->default('normal')->after('tmt_bekerja');
            $table->json('normal_work_days')->nullable()->after('schedule_type');
            $table->time('normal_check_in')->nullable()->after('normal_work_days');
            $table->time('normal_check_out')->nullable()->after('normal_check_in');
            $table->date('roster_start_date')->nullable()->after('normal_check_out');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'schedule_type',
                'normal_work_days',
                'normal_check_in',
                'normal_check_out',
                'roster_start_date',
            ]);
        });
    }
};
