<?php

namespace App\Http\Requests\Procurement;

use App\Models\ApprovalTrafficRule;
use App\Models\PengajuanCar;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;

class DisburseCarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $car = $this->route('car');

        return app(TrafficRoutingService::class)->canHandleStage(
            $user,
            ApprovalTrafficRule::STAGE_CAR_FINANCE,
            $car instanceof PengajuanCar ? $car : null
        );
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'bukti_transfer' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'finance_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti_transfer.file' => 'Berkas bukti transfer / pencairan tidak valid.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus berupa PDF, JPG, JPEG, atau PNG.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 5 MB.',
        ];
    }
}
