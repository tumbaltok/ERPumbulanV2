<?php

namespace App\Http\Requests\Concerns;

use App\Services\SecurityPinService;
use Illuminate\Validation\Validator;

trait ValidatesSecurityPin
{
    /**
     * Aturan validasi dasar untuk input PIN keamanan 6 digit.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function securityPinRules(): array
    {
        return [
            'security_pin' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * Pesan error validasi PIN keamanan.
     *
     * @return array<string, string>
     */
    protected function securityPinMessages(): array
    {
        return [
            'security_pin.required' => 'PIN keamanan 6 digit wajib dimasukkan untuk konfirmasi tindakan ini.',
            'security_pin.digits' => 'PIN keamanan harus berupa tepat 6 digit angka.',
        ];
    }

    /**
     * Memverifikasi kecocokan PIN pengguna setelah rule dasar terpenuhi.
     */
    protected function validateUserSecurityPin(Validator $validator): void
    {
        if ($validator->errors()->has('security_pin')) {
            return;
        }

        $user = $this->user();
        if (! $user) {
            return;
        }

        $result = app(SecurityPinService::class)->verify(
            $user,
            (string) $this->input('security_pin', '')
        );

        if (! $result['valid']) {
            $validator->errors()->add(
                'security_pin',
                $result['message'] ?? 'PIN keamanan tidak valid.'
            );
        }
    }
}
