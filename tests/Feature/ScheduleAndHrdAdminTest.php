<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\HolidayService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduleAndHrdAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_normal_schedule_detects_working_hours_weekends_holidays_and_leave_status(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $scheduleService = app(ScheduleService::class);

        // Senin 2026-12-21 jam 10:00 WIB -> ON
        $mondayWork = Carbon::create(2026, 12, 21, 10, 0, 0, ScheduleService::TIMEZONE);
        $this->assertTrue($scheduleService->isUserWorkingNow($yoga, $mondayWork));
        $this->assertSame('ON', $scheduleService->getWorkingStatusText($yoga, $mondayWork)['status_code']);

        // Senin 2026-12-21 jam 17:00 WIB -> OFF (di luar 07:00-16:00)
        $mondayAfter = Carbon::create(2026, 12, 21, 17, 0, 0, ScheduleService::TIMEZONE);
        $this->assertFalse($scheduleService->isUserWorkingNow($yoga, $mondayAfter));
        $this->assertSame('OFF', $scheduleService->getWorkingStatusText($yoga, $mondayAfter)['status_code']);

        // Sabtu 2026-12-19 jam 10:00 WIB -> OFF
        $saturday = Carbon::create(2026, 12, 19, 10, 0, 0, ScheduleService::TIMEZONE);
        $this->assertFalse($scheduleService->isUserWorkingNow($yoga, $saturday));

        // Jumat 2026-12-25 (Hari Raya Natal) -> OFF libur nasional
        $christmas = Carbon::create(2026, 12, 25, 10, 0, 0, ScheduleService::TIMEZONE);
        $this->assertFalse($scheduleService->isUserWorkingNow($yoga, $christmas));
        $schedChristmas = $scheduleService->getTodaySchedule($yoga, $christmas);
        $this->assertTrue($schedChristmas['is_day_off']);
        $this->assertNotNull($schedChristmas['holiday_name']);

        // Saat cuti disetujui pada 2026-12-21 -> CUTI
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-202612-8881',
            'user_id' => $yoga->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'total_hari' => 1,
            'alasan_cuti' => 'Cuti testing',
            'status' => PengajuanCuti::STATUS_APPROVED,
        ]);

        $this->assertFalse($scheduleService->isUserWorkingNow($yoga, $mondayWork));
        $this->assertSame('CUTI', $scheduleService->getWorkingStatusText($yoga, $mondayWork)['status_code']);
    }

    public function test_roster_schedule_rotates_every_tuesday_07_00_and_handles_night_crossover(): void
    {
        $roleKaryawan = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $station = Station::firstOrFail();
        $scheduleService = app(ScheduleService::class);

        // Anchor pada Selasa 2026-12-01 (Minggu 0 = Pagi, Minggu 1 = Malam, Minggu 2 = Libur)
        $rosterUser = User::factory()->create([
            'role_id' => $roleKaryawan->id,
            'station_id' => $station->id,
            'schedule_type' => User::SCHEDULE_ROSTER,
            'roster_start_date' => '2026-12-01',
        ]);

        // Minggu 0 (Pagi 07:00-19:00): Selasa 2026-12-01 jam 08:00 -> ON (pagi)
        $tueWeek0 = Carbon::create(2026, 12, 1, 8, 0, 0, ScheduleService::TIMEZONE);
        $this->assertSame('pagi', $scheduleService->getTodaySchedule($rosterUser, $tueWeek0)['shift_type']);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $tueWeek0));

        // Selasa 2026-12-08 jam 06:30 (sebelum pergantian 07:00) -> masih Pagi (2026-12-08 < 07:00 ikut siklus lama)
        $tueBefore7 = Carbon::create(2026, 12, 8, 6, 30, 0, ScheduleService::TIMEZONE);
        $this->assertSame('pagi', $scheduleService->getTodaySchedule($rosterUser, $tueBefore7)['shift_type']);

        // Selasa 2026-12-08 jam 21:00 -> sudah masuk Minggu 1 (Malam 19:00-07:00) & sedang bekerja (ON)
        $tueNight = Carbon::create(2026, 12, 8, 21, 0, 0, ScheduleService::TIMEZONE);
        $this->assertSame('malam', $scheduleService->getTodaySchedule($rosterUser, $tueNight)['shift_type']);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $tueNight));

        // Rabu 2026-12-09 jam 02:30 WIB (lintas tengah malam) -> tetap ON
        $wedEarly = Carbon::create(2026, 12, 9, 2, 30, 0, ScheduleService::TIMEZONE);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $wedEarly));

        // Rabu 2026-12-09 jam 12:00 WIB -> OFF siang hari
        $wedNoon = Carbon::create(2026, 12, 9, 12, 0, 0, ScheduleService::TIMEZONE);
        $this->assertFalse($scheduleService->isUserWorkingNow($rosterUser, $wedNoon));

        // Selasa 2026-12-15 jam 10:00 -> Minggu 2 (Libur / Off seluruh minggu)
        $tueLibur = Carbon::create(2026, 12, 15, 10, 0, 0, ScheduleService::TIMEZONE);
        $schedLibur = $scheduleService->getTodaySchedule($rosterUser, $tueLibur);
        $this->assertSame('libur', $schedLibur['shift_type']);
        $this->assertTrue($schedLibur['is_day_off']);
        $this->assertFalse($scheduleService->isUserWorkingNow($rosterUser, $tueLibur));
    }

    public function test_leave_duration_excludes_national_holidays_for_normal_and_libur_weeks_for_roster(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        $cutiService = app(CutiService::class);

        // Rabu 2026-12-23 s/d Senin 2026-12-28: Kamis 24 (Cuti Bersama Natal) & Jumat 25 (Hari Raya Natal) + Sabtu 26 & Minggu 27 dilewati -> 2 hari kerja (Rabu 23 & Senin 28)!
        $daysNormal = $cutiService->hitungTotalHari(
            Carbon::parse('2026-12-23'),
            Carbon::parse('2026-12-28'),
            $jenisCuti,
            $yoga
        );
        $this->assertSame(2, $daysNormal);

        // Roster anchor 2026-12-01 -> 2026-12-15 s/d 2026-12-21 adalah minggu libur (Selasa 15 - Senin 21)
        $roleKaryawan = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $rosterUser = User::factory()->create([
            'role_id' => $roleKaryawan->id,
            'schedule_type' => User::SCHEDULE_ROSTER,
            'roster_start_date' => '2026-12-01',
        ]);

        // Ambil 2026-12-18 (libur roster) s/d 2026-12-23 (Senin 21 masih libur? Selasa 22 Pagi, Rabu 23 Pagi => 2 hari kerja)
        $daysRoster = $cutiService->hitungTotalHari(
            Carbon::parse('2026-12-18'),
            Carbon::parse('2026-12-23'),
            $jenisCuti,
            $rosterUser
        );
        $this->assertSame(2, $daysRoster);
    }

    public function test_karyawan_can_edit_before_hrd_submission_and_resubmit_after_hrd_rejection(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => 'Urusan keluarga awal',
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();
        $this->assertSame(2, $pengajuan->total_hari);

        // Edit pengajuan sebelum upload TTD
        $this->actingAs($yoga)->get(route('cuti.edit', $pengajuan))->assertOk();
        $this->actingAs($yoga)->put(route('cuti.update', $pengajuan), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-23',
            'alasan_cuti' => 'Urusan keluarga diperpanjang',
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame(3, $pengajuan->total_hari);
        $this->assertSame('Urusan keluarga diperpanjang', $pengajuan->alasan_cuti);

        // Upload scan -> HRD mendapat notifikasi -> HRD tolak -> Yoga mendapat notifikasi -> Yoga upload ulang -> HRD approve
        $this->actingAs($yoga)->post(route('cuti.upload-scan', $pengajuan), [
            'scan_dokumen' => UploadedFile::fake()->create('scan1.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $this->assertGreaterThanOrEqual(1, $hrd->unreadNotifications()->count());

        $this->actingAs($hrd)->post(route('hrd.cuti.reject', $pengajuan), [
            'catatan_penolakan' => 'Scan terpotong, silakan unggah ulang.',
        ])->assertRedirect(route('hrd.cuti.show', $pengajuan));

        $this->assertGreaterThanOrEqual(1, $yoga->unreadNotifications()->count());

        $oldRejectedScanPath = $pengajuan->fresh()->scan_dokumen_path;
        Storage::disk('public')->assertExists($oldRejectedScanPath);

        // Setelah ditolak HRD, kolom Aksi daftar menampilkan Upload Pengajuan Ulang menuju /cuti/{id}, sedangkan Edit Formulir hanya di Detail
        $this->actingAs($yoga)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('<i class="fa-solid fa-eye"></i> Detail', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false)
            ->assertDontSee('Edit Formulir');
        $this->actingAs($yoga)
            ->get(route('cuti.show', $pengajuan))
            ->assertOk()
            ->assertSee('Edit Formulir');
        $this->actingAs($yoga)
            ->get(route('cuti.edit', $pengajuan))
            ->assertOk()
            ->assertSee('Simpan Revisi Formulir')
            ->assertSee('Scan terpotong, silakan unggah ulang.');

        // Karyawan dapat merevisi form yang ditolak; status tetap rejected & catatan penolakan tetap terjaga sampai scan ulang diunggah
        $this->actingAs($yoga)->put(route('cuti.update', $pengajuan), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'alasan_cuti' => 'Ubah menjadi 1 hari saja sesuai arahan HRD',
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_REJECTED, $pengajuan->status);
        $this->assertSame(1, $pengajuan->total_hari);
        $this->assertSame('Ubah menjadi 1 hari saja sesuai arahan HRD', $pengajuan->alasan_cuti);
        $this->assertSame('Scan terpotong, silakan unggah ulang.', $pengajuan->catatan_penolakan);
        $this->assertNull($pengajuan->scan_dokumen_path);
        Storage::disk('public')->assertMissing($oldRejectedScanPath);

        $this->actingAs($yoga)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee('Ditolak HRD')
            ->assertSee('Upload Pengajuan Ulang', false)
            ->assertDontSee('Upload Form &amp; Ajukan', false);

        $this->actingAs($yoga)->post(route('cuti.upload-scan', $pengajuan), [
            'scan_dokumen' => UploadedFile::fake()->create('scan_revisi.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD, $pengajuan->status);
        $this->assertNull($pengajuan->catatan_penolakan);

        // Saat sudah diajukan kembali ke HRD, edit form tetap tidak diizinkan
        $this->actingAs($yoga)->put(route('cuti.update', $pengajuan), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan_cuti' => 'Seharusnya ditolak karena sedang menunggu HRD',
        ])->assertRedirect(route('cuti.show', $pengajuan));
        $this->assertSame(1, $pengajuan->fresh()->total_hari);

        // Tandai semua notifikasi dibaca
        $this->actingAs($yoga)->post(route('notifications.read_all'))->assertRedirect();
        $this->assertSame(0, $yoga->fresh()->unreadNotifications()->count());
    }

    public function test_hrd_can_manage_employees_holidays_and_export_sanitized_csv(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();
        $station = Station::firstOrFail();
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        // Non-HRD dilarang mengakses modul admin HRD
        $this->actingAs($yoga)->get(route('hrd.karyawan.index'))->assertForbidden();
        $this->actingAs($yoga)->get(route('hrd.holidays.index'))->assertForbidden();
        $this->actingAs($yoga)->get(route('hrd.laporan.index'))->assertForbidden();

        // HRD mengelola jadwal, role, & kuota cuti karyawan (sisa tahun lalu & berjalan)
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'role_id' => $hrdRole->id,
            'station_id' => $station->id,
            'job_title' => 'SPV OPERATOR (Umbulan)',
            'schedule_type' => User::SCHEDULE_ROSTER,
            'current_shift_choice' => 'malam',
            'sisa_cuti_tahun_lalu' => 0,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 10,
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
            'carry_over_max_month' => 6,
        ])->assertRedirect();

        $yoga->refresh();
        $this->assertSame($hrdRole->id, $yoga->role_id);
        $this->assertSame('SPV OPERATOR (Umbulan)', $yoga->job_title);
        $this->assertSame(User::SCHEDULE_ROSTER, $yoga->schedule_type);
        $this->assertNotNull($yoga->roster_start_date);
        $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
        $this->assertSame(10, $yoga->total_sisa_cuti);

        // HRD CRUD Hari Libur Nasional (juga verifikasi render halaman /hrd/holidays & /hrd/karyawan)
        $this->actingAs($hrd)->get(route('hrd.holidays.index', ['year' => 2026]))->assertOk();
        $this->actingAs($hrd)->get(route('hrd.karyawan.index'))->assertOk();

        $this->actingAs($hrd)->post(route('hrd.holidays.store'), [
            'holiday_date' => '2026-12-30',
            'holiday_name' => 'Cuti Bersama Perusahaan',
            'is_cuti_bersama' => '1',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));

        $holiday = Holiday::where('holiday_date', '2026-12-30')->firstOrFail();
        $this->assertTrue($holiday->is_cuti_bersama);
        $this->assertSame(2026, $holiday->holiday_year);

        $this->actingAs($hrd)->put(route('hrd.holidays.update', $holiday), [
            'holiday_date' => '2026-12-30',
            'holiday_name' => 'Cuti Bersama Akhir Tahun',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));

        $this->assertSame('Cuti Bersama Akhir Tahun', $holiday->fresh()->holiday_name);

        $this->actingAs($hrd)->delete(route('hrd.holidays.destroy', $holiday))
            ->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));
        $this->assertNull(Holiday::find($holiday->id));

        // HRD Export CSV dengan proteksi formula injection
        PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-202612-9991',
            'user_id' => $yoga->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'total_hari' => 1,
            'alasan_cuti' => '=CMD|calc',
            'status' => PengajuanCuti::STATUS_APPROVED,
        ]);

        $this->actingAs($hrd)->get(route('hrd.laporan.index', ['year' => 2026]))
            ->assertOk()
            ->assertSee('CUTI-202612-9991');

        $csvResponse = $this->actingAs($hrd)->get(route('hrd.laporan.export', ['year' => 2026]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD|calc", $csvContent);

        // Smoke test render seluruh halaman utama pasca perubahan Blade
        $this->actingAs($yoga)->get(route('dashboard'))->assertOk();
        $this->actingAs($yoga)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Atasan Langsung');
        $this->actingAs($yoga)->get(route('cuti.create'))
            ->assertOk()
            ->assertDontSee('Atasan Penandatangan');
        $this->actingAs($yoga)->get(route('cuti.index'))->assertOk();
        $this->actingAs($hrd)->get(route('hrd.cuti.index'))->assertOk();
        $this->actingAs($hrd)->get(route('hrd.karyawan.index'))
            ->assertOk()
            ->assertDontSee('Atasan Langsung');
    }

    public function test_unused_leave_carries_over_and_is_deducted_first_within_cutoff_month(): void
    {
        Storage::fake('public');

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        // Simulasikan Yoga di akhir 2026 masih memiliki sisa 6 hari
        $yoga->update([
            'cuti_quota_year' => 2026,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 6,
            'sisa_cuti_tahun_lalu' => 0,
        ]);

        try {
            // Memasuki 2027-01-04 (dalam periode berlaku s/d Juni): sisa 6 hari terbawa ke tahun_lalu + kuota baru 12 hari
            Carbon::setTestNow(Carbon::create(2027, 1, 4, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();

            $yoga->refresh();
            $this->assertSame(2027, $yoga->cuti_quota_year);
            $this->assertSame(6, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->kuota_cuti_tahun_berjalan);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(18, $yoga->total_sisa_cuti);

            // Ajukan cuti 3 hari pada Maret 2027 (masih s/d Juni) -> harus memotong sisa_cuti_tahun_lalu lebih dulu
            Carbon::setTestNow(Carbon::create(2027, 3, 1, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)
                ->post(route('cuti.store'), [
                    'jenis_cuti_id' => $jenisCutiTahunan->id,
                    'tanggal_mulai' => '2027-03-01',
                    'tanggal_selesai' => '2027-03-03',
                    'tunjangan_cuti' => '0',
                    'alasan_cuti' => 'Keperluan keluarga bulan Maret',
                    'submit_action' => PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                ])
                ->assertRedirect();

            $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->latest('id')->firstOrFail();
            $this->assertSame(3, $pengajuan->total_hari);

            $this->actingAs($yoga)
                ->post(route('cuti.upload-scan', $pengajuan), [
                    'scan_dokumen' => UploadedFile::fake()->create('ttd_maret.pdf', 100, 'application/pdf'),
                ])
                ->assertRedirect(route('cuti.show', $pengajuan));

            $this->actingAs($hrd)
                ->post(route('hrd.cuti.approve', $pengajuan), [
                    'verifikasi_ttd_atasan' => '1',
                    'catatan_hrd' => 'Disetujui menggunakan sisa tahun lalu terlebih dahulu',
                ])
                ->assertRedirect();

            $yoga->refresh();
            $this->assertSame(3, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(15, $yoga->total_sisa_cuti);

            // Pada bulan Juni, pengajuan untuk tanggal bulan Juli (lewat batas Juni) hanya boleh memakai kuota berjalan
            Carbon::setTestNow(Carbon::create(2027, 6, 15, 9, 0, 0, ScheduleService::TIMEZONE));
            $yoga->update(['sisa_cuti_tahun_berjalan' => 1]);

            $this->actingAs($yoga)
                ->post(route('cuti.store'), [
                    'jenis_cuti_id' => $jenisCutiTahunan->id,
                    'tanggal_mulai' => '2027-07-05',
                    'tanggal_selesai' => '2027-07-06',
                    'tunjangan_cuti' => '0',
                    'alasan_cuti' => 'Cuti bulan Juli',
                    'submit_action' => PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                ])
                ->assertSessionHasErrors('error');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_carry_over_balance_forfeits_after_cutoff_month_and_hrd_can_configure_cutoff_month(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();
        $station = Station::firstOrFail();

        $yoga->update([
            'cuti_quota_year' => 2027,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_lalu' => 6,
        ]);

        try {
            // Memasuki 1 Juli 2027 (> batas default Juni): sisa cuti tahun lalu otomatis hangus
            Carbon::setTestNow(Carbon::create(2027, 7, 1, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();

            $yoga->refresh();
            $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(12, $yoga->total_sisa_cuti);

            // HRD tidak boleh mengisi sisa tahun lalu > 0 jika bulan berjalan sudah melewati batas berlaku
            $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
                'role_id' => $yoga->role_id,
                'station_id' => $station->id,
                'job_title' => $yoga->job_title,
                'schedule_type' => $yoga->schedule_type,
                'sisa_cuti_tahun_lalu' => 5,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'is_active' => '1',
            ])->assertSessionHasErrors('sisa_cuti_tahun_lalu');

            // Simulasi bulan April 2027 saat batas masih Juni -> sisa tahun lalu 4 masih bertahan
            Carbon::setTestNow(Carbon::create(2027, 4, 10, 9, 0, 0, ScheduleService::TIMEZONE));
            $yoga->update(['sisa_cuti_tahun_lalu' => 4]);

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();
            $this->assertSame(4, $yoga->fresh()->sisa_cuti_tahun_lalu);

            // Jika HRD mengubah batas berlaku menjadi Maret (bulan 3), sisa tahun lalu di bulan April langsung hangus
            $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
                'carry_over_max_month' => 3,
            ])->assertRedirect();

            $this->assertSame(0, $yoga->fresh()->sisa_cuti_tahun_lalu);

            // Kembalikan batas default ke Juni lalu uji command Artisan rollover tahun 2028
            $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
                'carry_over_max_month' => 6,
            ])->assertRedirect();

            Carbon::setTestNow(Carbon::create(2028, 1, 1, 0, 5, 0, ScheduleService::TIMEZONE));
            $yoga->update([
                'cuti_quota_year' => 2027,
                'sisa_cuti_tahun_berjalan' => 2,
                'sisa_cuti_tahun_lalu' => 0,
            ]);

            $this->artisan('cuti:reset-tahunan')->assertExitCode(0);
            $yoga->refresh();
            $this->assertSame(2028, $yoga->cuti_quota_year);
            $this->assertSame(2, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(14, $yoga->total_sisa_cuti);
            $this->assertNotNull($hrdRole);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_holidays_auto_seed_fixed_dates_and_auto_sync_safely_without_overwriting_manual_entries(): void
    {
        /** @var HolidayService $holidayService */
        $holidayService = app(HolidayService::class);

        // 1. Tahun 2028 saat offline / auto_sync false -> 5 tanggal merah tetap otomatis terbuat
        config(['services.holidays.auto_sync' => false]);
        $holidays2028 = $holidayService->getNationalHolidays(2028);

        $this->assertArrayHasKey('2028-01-01', $holidays2028);
        $this->assertArrayHasKey('2028-05-01', $holidays2028);
        $this->assertArrayHasKey('2028-06-01', $holidays2028);
        $this->assertSame('Hari Kemerdekaan Republik Indonesia ke-83', $holidays2028['2028-08-17'] ?? null);
        $this->assertArrayHasKey('2028-12-25', $holidays2028);

        // 2. Tahun 2029 dengan entri manual HRD + Http::fake() auto-sync
        Holiday::create([
            'holiday_date' => '2029-05-01',
            'holiday_name' => 'Libur Buruh & Kebijakan Khusus PT META',
            'holiday_year' => 2029,
            'is_cuti_bersama' => false,
            'source' => 'manual_admin',
        ]);

        Http::fake([
            '*' => Http::response([
                'info' => ['updated' => '2029-01-01'],
                '2029-99-99' => ['summary' => ['Tanggal Tidak Valid'], 'holiday' => true],
                '2029-03-01' => ['summary' => ['Hari Biasa Informasi'], 'holiday' => false],
                '2029-05-01' => ['summary' => ['Hari Buruh Dari API'], 'holiday' => true],
                '2029-04-14' => ['summary' => ['Hari Raya Idul Fitri 1450 Hijriah'], 'holiday' => true],
                '2029-04-16' => ['summary' => ['Cuti Bersama Idul Fitri 1450 Hijriah'], 'holiday' => true],
            ], 200),
        ]);

        config(['services.holidays.auto_sync' => true]);
        $holidayService->clearYearCache(2029);
        $holidays2029 = $holidayService->getNationalHolidays(2029);

        // Entri manual HRD tetap terjaga tidak tertimpa API
        $this->assertSame('Libur Buruh & Kebijakan Khusus PT META', $holidays2029['2029-05-01'] ?? null);
        // Entri valid dari API masuk + Cuti Bersama terdeteksi
        $this->assertSame('Hari Raya Idul Fitri 1450 Hijriah', $holidays2029['2029-04-14'] ?? null);
        $this->assertTrue(Holiday::where('holiday_date', '2029-04-16')->firstOrFail()->is_cuti_bersama);
        // Tanggal tetap fallback tetap tersedia & kunci invalid diabaikan
        $this->assertArrayHasKey('2029-08-17', $holidays2029);
        $this->assertArrayNotHasKey('2029-99-99', $holidays2029);
        $this->assertArrayNotHasKey('2029-03-01', $holidays2029);

        // 3. Verifikasi Artisan command holidays:sync
        $this->artisan('holidays:sync', ['--year' => 2029])->assertExitCode(0);
    }

    public function test_hrd_can_crud_stations_and_register_dropdown_reflects_changes_dynamically(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();

        // Non-HRD dilarang mengakses manajemen Penempatan Kerja
        $this->actingAs($yoga)->get(route('hrd.stations.index'))->assertForbidden();

        // HRD membuka halaman & menambah cabang baru (hanya kategori kantor / stasiun yang diizinkan)
        $this->actingAs($hrd)->get(route('hrd.stations.index'))
            ->assertOk()
            ->assertDontSee('Offtake / Distribusi');
        $this->actingAs($hrd)->post(route('hrd.stations.store'), [
            'kode_stasiun' => 'cab_mlg',
            'name' => 'Kantor Cabang Malang',
            'type' => 'cabang',
            'address' => 'Jl. Soekarno Hatta, Malang',
        ])->assertSessionHasErrors('type');

        $this->actingAs($hrd)->post(route('hrd.stations.store'), [
            'kode_stasiun' => 'cab_mlg',
            'name' => 'Kantor Cabang Malang',
            'type' => 'kantor',
            'address' => 'Jl. Soekarno Hatta, Malang',
        ])->assertRedirect(route('hrd.stations.index'));

        $branch = Station::where('kode_stasiun', 'CAB_MLG')->firstOrFail();
        $this->assertSame('Kantor Cabang Malang', $branch->name);

        // Halaman Register sebagai guest otomatis memuat cabang baru & dapat dipilih untuk registrasi
        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Kantor Cabang Malang');

        $this->post(route('register.post'), [
            'name' => 'Andi Cabang Malang',
            'email' => 'andi.malang@umbulan.local',
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'station_id' => $branch->id,
            'schedule_type' => User::SCHEDULE_NORMAL,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('verification.notice'));

        $andi = User::where('email', 'andi.malang@umbulan.local')->firstOrFail();
        $this->assertSame($branch->id, $andi->station_id);

        // HRD memperbarui lokasi kerja (berpindah nama/alamat) -> Register & relasi user ikut terbarukan
        \Illuminate\Support\Facades\Auth::logout();
        $this->actingAs($hrd)->put(route('hrd.stations.update', $branch), [
            'kode_stasiun' => 'CAB_MLG',
            'name' => 'Kantor Cabang Malang Baru',
            'type' => 'kantor',
            'address' => 'Jl. Ijen No. 10, Malang',
        ])->assertRedirect(route('hrd.stations.index'));

        $this->assertSame('Kantor Cabang Malang Baru', $andi->fresh()->station->name);

        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Kantor Cabang Malang Baru');

        // Cabang tidak boleh dihapus selama masih ada karyawan ditempatkan di sana
        \Illuminate\Support\Facades\Auth::logout();
        $this->actingAs($hrd)->delete(route('hrd.stations.destroy', $branch))
            ->assertRedirect(route('hrd.stations.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(Station::find($branch->id));

        // Pindahkan karyawan ke Kantor Surabaya, lalu hapus cabang -> hilang dari halaman Register
        $sby = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();
        $andi->update(['station_id' => $sby->id]);

        $this->actingAs($hrd)->delete(route('hrd.stations.destroy', $branch))
            ->assertRedirect(route('hrd.stations.index'))
            ->assertSessionHas('success');
        $this->assertNull(Station::find($branch->id));

        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('Kantor Cabang Malang Baru');
    }

    public function test_profile_disables_employee_and_hrd_fields_removes_tmt_adds_wa_link_and_supports_avatar(): void
    {
        Storage::fake('public');

        // Kolom tmt_bekerja sudah dihapus dan avatar_path tersedia di users
        $this->assertFalse(Schema::hasColumn('users', 'tmt_bekerja'));
        $this->assertTrue(Schema::hasColumn('users', 'avatar_path'));

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();
        $otherStation = Station::where('id', '!=', $yoga->station_id)->firstOrFail();

        // HRD mengatur nomor WhatsApp Admin melalui pengaturan karyawan
        $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
            'carry_over_max_month' => 6,
            'admin_whatsapp_number' => '0812-3456-7890',
        ])->assertRedirect();

        // Halaman Profil tidak menampilkan TMT Bekerja, menampilkan link WA Admin, & mengunci field (baik Karyawan maupun HRD)
        foreach ([$yoga, $hrd] as $actor) {
            \Illuminate\Support\Facades\Auth::logout();
            $profileResponse = $this->actingAs($actor)->get(route('profile.edit'))->assertOk();
            $profileResponse->assertDontSee('TMT Bekerja');
            $profileResponse->assertSee('https://wa.me/6281234567890', false);
            $profileResponse->assertSee('Data Identitas Kepegawaian');
            $profileResponse->assertSee('Foto Profil (Avatar)');
            $profileResponse->assertSee('Simpan Profil Saya');
            $profileResponse->assertSee('Simpan Kata Sandi Baru');

            // Simpan form avatar secara terpisah (tidak mengubah kata sandi maupun field terkunci)
            $originalName = $actor->name;
            $originalJob = $actor->job_title;
            $originalStation = $actor->station_id;
            $originalSchedule = $actor->schedule_type;
            $originalPassword = $actor->password;

            $avatarFile = UploadedFile::fake()->image('avatar-baru.png', 200, 200);

            $this->actingAs($actor)->put(route('profile.update'), [
                'update_section' => 'avatar',
                'name' => 'Nama Bajakan',
                'nip' => 'HACK-999',
                'job_title' => 'GENERAL MANAGER',
                'gender' => $actor->gender === 'Laki-laki' ? 'Perempuan' : 'Laki-laki',
                'station_id' => $otherStation->id,
                'schedule_type' => User::SCHEDULE_ROSTER,
                'avatar' => $avatarFile,
            ])->assertRedirect(route('profile.edit'))
                ->assertSessionHas('success');

            $fresh = $actor->fresh();
            $this->assertSame($originalName, $fresh->name);
            $this->assertSame($originalJob, $fresh->job_title);
            $this->assertSame($originalStation, $fresh->station_id);
            $this->assertSame($originalSchedule, $fresh->schedule_type);
            $this->assertSame($originalPassword, $fresh->password);

            // Avatar tersimpan, dapat diakses via route avatar, dan tampil pada header
            $this->assertNotNull($fresh->avatar_path);
            Storage::disk('public')->assertExists($fresh->avatar_path);

            $this->actingAs($fresh)->get(route('avatar.show', $fresh))->assertOk();
            $this->actingAs($fresh)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('avatar.show', $fresh), false);

            // Simpan kata sandi secara terpisah (avatar tetap aman, wajib isi kata sandi)
            $this->actingAs($fresh)->put(route('profile.update'), [
                'update_section' => 'password',
                'password' => '',
                'password_confirmation' => '',
            ])->assertSessionHasErrors('password');

            $this->actingAs($fresh)->put(route('profile.update'), [
                'update_section' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])->assertRedirect(route('profile.edit'))
                ->assertSessionHas('success');

            $afterPwd = $fresh->fresh();
            $this->assertTrue(Hash::check('SandiBaru123!', $afterPwd->password));
            $this->assertSame($fresh->avatar_path, $afterPwd->avatar_path);

            // Hapus avatar mengembalikan ke fallback inisial & menghapus file fisik
            $oldPath = $afterPwd->avatar_path;
            $this->actingAs($afterPwd)->put(route('profile.update'), [
                'update_section' => 'avatar',
                'remove_avatar' => '1',
            ])->assertRedirect(route('profile.edit'));

            $this->assertNull($afterPwd->fresh()->avatar_path);
            Storage::disk('public')->assertMissing($oldPath);
        }

        // Ketika karyawan menghubungi Admin/HRD, HRD tetap dapat memperbaiki nama/NIP/gender dari menu Karyawan
        \Illuminate\Support\Facades\Auth::logout();
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'name' => 'Yoga Pratama',
            'nip' => 'EMP-2024999',
            'gender' => 'Laki-laki',
            'role_id' => $yoga->role_id,
            'station_id' => $otherStation->id,
            'job_title' => $yoga->job_title,
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
        ])->assertRedirect();

        $updatedYoga = $yoga->fresh();
        $this->assertSame('Yoga Pratama', $updatedYoga->name);
        $this->assertSame('EMP-2024999', $updatedYoga->nip);
        $this->assertSame($otherStation->id, $updatedYoga->station_id);
    }
}
