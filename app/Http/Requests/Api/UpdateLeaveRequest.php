<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeaveRequest extends FormRequest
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
            'leave_type_id' => 'sometimes|exists:leave_types,id',
            'duration' => 'sometimes|in:full day,half day',
            'leave_date' => 'sometimes|date',
            'reason' => 'sometimes|string|max:1000',
            'half_day_type' => 'sometimes|in:first_half,second_half',
            'count' => 'sometimes|integer|min:0',
            'paid' => 'sometimes|boolean',
            'status' => 'sometimes|in:pending,approved,rejected',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'duration.in' => 'Duration must be either "full day" or "half day".',
            'half_day_type.in' => 'Half day type must be "first_half" or "second_half".',
            'status.in' => 'Status must be "pending", "approved", or "rejected".',
        ];
    }
}
