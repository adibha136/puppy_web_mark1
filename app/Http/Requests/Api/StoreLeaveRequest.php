<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeaveRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled in controller/policy
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'leave_type_id' => 'required|exists:leave_types,id',
            'duration' => 'required|in:full day,half day',
            'leave_date' => 'required|date|after_or_equal:today',
            'reason' => 'required|string|max:1000',
            'half_day_type' => 'required_if:duration,half day|in:first_half,second_half',
            'count' => 'nullable|integer|min:0',
            'paid' => 'nullable|boolean',
            'files' => 'nullable|array',
            'files.*' => 'nullable|file|max:10240',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'leave_date.after_or_equal' => 'Leave date must be today or in the future.',
            'duration.in' => 'Duration must be either "full day" or "half day".',
            'half_day_type.required_if' => 'Half day type is required for half day leaves.',
            'half_day_type.in' => 'Half day type must be "first_half" or "second_half".',
        ];
    }
}
