<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use Illuminate\Foundation\Http\FormRequest;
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
            ],
            $this->securityPinMessages()
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateUserSecurityPin($validator);
        });
    }
}
