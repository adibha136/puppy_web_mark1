<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ClickListRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'sometimes|boolean',
        ];

        if ($this->isMethod('POST')) {
            $rules['items'] = 'sometimes|array';
            $rules['items.*.item_type'] = 'required|string|in:link,task,project,client';
            $rules['items.*.item_name'] = 'required|string|max:255';
            $rules['items.*.item_url'] = 'nullable|url';
            $rules['items.*.item_id'] = 'nullable|integer';
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['items'] = 'sometimes|array';
            $rules['items.*.item_type'] = 'required|string|in:link,task,project,client';
            $rules['items.*.item_name'] = 'required|string|max:255';
            $rules['items.*.item_url'] = 'nullable|url';
            $rules['items.*.item_id'] = 'nullable|integer';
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
            'name.required' => 'The click list name is required.',
            'name.string' => 'The click list name must be a string.',
            'name.max' => 'The click list name may not be greater than 255 characters.',
            'description.string' => 'The description must be a string.',
            'description.max' => 'The description may not be greater than 1000 characters.',
            'is_active.boolean' => 'The is active field must be true or false.',
            'items.array' => 'Items must be an array.',
            'items.*.item_type.required' => 'The item type is required.',
            'items.*.item_type.string' => 'The item type must be a string.',
            'items.*.item_type.in' => 'The item type must be one of: link, task, project, client.',
            'items.*.item_name.required' => 'The item name is required.',
            'items.*.item_name.string' => 'The item name must be a string.',
            'items.*.item_name.max' => 'The item name may not be greater than 255 characters.',
            'items.*.item_url.url' => 'The item URL must be a valid URL.',
            'items.*.item_id.integer' => 'The item ID must be an integer.',
        ];
    }
}
