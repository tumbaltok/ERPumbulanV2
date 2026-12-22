<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name')->unique();
            $table->string('slug')->unique();
            $table->string('level', 10)->default('1')->index();
            $table->text('description')->nullable();
            $table->boolean('can_approve_hrd')->default(false);
            $table->boolean('is_supervisor')->default(false);
            $table->boolean('can_submit_cuti')->default(true);
            $table->boolean('can_submit_car')->default(false);
            $table->boolean('can_submit_mpr')->default(false);
            $table->boolean('can_review_cuti')->default(false);
            $table->boolean('can_review_car')->default(false);
            $table->boolean('can_disburse_car')->default(false);
            $table->boolean('can_review_mpr')->default(false);
            $table->boolean('can_manage_schedule')->default(false);
            $table->boolean('can_manage_accounts')->default(false);
            $table->boolean('can_manage_traffic')->default(false);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
