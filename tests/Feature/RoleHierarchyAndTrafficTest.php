<?php

namespace Tests\Feature;

use App\Models\ApprovalTrafficRule;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleHierarchyAndTrafficTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_roles_and_default_traffic_rules_are_seeded(): void
    {
        $roles = Role::orderBy('id')->get();
        $this->assertCount(6, $roles);

        $this->assertSame(
            [
                Role::SLUG_KARYAWAN => Role::LEVEL_1,
                Role::SLUG_KARYAWAN_ERP => Role::LEVEL_2,
                Role::SLUG_HRD => Role::LEVEL_3_HRD,
                Role::SLUG_FINANCE => Role::LEVEL_3_FINANCE,
                Role::SLUG_PROCUREMENT => Role::LEVEL_3_PROCUREMENT,
                Role::SLUG_ADMIN => Role::LEVEL_4,
            ],
            $roles->pluck('level', 'slug')->all()
        );

        $rules = ApprovalTrafficRule::with('targetRole')->get()->keyBy('stage_code');
        $this->assertCount(4, $rules);
        $this->assertSame(Role::SLUG_HRD, $rules[ApprovalTrafficRule::STAGE_CUTI_APPROVAL]->targetRole->slug);
        $this->assertSame(Role::SLUG_HRD, $rules[ApprovalTrafficRule::STAGE_CAR_VALIDATION]->targetRole->slug);
        $this->assertSame(Role::SLUG_FINANCE, $rules[ApprovalTrafficRule::STAGE_CAR_FINANCE]->targetRole->slug);
        $this->assertSame(Role::SLUG_PROCUREMENT, $rules[ApprovalTrafficRule::STAGE_MPR_PROCUREMENT]->targetRole->slug);
    }

    public function test_role_access_boundaries_for_levels_1_2_3_and_4(): void
    {
        $role1 = User::factory()->create(['name' => 'Pegawai Level 1', 'job_title' => 'OPERATOR (Umbulan)']);
        $role2 = User::factory()->karyawanErp()->create(['name' => 'Pegawai Level 2']);
        $role31 = User::factory()->hrd()->create(['name' => 'Admin HRD 3.1']);
        $role32 = User::factory()->finance()->create(['name' => 'Admin Finance 3.2']);
        $role33 = User::factory()->procurement()->create(['name' => 'Admin Procurement 3.3']);
        $role4 = User::factory()->admin()->create(['name' => 'Full Admin 4']);

        // Role 1: Cuti only
        $this->actingAs($role1)->get(route('cuti.create'))->assertOk();
        $this->actingAs($role1)->get(route('car.index'))->assertForbidden();
        $this->actingAs($role1)->get(route('car.create'))->assertForbidden();
        $this->actingAs($role1)->get(route('mpr.index'))->assertForbidden();
        $this->actingAs($role1)->get(route('mpr.create'))->assertForbidden();
        $this->actingAs($role1)->get(route('hrd.cuti.index'))->assertForbidden();

        // Role 2: Cuti + CAR + MPR, no admin routes
        $this->actingAs($role2)->get(route('cuti.create'))->assertOk();
        $this->actingAs($role2)->get(route('car.create'))->assertOk();
        $this->actingAs($role2)->get(route('mpr.create'))->assertOk();
        $this->actingAs($role2)->get(route('hrd.cuti.index'))->assertForbidden();
        $this->actingAs($role2)->get(route('hrd.car.index'))->assertForbidden();
        $this->actingAs($role2)->get(route('hrd.mpr.index'))->assertForbidden();

        // Role 3.1 (HRD): Cuti & CAR review, Jadwal & Kuota, Stations, Holidays, Laporan; NO MPR review, NO Akun Karyawan, NO Traffic
        $this->actingAs($role31)->get(route('hrd.cuti.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.car.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.karyawan.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.stations.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.holidays.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.laporan.index'))->assertOk();
        $this->actingAs($role31)->get(route('hrd.mpr.index'))->assertForbidden();
        $this->actingAs($role31)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($role31)->get(route('admin.traffic.index'))->assertForbidden();

        // Role 3.2 (Finance): CAR review + Laporan only
        $this->actingAs($role32)->get(route('hrd.car.index'))->assertOk();
        $this->actingAs($role32)->get(route('hrd.laporan.index'))->assertOk();
        $this->actingAs($role32)->get(route('hrd.cuti.index'))->assertForbidden();
        $this->actingAs($role32)->get(route('hrd.mpr.index'))->assertForbidden();
        $this->actingAs($role32)->get(route('hrd.karyawan.index'))->assertForbidden();
        $this->actingAs($role32)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($role32)->get(route('admin.traffic.index'))->assertForbidden();

        // Role 3.3 (Procurement): MPR review + Laporan only
        $this->actingAs($role33)->get(route('hrd.mpr.index'))->assertOk();
        $this->actingAs($role33)->get(route('hrd.laporan.index'))->assertOk();
        $this->actingAs($role33)->get(route('hrd.cuti.index'))->assertForbidden();
        $this->actingAs($role33)->get(route('hrd.car.index'))->assertForbidden();
        $this->actingAs($role33)->get(route('hrd.karyawan.index'))->assertForbidden();
        $this->actingAs($role33)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($role33)->get(route('admin.traffic.index'))->assertForbidden();

        // Role 4 (Full Admin): Everything accessible
        $this->actingAs($role4)->get(route('cuti.create'))->assertOk();
        $this->actingAs($role4)->get(route('car.create'))->assertOk();
        $this->actingAs($role4)->get(route('mpr.create'))->assertOk();
        $this->actingAs($role4)->get(route('hrd.cuti.index'))->assertOk();
        $this->actingAs($role4)->get(route('hrd.car.index'))->assertOk();
        $this->actingAs($role4)->get(route('hrd.mpr.index'))->assertOk();
        $this->actingAs($role4)->get(route('hrd.karyawan.index'))->assertOk();
        $this->actingAs($role4)->get(route('hrd.laporan.index'))->assertOk();
        $this->actingAs($role4)->get(route('admin.accounts.index'))->assertOk();
        $this->actingAs($role4)->get(route('admin.traffic.index'))->assertOk();
    }

    public function test_dashboard_and_header_ui_matches_branding_and_cleanup_requirements(): void
    {
        $station = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();
        $user = User::factory()->hrd()->create([
            'name' => 'Yunar Panigoro',
            'job_title' => 'BOD',
            'station_id' => $station->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('META Adhya Tirta Umbulan')
            ->assertDontSee('META UMBULAN')
            ->assertDontSee('ERP CUTI, CAR &amp; MPR', false)
            ->assertDontSee('Penempatan Kerja')
            ->assertDontSee('Status &amp; Jadwal Kerja Hari Ini', false)
            ->assertDontSee('Role: Admin HRD (Role 3.1)')
            ->assertSee('Yunar Panigoro');
    }

    public function test_role_4_can_configure_traffic_rules_with_pin_verification(): void
    {
        $admin = User::factory()->admin()->create();
        $financePic = User::factory()->finance()->create(['name' => 'Iqbal Finance']);
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();
        $financeRole = Role::where('slug', Role::SLUG_FINANCE)->firstOrFail();
        $procurementRole = Role::where('slug', Role::SLUG_PROCUREMENT)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.traffic.update'), [
                'security_pin' => '123456',
                'rules' => [
                    ApprovalTrafficRule::STAGE_CUTI_APPROVAL => [
                        'target_role_id' => $hrdRole->id,
                        'target_user_id' => '',
                    ],
                    ApprovalTrafficRule::STAGE_CAR_VALIDATION => [
                        'target_role_id' => $hrdRole->id,
                        'target_user_id' => '',
                    ],
                    ApprovalTrafficRule::STAGE_CAR_FINANCE => [
                        'target_role_id' => $financeRole->id,
                        'target_user_id' => $financePic->id,
                    ],
                    ApprovalTrafficRule::STAGE_MPR_PROCUREMENT => [
                        'target_role_id' => $procurementRole->id,
                        'target_user_id' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.traffic.index'));

        $financeRule = ApprovalTrafficRule::where('stage_code', ApprovalTrafficRule::STAGE_CAR_FINANCE)->firstOrFail();
        $this->assertSame($financeRole->id, $financeRule->target_role_id);
        $this->assertSame($financePic->id, $financeRule->target_user_id);
    }
}
