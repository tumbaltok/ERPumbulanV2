<?php

namespace App\Http\Requests\Cuti;

use App\Models\ApprovalTrafficRule;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;

class ApproveHrdCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && app(TrafficRoutingService::class)->canHandleStage($this->user(), ApprovalTrafficRule::STAGE_CUTI_APPROVAL);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'verifikasi_ttd_atasan' => ['accepted'],
            'catatan_hrd' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verifikasi_ttd_atasan.accepted' => 'Anda harus mencentang konfirmasi bahwa formulir scan telah ditandatangani oleh atasan.',
        ];
    }
}
