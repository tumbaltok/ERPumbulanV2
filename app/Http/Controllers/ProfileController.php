<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\AppSetting;
use App\Models\Station;
use App\Models\User;
use App\Services\CutiService;
use App\Services\ScheduleService;
use App\Services\SecurityPinService;
use DomainException;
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
        protected CutiService $cutiService,
        protected SecurityPinService $securityPinService
    ) {
    }

    public function edit(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station', 'userPin']);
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
            'Halo Admin PT META Adhya Tirta Umbulan, saya %s (NIK: %s) ingin mengajukan perubahan/perbaikan data profil kepegawaian atau reset PIN.',
            $user->name,
            $user->nik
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
        $section = $data['update_section'] ?? null;

        if ($section === 'pin') {
            try {
                $this->securityPinService->changePinWithPassword(
                    $user,
                    (string) $data['current_password'],
                    (string) $data['new_pin']
                );
            } catch (DomainException $e) {
                return back()->withErrors(['current_password' => $e->getMessage()]);
            }

            return redirect()->route('profile.edit')->with('success', 'PIN keamanan 6 digit baru berhasil diperbarui.');
        }

        $updatePayload = [];
        $handleAvatar = $section === null || $section === 'avatar';
        $handlePassword = $section === null || $section === 'password';

        if ($handleAvatar) {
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
        }

        if ($handlePassword && ! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        if ($updatePayload === []) {
            $emptyMessage = $section === 'avatar'
                ? 'Pilih foto avatar baru atau centang hapus foto terlebih dahulu sebelum menyimpan.'
                : 'Tidak ada perubahan pada foto profil atau kata sandi. Data kepegawaian & jadwal hanya dapat diubah oleh Admin.';

            return redirect()->route('profile.edit')->with('info', $emptyMessage);
        }

        $user->update($updatePayload);

        $successMessage = match ($section) {
            'avatar' => array_key_exists('avatar_path', $updatePayload) && $updatePayload['avatar_path'] === null
                ? 'Foto profil (avatar) berhasil dihapus.'
                : 'Foto profil (avatar) berhasil disimpan.',
            'password' => 'Kata sandi baru berhasil diperbarui.',
            default => 'Pengaturan foto profil / kata sandi berhasil diperbarui.',
        };

        return redirect()->route('profile.edit')->with('success', $successMessage);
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
