<?php

namespace App\Http\Requests\Member4_Mashud;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Clinical Screening Form Request (Feature R10).
 * Validates donor vitals and health declarations recorded by hospital staff.
 */
class ClinicalScreeningRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // authorization is handled in the controller via authorizeScreeningStaff()
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|string|in:male,female,other',
            'weight_kg' => 'required|numeric|between:30,200',
            'blood_group' => 'required|string|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'heart_rate' => 'nullable|integer|between:30,200',
            'blood_pressure_systolic' => 'nullable|integer|between:60,240',
            'blood_pressure_diastolic' => 'nullable|integer|between:30,160',
            'temperature_c' => 'nullable|numeric|between:30,42',
            'hemoglobin_g_dl' => 'nullable|numeric|between:4,22',
            'has_recent_tattoo' => 'boolean',
            'has_recent_surgery' => 'boolean',
            'has_fever_infection' => 'boolean',
            'has_chronic_illness' => 'boolean',
            'is_pregnant_or_breastfeeding' => 'boolean',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom error messages for validator failures.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'weight_kg.required' => 'Weight is required.',
            'weight_kg.between' => 'Weight must be between 30 and 200 kg.',
            'blood_group.required' => 'Blood group is required.',
            'hemoglobin_g_dl.between' => 'Hemoglobin must be between 4 and 22 g/dL.',
        ];
    }
}
