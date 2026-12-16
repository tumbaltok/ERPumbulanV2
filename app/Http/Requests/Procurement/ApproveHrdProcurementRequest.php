<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class ApproveHrdProcurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isHrd();
    }

    public function rules(): array
    {
        return [
            'verifikasi_ttd_pimpinan' => ['accepted'],
            'catatan_hrd' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'verifikasi_ttd_pimpinan.accepted' => 'Anda harus mencentang konfirmasi bahwa berkas scan telah ditandatangani/disetujui pimpinan terkait.',
        ];
    }
}
