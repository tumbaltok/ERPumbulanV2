<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\AppSetting;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

        $adminWhatsappDisplay = AppSetting::adminWhatsappRaw();
        $waMessage = sprintf(
            'Halo Admin PT META Adhya Tirta Umbulan, saya %s (%s) ingin mengajukan perubahan/perbaikan data profil kepegawaian.',
            $user->name,
            $user->nip ?: $user->email
        );
        $adminWhatsappUrl = AppSetting::adminWhatsappUrl($waMessage);

        return view('profile.edit', compact(
            'user',
            'daftarStasiun',
            'daftarJobTitle',
            'todaySchedule',
            'workingStatus',
            'rosterPreview',
            'carryOverMaxMonth',
            'carryOverMaxMonthName',
            'carryOverActive',
            'adminWhatsappDisplay',
            'adminWhatsappUrl'
        ));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $request->validated();

        $updatePayload = [];

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $updatePayload['avatar_path'] = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $updatePayload['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        if ($updatePayload === []) {
            return redirect()->route('profile.edit')->with(
                'info',
                'Tidak ada perubahan pada foto profil atau kata sandi. Data kepegawaian & jadwal hanya dapat diubah oleh Admin.'
            );
        }

        $user->update($updatePayload);

        return redirect()->route('profile.edit')->with(
            'success',
            'Pengaturan foto profil / kata sandi berhasil diperbarui.'
        );
    }

    public function avatar(User $user): BinaryFileResponse
    {
        if (empty($user->avatar_path) || ! Storage::disk('public')->exists($user->avatar_path)) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return response()->file(
            Storage::disk('public')->path($user->avatar_path),
            ['Cache-Control' => 'private, max-age=3600']
        );
    }
}
