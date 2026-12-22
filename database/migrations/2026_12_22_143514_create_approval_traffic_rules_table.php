<?php

use App\Models\ApprovalTrafficRule;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('approval_traffic_rules', function (Blueprint $table) {
            $table->id();
            $table->string('module', 20)->index();
            $table->unsignedTinyInteger('stage_order');
            $table->string('stage_code', 50)->unique();
            $table->string('stage_label', 120);
            $table->foreignId('target_role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['module', 'stage_order'], 'uq_traffic_module_stage');
        });

        $hrdRoleId = Role::where('slug', Role::SLUG_HRD)->value('id');
        $financeRoleId = Role::where('slug', Role::SLUG_FINANCE)->value('id');
        $procurementRoleId = Role::where('slug', Role::SLUG_PROCUREMENT)->value('id');

        if ($hrdRoleId && $financeRoleId && $procurementRoleId) {
            $defaults = [
                [
                    'module' => ApprovalTrafficRule::MODULE_CUTI,
                    'stage_order' => 1,
                    'stage_code' => ApprovalTrafficRule::STAGE_CUTI_APPROVAL,
                    'stage_label' => 'Approval Pengajuan Cuti / Ijin',
                    'target_role_id' => $hrdRoleId,
                    'target_user_id' => null,
                    'is_active' => true,
                    'description' => 'Tujuan utama approval akhir pengajuan cuti/ijin (default: Role 3.1 HRD).',
                ],
                [
                    'module' => ApprovalTrafficRule::MODULE_CAR,
                    'stage_order' => 1,
                    'stage_code' => ApprovalTrafficRule::STAGE_CAR_VALIDATION,
                    'stage_label' => 'Validasi CAR Tahap 1 (Diketahui)',
                    'target_role_id' => $hrdRoleId,
                    'target_user_id' => null,
                    'is_active' => true,
                    'description' => 'Tahap 1 validasi berkas CAR oleh admin sebelum diteruskan ke Finance (default: Role 3.1 HRD).',
                ],
                [
                    'module' => ApprovalTrafficRule::MODULE_CAR,
                    'stage_order' => 2,
                    'stage_code' => ApprovalTrafficRule::STAGE_CAR_FINANCE,
                    'stage_label' => 'Pencairan Dana CAR (Finance)',
                    'target_role_id' => $financeRoleId,
                    'target_user_id' => null,
                    'is_active' => true,
                    'description' => 'Tahap 2 antrean Finance untuk pencairan dana & notifikasi ke pemohon CAR (default: Role 3.2 Finance).',
                ],
                [
                    'module' => ApprovalTrafficRule::MODULE_MPR,
                    'stage_order' => 1,
                    'stage_code' => ApprovalTrafficRule::STAGE_MPR_PROCUREMENT,
                    'stage_label' => 'Review & Proses PO MPR (Procurement)',
                    'target_role_id' => $procurementRoleId,
                    'target_user_id' => null,
                    'is_active' => true,
                    'description' => 'Tujuan pengajuan MPR ke Procurement untuk pemrosesan & pembaruan status PO (default: Role 3.3 Procurement).',
                ],
            ];

            foreach ($defaults as $rule) {
                ApprovalTrafficRule::updateOrCreate(
                    ['stage_code' => $rule['stage_code']],
                    $rule
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_traffic_rules');
    }
};
