<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics based on user role.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $user = Auth::user();
        $data = [];

        if ($user->hasRole('admin')) {
            $data = $this->getAdminStats();
        } elseif ($user->hasRole('client')) {
            $data = $this->getClientStats($user);
        } else {
            $data = $this->getEmployeeStats($user);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Dashboard data retrieved successfully',
            'data' => $data
        ]);
    }

    /**
     * Get statistics for Admin.
     */
    private function getAdminStats()
    {
        $totalProjects = Project::count();
        $totalClients = User::whereHas('roles', function($q) {
            $q->where('name', 'client');
        })->count();
        $totalEmployees = User::whereHas('roles', function($q) {
            $q->where('name', 'employee');
        })->count();
        $pendingTasks = Task::where('status', '!=', 'completed')->count();
        
        // Recent Projects
        $recentProjects = Project::latest()->take(5)->get()->map(function($p) {
            return [
                'id' => $p->id,
                'name' => $p->project_name,
                'status' => $p->status,
                'completion' => $p->completion_percent
            ];
        });

        // Attendance Overview (Today)
        $todayAttendance = Attendance::whereDate('clock_in_time', Carbon::today())->count();

        return [
            'role' => 'admin',
            'counts' => [
                'projects' => $totalProjects,
                'clients' => $totalClients,
                'employees' => $totalEmployees,
                'pending_tasks' => $pendingTasks,
                'today_attendance' => $todayAttendance
            ],
            'recent_projects' => $recentProjects
        ];
    }

    /**
     * Get statistics for Client.
     */
    private function getClientStats($user)
    {
        $projects = Project::where('client_id', $user->id)->get();
        $projectIds = $projects->pluck('id');
        
        $totalProjects = $projects->count();
        $activeProjects = $projects->where('status', '!=', 'finished')->where('status', '!=', 'canceled')->count();
        
        $totalTasks = Task::whereIn('project_id', $projectIds)->count();
        $pendingTasks = Task::whereIn('project_id', $projectIds)->where('status', '!=', 'completed')->count();

        return [
            'role' => 'client',
            'counts' => [
                'total_projects' => $totalProjects,
                'active_projects' => $activeProjects,
                'total_tasks' => $totalTasks,
                'pending_tasks' => $pendingTasks
            ],
            'projects' => $projects->map(function($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->project_name,
                    'status' => $p->status,
                    'completion' => $p->completion_percent
                ];
            })
        ];
    }

    /**
     * Get statistics for Employee.
     */
    private function getEmployeeStats($user)
    {
        $assignedTasks = Task::whereHas('users', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();
        
        $pendingTasks = Task::whereHas('users', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->where('status', '!=', 'completed')->count();

        $completedTasks = Task::whereHas('users', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->where('status', 'completed')->count();

        // Today's Attendance
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('clock_in_time', Carbon::today())
            ->first();

        $clockedIn = $attendance ? true : false;
        $clockInTime = $attendance ? $attendance->clock_in_time : null;

        return [
            'role' => 'employee',
            'counts' => [
                'assigned_tasks' => $assignedTasks,
                'pending_tasks' => $pendingTasks,
                'completed_tasks' => $completedTasks
            ],
            'attendance' => [
                'clocked_in' => $clockedIn,
                'clock_in_time' => $clockInTime
            ],
            'upcoming_tasks' => Task::whereHas('users', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->where('status', '!=', 'completed')
              ->orderBy('due_date', 'asc')
              ->take(5)
              ->get()
              ->map(function($t) {
                  return [
                      'id' => $t->id,
                      'heading' => $t->heading,
                      'due_date' => $t->due_date,
                      'priority' => $t->priority
                  ];
              })
        ];
    }
}
