<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Station;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user()->load(['role', 'station', 'atasanLangsung', 'atasanDua']);
        $daftarStasiun = Station::orderBy('type')->orderBy('name')->get();
        $daftarAtasan = User::with('role')
            ->where('id', '!=', $user->id)
            ->whereHas('role', fn ($q) => $q->where('is_supervisor', true))
            ->orderBy('name')
            ->get();

        return view('profile.edit', compact('user', 'daftarStasiun', 'daftarAtasan'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $request->validated();

        $updatePayload = [
            'nip' => $data['nip'] ?: null,
            'name' => $data['name'],
            'job_title' => $data['job_title'],
            'gender' => $data['gender'],
            'station_id' => $data['station_id'],
            'atasan_langsung_id' => $data['atasan_langsung_id'] ?? null,
            'atasan_dua_id' => $data['atasan_dua_id'] ?? null,
            'tmt_bekerja' => $data['tmt_bekerja'] ?? null,
        ];

        if ($request->hasFile('signature')) {
            if ($user->signature && Storage::disk('public')->exists($user->signature)) {
                Storage::disk('public')->delete($user->signature);
            }
            $updatePayload['signature'] = $request->file('signature')->store('signatures', 'public');
        }

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $user->update($updatePayload);

        return redirect()->route('profile.edit')->with('success', 'Profil & kelengkapan data kepegawaian berhasil diperbarui.');
    }
}
