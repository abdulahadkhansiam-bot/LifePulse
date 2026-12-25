<?php

namespace App\Http\Requests\Member4_Mashud;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Blood Unit Allocation Form Request (Feature R11).
 * Validates the unit reservation against a blood request.
 */
class AllocateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // handled in controller via authorizeHospitalStaff()
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'bag_serial_number' => 'required|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'bag_serial_number.required' => 'Please select a blood unit to reserve.',
        ];
    }
}
