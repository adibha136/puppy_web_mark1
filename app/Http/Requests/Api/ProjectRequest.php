<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);
        $required = $isUpdate ? 'sometimes' : 'required';

        $rules = [
            'project_name' => [$required, 'string', 'max:255'],
            'project_summary' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:project_category,id'],
            'client_id' => ['nullable', 'exists:users,id'],
            'start_date' => [$required, 'date'],
            'deadline' => ['nullable', 'date', 'after:start_date'],
            'status' => [$required, 'string', 'in:not started,in progress,on hold,finished,canceled'],
            'completion_percent' => [$required, 'integer', 'min:0', 'max:100'],
            'project_budget' => ['nullable', 'numeric', 'min:0'],
            'currency_id' => ['nullable', 'exists:currencies,id'],
            'hours_allocated' => ['nullable', 'numeric', 'min:0'],
            'project_admin' => ['nullable', 'exists:users,id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'manual_timelog' => [$required, 'string', 'in:yes,no'],
            'client_view_task' => [$required, 'string', 'in:yes,no'],
            'allow_client_notification' => [$required, 'string', 'in:yes,no'],
            'calculate_task_progress' => [$required, 'string', 'in:yes,no'],
            'public' => [$required, 'boolean'],
            'client_access' => [$required, 'integer', 'min:0', 'max:3'],
            'enable_miroboard' => [$required, 'boolean'],
            'miro_board_id' => ['nullable', 'string', 'max:255'],
            'project_short_code' => ['nullable', 'string', 'max:50', Rule::unique('projects', 'project_short_code')],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_name' => ['nullable', 'string', 'max:255'],
        ];

        if ($isUpdate) {
            $projectId = $this->route('project');
            $rules['project_name'][] = Rule::unique('projects', 'project_name')->ignore($projectId);
            $rules['project_short_code'][3] = Rule::unique('projects', 'project_short_code')->ignore($projectId);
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
            'project_name.required' => 'The project name is required.',
            'project_name.string' => 'The project name must be a string.',
            'project_name.max' => 'The project name may not be greater than 255 characters.',
            'project_name.unique' => 'The project name has already been taken.',
            
            'project_summary.string' => 'The project summary must be a string.',
            
            'category_id.exists' => 'The selected category is invalid.',
            'client_id.exists' => 'The selected client user is invalid or does not exist.',
            
            'start_date.required' => 'The start date is required.',
            'start_date.date' => 'The start date must be a valid date.',
            
            'deadline.date' => 'The deadline must be a valid date.',
            'deadline.after' => 'The deadline must be after the start date.',
            
            'status.required' => 'The status is required.',
            'status.string' => 'The status must be a string.',
            'status.in' => 'The selected status is invalid.',
            
            'completion_percent.required' => 'The completion percent is required.',
            'completion_percent.integer' => 'The completion percent must be an integer.',
            'completion_percent.min' => 'The completion percent must be at least 0.',
            'completion_percent.max' => 'The completion percent may not be greater than 100.',
            
            'project_budget.numeric' => 'The project budget must be a number.',
            'project_budget.min' => 'The project budget must be at least 0.',
            
            'currency_id.exists' => 'The selected currency is invalid.',
            
            'hours_allocated.numeric' => 'The hours allocated must be a number.',
            'hours_allocated.min' => 'The hours allocated must be at least 0.',
            
            'project_admin.exists' => 'The selected project admin is invalid.',
            'team_id.exists' => 'The selected team is invalid.',
            
            'manual_timelog.required' => 'The manual timelog setting is required.',
            'manual_timelog.string' => 'The manual timelog setting must be a string.',
            'manual_timelog.in' => 'The selected manual timelog setting is invalid.',
            
            'client_view_task.required' => 'The client view task setting is required.',
            'client_view_task.string' => 'The client view task setting must be a string.',
            'client_view_task.in' => 'The selected client view task setting is invalid.',
            
            'allow_client_notification.required' => 'The allow client notification setting is required.',
            'allow_client_notification.string' => 'The allow client notification setting must be a string.',
            'allow_client_notification.in' => 'The selected allow client notification setting is invalid.',
            
            'calculate_task_progress.required' => 'The calculate task progress setting is required.',
            'calculate_task_progress.string' => 'The calculate task progress setting must be a string.',
            'calculate_task_progress.in' => 'The selected calculate task progress setting is invalid.',
            
            'public.required' => 'The public setting is required.',
            'public.boolean' => 'The public setting must be true or false.',
            
            'client_access.required' => 'The client access level is required.',
            'client_access.integer' => 'The client access level must be an integer.',
            'client_access.min' => 'The client access level must be at least 0.',
            'client_access.max' => 'The client access level may not be greater than 3.',
            
            'enable_miroboard.required' => 'The enable miroboard setting is required.',
            'enable_miroboard.boolean' => 'The enable miroboard setting must be true or false.',
            
            'miro_board_id.string' => 'The miro board id must be a string.',
            'miro_board_id.max' => 'The miro board id may not be greater than 255 characters.',
            
            'project_short_code.string' => 'The project short code must be a string.',
            'project_short_code.max' => 'The project short code may not be greater than 50 characters.',
            'project_short_code.unique' => 'The project short code has already been taken.',
            
            'latitude.numeric' => 'The latitude must be a valid number.',
            'latitude.between' => 'The latitude must be between -90 and 90.',
            
            'longitude.numeric' => 'The longitude must be a valid number.',
            'longitude.between' => 'The longitude must be between -180 and 180.',
            
            'location_name.string' => 'The location name must be a string.',
            'location_name.max' => 'The location name may not be greater than 255 characters.',
        ];
    }
}
