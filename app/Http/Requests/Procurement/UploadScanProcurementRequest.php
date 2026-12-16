<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class UploadScanProcurementRequest extends FormRequest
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
            'scan_dokumen.required' => 'Silakan pilih file hasil scan formulir yang sudah disetujui pimpinan terkait.',
            'scan_dokumen.file' => 'Berkas hasil scan tidak valid.',
            'scan_dokumen.mimes' => 'Format berkas scan harus berupa PDF, JPG, JPEG, atau PNG.',
            'scan_dokumen.max' => 'Ukuran berkas scan maksimal 5 MB.',
        ];
    }
}
