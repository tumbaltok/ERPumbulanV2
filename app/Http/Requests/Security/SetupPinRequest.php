<?php

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;

class SetupPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'pin' => ['required', 'string', 'digits:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'PIN keamanan 6 digit wajib diisi.',
            'pin.digits' => 'PIN keamanan harus berupa tepat 6 digit angka (0–9).',
            'pin.confirmed' => 'Konfirmasi PIN keamanan tidak cocok.',
        ];
    }
}
