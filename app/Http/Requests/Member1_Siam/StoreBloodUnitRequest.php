<?php

namespace App\Http\Requests\Member1_Siam;

use App\Models\Member1_Siam\BloodUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for adding a new BloodUnit to the team's shared
 * `blood_inventory` table (Feature R7).
 */
class StoreBloodUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bag_serial_number' => ['nullable', 'string', 'max:50', 'unique:blood_inventory,bag_serial_number'],
            'hospital_name'     => ['required', 'string', 'max:150'],
            'donor_id'          => ['nullable', 'exists:users,id'],
            'blood_group'       => ['required', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'component_type'    => ['required', Rule::in([
                BloodUnit::COMPONENT_WHOLE,
                BloodUnit::COMPONENT_PLASMA,
                BloodUnit::COMPONENT_PLATELETS,
                BloodUnit::COMPONENT_RBC,
            ])],
            'volume_ml'         => ['required', 'integer', 'min:50', 'max:600'],
            'collection_date'   => ['required', 'date', 'before_or_equal:today'],
            'expiry_date'       => ['required', 'date', 'after:collection_date'],
            'storage_location'  => ['nullable', 'string', 'max:100'],
        ];
    }
}
