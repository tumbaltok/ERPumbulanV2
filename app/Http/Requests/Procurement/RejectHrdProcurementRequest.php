<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class RejectHrdProcurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isHrd();
    }

    public function rules(): array
    {
        return [
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_penolakan.required' => 'Catatan alasan penolakan wajib diisi oleh Staff HRD.',
            'catatan_penolakan.min' => 'Catatan alasan penolakan minimal 5 karakter.',
        ];
    }
}
