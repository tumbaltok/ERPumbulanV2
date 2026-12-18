<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'secondary_job_title')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('secondary_job_title')->nullable()->after('job_title');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'secondary_job_title')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('secondary_job_title');
            });
        }
    }
};
