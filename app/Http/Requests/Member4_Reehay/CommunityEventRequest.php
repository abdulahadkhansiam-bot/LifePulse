<?php

namespace App\Http\Requests\Member4_Reehay;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Community Event Form Request (Feature R20).
 * Validates creation of public blood-donation camp events.
 */
class CommunityEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // handled in controller via authorizeCampCreator()
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'location' => 'required|string|max:200',
            'city' => 'nullable|string|max:100',
            'event_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'capacity' => 'required|integer|between:1,500',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Camp title is required.',
            'event_date.required' => 'Please select a date for the camp.',
            'event_date.after_or_equal' => 'The camp date cannot be in the past.',
            'end_time.after' => 'End time must be after the start time.',
            'capacity.between' => 'Capacity must be between 1 and 500 volunteers.',
        ];
    }
}
