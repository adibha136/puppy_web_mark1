<?php

namespace App\Http\Requests\OutlookCalendar;

use Illuminate\Foundation\Http\FormRequest;

class StoreOutlookCalendar extends FormRequest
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
        $rules = [];

        if ($this->status) {
            $rules['outlook_client_id'] = 'required';
            $rules['outlook_client_secret'] = 'required';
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
            'outlook_client_id.required' => 'Outlook Client ID is required when Outlook Calendar is enabled.',
            'outlook_client_secret.required' => 'Outlook Client Secret is required when Outlook Calendar is enabled.',
        ];
    }
}