<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeaveRequest;
use App\Http\Requests\Api\UpdateLeaveRequest;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $query = Leave::with(['user', 'type', 'files', 'approvedBy']);

        // For employees, only show their own leaves
        if (!$user->hasRole('admin') && !$user->hasPermissionTo('manage_leaves')) {
            $query->where('user_id', $user->id);
        } else {
            // Admins can filter by user
            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }
        }

        // Filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('leave_type_id')) {
            $query->where('leave_type_id', $request->leave_type_id);
        }
        if ($request->has('start_date')) {
            $query->whereDate('leave_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->whereDate('leave_date', '<=', $request->end_date);
        }
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('reason', 'like', '%' . $request->search . '%')
                  ->orWhereHas('user', function ($sub) use ($request) {
                      $sub->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        $leaves = $query->orderBy('leave_date', 'desc')->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Leaves retrieved successfully',
            'data' => $leaves->items(),
            'pagination' => [
                'total' => $leaves->total(),
                'per_page' => $leaves->perPage(),
                'current_page' => $leaves->currentPage(),
                'last_page' => $leaves->lastPage(),
                'from' => $leaves->firstItem(),
                'to' => $leaves->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $leave = Leave::create([
            'user_id' => Auth::id(),
            'leave_type_id' => $request->leave_type_id,
            'duration' => $request->duration,
            'leave_date' => $request->leave_date,
            'reason' => $request->reason,
            'half_day_type' => $request->half_day_type ?? null,
            'count' => $request->count ?? 1,
            'paid' => $request->paid ?? true,
            'status' => 'pending',
        ]);

        $leave->load(['user', 'type']);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave request submitted successfully',
            'data' => $leave
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        // Find leave without global scopes to avoid company filtering issues
        $leave = Leave::withoutGlobalScopes()->find($id);

        if (!$leave) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave not found'
            ], 404);
        }

        // Load relationships without global scopes
        $leave->load([
            'user' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'type' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'files',
            'approvedBy' => function ($query) {
                $query->withoutGlobalScopes();
            }
        ]);

        // Check for missing critical data
        if (!$leave->user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave user not found'
            ], 404);
        }

        if (!$leave->type) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave type not found'
            ], 404);
        }

        // Ensure duration is not null
        if (is_null($leave->duration)) {
            $leave->duration = 'full day'; // Default fallback
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Leave retrieved successfully',
            'data' => $leave
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLeaveRequest $request, $id): JsonResponse
    {
        $leave = Leave::withoutGlobalScopes()->find($id);

        if (!$leave) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave not found'
            ], 404);
        }

        // Check if user can update (owner or admin)
        $user = Auth::user();
        if ($leave->user_id !== $user->id && !$user->hasPermissionTo('manage_leaves')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to update this leave'
            ], 403);
        }

        $leave->update($request->validated());

        $leave->load([
            'user' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'type' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'files',
            'approvedBy' => function ($query) {
                $query->withoutGlobalScopes();
            }
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave updated successfully',
            'data' => $leave
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        $leave = Leave::withoutGlobalScopes()->find($id);

        if (!$leave) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave not found'
            ], 404);
        }

        $user = Auth::user();
        if ($leave->user_id !== $user->id && !$user->hasPermissionTo('manage_leaves')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to delete this leave'
            ], 403);
        }

        if ($leave->status === 'approved') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete approved leaves'
            ], 400);
        }

        $leave->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Leave deleted successfully'
        ]);
    }

    /**
     * Approve a leave request.
     */
    public function approve(Request $request, $id): JsonResponse
    {
        $leave = Leave::withoutGlobalScopes()->find($id);

        if (!$leave) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave not found'
            ], 404);
        }

        $user = Auth::user();

        $reportingTo = \App\Models\EmployeeDetails::where('reporting_to', $user->id)->first();
        $approvePermission = $user->permission('approve_or_reject_leaves');

        $canApprove = ($reportingTo && $leave->user_id == $reportingTo->user_id) ||
                      ($approvePermission && $approvePermission != 'none') ||
                      $user->hasPermissionTo('manage_leaves');

        if (!$canApprove) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to approve leaves'
            ], 403);
        }

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only pending leaves can be approved'
            ], 400);
        }

        $leave->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'approve_reason' => $request->approve_reason,
        ]);

        $leave->load([
            'user' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'type' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'approvedBy' => function ($query) {
                $query->withoutGlobalScopes();
            }
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave approved successfully',
            'data' => $leave
        ]);
    }

    /**
     * Reject a leave request.
     */
    public function reject(Request $request, $id): JsonResponse
    {
        $leave = Leave::withoutGlobalScopes()->find($id);

        if (!$leave) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave not found'
            ], 404);
        }

        $user = Auth::user();

        $reportingTo = \App\Models\EmployeeDetails::where('reporting_to', $user->id)->first();
        $approvePermission = $user->permission('approve_or_reject_leaves');

        $canReject = ($reportingTo && $leave->user_id == $reportingTo->user_id) ||
                     ($approvePermission && $approvePermission != 'none') ||
                     $user->hasPermissionTo('manage_leaves');

        if (!$canReject) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to reject leaves'
            ], 403);
        }

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only pending leaves can be rejected'
            ], 400);
        }

        $leave->update([
            'status' => 'rejected',
            'reject_reason' => $request->reject_reason,
        ]);

        $leave->load([
            'user' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'type' => function ($query) {
                $query->withoutGlobalScopes();
            }
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave rejected successfully',
            'data' => $leave
        ]);
    }

    /**
     * Get leave types.
     */
    public function types(): JsonResponse
    {
        $types = LeaveType::all(['id', 'type_name', 'no_of_leaves', 'color', 'paid', 'monthly_limit']);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave types retrieved successfully',
            'data' => $types
        ]);
    }

    /**
     * Get leave balance for user.
     */
    public function balance(Request $request): JsonResponse
    {
        $userId = $request->user_id ?? Auth::id();
        $year = $request->year ?? now()->year;

        $quota = \App\Models\EmployeeLeaveQuota::where('user_id', $userId)
            ->where('year', $year)
            ->first();

        $taken = Leave::byUserCount($userId, $year);

        $balance = $quota ? ($quota->no_of_leaves ?? 0) - $taken : 0;

        return response()->json([
            'status' => 'success',
            'message' => 'Leave balance retrieved successfully',
            'data' => [
                'user_id' => $userId,
                'year' => $year,
                'taken' => $taken,
                'quota' => $quota ? $quota->no_of_leaves : 0,
                'balance' => $balance,
            ]
        ]);
    }
}
