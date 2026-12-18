<?php

namespace App\Http\Requests\Security;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class InitialChangePasswordRequest extends FormRequest
{
    use ValidatesSecurityPin;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return array_merge(
            [
                'password' => ['required', 'string', 'confirmed', Password::min(8)],
            ],
            $this->securityPinRules()
        );
    }

    public function messages(): array
    {
        return array_merge(
            [
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
            ],
            $this->securityPinMessages()
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if ($user && ! $validator->errors()->has('password')) {
                $newPassword = (string) $this->input('password', '');
                if ($newPassword !== '' && Hash::check($newPassword, (string) $user->password)) {
                    $validator->errors()->add(
                        'password',
                        'Kata sandi baru harus berbeda dari kata sandi awal yang diberikan Admin.'
                    );
                }
            }

            $this->validateUserSecurityPin($validator);
        });
    }
}
