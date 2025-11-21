<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'title' => 'required|string|max:255',
            'task_category' => 'nullable|string|max:255',
            'project_id' => 'required|exists:projects,id',
            'start_date' => 'required|date_format:Y-m-d',
            'due_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'status' => 'nullable|string|in:1,2,3,4,5',
            'assigned_to' => 'nullable|array',
            'assigned_to.*' => 'exists:users,id',
            'label' => 'nullable|string|max:255',
            'milestones' => 'nullable|string|max:255',
            'priority' => 'nullable|string|in:low,medium,high',
            'is_private' => 'nullable|boolean',
            'is_billable' => 'nullable|boolean',
            'repeat' => 'nullable|boolean',
            'repeat_every' => 'nullable|integer|min:1|max:365',
            'cycles' => 'nullable|integer|min:1|max:100',
            'client_signature' => 'nullable|boolean',
            'location_required' => 'nullable|boolean',
        ];

        // Conditional validation for repeat fields
        if ($this->has('repeat') && $this->repeat === true) {
            $rules['repeat_every'] = 'required|integer|min:1|max:365';
            $rules['cycles'] = 'nullable|integer|min:1|max:100';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'title.required' => 'The task title is required.',
            'title.string' => 'The task title must be a string.',
            'title.max' => 'The task title may not be greater than 255 characters.',
            
            'task_category.string' => 'The task category must be a string.',
            'task_category.max' => 'The task category may not be greater than 255 characters.',
            
            'project_id.required' => 'The project is required.',
            'project_id.exists' => 'The selected project does not exist.',
            
            'start_date.required' => 'The start date is required.',
            'start_date.date_format' => 'The start date must be in Y-m-d format.',
            
            'due_date.date_format' => 'The due date must be in Y-m-d format.',
            'due_date.after_or_equal' => 'The due date must be after or equal to the start date.',
            
            'status.string' => 'The status must be a string.',
            'status.in' => 'The selected status is invalid.',
            
            'assigned_to.array' => 'The assigned users must be an array.',
            'assigned_to.*.exists' => 'One or more selected users are invalid.',
            
            'label.string' => 'The label must be a string.',
            'label.max' => 'The label may not be greater than 255 characters.',
            
            'milestones.string' => 'The milestones must be a string.',
            'milestones.max' => 'The milestones may not be greater than 255 characters.',
            
            'priority.string' => 'The priority must be a string.',
            'priority.in' => 'The selected priority is invalid.',
            
            'is_private.boolean' => 'The is private setting must be true or false.',
            
            'is_billable.boolean' => 'The is billable setting must be true or false.',
            
            'repeat.boolean' => 'The repeat setting must be true or false.',
            
            'repeat_every.required' => 'The repeat every field is required when repeat is true.',
            'repeat_every.integer' => 'The repeat every must be an integer.',
            'repeat_every.min' => 'The repeat every must be at least 1.',
            'repeat_every.max' => 'The repeat every may not be greater than 365.',
            
            'cycles.integer' => 'The cycles must be an integer.',
            'cycles.min' => 'The cycles must be at least 1.',
            'cycles.max' => 'The cycles may not be greater than 100.',
            
            'client_signature.boolean' => 'The client signature setting must be true or false.',
            
            'location_required.boolean' => 'The location required setting must be true or false.',
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Convert string boolean values to actual booleans
        if ($this->has('is_private')) {
            $this->merge([
                'is_private' => filter_var($this->is_private, FILTER_VALIDATE_BOOLEAN)
            ]);
        }

        if ($this->has('is_billable')) {
            $this->merge([
                'is_billable' => filter_var($this->is_billable, FILTER_VALIDATE_BOOLEAN)
            ]);
        }

        if ($this->has('repeat')) {
            $this->merge([
                'repeat' => filter_var($this->repeat, FILTER_VALIDATE_BOOLEAN)
            ]);
        }

        if ($this->has('client_signature')) {
            $this->merge([
                'client_signature' => filter_var($this->client_signature, FILTER_VALIDATE_BOOLEAN)
            ]);
        }

        if ($this->has('location_required')) {
            $this->merge([
                'location_required' => filter_var($this->location_required, FILTER_VALIDATE_BOOLEAN)
            ]);
        }

        // Set default status if not provided
        if (!$this->has('status')) {
            $this->merge([
                'status' => 'pending'
            ]);
        }

        // Set default repeat_every if repeat is true and not provided
        if ($this->has('repeat') && $this->repeat === true && !$this->has('repeat_every')) {
            $this->merge([
                'repeat_every' => 1
            ]);
        }
    }
}
