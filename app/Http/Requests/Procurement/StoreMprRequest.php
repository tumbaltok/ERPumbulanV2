<?php

namespace App\Http\Requests\Procurement;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use App\Models\Procurement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMprRequest extends FormRequest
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
                'priority' => ['required', Rule::in([
                    Procurement::PRIORITY_NORMAL,
                    Procurement::PRIORITY_URGENT,
                    Procurement::PRIORITY_EMERGENCY,
                ])],
                'tanggal_pengajuan' => ['nullable', 'date'],
                'department' => ['required', 'string', 'max:100'],
                'delivery_point' => ['required', 'string', 'max:150'],
                'latest_mpr_date' => ['nullable', 'date'],
                'keperluan_urgensi' => ['required', 'string', 'min:5', 'max:2000'],
                'dokumen_pendukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'submit_action' => ['nullable', Rule::in([
                    Procurement::STATUS_DRAFT,
                    Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                ])],
                'items' => ['required', 'array', 'min:1'],
                'items.*.nama_barang' => ['required', 'string', 'max:255'],
                'items.*.keterangan_item' => ['nullable', 'string', 'max:1000'],
                'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
                'items.*.satuan' => ['required', 'string', 'max:50'],
                'items.*.estimasi_harga' => ['nullable', 'numeric', 'min:0'],
            ],
            $this->securityPinRules()
        );
    }

    public function messages(): array
    {
        return array_merge(
            [
                'priority.required' => 'Prioritas pengadaan MPR wajib dipilih.',
                'department.required' => 'Departemen / divisi pemohon wajib diisi.',
                'delivery_point.required' => 'Titik pengiriman (Delivery Point) wajib diisi.',
                'keperluan_urgensi.required' => 'Catatan urgensi / rincian kebutuhan wajib diisi.',
                'keperluan_urgensi.min' => 'Catatan urgensi minimal 5 karakter.',
                'dokumen_pendukung.mimes' => 'Dokumen pendukung harus berupa PDF, JPG, JPEG, atau PNG.',
                'dokumen_pendukung.max' => 'Ukuran dokumen pendukung maksimal 5 MB.',
                'items.required' => 'Minimal harus ada 1 rincian material atau jasa pada MPR.',
                'items.*.nama_barang.required' => 'Nama material / jasa wajib diisi pada setiap baris.',
                'items.*.jumlah.required' => 'Jumlah item wajib diisi minimal 1.',
                'items.*.satuan.required' => 'Satuan item wajib diisi.',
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
