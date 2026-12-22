<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\PengajuanCar;
use App\Models\PengajuanCuti;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountsAndMultiReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_4_manages_accounts_and_resets_while_role_31_manages_schedule_only(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin']);
        $hrd = User::factory()->hrd()->create(['name' => 'Staff HRD']);
        $employee = User::factory()->create(['name' => 'Budi Santoso', 'nik' => 'EMP-9001']);
        $financeRole = Role::where('slug', Role::SLUG_FINANCE)->firstOrFail();
        $station = Station::firstOrFail();

        // HRD tidak bisa akses Settingan Akun Karyawan atau endpoint reset PIN/Password
        $this->actingAs($hrd)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($hrd)->post(route('admin.accounts.reset-pin', $employee), [
            'new_pin' => '654321',
            'security_pin' => '123456',
        ])->assertForbidden();

        // Role 4 dapat mengubah role karyawan ke 3.2 (Finance) dan reset PIN + Password
        $this->actingAs($admin)->put(route('admin.accounts.update', $employee), [
            'name' => 'Budi Santoso Updated',
            'nik' => 'EMP-9001',
            'gender' => 'Laki-laki',
            'role_id' => $financeRole->id,
            'is_active' => '1',
            'security_pin' => '123456',
        ])->assertRedirect();

        $this->assertSame($financeRole->id, $employee->fresh()->role_id);

        $this->actingAs($admin)->post(route('admin.accounts.reset-password-pin', $employee), [
            'new_password' => 'PasswordBaru99',
            'new_pin' => '654321',
            'security_pin' => '123456',
        ])->assertRedirect();

        $employee->refresh();
        $this->assertTrue(Hash::check('PasswordBaru99', $employee->password));
        $this->assertTrue(Hash::check('654321', $employee->userPin->pin));

        // Halaman Jadwal & Kuota (Role 3.1) tidak menampilkan tombol Reset PIN/Password dan tidak mengubah role
        $this->actingAs($hrd)->get(route('hrd.karyawan.index'))
            ->assertOk()
            ->assertDontSee('Reset PIN')
            ->assertDontSee('Reset Password');

        $role1 = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $employee), [
            'role_id' => $role1->id, // harus diabaikan di Jadwal & Kuota
            'station_id' => $station->id,
            'job_title' => 'FINANCE',
            'schedule_type' => User::SCHEDULE_NORMAL,
            'sisa_cuti_tahun_lalu' => 0,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 11,
            'security_pin' => '123456',
        ])->assertRedirect();

        $employee->refresh();
        $this->assertSame($financeRole->id, $employee->role_id);
        $this->assertSame(11, $employee->sisa_cuti_tahun_berjalan);
    }

    public function test_laporan_and_csv_export_respects_role_module_visibility(): void
    {
        $hrd = User::factory()->hrd()->create();
        $finance = User::factory()->finance()->create();
        $procurement = User::factory()->procurement()->create();
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->karyawanErp()->create(['name' => 'Pemohon Laporan']);

        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-RPT-001',
            'user_id' => $requester->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'total_hari' => 1,
            'alasan_cuti' => 'Urusan keluarga',
            'status' => PengajuanCuti::STATUS_APPROVED,
        ]);

        PengajuanCar::create([
            'nomor_pengajuan' => '1 / META / PAS / CAR / XII / 2026',
            'user_id' => $requester->id,
            'tanggal_pengajuan' => '2026-12-21',
            'priority' => 'Normal',
            'receiving_account' => 'BCA 112233',
            'alasan_pembelian' => 'Dana operasional lapangan',
            'status' => Procurement::STATUS_DICAIRKAN,
        ]);

        PengajuanMpr::create([
            'nomor_pengajuan' => '1 / META / PAS / MPR / XII / 2026',
            'user_id' => $requester->id,
            'tanggal_pengajuan' => '2026-12-21',
            'priority' => Procurement::PRIORITY_URGENT,
            'department' => 'OPERATIONAL',
            'delivery_point' => 'IPA Umbulan',
            'keperluan_urgensi' => 'Pengadaan valve pipa',
            'status' => Procurement::STATUS_SUDAH_PO,
            'po_number' => 'PO-RPT-001',
        ]);

        // Role 3.1 (HRD): CUTI + CAR saja, dilarang akses MPR
        $this->actingAs($hrd)->get(route('hrd.laporan.index', ['module' => 'ALL']))
            ->assertOk()
            ->assertSee('CUTI-RPT-001')
            ->assertSee('1 / META / PAS / CAR / XII / 2026')
            ->assertDontSee('1 / META / PAS / MPR / XII / 2026');
        $this->actingAs($hrd)->get(route('hrd.laporan.index', ['module' => 'MPR']))->assertForbidden();

        // Role 3.2 (Finance): CAR saja
        $this->actingAs($finance)->get(route('hrd.laporan.index'))
            ->assertOk()
            ->assertSee('1 / META / PAS / CAR / XII / 2026')
            ->assertDontSee('CUTI-RPT-001')
            ->assertDontSee('1 / META / PAS / MPR / XII / 2026');
        $this->actingAs($finance)->get(route('hrd.laporan.index', ['module' => 'CUTI']))->assertForbidden();
        $this->actingAs($finance)->get(route('hrd.laporan.index', ['module' => 'MPR']))->assertForbidden();

        // Role 3.3 (Procurement): MPR saja
        $this->actingAs($procurement)->get(route('hrd.laporan.index'))
            ->assertOk()
            ->assertSee('1 / META / PAS / MPR / XII / 2026')
            ->assertDontSee('CUTI-RPT-001')
            ->assertDontSee('1 / META / PAS / CAR / XII / 2026');
        $this->actingAs($procurement)->get(route('hrd.laporan.index', ['module' => 'CAR']))->assertForbidden();

        // Role 4 (Admin): Semua CUTI, CAR, MPR + Export CSV berhasil
        $this->actingAs($admin)->get(route('hrd.laporan.index', ['module' => 'ALL']))
            ->assertOk()
            ->assertSee('CUTI-RPT-001')
            ->assertSee('1 / META / PAS / CAR / XII / 2026')
            ->assertSee('1 / META / PAS / MPR / XII / 2026');

        $csvResponse = $this->actingAs($admin)->post(route('hrd.laporan.export'), [
            'module' => 'ALL',
            'year' => 'all',
            'security_pin' => '123456',
        ])->assertOk();

        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('CUTI-RPT-001', $csvContent);
        $this->assertStringContainsString('1 / META / PAS / CAR / XII / 2026', $csvContent);
        $this->assertStringContainsString('1 / META / PAS / MPR / XII / 2026', $csvContent);
    }
}
