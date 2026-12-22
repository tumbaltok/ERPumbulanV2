<?php

namespace App\Http\Requests\Procurement;

use App\Models\ApprovalTrafficRule;
use App\Models\PengajuanCar;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;

class RejectHrdProcurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $routing = app(TrafficRoutingService::class);
        $car = $this->route('car');

        if ($car instanceof PengajuanCar) {
            return $routing->canHandleStage($user, ApprovalTrafficRule::STAGE_CAR_VALIDATION, $car)
                || $routing->canHandleStage($user, ApprovalTrafficRule::STAGE_CAR_FINANCE, $car);
        }

        return $routing->canHandleStage($user, ApprovalTrafficRule::STAGE_MPR_PROCUREMENT);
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
            'catatan_penolakan.required' => 'Catatan alasan penolakan wajib diisi.',
            'catatan_penolakan.min' => 'Catatan alasan penolakan minimal 5 karakter.',
        ];
    }
}
