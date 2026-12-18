<?php

namespace App\Http\Requests\Procurement;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadScanProcurementRequest extends FormRequest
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
                'scan_dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ],
            $this->securityPinRules()
        );
    }

    public function messages(): array
    {
        return array_merge(
            [
                'scan_dokumen.required' => 'Silakan pilih file hasil scan formulir yang sudah disetujui pimpinan terkait.',
                'scan_dokumen.file' => 'Berkas hasil scan tidak valid.',
                'scan_dokumen.mimes' => 'Format berkas scan harus berupa PDF, JPG, JPEG, atau PNG.',
                'scan_dokumen.max' => 'Ukuran berkas scan maksimal 5 MB.',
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
