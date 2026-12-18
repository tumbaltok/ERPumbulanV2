<?php

namespace App\Http\Requests\Security;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ConfirmSecurityPinRequest extends FormRequest
{
    use ValidatesSecurityPin;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return $this->securityPinRules();
    }

    public function messages(): array
    {
        return $this->securityPinMessages();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateUserSecurityPin($validator);
        });
    }
}
