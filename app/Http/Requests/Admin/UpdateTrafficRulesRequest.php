<?php

namespace App\Http\Requests\Admin;

use App\Models\ApprovalTrafficRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrafficRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canManageTraffic();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'rules' => ['required', 'array'],
        ];

        foreach (ApprovalTrafficRule::ALL_STAGES as $stageCode) {
            $rules["rules.{$stageCode}"] = ['required', 'array'];
            $rules["rules.{$stageCode}.target_role_id"] = ['required', 'integer', 'exists:roles,id'];
            $rules["rules.{$stageCode}.target_user_id"] = ['nullable', 'integer', 'exists:users,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rules.required' => 'Konfigurasi alur traffic wajib dikirimkan.',
            'rules.*.target_role_id.required' => 'Role tujuan untuk setiap tahap alur traffic wajib dipilih.',
            'rules.*.target_role_id.exists' => 'Role tujuan yang dipilih tidak valid.',
            'rules.*.target_user_id.exists' => 'User / PIC tujuan yang dipilih tidak ditemukan.',
        ];
    }
}
