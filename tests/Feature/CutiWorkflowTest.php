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

        // Pastikan Cuti Tahunan tidak memiliki sub-cuti
        $this->assertSame(0, SubCuti::where('jenis_cuti_id', $jenisCutiTahunan->id)->count());

        // Saldo awal Yoga: 12 hari untuk tahun berjalan (tanpa akumulasi tahun lalu)
        $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
        $this->assertSame(12, $yoga->total_sisa_cuti);

        // Langkah 1-3: Karyawan (Yoga) membuat pengajuan cuti tahunan tanpa sub-cuti & wajib alasan (Senin-Rabu = 3 hari kerja)
        $this->actingAs($yoga)
            ->post(route('cuti.store'), [
                'jenis_cuti_id' => $jenisCutiTahunan->id,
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

        $this->actingAs($yoga)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee(route('cuti.show', $pengajuan), false)
            ->assertSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false);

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
        // Sisa cuti berkurang 3 hari: dari 12 tahun berjalan -> 9 (tanpa akumulasi)
        $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
        $this->assertSame(9, $yoga->sisa_cuti_tahun_berjalan);
        $this->assertSame(9, $yoga->total_sisa_cuti);

        // Idempotency Guard: Approve ulang tidak memotong saldo dua kali
        $this->actingAs($hrd)
            ->post(route('hrd.cuti.approve', $pengajuan), [
                'verifikasi_ttd_atasan' => '1',
            ])
            ->assertSessionHas('error');

        $yoga->refresh();
        $this->assertSame(9, $yoga->total_sisa_cuti);

        // Setelah approved, data cuti terkunci: Edit Formulir tidak muncul dan endpoint edit ditolak
        $this->assertFalse($pengajuan->canEdit());
        $this->actingAs($yoga)
            ->get(route('cuti.show', $pengajuan))
            ->assertOk()
            ->assertSee('fa-arrow-left', false)
            ->assertSee(route('cuti.index'), false)
            ->assertDontSee('Edit Formulir')
            ->assertDontSee('Upload Pengajuan Ulang', false);
        $this->actingAs($yoga)
            ->get(route('cuti.edit', $pengajuan))
            ->assertRedirect(route('cuti.show', $pengajuan))
            ->assertSessionHas('error');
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
        $this->assertSame(12, $yoga->total_sisa_cuti);

        $this->actingAs($yoga)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee(route('cuti.show', $pengajuan), false)
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false);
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
        $this->assertSame(12, $yoga->total_sisa_cuti);

        $this->actingAs($yoga)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee(route('cuti.show', $pengajuan), false)
            ->assertSee('<i class="fa-solid fa-eye"></i> Detail', false)
            ->assertDontSee('Upload Pengajuan Ulang', false);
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

    public function test_sub_cuti_is_only_allowed_for_imp_and_melahirkan_and_alasan_is_required(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrdPerempuan = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        $jenisIjin = JenisCuti::where('kode_cuti', JenisCuti::KODE_IJIN)->firstOrFail();
        $jenisMelahirkan = JenisCuti::where('kode_cuti', JenisCuti::KODE_MELAHIRKAN)->firstOrFail();
        $subSakit = SubCuti::where('jenis_cuti_id', $jenisIjin->id)->firstOrFail();
        $subBersalin = SubCuti::where('jenis_cuti_id', $jenisMelahirkan->id)->firstOrFail();

        // Cuti tahunan wajib alasan
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => '',
        ])->assertSessionHasErrors('alasan_cuti');

        // Cuti tahunan tidak boleh menyertakan sub_cuti_id
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCutiTahunan->id,
            'sub_cuti_id' => $subSakit->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => 'Keperluan keluarga',
        ])->assertSessionHasErrors('sub_cuti_id');

        // Ijin Meninggalkan Pekerjaan wajib memilih sub_cuti_id
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => 'Sakit demam',
        ])->assertSessionHasErrors('sub_cuti_id');

        // Cuti Melahirkan wajib memilih sub_cuti_id dan berhasil bila valid (karyawan perempuan)
        $this->actingAs($hrdPerempuan)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisMelahirkan->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-25',
            'alasan_cuti' => 'Persiapan persalinan',
        ])->assertSessionHasErrors('sub_cuti_id');

        $this->actingAs($hrdPerempuan)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisMelahirkan->id,
            'sub_cuti_id' => $subBersalin->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-25',
            'alasan_cuti' => 'Persiapan persalinan',
        ])->assertRedirect();

        $pengajuanMelahirkan = PengajuanCuti::where('user_id', $hrdPerempuan->id)->firstOrFail();
        $this->actingAs($hrdPerempuan)
            ->get(route('cuti.cetak', $pengajuanMelahirkan))
            ->assertOk()
            ->assertSee('Persiapan persalinan');
    }

    public function test_female_haid_leave_is_limited_to_2_days_per_month_and_cannot_cross_month(): void
    {
        Storage::fake('public');

        $karyawati = User::factory()->create(['gender' => 'Perempuan']);
        $lakiLaki = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisIjin = JenisCuti::where('kode_cuti', JenisCuti::KODE_IJIN)->firstOrFail();
        $subHaid = SubCuti::where('jenis_cuti_id', $jenisIjin->id)->where('nama_sub_cuti', 'Haid')->firstOrFail();

        // Laki-laki dilarang mengajukan Cuti Haid
        $this->actingAs($lakiLaki)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'alasan_cuti' => 'Uji gender',
        ])->assertSessionHasErrors('sub_cuti_id');

        // Pengajuan > 2 hari dalam satu kali pengajuan ditolak (Senin-Rabu = 3 hari kerja)
        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-23',
            'alasan_cuti' => 'Haid 3 hari',
        ])->assertSessionHasErrors('error');

        // Pengajuan lintas bulan (Kamis 31 Des 2026 s/d Jumat 1 Jan 2027 / atau 29 Jan s/d 2 Feb) ditolak
        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2027-01-29',
            'tanggal_selesai' => '2027-02-01',
            'alasan_cuti' => 'Lintas bulan',
        ])->assertSessionHasErrors('error');

        // Ambil 2 hari di Desember 2026 (21-22 Des = 2 hari kerja) -> berhasil
        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => 'Cuti haid Desember 2 hari',
        ])->assertRedirect();

        $pengajuanDes = PengajuanCuti::where('user_id', $karyawati->id)->firstOrFail();
        $this->assertSame(2, $pengajuanDes->total_hari);

        // Mengajukan tambahan 1 hari lagi di Desember 2026 (28 Des) -> ditolak karena jatah Desember sudah 2/2 hari
        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2026-12-28',
            'tanggal_selesai' => '2026-12-28',
            'alasan_cuti' => 'Haid tambahan di bulan yang sama',
        ])->assertSessionHasErrors('error');

        // Bulan berikutnya (Januari 2027: 11 Jan) memiliki jatah baru 2 hari -> berhasil
        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2027-01-11',
            'tanggal_selesai' => '2027-01-11',
            'alasan_cuti' => 'Cuti haid bulan Januari',
        ])->assertRedirect();

        // Jika pengajuan Desember di-reject HRD, jatah bulan Desember kembali tersedia
        $this->actingAs($karyawati)->post(route('cuti.upload-scan', $pengajuanDes), [
            'scan_dokumen' => UploadedFile::fake()->create('haid_des.pdf', 100, 'application/pdf'),
        ]);
        $this->actingAs($hrd)->post(route('hrd.cuti.reject', $pengajuanDes), [
            'catatan_penolakan' => 'Scan kurang jelas, silakan ajukan ulang.',
        ])->assertRedirect();

        $this->actingAs($karyawati)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisIjin->id,
            'sub_cuti_id' => $subHaid->id,
            'tanggal_mulai' => '2026-12-28',
            'tanggal_selesai' => '2026-12-29',
            'alasan_cuti' => 'Pengajuan pengganti di Desember setelah ditolak',
        ])->assertRedirect();
    }
}
