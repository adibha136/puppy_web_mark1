<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDetails;
use App\Models\User;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MemberController extends Controller
{
    /**
     * Get all members for the current user's company.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Build query based on user permissions
            $query = EmployeeDetails::with([
                'user:id,name,email,image,created_at',
                'designation:id,name',
                'department:id,team_name',
                'reportingTo:id,name,email,image',
                'company:id,company_name'
            ])->where('company_id', $user->company_id);

            // Apply permission-based filtering
            if ($user->permission('view_employees') !== 'all') {
                $query->where('added_by', $user->id);
            }

            // Apply search filter if provided
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                                  ->orWhere('email', 'like', "%{$search}%");
                    })->orWhere('employee_id', 'like', "%{$search}%");
                });
            }

            // Apply department filter if provided
            if ($request->has('department_id')) {
                $query->where('department_id', $request->department_id);
            }

            // Apply designation filter if provided
            if ($request->has('designation_id')) {
                $query->where('designation_id', $request->designation_id);
            }

            // Apply status filter if provided
            if ($request->has('status')) {
                if ($request->status === 'active') {
                    $query->whereNull('last_date');
                } elseif ($request->status === 'inactive') {
                    $query->whereNotNull('last_date');
                }
            }

            $members = $query->orderBy('joining_date', 'desc')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Members retrieved successfully',
                'data' => $this->formatMembersData($members)
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get members error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve members: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific member by ID.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            
            $member = EmployeeDetails::with([
                'user:id,name,email,employee_id,image,created_at',
                'designation:id,name',
                'department:id,team_name',
                'reportingTo:id,name,email,image',
                'company:id,company_name',
                'addedBy:id,name,image',
                'lastUpdatedBy:id,name,image'
            ])->where('id', $id)
            ->where('company_id', $user->company_id)
            ->first();

            if (!$member) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Member not found'
                ], 404);
            }

            // Check if user has permission to view this member
            if ($user->permission('view_employees') !== 'all' && $member->added_by !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this member'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Member retrieved successfully',
                'data' => $this->formatMemberData($member)
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get member error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve member: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get members by department.
     *
     * @param int $departmentId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function byDepartment($departmentId, Request $request)
    {
        try {
            $user = Auth::user();
            
            // Check if department exists and user has access
            $department = Team::where('id', $departmentId)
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

            $query = EmployeeDetails::with([
                'user:id,name,email,employee_id,image',
                'designation:id,name'
            ])->where('department_id', $departmentId)
            ->where('company_id', $user->company_id);

            // Apply permission-based filtering
            if ($user->permission('view_employees') !== 'all') {
                $query->where('added_by', $user->id);
            }

            $members = $query->orderBy('joining_date', 'desc')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Department members retrieved successfully',
                'data' => $this->formatMembersData($members)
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
     * Get all departments for member filtering.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departments()
    {
        try {
            $user = Auth::user();
            
            // Get departments based on user permissions
            if ($user->permission('view_department') === 'all') {
                $departments = Team::where('company_id', $user->company_id)
                    ->orderBy('team_name')
                    ->get();
            } else {
                $departments = Team::where('company_id', $user->company_id)
                    ->where('added_by', $user->id)
                    ->orderBy('team_name')
                    ->get();
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Departments retrieved successfully',
                'data' => $departments->map(function ($dept) {
                    return [
                        'id' => $dept->id,
                        'name' => $dept->team_name,
                        'members_count' => $dept->team_members_count,
                    ];
                })
            ], 200);

        } catch (\Exception $e) {
            Log::error('Get departments for members error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve departments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format members data for response.
     *
     * @param \Illuminate\Database\Eloquent\Collection $members
     * @return array
     */
    private function formatMembersData($members)
    {
        return $members->map(function ($member) {
            return [
                'id' => $member->id,
                'user_id' => $member->user_id,
                'employee_id' => $member->user->employee_id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'image' => $member->user->image,
                'image_url' => $member->user->image_url,
                'designation' => $member->designation ? [
                    'id' => $member->designation->id,
                    'name' => $member->designation->name,
                ] : null,
                'department' => $member->department ? [
                    'id' => $member->department->id,
                    'name' => $member->department->team_name,
                ] : null,
                'reporting_to' => $member->reportingTo ? [
                    'id' => $member->reportingTo->id,
                    'name' => $member->reportingTo->name,
                    'email' => $member->reportingTo->email,
                    'image' => $member->reportingTo->image,
                    'image_url' => $member->reportingTo->image_url,
                ] : null,
                'joining_date' => $member->joining_date,
                'last_date' => $member->last_date,
                'status' => $member->last_date ? 'inactive' : 'active',
                'created_at' => $member->created_at,
                'updated_at' => $member->updated_at,
            ];
        })->values();
    }

    /**
     * Format member data for response.
     *
     * @param \App\Models\EmployeeDetails $member
     * @return array
     */
    private function formatMemberData($member)
    {
        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'employee_id' => $member->user->employee_id,
            'name' => $member->user->name,
            'email' => $member->user->email,
            'image' => $member->user->image,
            'image_url' => $member->user->image_url,
            'address' => $member->address,
            'hourly_rate' => $member->hourly_rate,
            'slack_username' => $member->slack_username,
            'joining_date' => $member->joining_date,
            'last_date' => $member->last_date,
            'date_of_birth' => $member->date_of_birth,
            'about_me' => $member->about_me,
            'employment_type' => $member->employment_type,
            'marital_status' => $member->marital_status,
            'contract_end_date' => $member->contract_end_date,
            'probation_end_date' => $member->probation_end_date,
            'notice_period_start_date' => $member->notice_period_start_date,
            'notice_period_end_date' => $member->notice_period_end_date,
            'status' => $member->last_date ? 'inactive' : 'active',
            'designation' => $member->designation ? [
                'id' => $member->designation->id,
                'name' => $member->designation->name,
            ] : null,
            'department' => $member->department ? [
                'id' => $member->department->id,
                'name' => $member->department->team_name,
            ] : null,
            'reporting_to' => $member->reportingTo ? [
                'id' => $member->reportingTo->id,
                'name' => $member->reportingTo->name,
                'email' => $member->reportingTo->email,
                'image' => $member->reportingTo->image,
                'image_url' => $member->reportingTo->image_url,
            ] : null,
            'added_by' => $member->addedBy ? [
                'id' => $member->addedBy->id,
                'name' => $member->addedBy->name,
                'image' => $member->addedBy->image,
                'image_url' => $member->addedBy->image_url,
            ] : null,
            'last_updated_by' => $member->lastUpdatedBy ? [
                'id' => $member->lastUpdatedBy->id,
                'name' => $member->lastUpdatedBy->name,
                'image' => $member->lastUpdatedBy->image,
                'image_url' => $member->lastUpdatedBy->image_url,
            ] : null,
            'created_at' => $member->created_at,
            'updated_at' => $member->updated_at,
        ];
    }
}
