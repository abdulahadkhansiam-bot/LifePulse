<?php

namespace App\Http\Requests\Member1_Siam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for issuing blood units against a BloodRequest (Feature 7).
 *
 * The controller caps this value at (units_required - units_fulfilled)
 * for the request being fulfilled.
 */
class IssueBloodUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'units' => ['required', 'integer', 'min:1'],
        ];
    }
}
