<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectGeolocation extends FormRequest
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
            'location_name' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:1000',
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
            'location_name.required' => __('validation.required', ['attribute' => __('modules.projectGeolocation.locationName')]),
            'location_name.string' => __('validation.string', ['attribute' => __('modules.projectGeolocation.locationName')]),
            'location_name.max' => __('validation.max.string', ['attribute' => __('modules.projectGeolocation.locationName'), 'max' => 255]),
            'latitude.numeric' => __('validation.numeric', ['attribute' => __('modules.projectGeolocation.latitude')]),
            'latitude.between' => __('validation.between.numeric', ['attribute' => __('modules.projectGeolocation.latitude'), 'min' => -90, 'max' => 90]),
            'longitude.numeric' => __('validation.numeric', ['attribute' => __('modules.projectGeolocation.longitude')]),
            'longitude.between' => __('validation.between.numeric', ['attribute' => __('modules.projectGeolocation.longitude'), 'min' => -180, 'max' => 180]),
            'description.string' => __('validation.string', ['attribute' => __('modules.projectGeolocation.description')]),
            'description.max' => __('validation.max.string', ['attribute' => __('modules.projectGeolocation.description'), 'max' => 1000]),
        ];
    }
}