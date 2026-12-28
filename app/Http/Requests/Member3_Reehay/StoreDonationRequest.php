<?php

namespace App\Http\Requests\Member3_Reehay;

use App\Models\Member3_Reehay\DonorDonation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'donor_id' => ['nullable', 'integer', 'exists:users,id'],
            'blood_request_id' => ['nullable', 'integer', 'exists:blood_requests,id'],
            'donation_date' => ['required', 'date', 'before_or_equal:today'],
            'blood_group' => ['required', 'string', Rule::in(User::BLOOD_GROUPS)],
            'component_type' => ['required', 'string', Rule::in(array_keys(DonorDonation::COMPONENTS))],
            'volume_ml' => ['required', 'integer', 'min:100', 'max:600'],
            'center_name' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
