<?php

namespace App\Http\Requests\Admin\SocialAuth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMicrosoftRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return user()->permission('manage_social_login_setting') == 'all';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        if ($this->microsoft_status) {
            $rules['microsoft_client_id'] = 'required|string';
            $rules['microsoft_secret_id'] = 'required|string';
            $rules['microsoft_tenant_id'] = 'nullable|string';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'microsoft_client_id.required' => 'Microsoft Client ID is required when Microsoft login is enabled.',
            'microsoft_secret_id.required' => 'Microsoft Client Secret is required when Microsoft login is enabled.',
        ];
    }
}
