<?php

namespace App\Http\Requests\Cuti;

use Illuminate\Foundation\Http\FormRequest;

class ApproveHrdCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isHrd();
    }

    public function rules(): array
    {
        return [
            'verifikasi_ttd_atasan' => ['accepted'],
            'catatan_hrd' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'verifikasi_ttd_atasan.accepted' => 'Anda harus mencentang konfirmasi bahwa formulir scan telah ditandatangani oleh atasan.',
        ];
    }
}
