<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TaskRequest;
use App\Models\Task;
use App\Models\TaskUser;
use App\Models\TaskLabel;
use App\Models\TaskLabelList;
use App\Models\TaskboardColumn;
use App\Models\Project;
use App\Models\User;
use App\Models\ProjectMilestone;
use App\Models\ProjectTimeLog;
use App\Models\TaskFile;
use App\Models\SubTask;
use App\Models\TaskComment;
use App\Models\TaskNote;
use App\Models\TaskHistory;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    /**
     * Display a listing of tasks.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = Task::with([
                'project:id,project_name,project_short_code',
                'category:id,category_name',
                'boardColumn:id,column_name,label_color',
                'milestone:id,milestone_title as title',
                'users:id,name,email,image,designation,phone',
                'labels:id,label_name,color',
                'createBy:id,name,email,image,designation',
                'addedByUser:id,name,email,image,designation',
            ]);

            // Filter by project
            if ($request->has('project_id') && $request->project_id !== '') {
                $query->where('project_id', $request->project_id);
            }

            // Filter by status
            if ($request->has('status') && $request->status !== '') {
                $query->where('status', $request->status);
            }

            // Filter by priority
            if ($request->has('priority') && $request->priority !== '') {
                $query->where('priority', $request->priority);
            }

            // Filter by assignee
            if ($request->has('user_id') && $request->user_id !== '') {
                $query->whereHas('users', function($q) use ($request) {
                    $q->where('user_id', $request->user_id);
                });
            }

            // Filter by date range
            if ($request->has('start_date') && $request->start_date !== '') {
                $query->whereDate('start_date', '>=', $request->start_date);
            }
            if ($request->has('end_date') && $request->end_date !== '') {
                $query->whereDate('due_date', '<=', $request->end_date);
            }

            // Filter by milestone
            if ($request->has('milestone_id') && $request->milestone_id !== '') {
                $query->where('milestone_id', $request->milestone_id);
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('heading', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Filter by overdue tasks
            if ($request->has('overdue') && $request->overdue === 'true') {
                $query->where('due_date', '<', now())
                      ->where('status', '!=', 'completed');
            }

            // Filter by my tasks only
            if ($request->has('my_tasks') && $request->my_tasks === 'true') {
                $query->whereHas('users', function($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            // Apply permissions filtering
            $this->applyPermissionFilters($query, $user);

            $tasks = $query->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $formattedTasks = $tasks->getCollection()->map(function ($task) use ($user) {
                return $this->formatTaskData($task, $user);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Tasks retrieved successfully',
                'data' => $formattedTasks,
                'pagination' => [
                    'total' => $tasks->total(),
                    'per_page' => $tasks->perPage(),
                    'current_page' => $tasks->currentPage(),
                    'last_page' => $tasks->lastPage(),
                    'from' => $tasks->firstItem(),
                    'to' => $tasks->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get tasks error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve tasks: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created task.
     *
     * @param  \App\Http\Requests\Api\TaskRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(TaskRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->except('users', 'labels');

            // Normalize datetime fields
            if (!empty($data['start_date'])) {
                try {
                    $dateStr = trim($data['start_date']);
                    $date = null;
                    
                    $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y'];
                    foreach ($formats as $format) {
                        try {
                            $date = Carbon::createFromFormat($format, $dateStr);
                            break;
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                    
                    if (!$date) {
                        $date = Carbon::parse($dateStr);
                    }
                    
                    $data['start_date'] = $date;
                } catch (\Exception $e) {
                    Log::warning('Could not parse start_date: ' . ($data['start_date'] ?? 'empty'));
                    unset($data['start_date']);
                }
            }
            if (!empty($data['due_date'])) {
                try {
                    $dateStr = trim($data['due_date']);
                    $date = null;
                    
                    $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y'];
                    foreach ($formats as $format) {
                        try {
                            $date = Carbon::createFromFormat($format, $dateStr);
                            break;
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                    
                    if (!$date) {
                        $date = Carbon::parse($dateStr);
                    }
                    
                    $data['due_date'] = $date;
                } catch (\Exception $e) {
                    Log::warning('Could not parse due_date: ' . ($data['due_date'] ?? 'empty'));
                    unset($data['due_date']);
                }
            }

            // Add user_id if not present
            if (!isset($data['added_by'])) {
                $data['added_by'] = $user->id;
            }

            // Check if project exists and user has permission
            $project = Project::findOrFail($data['project_id']);
            if (!$this->canViewProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to create tasks for this project'
                ], 403);
            }

            $task = Task::create($data);

            // Add task users if provided
            if ($request->has('users') && is_array($request->users)) {
                foreach ($request->users as $userId) {
                    TaskUser::create([
                        'task_id' => $task->id,
                        'user_id' => $userId,
                        'added_by' => $user->id,
                    ]);
                }
            }

            // Add creator as assignee if not specified
            if (!$request->has('users') || !in_array($user->id, $request->users)) {
                TaskUser::create([
                    'task_id' => $task->id,
                    'user_id' => $user->id,
                    'added_by' => $user->id,
                ]);
            }

            // Add task labels if provided
            if ($request->has('labels') && is_array($request->labels)) {
                foreach ($request->labels as $labelId) {
                    TaskLabel::create([
                        'task_id' => $task->id,
                        'label_id' => $labelId,
                    ]);
                }
            }

            DB::commit();

            // Load relationships for response
            $task->load([
                'project:id,project_name,project_short_code',
                'category:id,category_name',
                'boardColumn:id,column_name,label_color',
                'milestone:id,milestone_title as title',
                'users:id,name,email,image,designation,phone',
                'labels:id,label_name,color',
                'createBy:id,name,email,image,designation',
                'addedByUser:id,name,email,image,designation',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Task created successfully',
                'data' => $this->formatTaskData($task, $user)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create task error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified task.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $task = Task::with([
                'project:id,project_name,project_short_code,client_id,latitude,longitude',
                'project.client:id,name,email',
                'category:id,category_name',
                'boardColumn:id,column_name,label_color',
                'milestone:id,milestone_title as title,end_date as deadline',
                'users:id,name,email,image,designation,phone',
                'labels:id,label_name,color',
                'createBy:id,name,email,image,designation',
                'addedByUser:id,name,email,image,designation',
                'subtasks:id,title,description,status,due_date,start_date,created_at,assigned_to,completed_on',
                'subtasks.assignedTo:id,name,email,image,designation,phone',
                'subtasks.files:id,sub_task_id,filename,hashname,size,created_at,user_id',
                'subtasks.files.user:id,name',
                'comments:id,comment,created_at,updated_by',
                'comments.addedBy:id,name,email',
                'notes:id,note,created_at,updated_at',
                'notes.addedBy:id,name,email,image',
                'files:id,filename,hashname,size,extension,created_at,added_by',
                'files.addedBy:id,name',
            ])->select([
                'id', 'heading', 'description', 'project_id', 'task_category_id', 'start_date', 'due_date',
                'priority', 'status', 'board_column_id', 'column_priority', 'milestone_id', 'is_private',
                'billable', 'estimate_hours', 'estimate_minutes', 'completed_on', 'created_by', 'added_by',
                'last_updated_by', 'created_at', 'updated_at', 'company_id', 'deleted_at', 'task_short_code',
                'client_signature', 'signature_data', 'signature_image', 'latitude', 'longitude', 'location_required'
            ])->with(['timeLogged' => function ($query) {
                $query->with(['user:id,name,email,image,designation,phone', 'breaks', 'activeBreak']);
            }])->findOrFail($id);

            // Check if user has permission to view this task
            if (!$this->canViewTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this task'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Task retrieved successfully',
                'data' => $this->formatTaskData($task, $user, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get task error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified task.
     *
     * @param  \App\Http\Requests\Api\TaskRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(TaskRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to update this task
            if (!$this->canEditTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this task'
                ], 403);
            }

            $data = $request->except('users', 'labels');

            // Normalize datetime fields
            if (!empty($data['start_date'])) {
                try {
                    $dateStr = trim($data['start_date']);
                    $date = null;
                    
                    $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y'];
                    foreach ($formats as $format) {
                        try {
                            $date = Carbon::createFromFormat($format, $dateStr);
                            break;
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                    
                    if (!$date) {
                        $date = Carbon::parse($dateStr);
                    }
                    
                    $data['start_date'] = $date;
                } catch (\Exception $e) {
                    Log::warning('Could not parse start_date: ' . ($data['start_date'] ?? 'empty'));
                    unset($data['start_date']);
                }
            }
            if (!empty($data['due_date'])) {
                try {
                    $dateStr = trim($data['due_date']);
                    $date = null;
                    
                    $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y'];
                    foreach ($formats as $format) {
                        try {
                            $date = Carbon::createFromFormat($format, $dateStr);
                            break;
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                    
                    if (!$date) {
                        $date = Carbon::parse($dateStr);
                    }
                    
                    $data['due_date'] = $date;
                } catch (\Exception $e) {
                    Log::warning('Could not parse due_date: ' . ($data['due_date'] ?? 'empty'));
                    unset($data['due_date']);
                }
            }

            // Update task
            $task->update($data);

            // Update task users if provided
            if ($request->has('users')) {
                // Remove existing users
                TaskUser::where('task_id', $task->id)->delete();
                
                // Add new users
                if (is_array($request->users)) {
                    foreach ($request->users as $userId) {
                        TaskUser::create([
                            'task_id' => $task->id,
                            'user_id' => $userId,
                            'added_by' => $user->id,
                        ]);
                    }
                }
            }

            // Update task labels if provided
            if ($request->has('labels')) {
                // Remove existing labels
                TaskLabel::where('task_id', $task->id)->delete();
                
                // Add new labels
                if (is_array($request->labels)) {
                    foreach ($request->labels as $labelId) {
                        TaskLabel::create([
                            'task_id' => $task->id,
                            'label_id' => $labelId,
                        ]);
                    }
                }
            }

            DB::commit();

            // Load relationships for response
            $task->load([
                'project:id,project_name,project_short_code',
                'category:id,category_name',
                'boardColumn:id,column_name,label_color',
                'milestone:id,milestone_title as title',
                'users:id,name,email,image,designation,phone',
                'labels:id,label_name,color',
                'createBy:id,name,email,image,designation',
                'addedByUser:id,name,email,image,designation',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Task updated successfully',
                'data' => $this->formatTaskData($task, $user)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update task error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified task.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to delete this task
            if (!$this->canDeleteTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete this task'
                ], 403);
            }

            $task->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Task deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete task error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update task status and workflow.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to update this task
            if (!$this->canEditTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this task'
                ], 403);
            }

            $request->validate([
                'status' => 'required|string|in:todo,in progress,review,testing,completed',
                'board_column_id' => 'nullable|exists:taskboard_columns,id',
            ]);

            $data = [
                'status' => $request->status,
                'last_updated_by' => $user->id,
            ];

            // Set completed_on when task is marked as completed
            if ($request->status === 'completed' && $task->status !== 'completed') {
                $data['completed_on'] = now();
            }

            // Update board column if provided
            if ($request->has('board_column_id')) {
                $data['board_column_id'] = $request->board_column_id;
            }

            $task->update($data);

            // Auto-update board column based on status
            if (!$request->has('board_column_id')) {
                $this->updateBoardColumnBasedOnStatus($task, $request->status);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Task status updated successfully',
                'data' => $this->formatTaskData($task, $user)
            ]);

        } catch (\Exception $e) {
            Log::error('Update task status error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update task status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark task as completed.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsCompleted($id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to update this task
            if (!$this->canEditTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to complete this task'
                ], 403);
            }

            // Check if task is already completed
            if ($task->status === 'completed') {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Task is already completed',
                    'data' => $this->formatTaskData($task, $user)
                ]);
            }

            $data = [
                'status' => 'completed',
                'completed_on' => now(),
                'last_updated_by' => $user->id,
            ];

            $task->update($data);

            // Auto-update board column based on status
            $this->updateBoardColumnBasedOnStatus($task, 'completed');

            // Log task completion in history
            TaskHistory::create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'details' => 'Task marked as completed',
                'sub_task_id' => null,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Task completed successfully',
                'data' => $this->formatTaskData($task, $user)
            ]);

        } catch (\Exception $e) {
            Log::error('Mark task as completed error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to complete task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get task statistics and summary.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats($id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to view this task
            if (!$this->canViewTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this task'
                ], 403);
            }

            $stats = [
                'total_subtasks' => $task->subtasks()->count(),
                'completed_subtasks' => $task->subtasks()->where('status', 'complete')->count(),
                'total_comments' => $task->comments()->count(),
                'total_files' => $task->files()->count(),
                'total_time_logged' => $task->timeLogged()->sum('total_hours'),
                'is_overdue' => $task->due_date && $task->due_date < now() && $task->status !== 'completed',
                'days_until_due' => $task->due_date ? $task->due_date->diffInDays(now()) : null,
                'total_estimated_hours' => ($task->estimate_hours * 60 + $task->estimate_minutes) / 60,
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Task statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Get task stats error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * AI-powered task view with intelligent insights.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function aiView($id)
    {
        try {
            $user = Auth::user();
            $task = Task::with([
                'project:id,project_name,project_short_code,client_id,latitude,longitude',
                'project.client:id,name,email',
                'category:id,category_name',
                'boardColumn:id,column_name,label_color',
                'milestone:id,milestone_title as title,end_date as deadline',
                'users:id,name,email,image,designation,phone',
                'labels:id,label_name,color',
                'createBy:id,name,email,image,designation',
                'addedByUser:id,name,email,image,designation',
                'subtasks:id,title,status',
                'comments:id,comment,created_at,updated_by',
                'files:id,filename,size',
                'timeLogged:id,start_time,end_time,total_hours',
            ])->findOrFail($id);

            // Check if user has permission to view this task
            if (!$this->canViewTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this task'
                ], 403);
            }

            // Generate AI insights
            $aiInsights = $this->generateAIInsights($task, $user);

            // Format task data
            $taskData = $this->formatTaskData($task, $user, true);

            return response()->json([
                'status' => 'success',
                'message' => 'AI task view retrieved successfully',
                'data' => [
                    'task' => $taskData,
                    'ai_insights' => $aiInsights
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get AI task view error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve AI task view: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate AI-powered insights for a task.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @return array
     */
    private function generateAIInsights($task, $user)
    {
        $insights = [];

        // Progress Analysis
        $totalSubtasks = $task->subtasks()->count();
        $completedSubtasks = $task->subtasks()->where('status', 'complete')->count();
        $progressPercentage = $totalSubtasks > 0 ? round(($completedSubtasks / $totalSubtasks) * 100, 2) : 0;
        
        $insights['progress_analysis'] = [
            'completion_percentage' => $progressPercentage,
            'subtask_summary' => " {$completedSubtasks} of {$totalSubtasks} subtasks completed",
            'status_assessment' => $progressPercentage >= 75 ? 'On track' : ($progressPercentage >= 50 ? 'Moderate progress' : 'Needs attention'),
        ];

        // Time Analysis
        $timeLogged = $task->timeLogged()->sum('total_hours');
        $estimatedHours = ($task->estimate_hours * 60 + $task->estimate_minutes) / 60;
        $timeEfficiency = $estimatedHours > 0 ? round(($timeLogged / $estimatedHours) * 100, 2) : 0;
        
        $insights['time_analysis'] = [
            'time_logged' => $timeLogged,
            'estimated_hours' => $estimatedHours,
            'efficiency_ratio' => $timeEfficiency,
            'time_assessment' => $timeEfficiency <= 100 ? 'Within estimates' : 'Over budget',
        ];

        // Priority and Urgency Analysis
        $isOverdue = $task->due_date && $task->due_date < now() && $task->status !== 'completed';
        $daysUntilDue = $task->due_date ? $task->due_date->diffInDays(now()) : null;
        
        $insights['urgency_analysis'] = [
            'is_overdue' => $isOverdue,
            'days_until_due' => $daysUntilDue,
            'priority_assessment' => $this->assessPriority($task, $isOverdue, $daysUntilDue),
            'recommended_action' => $this->getRecommendedAction($task, $isOverdue, $daysUntilDue),
        ];

        // Team Collaboration Analysis
        $assigneeCount = $task->users()->count();
        $commentCount = $task->comments()->count();
        $fileCount = $task->files()->count();
        
        $insights['collaboration_analysis'] = [
            'assignee_count' => $assigneeCount,
            'activity_level' => $this->assessActivityLevel($commentCount, $fileCount),
            'collaboration_health' => $this->assessCollaborationHealth($assigneeCount, $commentCount),
        ];

        // Risk Assessment
        $riskFactors = $this->identifyRiskFactors($task, $progressPercentage, $isOverdue, $timeEfficiency);
        $insights['risk_assessment'] = [
            'risk_level' => $this->calculateRiskLevel($riskFactors),
            'risk_factors' => $riskFactors,
            'mitigation_suggestions' => $this->getMitigationSuggestions($riskFactors),
        ];

        // Predictive Insights
        $insights['predictive_insights'] = [
            'completion_probability' => $this->estimateCompletionProbability($task, $progressPercentage, $timeEfficiency),
            'likely_completion_date' => $this->estimateCompletionDate($task),
            'resource_requirements' => $this->assessResourceNeeds($task),
        ];

        return $insights;
    }

    /**
     * Assess task priority.
     *
     * @param \App\Models\Task $task
     * @param bool $isOverdue
     * @param int|null $daysUntilDue
     * @return string
     */
    private function assessPriority($task, $isOverdue, $daysUntilDue)
    {
        if ($isOverdue) return 'Critical - Overdue';
        if ($task->priority === 'High') return 'High Priority';
        if ($task->priority === 'Medium' && $daysUntilDue <= 3) return 'Medium Priority - Urgent';
        if ($task->priority === 'Low' && $daysUntilDue <= 7) return 'Low Priority - Due Soon';
        return 'Normal Priority';
    }

    /**
     * Get recommended action for task.
     *
     * @param \App\Models\Task $task
     * @param bool $isOverdue
     * @param int|null $daysUntilDue
     * @return string
     */
    private function getRecommendedAction($task, $isOverdue, $daysUntilDue)
    {
        if ($isOverdue) return 'Immediate attention required - Task is overdue';
        if ($task->priority === 'High' && $daysUntilDue <= 2) return 'Focus on this task soon';
        if ($task->progress_percentage < 50 && $daysUntilDue <= 5) return 'Consider increasing resources';
        if ($task->progress_percentage >= 75) return 'Continue current progress';
        return 'Monitor progress regularly';
    }

    /**
     * Assess activity level of task.
     *
     * @param int $commentCount
     * @param int $fileCount
     * @return string
     */
    private function assessActivityLevel($commentCount, $fileCount)
    {
        $totalActivity = $commentCount + $fileCount;
        if ($totalActivity >= 10) return 'High activity';
        if ($totalActivity >= 5) return 'Moderate activity';
        if ($totalActivity >= 1) return 'Low activity';
        return 'Minimal activity';
    }

    /**
     * Assess collaboration health.
     *
     * @param int $assigneeCount
     * @param int $commentCount
     * @return string
     */
    private function assessCollaborationHealth($assigneeCount, $commentCount)
    {
        if ($assigneeCount === 1) {
            return $commentCount >= 3 ? 'Good individual focus' : 'Needs more engagement';
        }
        if ($assigneeCount > 1) {
            return $commentCount >= ($assigneeCount * 2) ? 'Excellent team collaboration' : 'Could benefit from more discussion';
        }
        return 'No assignees assigned';
    }

    /**
     * Identify risk factors for task.
     *
     * @param \App\Models\Task $task
     * @param float $progressPercentage
     * @param bool $isOverdue
     * @param float $timeEfficiency
     * @return array
     */
    private function identifyRiskFactors($task, $progressPercentage, $isOverdue, $timeEfficiency)
    {
        $riskFactors = [];

        if ($isOverdue) $riskFactors[] = 'Task is overdue';
        if ($progressPercentage < 30) $riskFactors[] = 'Low completion progress';
        if ($timeEfficiency > 150) $riskFactors[] = 'Time significantly over estimates';
        if ($task->priority === 'High' && $progressPercentage < 50) $riskFactors[] = 'High priority but low progress';
        if ($task->estimate_hours === 0 && $task->estimate_minutes === 0) $riskFactors[] = 'No time estimates provided';

        return $riskFactors;
    }

    /**
     * Calculate risk level.
     *
     * @param array $riskFactors
     * @return string
     */
    private function calculateRiskLevel($riskFactors)
    {
        $riskCount = count($riskFactors);
        if ($riskCount >= 3) return 'High Risk';
        if ($riskCount >= 2) return 'Medium Risk';
        if ($riskCount >= 1) return 'Low Risk';
        return 'Low Risk';
    }

    /**
     * Get mitigation suggestions.
     *
     * @param array $riskFactors
     * @return array
     */
    private function getMitigationSuggestions($riskFactors)
    {
        $suggestions = [];

        foreach ($riskFactors as $factor) {
            switch ($factor) {
                case 'Task is overdue':
                    $suggestions[] = 'Reprioritize task and allocate additional resources if needed';
                    break;
                case 'Low completion progress':
                    $suggestions[] = 'Break task into smaller subtasks and set milestones';
                    break;
                case 'Time significantly over estimates':
                    $suggestions[] = 'Review time estimates and adjust future planning';
                    break;
                case 'High priority but low progress':
                    $suggestions[] = 'Focus team attention on this high-priority task';
                    break;
                case 'No time estimates provided':
                    $suggestions[] = 'Add time estimates for better planning and tracking';
                    break;
            }
        }

        return $suggestions;
    }

    /**
     * Estimate completion probability.
     *
     * @param \App\Models\Task $task
     * @param float $progressPercentage
     * @param float $timeEfficiency
     * @return string
     */
    private function estimateCompletionProbability($task, $progressPercentage, $timeEfficiency)
    {
        if ($task->status === 'completed') return '100% - Already completed';
        
        $probability = $progressPercentage;
        if ($timeEfficiency > 120) $probability -= 20;
        if ($task->due_date && $task->due_date < now()) $probability -= 30;
        
        $probability = max(0, min(100, $probability));
        
        if ($probability >= 80) return 'High probability (' . round($probability) . '%)';
        if ($probability >= 50) return 'Medium probability (' . round($probability) . '%)';
        return 'Low probability (' . round($probability) . '%)';
    }

    /**
     * Estimate completion date.
     *
     * @param \App\Models\Task $task
     * @return string|null
     */
    private function estimateCompletionDate($task)
    {
        if ($task->status === 'completed') {
            return $task->completed_on ? $task->completed_on->format('Y-m-d') : 'Already completed';
        }

        if (!$task->due_date) return 'No due date set';

        $progressPercentage = $task->subtasks()->count() > 0 
            ? round(($task->subtasks()->where('status', 'complete')->count() / $task->subtasks()->count()) * 100, 2)
            : 0;

        if ($progressPercentage === 0) return 'Insufficient data to predict';

        // Simple linear projection
        $remainingDays = $task->due_date->diffInDays(now());
        $estimatedDays = $remainingDays * ((100 - $progressPercentage) / 100);
        
        $estimatedDate = now()->addDays($estimatedDays);
        
        return $estimatedDate->format('Y-m-d');
    }

    /**
     * Assess resource needs.
     *
     * @param \App\Models\Task $task
     * @return array
     */
    private function assessResourceNeeds($task)
    {
        $needs = [];

        // Check if more assignees needed
        $assigneeCount = $task->users()->count();
        if ($assigneeCount === 0) {
            $needs[] = 'Assign at least one team member';
        } elseif ($assigneeCount === 1 && $task->priority === 'High') {
            $needs[] = 'Consider adding another assignee for high-priority task';
        }

        // Check time estimates
        $totalEstimatedMinutes = $task->estimate_hours * 60 + $task->estimate_minutes;
        if ($totalEstimatedMinutes === 0) {
            $needs[] = 'Add time estimates for better resource planning';
        }

        // Check for dependencies
        if ($task->dependent_task_id) {
            $needs[] = 'Task depends on another task - ensure dependency is resolved';
        }

        return $needs;
    }

    /**
     * Get task assignees.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function assignees($id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to view this task
            if (!$this->canViewTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this task'
                ], 403);
            }

            $assignees = $task->users()->with('id,name,email,image,designation')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Task assignees retrieved successfully',
                'data' => $assignees->map(function ($assignee) {
                    return [
                        'id' => $assignee->id,
                        'name' => $assignee->name,
                        'email' => $assignee->email,
                        'image' => $assignee->image,
                        'designation' => $assignee->designation,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get task assignees error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task assignees: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add assignee to task.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function addAssignee(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to update this task
            if (!$this->canEditTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this task'
                ], 403);
            }

            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);

            // Check if user is already an assignee
            $existingAssignee = TaskUser::where('task_id', $task->id)
                ->where('user_id', $request->user_id)
                ->first();

            if ($existingAssignee) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User is already an assignee of this task'
                ], 422);
            }

            TaskUser::create([
                'task_id' => $task->id,
                'user_id' => $request->user_id,
                'added_by' => $user->id,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Assignee added to task successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Add task assignee error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add assignee to task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove assignee from task.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeAssignee(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $task = Task::findOrFail($id);

            // Check if user has permission to update this task
            if (!$this->canEditTask($task, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this task'
                ], 403);
            }

            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);

            $assignee = TaskUser::where('task_id', $task->id)
                ->where('user_id', $request->user_id)
                ->first();

            if (!$assignee) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User is not an assignee of this task'
                ], 404);
            }

            $assignee->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Assignee removed from task successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Remove task assignee error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove assignee from task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get task labels.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function labels()
    {
        try {
            $labels = TaskLabelList::select('id', 'label_name', 'color')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('label_name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Task labels retrieved successfully',
                'data' => $labels
            ]);

        } catch (\Exception $e) {
            Log::error('Get task labels error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task labels: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get task board columns.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function boardColumns()
    {
        try {
            $columns = TaskboardColumn::select('id', 'column_name', 'column_color', 'column_priority')
                ->orderBy('column_priority')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Task board columns retrieved successfully',
                'data' => $columns
            ]);

        } catch (\Exception $e) {
            Log::error('Get task board columns error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task board columns: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get task categories.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function categories()
    {
        try {
            $categories = \App\Models\TaskCategory::select('id', 'category_name', 'description')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('category_name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Task categories retrieved successfully',
                'data' => $categories
            ]);

        } catch (\Exception $e) {
            Log::error('Get task categories error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve task categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dropdown values for task status, priority, and categories.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function dropdowns()
    {
        try {
            $user = Auth::user();
            $statusOptions = ['Incomplete','To Do','Doing','Completed','Waiting Approval'];
            $priorityOptions = ['High','Medium','Low'];

            $categories = \App\Models\TaskCategory::select('id', 'category_name')
                ->where('company_id', $user->company_id)
                ->orderBy('category_name')
                ->get();

            $data = [
                'status' => $statusOptions,
                'priority' => $priorityOptions,
                'categories' => $categories
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Dropdown values retrieved successfully',
                'data' => $data
            ]);

        } catch (\Exception $e) {
            Log::error('Get task dropdowns error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve dropdown values: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project milestones.
     *
     * @param  int  $projectId
     * @return \Illuminate\Http\JsonResponse
     */
    public function milestones($projectId)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($projectId);

            // Check if user has permission to view this project
            if (!$this->canViewProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this project'
                ], 403);
            }

            $milestones = ProjectMilestone::select(
                'id', 
                'milestone_title as title', 
                'summary as description', 
                'status', 
                'end_date as deadline'
            )
                ->where('project_id', $projectId)
                ->orderBy('end_date')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Project milestones retrieved successfully',
                'data' => $milestones
            ]);

        } catch (\Exception $e) {
            Log::error('Get project milestones error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project milestones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apply permission filters to task query.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User $user
     * @return void
     */
    private function applyPermissionFilters($query, $user)
    {
        $viewPermission = $user->permission('view_tasks');
        
        if ($viewPermission === 'added') {
            $query->where('tasks.added_by', $user->id);
        } elseif ($viewPermission === 'owned') {
            $query->whereHas('users', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        } elseif ($viewPermission === 'both') {
            $query->where(function($q) use ($user) {
                $q->where('tasks.added_by', $user->id)
                  ->orWhereHas('users', function($q) use ($user) {
                      $q->where('user_id', $user->id);
                  });
            });
        }
        // If 'all' permission, no filtering needed
    }

    /**
     * Check if user can view task.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @return bool
     */
    private function canViewTask($task, $user)
    {
        $viewPermission = $user->permission('view_tasks');
        
        if ($viewPermission === 'all') return true;
        if ($viewPermission === 'added' && $task->added_by === $user->id) return true;
        if ($viewPermission === 'owned' && $task->users()->where('user_id', $user->id)->exists()) return true;
        if ($viewPermission === 'both' && ($task->added_by === $user->id || $task->users()->where('user_id', $user->id)->exists())) return true;
        if (!$task->is_private) return true;
        
        return false;
    }

    /**
     * Check if user can edit task.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @return bool
     */
    private function canEditTask($task, $user)
    {
        $editPermission = $user->permission('edit_tasks');
        
        if ($editPermission === 'all') return true;
        if ($editPermission === 'added' && $task->added_by === $user->id) return true;
        if ($editPermission === 'owned' && $task->users()->where('user_id', $user->id)->exists()) return true;
        if ($editPermission === 'both' && ($task->added_by === $user->id || $task->users()->where('user_id', $user->id)->exists())) return true;
        
        return false;
    }

    /**
     * Check if user can delete task.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @return bool
     */
    private function canDeleteTask($task, $user)
    {
        $deletePermission = $user->permission('delete_tasks');
        
        if ($deletePermission === 'all') return true;
        if ($deletePermission === 'added' && $task->added_by === $user->id) return true;
        if ($deletePermission === 'owned' && $task->users()->where('user_id', $user->id)->exists()) return true;
        if ($deletePermission === 'both' && ($task->added_by === $user->id || $task->users()->where('user_id', $user->id)->exists())) return true;
        
        return false;
    }

    /**
     * Check if user can access task (alternative parameter order for canViewTask).
     *
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return bool
     */
    private function canUserAccessTask($user, $task)
    {
        $viewPermission = $user->permission('view_tasks');
        
        if ($viewPermission === 'all') return true;
        if ($viewPermission === 'added' && $task->added_by === $user->id) return true;
        if ($viewPermission === 'owned' && $task->users()->where('user_id', $user->id)->exists()) return true;
        if ($viewPermission === 'both' && ($task->added_by === $user->id || $task->users()->where('user_id', $user->id)->exists())) return true;
        if (!$task->is_private) return true;
        
        return false;
    }

    /**
     * Check if user can view project.
     *
     * @param \App\Models\Project $project
     * @param \App\Models\User $user
     * @return bool
     */
    private function canViewProject($project, $user)
    {
        $viewPermission = $user->permission('view_projects');
        
        if ($viewPermission === 'all') return true;
        if ($viewPermission === 'added' && $project->added_by === $user->id) return true;
        if ($viewPermission === 'owned' && $project->members()->where('user_id', $user->id)->exists()) return true;
        if ($viewPermission === 'both' && ($project->added_by === $user->id || $project->members()->where('user_id', $user->id)->exists())) return true;
        if ($project->public) return true;
        
        return false;
    }

    /**
     * Update board column based on task status.
     *
     * @param \App\Models\Task $task
     * @param string $status
     * @return void
     */
    private function updateBoardColumnBasedOnStatus($task, $status)
    {
        $columnMap = [
            'todo' => 'To Do',
            'in progress' => 'In Progress',
            'review' => 'Review',
            'testing' => 'Testing',
            'completed' => 'Completed',
        ];

        $columnName = $columnMap[$status] ?? 'To Do';
        $column = TaskboardColumn::where('column_name', $columnName)->first();

        if ($column) {
            $task->update(['board_column_id' => $column->id]);
        }
    }

    /**
     * Format task data for response.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @param bool $detailed
     * @return array
     */
    private function formatTaskData($task, $user, $detailed = false)
    {
        $data = [
            'id' => $task->id,
            'heading' => $task->heading,
            'description' => $task->description,
            'project_id' => $task->project_id,
            'project' => $task->project ? $task->project->project_name : null,
            'project_short_code' => $task->project ? $task->project->project_short_code : null,
            'start_date' => $task->start_date ? $task->start_date->format('Y-m-d H:i:s') : null,
            'due_date' => $task->due_date ? $task->due_date->format('Y-m-d H:i:s') : null,
            'priority' => $task->priority,
            'status' => $task->status === 'todo' ? 'incomplete' : $task->status,
            'board_column_id' => $task->board_column_id,
            'board_column' => $task->boardColumn ? $task->boardColumn->column_name : null,
            'milestone_id' => $task->milestone_id,
            'milestone' => $task->milestone ? $task->milestone->title : null,
            'is_private' => $task->is_private,
            'billable' => $task->billable,
            'estimate_hours' => $task->estimate_hours,
            'estimate_minutes' => $task->estimate_minutes,
            'total_estimated_minutes' => $task->total_estimated_minutes,
            'completed_on' => $task->completed_on ? $task->completed_on->format('Y-m-d H:i:s') : null,
            'client_signature' => $task->client_signature,
            'location_required' => $task->location_required,
            'latitude' => $task->latitude,
            'longitude' => $task->longitude,
            'created_at' => $task->created_at,
            'updated_at' => $task->updated_at,
            'users' => $task->users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'image' => $user->image,
                    'image_url' => $user->image_url ?? null,
                    'designation' => $user->designation,
                    'phone' => $user->phone ?? null,
                ];
            }),
            'labels' => $task->labels->map(function ($label) {
                return [
                    'id' => $label->id,
                    'label_name' => $label->label_name,
                    'color' => $label->color,
                ];
            }),
        ];

        if ($detailed) {
            $data['category'] = $task->category ? [
                'id' => $task->category->id,
                'category_name' => $task->category->category_name,
            ] : null;
            
            $data['board_column'] = $task->boardColumn ? [
                'id' => $task->boardColumn->id,
                'column_name' => $task->boardColumn->column_name,
                'column_color' => $task->boardColumn->column_color,
            ] : null;
            
            $data['milestone'] = $task->milestone ? [
                'id' => $task->milestone->id,
                'title' => $task->milestone->title,
                'deadline' => $task->milestone->deadline ? $task->milestone->deadline->format('Y-m-d') : null,
                'completed_on' => $task->milestone->completed_on ? $task->milestone->completed_on->format('Y-m-d H:i:s') : null,
            ] : null;
            
            $data['created_by'] = $task->createBy ? [
                'id' => $task->createBy->id,
                'name' => $task->createBy->name,
                'email' => $task->createBy->email,
                'designation' => $task->createBy->designation ?? null,
                'image' => $task->createBy->image ?? null,
                'image_url' => $task->createBy->image_url ?? null,
            ] : null;
            
            $data['added_by_user'] = $task->addedByUser ? [
                'id' => $task->addedByUser->id,
                'name' => $task->addedByUser->name,
                'email' => $task->addedByUser->email,
                'designation' => $task->addedByUser->designation ?? null,
                'image' => $task->addedByUser->image ?? null,
                'image_url' => $task->addedByUser->image_url ?? null,
            ] : null;
            
            // Include full related data in detailed view
            $data['subtasks'] = $task->subtasks->map(function ($subtask) {
                return [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'description' => $subtask->description,
                    'status' => $subtask->status,
                    'due_date' => $subtask->due_date ? $subtask->due_date->format('Y-m-d H:i:s') : null,
                    'start_date' => $subtask->start_date ? $subtask->start_date->format('Y-m-d H:i:s') : null,
                    'created_at' => $subtask->created_at,
                    'assigned_user' => $subtask->assignedTo ? [
                        'id' => $subtask->assignedTo->id,
                        'name' => $subtask->assignedTo->name,
                        'email' => $subtask->assignedTo->email,
                        'designation' => $subtask->assignedTo->designation ?? null,
                        'image' => $subtask->assignedTo->image ?? null,
                        'image_url' => $subtask->assignedTo->image_url ?? null,
                        'phone' => $subtask->assignedTo->phone ?? null,
                    ] : null,
                    'files' => $subtask->files->map(function ($file) {
                        return [
                            'id' => $file->id,
                            'filename' => $file->filename,
                            'hashname' => $file->hashname,
                            'size' => $file->size,
                            'extension' => $file->extension ?? null,
                            'created_at' => $file->created_at,
                            'added_by' => $file->user ? [
                                'id' => $file->user->id,
                                'name' => $file->user->name,
                                'email' => $file->user->email ?? null,
                                'designation' => $file->user->designation ?? null,
                                'image' => $file->user->image ?? null,
                                'image_url' => $file->user->image_url ?? null,
                            ] : null,
                            'url' => $file->file_url,
                        ];
                    }),
                    'history' => \App\Models\TaskHistory::where('sub_task_id', $subtask->id)
                        ->with(['user', 'boardColumn'])
                        ->orderBy('created_at', 'desc')
                        ->get()
                        ->map(function ($history) {
                            return [
                                'id' => $history->id,
                                'details' => $history->details,
                                'created_at' => $history->created_at,
                                'user' => $history->user ? [
                                    'id' => $history->user->id,
                                    'name' => $history->user->name,
                                    'image_url' => $history->user->image_url,
                                ] : null,
                                'board_column' => $history->boardColumn ? [
                                    'id' => $history->boardColumn->id,
                                    'column_name' => $history->boardColumn->column_name,
                                    'label_color' => $history->boardColumn->label_color,
                                ] : null,
                            ];
                        }),
                    // Note: Comments, notes, and time logs are not supported for subtasks in current schema
                    // These would require adding sub_task_id fields to respective tables
                    'comments' => [], // Not supported - would need sub_task_id in task_comments table
                    'notes' => [], // Not supported - would need sub_task_id in task_notes table  
                    'time_logs' => [], // Not supported - would need sub_task_id in project_time_logs table
                ];
            });
            
            $data['comments'] = $task->comments->map(function ($comment) {
                return [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at,
                    'updated_at' => $comment->updated_at,
                    'user' => $comment->addedBy ? [
                        'id' => $comment->addedBy->id,
                        'name' => $comment->addedBy->name,
                        'email' => $comment->addedBy->email,
                        'designation' => $comment->addedBy->designation ?? null,
                        'image' => $comment->addedBy->image ?? null,
                        'image_url' => $comment->addedBy->image_url ?? null,
                    ] : null,
                ];
            });
            
            $data['notes'] = $task->notes->map(function ($note) {
                return [
                    'id' => $note->id,
                    'note' => $note->note,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                    'user' => $note->addedBy ? [
                        'id' => $note->addedBy->id,
                        'name' => $note->addedBy->name,
                        'email' => $note->addedBy->email,
                        'designation' => $note->addedBy->designation ?? null,
                        'image' => $note->addedBy->image ?? null,
                        'image_url' => $note->addedBy->image_url ?? null,
                    ] : null,
                ];
            });
            
            $data['files'] = $task->files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'hashname' => $file->hashname,
                    'size' => $file->size,
                    'extension' => $file->extension ?? null,
                    'created_at' => $file->created_at,
                    'added_by' => $file->addedBy ? [
                        'id' => $file->addedBy->id,
                        'name' => $file->addedBy->name,
                        'email' => $file->addedBy->email ?? null,
                        'designation' => $file->addedBy->designation ?? null,
                        'image' => $file->addedBy->image ?? null,
                        'image_url' => $file->addedBy->image_url ?? null,
                    ] : null,
                    'url' => $file->file_url,
                ];
            });
            
            $data['time_logged_entries'] = $task->timeLogged->map(function ($timeLog) {
                $breakMinutes = $timeLog->breaks->sum('total_minutes') ?? 0;
                $totalMinutes = 0;

                if ($timeLog->end_time) {
                    $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->end_time);
                    $totalMinutes = max(0, $grossMinutes - $breakMinutes);
                } else {
                    // For active timers, calculate current work time excluding current break if paused
                    if ($timeLog->activeBreak) {
                        $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->activeBreak->start_time);
                    } else {
                        $grossMinutes = $timeLog->start_time->diffInMinutes(now());
                    }
                    $totalMinutes = max(0, $grossMinutes - $breakMinutes);
                }

                $hours = floor($totalMinutes / 60);
                $minutes = $totalMinutes % 60;

                return [
                    'id' => $timeLog->id,
                    'start_time' => $timeLog->start_time,
                    'end_time' => $timeLog->end_time,
                    'total_hours' => sprintf('%dh %dm', $hours, $minutes),
                    'memo' => $timeLog->memo ?? null,
                    'user' => $timeLog->user ? [
                        'id' => $timeLog->user->id,
                        'name' => $timeLog->user->name,
                        'email' => $timeLog->user->email ?? null,
                        'designation' => $timeLog->user->designation ?? null,
                        'image' => $timeLog->user->image ?? null,
                        'image_url' => $timeLog->user->image_url ?? null,
                    ] : null,
                ];
            });
            
            // Include project with client information
            $data['project'] = $task->project ? [
                'id' => $task->project->id,
                'name' => $task->project->project_name,
                'short_code' => $task->project->project_short_code,
                'latitude' => $task->project->latitude,
                'longitude' => $task->project->longitude,
                'client' => $task->project->client ? [
                    'id' => $task->project->client->id,
                    'name' => $task->project->client->name,
                    'email' => $task->project->client->email,
                ] : null,
            ] : null;
            
            // Client signature information
            $data['signature'] = [
                'client_signature' => $task->client_signature,
                'signature_data' => $task->signature_data ?? null,
                'signature_image' => $task->signature_image ?? null,
            ];
            
            // Statistics
            $data['subtask_count'] = $task->subtasks()->count();
            $data['comment_count'] = $task->comments()->count();
            $data['file_count'] = $task->files()->count();

            // Calculate total logged hours excluding breaks
            $totalMinutes = 0;
            foreach ($task->timeLogged as $timeLog) {
                $breakMinutes = $timeLog->breaks->sum('total_minutes') ?? 0;
                if ($timeLog->end_time) {
                    $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->end_time);
                    $totalMinutes += max(0, $grossMinutes - $breakMinutes);
                } else {
                    if ($timeLog->activeBreak) {
                        $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->activeBreak->start_time);
                    } else {
                        $grossMinutes = $timeLog->start_time->diffInMinutes(now());
                    }
                    $totalMinutes += max(0, $grossMinutes - $breakMinutes);
                }
            }
            $totalHours = floor($totalMinutes / 60);
            $remainingMinutes = $totalMinutes % 60;
            $data['time_logged'] = $totalHours > 0 ? ($remainingMinutes > 0 ? "{$totalHours}h {$remainingMinutes}m" : "{$totalHours}h 0m") : "0h {$remainingMinutes}m";
            $data['is_overdue'] = $task->due_date && $task->due_date < now() && $task->status !== 'completed';
        } else {
            $data['category'] = $task->category ? $task->category->category_name : null;
            $data['assignee_count'] = $task->users()->count();
            $data['label_count'] = $task->labels()->count();
            $data['subtask_count'] = $task->subtasks()->count();
            $data['is_overdue'] = $task->due_date && $task->due_date < now() && $task->status !== 'completed';
        }

        return $data;
    }

    /**
     * Get files for a specific task.
     *
     * @param  \App\Models\Task  $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function files(Task $task)
    {
        try {
            $user = Auth::user();
            
            // Check if user has permission to view this task
            if (!$this->canViewTask($task, $user)) {
                return response()->json([
                    'message' => 'You do not have permission to view this task.',
                    'error' => [
                        'message' => 'You do not have permission to view this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            // Get task files with user information
            $files = $task->files()->with('addedBy:id,name,email')->get();

            $filesData = $files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'size' => $file->size,
                    'extension' => pathinfo($file->filename, PATHINFO_EXTENSION),
                    'file_url' => $file->file_url,
                    'description' => $file->description,
                    'external_link' => $file->external_link,
                    'external_link_name' => $file->external_link_name,
                    'created_at' => $file->created_at,
                    'added_by' => $file->addedBy ? [
                        'id' => $file->addedBy->id,
                        'name' => $file->addedBy->name,
                        'email' => $file->addedBy->email,
                    ] : null,
                ];
            });

            return response()->json([
                'data' => $filesData,
                'total' => $files->count(),
                'message' => 'Task files retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching task files: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while fetching task files.',
                'error' => [
                    'message' => 'An error occurred while fetching task files.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Start task timer
     */
    public function startTimer(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to work on this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to start timer for this task.',
                    'error' => [
                        'message' => 'You do not have permission to start timer for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            // Check if user already has an active timer
            $activeTimer = ProjectTimeLog::where('user_id', $user->id)
                ->whereNull('end_time')
                ->first();

            if ($activeTimer) {
                return response()->json([
                    'message' => 'You already have an active timer running.',
                    'error' => [
                        'message' => 'You already have an active timer running.',
                        'code' => 400
                    ]
                ], 400);
            }

            // Create new time log entry
            $timeLog = ProjectTimeLog::create([
                'project_id' => $task->project_id,
                'task_id' => $task->id,
                'user_id' => $user->id,
                'start_time' => now(),
                'memo' => $request->input('memo', 'Timer started for task: ' . $task->heading),
                'hourly_rate' => $user->hourly_rate ?? 0,
            ]);

            return response()->json([
                'data' => [
                    'id' => $timeLog->id,
                    'task_id' => $task->id,
                    'start_time' => $timeLog->start_time,
                    'memo' => $timeLog->memo,
                ],
                'message' => 'Timer started successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error starting task timer: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while starting the timer.',
                'error' => [
                    'message' => 'An error occurred while starting the timer.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Stop task timer
     */
    public function stopTimer(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Find active timer for this user and task
            $activeTimer = ProjectTimeLog::where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->whereNull('end_time')
                ->first();

            if (!$activeTimer) {
                return response()->json([
                    'message' => 'No active timer found for this task.',
                    'error' => [
                        'message' => 'No active timer found for this task.',
                        'code' => 404
                    ]
                ], 404);
            }

            // Update timer with end time
            $activeTimer->update([
                'end_time' => now(),
                'memo' => $request->input('memo', $activeTimer->memo),
            ]);

            // Calculate total time
            $totalMinutes = $activeTimer->start_time->diffInMinutes($activeTimer->end_time);
            $hours = floor($totalMinutes / 60);
            $minutes = $totalMinutes % 60;

            return response()->json([
                'data' => [
                    'id' => $activeTimer->id,
                    'task_id' => $task->id,
                    'start_time' => $activeTimer->start_time,
                    'end_time' => $activeTimer->end_time,
                    'total_minutes' => $totalMinutes,
                    'formatted_time' => sprintf('%02d:%02d', $hours, $minutes),
                    'memo' => $activeTimer->memo,
                ],
                'message' => 'Timer stopped successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error stopping task timer: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while stopping the timer.',
                'error' => [
                    'message' => 'An error occurred while stopping the timer.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Pause task timer
     */
    public function pauseTimer(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to work on this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to pause timer for this task.',
                    'error' => [
                        'message' => 'You do not have permission to pause timer for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            // Find active timer for this user and task
            $activeTimer = ProjectTimeLog::where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->whereNull('end_time')
                ->first();

            if (!$activeTimer) {
                return response()->json([
                    'message' => 'No active timer found for this task.',
                    'error' => [
                        'message' => 'No active timer found for this task.',
                        'code' => 404
                    ]
                ], 404);
            }

            // Check if timer is already paused (has an active break)
            $activeBreak = \App\Models\ProjectTimeLogBreak::where('project_time_log_id', $activeTimer->id)
                ->whereNull('end_time')
                ->first();

            if ($activeBreak) {
                return response()->json([
                    'message' => 'Timer is already paused.',
                    'error' => [
                        'message' => 'Timer is already paused.',
                        'code' => 400
                    ]
                ], 400);
            }

            // Create a new break entry
            $break = \App\Models\ProjectTimeLogBreak::create([
                'project_time_log_id' => $activeTimer->id,
                'start_time' => now(),
                'memo' => $request->input('memo', 'Timer paused'),
            ]);

            return response()->json([
                'data' => [
                    'id' => $activeTimer->id,
                    'task_id' => $task->id,
                    'start_time' => $activeTimer->start_time,
                    'break_id' => $break->id,
                    'break_start_time' => $break->start_time,
                    'memo' => $activeTimer->memo,
                    'status' => 'paused',
                ],
                'message' => 'Timer paused successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error pausing task timer: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while pausing the timer.',
                'error' => [
                    'message' => 'An error occurred while pausing the timer.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Resume task timer (from break/paused state)
     */
    public function resumeTimer(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to work on this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to resume timer for this task.',
                    'error' => [
                        'message' => 'You do not have permission to resume timer for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            // Find active timer break for this user and task
            $activeTimerBreak = \App\Models\ProjectTimeLogBreak::whereHas('projectTimeLog', function ($query) use ($user, $task) {
                $query->where('user_id', $user->id)
                      ->where('task_id', $task->id)
                      ->whereNull('end_time');
            })->whereNull('end_time')->first();

            if (!$activeTimerBreak) {
                return response()->json([
                    'message' => 'No active timer break found to resume.',
                    'error' => [
                        'message' => 'No active timer break found to resume.',
                        'code' => 404
                    ]
                ], 404);
            }

            // End the break
            $endTime = now();
            $activeTimerBreak->update([
                'end_time' => $endTime,
                'total_minutes' => $endTime->diffInMinutes($activeTimerBreak->start_time),
                'total_hours' => $endTime->diffInHours($activeTimerBreak->start_time),
            ]);

            // Get the parent time log
            $timeLog = $activeTimerBreak->projectTimeLog;

            return response()->json([
                'data' => [
                    'id' => $timeLog->id,
                    'task_id' => $task->id,
                    'start_time' => $timeLog->start_time,
                    'break_id' => $activeTimerBreak->id,
                    'break_start_time' => $activeTimerBreak->start_time,
                    'break_end_time' => $activeTimerBreak->end_time,
                    'break_duration_minutes' => $activeTimerBreak->total_minutes,
                    'break_duration_formatted' => sprintf('%02d:%02d', 
                        floor($activeTimerBreak->total_minutes / 60), 
                        $activeTimerBreak->total_minutes % 60),
                    'memo' => $timeLog->memo,
                    'status' => 'resumed',
                ],
                'message' => 'Timer resumed successfully after break.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error resuming task timer: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while resuming the timer.',
                'error' => [
                    'message' => 'An error occurred while resuming the timer.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get current timer state for task
     */
    public function getTimerState(Request $request, $id)
    {
        try {
            $task = Task::find($id);
            if (!$task) {
                return response()->json([
                    'message' => 'Task not found.',
                    'error' => [
                        'message' => 'Task not found.',
                        'code' => 404
                    ]
                ], 404);
            }
            
            $user = auth()->user();

            // Check if user has permission to view timer state for this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view timer state for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view timer state for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            // Find active timer for this user and task
            $activeTimer = ProjectTimeLog::where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->whereNull('end_time')
                ->first();

            if (!$activeTimer) {
                return response()->json([
                    'data' => null,
                    'message' => 'No active timer found for this task.'
                ]);
            }

            // Check if timer is currently on break
            $activeBreak = \App\Models\ProjectTimeLogBreak::where('project_time_log_id', $activeTimer->id)
                ->whereNull('end_time')
                ->first();

            $currentTime = now();
            $elapsedMinutes = $activeTimer->start_time->diffInMinutes($currentTime);
            
            // If there's an active break, subtract break time from elapsed time
            if ($activeBreak) {
                $breakMinutes = $activeBreak->start_time->diffInMinutes($currentTime);
                $elapsedMinutes -= $breakMinutes;
            }

            $hours = floor($elapsedMinutes / 60);
            $minutes = $elapsedMinutes % 60;

            return response()->json([
                'data' => [
                    'id' => $activeTimer->id,
                    'task_id' => $task->id,
                    'start_time' => $activeTimer->start_time,
                    'current_time' => $currentTime,
                    'elapsed_minutes' => $elapsedMinutes,
                    'formatted_time' => sprintf('%02d:%02d', $hours, $minutes),
                    'memo' => $activeTimer->memo,
                    'status' => $activeBreak ? 'paused' : 'active',
                    'is_paused' => $activeBreak ? true : false,
                    'break_info' => $activeBreak ? [
                        'break_id' => $activeBreak->id,
                        'break_start_time' => $activeBreak->start_time,
                        'break_duration_minutes' => $activeBreak->start_time->diffInMinutes($currentTime),
                    ] : null
                ],
                'message' => 'Timer state retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting task timer state: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while retrieving the timer state.',
                'error' => [
                    'message' => 'An error occurred while retrieving the timer state.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Upload file to task
     */
    public function uploadFile(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to upload files to this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to upload files to this task.',
                    'error' => [
                        'message' => 'You do not have permission to upload files to this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $request->validate([
                'file' => 'required_without:external_link|file|max:10240', // 10MB max
                'external_link' => 'required_without:file|url',
                'external_link_name' => 'required_with:external_link|string|max:255',
                'description' => 'nullable|string|max:500',
            ]);

            $taskFile = new TaskFile();
            $taskFile->task_id = $task->id;
            $taskFile->user_id = $user->id;
            $taskFile->added_by = $user->id;
            $taskFile->description = $request->input('description');

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('task_files', $filename, 'public');
                
                $taskFile->filename = $file->getClientOriginalName();
                $taskFile->file_url = 'storage/' . $path;
                $taskFile->size = $file->getSize();
            } else {
                $taskFile->external_link = $request->input('external_link');
                $taskFile->external_link_name = $request->input('external_link_name');
            }

            $taskFile->save();

            return response()->json([
                'data' => [
                    'id' => $taskFile->id,
                    'filename' => $taskFile->filename,
                    'file_url' => $taskFile->file_url,
                    'external_link' => $taskFile->external_link,
                    'external_link_name' => $taskFile->external_link_name,
                    'description' => $taskFile->description,
                    'size' => $taskFile->size,
                    'created_at' => $taskFile->created_at,
                ],
                'message' => 'File uploaded successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error uploading task file: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while uploading the file.',
                'error' => [
                    'message' => 'An error occurred while uploading the file.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Add sub task
     */
    public function addSubTask(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to add sub tasks
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to add sub tasks to this task.',
                    'error' => [
                        'message' => 'You do not have permission to add sub tasks to this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'nullable|date',
                'status' => 'required|string|in:incomplete,complete',
            ], [
                'status.in' => 'The selected status is invalid. Valid statuses are: incomplete, complete',
                'status.required' => 'The status field is required.',
                'status.string' => 'The status must be a string.',
                'title.required' => 'The title field is required.',
                'title.string' => 'The title must be a string.',
                'title.max' => 'The title may not be greater than 255 characters.',
                'description.string' => 'The description must be a string.',
                'due_date.date' => 'The due date must be a valid date.',
            ]);

            $subTask = SubTask::create([
                'task_id' => $task->id,
                'title' => $request->input('title'),
                'description' => $request->input('description'),
                'due_date' => $request->input('due_date'),
                'status' => $request->input('status', 'incomplete'),
                'added_by' => $user->id,
            ]);

            return response()->json([
                'data' => [
                    'id' => $subTask->id,
                    'title' => $subTask->title,
                    'description' => $subTask->description,
                    'due_date' => $subTask->due_date,
                    'status' => $subTask->status,
                    'created_at' => $subTask->created_at,
                    'added_by' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ],
                'message' => 'Sub task added successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error adding sub task: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while adding the sub task.',
                'error' => [
                    'message' => 'An error occurred while adding the sub task.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get subtasks for a specific task
     */
    public function getSubTasks($id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to view this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view subtasks for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view subtasks for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $subtasks = $task->subtasks()->with([
                'assignedTo:id,name,email,image,designation,phone',
                'files:id,sub_task_id,filename,hashname,size,created_at,user_id',
                'files.user:id,name'
            ])->orderBy('created_at', 'desc')->get();

            $formattedSubtasks = $subtasks->map(function ($subtask) {
                return [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'description' => $subtask->description,
                    'status' => $subtask->status,
                    'due_date' => $subtask->due_date ? $subtask->due_date->format('Y-m-d H:i:s') : null,
                    'start_date' => $subtask->start_date ? $subtask->start_date->format('Y-m-d H:i:s') : null,
                    'created_at' => $subtask->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $subtask->updated_at->format('Y-m-d H:i:s'),
                    'completed_on' => $subtask->completed_on ? $subtask->completed_on->format('Y-m-d H:i:s') : null,
                    'assigned_to' => $subtask->assignedTo ? [
                        'id' => $subtask->assignedTo->id,
                        'name' => $subtask->assignedTo->name,
                        'email' => $subtask->assignedTo->email,
                        'image' => $subtask->assignedTo->image,
                        'image_url' => $subtask->assignedTo->image_url,
                    ] : null,
                    'files' => $subtask->files->map(function ($file) {
                        return [
                            'id' => $file->id,
                            'filename' => $file->filename,
                            'hashname' => $file->hashname,
                            'size' => $file->size,
                            'created_at' => $file->created_at->format('Y-m-d H:i:s'),
                            'uploaded_by' => $file->user ? [
                                'id' => $file->user->id,
                                'name' => $file->user->name,
                            ] : null,
                        ];
                    }),
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Subtasks retrieved successfully',
                'data' => $formattedSubtasks,
                'meta' => [
                    'total_subtasks' => $subtasks->count(),
                    'completed_subtasks' => $subtasks->where('status', 'complete')->count(),
                    'incomplete_subtasks' => $subtasks->where('status', 'incomplete')->count(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting subtasks: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving subtasks.',
                'error' => [
                    'message' => 'An error occurred while retrieving subtasks.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Add comment to task
     */
    public function addComment(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to comment on this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to comment on this task.',
                    'error' => [
                        'message' => 'You do not have permission to comment on this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $request->validate([
                'comment' => 'required|string',
            ]);

            $comment = TaskComment::create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'comment' => $request->input('comment'),
            ]);

            return response()->json([
                'data' => [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ],
                'message' => 'Comment added successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error adding task comment: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while adding the comment.',
                'error' => [
                    'message' => 'An error occurred while adding the comment.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get task comments
     */
    public function getComments($id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to view comments
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view comments for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view comments for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $comments = TaskComment::where('task_id', $task->id)
                ->with('user:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            $commentsData = $comments->map(function ($comment) {
                return [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at,
                    'user' => $comment->user ? [
                        'id' => $comment->user->id,
                        'name' => $comment->user->name,
                        'email' => $comment->user->email,
                    ] : null,
                ];
            });

            return response()->json([
                'data' => $commentsData,
                'total' => $comments->count(),
                'message' => 'Comments retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching task comments: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while fetching comments.',
                'error' => [
                    'message' => 'An error occurred while fetching comments.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Add note to task
     */
    public function addNote(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to add notes to this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to add notes to this task.',
                    'error' => [
                        'message' => 'You do not have permission to add notes to this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $request->validate([
                'note' => 'required|string',
            ]);

            $note = TaskNote::create([
                'task_id' => $task->id,
                'note' => $request->input('note'),
                'added_by' => $user->id,
                'user_id' => $user->id,
            ]);

            return response()->json([
                'data' => [
                    'id' => $note->id,
                    'note' => $note->note,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                    'added_by' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ],
                'message' => 'Note added successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error adding task note: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while adding the note.',
                'error' => [
                    'message' => 'An error occurred while adding the note.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get task notes
     */
    public function getNotes($id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to view notes
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view notes for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view notes for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $notes = TaskNote::where('task_id', $task->id)
                ->with('addedByUser:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            $notesData = $notes->map(function ($note) {
                return [
                    'id' => $note->id,
                    'task_id' => $note->task_id,
                    'note' => $note->note,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                    'user' => $note->addedByUser ? [
                        'id' => $note->addedByUser->id,
                        'name' => $note->addedByUser->name,
                        'email' => $note->addedByUser->email,
                    ] : null,
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Notes retrieved successfully',
                'data' => $notesData,
                'total' => $notes->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching task notes: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while fetching notes.',
                'error' => [
                    'message' => 'An error occurred while fetching notes.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get task history
     */
    public function getHistory($id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to view history
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view history for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view history for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $history = TaskHistory::where('task_id', $task->id)
                ->with('user:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            $historyData = $history->map(function ($item) {
                return [
                    'id' => $item->id,
                    'details' => $item->details,
                    'board_column_id' => $item->board_column_id,
                    'sub_task_id' => $item->sub_task_id,
                    'created_at' => $item->created_at,
                    'user' => $item->user ? [
                        'id' => $item->user->id,
                        'name' => $item->user->name,
                        'email' => $item->user->email,
                    ] : null,
                ];
            });

            return response()->json([
                'data' => $historyData,
                'total' => $history->count(),
                'message' => 'Task history retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching task history: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'An error occurred while fetching task history.',
                'error' => [
                    'message' => 'An error occurred while fetching task history.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get task timesheet
     */
    public function getTimesheet($id)
    {
        try {
            $task = Task::findOrFail($id);
            $user = auth()->user();

            // Check if user has permission to view timesheet
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'message' => 'You do not have permission to view timesheet for this task.',
                    'error' => [
                        'message' => 'You do not have permission to view timesheet for this task.',
                        'code' => 403
                    ]
                ], 403);
            }

            $timeLogs = ProjectTimeLog::where('task_id', $task->id)
                ->with(['user:id,name,email', 'breaks', 'activeBreak'])
                ->orderBy('start_time', 'desc')
                ->get();

            $timesheetData = $timeLogs->map(function ($log) {
                $breakMinutes = $log->breaks->sum('total_minutes');
                $totalMinutes = 0;

                if ($log->end_time) {
                    $grossMinutes = $log->start_time->diffInMinutes($log->end_time);
                    $totalMinutes = max(0, $grossMinutes - $breakMinutes);
                } else {
                    // For active timers, calculate current work time excluding current break if paused
                    $grossMinutes = ($log->activeBreak ? $log->activeBreak->start_time->diffInMinutes($log->start_time) : now()->diffInMinutes($log->start_time));
                    $totalMinutes = max(0, $grossMinutes - $breakMinutes);
                }

                $hours = floor($totalMinutes / 60);
                $minutes = $totalMinutes % 60;

                // Format dates to DD-MM-YYYY HH:MM format
                $startTimeFormatted = $log->start_time ? $log->start_time->format('d-m-Y H:i') : null;
                $endTimeFormatted = $log->end_time ? $log->end_time->format('d-m-Y H:i') : ($log->activeBreak ? 'Paused' : 'Active');

                // Format time display - show minutes if less than 60, otherwise show hours:minutes
                $timeDisplay = '';
                if ($totalMinutes < 60) {
                    $timeDisplay = $totalMinutes . 'm';
                } else {
                    $timeDisplay = sprintf('%dh %dm', $hours, $minutes);
                }

                $adjustedMinutesForEarnings = $log->end_time ? max(0, $log->start_time->diffInMinutes($log->end_time) - $breakMinutes) : 0;

                return [
                    'id' => $log->id,
                    'employee' => $log->user ? $log->user->name : 'Unknown',
                    'start_time' => $startTimeFormatted,
                    'end_time' => $endTimeFormatted,
                    'memo' => $log->memo ?: '',
                    'hours_logged' => $timeDisplay,
                    'total_minutes' => $totalMinutes,
                    'formatted_time' => sprintf('%02d:%02d', $hours, $minutes),
                    'hourly_rate' => $log->hourly_rate,
                    'earnings' => ($adjustedMinutesForEarnings / 60) * $log->hourly_rate,
                    'user' => $log->user ? [
                        'id' => $log->user->id,
                        'name' => $log->user->name,
                        'email' => $log->user->email,
                    ] : null,
                ];
            });

            $totalMinutes = 0;
            foreach ($timeLogs as $log) {
                $breakMinutes = $log->breaks->sum('total_minutes');
                if ($log->end_time) {
                    $grossMinutes = $log->start_time->diffInMinutes($log->end_time);
                    $totalMinutes += max(0, $grossMinutes - $breakMinutes);
                } else {
                    // For active timers, calculate current work time excluding current break if paused
                    if ($log->activeBreak) {
                        $grossMinutes = $log->start_time->diffInMinutes($log->activeBreak->start_time);
                    } else {
                        $grossMinutes = $log->start_time->diffInMinutes(now());
                    }
                    $totalMinutes += max(0, $grossMinutes - $breakMinutes);
                }
            }

            $totalHours = floor($totalMinutes / 60);
            $remainingMinutes = $totalMinutes % 60;

            return response()->json([
                'data' => $timesheetData,
                'summary' => [
                    'total_entries' => $timeLogs->count(),
                    'total_minutes' => $totalMinutes,
                    'total_formatted_time' => sprintf('%02d:%02d', $totalHours, $remainingMinutes),
                'total_earnings' => $timeLogs->sum(function ($log) {
                    if (!$log->end_time) return 0;
                    $grossMinutes = $log->start_time->diffInMinutes($log->end_time);
                    $breakMinutes = $log->breaks->sum('total_minutes');
                    $adjustedMinutes = max(0, $grossMinutes - $breakMinutes);
                    return ($adjustedMinutes / 60) * $log->hourly_rate;
                }),
                ],
                'message' => 'Task timesheet retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching task timesheet: ' . $e->getMessage());

            return response()->json([
                'message' => 'An error occurred while fetching task timesheet.',
                'error' => [
                    'message' => 'An error occurred while fetching task timesheet.',
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Get timer details for assigned tasks
     */
    public function getAssignedTasksTimerDetails(Request $request)
    {
        try {
            $user = auth()->user();

            // Get tasks assigned to the current user
            $assignedTasks = Task::whereHas('users', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['project:id,project_name', 'users:id,name,email,image,designation,phone'])
            ->where('status', '!=', 'completed')
            ->get();

            $tasksWithTimerDetails = [];

            foreach ($assignedTasks as $task) {
                // Get active timer for this task
                $activeTimer = ProjectTimeLog::where('task_id', $task->id)
                    ->where('user_id', $user->id)
                    ->whereNull('end_time')
                    ->with(['breaks' => function($query) {
                        $query->orderBy('start_time', 'desc');
                    }])
                    ->first();

                $timerDetails = null;
                if ($activeTimer) {
                    $totalBreakMinutes = $activeTimer->breaks->sum('total_minutes');

                    // Calculate current session time
                    $currentSessionMinutes = $activeTimer->start_time->diffInMinutes(now());

                    // Check if currently on break
                    $activeBreak = $activeTimer->breaks->whereNull('end_time')->first();
                    $isPaused = $activeBreak !== null;

                    $netWorkMinutes = $currentSessionMinutes - $totalBreakMinutes;

                    $timerDetails = [
                        'timer_id' => $activeTimer->id,
                        'start_time' => $activeTimer->start_time->format('d-m-Y H:i'),
                        'is_active' => true,
                        'is_paused' => $isPaused,
                        'current_session_minutes' => $currentSessionMinutes,
                        'total_break_minutes' => $totalBreakMinutes,
                        'net_work_minutes' => max(0, $netWorkMinutes),
                        'formatted_net_time' => $this->formatTime(max(0, $netWorkMinutes)),
                        'last_break' => $activeBreak ? [
                            'id' => $activeBreak->id,
                            'start_time' => $activeBreak->start_time->format('d-m-Y H:i'),
                            'reason' => $activeBreak->reason
                        ] : null,
                        'breaks_count' => $activeTimer->breaks->count()
                    ];
                }

                // Get recent timer history (last 5 entries)
                $recentTimers = ProjectTimeLog::where('task_id', $task->id)
                    ->where('user_id', $user->id)
                    ->whereNotNull('end_time')
                    ->with(['breaks'])
                    ->orderBy('end_time', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function($log) {
                        $breakMinutes = $log->breaks->sum('total_minutes');
                        $grossMinutes = $log->start_time->diffInMinutes($log->end_time);
                        $netMinutes = max(0, $grossMinutes - $breakMinutes);

                        return [
                            'id' => $log->id,
                            'start_time' => $log->start_time->format('d-m-Y H:i'),
                            'end_time' => $log->end_time->format('d-m-Y H:i'),
                            'net_minutes' => $netMinutes,
                            'formatted_time' => $this->formatTime($netMinutes),
                            'breaks_count' => $log->breaks->count(),
                            'memo' => $log->memo
                        ];
                    });

                $tasksWithTimerDetails[] = [
                    'task_id' => $task->id,
                    'task_name' => $task->heading,
                    'project_name' => $task->project ? $task->project->project_name : 'No Project',
                    'assigned_users' => $task->users->map(function($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email
                        ];
                    }),
                    'current_timer' => $timerDetails,
                    'recent_timers' => $recentTimers,
                    'has_active_timer' => $activeTimer !== null
                ];
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Assigned tasks timer details retrieved successfully',
                'data' => $tasksWithTimerDetails,
                'total_tasks' => count($tasksWithTimerDetails)
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching assigned tasks timer details: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while fetching timer details.',
                'error' => [
                    'message' => $e->getMessage(),
                    'code' => 500
                ]
            ], 500);
        }
    }

    /**
     * Helper method to format minutes into readable time format
     */
    private function formatTime($minutes)
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm', $hours, $mins);
        } else {
            return sprintf('%dm', $mins);
        }
    }

    /**
     * Delete task attachment
     */
    public function deleteAttachment(Request $request, $taskId, $attachmentId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to delete files from this task
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete files from this task.'
                ], 403);
            }

            $attachment = TaskFile::where('id', $attachmentId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Check if user can delete this specific attachment (owner or admin)
            if ($attachment->added_by !== $user->id && !$user->hasRole('admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only delete attachments you uploaded.'
                ], 403);
            }

            // Delete physical file if it exists
            if ($attachment->hashname && !$attachment->external_link) {
                $filePath = storage_path('app/public/' . TaskFile::FILE_PATH . '/' . $task->id . '/' . $attachment->hashname);
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }

            $attachment->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Attachment deleted successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting task attachment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the attachment.'
            ], 500);
        }
    }

    /**
     * Update subtask
     */
    public function updateSubTask(Request $request, $taskId, $subtaskId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to update subtasks
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update subtasks for this task.'
                ], 403);
            }

            $subtask = SubTask::where('id', $subtaskId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            $request->validate([
                'title' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'nullable|date',
                'start_date' => 'nullable|date',
                'status' => 'sometimes|in:incomplete,complete',
                'assigned_to' => 'nullable|exists:users,id'
            ]);

            $updateData = $request->only(['title', 'description', 'due_date', 'start_date', 'status', 'assigned_to']);
            $updateData['last_updated_by'] = $user->id;

            // Handle completion
            if ($request->has('status') && $request->status === 'complete' && $subtask->status !== 'complete') {
                $updateData['completed_on'] = now();
            } elseif ($request->has('status') && $request->status === 'incomplete') {
                $updateData['completed_on'] = null;
            }

            $subtask->update($updateData);

            // Load relationships for response
            $subtask->load(['assignedTo:id,name,email,image,designation,phone']);

            return response()->json([
                'status' => 'success',
                'message' => 'Subtask updated successfully.',
                'data' => [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'description' => $subtask->description,
                    'status' => $subtask->status,
                    'due_date' => $subtask->due_date,
                    'start_date' => $subtask->start_date,
                    'completed_on' => $subtask->completed_on,
                    'created_at' => $subtask->created_at,
                    'updated_at' => $subtask->updated_at,
                    'assigned_to' => $subtask->assignedTo ? [
                        'id' => $subtask->assignedTo->id,
                        'name' => $subtask->assignedTo->name,
                        'email' => $subtask->assignedTo->email,
                        'image' => $subtask->assignedTo->image,
                        'image_url' => $subtask->assignedTo->image_url,
                    ] : null,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating subtask: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating the subtask.'
            ], 500);
        }
    }

    /**
     * Delete subtask
     */
    public function deleteSubTask(Request $request, $taskId, $subtaskId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to delete subtasks
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete subtasks for this task.'
                ], 403);
            }

            $subtask = SubTask::where('id', $subtaskId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            $subtask->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Subtask deleted successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting subtask: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the subtask.'
            ], 500);
        }
    }

    /**
     * Toggle subtask completion status
     */
    public function toggleSubTaskComplete(Request $request, $taskId, $subtaskId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to update subtasks
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update subtasks for this task.'
                ], 403);
            }

            $subtask = SubTask::where('id', $subtaskId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Toggle status
            $newStatus = $subtask->status === 'complete' ? 'incomplete' : 'complete';
            $updateData = [
                'status' => $newStatus,
                'last_updated_by' => $user->id
            ];

            if ($newStatus === 'complete') {
                $updateData['completed_on'] = now();
            } else {
                $updateData['completed_on'] = null;
            }

            $subtask->update($updateData);

            // Load relationships for response
            $subtask->load(['assignedTo:id,name,email,image,designation,phone']);

            return response()->json([
                'status' => 'success',
                'message' => 'Subtask status updated successfully.',
                'data' => [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'description' => $subtask->description,
                    'status' => $subtask->status,
                    'due_date' => $subtask->due_date,
                    'start_date' => $subtask->start_date,
                    'completed_on' => $subtask->completed_on,
                    'created_at' => $subtask->created_at,
                    'updated_at' => $subtask->updated_at,
                    'assigned_to' => $subtask->assignedTo ? [
                        'id' => $subtask->assignedTo->id,
                        'name' => $subtask->assignedTo->name,
                        'email' => $subtask->assignedTo->email,
                        'image' => $subtask->assignedTo->image,
                        'image_url' => $subtask->assignedTo->image_url,
                    ] : null,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling subtask completion: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating the subtask status.'
            ], 500);
        }
    }

    /**
     * Update note
     */
    public function updateNote(Request $request, $taskId, $noteId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to update notes
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update notes for this task.'
                ], 403);
            }

            $note = TaskNote::where('id', $noteId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Check if user can update this specific note (owner or admin)
            if ($note->added_by !== $user->id && !$user->hasRole('admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only update notes you created.'
                ], 403);
            }

            $request->validate([
                'note' => 'required|string'
            ]);

            $note->update([
                'note' => $request->note,
                'last_updated_by' => $user->id
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Note updated successfully.',
                'data' => [
                    'id' => $note->id,
                    'note' => $note->note,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating note: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating the note.'
            ], 500);
        }
    }

    /**
     * Delete note
     */
    public function deleteNote(Request $request, $taskId, $noteId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to delete notes
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete notes for this task.'
                ], 403);
            }

            $note = TaskNote::where('id', $noteId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Check if user can delete this specific note (owner or admin)
            if ($note->added_by !== $user->id && !$user->hasRole('admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only delete notes you created.'
                ], 403);
            }

            $note->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Note deleted successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting note: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the note.'
            ], 500);
        }
    }

    /**
     * Update comment
     */
    public function updateComment(Request $request, $taskId, $commentId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to update comments
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update comments for this task.'
                ], 403);
            }

            $comment = TaskComment::where('id', $commentId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Check if user can update this specific comment (owner or admin)
            if ($comment->user_id !== $user->id && !$user->hasRole('admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only update comments you created.'
                ], 403);
            }

            $request->validate([
                'comment' => 'required|string'
            ]);

            $comment->update([
                'comment' => $request->comment,
                'last_updated_by' => $user->id
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Comment updated successfully.',
                'data' => [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at,
                    'updated_at' => $comment->updated_at,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating comment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating the comment.'
            ], 500);
        }
    }

    /**
     * Delete comment
     */
    public function deleteComment(Request $request, $taskId, $commentId)
    {
        try {
            $task = Task::findOrFail($taskId);
            $user = auth()->user();

            // Check if user has permission to delete comments
            if (!$this->canUserAccessTask($user, $task)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete comments for this task.'
                ], 403);
            }

            $comment = TaskComment::where('id', $commentId)
                ->where('task_id', $taskId)
                ->firstOrFail();

            // Check if user can delete this specific comment (owner or admin)
            if ($comment->user_id !== $user->id && !$user->hasRole('admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only delete comments you created.'
                ], 403);
            }

            $comment->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Comment deleted successfully.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting comment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the comment.'
            ], 500);
        }
    }

    public function mapMarkers(Request $request)
    {
        try {
            $user = Auth::user();

            $query = Task::with([
                'project:id,project_name,project_short_code',
                'boardColumn:id,column_name,label_color',
                'users:id,name,email,image,designation',
                'files:id,task_id,filename,size,extension',
                'timeLogged' => function($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->whereNotNull('end_time')
                      ->with('breaks')
                      ->latest();
                }
            ])->where(function($q) {
                $q->whereNotNull('latitude')
                  ->whereNotNull('longitude')
                  ->where('latitude', '!=', 0)
                  ->where('longitude', '!=', 0);
            });

            if (!$user->is_superadmin) {
                $query->where('company_id', $user->company_id);
            }

            if ($request->has('location_required') && $request->location_required) {
                $query->where('location_required', 1);
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('priority')) {
                $query->where('priority', $request->priority);
            }

            if ($request->has('project_id')) {
                $query->where('project_id', $request->project_id);
            }

            if ($request->has('start_date') && $request->has('end_date')) {
                $startDate = $request->start_date;
                $endDate = $request->end_date;
                $query->whereHas('timeLogged', function($timeLogQuery) use ($startDate, $endDate, $user) {
                    $timeLogQuery->where('user_id', $user->id)
                                ->whereBetween('start_time', [$startDate, $endDate]);
                });
            }

            $tasks = $query->get();

            $mapMarkers = [];

            foreach ($tasks as $task) {
                $totalTimeSpent = 0;
                $lastActivity = null;

                foreach ($task->timeLogged as $timeLog) {
                    if ($timeLog->end_time && $timeLog->start_time) {
                        $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->end_time);
                        $breakMinutes = ($timeLog->breaks && $timeLog->breaks->count() > 0) ? $timeLog->breaks->sum('total_minutes') : 0;
                        $totalTimeSpent += max(0, $grossMinutes - $breakMinutes);

                        if (!$lastActivity || $timeLog->end_time > $lastActivity) {
                            $lastActivity = $timeLog->end_time;
                        }
                    }
                }

                $assignedUsersData = [];
                $userLocationOrTimerFlag = 0;
                $activeUserMentions = [];

                foreach ($task->users as $assignedUser) {
                    $hasLocationOrTimer = 0;

                    $latestAttendance = Attendance::where('user_id', $assignedUser->id)
                        ->whereDate('clock_in_time', today())
                        ->latest('clock_in_time')
                        ->first();

                    if ($latestAttendance && !is_null($latestAttendance->latitude) && !is_null($latestAttendance->longitude)) {
                        $hasLocationOrTimer = 1;
                    }

                    if (!$hasLocationOrTimer) {
                        $activeTimer = ProjectTimeLog::where('task_id', $task->id)
                            ->where('user_id', $assignedUser->id)
                            ->whereNull('end_time')
                            ->first();

                        if ($activeTimer) {
                            $hasLocationOrTimer = 1;
                        }
                    }

                    if ($hasLocationOrTimer) {
                        $userLocationOrTimerFlag = 1;
                        $activeUserMentions[] = $assignedUser->name;
                    }

                    $assignedUsersData[] = [
                        'id' => $assignedUser->id,
                        'name' => $assignedUser->name,
                        'email' => $assignedUser->email,
                        'image' => $assignedUser->image,
                        'designation' => $assignedUser->designation,
                        'has_location_or_timer' => $hasLocationOrTimer
                    ];
                }

                $mapMarkers[] = [
                    'id' => $task->id,
                    'heading' => $task->heading,
                    'description' => $task->description,
                    'latitude' => (float) $task->latitude,
                    'longitude' => (float) $task->longitude,
                    'project' => $task->project ? [
                        'id' => $task->project->id,
                        'name' => $task->project->project_name,
                        'short_code' => $task->project->project_short_code
                    ] : null,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'location_required' => (bool) $task->location_required,
                    'due_date' => $task->due_date ? $task->due_date->format('Y-m-d') : null,
                    'assigned_users' => $assignedUsersData,
                    'user_location_or_timer_flag' => $userLocationOrTimerFlag,
                    'active_user_mentions' => implode(', ', $activeUserMentions) ?: null,
                    'stats' => [
                        'total_files' => $task->files->count(),
                        'total_time_spent_minutes' => $totalTimeSpent,
                        'total_time_spent_formatted' => $this->formatTime($totalTimeSpent),
                        'last_activity' => $lastActivity ? $lastActivity->format('d-m-Y H:i') : null
                    ],
                    'marker_type' => $task->status === 'completed' ? 'completed' : ($task->priority === 'high' ? 'high_priority' : 'normal'),
                    'board_column' => $task->boardColumn ? [
                        'id' => $task->boardColumn->id,
                        'name' => $task->boardColumn->column_name,
                        'color' => $task->boardColumn->label_color
                    ] : null
                ];
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Map markers retrieved successfully',
                'data' => $mapMarkers,
                'total_markers' => count($mapMarkers),
                'user_id' => $user->id
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving task map markers: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve map markers: ' . $e->getMessage()
            ], 500);
        }
    }

    public function mapMarkersDebug(Request $request)
    {
        try {
            $user = Auth::user();

            $totalTasks = Task::count();
            $tasksWithLocation = Task::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('latitude', '!=', 0)
                ->where('longitude', '!=', 0)
                ->count();

            $sampleTasks = Task::select('id', 'heading', 'latitude', 'longitude', 'company_id')
                ->limit(5)
                ->get();

            $tasksWithLocationData = Task::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('latitude', '!=', 0)
                ->where('longitude', '!=', 0)
                ->select('id', 'heading', 'latitude', 'longitude')
                ->limit(10)
                ->get();

            return response()->json([
                'status' => 'debug',
                'message' => 'Debug information for map markers',
                'data' => [
                    'total_tasks' => $totalTasks,
                    'tasks_with_valid_location' => $tasksWithLocation,
                    'user_company_id' => $user->company_id,
                    'user_is_superadmin' => $user->is_superadmin,
                    'sample_tasks' => $sampleTasks,
                    'tasks_with_location_data' => $tasksWithLocationData
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in map markers debug: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Debug error: ' . $e->getMessage()
            ], 500);
        }
    }
}
