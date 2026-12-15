<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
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
            'job_title' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'atasan_langsung_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn([$userId])],
            'atasan_dua_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn([$userId])],
            'tmt_bekerja' => ['nullable', 'date'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }
}
