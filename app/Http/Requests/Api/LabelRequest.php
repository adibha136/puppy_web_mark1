<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LabelRequest extends FormRequest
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
        $labelId = $this->route('label') ? $this->route('label') : null;
        
        return [
            'label_name' => 'required|string|max:255',
            'label_color' => 'required|string|max:7',
            'label_description' => 'nullable|string|max:500',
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
            'label_name.required' => 'The label name field is required.',
            'label_name.string' => 'The label name must be a string.',
            'label_name.max' => 'The label name may not be greater than 255 characters.',
            
            'label_color.required' => 'The label color field is required.',
            'label_color.string' => 'The label color must be a string.',
            'label_color.max' => 'The label color may not be greater than 7 characters.',
            
            'label_description.string' => 'The label description must be a string.',
            'label_description.max' => 'The label description may not be greater than 500 characters.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'label_name' => 'label name',
            'label_color' => 'label color',
            'label_description' => 'label description',
        ];
    }

    /**
     * Get the validation rules that apply to the request for color format.
     *
     * @return array
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->has('label_color')) {
                $color = $this->input('label_color');
                
                // Validate color format (hex color code)
                if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                    $validator->errors()->add('label_color', 'The label color must be a valid hex color code (e.g., #FF0000).');
                }
            }
        });
    }
}
