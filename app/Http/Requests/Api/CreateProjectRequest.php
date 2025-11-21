<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CreateProjectRequest extends FormRequest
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
        return [
            'short_code' => 'nullable|string|max:50|unique:projects,project_short_code',
            'project_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'deadline' => 'nullable|date|after_or_equal:start_date',
            'status' => 'nullable|string|in:not started,in progress,on hold,finished,canceled',
            'completion_percent' => 'nullable|integer|min:0|max:100',
            'project_category' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'client_id' => 'nullable|exists:users,id',
            'client' => 'nullable|integer|exists:users,id',
            'project_summary' => 'nullable|string',
            'notes' => 'nullable|string',
            'members' => 'required|array|min:1',
            'members.*' => 'required|exists:users,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_name' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'short_code.string' => 'The short code must be a string.',
            'short_code.max' => 'The short code may not be greater than 50 characters.',
            'short_code.unique' => 'The short code has already been taken.',
            
            'project_name.required' => 'The project name is required.',
            'project_name.string' => 'The project name must be a string.',
            'project_name.max' => 'The project name may not be greater than 255 characters.',
            
            'start_date.required' => 'The start date is required.',
            'start_date.date' => 'The start date must be a valid date.',
            
            'deadline.date' => 'The deadline must be a valid date.',
            'deadline.after_or_equal' => 'The deadline must be after or equal to the start date.',
            
            'project_category.string' => 'The project category must be a string.',
            'project_category.max' => 'The project category may not be greater than 255 characters.',
            
            'department.string' => 'The department must be a string.',
            'department.max' => 'The department may not be greater than 255 characters.',
            
            'client_id.exists' => 'The selected client is invalid.',
            'client.integer' => 'The client must be an integer.',
            'client.exists' => 'The selected client is invalid.',
            
            'project_summary.string' => 'The project summary must be a string.',
            
            'notes.string' => 'The notes must be a string.',
            
            'members.required' => 'At least one member is required.',
            'members.array' => 'The members must be an array.',
            'members.min' => 'At least one member is required.',
            'members.*.exists' => 'One or more selected members are invalid.',
            
            'latitude.numeric' => 'The latitude must be a valid number.',
            'latitude.between' => 'The latitude must be between -90 and 90.',
            
            'longitude.numeric' => 'The longitude must be a valid number.',
            'longitude.between' => 'The longitude must be between -180 and 180.',
            
            'location_name.string' => 'The location name must be a string.',
            'location_name.max' => 'The location name may not be greater than 255 characters.',
        ];
    }
}
