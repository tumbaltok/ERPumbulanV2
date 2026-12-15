<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\SubCuti;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CutiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_end_to_end_cuti_submission_print_upload_scan_and_hrd_approval_deducts_balance_safely(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        $subCutiTahunan = SubCuti::where('jenis_cuti_id', $jenisCutiTahunan->id)->firstOrFail();

        // Saldo awal Yoga: 2 (tahun lalu) + 12 (tahun berjalan) = 14 hari
        $this->assertSame(14, $yoga->total_sisa_cuti);

        // Langkah 1-3: Karyawan (Yoga) membuat pengajuan cuti (Senin-Rabu = 3 hari kerja)
        $this->actingAs($yoga)
            ->post(route('cuti.store'), [
                'jenis_cuti_id' => $jenisCutiTahunan->id,
                'sub_cuti_id' => $subCutiTahunan->id,
                'tanggal_mulai' => '2026-12-21',
                'tanggal_selesai' => '2026-12-23',
                'tunjangan_cuti' => '1',
                'alasan_cuti' => 'Acara keluarga di luar kota',
                'submit_action' => PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
            ])
            ->assertRedirect();

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();
        $this->assertSame(3, $pengajuan->total_hari);
        $this->assertSame(PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD, $pengajuan->status);

        // Langkah 4: Cetak Form HTML & PDF (cuticetak.blade.php)
        $this->actingAs($yoga)
            ->get(route('cuti.cetak', $pengajuan))
            ->assertOk()
            ->assertSee('PT.META ADHYA TIRTA UMBULAN')
            ->assertSee('FORMULIR PERMOHONAN CUTI/IJIN')
            ->assertSee('Yoga')
            ->assertSee($yoga->job_title)
            ->assertSee('Stasiun Umbulan')
            ->assertSee('Acara keluarga di luar kota')
            ->assertSee('Sisa Cuti Tahun Lalu')
            ->assertSee('Sisa Cuti Tahun Berjalan')
            ->assertSee('Outstanding')
            ->assertSee('Diajukan oleh :')
            ->assertSee('Menyetujui :')
            ->assertSee('Mengetahui :');

        $pdfResponse = $this->actingAs($yoga)->get(route('cuti.pdf', $pengajuan));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // Langkah 5-6: Validasi format & Upload Scan bertanda tangan atasan lalu Ajukan ke HRD
        $this->actingAs($yoga)
            ->post(route('cuti.upload-scan', $pengajuan), [
                'scan_dokumen' => UploadedFile::fake()->create('invalid.txt', 50, 'text/plain'),
            ])
            ->assertSessionHasErrors('scan_dokumen');

        $scanFile = UploadedFile::fake()->create('form_cuti_ttd_atasan.pdf', 300, 'application/pdf');
        $this->actingAs($yoga)
            ->post(route('cuti.upload-scan', $pengajuan), [
                'scan_dokumen' => $scanFile,
            ])
            ->assertRedirect(route('cuti.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD, $pengajuan->status);
        $this->assertNotNull($pengajuan->scan_dokumen_path);
        Storage::disk('public')->assertExists($pengajuan->scan_dokumen_path);

        // Langkah 7: Staff HRD melihat detail & preview scan, lalu menyetujui (Approve)
        $this->actingAs($hrd)
            ->get(route('hrd.cuti.show', $pengajuan))
            ->assertOk()
            ->assertSee('Yoga')
            ->assertSee('Preview Hasil Scan Form Bertanda Tangan Atasan');

        // Wajib centang verifikasi TTD atasan
        $this->actingAs($hrd)
            ->post(route('hrd.cuti.approve', $pengajuan), [
                'catatan_hrd' => 'TTD atasan lengkap',
            ])
            ->assertSessionHasErrors('verifikasi_ttd_atasan');

        // Approve valid
        $this->actingAs($hrd)
            ->post(route('hrd.cuti.approve', $pengajuan), [
                'verifikasi_ttd_atasan' => '1',
                'catatan_hrd' => 'TTD Supervisor Budi Santoso terverifikasi',
            ])
            ->assertRedirect(route('hrd.cuti.show', $pengajuan));

        $pengajuan->refresh();
        $yoga->refresh();

        $this->assertSame(PengajuanCuti::STATUS_APPROVED, $pengajuan->status);
        $this->assertSame($hrd->id, $pengajuan->hrd_validator_id);
        $this->assertNotNull($pengajuan->hrd_approved_at);
        $this->assertTrue($pengajuan->is_saldo_deducted);
        // Sisa cuti berkurang 3 hari: dari 2 tahun lalu -> 0, dan 12 tahun berjalan -> 11 (Total = 11)
        $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
        $this->assertSame(11, $yoga->sisa_cuti_tahun_berjalan);
        $this->assertSame(11, $yoga->total_sisa_cuti);

        // Idempotency Guard: Approve ulang tidak memotong saldo dua kali
        $this->actingAs($hrd)
            ->post(route('hrd.cuti.approve', $pengajuan), [
                'verifikasi_ttd_atasan' => '1',
            ])
            ->assertSessionHas('error');

        $yoga->refresh();
        $this->assertSame(11, $yoga->total_sisa_cuti);
    }

    public function test_hrd_rejection_does_not_deduct_leave_balance_and_records_reason(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'tanggal_mulai' => '2026-12-28',
            'tanggal_selesai' => '2026-12-29',
            'alasan_cuti' => 'Urusan keluarga',
        ]);

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();

        $this->actingAs($yoga)->post(route('cuti.upload-scan', $pengajuan), [
            'scan_dokumen' => UploadedFile::fake()->image('scan_buram.jpg'),
        ]);

        $this->actingAs($hrd)->post(route('hrd.cuti.reject', $pengajuan), [
            'catatan_penolakan' => 'Formulir belum ditandatangani oleh atasan langsung.',
        ])->assertRedirect(route('hrd.cuti.show', $pengajuan));

        $pengajuan->refresh();
        $yoga->refresh();

        $this->assertSame(PengajuanCuti::STATUS_REJECTED, $pengajuan->status);
        $this->assertSame('Formulir belum ditandatangani oleh atasan langsung.', $pengajuan->catatan_penolakan);
        $this->assertFalse($pengajuan->is_saldo_deducted);
        $this->assertSame(14, $yoga->total_sisa_cuti);
    }

    public function test_non_deducting_leave_approves_without_reducing_annual_quota_and_skips_weekends(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisIjin = JenisCuti::where('kode_cuti', JenisCuti::KODE_IJIN)->firstOrFail();
        $subSakit = SubCuti::where('jenis_cuti_id', $jenisIjin->id)->where('nama_sub_cuti', 'Sakit')->firstOrFail();

        // Jumat 2026-12-18 s/d Senin 2026-12-21 => Sabtu & Minggu di-skip => 2 hari kerja
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subSakit->id,
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-21',
            'alasan_cuti' => 'Demam tinggi dan istirahat dokter',
        ]);

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();
        $this->assertSame(2, $pengajuan->total_hari);

        $this->actingAs($yoga)->post(route('cuti.upload-scan', $pengajuan), [
            'scan_dokumen' => UploadedFile::fake()->create('ijin_sakit_ttd.pdf', 200, 'application/pdf'),
        ]);

        $this->actingAs($hrd)->post(route('hrd.cuti.approve', $pengajuan), [
            'verifikasi_ttd_atasan' => '1',
        ]);

        $pengajuan->refresh();
        $yoga->refresh();

        $this->assertSame(PengajuanCuti::STATUS_APPROVED, $pengajuan->status);
        $this->assertFalse($pengajuan->is_saldo_deducted);
        $this->assertSame(14, $yoga->total_sisa_cuti);
    }

    public function test_hrd_approval_prevents_negative_balance_when_quota_insufficient(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $yoga->update([
            'sisa_cuti_tahun_lalu' => 0,
            'sisa_cuti_tahun_berjalan' => 2,
        ]);

        $pengajuan = PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-202612-0099',
            'user_id' => $yoga->id,
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-25',
            'total_hari' => 5,
            'alasan_cuti' => 'Keperluan mendadak',
            'status' => PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
            'scan_dokumen_path' => 'scan_cuti/dummy.pdf',
        ]);

        $this->actingAs($hrd)
            ->post(route('hrd.cuti.approve', $pengajuan), [
                'verifikasi_ttd_atasan' => '1',
            ])
            ->assertSessionHas('error');

        $pengajuan->refresh();
        $yoga->refresh();
        $this->assertSame(PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD, $pengajuan->status);
        $this->assertSame(2, $yoga->total_sisa_cuti);
    }

    public function test_overlapping_leave_dates_and_idor_access_are_blocked(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $otherUser = User::factory()->create();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-23',
            'alasan_cuti' => 'Cuti pertama',
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();

        // Pengajuan tanggal bertabrakan ditolak
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-24',
            'alasan_cuti' => 'Cuti bentrok',
        ])->assertSessionHasErrors('error');

        // IDOR: user lain tidak boleh mengakses cetak/upload milik Yoga
        $this->actingAs($otherUser)
            ->get(route('cuti.cetak', $pengajuan))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post(route('cuti.upload-scan', $pengajuan), [
                'scan_dokumen' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
    }
}
