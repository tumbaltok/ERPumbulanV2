<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($userId)],
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:120', Rule::in(User::allJobTitles())],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'tmt_bekerja' => ['nullable', 'date'],
            'schedule_type' => ['required', 'in:normal,roster'],
            'current_shift_choice' => ['required_if:schedule_type,roster', 'nullable', 'in:pagi,malam,libur'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }
}
