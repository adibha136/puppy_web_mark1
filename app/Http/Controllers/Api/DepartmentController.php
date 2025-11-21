<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DepartmentController extends Controller
{
    /**
     * Get all departments for the current user's company.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Get departments based on user permissions
            if ($user->permission('view_department') === 'all') {
                $departments = Team::with(['teamMembers.user:id,name,email', 'childs:id,team_name,parent_id'])
                    ->where('company_id', $user->company_id)
                    ->orderBy('team_name')
                    ->get();
            } else {
                $departments = Team::with(['teamMembers.user:id,name,email', 'childs:id,team_name,parent_id'])
                    ->where('company_id', $user->company_id)
                    ->where('added_by', $user->id)
                    ->orderBy('team_name')
                    ->get();
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Departments retrieved successfully',
                'data' => $this->formatDepartmentsData($departments)
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get departments error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve departments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific department by ID.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            
            $department = Team::with([
                'teamMembers.user:id,name,email,employee_id',
                'childs:id,team_name,parent_id',
                'addedBy:id,name',
                'lastUpdatedBy:id,name'
            ])->where('id', $id)
            ->where('company_id', $user->company_id)
            ->first();

            if (!$department) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Department not found'
                ], 404);
            }

            // Check if user has permission to view this department
            if ($user->permission('view_department') !== 'all' && $department->added_by !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this department'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Department retrieved successfully',
                'data' => $this->formatDepartmentData($department)
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get department error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve department: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get department members.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function members($id)
    {
        try {
            $user = Auth::user();
            
            $department = Team::with(['teamMembers.user:id,name,email,employee_id,designation_id'])
                ->where('id', $id)
                ->where('company_id', $user->company_id)
                ->first();

            if (!$department) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Department not found'
                ], 404);
            }

            // Check if user has permission to view this department
            if ($user->permission('view_department') !== 'all' && $department->added_by !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this department'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Department members retrieved successfully',
                'data' => $department->teamMembers->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'user_id' => $member->user_id,
                        'employee_id' => $member->user->employee_id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                        'designation_id' => $member->user->designation_id,
                        'joined_at' => $member->created_at,
                    ];
                })
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get department members error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve department members: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format departments data for response.
     *
     * @param \Illuminate\Database\Eloquent\Collection $departments
     * @return array
     */
    private function formatDepartmentsData($departments)
    {
        return $departments->map(function ($department) {
            return [
                'id' => $department->id,
                'name' => $department->team_name,
                'parent_id' => $department->parent_id,
                'members_count' => $department->team_members_count,
                'childs_count' => $department->childs_count,
                'created_at' => $department->created_at,
                'updated_at' => $department->updated_at,
                'members' => $department->teamMembers->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'user_id' => $member->user_id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                    ];
                })->values(),
                'sub_departments' => $department->childs->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->team_name,
                        'parent_id' => $child->parent_id,
                    ];
                })->values(),
            ];
        })->values();
    }

    /**
     * Format department data for response.
     *
     * @param \App\Models\Team $department
     * @return array
     */
    private function formatDepartmentData($department)
    {
        return [
            'id' => $department->id,
            'name' => $department->team_name,
            'parent_id' => $department->parent_id,
            'members_count' => $department->team_members_count,
            'childs_count' => $department->childs_count,
            'added_by' => $department->addedBy ? [
                'id' => $department->addedBy->id,
                'name' => $department->addedBy->name,
            ] : null,
            'last_updated_by' => $department->lastUpdatedBy ? [
                'id' => $department->lastUpdatedBy->id,
                'name' => $department->lastUpdatedBy->name,
            ] : null,
            'created_at' => $department->created_at,
            'updated_at' => $department->updated_at,
            'members' => $department->teamMembers->map(function ($member) {
                return [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'employee_id' => $member->user->employee_id,
                    'name' => $member->user->name,
                    'email' => $member->user->email,
                    'designation_id' => $member->user->designation_id,
                    'joined_at' => $member->created_at,
                ];
            })->values(),
            'sub_departments' => $department->childs->map(function ($child) {
                return [
                    'id' => $child->id,
                    'name' => $child->team_name,
                    'parent_id' => $child->parent_id,
                    'members_count' => $child->team_members_count,
                ];
            })->values(),
        ];
    }
}
