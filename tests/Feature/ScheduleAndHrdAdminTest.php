<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\JenisCuti;
use App\Models\PengajuanCar;
use App\Models\PengajuanCuti;
use App\Models\PengajuanMpr;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\HolidayService;
use App\Services\ScheduleService;
use App\Services\SecurityPinService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduleAndHrdAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $yoga;

    private User $hrd;

    protected function setUp(): void
    {
        parent::setUp();

        $stUmbulan = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $stSurabaya = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();

        $this->yoga = User::factory()->create([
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
    }

    public function test_normal_schedule_detects_working_hours_weekends_holidays_and_leave_status(): void
    {
        $yoga = $this->yoga;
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
            'no_telp' => '081234567890',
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

        $rosterUser = User::factory()->create([
            'role_id' => $roleKaryawan->id,
            'station_id' => $station->id,
            'schedule_type' => User::SCHEDULE_ROSTER,
            'roster_start_date' => '2026-12-01',
        ]);

        $tueWeek0 = Carbon::create(2026, 12, 1, 8, 0, 0, ScheduleService::TIMEZONE);
        $this->assertSame('pagi', $scheduleService->getTodaySchedule($rosterUser, $tueWeek0)['shift_type']);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $tueWeek0));

        $tueBefore7 = Carbon::create(2026, 12, 8, 6, 30, 0, ScheduleService::TIMEZONE);
        $this->assertSame('pagi', $scheduleService->getTodaySchedule($rosterUser, $tueBefore7)['shift_type']);

        $tueNight = Carbon::create(2026, 12, 8, 21, 0, 0, ScheduleService::TIMEZONE);
        $this->assertSame('malam', $scheduleService->getTodaySchedule($rosterUser, $tueNight)['shift_type']);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $tueNight));

        $wedEarly = Carbon::create(2026, 12, 9, 2, 30, 0, ScheduleService::TIMEZONE);
        $this->assertTrue($scheduleService->isUserWorkingNow($rosterUser, $wedEarly));

        $wedNoon = Carbon::create(2026, 12, 9, 12, 0, 0, ScheduleService::TIMEZONE);
        $this->assertFalse($scheduleService->isUserWorkingNow($rosterUser, $wedNoon));

        $tueLibur = Carbon::create(2026, 12, 15, 10, 0, 0, ScheduleService::TIMEZONE);
        $schedLibur = $scheduleService->getTodaySchedule($rosterUser, $tueLibur);
        $this->assertSame('libur', $schedLibur['shift_type']);
        $this->assertTrue($schedLibur['is_day_off']);
        $this->assertFalse($scheduleService->isUserWorkingNow($rosterUser, $tueLibur));
    }

    public function test_leave_duration_excludes_national_holidays_for_normal_and_libur_weeks_for_roster(): void
    {
        $yoga = $this->yoga;
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        $cutiService = app(CutiService::class);

        $daysNormal = $cutiService->hitungTotalHari(
            Carbon::parse('2026-12-23'),
            Carbon::parse('2026-12-28'),
            $jenisCuti,
            $yoga
        );
        $this->assertSame(2, $daysNormal);

        $roleKaryawan = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $rosterUser = User::factory()->create([
            'role_id' => $roleKaryawan->id,
            'schedule_type' => User::SCHEDULE_ROSTER,
            'roster_start_date' => '2026-12-01',
        ]);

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

        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan_cuti' => 'Urusan keluarga awal',
            'no_telp' => '081234567890',
            'security_pin' => '123456',
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->firstOrFail();
        $this->assertSame(2, $pengajuan->total_hari);

        // Edit pengajuan sebelum upload TTD (wajib PIN)
        $this->actingAs($yoga)->get(route('cuti.edit', $pengajuan))->assertOk();
        $this->actingAs($yoga)->put(route('cuti.update', $pengajuan), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-23',
            'alasan_cuti' => 'Urusan keluarga diperpanjang',
            'no_telp' => '081299900011',
            'security_pin' => '123456',
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame(3, $pengajuan->total_hari);
        $this->assertSame('Urusan keluarga diperpanjang', $pengajuan->alasan_cuti);
        $this->assertSame('081299900011', $pengajuan->no_telp);

        // Upload scan -> HRD mendapat notifikasi -> HRD tolak -> Yoga mendapat notifikasi -> Yoga upload ulang -> HRD approve
        $this->actingAs($yoga)->post(route('cuti.upload-scan', $pengajuan), [
            'scan_dokumen' => UploadedFile::fake()->create('scan1.pdf', 100, 'application/pdf'),
            'security_pin' => '123456',
        ])->assertRedirect(route('cuti.show', $pengajuan));

        $this->assertGreaterThanOrEqual(1, $hrd->unreadNotifications()->count());

        $this->actingAs($hrd)->post(route('hrd.cuti.reject', $pengajuan), [
            'catatan_penolakan' => 'Scan terpotong, silakan unggah ulang.',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.cuti.show', $pengajuan));

        $this->assertGreaterThanOrEqual(1, $yoga->unreadNotifications()->count());

        $oldRejectedScanPath = $pengajuan->fresh()->scan_dokumen_path;
        Storage::disk('public')->assertExists($oldRejectedScanPath);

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

        // Revisi form yang ditolak mempertahankan status rejected
        $this->actingAs($yoga)->put(route('cuti.update', $pengajuan), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'alasan_cuti' => 'Ubah menjadi 1 hari saja sesuai arahan HRD',
            'no_telp' => '081299900011',
            'security_pin' => '123456',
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
            'security_pin' => '123456',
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
            'no_telp' => '081299900011',
            'security_pin' => '123456',
        ])->assertRedirect(route('cuti.show', $pengajuan));
        $this->assertSame(1, $pengajuan->fresh()->total_hari);

        $this->actingAs($yoga)->post(route('notifications.read_all'))->assertRedirect();
        $this->assertSame(0, $yoga->fresh()->unreadNotifications()->count());
    }

    public function test_hrd_can_manage_employees_holidays_and_export_sanitized_csv(): void
    {
        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();
        $station = Station::firstOrFail();
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $this->actingAs($yoga)->get(route('hrd.karyawan.index'))->assertForbidden();
        $this->actingAs($yoga)->get(route('hrd.holidays.index'))->assertForbidden();
        $this->actingAs($yoga)->get(route('hrd.laporan.index'))->assertForbidden();

        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'station_id' => $station->id,
            'job_title' => 'SPV OPERATOR (Umbulan)',
            'schedule_type' => User::SCHEDULE_ROSTER,
            'current_shift_choice' => 'malam',
            'sisa_cuti_tahun_lalu' => 0,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 10,
            'security_pin' => '123456',
        ])->assertRedirect();

        $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
            'carry_over_max_month' => 6,
            'security_pin' => '123456',
        ])->assertRedirect();

        $yoga->refresh();
        $this->assertSame('SPV OPERATOR (Umbulan)', $yoga->job_title);
        $this->assertSame(User::SCHEDULE_ROSTER, $yoga->schedule_type);
        $this->assertNotNull($yoga->roster_start_date);
        $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
        $this->assertSame(10, $yoga->total_sisa_cuti);

        $this->actingAs($hrd)->get(route('hrd.holidays.index', ['year' => 2026]))->assertOk();
        $this->actingAs($hrd)->get(route('hrd.karyawan.index'))
            ->assertOk()
            ->assertSee($yoga->nik)
            ->assertDontSee('PIN Aktif')
            ->assertDontSee('Atasan Langsung');

        $this->actingAs($hrd)->post(route('hrd.holidays.store'), [
            'holiday_date' => '2026-12-30',
            'holiday_name' => 'Cuti Bersama Perusahaan',
            'is_cuti_bersama' => '1',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));

        $holiday = Holiday::where('holiday_date', '2026-12-30')->firstOrFail();
        $this->assertTrue($holiday->is_cuti_bersama);
        $this->assertSame(2026, $holiday->holiday_year);

        $this->actingAs($hrd)->put(route('hrd.holidays.update', $holiday), [
            'holiday_date' => '2026-12-30',
            'holiday_name' => 'Cuti Bersama Akhir Tahun',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));

        $this->assertSame('Cuti Bersama Akhir Tahun', $holiday->fresh()->holiday_name);

        $this->actingAs($hrd)->delete(route('hrd.holidays.destroy', $holiday), [
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2026]));
        $this->assertNull(Holiday::find($holiday->id));

        PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-202612-9991',
            'user_id' => $yoga->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'total_hari' => 1,
            'alasan_cuti' => '=CMD|calc',
            'no_telp' => '081234567890',
            'status' => PengajuanCuti::STATUS_APPROVED,
        ]);

        $this->actingAs($hrd)->get(route('hrd.laporan.index', ['year' => 2026]))
            ->assertOk()
            ->assertSee('CUTI-202612-9991');

        $this->actingAs($hrd)->post(route('hrd.laporan.export'), [
            'year' => 2026,
            'security_pin' => '999999',
        ])->assertSessionHasErrors('security_pin');

        $csvResponse = $this->actingAs($hrd)->post(route('hrd.laporan.export'), [
            'year' => 2026,
            'security_pin' => '123456',
        ]);
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD|calc", $csvContent);

        $this->actingAs($yoga)->get(route('dashboard'))->assertOk();
        $this->actingAs($yoga)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Atasan Langsung');
        $this->actingAs($yoga)->get(route('cuti.create'))
            ->assertOk()
            ->assertDontSee('Atasan Penandatangan');
        $this->actingAs($yoga)->get(route('cuti.index'))->assertOk();
        $this->actingAs($hrd)->get(route('hrd.cuti.index'))->assertOk();
    }

    public function test_unused_leave_carries_over_and_is_deducted_first_within_cutoff_month(): void
    {
        Storage::fake('public');

        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $jenisCutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        $yoga->update([
            'cuti_quota_year' => 2026,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 6,
            'sisa_cuti_tahun_lalu' => 0,
        ]);

        try {
            Carbon::setTestNow(Carbon::create(2027, 1, 4, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();

            $yoga->refresh();
            $this->assertSame(2027, $yoga->cuti_quota_year);
            $this->assertSame(6, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->kuota_cuti_tahun_berjalan);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(18, $yoga->total_sisa_cuti);

            Carbon::setTestNow(Carbon::create(2027, 3, 1, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)
                ->post(route('cuti.store'), [
                    'jenis_cuti_id' => $jenisCutiTahunan->id,
                    'tanggal_mulai' => '2027-03-01',
                    'tanggal_selesai' => '2027-03-03',
                    'tunjangan_cuti' => '0',
                    'alasan_cuti' => 'Keperluan keluarga bulan Maret',
                    'no_telp' => '081234567890',
                    'security_pin' => '123456',
                    'submit_action' => PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                ])
                ->assertRedirect();

            $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->latest('id')->firstOrFail();
            $this->assertSame(3, $pengajuan->total_hari);

            $this->actingAs($yoga)
                ->post(route('cuti.upload-scan', $pengajuan), [
                    'scan_dokumen' => UploadedFile::fake()->create('ttd_maret.pdf', 100, 'application/pdf'),
                    'security_pin' => '123456',
                ])
                ->assertRedirect(route('cuti.show', $pengajuan));

            $this->actingAs($hrd)
                ->post(route('hrd.cuti.approve', $pengajuan), [
                    'verifikasi_ttd_atasan' => '1',
                    'catatan_hrd' => 'Disetujui menggunakan sisa tahun lalu terlebih dahulu',
                    'security_pin' => '123456',
                ])
                ->assertRedirect();

            $yoga->refresh();
            $this->assertSame(3, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(15, $yoga->total_sisa_cuti);

            Carbon::setTestNow(Carbon::create(2027, 6, 15, 9, 0, 0, ScheduleService::TIMEZONE));
            $yoga->update(['sisa_cuti_tahun_berjalan' => 1]);

            $this->actingAs($yoga)
                ->post(route('cuti.store'), [
                    'jenis_cuti_id' => $jenisCutiTahunan->id,
                    'tanggal_mulai' => '2027-07-05',
                    'tanggal_selesai' => '2027-07-06',
                    'tunjangan_cuti' => '0',
                    'alasan_cuti' => 'Cuti bulan Juli',
                    'no_telp' => '081234567890',
                    'security_pin' => '123456',
                    'submit_action' => PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                ])
                ->assertSessionHasErrors('error');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_carry_over_balance_forfeits_after_cutoff_month_and_hrd_can_configure_cutoff_month(): void
    {
        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();
        $station = Station::firstOrFail();

        $yoga->update([
            'cuti_quota_year' => 2027,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_lalu' => 6,
        ]);

        try {
            Carbon::setTestNow(Carbon::create(2027, 7, 1, 9, 0, 0, ScheduleService::TIMEZONE));

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();

            $yoga->refresh();
            $this->assertSame(0, $yoga->sisa_cuti_tahun_lalu);
            $this->assertSame(12, $yoga->sisa_cuti_tahun_berjalan);
            $this->assertSame(12, $yoga->total_sisa_cuti);

            $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
                'role_id' => $yoga->role_id,
                'station_id' => $station->id,
                'job_title' => $yoga->job_title,
                'schedule_type' => $yoga->schedule_type,
                'sisa_cuti_tahun_lalu' => 5,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'is_active' => '1',
                'security_pin' => '123456',
            ])->assertSessionHasErrors('sisa_cuti_tahun_lalu');

            Carbon::setTestNow(Carbon::create(2027, 4, 10, 9, 0, 0, ScheduleService::TIMEZONE));
            $yoga->update(['sisa_cuti_tahun_lalu' => 4]);

            $this->actingAs($yoga)->get(route('dashboard'))->assertOk();
            $this->assertSame(4, $yoga->fresh()->sisa_cuti_tahun_lalu);

            $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
                'carry_over_max_month' => 3,
                'security_pin' => '123456',
            ])->assertRedirect();

            $this->assertSame(0, $yoga->fresh()->sisa_cuti_tahun_lalu);

            $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
                'carry_over_max_month' => 6,
                'security_pin' => '123456',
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

        config(['services.holidays.auto_sync' => false]);
        $holidays2028 = $holidayService->getNationalHolidays(2028);

        $this->assertArrayHasKey('2028-01-01', $holidays2028);
        $this->assertArrayHasKey('2028-05-01', $holidays2028);
        $this->assertArrayHasKey('2028-06-01', $holidays2028);
        $this->assertSame('Hari Kemerdekaan Republik Indonesia ke-83', $holidays2028['2028-08-17'] ?? null);
        $this->assertArrayHasKey('2028-12-25', $holidays2028);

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

        $this->assertSame('Libur Buruh & Kebijakan Khusus PT META', $holidays2029['2029-05-01'] ?? null);
        $this->assertSame('Hari Raya Idul Fitri 1450 Hijriah', $holidays2029['2029-04-14'] ?? null);
        $this->assertTrue(Holiday::where('holiday_date', '2029-04-16')->firstOrFail()->is_cuti_bersama);
        $this->assertArrayHasKey('2029-08-17', $holidays2029);
        $this->assertArrayNotHasKey('2029-99-99', $holidays2029);
        $this->assertArrayNotHasKey('2029-03-01', $holidays2029);

        $this->artisan('holidays:sync', ['--year' => 2029])->assertExitCode(0);
    }

    public function test_hrd_can_crud_stations_and_profile_reflects_changes_dynamically(): void
    {
        $yoga = $this->yoga;
        $hrd = $this->hrd;

        $this->actingAs($yoga)->get(route('hrd.stations.index'))->assertForbidden();

        $this->actingAs($hrd)->get(route('hrd.stations.index'))
            ->assertOk()
            ->assertDontSee('Offtake / Distribusi');
        $this->actingAs($hrd)->post(route('hrd.stations.store'), [
            'kode_stasiun' => 'cab_mlg',
            'name' => 'Kantor Cabang Malang',
            'type' => 'cabang',
            'address' => 'Jl. Soekarno Hatta, Malang',
            'security_pin' => '123456',
        ])->assertSessionHasErrors('type');

        $this->actingAs($hrd)->post(route('hrd.stations.store'), [
            'kode_stasiun' => 'cab_mlg',
            'name' => 'Kantor Cabang Malang',
            'type' => 'kantor',
            'address' => 'Jl. Soekarno Hatta, Malang',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.stations.index'));

        $branch = Station::where('kode_stasiun', 'CAB_MLG')->firstOrFail();
        $this->assertSame('Kantor Cabang Malang', $branch->name);

        // Profil karyawan memuat cabang baru di dropdown penempatan (read-only)
        $andi = User::factory()->create([
            'nik' => 'EMP-MLG-01',
            'name' => 'Andi Cabang Malang',
            'station_id' => $branch->id,
        ]);
        $this->actingAs($andi)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kantor Cabang Malang');

        // HRD memperbarui lokasi kerja -> relasi & Profil ikut terbarukan
        $this->actingAs($hrd)->put(route('hrd.stations.update', $branch), [
            'kode_stasiun' => 'CAB_MLG',
            'name' => 'Kantor Cabang Malang Baru',
            'type' => 'kantor',
            'address' => 'Jl. Ijen No. 10, Malang',
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.stations.index'));

        $this->assertSame('Kantor Cabang Malang Baru', $andi->fresh()->station->name);
        $this->actingAs($andi)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kantor Cabang Malang Baru');

        // Cabang tidak boleh dihapus selama masih ada karyawan ditempatkan di sana
        $this->actingAs($hrd)->delete(route('hrd.stations.destroy', $branch), [
            'security_pin' => '123456',
        ])
            ->assertRedirect(route('hrd.stations.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(Station::find($branch->id));

        $sby = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();
        $andi->update(['station_id' => $sby->id]);

        $this->actingAs($hrd)->delete(route('hrd.stations.destroy', $branch), [
            'security_pin' => '123456',
        ])
            ->assertRedirect(route('hrd.stations.index'))
            ->assertSessionHas('success');
        $this->assertNull(Station::find($branch->id));
    }

    public function test_profile_locks_pin_and_fields_requires_pin_for_avatar_or_password_and_hrd_can_reset_pin(): void
    {
        Storage::fake('public');

        $this->assertFalse(Schema::hasColumn('users', 'tmt_bekerja'));
        $this->assertFalse(Schema::hasColumn('users', 'email'));
        $this->assertTrue(Schema::hasColumn('users', 'avatar_path'));
        $this->assertTrue(Schema::hasTable('user_pins'));

        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $otherStation = Station::where('id', '!=', $yoga->station_id)->firstOrFail();

        // HRD mengatur nomor WhatsApp Admin melalui pengaturan karyawan
        $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
            'carry_over_max_month' => 6,
            'admin_whatsapp_number' => '0812-3456-7890',
            'security_pin' => '123456',
        ])->assertRedirect();

        foreach ([$yoga, $hrd] as $actor) {
            Auth::logout();
            $profileResponse = $this->actingAs($actor)->get(route('profile.edit'))->assertOk();
            $profileResponse->assertDontSee('TMT Bekerja');
            $profileResponse->assertDontSee('Alamat Email');
            $profileResponse->assertSee('https://wa.me/6281234567890', false);
            $profileResponse->assertSee('PIN Keamanan (6 Digit)');
            $profileResponse->assertSee('Foto Profil (Avatar)');
            $profileResponse->assertSee('Simpan Profil Saya');
            $profileResponse->assertSee('Simpan PIN Baru');
            $profileResponse->assertSee('Simpan Kata Sandi Baru');

            // Simpan profil / avatar TANPA atau DENGAN PIN salah harus ditolak
            $this->actingAs($actor)->put(route('profile.update'), [
                'update_section' => 'avatar',
                'avatar' => UploadedFile::fake()->image('avatar-fail.png', 200, 200),
                'security_pin' => '999999',
            ])->assertSessionHasErrors('security_pin');

            $originalName = $actor->name;
            $originalJob = $actor->job_title;
            $originalStation = $actor->station_id;
            $originalSchedule = $actor->schedule_type;
            $originalPassword = $actor->password;

            $avatarFile = UploadedFile::fake()->image('avatar-baru.png', 200, 200);

            // Simpan profil / avatar dengan PIN benar -> berhasil, tapi field terkunci tetap utuh
            $this->actingAs($actor)->put(route('profile.update'), [
                'update_section' => 'avatar',
                'name' => 'Nama Bajakan',
                'nik' => 'HACK-999',
                'job_title' => 'GENERAL MANAGER',
                'gender' => $actor->gender === 'Laki-laki' ? 'Perempuan' : 'Laki-laki',
                'station_id' => $otherStation->id,
                'schedule_type' => User::SCHEDULE_ROSTER,
                'avatar' => $avatarFile,
                'security_pin' => '123456',
            ])->assertRedirect(route('profile.edit'))
                ->assertSessionHas('success');

            $fresh = $actor->fresh();
            $this->assertSame($originalName, $fresh->name);
            $this->assertSame($originalJob, $fresh->job_title);
            $this->assertSame($originalStation, $fresh->station_id);
            $this->assertSame($originalSchedule, $fresh->schedule_type);
            $this->assertSame($originalPassword, $fresh->password);

            $this->assertNotNull($fresh->avatar_path);
            Storage::disk('public')->assertExists($fresh->avatar_path);

            $this->actingAs($fresh)->get(route('avatar.show', $fresh))->assertOk();
            $this->actingAs($fresh)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('avatar.show', $fresh), false);

            // Simpan kata sandi dengan PIN salah ditolak
            $this->actingAs($fresh)->put(route('profile.update'), [
                'update_section' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
                'security_pin' => '000000',
            ])->assertSessionHasErrors('security_pin');

            // Simpan kata sandi dengan PIN benar berhasil
            $this->actingAs($fresh)->put(route('profile.update'), [
                'update_section' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
                'security_pin' => '123456',
            ])->assertRedirect(route('profile.edit'))
                ->assertSessionHas('success');

            $afterPwd = $fresh->fresh();
            $this->assertTrue(Hash::check('SandiBaru123!', $afterPwd->password));
            $this->assertSame($fresh->avatar_path, $afterPwd->avatar_path);

            // Hapus avatar dengan PIN benar
            $oldPath = $afterPwd->avatar_path;
            $this->actingAs($afterPwd)->put(route('profile.update'), [
                'update_section' => 'avatar',
                'remove_avatar' => '1',
                'security_pin' => '123456',
            ])->assertRedirect(route('profile.edit'));

            $this->assertNull($afterPwd->fresh()->avatar_path);
            Storage::disk('public')->assertMissing($oldPath);

            // Semua user (Karyawan & HRD) dapat ganti PIN dengan wajib memasukkan password saat ini (tanpa PIN)
            $this->actingAs($afterPwd)->put(route('profile.update'), [
                'update_section' => 'pin',
                'current_password' => 'PasswordSalah',
                'new_pin' => '654321',
                'new_pin_confirmation' => '654321',
            ])->assertSessionHasErrors('current_password');

            $this->actingAs($afterPwd)->put(route('profile.update'), [
                'update_section' => 'pin',
                'current_password' => 'SandiBaru123!',
                'new_pin' => '654321',
                'new_pin_confirmation' => '654321',
            ])->assertRedirect(route('profile.edit'))
                ->assertSessionHas('success');

            $pinService = app(SecurityPinService::class);
            $this->assertFalse($pinService->verify($afterPwd->fresh(), '123456')['valid']);
            $this->assertTrue($pinService->verify($afterPwd->fresh(), '654321')['valid']);

            // Kembalikan PIN ke 123456 agar iterasi / langkah lanjutan konsisten
            $this->actingAs($afterPwd)->put(route('profile.update'), [
                'update_section' => 'pin',
                'current_password' => 'SandiBaru123!',
                'new_pin' => '123456',
                'new_pin_confirmation' => '123456',
            ])->assertRedirect(route('profile.edit'));
        }

        // Ketika karyawan lupa PIN, Administrator (Role 4) mengatur PIN baru dari halaman Settingan Akun Karyawan
        $admin = User::factory()->admin()->create(['nik' => 'ADM-2026001']);
        Auth::logout();
        $this->actingAs($admin)->post(route('admin.accounts.reset-pin', $yoga), [
            'new_pin' => '246810',
            'security_pin' => '123456',
        ])->assertRedirect();

        $reloadedYoga = $yoga->fresh('userPin');
        $this->assertFalse($reloadedYoga->needsPinSetup());
        $this->assertFalse($reloadedYoga->needsInitialPasswordChange());
        $this->assertTrue(app(SecurityPinService::class)->verify($reloadedYoga, '246810')['valid']);
        $this->assertTrue(Hash::check('SandiBaru123!', $reloadedYoga->password));

        Auth::logout();
        $this->post(route('login.post'), [
            'nik' => $yoga->nik,
            'password' => 'SandiBaru123!',
        ])->assertRedirect(route('dashboard'));
        Auth::logout();

        // Administrator memperbarui identitas akun & HRD memperbarui penempatan kerja
        $this->actingAs($admin)->put(route('admin.accounts.update', $yoga), [
            'name' => 'Yoga Pratama',
            'nik' => 'EMP-2024999',
            'gender' => 'Laki-laki',
            'role_id' => $yoga->role_id,
            'is_active' => '1',
            'security_pin' => '123456',
        ])->assertRedirect();

        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'station_id' => $otherStation->id,
            'job_title' => $yoga->job_title,
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
            'security_pin' => '123456',
        ])->assertRedirect();

        $updatedYoga = $yoga->fresh();
        $this->assertSame('Yoga Pratama', $updatedYoga->name);
        $this->assertSame('EMP-2024999', $updatedYoga->nik);
        $this->assertSame($otherStation->id, $updatedYoga->station_id);
    }

    public function test_hrd_sensitive_actions_require_valid_6_digit_security_pin(): void
    {
        Http::fake([
            '*' => Http::response([
                'info' => ['updated' => '2030-01-01'],
                '2030-04-04' => ['summary' => ['Hari Raya Nyepi'], 'holiday' => true],
            ], 200),
        ]);

        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $station = Station::firstOrFail();

        $resetAttempts = function () use ($hrd): void {
            $hrd->userPin()->update([
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        };

        // 1. Kelola Karyawan (update, reset PIN, pengaturan) ditolak jika PIN kosong/salah
        $originalName = $yoga->name;
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'name' => 'Diubah Tanpa PIN',
            'role_id' => $yoga->role_id,
            'station_id' => $station->id,
            'job_title' => $yoga->job_title,
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
        ])->assertSessionHasErrors('security_pin');
        $this->assertSame($originalName, $yoga->fresh()->name);

        $admin = User::factory()->admin()->create(['nik' => 'ADM-2026002']);

        $this->actingAs($admin)->post(route('admin.accounts.reset-pin', $yoga), [
            'new_pin' => '654321',
            'security_pin' => '999999',
        ])->assertSessionHasErrors('security_pin');
        $this->assertFalse($yoga->fresh('userPin')->needsPinSetup());

        $this->actingAs($hrd)->put(route('hrd.karyawan.settings'), [
            'carry_over_max_month' => 9,
            'security_pin' => '888888',
        ])->assertSessionHasErrors('security_pin');

        $resetAttempts();

        // 2. Lokasi Kerja / Stasiun (store, update, destroy) ditolak jika PIN salah
        $this->actingAs($hrd)->post(route('hrd.stations.store'), [
            'kode_stasiun' => 'UNAUTHORIZED_SITE',
            'name' => 'Lokasi Tanpa PIN',
            'type' => 'kantor',
            'security_pin' => '000000',
        ])->assertSessionHasErrors('security_pin');
        $this->assertNull(Station::where('kode_stasiun', 'UNAUTHORIZED_SITE')->first());

        $originalStationName = $station->name;
        $this->actingAs($hrd)->put(route('hrd.stations.update', $station), [
            'kode_stasiun' => $station->kode_stasiun,
            'name' => 'Station Dibajak',
            'type' => $station->type,
            'security_pin' => '111111',
        ])->assertSessionHasErrors('security_pin');
        $this->assertSame($originalStationName, $station->fresh()->name);

        $this->actingAs($hrd)->delete(route('hrd.stations.destroy', $station), [
            'security_pin' => '222222',
        ])->assertSessionHasErrors('security_pin');
        $this->assertNotNull(Station::find($station->id));

        $resetAttempts();

        // 3. Hari Libur Nasional (store, sync, update, destroy) ditolak jika PIN salah & berhasil saat PIN valid
        $holiday = Holiday::create([
            'holiday_date' => '2030-11-11',
            'holiday_name' => 'Libur Uji Awal',
            'holiday_year' => 2030,
            'is_cuti_bersama' => false,
            'source' => 'manual_admin',
        ]);

        $this->actingAs($hrd)->post(route('hrd.holidays.store'), [
            'holiday_date' => '2030-12-26',
            'holiday_name' => 'Libur Tanpa PIN',
            'security_pin' => '333333',
        ])->assertSessionHasErrors('security_pin');
        $this->assertNull(Holiday::where('holiday_date', '2030-12-26')->first());

        $this->actingAs($hrd)->post(route('hrd.holidays.sync'), [
            'year' => 2030,
            'security_pin' => '444444',
        ])->assertSessionHasErrors('security_pin');

        $this->actingAs($hrd)->put(route('hrd.holidays.update', $holiday), [
            'holiday_date' => '2030-11-11',
            'holiday_name' => 'Diubah Tanpa PIN',
            'security_pin' => '555555',
        ])->assertSessionHasErrors('security_pin');
        $this->assertSame('Libur Uji Awal', $holiday->fresh()->holiday_name);

        $this->actingAs($hrd)->delete(route('hrd.holidays.destroy', $holiday), [
            'security_pin' => '777777',
        ])->assertSessionHasErrors('security_pin');
        $this->assertNotNull(Holiday::find($holiday->id));

        $resetAttempts();

        // Sinkronisasi API hari libur berhasil dengan PIN valid
        $this->actingAs($hrd)->post(route('hrd.holidays.sync'), [
            'year' => 2030,
            'security_pin' => '123456',
        ])->assertRedirect(route('hrd.holidays.index', ['year' => 2030]));
        $this->assertNotNull(Holiday::where('holiday_date', '2030-04-04')->first());

        // 4. 5x salah PIN berturut-turut mengunci sementara aksi HRD (proteksi brute-force pengambilalihan akun)
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($hrd)->post(route('hrd.laporan.export'), [
                'year' => 2026,
                'security_pin' => '999999',
            ])->assertSessionHasErrors('security_pin');
        }

        $this->actingAs($hrd)->post(route('hrd.laporan.export'), [
            'year' => 2026,
            'security_pin' => '123456',
        ])->assertSessionHasErrors('security_pin');
    }

    public function test_employee_can_hold_two_job_titles_and_cuti_form_prints_both_without_selection(): void
    {
        $yoga = $this->yoga;
        $hrd = $this->hrd;
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();

        // Jabatan kedua tidak boleh sama dengan jabatan utama
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'role_id' => $yoga->role_id,
            'station_id' => $yoga->station_id,
            'job_title' => 'PROCUREMENT',
            'secondary_job_title' => 'PROCUREMENT',
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
            'security_pin' => '123456',
        ])->assertSessionHasErrors('secondary_job_title');

        // HRD menetapkan 2 jabatan sekaligus pada 1 user
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'role_id' => $yoga->role_id,
            'station_id' => $yoga->station_id,
            'job_title' => 'PROCUREMENT',
            'secondary_job_title' => 'OPERATIONAL',
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
            'security_pin' => '123456',
        ])->assertRedirect();

        $yoga->refresh();
        $this->assertSame('PROCUREMENT', $yoga->job_title);
        $this->assertSame('OPERATIONAL', $yoga->secondary_job_title);
        $this->assertSame('PROCUREMENT / OPERATIONAL', $yoga->display_job_title);

        // Profil, halaman daftar HRD, & pencarian HRD menampilkan kedua jabatan
        $this->actingAs($hrd)->get(route('hrd.karyawan.index', ['q' => 'OPERATIONAL']))
            ->assertOk()
            ->assertSee('PROCUREMENT / OPERATIONAL');
        $this->actingAs($yoga)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('PROCUREMENT')
            ->assertSee('OPERATIONAL');

        // Ajukan cuti tanpa perlu memilih jabatan mana yang ditampilkan
        $this->actingAs($yoga)->post(route('cuti.store'), [
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'alasan_cuti' => 'Urusan keluarga',
            'no_telp' => '081234567890',
            'security_pin' => '123456',
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('user_id', $yoga->id)->latest('id')->firstOrFail();

        // Pada formulir cetak cuti, Bagian & blok tanda tangan otomatis berisi kedua jabatan
        $this->actingAs($yoga)->get(route('cuti.cetak', $pengajuan))
            ->assertOk()
            ->assertSee('PROCUREMENT / OPERATIONAL');

        // Hapus jabatan kedua & uji jabatan baru SPV MAINTANANCE (Umbulan) -> cetak form cuti menampilkan 1 jabatan tersebut
        $this->actingAs($hrd)->put(route('hrd.karyawan.update', $yoga), [
            'role_id' => $yoga->role_id,
            'station_id' => $yoga->station_id,
            'job_title' => 'SPV MAINTANANCE (Umbulan)',
            'secondary_job_title' => '',
            'schedule_type' => $yoga->schedule_type,
            'sisa_cuti_tahun_lalu' => $yoga->sisa_cuti_tahun_lalu,
            'kuota_cuti_tahun_berjalan' => $yoga->kuota_cuti_tahun_berjalan,
            'sisa_cuti_tahun_berjalan' => $yoga->sisa_cuti_tahun_berjalan,
            'security_pin' => '123456',
        ])->assertRedirect();

        $this->assertNull($yoga->fresh()->secondary_job_title);
        $this->assertContains('SPV MAINTANANCE (Umbulan)', User::allJobTitles());
        $this->actingAs($yoga)->get(route('cuti.cetak', $pengajuan))
            ->assertOk()
            ->assertSee('SPV MAINTANANCE (Umbulan)')
            ->assertDontSee('PROCUREMENT / OPERATIONAL');
    }

    public function test_hrd_modal_provides_three_credential_reset_actions_without_resetting_roles_or_records(): void
    {
        $yoga = $this->yoga;
        $admin = User::factory()->admin()->create(['nik' => 'ADM-2026003']);
        $jenisCuti = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->firstOrFail();
        $pinService = app(SecurityPinService::class);

        $yoga->update([
            'password' => Hash::make('SandiLamaYoga99!'),
            'sisa_cuti_tahun_berjalan' => 7,
        ]);

        // Buat histori Cuti, CAR & MPR milik user agar dipastikan tidak ikut terhapus/reset
        $yogaCuti = PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-TEST-001',
            'user_id' => $yoga->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-21',
            'total_hari' => 1,
            'alasan_cuti' => 'Keperluan keluarga',
            'no_telp' => '081234567890',
            'status' => 'approved',
        ]);
        $yogaCar = PengajuanCar::create([
            'nomor_pengajuan' => 'CAR-TEST-001',
            'user_id' => $yoga->id,
            'tanggal_pengajuan' => '2026-12-21',
            'priority' => 'Normal',
            'alasan_pembelian' => 'Pembelian sparepart pompa',
            'status' => 'dicairkan',
        ]);
        $yogaMpr = PengajuanMpr::create([
            'nomor_pengajuan' => 'MPR-TEST-001',
            'user_id' => $yoga->id,
            'tanggal_pengajuan' => '2026-12-21',
            'priority' => 'Normal',
            'department' => 'Operasional',
            'delivery_point' => 'Umbulan',
            'keperluan_urgensi' => 'Pengadaan valve',
            'status' => 'sudah_po',
        ]);

        // Non-Admin (termasuk HRD 3.1 dan Karyawan) dilarang mengakses endpoint reset kredensial & Admin wajib verifikasi PIN
        $this->actingAs($yoga)->post(route('admin.accounts.reset-password-pin', $yoga), [
            'new_password' => 'PassHack99!',
            'new_pin' => '112233',
            'security_pin' => '123456',
        ])->assertForbidden();

        $this->actingAs($this->hrd)->post(route('admin.accounts.reset-password-pin', $yoga), [
            'new_password' => 'PassHrdAttempt99!',
            'new_pin' => '112233',
            'security_pin' => '123456',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.accounts.reset-pin', $yoga), [
            'new_pin' => '334455',
            'security_pin' => '000000',
        ])->assertSessionHasErrors('security_pin');

        // Halaman Settingan Akun Karyawan (Role 4) menampilkan tombol Atur Akun & Reset + 3 pilihan reset di dalam modal
        $indexResponse = $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk();
        $indexResponse->assertSee('Atur Akun &amp; Reset', false)
            ->assertSee('Reset Akses Akun (Lupa PIN / Password)')
            ->assertSee('Reset PIN')
            ->assertSee('Reset Password')
            ->assertSee('Reset Password &amp; PIN', false);

        // 1. Admin mereset PIN saja (input PIN baru) -> password lama & data lain tetap utuh
        $this->actingAs($admin)->post(route('admin.accounts.reset-pin', $yoga), [
            'new_pin' => '334455',
            'security_pin' => '123456',
        ])->assertRedirect();

        $afterPinReset = $yoga->fresh(['role', 'userPin']);
        $this->assertTrue(Hash::check('SandiLamaYoga99!', $afterPinReset->password));
        $this->assertFalse($pinService->verify($afterPinReset, '123456')['valid']);
        $this->assertTrue($pinService->verify($afterPinReset, '334455')['valid']);
        $this->assertSame($yoga->role_id, $afterPinReset->role_id);
        $this->assertSame(7, $afterPinReset->sisa_cuti_tahun_berjalan);

        // 2. Admin mereset Password saja (input password baru) -> PIN lama tetap dipertahankan
        $this->actingAs($admin)->post(route('admin.accounts.reset-password', $yoga), [
            'new_password' => 'PassBaruHRD99!',
            'security_pin' => '123456',
        ])->assertRedirect();

        $afterPwdReset = $yoga->fresh('userPin');
        $this->assertTrue(Hash::check('PassBaruHRD99!', $afterPwdReset->password));
        $this->assertFalse(Hash::check('SandiLamaYoga99!', $afterPwdReset->password));
        $this->assertTrue($pinService->verify($afterPwdReset, '334455')['valid']);

        // 3. Admin mereset Password & PIN sekaligus -> keduanya berubah ke input Admin, role & histori Cuti/CAR/MPR aman
        $this->actingAs($admin)->post(route('admin.accounts.reset-password-pin', $yoga), [
            'new_password' => 'KredensialBaru77!',
            'new_pin' => '889900',
            'security_pin' => '123456',
        ])->assertRedirect();

        $afterBothReset = $yoga->fresh(['role', 'userPin']);
        $this->assertTrue(Hash::check('KredensialBaru77!', $afterBothReset->password));
        $this->assertFalse($pinService->verify($afterBothReset, '334455')['valid']);
        $this->assertTrue($pinService->verify($afterBothReset, '889900')['valid']);
        $this->assertSame($yoga->role_id, $afterBothReset->role_id);
        $this->assertSame(7, $afterBothReset->sisa_cuti_tahun_berjalan);
        $this->assertDatabaseHas('pengajuan_cutis', ['id' => $yogaCuti->id, 'status' => 'approved']);
        $this->assertDatabaseHas('procurements', ['id' => $yogaCar->id, 'nomor_pengajuan' => 'CAR-TEST-001']);
        $this->assertDatabaseHas('procurements', ['id' => $yogaMpr->id, 'nomor_pengajuan' => 'MPR-TEST-001']);

        // Karyawan dapat login memakai password baru dari Admin & mengubah password dari Profil memakai PIN baru
        Auth::logout();
        $this->post(route('login.post'), [
            'nik' => $yoga->nik,
            'password' => 'KredensialBaru77!',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($afterBothReset)->put(route('profile.update'), [
            'update_section' => 'password',
            'password' => 'SandiMandiri88!',
            'password_confirmation' => 'SandiMandiri88!',
            'security_pin' => '889900',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('SandiMandiri88!', $yoga->fresh()->password));

        // 4. Admin (Role 4) juga dapat mereset akunnya sendiri via modal Settingan Akun tanpa kehilangan role Administrator & record miliknya
        $adminCuti = PengajuanCuti::create([
            'nomor_pengajuan' => 'CUTI-ADM-001',
            'user_id' => $admin->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-22',
            'total_hari' => 1,
            'alasan_cuti' => 'Keperluan pribadi',
            'no_telp' => '081234567899',
            'status' => 'approved',
        ]);

        Auth::logout();
        $this->actingAs($admin)->post(route('admin.accounts.reset-password-pin', $admin), [
            'new_password' => 'SandiAdminBaru99!',
            'new_pin' => '654321',
            'security_pin' => '123456',
        ])->assertRedirect();

        $freshAdmin = $admin->fresh(['role', 'userPin']);
        $this->assertTrue($freshAdmin->isSuperAdmin());
        $this->assertTrue(Hash::check('SandiAdminBaru99!', $freshAdmin->password));
        $this->assertTrue($pinService->verify($freshAdmin, '654321')['valid']);
        $this->assertDatabaseHas('pengajuan_cutis', ['id' => $adminCuti->id, 'status' => 'approved']);

        Auth::logout();
        $this->post(route('login.post'), [
            'nik' => $admin->nik,
            'password' => 'SandiAdminBaru99!',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('admin.accounts.index'))->assertOk();
    }
}
