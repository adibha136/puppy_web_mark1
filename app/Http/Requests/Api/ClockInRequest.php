<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ClockInRequest extends FormRequest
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
            'working_from' => 'sometimes|string|in:office,remote,home',
            'work_from_type' => 'sometimes|string|in:office,remote,home',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'location_id' => 'sometimes|exists:company_addresses,id',
            'clock_in_method' => 'sometimes|string|in:web,mobile,desktop,qr_scan',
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
            'working_from.in' => 'The working from field must be one of: office, remote, home.',
            'work_from_type.in' => 'The work from type field must be one of: office, remote, home.',
            'latitude.between' => 'The latitude must be between -90 and 90.',
            'longitude.between' => 'The longitude must be between -180 and 180.',
            'location_id.exists' => 'The selected location is invalid.',
            'clock_in_method.in' => 'The clock in method field must be one of: web, mobile, desktop, qr_scan.',
        ];
    }
}
