<?php

namespace App\Http\Controllers\Api;

use App\Helpers\MicrosoftAuthHelper;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmployeeDetails;
use App\Models\MicrosoftToken;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class MobileMicrosoftAuthController extends Controller
{
    /**
     * Get Microsoft OAuth authorization URL for mobile
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAuthUrl(Request $request)
    {
        try {
            if (!MicrosoftAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login is not enabled',
                ], 403);
            }

            $config = MicrosoftAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login configuration is invalid',
                ], 500);
            }

            $codeVerifier = $this->generateCodeVerifier();
            $codeChallenge = $this->generateCodeChallenge($codeVerifier);
            $state = Str::random(40);

            $params = [
                'client_id' => $config['client_id'],
                'response_type' => 'code',
                'redirect_uri' => $config['redirect'],
                'response_mode' => 'query',
                'scope' => implode(' ', MicrosoftAuthHelper::getScopes()),
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
            ];

            $authUrl = 'https://login.microsoftonline.com/' . ($config['tenant'] ?? 'common') . '/oauth2/v2.0/authorize?' . http_build_query($params);

            return response()->json([
                'success' => true,
                'data' => [
                    'auth_url' => $authUrl,
                    'code_verifier' => $codeVerifier,
                    'state' => $state,
                    'scopes' => MicrosoftAuthHelper::getScopes(),
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Microsoft auth URL generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate authorization URL: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle Microsoft OAuth callback for mobile
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleCallback(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'code' => 'required|string',
            'code_verifier' => 'required|string',
            'redirect_uri' => 'nullable|string',
            'state' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            if (!MicrosoftAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login is not enabled',
                ], 403);
            }

            $config = MicrosoftAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login configuration is invalid',
                ], 500);
            }

            // Configure Microsoft provider dynamically
            config(['services.microsoft' => $config]);

            $codeVerifier = $request->code_verifier;
            if (!$codeVerifier) {
                Log::error('Code verifier not provided in callback');
                return response()->json([
                    'success' => false,
                    'message' => 'Code verifier is required. Please restart authentication.',
                ], 400);
            }

            $redirectUri = $request->redirect_uri ?? ($config['token_redirect'] ?? $config['redirect']);

            Log::info('Processing Microsoft mobile callback', [
                'code' => substr($request->code, 0, 10) . '...',
                'has_code_verifier' => !empty($request->code_verifier),
                'redirect_uri' => $redirectUri
            ]);

            $client = new \GuzzleHttp\Client();

            $tokenResponse = $client->post('https://login.microsoftonline.com/' . ($config['tenant'] ?? 'common') . '/oauth2/v2.0/token', [
                'form_params' => [
                    'client_id' => $config['client_id'],
                    'code' => $request->code,
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => $redirectUri,
                    'code_verifier' => $codeVerifier,
                ],
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            $tokenData = json_decode($tokenResponse->getBody(), true);

            if (!isset($tokenData['access_token'])) {
                Log::error('Failed to obtain access token', ['response' => $tokenData]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to obtain access token',
                ], 400);
            }

            // Get user info using the access token
            $userResponse = $client->get('https://graph.microsoft.com/v1.0/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $tokenData['access_token'],
                    'Accept' => 'application/json',
                ],
            ]);

            $microsoftUserData = json_decode($userResponse->getBody(), true);

            Log::info('Microsoft user retrieved', [
                'id' => $microsoftUserData['id'],
                'email' => $microsoftUserData['mail'],
                'name' => $microsoftUserData['displayName']
            ]);

            // Validate user for organization
            if (!MicrosoftAuthHelper::validateUser($microsoftUserData)) {
                Log::error('User validation failed', ['user' => $microsoftUserData]);
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to access this application',
                ], 403);
            }

            // Get additional user info from Microsoft Graph API
            $userInfo = $this->getMicrosoftUserDetailsFromGraph($tokenData['access_token'], $microsoftUserData);

            // Create or update user
            $user = $this->createOrUpdateUserFromGraph($microsoftUserData, $userInfo);

            // Log Microsoft OAuth login with name, email, and roles
            $roles = $user->roles->pluck('name')->implode(', ');
            Log::info("Microsoft OAuth Login - Name: {$user->name}, Email: {$user->email}, Roles: {$roles}");

            // Store Microsoft token for periodic updates
            $this->storeMicrosoftToken($user->id, $tokenData);

            // Create API token
            $token = $user->createToken('mobile_microsoft_auth')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                    'expires_in' => config('sanctum.expiration') * 60,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'image' => $user->image, // Return just filename for mobile app
                        'roles' => $user->roles->pluck('name'),
                        'permissions' => $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique(),
                        'company_id' => $user->company_id,
                        'last_login' => $user->last_login,
                        'two_factor_enabled' => $user->two_factor_enabled,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Microsoft mobile callback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Authentication failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exchange authorization code for tokens (alternative method)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exchangeCode(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'code' => 'required|string',
            'code_verifier' => 'required|string',
            'redirect_uri' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            if (!MicrosoftAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login is not enabled',
                ], 403);
            }

            $config = MicrosoftAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft login configuration is invalid',
                ], 500);
            }

            $codeVerifier = $request->code_verifier;
            if (!$codeVerifier) {
                Log::error('Code verifier not provided in exchange request');
                return response()->json([
                    'success' => false,
                    'message' => 'Code verifier is required.',
                ], 400);
            }

            $redirectUri = $request->redirect_uri ?? ($config['token_redirect'] ?? $config['redirect']);

            $client = new \GuzzleHttp\Client();

            $response = $client->post('https://login.microsoftonline.com/' . ($config['tenant'] ?? 'common') . '/oauth2/v2.0/token', [
                'form_params' => [
                    'client_id' => $config['client_id'],
                    'code' => $request->code,
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => $redirectUri,
                    'code_verifier' => $codeVerifier,
                ],
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            $tokenData = json_decode($response->getBody(), true);

            if (!isset($tokenData['access_token'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to obtain access token',
                ], 400);
            }

            // Get user info using the access token
            $userResponse = $client->get('https://graph.microsoft.com/v1.0/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $tokenData['access_token'],
                    'Accept' => 'application/json',
                ],
            ]);

            $microsoftUser = json_decode($userResponse->getBody(), true);

            // Get additional user info from Microsoft Graph API
            $userInfo = $this->getMicrosoftUserDetailsFromGraph($tokenData['access_token'], $microsoftUser);

            // Create or update user
            $user = $this->createOrUpdateUserFromGraph($microsoftUser, $userInfo);

            // Log Microsoft OAuth login with name, email, and roles
            $roles = $user->roles->pluck('name')->implode(', ');
            Log::info("Microsoft OAuth Login - Name: {$user->name}, Email: {$user->email}, Roles: {$roles}");

            // Store Microsoft token for periodic updates
            $this->storeMicrosoftToken($user->id, $tokenData);

            // Create API token
            $apiToken = $user->createToken('mobile_microsoft_auth')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'access_token' => $apiToken,
                    'token_type' => 'Bearer',
                    'expires_in' => $tokenData['expires_in'] ?? null,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'image' => $user->image, // Return just filename for mobile app
                        'roles' => $user->roles->pluck('name'),
                        'permissions' => $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique(),
                        'company_id' => $user->company_id,
                        'last_login' => $user->last_login,
                        'two_factor_enabled' => $user->two_factor_enabled,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Microsoft code exchange failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Token exchange failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function getMicrosoftUserDetails($accessToken)
    {
        try {
            $client = new \GuzzleHttp\Client();

            // Get user profile
            $response = $client->get('https://graph.microsoft.com/v1.0/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Accept' => 'application/json',
                ],
            ]);

            $userProfile = json_decode($response->getBody(), true);

            // Get user's manager
            try {
                $managerResponse = $client->get('https://graph.microsoft.com/v1.0/me/manager', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Accept' => 'application/json',
                    ],
                ]);
                $manager = json_decode($managerResponse->getBody(), true);
                $userProfile['manager'] = $manager;
            } catch (Exception $e) {
                $userProfile['manager'] = null;
            }

            return $userProfile;

        } catch (Exception $e) {
            return [];
        }
    }

    private function createOrUpdateUser($microsoftUser, $userInfo = [])
    {
        DB::beginTransaction();

        try {
            // Check if user exists by email (including deactivated users)
            $user = User::withoutGlobalScope(\App\Scopes\ActiveScope::class)
                ->where('email', $microsoftUser->getEmail())
                ->first();

            if ($user) {
                // Update existing user
                $user = $this->updateExistingUser($user, $microsoftUser, $userInfo);
            } else {
                // Create new user
                $user = $this->createNewUser($microsoftUser, $userInfo);
            }

            DB::commit();
            return $user;

        } catch (Exception $e) {
            DB::rollback();
            throw $e;
        }
    }

    private function createOrUpdateUserFromGraph($microsoftUser, $userInfo = [])
    {
        DB::beginTransaction();

        try {
            // Check if user exists by email (including deactivated users)
            $user = User::withoutGlobalScope(\App\Scopes\ActiveScope::class)
                ->where('email', $microsoftUser['mail'])
                ->first();

            if ($user) {
                // Update existing user
                $updateData = [
                    'name' => $microsoftUser['displayName'],
                    'last_login' => Carbon::now(),
                ];

                // Reactivate user if they were deactivated
                if ($user->status !== 'active') {
                    $updateData['status'] = 'active';
                    $updateData['login'] = 'enable';
                }

                $user->update($updateData);

                // Save photo if available
                if (isset($userInfo['photo']) && !empty($userInfo['photo'])) {
                    $this->saveUserPhoto($user, $userInfo['photo']);
                }

                // Update employee details if exists
                if ($user->employeeDetail) {
                    $this->updateEmployeeDetailsFromGraph($user->employeeDetail, $microsoftUser, $userInfo);
                }
            } else {
                // Create new user
                $user = $this->createNewUserFromGraph($microsoftUser, $userInfo);
            }

            DB::commit();
            return $user;

        } catch (Exception $e) {
            DB::rollback();
            throw $e;
        }
    }

    private function updateExistingUser($user, $microsoftUser, $userInfo)
    {
        $updateData = [
            'name' => $microsoftUser->getName() ?: $user->name,
            'last_login' => Carbon::now(),
        ];

        // Reactivate user if they were deactivated
        if ($user->status !== 'active') {
            $updateData['status'] = 'active';
            $updateData['login'] = 'enable';
        }

        $user->update($updateData);

        // Update employee details if exists
        if ($user->employeeDetail) {
            $this->updateEmployeeDetails($user->employeeDetail, $microsoftUser, $userInfo);
        }

        return $user;
    }

    private function createNewUser($microsoftUser, $userInfo)
    {
        // Get default company
        $company = Company::first();
        if (!$company) {
            $company = Company::create([
                'company_name' => 'Default Company',
                'company_email' => $microsoftUser->getEmail(),
                'status' => 'active',
            ]);
        }

        // Create user
        $user = User::create([
            'name' => $microsoftUser->getName(),
            'email' => $microsoftUser->getEmail(),
            'password' => Hash::make(Str::random(16)),
            'email_verified_at' => Carbon::now(),
            'company_id' => $company->id,
            'status' => 'active',
            'login' => 'enable',
            'last_login' => Carbon::now(),
            'admin_approval' => 1,
        ]);

        // Create employee details
        $this->createEmployeeDetails($user, $microsoftUser, $userInfo);

        // Assign default role
        $this->assignDefaultRole($user);

        return $user;
    }

    private function createNewUserFromGraph($microsoftUser, $userInfo = [])
    {
        // Get default company
        $company = Company::first();
        if (!$company) {
            $company = Company::create([
                'company_name' => 'Default Company',
                'company_email' => $microsoftUser['mail'],
                'status' => 'active',
            ]);
        }

        $userData = [
            'name' => $microsoftUser['displayName'],
            'email' => $microsoftUser['mail'],
            'password' => Hash::make(Str::random(16)),
            'email_verified_at' => Carbon::now(),
            'company_id' => $company->id,
            'status' => 'active',
            'login' => 'enable',
            'last_login' => Carbon::now(),
            'admin_approval' => 1,
        ];

        // Create user
        $user = User::create($userData);

        // Save photo if available
        if (isset($userInfo['photo']) && !empty($userInfo['photo'])) {
            $this->saveUserPhoto($user, $userInfo['photo']);
        }

        // Create employee details if info available
        if (!empty($userInfo)) {
            $this->createEmployeeDetailsFromGraph($user, $microsoftUser, $userInfo);
        }

        // Assign default role
        $this->assignDefaultRole($user);

        return $user;
    }

    private function createEmployeeDetails($user, $microsoftUser, $userInfo)
    {
        $employeeData = [
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'joining_date' => Carbon::now(),
            'employee_id' => $this->generateEmployeeId(),
        ];

        // Extract additional info from Microsoft Graph
        if (!empty($userInfo)) {
            if (isset($userInfo['jobTitle'])) {
                $designation = \App\Models\Designation::firstOrCreate(
                    ['name' => $userInfo['jobTitle']],
                    ['name' => $userInfo['jobTitle'], 'company_id' => $user->company_id]
                );
                $employeeData['designation_id'] = $designation->id;
            }

            if (isset($userInfo['department'])) {
                $department = \App\Models\Team::firstOrCreate(
                    ['team_name' => $userInfo['department']],
                    ['team_name' => $userInfo['department'], 'company_id' => $user->company_id]
                );
                $employeeData['department_id'] = $department->id;
            }

            if (isset($userInfo['officeLocation'])) {
                $employeeData['address'] = $userInfo['officeLocation'];
            }

            if (isset($userInfo['manager']['mail'])) {
                $manager = User::where('email', $userInfo['manager']['mail'])->first();
                if ($manager) {
                    $employeeData['reporting_to'] = $manager->id;
                }
            }
        }

        EmployeeDetails::create($employeeData);
    }

    private function updateEmployeeDetails($employeeDetail, $microsoftUser, $userInfo)
    {
        $updateData = [];

        if (!empty($userInfo)) {
            if (isset($userInfo['jobTitle']) && !$employeeDetail->designation_id) {
                $designation = \App\Models\Designation::firstOrCreate(
                    ['name' => $userInfo['jobTitle']],
                    ['name' => $userInfo['jobTitle'], 'company_id' => $employeeDetail->company_id]
                );
                $updateData['designation_id'] = $designation->id;
            }

            if (isset($userInfo['department']) && !$employeeDetail->department_id) {
                $department = \App\Models\Team::firstOrCreate(
                    ['team_name' => $userInfo['department']],
                    ['team_name' => $userInfo['department'], 'company_id' => $employeeDetail->company_id]
                );
                $updateData['department_id'] = $department->id;
            }

            if (isset($userInfo['officeLocation']) && !$employeeDetail->address) {
                $updateData['address'] = $userInfo['officeLocation'];
            }

            if (isset($userInfo['manager']['mail']) && !$employeeDetail->reporting_to) {
                $manager = User::where('email', $userInfo['manager']['mail'])->first();
                if ($manager) {
                    $updateData['reporting_to'] = $manager->id;
                }
            }
        }

        if (!empty($updateData)) {
            $employeeDetail->update($updateData);
        }
    }

    private function getMicrosoftUserDetailsFromGraph($accessToken, $basicUserData = [])
    {
        try {
            $client = new \GuzzleHttp\Client();
            $userInfo = $basicUserData;

            try {
                $managerResponse = $client->get('https://graph.microsoft.com/v1.0/me/manager', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Accept' => 'application/json',
                    ],
                ]);
                $manager = json_decode($managerResponse->getBody(), true);
                $userInfo['manager'] = $manager;
            } catch (Exception $e) {
                $userInfo['manager'] = null;
            }

            try {
                $photoResponse = $client->get('https://graph.microsoft.com/v1.0/me/photo/$value', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Accept' => 'image/jpeg',
                    ],
                ]);
                
                $photoData = $photoResponse->getBody()->getContents();
                if (!empty($photoData)) {
                    $userInfo['photo'] = base64_encode($photoData);
                }
            } catch (Exception $e) {
                Log::debug('Failed to fetch Microsoft user photo', ['error' => $e->getMessage()]);
                $userInfo['photo'] = null;
            }

            return $userInfo;
        } catch (Exception $e) {
            return $basicUserData;
        }
    }

    private function createEmployeeDetailsFromGraph($user, $microsoftUser, $userInfo)
    {
        $employeeData = [
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'joining_date' => Carbon::now(),
            'employee_id' => $this->generateEmployeeId(),
        ];

        if (!empty($userInfo)) {
            if (isset($userInfo['jobTitle'])) {
                $designation = \App\Models\Designation::firstOrCreate(
                    ['name' => $userInfo['jobTitle']],
                    ['name' => $userInfo['jobTitle'], 'company_id' => $user->company_id]
                );
                $employeeData['designation_id'] = $designation->id;
            }

            if (isset($userInfo['department'])) {
                $department = \App\Models\Team::firstOrCreate(
                    ['team_name' => $userInfo['department']],
                    ['team_name' => $userInfo['department'], 'company_id' => $user->company_id]
                );
                $employeeData['department_id'] = $department->id;
            }

            if (isset($userInfo['officeLocation'])) {
                $employeeData['address'] = $userInfo['officeLocation'];
            }

            if (isset($userInfo['manager']['mail'])) {
                $manager = User::where('email', $userInfo['manager']['mail'])->first();
                if ($manager) {
                    $employeeData['reporting_to'] = $manager->id;
                }
            }
        }

        EmployeeDetails::create($employeeData);
    }

    private function updateEmployeeDetailsFromGraph($employeeDetail, $microsoftUser, $userInfo)
    {
        $updateData = [];

        if (!empty($userInfo)) {
            if (isset($userInfo['jobTitle']) && !$employeeDetail->designation_id) {
                $designation = \App\Models\Designation::firstOrCreate(
                    ['name' => $userInfo['jobTitle']],
                    ['name' => $userInfo['jobTitle'], 'company_id' => $employeeDetail->company_id]
                );
                $updateData['designation_id'] = $designation->id;
            }

            if (isset($userInfo['department']) && !$employeeDetail->department_id) {
                $department = \App\Models\Team::firstOrCreate(
                    ['team_name' => $userInfo['department']],
                    ['team_name' => $userInfo['department'], 'company_id' => $employeeDetail->company_id]
                );
                $updateData['department_id'] = $department->id;
            }

            if (isset($userInfo['officeLocation']) && !$employeeDetail->address) {
                $updateData['address'] = $userInfo['officeLocation'];
            }

            if (isset($userInfo['manager']['mail']) && !$employeeDetail->reporting_to) {
                $manager = User::where('email', $userInfo['manager']['mail'])->first();
                if ($manager) {
                    $updateData['reporting_to'] = $manager->id;
                }
            }
        }

        if (!empty($updateData)) {
            $employeeDetail->update($updateData);
        }
    }

    private function assignDefaultRole($user)
    {
        $employeeRole = Role::where('name', 'employee')->first();

        if ($employeeRole) {
            RoleUser::create([
                'user_id' => $user->id,
                'role_id' => $employeeRole->id,
            ]);
        }
    }

    private function generateEmployeeId()
    {
        $lastEmployee = EmployeeDetails::orderBy('id', 'desc')->first();
        $lastId = $lastEmployee ? (int) substr($lastEmployee->employee_id, 3) : 0;
        return 'EMP' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
    }

    private function generateCodeVerifier()
    {
        $length = 128;
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
        $verifier = '';

        for ($i = 0; $i < $length; $i++) {
            $verifier .= $characters[rand(0, strlen($characters) - 1)];
        }

        return $verifier;
    }

    private function generateCodeChallenge($codeVerifier)
    {
        $hash = hash('sha256', $codeVerifier, true);
        return rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');
    }

    private function storeMicrosoftToken($userId, $tokenData)
    {
        try {
            $expiresAt = Carbon::now()->addSeconds($tokenData['expires_in'] ?? 3600);
            
            \App\Models\MicrosoftToken::updateOrCreate(
                ['user_id' => $userId],
                [
                    'access_token' => $tokenData['access_token'],
                    'refresh_token' => $tokenData['refresh_token'] ?? null,
                    'expires_at' => $expiresAt,
                ]
            );
        } catch (Exception $e) {
            Log::error('Failed to store Microsoft token', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function saveUserPhoto($user, $photoBase64)
    {
        try {
            if (empty($photoBase64)) {
                return;
            }

            $photoData = base64_decode($photoBase64);
            if (empty($photoData)) {
                return;
            }

            $fileName = 'microsoft_' . $user->id . '_' . time() . '.jpg';
            $filePath = public_path('user-uploads/avatar/' . $fileName);

            // Ensure directory exists
            $directory = dirname($filePath);
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            // Save the image file
            if (file_put_contents($filePath, $photoData) !== false) {
                // Clean up old Microsoft profile images for this user
                $this->cleanupOldMicrosoftImages($user->id, $fileName);

                $user->update(['image' => $fileName]);
                Log::info('Microsoft profile image saved', ['user_id' => $user->id, 'filename' => $fileName]);
            } else {
                Log::error('Failed to write Microsoft profile image to disk', ['user_id' => $user->id, 'filename' => $fileName]);
            }

        } catch (Exception $e) {
            Log::error('Failed to save Microsoft user photo', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function cleanupOldMicrosoftImages($userId, $currentFileName)
    {
        try {
            $avatarDir = public_path('user-uploads/avatar/');
            if (!file_exists($avatarDir)) {
                return;
            }

            $files = glob($avatarDir . 'microsoft_' . $userId . '_*.jpg');
            foreach ($files as $file) {
                $fileName = basename($file);
                if ($fileName !== $currentFileName) {
                    unlink($file);
                    Log::info('Cleaned up old Microsoft profile image', ['user_id' => $userId, 'filename' => $fileName]);
                }
            }
        } catch (Exception $e) {
            Log::error('Failed to cleanup old Microsoft images', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Sync user's Microsoft profile image with local profile
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function syncProfileImage(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $microsoftToken = MicrosoftToken::where('user_id', $user->id)->first();

            if (!$microsoftToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'No Microsoft token found for this user',
                ], 400);
            }

            if (Carbon::now()->isAfter($microsoftToken->expires_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Microsoft token has expired. Please re-authenticate.',
                ], 400);
            }

            $client = new \GuzzleHttp\Client();

            try {
                $photoResponse = $client->get('https://graph.microsoft.com/v1.0/me/photo/$value', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $microsoftToken->access_token,
                        'Accept' => 'image/jpeg',
                    ],
                ]);

                $photoData = $photoResponse->getBody()->getContents();
                if (!empty($photoData)) {
                    $photoBase64 = base64_encode($photoData);
                    $this->saveUserPhoto($user, $photoBase64);
                    $user->refresh();

                    return response()->json([
                        'success' => true,
                        'message' => 'Profile image synced successfully',
                        'data' => [
                            'image' => $user->image,
                        ],
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'No profile image found on Microsoft account',
                    ], 400);
                }
            } catch (\GuzzleHttp\Exception\ClientException $e) {
                if ($e->getResponse()->getStatusCode() === 404) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No profile image found on Microsoft account',
                    ], 404);
                }

                throw $e;
            }

        } catch (Exception $e) {
            Log::error('Microsoft profile image sync failed', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to sync profile image: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function handleMobileDeeplink(Request $request)
    {
        try {
            Log::info('Mobile deeplink fallback accessed', [
                'code' => $request->code ? substr($request->code, 0, 10) . '...' : 'not provided',
                'has_code_verifier' => !empty($request->code_verifier),
                'all_params' => $request->all()
            ]);

            if (!$request->code) {
                Log::error('No authorization code provided to mobile deeplink');
                return response()->view('errors.microsoft-deeplink', [
                    'error' => 'No authorization code received from Microsoft',
                    'message' => 'Please try signing in again. If the problem persists, please contact support.',
                ], 400);
            }

            if (!MicrosoftAuthHelper::isEnabled()) {
                return response()->view('errors.microsoft-deeplink', [
                    'error' => 'Microsoft login is not enabled',
                ], 403);
            }

            $config = MicrosoftAuthHelper::getConfig(true);
            if (!$config) {
                return response()->view('errors.microsoft-deeplink', [
                    'error' => 'Microsoft login configuration is invalid',
                ], 500);
            }

            config(['services.microsoft' => $config]);

            $code = $request->code;
            $codeVerifier = $request->code_verifier;
            $state = $request->state;

            Log::info('Attempting token exchange via mobile deeplink fallback', [
                'has_code_verifier' => !empty($codeVerifier),
            ]);

            $client = new \GuzzleHttp\Client();

            $tokenFormParams = [
                'client_id' => $config['client_id'],
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $config['redirect'],
            ];

            if ($codeVerifier) {
                $tokenFormParams['code_verifier'] = $codeVerifier;
            }

            try {
                $tokenResponse = $client->post('https://login.microsoftonline.com/' . ($config['tenant'] ?? 'common') . '/oauth2/v2.0/token', [
                    'form_params' => $tokenFormParams,
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);

                $tokenData = json_decode($tokenResponse->getBody(), true);

                if (!isset($tokenData['access_token'])) {
                    Log::error('Failed to obtain access token via deeplink', ['response' => $tokenData]);
                    return response()->view('errors.microsoft-deeplink', [
                        'error' => 'Failed to obtain access token',
                        'message' => 'Unable to retrieve authentication token. Please try again.',
                    ], 400);
                }

                $userResponse = $client->get('https://graph.microsoft.com/v1.0/me', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $tokenData['access_token'],
                        'Accept' => 'application/json',
                    ],
                ]);

                $microsoftUserData = json_decode($userResponse->getBody(), true);

                Log::info('Microsoft user retrieved via deeplink', [
                    'id' => $microsoftUserData['id'] ?? null,
                    'email' => $microsoftUserData['mail'] ?? null,
                ]);

                if (!MicrosoftAuthHelper::validateUser($microsoftUserData)) {
                    Log::error('User validation failed via deeplink', ['user' => $microsoftUserData]);
                    return response()->view('errors.microsoft-deeplink', [
                        'error' => 'You are not authorized to access this application',
                    ], 403);
                }

                $userInfo = $this->getMicrosoftUserDetailsFromGraph($tokenData['access_token'], $microsoftUserData);
                $user = $this->createOrUpdateUserFromGraph($microsoftUserData, $userInfo);
                $this->storeMicrosoftToken($user->id, $tokenData);

                Log::info('User authenticated via mobile deeplink fallback', ['user_id' => $user->id]);

                Auth::login($user, true);
                return redirect()->intended('/account/dashboard');

            } catch (\GuzzleHttp\Exception\ClientException $e) {
                Log::error('HTTP error during token exchange via deeplink', [
                    'error' => $e->getMessage(),
                    'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response'
                ]);

                if ($e->getResponse()->getStatusCode() === 400) {
                    return response()->view('errors.microsoft-deeplink', [
                        'error' => 'Authentication failed',
                        'message' => 'The authorization code has expired or is invalid. Please try signing in again.',
                    ], 400);
                }

                throw $e;
            }

        } catch (Exception $e) {
            Log::error('Mobile deeplink fallback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->view('errors.microsoft-deeplink', [
                'error' => 'Authentication failed',
                'message' => 'An unexpected error occurred. Please try again or contact support.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}