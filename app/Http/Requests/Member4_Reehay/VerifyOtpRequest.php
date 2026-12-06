<?php

namespace App\Http\Requests\Member4_Reehay;

use Illuminate\Foundation\Http\FormRequest;

/**
 * OTP Verification Form Request (Feature R11).
 * Validates the 6-digit collection OTP.
 */
class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'otp_code' => 'required|digits:6',
        ];
    }

    public function messages(): array
    {
        return [
            'otp_code.required' => 'The 6-digit OTP is required.',
            'otp_code.digits' => 'The OTP must be exactly 6 digits.',
        ];
    }
}
