<?php

namespace Tests\Feature;

use App\Models\PengajuanCar;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarMprWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $yoga;

    private User $hrd;

    private User $finance;

    private User $procurement;

    protected function setUp(): void
    {
        parent::setUp();

        $stUmbulan = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $stSurabaya = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();

        $this->yoga = User::factory()->karyawanErp()->create([
            'nik' => 'EMP-2024001',
            'name' => 'Yoga',
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'station_id' => $stUmbulan->id,
        ]);

        $this->hrd = User::factory()->hrd()->create([
            'nik' => 'HRD-2023001',
            'name' => 'Siti Rahmawati',
            'gender' => 'Perempuan',
            'station_id' => $stSurabaya->id,
        ]);

        $this->finance = User::factory()->finance()->create([
            'nik' => 'FIN-2023001',
            'name' => 'Iqbal Finance',
            'gender' => 'Laki-laki',
            'station_id' => $stSurabaya->id,
        ]);

        $this->procurement = User::factory()->procurement()->create([
            'nik' => 'PRC-2023001',
            'name' => 'Reki Procurement',
            'gender' => 'Laki-laki',
            'station_id' => $stUmbulan->id,
        ]);
    }

    public function test_end_to_end_car_workflow_create_edit_print_upload_scan_and_hrd_review(): void
    {
        Storage::fake('public');

        $yoga = $this->yoga;
        $hrd = $this->hrd;

        $this->actingAs($yoga)
            ->get(route('car.create'))
            ->assertOk()
            ->assertSee('Priority')
            ->assertSee('Receiving Account')
            ->assertDontSee('Bank Cepat');

        // Pengajuan CAR tanpa / dengan PIN salah ditolak
        $this->actingAs($yoga)
            ->post(route('car.store'), [
                'priority' => 'Top Priority - Shutdown Maintenance',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site Umbulan',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake',
                'security_pin' => '999999',
                'items' => [
                    [
                        'nama_barang' => 'Pipa PVC 2 Inch AW',
                        'jumlah' => 2,
                        'satuan' => 'Batang',
                        'estimasi_harga' => 150000,
                        'ongkir' => 25000,
                    ],
                ],
            ])
            ->assertSessionHasErrors('security_pin');

        // 1. Karyawan membuat pengajuan CAR dengan Priority, Receiving Account, dan PIN valid
        $this->actingAs($yoga)
            ->post(route('car.store'), [
                'priority' => 'Top Priority - Shutdown Maintenance',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site Umbulan',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
                'security_pin' => '123456',
                'submit_action' => Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                'items' => [
                    [
                        'nama_barang' => 'Pipa PVC 2 Inch AW',
                        'jumlah' => 2,
                        'satuan' => 'Batang',
                        'estimasi_harga' => 150000,
                        'ongkir' => 25000,
                        'dokumen_nota' => UploadedFile::fake()->create('penawaran_pipa.pdf', 120, 'application/pdf'),
                    ],
                    [
                        'nama_barang' => 'Lem PVC & Fitting',
                        'jumlah' => 1,
                        'satuan' => 'Set',
                        'estimasi_harga' => 75000,
                        'ongkir' => 0,
                    ],
                ],
            ])
            ->assertRedirect();

        $car = PengajuanCar::with('details')->where('user_id', $yoga->id)->firstOrFail();
        $this->assertStringContainsString('/ META / PAS / CAR /', $car->nomor_pengajuan);
        $this->assertSame('Top Priority - Shutdown Maintenance', $car->priority);
        $this->assertSame('Kas Operasional Site Umbulan', $car->receiving_account);
        $this->assertSame(Procurement::STATUS_MENUNGGU_UPLOAD_TTD, $car->status);
        $this->assertCount(2, $car->details);
        // (2 * 150000 + 25000) + (1 * 75000) = 400000
        $this->assertSame(400000.0, $car->grand_total);
        $this->assertNotNull($car->details[0]->dokumen_nota_path);
        Storage::disk('public')->assertExists($car->details[0]->dokumen_nota_path);

        // Saat menunggu upload scan, tombol Upload Form & Ajukan langsung mengarah ke halaman detail /car/{id} tanpa tombol Detail ganda
        $this->actingAs($yoga)
            ->get(route('car.index'))
            ->assertOk()
            ->assertSee(route('car.show', $car), false)
            ->assertSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false);

        // Edit masih diperbolehkan sebelum upload scan (wajib PIN)
        $this->actingAs($yoga)->get(route('car.edit', $car))->assertOk();

        $this->actingAs($yoga)
            ->put(route('car.update', $car), [
                'priority' => 'Immediate - Perbaikan Pipa',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site / Toko Sumber Jaya',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake (revisi)',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
                'security_pin' => '123456',
                'submit_action' => Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                'items' => [
                    [
                        'id' => $car->details[0]->id,
                        'nama_barang' => 'Pipa PVC 2 Inch AW',
                        'jumlah' => 3,
                        'satuan' => 'Batang',
                        'estimasi_harga' => 150000,
                        'ongkir' => 25000,
                    ],
                ],
            ])
            ->assertRedirect(route('car.show', $car));

        $car->refresh()->load('details');
        // Lampiran item pertama harus tetap terjaga & grand total menjadi (3 * 150000 + 25000) = 475000
        $this->assertSame(475000.0, $car->grand_total);
        $this->assertNotNull($car->details[0]->dokumen_nota_path);

        // 2. Cetak Form HTML & PDF CAR
        $this->actingAs($yoga)
            ->get(route('car.cetak', $car))
            ->assertOk()
            ->assertSee('Cash Advance Request')
            ->assertSee('PT. META ADHYA TIRTA UMBULAN')
            ->assertSee('Immediate - Perbaikan Pipa')
            ->assertSee('Kas Operasional Site / Toko Sumber Jaya')
            ->assertSee('Pipa PVC 2 Inch AW')
            ->assertSee('Requested By')
            ->assertSee('Checked By')
            ->assertSee('Approved By');

        $pdfResponse = $this->actingAs($yoga)->get(route('car.pdf', $car));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // 3. Upload scan berkas wajib PIN 6 digit yang valid
        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->create('car_ttd_pimpinan.pdf', 250, 'application/pdf'),
                'security_pin' => '000000',
            ])
            ->assertSessionHasErrors('security_pin');

        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->create('invalid.txt', 20, 'text/plain'),
                'security_pin' => '123456',
            ])
            ->assertSessionHasErrors('scan_dokumen');

        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->create('car_ttd_pimpinan.pdf', 250, 'application/pdf'),
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->status);
        Storage::disk('public')->assertExists($car->scan_dokumen_path);
        $this->assertGreaterThan(0, $hrd->fresh()->unreadNotifications()->count());

        // 4. Review HRD: tolak dulu karena alasan simulasi, lalu karyawan upload ulang, lalu HRD approve
        $this->actingAs($hrd)->get(route('hrd.car.index'))->assertOk()->assertSee($car->nomor_pengajuan);
        $this->actingAs($hrd)->get(route('hrd.car.show', $car))->assertOk()->assertSee('Pipa PVC 2 Inch AW');

        // HRD wajib memasukkan PIN keamanan 6 digit saat reject CAR
        $this->actingAs($hrd)
            ->post(route('hrd.car.reject', $car), [
                'catatan_penolakan' => 'Tanda tangan Manager terkait belum jelas pada halaman pertama.',
                'security_pin' => '999999',
            ])
            ->assertSessionHasErrors('security_pin');

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->fresh()->status);

        $this->actingAs($hrd)
            ->post(route('hrd.car.reject', $car), [
                'catatan_penolakan' => 'Tanda tangan Manager terkait belum jelas pada halaman pertama.',
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('hrd.car.show', $car));

        $this->assertSame(Procurement::STATUS_REJECTED, $car->fresh()->status);
        $oldCarScanPath = $car->fresh()->scan_dokumen_path;
        Storage::disk('public')->assertExists($oldCarScanPath);

        $this->actingAs($yoga)
            ->get(route('car.index'))
            ->assertOk()
            ->assertSee(route('car.show', $car), false)
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false)
            ->assertDontSee('Edit Formulir');

        $this->actingAs($yoga)
            ->get(route('car.show', $car))
            ->assertOk()
            ->assertSee('fa-arrow-left', false)
            ->assertSee(route('car.index'), false)
            ->assertSee('Edit Formulir');

        $this->actingAs($yoga)
            ->get(route('car.edit', $car))
            ->assertOk()
            ->assertSee('Simpan Revisi Formulir')
            ->assertSee('Tanda tangan Manager terkait belum jelas pada halaman pertama.');

        // Revisi isi formulir CAR yang ditolak TETAP mempertahankan status rejected
        $this->actingAs($yoga)
            ->put(route('car.update', $car), [
                'priority' => 'Immediate - Revisi HRD',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site / Toko Sumber Jaya',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake (revisi pasca tolakan)',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
                'security_pin' => '123456',
                'submit_action' => Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                'items' => [
                    [
                        'id' => $car->details->first()->id,
                        'nama_barang' => 'Pipa PVC 2 Inch AW',
                        'jumlah' => 2,
                        'satuan' => 'Batang',
                        'estimasi_harga' => 150000,
                        'ongkir' => 25000,
                    ],
                ],
            ])
            ->assertRedirect(route('car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_REJECTED, $car->status);
        $this->assertSame('Tanda tangan Manager terkait belum jelas pada halaman pertama.', $car->catatan_penolakan);
        $this->assertNull($car->scan_dokumen_path);
        Storage::disk('public')->assertMissing($oldCarScanPath);
        $this->assertSame(325000.0, $car->grand_total);

        $this->actingAs($yoga)
            ->get(route('car.index'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false);

        // Upload scan hasil revisi barulah mengubah status ke Menunggu Validasi Tahap 1
        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->image('car_ttd_pimpinan_revisi.jpg'),
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('car.show', $car));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->fresh()->status);
        $this->assertNull($car->fresh()->catatan_penolakan);

        // HRD wajib memasukkan PIN keamanan 6 digit saat validasi tahap 1 CAR
        $this->actingAs($hrd)
            ->post(route('hrd.car.approve', $car), [
                'verifikasi_ttd_pimpinan' => '1',
                'catatan_hrd' => 'Lengkap',
                'security_pin' => '000000',
            ])
            ->assertSessionHasErrors('security_pin');

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->fresh()->status);

        // Wajib centang verifikasi TTD pimpinan saat validasi
        $this->actingAs($hrd)
            ->post(route('hrd.car.approve', $car), [
                'catatan_hrd' => 'Lengkap',
                'security_pin' => '123456',
            ])
            ->assertSessionHasErrors('verifikasi_ttd_pimpinan');

        $this->actingAs($hrd)
            ->post(route('hrd.car.approve', $car), [
                'verifikasi_ttd_pimpinan' => '1',
                'catatan_hrd' => 'Berkas CAR bertanda tangan pimpinan terkait lengkap & diketahui HRD.',
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('hrd.car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE, $car->status);
        $this->assertTrue($car->ttd_pimpinan_verified);
        $this->assertSame($hrd->id, $car->known_by_id);
        $this->assertNotNull($car->known_at);
        $this->assertGreaterThan(0, $yoga->fresh()->unreadNotifications()->count());

        // Tahap 2: Finance memproses pencairan dana CAR
        $this->actingAs($this->finance)
            ->post(route('hrd.car.disburse', $car), [
                'finance_note' => 'Dana CAR dicairkan oleh Finance',
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('hrd.car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_DICAIRKAN, $car->status);
        $this->assertSame($this->finance->id, $car->finance_validator_id);
        $this->assertNotNull($car->finance_disbursed_at);

        // Setelah diproses/dicairkan, data terkunci
        $this->assertFalse($car->canEdit());
        $this->actingAs($yoga)
            ->get(route('car.show', $car))
            ->assertOk()
            ->assertDontSee('Edit Formulir');
        $this->actingAs($yoga)
            ->get(route('car.edit', $car))
            ->assertRedirect(route('car.show', $car))
            ->assertSessionHas('error');
    }

    public function test_end_to_end_mpr_workflow_and_access_isolation(): void
    {
        Storage::fake('public');

        $yoga = $this->yoga;
        $procurement = $this->procurement;
        $otherUser = User::factory()->karyawanErp()->create();

        $this->actingAs($yoga)
            ->get(route('mpr.create'))
            ->assertOk()
            ->assertSee('Titik Pengiriman (Delivery Point)')
            ->assertDontSee('btn-delivery-chip')
            ->assertDontSee('Offtake Pasuruan');

        // Pengajuan MPR tanpa PIN valid ditolak
        $this->actingAs($yoga)
            ->post(route('mpr.store'), [
                'priority' => 'Emergency',
                'tanggal_pengajuan' => '2026-12-20',
                'department' => 'Operation',
                'delivery_point' => 'Site Umbulan',
                'keperluan_urgensi' => 'Stok gas klorin menipis',
                'security_pin' => '000000',
                'items' => [
                    [
                        'nama_barang' => 'Refill Gas Klorin 900 Kg',
                        'jumlah' => 2,
                        'satuan' => 'Tabung',
                    ],
                ],
            ])
            ->assertSessionHasErrors('security_pin');

        // 1. Karyawan membuat pengajuan MPR dengan PIN valid
        $this->actingAs($yoga)
            ->post(route('mpr.store'), [
                'priority' => 'Emergency',
                'tanggal_pengajuan' => '2026-12-20',
                'department' => 'Operation',
                'delivery_point' => 'Site Umbulan',
                'latest_mpr_date' => '2026-11-15',
                'keperluan_urgensi' => "- Stok gas klorin menipis di site\n- Dibutuhkan segera untuk menjaga suplai air",
                'dokumen_pendukung' => UploadedFile::fake()->image('foto_tangki_klorin.png'),
                'security_pin' => '123456',
                'submit_action' => Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                'items' => [
                    [
                        'nama_barang' => 'Refill Gas Klorin 900 Kg',
                        'keterangan_item' => 'Tabung baja @900kg SNI',
                        'jumlah' => 2,
                        'satuan' => 'Tabung',
                        'estimasi_harga' => 22000000,
                    ],
                ],
            ])
            ->assertRedirect();

        $mpr = PengajuanMpr::with('details')->where('user_id', $yoga->id)->firstOrFail();
        $this->assertStringContainsString('/ META / PAS / MPR /', $mpr->nomor_pengajuan);
        $this->assertSame('Emergency', $mpr->priority);
        $this->assertSame(Procurement::STATUS_MENUNGGU_UPLOAD_TTD, $mpr->status);
        $this->assertSame(44000000.0, $mpr->grand_total);
        Storage::disk('public')->assertExists($mpr->dokumen_pendukung_path);

        $this->actingAs($yoga)
            ->get(route('mpr.index'))
            ->assertOk()
            ->assertSee(route('mpr.show', $mpr), false)
            ->assertSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false);

        // 2. Cetak Form HTML & PDF MPR
        $this->actingAs($yoga)
            ->get(route('mpr.cetak', $mpr))
            ->assertOk()
            ->assertSee('Material/Service Procurement Request')
            ->assertSee('PT. META ADHYA TIRTA UMBULAN')
            ->assertSee('Refill Gas Klorin 900 Kg')
            ->assertSee('Site Umbulan')
            ->assertSee('Checked &amp; Proceed By', false)
            ->assertSee('Approved By');

        $pdfResponse = $this->actingAs($yoga)->get(route('mpr.pdf', $mpr));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // Isolasi tipe & IDOR guard
        $this->actingAs($yoga)->get("/car/{$mpr->id}")->assertNotFound();
        $this->actingAs($otherUser)->get(route('mpr.show', $mpr))->assertForbidden();
        $this->actingAs($otherUser)->get(route('mpr.cetak', $mpr))->assertForbidden();
        $this->actingAs($yoga)->get(route('hrd.mpr.index'))->assertForbidden();

        // 3. Upload scan bertanda tangan pimpinan terkait (wajib PIN) -> langsung masuk Procurement
        $this->actingAs($yoga)
            ->post(route('mpr.upload-scan', $mpr), [
                'scan_dokumen' => UploadedFile::fake()->create('mpr_signed_pimpinan.pdf', 300, 'application/pdf'),
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('mpr.show', $mpr));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, $mpr->fresh()->status);

        // Procurement wajib memasukkan PIN keamanan 6 digit saat reject MPR
        $this->actingAs($procurement)
            ->post(route('hrd.mpr.reject', $mpr), [
                'catatan_penolakan' => 'Spesifikasi tabung harap diperjelas.',
                'security_pin' => '999999',
            ])
            ->assertSessionHasErrors('security_pin');

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, $mpr->fresh()->status);

        // Simulasikan penolakan Procurement lalu revisi formulir MPR
        $this->actingAs($procurement)
            ->post(route('hrd.mpr.reject', $mpr), [
                'catatan_penolakan' => 'Spesifikasi tabung harap diperjelas.',
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('hrd.mpr.show', $mpr));

        $this->assertSame(Procurement::STATUS_REJECTED, $mpr->fresh()->status);
        $this->actingAs($yoga)
            ->get(route('mpr.show', $mpr))
            ->assertOk()
            ->assertSee('fa-arrow-left', false)
            ->assertSee(route('mpr.index'), false)
            ->assertSee('Edit Formulir');
        $this->actingAs($yoga)->get(route('mpr.edit', $mpr))->assertOk()->assertSee('Simpan Revisi Formulir')->assertSee('Spesifikasi tabung harap diperjelas.');

        $this->actingAs($yoga)
            ->put(route('mpr.update', $mpr), [
                'priority' => 'Emergency',
                'tanggal_pengajuan' => '2026-12-20',
                'department' => 'Operation',
                'delivery_point' => 'Site Umbulan',
                'latest_mpr_date' => '2026-11-15',
                'keperluan_urgensi' => 'Stok gas klorin menipis di site (revisi spesifikasi)',
                'security_pin' => '123456',
                'submit_action' => Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                'items' => [
                    [
                        'nama_barang' => 'Refill Gas Klorin 900 Kg',
                        'keterangan_item' => 'Tabung baja @900kg SNI Bersertifikat',
                        'jumlah' => 2,
                        'satuan' => 'Tabung',
                        'estimasi_harga' => 22000000,
                    ],
                ],
            ])
            ->assertRedirect(route('mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_REJECTED, $mpr->status);
        $this->assertSame('Spesifikasi tabung harap diperjelas.', $mpr->catatan_penolakan);
        $this->assertNull($mpr->scan_dokumen_path);

        $this->actingAs($yoga)
            ->get(route('mpr.index'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false);

        $this->actingAs($yoga)
            ->post(route('mpr.upload-scan', $mpr), [
                'scan_dokumen' => UploadedFile::fake()->create('mpr_signed_revisi.pdf', 300, 'application/pdf'),
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('mpr.show', $mpr));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, $mpr->fresh()->status);
        $this->assertNull($mpr->fresh()->catatan_penolakan);

        $this->actingAs($procurement)->get(route('hrd.mpr.index'))->assertOk()->assertSee($mpr->nomor_pengajuan);
        $this->actingAs($procurement)->get(route('hrd.mpr.show', $mpr))->assertOk()->assertSee('Refill Gas Klorin 900 Kg');

        // Procurement wajib memasukkan PIN keamanan 6 digit saat update status MPR
        $this->actingAs($procurement)
            ->post(route('hrd.mpr.status', $mpr), [
                'target_status' => Procurement::STATUS_SUDAH_PO,
                'po_number' => 'PO-2026-0001',
                'procurement_note' => 'Disetujui sesuai approval Operation Manager & diterbitkan PO.',
                'security_pin' => '000000',
            ])
            ->assertSessionHasErrors('security_pin');

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, $mpr->fresh()->status);

        $this->actingAs($procurement)
            ->post(route('hrd.mpr.status', $mpr), [
                'target_status' => Procurement::STATUS_SUDAH_PO,
                'po_number' => 'PO-2026-0001',
                'procurement_note' => 'Disetujui sesuai approval Operation Manager & diterbitkan PO.',
                'security_pin' => '123456',
            ])
            ->assertRedirect(route('hrd.mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_SUDAH_PO, $mpr->status);
        $this->assertTrue($mpr->ttd_pimpinan_verified);
        $this->assertSame($procurement->id, $mpr->procurement_validator_id);
        $this->assertSame('PO-2026-0001', $mpr->po_number);
        $this->assertNotNull($mpr->po_issued_at);

        // Setelah approved, data MPR terkunci
        $this->assertFalse($mpr->canEdit());
        $this->actingAs($yoga)
            ->get(route('mpr.show', $mpr))
            ->assertOk()
            ->assertDontSee('Edit Formulir');
        $this->actingAs($yoga)
            ->get(route('mpr.edit', $mpr))
            ->assertRedirect(route('mpr.show', $mpr))
            ->assertSessionHas('error');

        // Smoke test daftar riwayat, hapus dengan PIN, & dashboard
        $draftCar = PengajuanCar::create([
            'nomor_pengajuan' => '0099 / META / PAS / CAR / XII / 2026',
            'user_id' => $yoga->id,
            'tanggal_pengajuan' => '2026-12-20',
            'priority' => 'Normal',
            'receiving_account' => 'Kas',
            'alasan_pembelian' => 'Test hapus',
            'status' => Procurement::STATUS_DRAFT,
        ]);

        $this->actingAs($yoga)->delete(route('car.destroy', $draftCar), [
            'security_pin' => '999999',
        ])->assertSessionHasErrors('security_pin');

        $this->actingAs($yoga)->delete(route('car.destroy', $draftCar), [
            'security_pin' => '123456',
        ])->assertRedirect(route('car.index'));
        $this->assertNull(PengajuanCar::find($draftCar->id));

        $this->actingAs($yoga)->get(route('car.index'))->assertOk();
        $this->actingAs($yoga)->get(route('mpr.index'))->assertOk();
        $this->actingAs($yoga)->get(route('dashboard'))->assertOk()->assertSee($mpr->nomor_pengajuan);
    }

    public function test_dashboard_separates_recent_car_and_mpr_history_by_module_and_role_permissions(): void
    {
        $yoga = $this->yoga;
        $otherUser = User::factory()->karyawanErp()->create();

        $car = PengajuanCar::create([
            'nomor_pengajuan' => '0001 / META / PAS / CAR / XII / 2026',
            'user_id' => $yoga->id,
            'tanggal_pengajuan' => '2026-12-01',
            'priority' => 'Normal',
            'receiving_account' => 'Kas Operasional',
            'alasan_pembelian' => 'Pembelian Material Kimia',
            'status' => Procurement::STATUS_DICAIRKAN,
        ]);
        $car->details()->create([
            'nama_barang' => 'PAC Cair',
            'jumlah' => 2,
            'satuan' => 'Drum',
            'estimasi_harga' => 500000,
            'ongkir' => 0,
            'total_harga' => 1000000,
        ]);

        // Buat 6 pengajuan MPR yang lebih baru dari CAR di atas agar terbukti query terpisah
        $mprs = [];
        for ($i = 1; $i <= 6; $i++) {
            $num = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $mpr = PengajuanMpr::create([
                'nomor_pengajuan' => "{$num} / META / PAS / MPR / XII / 2026",
                'user_id' => $yoga->id,
                'tanggal_pengajuan' => sprintf('2026-12-%02d', 10 + $i),
                'priority' => $i === 6 ? Procurement::PRIORITY_URGENT : Procurement::PRIORITY_NORMAL,
                'department' => 'Operasional',
                'delivery_point' => 'IPA Umbulan',
                'keperluan_urgensi' => "Kebutuhan Sparepart #{$i}",
                'status' => $i === 6 ? Procurement::STATUS_SUDAH_PO : Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                'po_number' => $i === 6 ? 'PO-MPR-999' : null,
            ]);
            // Pastikan urutan timestamp jelas berbeda agar latest() deterministik
            $ts = now()->subDays(10 - $i);
            PengajuanMpr::where('id', $mpr->id)->update(['created_at' => $ts, 'updated_at' => $ts]);
            $mprs[] = $mpr;
        }
        PengajuanCar::where('id', $car->id)->update([
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ]);

        // Pengajuan milik user lain tidak boleh muncul di dashboard Yoga
        $otherCar = PengajuanCar::create([
            'nomor_pengajuan' => '0999 / META / PAS / CAR / XII / 2026',
            'user_id' => $otherUser->id,
            'tanggal_pengajuan' => '2026-12-20',
            'priority' => 'Normal',
            'receiving_account' => 'Kas',
            'alasan_pembelian' => 'Milik Orang Lain',
            'status' => Procurement::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($yoga)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Pengajuan CAR Terbaru Anda')
            ->assertSee('Pengajuan MPR Terbaru Anda')
            ->assertDontSee('Pengajuan CAR &amp; MPR Terbaru Anda', false)
            ->assertDontSee('Pengajuan CAR & MPR Terbaru Anda', false)
            ->assertSee($car->nomor_pengajuan)
            ->assertSee('Pembelian Material Kimia')
            ->assertSee('Rp1.000.000')
            ->assertSee($mprs[5]->nomor_pengajuan)
            ->assertSee($mprs[1]->nomor_pengajuan)
            ->assertDontSee($mprs[0]->nomor_pengajuan)
            ->assertSee('PO: PO-MPR-999')
            ->assertDontSee($otherCar->nomor_pengajuan);

        // Role 1 (karyawan: tidak bisa ajukan CAR maupun MPR) tidak melihat kedua kartu
        $role1 = User::factory()->create();
        $this->actingAs($role1)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pengajuan CAR Terbaru Anda')
            ->assertDontSee('Pengajuan MPR Terbaru Anda');

        // Custom role hanya CAR
        $carOnlyRole = Role::create([
            'role_name' => 'Custom CAR Only',
            'slug' => 'custom_car_only',
            'level' => '2',
            'can_submit_cuti' => true,
            'can_submit_car' => true,
            'can_submit_mpr' => false,
        ]);
        $carOnlyUser = User::factory()->create(['role_id' => $carOnlyRole->id]);
        $this->actingAs($carOnlyUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan CAR Terbaru Anda')
            ->assertDontSee('Pengajuan MPR Terbaru Anda');

        // Custom role hanya MPR
        $mprOnlyRole = Role::create([
            'role_name' => 'Custom MPR Only',
            'slug' => 'custom_mpr_only',
            'level' => '2',
            'can_submit_cuti' => true,
            'can_submit_car' => false,
            'can_submit_mpr' => true,
        ]);
        $mprOnlyUser = User::factory()->create(['role_id' => $mprOnlyRole->id]);
        $this->actingAs($mprOnlyUser)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pengajuan CAR Terbaru Anda')
            ->assertSee('Pengajuan MPR Terbaru Anda');
    }
}
