<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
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
            'heading' => 'required|string|max:255',
            'description' => 'nullable|string',
            'project_id' => 'required|exists:projects,id',
            'task_category_id' => 'nullable|exists:task_categories,id',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'status' => 'required|string|in:todo,in progress,review,testing,completed',
            'board_column_id' => 'nullable|exists:taskboard_columns,id',
            'milestone_id' => 'nullable|exists:project_milestones,id',
            'is_private' => 'required|boolean',
            'billable' => 'required|boolean',
            'estimate_hours' => 'nullable|integer|min:0',
            'estimate_minutes' => 'nullable|integer|min:0|max:59',
            'users' => 'nullable|array',
            'users.*' => 'exists:users,id',
            'labels' => 'nullable|array',
            'labels.*' => 'exists:task_label_lists,id',
        ];

        // For update requests, make heading unique except for the current task
        if ($this->method() === 'PUT' || $this->method() === 'PATCH') {
            // Note: Task heading doesn't have a unique constraint in the original model
            // but if you want to add one, uncomment the following line:
            // $rules['heading'] .= ',heading,' . $this->route('task');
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
            'heading.required' => 'The task heading is required.',
            'heading.string' => 'The task heading must be a string.',
            'heading.max' => 'The task heading may not be greater than 255 characters.',
            
            'description.string' => 'The task description must be a string.',
            
            'project_id.required' => 'The project is required.',
            'project_id.exists' => 'The selected project is invalid.',
            
            'task_category_id.exists' => 'The selected task category is invalid.',
            
            'start_date.date' => 'The start date must be a valid date.',
            
            'due_date.date' => 'The due date must be a valid date.',
            'due_date.after_or_equal' => 'The due date must be after or equal to the start date.',
            
            'priority.required' => 'The priority is required.',
            'priority.string' => 'The priority must be a string.',
            'priority.in' => 'The selected priority is invalid.',
            
            'status.required' => 'The status is required.',
            'status.string' => 'The status must be a string.',
            'status.in' => 'The selected status is invalid.',
            
            'board_column_id.exists' => 'The selected board column is invalid.',
            
            'milestone_id.exists' => 'The selected milestone is invalid.',
            
            'is_private.required' => 'The is private setting is required.',
            'is_private.boolean' => 'The is private setting must be true or false.',
            
            'billable.required' => 'The billable setting is required.',
            'billable.boolean' => 'The billable setting must be true or false.',
            
            'estimate_hours.integer' => 'The estimate hours must be an integer.',
            'estimate_hours.min' => 'The estimate hours must be at least 0.',
            
            'estimate_minutes.integer' => 'The estimate minutes must be an integer.',
            'estimate_minutes.min' => 'The estimate minutes must be at least 0.',
            'estimate_minutes.max' => 'The estimate minutes may not be greater than 59.',
            
            'users.array' => 'The users must be an array.',
            'users.*.exists' => 'One or more selected users are invalid.',
            
            'labels.array' => 'The labels must be an array.',
            'labels.*.exists' => 'One or more selected labels are invalid.',
        ];
    }
}
