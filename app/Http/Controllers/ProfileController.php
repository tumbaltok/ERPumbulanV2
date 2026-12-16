<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService,
        protected CutiService $cutiService
    ) {
    }

    public function edit(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $this->cutiService->ensureCurrentYearQuota($user);
        $daftarStasiun = Station::orderBy('type')->orderBy('name')->get();

        $todaySchedule = $this->scheduleService->getTodaySchedule($user);
        $workingStatus = $this->scheduleService->getWorkingStatusText($user);
        $rosterPreview = $user->isRoster() ? $this->scheduleService->getRosterUpcomingPreview($user) : [];
        $daftarJobTitle = User::allJobTitles();
        $carryOverMaxMonth = $this->cutiService->getCarryOverMaxMonth();
        $carryOverMaxMonthName = $this->cutiService->getMonthNameIndonesian($carryOverMaxMonth);
        $carryOverActive = $this->cutiService->isCarryOverPeriodActive();

        return view('profile.edit', compact(
            'user',
            'daftarStasiun',
            'daftarJobTitle',
            'todaySchedule',
            'workingStatus',
            'rosterPreview',
            'carryOverMaxMonth',
            'carryOverMaxMonthName',
            'carryOverActive'
        ));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $request->validated();

        $scheduleType = $data['schedule_type'];

        $updatePayload = [
            'nip' => ! empty($data['nip']) ? $data['nip'] : null,
            'name' => $data['name'],
            'job_title' => $data['job_title'],
            'gender' => $data['gender'],
            'station_id' => $data['station_id'],
            'tmt_bekerja' => $data['tmt_bekerja'] ?? null,
            'schedule_type' => $scheduleType,
        ];

        if ($scheduleType === User::SCHEDULE_NORMAL) {
            $updatePayload['normal_work_days'] = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
            $updatePayload['normal_check_in'] = '07:00:00';
            $updatePayload['normal_check_out'] = '16:00:00';
            $updatePayload['roster_start_date'] = null;
        } else {
            $updatePayload['normal_work_days'] = null;
            $updatePayload['normal_check_in'] = null;
            $updatePayload['normal_check_out'] = null;
            $updatePayload['roster_start_date'] = $this->scheduleService->resolveRosterAnchorDate(
                (string) $data['current_shift_choice']
            );
        }

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $user->update($updatePayload);

        return redirect()->route('profile.edit')->with('success', 'Profil, jadwal kerja & kelengkapan data kepegawaian berhasil diperbarui.');
    }
}
