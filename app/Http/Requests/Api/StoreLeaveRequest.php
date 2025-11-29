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
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('paid')) {
            $paid = $this->input('paid');
            
            if (is_string($paid)) {
                $paid = strtolower($paid);
                if (in_array($paid, ['true', '1', 'on', 'yes'])) {
                    $this->merge(['paid' => true]);
                } elseif (in_array($paid, ['false', '0', 'off', 'no'])) {
                    $this->merge(['paid' => false]);
                }
            } elseif (is_numeric($paid)) {
                $this->merge(['paid' => (bool)$paid]);
            }
        }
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
            'duration' => 'required|in:full day,half day,multiple',
            'leave_date' => 'required|date|after_or_equal:today',
            'reason' => 'required|string|max:1000',
            'half_day_type' => 'nullable|required_if:duration,half day|prohibited_if:duration,multiple|in:first_half,second_half',
            'count' => 'nullable|integer|min:0',
            'paid' => 'nullable|boolean',
            'multi_date' => 'nullable|required_if:duration,multiple|date|after:leave_date',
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
            'duration.in' => 'Duration must be either "full day", "half day", or "multiple".',
            'half_day_type.required_if' => 'Half day type is required for half day leaves.',
            'half_day_type.in' => 'Half day type must be "first_half" or "second_half".',
            'half_day_type.prohibited_if' => 'Half day type cannot be specified for multiple day leaves.',
            'multi_date.required_if' => 'End date (multi_date) is required when duration is "multiple".',
            'multi_date.date' => 'End date (multi_date) must be a valid date.',
            'multi_date.after' => 'End date (multi_date) must be after the start date (leave_date).',
        ];
    }
}
