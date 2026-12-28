<?php

namespace App\Http\Requests\Member3_Reehay;

use App\Models\Member3_Reehay\DonorReliabilityEvent;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordReliabilityEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', Rule::in(array_keys(DonorReliabilityEvent::EVENT_WEIGHTS))],
            'score_delta' => ['nullable', 'integer', 'min:-50', 'max:50'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
