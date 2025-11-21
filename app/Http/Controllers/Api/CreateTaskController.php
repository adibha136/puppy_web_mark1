<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateTaskRequest;
use App\Models\Task;
use App\Models\TaskUser;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateTaskController extends Controller
{
    /**
     * Create a new task.
     *
     * @param  \App\Http\Requests\Api\CreateTaskRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(CreateTaskRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->except('assigned_to');

            // Map request fields to database fields
            $data['heading'] = $data['title'];
            unset($data['title']);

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

            // Set default values for optional fields
            if (!isset($data['priority'])) {
                $data['priority'] = 'medium';
            }
            
            if (!isset($data['status'])) {
                $data['status'] = 'pending';
            }

            // Handle boolean fields
            $data['is_private'] = $data['is_private'] ?? 0;
            $data['billable'] = $data['is_billable'] ?? 0;
            unset($data['is_billable']);
            
            // Handle signature and location requirement checkboxes
            $data['client_signature'] = $data['client_signature'] ?? 0;
            $data['location_required'] = $data['location_required'] ?? 0;

            // Handle repeat fields
            $data['repeat'] = $data['repeat'] ?? 0;
            if ($data['repeat'] == 1) {
                $data['repeat_type'] = 'daily'; // Default repeat type
                $data['repeat_complete'] = 0;
                $data['repeat_count'] = 0;
                $data['repeat_cycles'] = $data['cycles'] ?? null;
                $data['repeat_every'] = $data['repeat_every'] ?? 1;
            }

            // Handle task category
            if (isset($data['task_category'])) {
                // You might want to create or find a task category here
                // For now, we'll store it as a string or handle it differently
                // This depends on your task_category implementation
            }
            unset($data['task_category']);

            // Handle milestones
            if (isset($data['milestones'])) {
                // You might want to create or find milestones here
                // For now, we'll store it as a string or handle it differently
                // This depends on your milestones implementation
            }
            unset($data['milestones']);

            // Handle label
            if (isset($data['label'])) {
                // You might want to create or find a label here
                // For now, we'll store it as a string or handle it differently
                // This depends on your label implementation
            }
            unset($data['label']);

            if ($project->geolocation_id) {
                $data['geolocation_id'] = $project->geolocation_id;
            }
            if ($project->latitude) {
                $data['latitude'] = $project->latitude;
            }
            if ($project->longitude) {
                $data['longitude'] = $project->longitude;
            }
            if ($project->location_name) {
                $data['location_name'] = $project->location_name;
            }

            $task = Task::create($data);

            // Add task users if provided
            if ($request->has('assigned_to') && is_array($request->assigned_to)) {
                foreach ($request->assigned_to as $userId) {
                    TaskUser::create([
                        'task_id' => $task->id,
                        'user_id' => $userId,
                        'added_by' => $user->id,
                    ]);
                }
            }

            // Add creator as assignee if not specified
            if (!$request->has('assigned_to') || !in_array($user->id, $request->assigned_to)) {
                TaskUser::create([
                    'task_id' => $task->id,
                    'user_id' => $user->id,
                    'added_by' => $user->id,
                ]);
            }

            DB::commit();

            // Load relationships for response
            $task->load([
                'project:id,project_name,project_short_code',
                'category:id,category_name',
                'boardColumn:id,column_name',
                'milestone:id,title',
                'users:id,name,email,image',
                'labels' => function ($query) {
                    $query->select('task_label_list.id as id', 'label_name');
                },
                'createBy:id,name,email',
                'addedByUser:id,name,email',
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
     * Format task data for response.
     *
     * @param \App\Models\Task $task
     * @param \App\Models\User $user
     * @return array
     */
    private function formatTaskData($task, $user)
    {
        return [
            'id' => $task->id,
            'title' => $task->heading,
            'description' => $task->description,
            'project_id' => $task->project_id,
            'project' => $task->project ? $task->project->project_name : null,
            'project_short_code' => $task->project ? $task->project->project_short_code : null,
            'start_date' => $task->start_date ? $task->start_date->format('Y-m-d') : null,
            'due_date' => $task->due_date ? $task->due_date->format('Y-m-d') : null,
            'priority' => $task->priority,
            'status' => $task->status,
            'assigned_to' => $task->users->pluck('id')->toArray(),
            'assignees' => $task->users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'image' => $user->image,
                ];
            })->toArray(),
            'is_private' => $task->is_private,
            'is_billable' => $task->billable,
            'repeat' => $task->repeat,
            'repeat_every' => $task->repeat_every,
            'cycles' => $task->repeat_cycles,
            'client_signature' => $task->client_signature,
            'location_required' => $task->location_required,
            'latitude' => $task->latitude,
            'longitude' => $task->longitude,
            'created_at' => $task->created_at,
            'updated_at' => $task->updated_at,
        ];
    }
}
