<?php

namespace App\Http\Requests\Cuti;

use App\Models\ApprovalTrafficRule;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;

class RejectHrdCutiRequest extends FormRequest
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
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_penolakan.required' => 'Catatan alasan penolakan wajib diisi oleh petugas pemeriksa.',
            'catatan_penolakan.min' => 'Catatan alasan penolakan minimal 5 karakter.',
        ];
    }
}
