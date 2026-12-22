<?php

namespace Tests\Feature;

use App\Models\ApprovalTrafficRule;
use App\Models\PengajuanCar;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarTwoStageAndMprPoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_car_two_stage_workflow_hrd_known_then_targeted_finance_disbursement(): void
    {
        Storage::fake('public');

        $requester = User::factory()->karyawanErp()->create(['name' => 'Pemohon CAR']);
        $hrd = User::factory()->hrd()->create(['name' => 'Validator HRD']);
        $financePic = User::factory()->finance()->create(['name' => 'Iqbal Finance']);
        $otherFinance = User::factory()->finance()->create(['name' => 'Derry Finance']);
        $financeRole = Role::where('slug', Role::SLUG_FINANCE)->firstOrFail();

        // Arahkan traffic pencairan CAR ke Finance PIC tertentu
        ApprovalTrafficRule::where('stage_code', ApprovalTrafficRule::STAGE_CAR_FINANCE)->update([
            'target_role_id' => $financeRole->id,
            'target_user_id' => $financePic->id,
        ]);

        // 1. Pemohon buat CAR & upload scan
        $this->actingAs($requester)->post(route('car.store'), [
            'priority' => 'Normal',
            'tanggal_pengajuan' => '2026-12-20',
            'receiving_account' => 'BCA 123456789 a/n Pemohon CAR',
            'alasan_pembelian' => 'Pembelian sparepart pompa intake',
            'security_pin' => '123456',
            'items' => [
                [
                    'nama_barang' => 'Seal Pompa',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'estimasi_harga' => 250000,
                    'ongkir' => 0,
                ],
            ],
        ])->assertRedirect();

        $car = PengajuanCar::where('user_id', $requester->id)->firstOrFail();

        $this->actingAs($requester)->post(route('car.upload-scan', $car), [
            'scan_dokumen' => UploadedFile::fake()->create('car_ttd.pdf', 150, 'application/pdf'),
            'security_pin' => '123456',
        ])->assertRedirect(route('car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->status);
        $this->assertSame(1, $hrd->unreadNotifications()->count());

        // 2. Role 3.1 HRD hanya memberi label "Diketahui" lalu lanjut ke Finance (bukan dicairkan)
        $this->actingAs($hrd)->post(route('hrd.car.approve', $car), [
            'verifikasi_ttd_pimpinan' => '1',
            'catatan_hrd' => 'Dokumen valid dan sudah diketahui HRD',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE, $car->status);
        $this->assertSame($hrd->id, $car->known_by_id);
        $this->assertNotNull($car->known_at);
        $this->assertSame($financePic->id, $car->assigned_finance_id);
        $this->assertNull($car->finance_disbursed_at);

        // Hanya Finance PIC yang dituju yang menerima notifikasi & boleh mencairkan
        $this->assertSame(1, $financePic->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $otherFinance->fresh()->unreadNotifications()->count());

        $this->actingAs($otherFinance)->post(route('hrd.car.disburse', $car), [
            'finance_note' => 'Coba cairkan',
            'security_pin' => '123456',
        ])->assertForbidden();

        // HRD tidak berhak mencairkan tahap Finance
        $this->actingAs($hrd)->post(route('hrd.car.disburse', $car), [
            'finance_note' => 'HRD coba cairkan',
            'security_pin' => '123456',
        ])->assertForbidden();

        // 3. Finance PIC melakukan pencairan + upload bukti transfer (opsional) -> notifikasi ke pemohon
        $this->actingAs($financePic)->post(route('hrd.car.disburse', $car), [
            'finance_note' => 'Dana CAR sudah ditransfer via BCA',
            'bukti_transfer' => UploadedFile::fake()->image('bukti_tf.jpg'),
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_DICAIRKAN, $car->status);
        $this->assertSame($financePic->id, $car->finance_validator_id);
        $this->assertNotNull($car->finance_disbursed_at);
        $this->assertNotNull($car->bukti_transfer_path);
        Storage::disk('public')->assertExists($car->bukti_transfer_path);

        // Pemohon menerima notifikasi pencairan dan bisa unduh bukti transfer
        $this->assertGreaterThanOrEqual(2, $requester->fresh()->unreadNotifications()->count());
        $this->actingAs($requester)->get(route('car.bukti-transfer', $car))->assertOk();
    }

    public function test_mpr_routes_to_procurement_and_supports_po_and_completion_status(): void
    {
        Storage::fake('public');

        $requester = User::factory()->karyawanErp()->create(['name' => 'Pemohon MPR']);
        $hrd = User::factory()->hrd()->create(['name' => 'Admin HRD']);
        $procurement = User::factory()->procurement()->create(['name' => 'Admin Procurement']);

        $this->actingAs($requester)->post(route('mpr.store'), [
            'priority' => Procurement::PRIORITY_URGENT,
            'tanggal_pengajuan' => '2026-12-20',
            'department' => 'OPERATIONAL',
            'delivery_point' => 'IPA Umbulan',
            'keperluan_urgensi' => 'Pengadaan sensor kekeruhan air',
            'security_pin' => '123456',
            'items' => [
                [
                    'nama_barang' => 'Turbidity Sensor',
                    'keterangan_item' => '4-20mA Output',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'estimasi_harga' => 4500000,
                ],
            ],
        ])->assertRedirect();

        $mpr = PengajuanMpr::where('user_id', $requester->id)->firstOrFail();

        $this->actingAs($requester)->post(route('mpr.upload-scan', $mpr), [
            'scan_dokumen' => UploadedFile::fake()->create('mpr_ttd.pdf', 120, 'application/pdf'),
            'security_pin' => '123456',
        ])->assertRedirect(route('mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, $mpr->status);

        // Masuk ke Procurement, bukan HRD
        $this->assertSame(1, $procurement->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $hrd->fresh()->unreadNotifications()->count());

        // Procurement ubah status ke Sudah di-PO dengan Nomor PO
        $this->actingAs($procurement)->post(route('hrd.mpr.status', $mpr), [
            'target_status' => Procurement::STATUS_SUDAH_PO,
            'po_number' => 'PO-2026-0088',
            'procurement_note' => 'Sudah diterbitkan PO ke vendor resmi',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_SUDAH_PO, $mpr->status);
        $this->assertSame('PO-2026-0088', $mpr->po_number);
        $this->assertNotNull($mpr->po_issued_at);
        $this->assertSame($procurement->id, $mpr->procurement_validator_id);

        // Lanjut ubah status ke Selesai
        $this->actingAs($procurement)->post(route('hrd.mpr.status', $mpr), [
            'target_status' => Procurement::STATUS_SELESAI,
            'po_number' => 'PO-2026-0088',
            'procurement_note' => 'Barang sudah diterima di IPA Umbulan',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_SELESAI, $mpr->status);
        $this->assertNotNull($mpr->mpr_completed_at);
        $this->assertGreaterThanOrEqual(2, $requester->fresh()->unreadNotifications()->count());
    }
}
