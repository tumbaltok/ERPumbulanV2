<?php

namespace App\Http\Requests\Procurement;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use App\Models\Procurement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCarRequest extends FormRequest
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
                'priority' => ['required', 'string', 'max:100'],
                'tanggal_pengajuan' => ['required', 'date'],
                'receiving_account' => ['required', 'string', 'max:255'],
                'alasan_pembelian' => ['required', 'string', 'min:5', 'max:2000'],
                'note_explanation' => ['nullable', 'string', 'max:2000'],
                'submit_action' => ['nullable', Rule::in([
                    Procurement::STATUS_DRAFT,
                    Procurement::STATUS_MENUNGGU_UPLOAD_TTD,
                ])],
                'items' => ['required', 'array', 'min:1'],
                'items.*.id' => ['nullable', 'integer'],
                'items.*.nama_barang' => ['required', 'string', 'max:255'],
                'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
                'items.*.satuan' => ['required', 'string', 'max:50'],
                'items.*.estimasi_harga' => ['required', 'numeric', 'min:0'],
                'items.*.ongkir' => ['nullable', 'numeric', 'min:0'],
                'items.*.dokumen_nota' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ],
            $this->securityPinRules()
        );
    }

    public function messages(): array
    {
        return array_merge(
            [
                'priority.required' => 'Priority wajib diisi.',
                'priority.max' => 'Priority maksimal 100 karakter.',
                'tanggal_pengajuan.required' => 'Tanggal pengajuan wajib diisi.',
                'receiving_account.required' => 'Receiving Account wajib diisi.',
                'alasan_pembelian.required' => 'Alasan pembelian / urgensi operasional wajib diisi.',
                'alasan_pembelian.min' => 'Alasan pembelian minimal 5 karakter.',
                'items.required' => 'Minimal harus ada 1 rincian barang/item pada pengajuan CAR.',
                'items.*.nama_barang.required' => 'Nama barang wajib diisi pada setiap baris item.',
                'items.*.jumlah.required' => 'Jumlah (Qty) wajib diisi minimal 1.',
                'items.*.satuan.required' => 'Satuan barang wajib diisi.',
                'items.*.estimasi_harga.required' => 'Harga satuan wajib diisi (isi 0 jika belum ada).',
                'items.*.dokumen_nota.mimes' => 'Lampiran item harus berupa PDF, JPG, JPEG, atau PNG.',
                'items.*.dokumen_nota.max' => 'Ukuran lampiran item maksimal 5 MB.',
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
