<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientDetails;
use App\Models\User;
use App\Models\Role;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class CreateClientController extends Controller
{
    /**
     * Store a newly created client with simplified required fields.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->all();
            
            // Add company_id if not present
            if (!isset($data['company_id'])) {
                $data['company_id'] = $user->company_id;
            }
            
            // Add user_id if not present
            if (!isset($data['added_by'])) {
                $data['added_by'] = $user->id;
            }
            
            // Validate required fields
            $requiredFields = [
                'name' => 'Client name is required',
                'email' => 'Client email is required',
                'company_name' => 'Company name is required',
                'address' => 'Address is required'
            ];

            foreach ($requiredFields as $field => $message) {
                if (empty($data[$field])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $message
                    ], 422);
                }
            }

            // Generate password if not provided
            if (empty($data['password'])) {
                $data['password'] = $this->generateRandomPassword();
            }
            
            // Get country ID from ISO code if provided
            $countryId = null;
            if (!empty($data['country'])) {
                $country = Country::where('iso', strtoupper($data['country']))->first();
                $countryId = $country ? $country->id : null;
            }

            // Prepare user data
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'company_id' => $data['company_id'],
                'locale' => $data['locale'] ?? 'en',
                'gender' => $data['gender'] ?? null,
                'country_id' => $countryId,
                'country_phonecode' => $data['country_phonecode'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'salutation' => $data['salutation'] ?? null,
            ];
            
            // Create the user
            $clientUser = User::create($userData);
            
            // Prepare client details data
            $clientDetailsData = [
                'user_id' => $clientUser->id,
                'company_name' => $data['company_name'],
                'address' => $data['address'],
                'website' => $data['website'] ?? null,
                'gst_number' => $data['gst_number'] ?? null,
                'office' => $data['office'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'tax_name' => $data['tax_name'] ?? null,
                'note' => $data['note'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'sub_category_id' => $data['sub_category_id'] ?? null,
                'added_by' => $data['added_by'],
                'company_id' => $data['company_id'],
            ];
            
            // Create client details
            $clientDetails = ClientDetails::create($clientDetailsData);
            
            // Assign client role
            $clientRole = Role::where('name', 'client')->first();
            if ($clientRole) {
                $clientUser->attachRole($clientRole->id);
                $clientUser->assignUserRolePermission($clientRole->id);
            }

            DB::commit();

            // Load relationships for response
            $clientUser->load(['clientDetails', 'company']);

            return response()->json([
                'status' => 'success',
                'message' => 'Client created successfully',
                'data' => $this->formatClientData($clientUser)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create client error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create client: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format client data for response.
     *
     * @param \App\Models\User $clientUser
     * @return array
     */
    private function formatClientData($clientUser)
    {
        return [
            'id' => $clientUser->id,
            'name' => $clientUser->name,
            'email' => $clientUser->email,
            'mobile' => $clientUser->mobile,
            'gender' => $clientUser->gender,
            'salutation' => $clientUser->salutation,
            'locale' => $clientUser->locale,
            'company' => $clientUser->company ? [
                'id' => $clientUser->company->id,
                'name' => $clientUser->company->company_name,
            ] : null,
            'client_details' => $clientUser->clientDetails ? [
                'id' => $clientUser->clientDetails->id,
                'company_name' => $clientUser->clientDetails->company_name,
                'address' => $clientUser->clientDetails->address,
                'website' => $clientUser->clientDetails->website,
                'gst_number' => $clientUser->clientDetails->gst_number,
                'office' => $clientUser->clientDetails->office,
                'city' => $clientUser->clientDetails->city,
                'state' => $clientUser->clientDetails->state,
                'postal_code' => $clientUser->clientDetails->postal_code,
                'shipping_address' => $clientUser->clientDetails->shipping_address,
                'tax_name' => $clientUser->clientDetails->tax_name,
                'note' => $clientUser->clientDetails->note,
                'category_id' => $clientUser->clientDetails->category_id,
                'sub_category_id' => $clientUser->clientDetails->sub_category_id,
                'company_logo' => $clientUser->clientDetails->company_logo,
                'image_url' => $clientUser->clientDetails->image_url,
            ] : null,
            'created_at' => $clientUser->created_at,
            'updated_at' => $clientUser->updated_at,
        ];
    }

    /**
     * Generate a random password.
     *
     * @return string
     */
    private function generateRandomPassword()
    {
        return 'Pass' . rand(1000, 9999) . '!';
    }
}
