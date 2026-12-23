<?php

namespace App\Http\Requests\Member1_Siam;

use App\Models\Member1_Siam\AppointmentSlot;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Feature 9 - Validate slot creation.
 *
 * Ensures the (center_id, starts_at) pair is unique, matching the unique
 * index declared in the appointment_slots migration.
 */
class StoreAppointmentSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'center_id'    => ['required', 'exists:blood_centers,id'],
            'starts_at'    => [
                'required',
                'date',
                'after:now',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value || ! $this->input('center_id')) {
                        return;
                    }
                    $dup = AppointmentSlot::query()
                        ->where('center_id', $this->input('center_id'))
                        ->where('starts_at', $value)
                        ->exists();
                    if ($dup) {
                        $fail('A slot already exists at this center for the given start time.');
                    }
                },
            ],
            'ends_at'      => ['required', 'date', 'after:starts_at'],
            'max_capacity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
