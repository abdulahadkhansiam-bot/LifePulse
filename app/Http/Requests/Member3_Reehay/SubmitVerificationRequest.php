<?php

namespace App\Http\Requests\Member3_Reehay;

use App\Models\Member3_Reehay\HospitalVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'institution_name' => ['required', 'string', 'max:200'],
            'institution_type' => ['required', 'string', Rule::in(array_keys(HospitalVerification::TYPES))],
            'license_number' => ['required', 'string', 'max:100'],
            'registration_authority' => ['nullable', 'string', 'max:150'],
            'license_expires_at' => ['nullable', 'date', 'after:today'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'official_email' => ['required', 'email', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
