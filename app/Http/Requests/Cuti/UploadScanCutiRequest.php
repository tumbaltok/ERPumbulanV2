<?php

namespace App\Http\Requests\Cuti;

use Illuminate\Foundation\Http\FormRequest;

class UploadScanCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'scan_dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'scan_dokumen.required' => 'Silakan pilih file hasil scan formulir cuti yang telah ditandatangani atasan.',
            'scan_dokumen.file' => 'File hasil scan yang diunggah tidak valid.',
            'scan_dokumen.mimes' => 'Format file harus berupa PDF, JPG, JPEG, atau PNG.',
            'scan_dokumen.max' => 'Ukuran file scan maksimal 5 MB.',
        ];
    }
}
