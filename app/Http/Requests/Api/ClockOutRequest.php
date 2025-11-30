<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ClockOutRequest extends FormRequest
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
            'clock_out_method' => 'sometimes|string|in:web,mobile,desktop,qr_scan',
        ];
    }

    public function messages()
    {
        return [
            'clock_out_method.in' => 'The clock out method field must be one of: web, mobile, desktop, qr_scan.',
        ];
    }
}
