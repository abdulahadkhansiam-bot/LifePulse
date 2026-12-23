<?php

namespace App\Http\Requests\Member1_Siam;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Feature 9 - Validate the appointment update form.
 *
 * The update endpoint can perform any one of:
 *   - reschedule   (new_slot_id present)
 *   - cancel       (action = cancel)
 *   - complete     (action = complete)   - staff only
 *   - no_show      (action = no_show)    - staff only
 *
 * At least one of new_slot_id / action must be provided.
 */
class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_slot_id' => [
                'nullable',
                'exists:appointment_slots,id',
                'require_without_all:action',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (filled($value) && $this->route('appointment')
                        && (int) $value === (int) $this->route('appointment')->slot_id) {
                        $fail('The new slot must be different from the current slot.');
                    }
                },
            ],
            'action' => [
                'nullable',
                Rule::in(['cancel', 'complete', 'no_show']),
                'require_without_all:new_slot_id',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_slot_id.require_without_all' => 'Provide either a new slot or an action.',
            'action.require_without_all'      => 'Provide either a new slot or an action.',
        ];
    }
}
