<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Helpers\MicrosoftAuthHelper;
use App\Models\Company;
use App\Models\EmployeeDetails;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\SocialAuthSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class MicrosoftAuthController extends Controller
{
    public function redirectToMicrosoft()
    {
        try {
            if (!MicrosoftAuthHelper::isEnabled()) {
                return redirect()->route('login')->with('error', 'Microsoft login is not enabled.');
            }

            $config = MicrosoftAuthHelper::getConfig();
            if (!$config) {
                return redirect()->route('login')->with('error', 'Microsoft login configuration is invalid.');
            }

            // Configure Microsoft provider dynamically
            config(['services.microsoft' => $config]);

            $scopes = MicrosoftAuthHelper::getScopes();
            $authParams = MicrosoftAuthHelper::getAuthParams();

            $socialite = Socialite::driver('microsoft')->scopes($scopes);
            
            // Add additional parameters for single-tenant
            if (!empty($authParams)) {
                $socialite->with($authParams);
            }

            // Use stateless to avoid session state issues
            return $socialite->stateless()->redirect();

        } catch (Exception $e) {
            return redirect()->route('login')->with('error', 'Microsoft authentication failed: ' . $e->getMessage());
        }
    }

    public function handleMicrosoftCallback(Request $request)
    {
        try {
            // Log the incoming request for debugging
            \Log::info('Microsoft callback received', [
                'url' => $request->fullUrl(),
                'params' => $request->all(),
                'headers' => $request->headers->all()
            ]);

            if (!MicrosoftAuthHelper::isEnabled()) {
                \Log::error('Microsoft login is not enabled');
                return redirect()->route('login')->with('error', 'Microsoft login is not enabled.');
            }

            $config = MicrosoftAuthHelper::getConfig();
            if (!$config) {
                \Log::error('Microsoft login configuration is invalid', ['config' => $config]);
                return redirect()->route('login')->with('error', 'Microsoft login configuration is invalid.');
            }

            \Log::info('Microsoft config loaded', ['config' => array_merge($config, ['client_secret' => '***'])]);

            // Configure Microsoft provider dynamically
            config(['services.microsoft' => $config]);

            \Log::info('Attempting to get Microsoft user with Socialite');
            
            try {
                // Try with stateless first to bypass state validation issues
                $microsoftUser = Socialite::driver('microsoft')->stateless()->user();
            } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
                \Log::error('Invalid state exception', ['error' => $e->getMessage()]);
                // Try stateless as fallback
                try {
                    \Log::info('Retrying with stateless mode');
                    $microsoftUser = Socialite::driver('microsoft')->stateless()->user();
                } catch (\Exception $statelessException) {
                    \Log::error('Stateless retry failed', ['error' => $statelessException->getMessage()]);
                    return redirect()->route('login')->with('error', 'Authentication session expired. Please try again.');
                }
            } catch (\GuzzleHttp\Exception\ClientException $e) {
                \Log::error('HTTP Client exception', [
                    'error' => $e->getMessage(),
                    'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response'
                ]);
                return redirect()->route('login')->with('error', 'Microsoft authentication failed. Please try again.');
            } catch (\Exception $e) {
                \Log::error('General exception during user retrieval', [
                    'error' => $e->getMessage(),
                    'class' => get_class($e)
                ]);
                throw $e;
            }
            
            \Log::info('Microsoft user retrieved', [
                'id' => $microsoftUser->getId(),
                'email' => $microsoftUser->getEmail(),
                'name' => $microsoftUser->getName()
            ]);
            
            // Validate user for organization (single-tenant validation)
            if (!MicrosoftAuthHelper::validateUser($microsoftUser->getRaw())) {
                \Log::error('User validation failed', ['user' => $microsoftUser->getRaw()]);
                return redirect()->route('login')->with('error', 'You are not authorized to access this application.');
            }
            
            // Get additional user info from Microsoft Graph API
            $userInfo = $this->getMicrosoftUserDetails($microsoftUser->token);
            
            \Log::info('Creating/updating user');
            return $this->createOrUpdateUser($microsoftUser, $userInfo);

        } catch (Exception $e) {
            \Log::error('Microsoft authentication failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->route('login')->with('error', 'Microsoft authentication failed: ' . $e->getMessage());
        }
    }

    private function getMicrosoftUserDetails($accessToken)
    {
        try {
            // Check if Guzzle is available
            if (!class_exists('\GuzzleHttp\Client')) {
                return [];
            }
            
            $client = new \GuzzleHttp\Client();
            
            // Get user profile
            $response = $client->get('https://graph.microsoft.com/v1.0/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Accept' => 'application/json',
                ],
            ]);
            
            $userProfile = json_decode($response->getBody(), true);
            
            // Get user's manager (reporting to)
            $managerResponse = null;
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
                // Manager not found or no permission
                $userProfile['manager'] = null;
            }
            
            // Get user's photo
            try {
                $photoResponse = $client->get('https://graph.microsoft.com/v1.0/me/photo/$value', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                    ],
                ]);
                $userProfile['photo'] = base64_encode($photoResponse->getBody());
            } catch (Exception $e) {
                // Photo not found
                $userProfile['photo'] = null;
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
            // Check if user exists by email
            $user = User::where('email', $microsoftUser->getEmail())->first();
            
            if ($user) {
                // Update existing user
                $user = $this->updateExistingUser($user, $microsoftUser, $userInfo);
            } else {
                // Create new user
                $user = $this->createNewUser($microsoftUser, $userInfo);
            }
            
            // Save Microsoft tokens to company
            if ($user->company) {
                $this->saveMicrosoftTokens($user->company, $microsoftUser);
            } else {
                \Log::error('User has no company assigned', ['user_id' => $user->id, 'email' => $user->email]);
            }
            
            // Login the user
            Auth::login($user, true);
            
            DB::commit();
            
            return redirect()->intended('/dashboard');
            
        } catch (Exception $e) {
            DB::rollback();
            return redirect()->route('login')->with('error', 'Failed to create/update user: ' . $e->getMessage());
        }
    }
    
    private function saveMicrosoftTokens($company, $microsoftUser)
    {
        try {
            $tokenData = $microsoftUser->token;
            $refreshToken = null;
            $expiresIn = 3600;
            
            $objectVars = get_object_vars($microsoftUser) ?: [];
            
            \Log::info('Microsoft user object details', [
                'has_refreshToken_property' => property_exists($microsoftUser, 'refreshToken'),
                'has_expiresIn_property' => property_exists($microsoftUser, 'expiresIn'),
                'microsoftUser_vars' => array_keys($objectVars),
                'token_data_length' => strlen($tokenData ?? '')
            ]);
            
            if (property_exists($microsoftUser, 'refreshToken')) {
                $refreshToken = $microsoftUser->refreshToken;
                \Log::info('Found refreshToken as property', ['length' => strlen($refreshToken ?? '')]);
            }
            
            if (property_exists($microsoftUser, 'expiresIn')) {
                $expiresIn = $microsoftUser->expiresIn;
            }
            
            if (method_exists($microsoftUser, 'getRaw')) {
                $raw = $microsoftUser->getRaw();
                \Log::info('Raw Microsoft response keys', ['keys' => array_keys($raw ?? [])]);
                
                if (isset($raw['refresh_token'])) {
                    $refreshToken = $raw['refresh_token'];
                    \Log::info('Found refresh_token in raw data', ['length' => strlen($refreshToken)]);
                }
                if (isset($raw['expires_in'])) {
                    $expiresIn = $raw['expires_in'];
                }
            }
            
            $company->update([
                'outlook_access_token' => $tokenData,
                'outlook_refresh_token' => $refreshToken,
                'outlook_token_expires_at' => now()->addSeconds($expiresIn)
            ]);
            
            \Log::info('Microsoft tokens saved for company', [
                'company_id' => $company->id,
                'has_refresh_token' => !empty($refreshToken),
                'access_token_length' => strlen($tokenData ?? ''),
                'expires_at' => $company->outlook_token_expires_at
            ]);
        } catch (Exception $e) {
            \Log::error('Failed to save Microsoft tokens', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'company_id' => $company->id
            ]);
        }
    }

    private function updateExistingUser($user, $microsoftUser, $userInfo)
    {
        // Update user basic info
        $user->update([
            'name' => $microsoftUser->getName() ?: $user->name,
            'last_login' => Carbon::now(),
        ]);

        // Update employee details if exists
        if ($user->employeeDetail) {
            $this->updateEmployeeDetails($user->employeeDetail, $microsoftUser, $userInfo);
        }

        // Save profile picture if available
        if (!empty($userInfo['photo'])) {
            $this->saveUserPhoto($user, $userInfo['photo']);
        }

        return $user;
    }

    private function createNewUser($microsoftUser, $userInfo)
    {
        // Get default company (first company or create one)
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
            'password' => Hash::make(Str::random(16)), // Random password since they'll login via Microsoft
            'email_verified_at' => Carbon::now(),
            'company_id' => $company->id,
            'status' => 'active',
            'login' => 'enable',
            'last_login' => Carbon::now(),
            'admin_approval' => 1, // Auto-approve Microsoft users
        ]);

        // Create employee details
        $this->createEmployeeDetails($user, $microsoftUser, $userInfo);

        // Assign default role (employee)
        $this->assignDefaultRole($user);

        // Save profile picture if available
        if (!empty($userInfo['photo'])) {
            $this->saveUserPhoto($user, $userInfo['photo']);
        }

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
                // Find or create designation
                $designation = \App\Models\Designation::firstOrCreate(
                    ['name' => $userInfo['jobTitle']],
                    ['name' => $userInfo['jobTitle'], 'company_id' => $user->company_id]
                );
                $employeeData['designation_id'] = $designation->id;
            }

            if (isset($userInfo['department'])) {
                // Find or create department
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
                // Find manager by email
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

    private function assignDefaultRole($user)
    {
        // Assign employee role by default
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

    private function saveUserPhoto($user, $photoBase64)
    {
        try {
            $photoData = base64_decode($photoBase64);
            $fileName = 'microsoft_' . $user->id . '_' . time() . '.jpg';
            $filePath = public_path('user-uploads/avatar/' . $fileName);
            
            // Create directory if it doesn't exist
            if (!file_exists(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            
            file_put_contents($filePath, $photoData);
            
            $user->update(['image' => $fileName]);
            
        } catch (Exception $e) {
            // Photo save failed, continue without photo
        }
    }
}