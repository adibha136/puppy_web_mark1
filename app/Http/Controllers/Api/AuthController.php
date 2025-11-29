<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\RoleUser;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Carbon\Carbon;

class AuthController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'microsoftLogin', 'register', 'forgotPassword']]);
    }

    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        // Accept username or email
        if ($request->has('username') && !$request->has('email')) {
            $request->merge(['email' => $request->username]);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|string',
            'password' => 'required|string|min:6',
            'fcm_token' => 'nullable|string',
            'device_type' => 'nullable|string|in:web,mobile,ios,android',
        ]);

        $this->enforceMobileDeviceTokenRequirement($validator, $request);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Check if user exists and is active
        $user = User::where(function($query) use ($request) {
                $query->where('email', $request->email)
                      ->orWhereHas('employeeDetail', function($q) use ($request) {
                          $q->where('employee_id', $request->email);
                      });
            })
            ->where('status', 'active')
            ->where('login', 'enable')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials or account is inactive.',
            ], 401);
        }

        // Verify password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        // Check if user requires two-factor authentication
        if ($user->two_factor_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Two-factor authentication required.',
                'requires_2fa' => true,
                'user_id' => $user->id,
            ], 200);
        }

        // Log user login with name, email, and roles
        $roles = $user->roles->pluck('name')->implode(', ');
        \Log::info("User Login - Name: {$user->name}, Email: {$user->email}, Roles: {$roles}");

        $this->storeDeviceToken($user, $request->fcm_token ?? null, $request->device_type ?? null);

        return $this->createToken($user);
    }

    /**
     * Handle forgot password request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'If your email address exists in our database, you will receive a password reset link shortly.',
                ], 200);
            }

            // Check if user is active
            if ($user->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account is inactive. Please contact support.',
                ], 400);
            }

            // Send password reset notification
            $user->sendPasswordResetNotification(
                \Illuminate\Support\Facades\Password::createToken($user)
            );

            return response()->json([
                'success' => true,
                'message' => 'If your email address exists in our database, you will receive a password reset link shortly.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your request. Please try again.',
            ], 500);
        }
    }

    /**
     * Handle Microsoft OAuth login
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function microsoftLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'access_token' => 'required|string',
            'fcm_token' => 'nullable|string',
            'device_type' => 'nullable|string|in:web,mobile,ios,android',
        ]);

        $this->enforceMobileDeviceTokenRequirement($validator, $request);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->get('https://graph.microsoft.com/v1.0/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $request->access_token,
                    'Accept' => 'application/json',
                ],
            ]);

            $microsoftUser = json_decode($response->getBody(), true);

            // Fetch user's profile photo
            $photo = null;
            try {
                $photoResponse = $client->get('https://graph.microsoft.com/v1.0/me/photo/$value', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $request->access_token,
                    ],
                ]);
                $photo = base64_encode($photoResponse->getBody());
            } catch (\Exception $e) {
                // Photo not available, continue without it
            }

            // Find or create user
            $user = User::where('email', $microsoftUser['mail'])->first();

            if (!$user) {
                // Create new user if not exists
                $user = $this->createMicrosoftUser($microsoftUser);
            } else {
                // Update existing user
                $user->update([
                    'name' => $microsoftUser['displayName'],
                    'last_login' => Carbon::now(),
                ]);
            }

            // Save profile photo if available
            if ($photo) {
                $this->saveMicrosoftUserPhoto($user, $photo);
            }

            $this->storeDeviceToken($user, $request->fcm_token ?? null, $request->device_type ?? null);

            return $this->createToken($user);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Microsoft authentication failed: ' . $e->getMessage(),
            ], 401);
        }
    }

    /**
     * Handle two-factor authentication
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function twoFactorLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'code' => 'required|string|size:6',
            'fcm_token' => 'nullable|string',
            'device_type' => 'nullable|string|in:web,mobile,ios,android',
        ]);

        $this->enforceMobileDeviceTokenRequirement($validator, $request);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $user = User::findOrFail($request->user_id);

        if (!$user->two_factor_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Two-factor authentication is not enabled for this user.',
            ], 400);
        }

        // Verify the code
        if ($request->code === $user->two_factor_code) {
            // Reset codes
            $user->resetTwoFactorCode();

            $this->storeDeviceToken($user, $request->fcm_token ?? null, $request->device_type ?? null);

            return $this->createToken($user);
        }

        // Reset codes on failure
        $user->resetTwoFactorCode();

        return response()->json([
            'success' => false,
            'message' => 'Invalid two-factor authentication code.',
        ], 400);
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        $user = auth()->user();
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'image' => $user->image_url,
                'roles' => $user->roles->pluck('name'),
                'permissions' => $user->roles->pluck('permissions')->flatten()->pluck('name')->unique(),
                'company_id' => $user->company_id,
                'last_login' => $user->last_login,
                'two_factor_enabled' => $user->two_factor_enabled,
            ],
        ]);
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth()->user()->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->createToken(auth()->user());
    }

    /**
     * Get user roles and permissions
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function rolesAndPermissions()
    {
        $user = auth()->user();
        
        return response()->json([
            'success' => true,
            'data' => [
                'roles' => $user->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'display_name' => $role->display_name,
                        'description' => $role->description,
                        'permissions' => $role->permissions->map(function ($permission) {
                            return [
                                'id' => $permission->permission_id,
                                'name' => $permission->permission->name,
                                'display_name' => $permission->permission->display_name,
                                'type' => $permission->permissionType->name ?? 'none',
                            ];
                        }),
                    ];
                }),
                'direct_permissions' => $user->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'display_name' => $permission->display_name,
                        'type' => $permission->pivot->permission_type_id,
                    ];
                }),
            ],
        ]);
    }

    private function enforceMobileDeviceTokenRequirement(ValidationValidator $validator, Request $request): void
    {
        $validator->after(function (ValidationValidator $validator) use ($request) {
            if ($this->requiresFcmToken($request->input('device_type')) && !$request->filled('fcm_token')) {
                $validator->errors()->add('fcm_token', 'The fcm token field is required when device_type is mobile, ios, or android.');
            }
        });
    }

    private function requiresFcmToken(?string $deviceType): bool
    {
        return in_array($deviceType, ['mobile', 'ios', 'android'], true);
    }

    private function storeDeviceToken(User $user, ?string $token = null, ?string $deviceType = null): void
    {
        if (!$token) {
            return;
        }

        DeviceToken::updateOrCreate(
            [
                'user_id' => $user->id,
                'fcm_token' => $token,
            ],
            [
                'device_type' => $deviceType ?? 'web',
                'is_active' => true,
            ]
        );
    }

    /**
     * Get user menu based on permissions
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function menu()
    {
        $user = auth()->user();
        $menu = $this->generateUserMenu($user);
        
        return response()->json([
            'success' => true,
            'data' => $menu,
        ]);
    }

    /**
     * Create a new user for Microsoft OAuth
     *
     * @param array $microsoftUser
     * @return User
     */
    private function createMicrosoftUser($microsoftUser)
    {
        // Get default company
        $company = \App\Models\Company::first();
        if (!$company) {
            $company = \App\Models\Company::create([
                'company_name' => 'Default Company',
                'company_email' => $microsoftUser['mail'],
                'status' => 'active',
            ]);
        }

        // Create user
        $user = User::create([
            'name' => $microsoftUser['displayName'],
            'email' => $microsoftUser['mail'],
            'password' => Hash::make(Str::random(16)),
            'email_verified_at' => Carbon::now(),
            'company_id' => $company->id,
            'status' => 'active',
            'login' => 'enable',
            'last_login' => Carbon::now(),
            'admin_approval' => 1,
        ]);

        // Assign default role
        $employeeRole = Role::where('name', 'employee')->first();
        if ($employeeRole) {
            RoleUser::create([
                'user_id' => $user->id,
                'role_id' => $employeeRole->id,
            ]);
        }

        return $user;
    }

    /**
     * Create token for user
     *
     * @param User $user
     * @return \Illuminate\Http\JsonResponse
     */
    private function createToken($user)
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => config('sanctum.expiration') * 60,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'image' => $user->image_url,
                    'roles' => $user->roles->pluck('name'),
                    'permissions' => $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique(),
                    'company_id' => $user->company_id,
                    'last_login' => $user->last_login,
                    'two_factor_enabled' => $user->two_factor_enabled,
                ],
            ],
        ]);
    }

    /**
     * Generate user menu based on permissions
     *
     * @param User $user
     * @return array
     */
    private function generateUserMenu($user)
    {
        $menu = [];
        
        // Define menu structure based on permissions
        $menuItems = [
            [
                'name' => 'Dashboard',
                'icon' => 'ti-dashboard',
                'route' => 'dashboard',
                'permission' => 'view_dashboard',
            ],
            [
                'name' => 'Projects',
                'icon' => 'ti-folder',
                'route' => 'projects',
                'permission' => 'view_projects',
                'children' => [
                    ['name' => 'All Projects', 'route' => 'projects.index', 'permission' => 'view_projects'],
                    ['name' => 'Create Project', 'route' => 'projects.create', 'permission' => 'create_project'],
                ],
            ],
            [
                'name' => 'Tasks',
                'icon' => 'ti-check-box',
                'route' => 'tasks',
                'permission' => 'view_tasks',
                'children' => [
                    ['name' => 'All Tasks', 'route' => 'tasks.index', 'permission' => 'view_tasks'],
                    ['name' => 'Create Task', 'route' => 'tasks.create', 'permission' => 'create_task'],
                ],
            ],
            [
                'name' => 'Clients',
                'icon' => 'ti-user',
                'route' => 'clients',
                'permission' => 'view_clients',
                'children' => [
                    ['name' => 'All Clients', 'route' => 'clients.index', 'permission' => 'view_clients'],
                    ['name' => 'Create Client', 'route' => 'clients.create', 'permission' => 'create_client'],
                ],
            ],
            [
                'name' => 'Reports',
                'icon' => 'ti-bar-chart',
                'route' => 'reports',
                'permission' => 'view_reports',
                'children' => [
                    ['name' => 'Task Reports', 'route' => 'task-report', 'permission' => 'view_task_reports'],
                    ['name' => 'Finance Reports', 'route' => 'finance-report', 'permission' => 'view_finance_reports'],
                ],
            ],
            [
                'name' => 'Settings',
                'icon' => 'ti-settings',
                'route' => 'settings',
                'permission' => 'view_settings',
            ],
        ];

        // Filter menu items based on user permissions
        foreach ($menuItems as $item) {
            if ($user->can($item['permission'])) {
                $menuItem = [
                    'name' => $item['name'],
                    'icon' => $item['icon'],
                    'route' => $item['route'],
                ];

                if (isset($item['children'])) {
                    $children = [];
                    foreach ($item['children'] as $child) {
                        if ($user->can($child['permission'])) {
                            $children[] = [
                                'name' => $child['name'],
                                'route' => $child['route'],
                            ];
                        }
                    }
                    if (!empty($children)) {
                        $menuItem['children'] = $children;
                    }
                }

                $menu[] = $menuItem;
            }
        }

        return $menu;
    }

    private function saveMicrosoftUserPhoto($user, $photoBase64)
    {
        try {
            $photoData = base64_decode($photoBase64);
            $fileName = 'microsoft_' . $user->id . '_' . time() . '.jpg';
            $filePath = public_path('user-uploads/avatar/' . $fileName);
            
            if (!file_exists(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            
            file_put_contents($filePath, $photoData);
            $user->update(['image' => $fileName]);
        } catch (\Exception $e) {
            // Photo save failed, continue without it
        }
    }
}
