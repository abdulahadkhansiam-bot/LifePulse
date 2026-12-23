<?php

namespace App\Http\Requests\Member1_Siam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Feature 9 - Validate the "book an appointment" form.
 *
 * The actual business rules (capacity, no double booking, no past slots) are
 * enforced inside App\Services\AppointmentService::bookSlot() under a locked
 * transaction. This request only guards structural input.
 */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'donor_id'         => ['required', 'exists:users,id'],
            'slot_id'          => ['required', 'exists:appointment_slots,id'],
            'blood_request_id' => ['nullable', 'exists:blood_requests,id'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
