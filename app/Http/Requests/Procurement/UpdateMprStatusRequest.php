<?php

namespace App\Http\Requests\Procurement;

use App\Models\ApprovalTrafficRule;
use App\Models\Procurement;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMprStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && app(TrafficRoutingService::class)->canHandleStage($user, ApprovalTrafficRule::STAGE_MPR_PROCUREMENT);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'target_status' => [
                'required',
                Rule::in([
                    Procurement::STATUS_DIPROSES_PROCUREMENT,
                    Procurement::STATUS_SUDAH_PO,
                    Procurement::STATUS_SELESAI,
                ]),
            ],
            'po_number' => ['nullable', 'string', 'max:100'],
            'procurement_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_status.required' => 'Status tujuan MPR wajib dipilih.',
            'target_status.in' => 'Status MPR tidak valid.',
            'po_number.max' => 'Nomor PO maksimal 100 karakter.',
        ];
    }
}
