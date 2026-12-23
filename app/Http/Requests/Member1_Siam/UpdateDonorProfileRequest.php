<?php

namespace App\Http\Requests\Member1_Siam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation rules for editing a donor's own profile (Feature 4).
 *
 * The matching engine consumes blood_group, latitude / longitude,
 * last_donation_date and is_available - all of those are validated
 * here so the engine can rely on clean input.
 */
class UpdateDonorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDonor() === true;
    }

    public function rules(): array
    {
        return [
            'blood_group'        => ['required', 'string', 'in:O-,O+,A-,A+,B-,B+,AB-,AB+'],
            'weight_kg'          => ['required', 'numeric', 'min:30', 'max:200'],
            'height_cm'          => ['nullable', 'numeric', 'min:100', 'max:250'],
            'date_of_birth'      => ['required', 'date', 'before:today'],
            'last_donation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'latitude'           => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'          => ['nullable', 'numeric', 'between:-180,180'],
            'address_line'       => ['nullable', 'string', 'max:200'],
            'city'               => ['nullable', 'string', 'max:200'],
            'gender'             => ['nullable', 'string', 'in:male,female,other'],
            'health_declaration' => ['nullable', 'string', 'max:2000'],
            'is_available'       => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare checkbox + numeric inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_available' => $this->boolean('is_available'),
            'weight_kg'    => $this->has('weight_kg')
                ? (float) $this->input('weight_kg')
                : null,
            'latitude'     => $this->has('latitude') && $this->filled('latitude')
                ? (float) $this->input('latitude')
                : null,
            'longitude'    => $this->has('longitude') && $this->filled('longitude')
                ? (float) $this->input('longitude')
                : null,
        ]);
    }
}
