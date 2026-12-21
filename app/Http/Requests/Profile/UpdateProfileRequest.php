<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    use ValidatesSecurityPin;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $section = $this->input('update_section');

        if ($section === 'pin') {
            return [
                'update_section' => ['required', 'in:pin'],
                'current_password' => ['required', 'string'],
                'new_pin' => ['required', 'string', 'digits:6', 'confirmed'],
            ];
        }

        return array_merge(
            [
                'update_section' => ['nullable', 'in:avatar,password'],
                'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'remove_avatar' => ['nullable', 'boolean'],
                'password' => ['nullable', 'required_if:update_section,password', 'confirmed', Password::min(8)],
            ],
            $this->securityPinRules()
        );
    }

    public function messages(): array
    {
        return array_merge(
            [
                'avatar.image' => 'File avatar harus berupa gambar yang valid.',
                'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
                'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
                'password.required_if' => 'Masukkan kata sandi baru terlebih dahulu sebelum menyimpan.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
                'current_password.required' => 'Kata sandi akun saat ini wajib diisi untuk mengganti PIN keamanan.',
                'new_pin.required' => 'PIN keamanan baru 6 digit wajib diisi.',
                'new_pin.digits' => 'PIN keamanan baru harus berupa tepat 6 digit angka (0–9).',
                'new_pin.confirmed' => 'Konfirmasi PIN keamanan baru tidak cocok.',
            ],
            $this->securityPinMessages()
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('update_section') === 'pin') {
                if (! $validator->errors()->has('current_password')) {
                    $user = $this->user();
                    if (! $user || ! Hash::check((string) $this->input('current_password', ''), (string) $user->password)) {
                        $validator->errors()->add(
                            'current_password',
                            'Kata sandi akun saat ini tidak sesuai.'
                        );
                    }
                }

                return;
            }

            $this->validateUserSecurityPin($validator);
        });
    }
}
