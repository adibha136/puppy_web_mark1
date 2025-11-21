<?php

namespace App\Http\Requests\Admin\Client;

use App\Http\Requests\CoreRequest;

class UpdateClientRequest extends CoreRequest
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
            'name' => 'required',
            'email' => 'required|email|unique:users,email,' . $this->route('client'),
            'password' => 'nullable|min:6',
            'company_name' => 'required',
            'address' => 'required',
            'website' => 'nullable|url',
            'gst_number' => 'nullable',
            'mobile' => 'nullable',
            'country' => 'nullable',
            'country_phonecode' => 'nullable',
            'gender' => 'nullable',
            'locale' => 'nullable',
            'salutation' => 'nullable',
            'city' => 'nullable',
            'state' => 'nullable',
            'postal_code' => 'nullable',
            'office' => 'nullable',
            'tax_name' => 'nullable',
            'shipping_address' => 'nullable',
            'note' => 'nullable',
            'sendMail' => 'nullable',
            'login' => 'nullable',
            'category_id' => 'nullable',
            'sub_category_id' => 'nullable',
            'added_by' => 'nullable',
        ];
    }
}
