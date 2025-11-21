<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UserRequest;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = User::with(['roles', 'designation']);

            // Filter by role
            if ($request->has('role') && $request->role !== '') {
                $query->whereHas('roles', function($q) use ($request) {
                    $q->where('name', $request->role);
                });
            }

            // Filter by designation
            if ($request->has('designation') && $designation !== '') {
                $query->where('designation', 'like', "%{$request->designation}%");
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            $users = $query->orderBy('name')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'status' => 'success',
                'message' => 'Users retrieved successfully',
                'data' => $users->getCollection()->map(function ($user) {
                    return $this->formatUserData($user);
                }),
                'pagination' => [
                    'total' => $users->total(),
                    'per_page' => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'from' => $users->firstItem(),
                    'to' => $users->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get users error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve users: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created user.
     *
     * @param  \App\Http\Requests\Api\UserRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(UserRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $data = $request->except('password', 'roles');
            $data['password'] = Hash::make($request->password);
            $data['company_id'] = Auth::user()->company_id;

            $user = User::create($data);

            // Assign roles if provided
            if ($request->has('roles') && is_array($request->roles)) {
                $user->roles()->attach($request->roles);
            }

            DB::commit();

            // Load relationships for response
            $user->load(['roles', 'designation']);

            return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'data' => $this->formatUserData($user)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create user error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = User::with([
                'roles',
                'designation',
                'permissions',
                'projects' => function($query) {
                    $query->select('id', 'project_name', 'project_short_code');
                },
                'tasks' => function($query) {
                    $query->select('id', 'heading', 'status', 'priority');
                }
            ])->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'User retrieved successfully',
                'data' => $this->formatUserData($user, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get user error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified user.
     *
     * @param  \App\Http\Requests\Api\UserRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UserRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $user = User::findOrFail($id);
            $data = $request->except('password', 'roles');

            // Update password if provided
            if ($request->has('password') && $request->password !== '') {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            // Update roles if provided
            if ($request->has('roles')) {
                $user->roles()->sync($request->roles);
            }

            DB::commit();

            // Load relationships for response
            $user->load(['roles', 'designation']);

            return response()->json([
                'status' => 'success',
                'message' => 'User updated successfully',
                'data' => $this->formatUserData($user)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update user error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified user.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);

            // Prevent deleting the current user
            if ($user->id === Auth::id()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You cannot delete your own account'
                ], 422);
            }

            $user->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'User deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete user error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user roles.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function roles()
    {
        try {
            $roles = Role::select('id', 'name', 'display_name', 'description')
                ->orderBy('display_name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'User roles retrieved successfully',
                'data' => $roles
            ]);

        } catch (\Exception $e) {
            Log::error('Get user roles error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve user roles: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user permissions.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function permissions()
    {
        try {
            $permissions = Permission::select('id', 'name', 'display_name', 'description')
                ->orderBy('display_name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'User permissions retrieved successfully',
                'data' => $permissions
            ]);

        } catch (\Exception $e) {
            Log::error('Get user permissions error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve user permissions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user designations.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function designations()
    {
        try {
            $designations = \App\Models\Designation::select('id', 'name as designation_name')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'User designations retrieved successfully',
                'data' => $designations
            ]);

        } catch (\Exception $e) {
            Log::error('Get user designations error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve user designations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format user data for response.
     *
     * @param \App\Models\User $user
     * @param bool $detailed
     * @return array
     */
    private function formatUserData($user, $detailed = false)
    {
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'image' => $user->image,
            'image_url' => $user->image_url,
            'phone' => $user->phone,
            'status' => $user->status,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];

        if ($detailed) {
            $data['designation'] = $user->designation ? [
                'id' => $user->designation->id,
                'designation_name' => $user->designation->name,
            ] : null;
            
            $data['roles'] = $user->roles->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'display_name' => $role->display_name,
                    'description' => $role->description,
                ];
            });
            
            $data['permissions'] = $user->permissions->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'display_name' => $permission->display_name,
                    'description' => $permission->description,
                ];
            });
            
            $data['project_count'] = $user->projects()->count();
            $data['task_count'] = $user->tasks()->count();
        } else {
            $data['designation'] = $user->designation ? $user->designation->name : null;
            $data['role_count'] = $user->roles()->count();
            $data['permission_count'] = $user->permissions()->count();
        }

        return $data;
    }
}
