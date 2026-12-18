<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\ScheduleService;
use App\Services\SecurityPinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrdKaryawanController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService,
        protected CutiService $cutiService,
        protected SecurityPinService $securityPinService
    ) {
    }

    public function index(Request $request): View
    {
        $this->cutiService->resetAnnualQuotaAllUsers();

        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role_id', 'all');
        $stationFilter = (string) $request->query('station_id', 'all');
        $scheduleFilter = (string) $request->query('schedule_type', 'all');

        $query = User::with(['role', 'station', 'userPin'])
            ->orderBy('name');

        if ($search !== '') {
            $query->searchIdentity($search);
        }

        if ($roleFilter !== 'all' && $roleFilter !== '') {
            $query->where('role_id', (int) $roleFilter);
        }

        if ($stationFilter !== 'all' && $stationFilter !== '') {
            $query->where('station_id', (int) $stationFilter);
        }

        if (in_array($scheduleFilter, [User::SCHEDULE_NORMAL, User::SCHEDULE_ROSTER], true)) {
            $query->where('schedule_type', $scheduleFilter);
        }

        $karyawans = $query->get();
        $roles = Role::orderBy('id')->get();
        $stations = Station::orderBy('name')->get();
        $jobTitles = User::allJobTitles();

        $workingStatuses = [];
        foreach ($karyawans as $emp) {
            $todaySchedule = $this->scheduleService->getTodaySchedule($emp);
            $rosterCycleSchedule = $emp->isRoster()
                ? $this->scheduleService->getTodaySchedule($emp, $this->scheduleService->getCurrentRosterTuesday(now(ScheduleService::TIMEZONE)))
                : $todaySchedule;

            $workingStatuses[$emp->id] = [
                'status' => $this->scheduleService->getWorkingStatusText($emp),
                'schedule' => $todaySchedule,
                'shift_choice' => in_array($rosterCycleSchedule['shift_type'] ?? '', ['pagi', 'malam', 'libur'], true)
                    ? $rosterCycleSchedule['shift_type']
                    : 'pagi',
            ];
        }

        $stats = [
            'total' => $karyawans->count(),
            'on' => collect($workingStatuses)->filter(fn ($s) => ($s['status']['status_code'] ?? '') === 'ON')->count(),
            'roster' => $karyawans->where('schedule_type', User::SCHEDULE_ROSTER)->count(),
            'normal' => $karyawans->where('schedule_type', User::SCHEDULE_NORMAL)->count(),
        ];

        $carryOverMaxMonth = $this->cutiService->getCarryOverMaxMonth();
        $carryOverMaxMonthName = $this->cutiService->getMonthNameIndonesian($carryOverMaxMonth);
        $carryOverActive = $this->cutiService->isCarryOverPeriodActive();
        $adminWhatsappNumber = AppSetting::adminWhatsappRaw();
        $monthOptions = collect(range(1, 12))->mapWithKeys(fn (int $m) => [
            $m => $this->cutiService->getMonthNameIndonesian($m),
        ]);

        return view('hrd.karyawan.index', compact(
            'karyawans',
            'roles',
            'stations',
            'jobTitles',
            'workingStatuses',
            'stats',
            'search',
            'roleFilter',
            'stationFilter',
            'scheduleFilter',
            'carryOverMaxMonth',
            'carryOverMaxMonthName',
            'carryOverActive',
            'adminWhatsappNumber',
            'monthOptions'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'carry_over_max_month' => ['sometimes', 'required', 'integer', 'min:1', 'max:12'],
            'admin_whatsapp_number' => ['sometimes', 'nullable', 'string', 'max:30'],
        ]);

        $messages = [];

        if (array_key_exists('carry_over_max_month', $validated)) {
            $newMaxMonth = (int) $validated['carry_over_max_month'];
            AppSetting::setValue('carry_over_max_month', (string) $newMaxMonth);
            $expiredCount = $this->cutiService->resetAnnualQuotaAllUsers();
            $monthName = $this->cutiService->getMonthNameIndonesian($newMaxMonth);
            $messages[] = "Batas berlaku sisa cuti tahun kemarin diperbarui s.d. akhir bulan {$monthName} ({$expiredCount} akun disinkronkan).";
        }

        if (array_key_exists('admin_whatsapp_number', $validated)) {
            $rawWa = trim((string) ($validated['admin_whatsapp_number'] ?? ''));
            if ($rawWa !== '' && AppSetting::normalizeWhatsappDigits($rawWa) === null) {
                return back()->withErrors([
                    'admin_whatsapp_number' => 'Nomor WhatsApp Admin minimal 8 digit angka (contoh: 081234567890 atau 6281234567890).',
                ]);
            }

            AppSetting::setValue('admin_whatsapp_number', $rawWa);
            $messages[] = $rawWa !== ''
                ? "Nomor WhatsApp Admin diperbarui ({$rawWa})."
                : 'Nomor WhatsApp Admin dikosongkan (mengikuti default .env jika tersedia).';
        }

        return back()->with('success', $messages ? implode(' ', $messages) : 'Pengaturan berhasil disimpan.');
    }

    public function update(Request $request, User $karyawan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nip' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($karyawan->id)],
            'gender' => ['sometimes', 'required', Rule::in(['Laki-laki', 'Perempuan'])],
            'role_id' => ['required', 'exists:roles,id'],
            'station_id' => ['nullable', 'exists:stations,id'],
            'job_title' => ['required', 'string', 'max:150', Rule::in(User::allJobTitles())],
            'secondary_job_title' => ['nullable', 'string', 'max:150', Rule::in(User::allJobTitles()), 'different:job_title'],
            'schedule_type' => ['required', Rule::in([User::SCHEDULE_NORMAL, User::SCHEDULE_ROSTER])],
            'current_shift_choice' => ['nullable', 'required_if:schedule_type,roster', Rule::in(['pagi', 'malam', 'libur'])],
            'sisa_cuti_tahun_lalu' => ['required', 'integer', 'min:0', 'max:60'],
            'kuota_cuti_tahun_berjalan' => ['required', 'integer', 'min:0', 'max:60'],
            'sisa_cuti_tahun_berjalan' => ['required', 'integer', 'min:0', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'secondary_job_title.different' => 'Jabatan kedua harus berbeda dari jabatan utama.',
            'current_shift_choice.required_if' => 'Shift minggu ini (Pagi / Malam / Libur) wajib dipilih untuk jadwal Roster.',
        ]);

        $maxMonth = $this->cutiService->getCarryOverMaxMonth();
        $monthName = $this->cutiService->getMonthNameIndonesian($maxMonth);
        if ((int) now()->month > $maxMonth && (int) $validated['sisa_cuti_tahun_lalu'] > 0) {
            return back()->withErrors([
                'sisa_cuti_tahun_lalu' => "Saat ini sudah melewati batas berlaku bulan {$monthName}; sisa cuti tahun lalu otomatis hangus (0) kecuali batas bulan dinaikkan terlebih dahulu.",
            ]);
        }

        $targetRole = Role::findOrFail($validated['role_id']);

        if ((int) $karyawan->id === (int) Auth::id() && $targetRole->slug !== Role::SLUG_HRD) {
            return back()->with('error', 'Anda tidak dapat menurunkan role HRD dari akun yang sedang Anda gunakan.');
        }

        $isRoster = $validated['schedule_type'] === User::SCHEDULE_ROSTER;
        $rosterAnchorDate = $isRoster
            ? $this->scheduleService->resolveRosterAnchorDate($validated['current_shift_choice'] ?? 'pagi')
            : null;

        DB::transaction(function () use ($karyawan, $validated, $isRoster, $rosterAnchorDate, $request): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($karyawan->id)->lockForUpdate()->firstOrFail();

            $secondaryJob = $request->has('secondary_job_title')
                ? (filled($validated['secondary_job_title'] ?? null) ? trim((string) $validated['secondary_job_title']) : null)
                : $lockedUser->secondary_job_title;

            if ($secondaryJob === $validated['job_title']) {
                $secondaryJob = null;
            }

            $lockedPayload = [
                'role_id' => (int) $validated['role_id'],
                'station_id' => ! empty($validated['station_id']) ? (int) $validated['station_id'] : null,
                'job_title' => $validated['job_title'],
                'secondary_job_title' => $secondaryJob,
                'schedule_type' => $validated['schedule_type'],
                'normal_work_days' => $isRoster ? null : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                'normal_check_in' => $isRoster ? null : '07:00:00',
                'normal_check_out' => $isRoster ? null : '16:00:00',
                'roster_start_date' => $rosterAnchorDate,
                'sisa_cuti_tahun_lalu' => (int) $validated['sisa_cuti_tahun_lalu'],
                'kuota_cuti_tahun_berjalan' => (int) $validated['kuota_cuti_tahun_berjalan'],
                'sisa_cuti_tahun_berjalan' => (int) $validated['sisa_cuti_tahun_berjalan'],
                'cuti_quota_year' => (int) now()->year,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $lockedUser->is_active,
            ];

            if (array_key_exists('name', $validated)) {
                $lockedPayload['name'] = trim((string) $validated['name']);
            }
            if (array_key_exists('nip', $validated)) {
                $lockedPayload['nip'] = trim((string) $validated['nip']);
            }
            if (array_key_exists('gender', $validated)) {
                $lockedPayload['gender'] = $validated['gender'];
            }

            $lockedUser->update($lockedPayload);

            $this->cutiService->syncUserSaldoTables($lockedUser);
        });

        return back()->with('success', "Data profil, jadwal kerja, role, dan kuota cuti {$karyawan->name} berhasil diperbarui.");
    }

    public function resetPin(User $karyawan): RedirectResponse
    {
        $this->securityPinService->resetPinByAdmin($karyawan);

        return back()->with('success', "PIN keamanan milik {$karyawan->name} (NIP: {$karyawan->nip}) berhasil direset. Pengguna diminta membuat PIN 6 digit baru saat akses berikutnya.");
    }
}
