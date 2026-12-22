<?php

namespace App\Http\Requests\Procurement;

use App\Models\ApprovalTrafficRule;
use App\Models\PengajuanCar;
use App\Services\TrafficRoutingService;
use Illuminate\Foundation\Http\FormRequest;

class ApproveHrdProcurementRequest extends FormRequest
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
            return $routing->canHandleStage($user, ApprovalTrafficRule::STAGE_CAR_VALIDATION, $car);
        }

        return $routing->canHandleStage($user, ApprovalTrafficRule::STAGE_MPR_PROCUREMENT);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'verifikasi_ttd_pimpinan' => ['accepted'],
            'catatan_hrd' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verifikasi_ttd_pimpinan.accepted' => 'Anda harus mencentang konfirmasi bahwa berkas scan telah ditandatangani/disetujui pimpinan terkait.',
        ];
    }
}
