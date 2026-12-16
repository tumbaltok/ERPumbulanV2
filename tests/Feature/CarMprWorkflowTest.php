<?php

namespace Tests\Feature;

use App\Models\PengajuanCar;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarMprWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_end_to_end_car_workflow_create_edit_print_upload_scan_and_hrd_review(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();

        $this->actingAs($yoga)
            ->get(route('car.create'))
            ->assertOk()
            ->assertSee('Priority')
            ->assertSee('Receiving Account')
            ->assertDontSee('Bank Cepat');

        // 1. Karyawan membuat pengajuan CAR dengan Priority & Receiving Account input manual custom
        $this->actingAs($yoga)
            ->post(route('car.store'), [
                'priority' => 'Top Priority - Shutdown Maintenance',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site Umbulan',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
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

        // Saat menunggu upload scan, tombol Upload Scan & Ajukan langsung mengarah ke halaman detail /car/{id} tanpa tombol Detail ganda
        $this->actingAs($yoga)
            ->get(route('car.index'))
            ->assertOk()
            ->assertSee(route('car.show', $car), false)
            ->assertSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false);

        // Edit masih diperbolehkan sebelum upload scan
        $this->actingAs($yoga)->get(route('car.edit', $car))->assertOk();

        $this->actingAs($yoga)
            ->put(route('car.update', $car), [
                'priority' => 'Immediate - Perbaikan Pipa',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site / Toko Sumber Jaya',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake (revisi)',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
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

        // 3. Upload scan berkas yang telah ditandatangani pimpinan terkait
        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->create('invalid.txt', 20, 'text/plain'),
            ])
            ->assertSessionHasErrors('scan_dokumen');

        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->create('car_ttd_pimpinan.pdf', 250, 'application/pdf'),
            ])
            ->assertRedirect(route('car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->status);
        Storage::disk('public')->assertExists($car->scan_dokumen_path);
        $this->assertGreaterThan(0, $hrd->fresh()->unreadNotifications()->count());

        // 4. Review HRD: tolak dulu karena alasan simulasi, lalu karyawan upload ulang, lalu HRD approve
        $this->actingAs($hrd)->get(route('hrd.car.index'))->assertOk()->assertSee($car->nomor_pengajuan);
        $this->actingAs($hrd)->get(route('hrd.car.show', $car))->assertOk()->assertSee('Pipa PVC 2 Inch AW');

        $this->actingAs($hrd)
            ->post(route('hrd.car.reject', $car), [
                'catatan_penolakan' => 'Tanda tangan Manager terkait belum jelas pada halaman pertama.',
            ])
            ->assertRedirect(route('hrd.car.show', $car));

        $this->assertSame(Procurement::STATUS_REJECTED, $car->fresh()->status);
        $oldCarScanPath = $car->fresh()->scan_dokumen_path;
        Storage::disk('public')->assertExists($oldCarScanPath);

        // Kolom Aksi di daftar CAR saat ditolak hanya menampilkan Cetak Form & Upload Pengajuan Ulang (menuju /car/{id})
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

        // Revisi isi formulir CAR yang ditolak TETAP mempertahankan status rejected, catatan penolakan, & tombol Upload Pengajuan Ulang
        $this->actingAs($yoga)
            ->put(route('car.update', $car), [
                'priority' => 'Immediate - Revisi HRD',
                'tanggal_pengajuan' => '2026-12-20',
                'receiving_account' => 'Kas Operasional Site / Toko Sumber Jaya',
                'alasan_pembelian' => 'Pembelian material darurat perbaikan pipa intake (revisi pasca tolakan)',
                'note_explanation' => 'Diperlukan segera di site Umbulan',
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
            ->assertSee('Ditolak HRD')
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false);

        // Upload scan hasil revisi barulah mengubah status ke Menunggu Approval HRD & menghapus catatan tolakan
        $this->actingAs($yoga)
            ->post(route('car.upload-scan', $car), [
                'scan_dokumen' => UploadedFile::fake()->image('car_ttd_pimpinan_revisi.jpg'),
            ])
            ->assertRedirect(route('car.show', $car));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $car->fresh()->status);
        $this->assertNull($car->fresh()->catatan_penolakan);

        // Wajib centang verifikasi TTD pimpinan saat approve
        $this->actingAs($hrd)
            ->post(route('hrd.car.approve', $car), [
                'catatan_hrd' => 'Lengkap',
            ])
            ->assertSessionHasErrors('verifikasi_ttd_pimpinan');

        $this->actingAs($hrd)
            ->post(route('hrd.car.approve', $car), [
                'verifikasi_ttd_pimpinan' => '1',
                'catatan_hrd' => 'Berkas CAR bertanda tangan pimpinan terkait lengkap & terverifikasi.',
            ])
            ->assertRedirect(route('hrd.car.show', $car));

        $car->refresh();
        $this->assertSame(Procurement::STATUS_APPROVED, $car->status);
        $this->assertTrue($car->ttd_pimpinan_verified);
        $this->assertSame($hrd->id, $car->hrd_validator_id);
        $this->assertNotNull($car->hrd_approved_at);
        $this->assertGreaterThan(0, $yoga->fresh()->unreadNotifications()->count());

        // Setelah approved, data terkunci: Edit Formulir tidak tampil dan endpoint edit ditolak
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

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $otherUser = User::factory()->create();

        $this->actingAs($yoga)
            ->get(route('mpr.create'))
            ->assertOk()
            ->assertSee('Titik Pengiriman (Delivery Point)')
            ->assertDontSee('btn-delivery-chip')
            ->assertDontSee('Offtake Pasuruan');

        // 1. Karyawan membuat pengajuan MPR
        $this->actingAs($yoga)
            ->post(route('mpr.store'), [
                'priority' => 'Emergency',
                'tanggal_pengajuan' => '2026-12-20',
                'department' => 'Operation',
                'delivery_point' => 'Site Umbulan',
                'latest_mpr_date' => '2026-11-15',
                'keperluan_urgensi' => "- Stok gas klorin menipis di site\n- Dibutuhkan segera untuk menjaga suplai air",
                'dokumen_pendukung' => UploadedFile::fake()->image('foto_tangki_klorin.png'),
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

        // Saat menunggu upload scan, tombol Upload Scan & Ajukan langsung menuju /mpr/{id} tanpa tombol Detail ganda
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

        // 3. Upload scan bertanda tangan pimpinan terkait & Approve oleh HRD
        $this->actingAs($yoga)
            ->post(route('mpr.upload-scan', $mpr), [
                'scan_dokumen' => UploadedFile::fake()->create('mpr_signed_pimpinan.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect(route('mpr.show', $mpr));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $mpr->fresh()->status);

        // Simulasikan penolakan HRD lalu revisi formulir MPR
        $this->actingAs($hrd)
            ->post(route('hrd.mpr.reject', $mpr), [
                'catatan_penolakan' => 'Spesifikasi tabung harap diperjelas.',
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
            ->assertSee('Ditolak HRD')
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false);

        $this->actingAs($yoga)
            ->post(route('mpr.upload-scan', $mpr), [
                'scan_dokumen' => UploadedFile::fake()->create('mpr_signed_revisi.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect(route('mpr.show', $mpr));

        $this->assertSame(Procurement::STATUS_MENUNGGU_APPROVAL_HRD, $mpr->fresh()->status);
        $this->assertNull($mpr->fresh()->catatan_penolakan);

        $this->actingAs($hrd)->get(route('hrd.mpr.index'))->assertOk()->assertSee($mpr->nomor_pengajuan);
        $this->actingAs($hrd)->get(route('hrd.mpr.show', $mpr))->assertOk()->assertSee('Refill Gas Klorin 900 Kg');

        $this->actingAs($hrd)
            ->post(route('hrd.mpr.approve', $mpr), [
                'verifikasi_ttd_pimpinan' => '1',
                'catatan_hrd' => 'Disetujui sesuai approval Operation Manager & Direksi.',
            ])
            ->assertRedirect(route('hrd.mpr.show', $mpr));

        $mpr->refresh();
        $this->assertSame(Procurement::STATUS_APPROVED, $mpr->status);
        $this->assertTrue($mpr->ttd_pimpinan_verified);
        $this->assertSame($hrd->id, $mpr->hrd_validator_id);
        $this->assertNotNull($mpr->hrd_approved_at);

        // Setelah approved, data MPR terkunci: Edit Formulir tidak tampil dan endpoint edit ditolak
        $this->assertFalse($mpr->canEdit());
        $this->actingAs($yoga)
            ->get(route('mpr.show', $mpr))
            ->assertOk()
            ->assertDontSee('Edit Formulir');
        $this->actingAs($yoga)
            ->get(route('mpr.edit', $mpr))
            ->assertRedirect(route('mpr.show', $mpr))
            ->assertSessionHas('error');

        // Smoke test daftar riwayat & dashboard
        $this->actingAs($yoga)->get(route('car.index'))->assertOk();
        $this->actingAs($yoga)->get(route('mpr.index'))->assertOk();
        $this->actingAs($yoga)->get(route('dashboard'))->assertOk()->assertSee($mpr->nomor_pengajuan);
    }
}
