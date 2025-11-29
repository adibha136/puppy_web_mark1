<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProjectRequest;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    /**
     * Display a listing of projects.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = Project::with([
                'category:id,category_name',
                'client:id,name,email',
                'projectAdmin:id,name,email,designation,image',
                'currency:id,currency_symbol',
                'members.user:id,name,email,designation,image,phone',
                'tasks:id,heading,status,priority,due_date',
                'milestones:id,title,status,deadline'
            ]);

            // Filter by status
            if ($request->has('status') && $request->status !== '') {
                $query->where('status', $request->status);
            }

            // Filter by category
            if ($request->has('category_id') && $request->category_id !== '') {
                $query->where('category_id', $request->category_id);
            }

            // Filter by date range
            if ($request->has('start_date') && $request->start_date !== '') {
                $query->whereDate('start_date', '>=', $request->start_date);
            }
            if ($request->has('end_date') && $request->end_date !== '') {
                $query->whereDate('start_date', '<=', $request->end_date);
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('project_name', 'like', "%{$search}%")
                      ->orWhere('project_summary', 'like', "%{$search}%")
                      ->orWhere('project_short_code', 'like', "%{$search}%");
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            // Apply permissions filtering
            $this->applyPermissionFilters($query, $user);

            $projects = $query->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $formattedProjects = $projects->getCollection()->map(function ($project) use ($user) {
                return $this->formatProjectData($project, $user);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Projects retrieved successfully',
                'data' => $formattedProjects,
                'pagination' => [
                    'total' => $projects->total(),
                    'per_page' => $projects->perPage(),
                    'current_page' => $projects->currentPage(),
                    'last_page' => $projects->lastPage(),
                    'from' => $projects->firstItem(),
                    'to' => $projects->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get projects error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve projects: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created project.
     *
     * @param  \App\Http\Requests\Api\ProjectRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(ProjectRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->except('users', 'members', 'labels');
            
            // Add company_id if not present
            if (!isset($data['company_id'])) {
                $data['company_id'] = $user->company_id;
            }
            
            // Add user_id if not present
            if (!isset($data['added_by'])) {
                $data['added_by'] = $user->id;
            }
            
            // Generate project short code if not provided
            if (empty($data['project_short_code'])) {
                $data['project_short_code'] = $this->generateProjectShortCode();
            }

            $project = Project::create($data);

            // Add project members if provided
            $members = $request->input('members') ?? $request->input('users');
            if ($members && is_array($members)) {
                foreach ($members as $userId) {
                    ProjectMember::create([
                        'project_id' => $project->id,
                        'user_id' => $userId,
                        'added_by' => $user->id,
                    ]);
                }
            }

            // Add creator as project admin if not specified
            if (!$request->has('project_admin') || $request->project_admin === null) {
                $project->update(['project_admin' => $user->id]);
                
                // Add creator as member
                ProjectMember::firstOrCreate([
                    'project_id' => $project->id,
                    'user_id' => $user->id,
                ]);
            }

            DB::commit();

            // Load relationships for response
            $project->load([
                'category:id,category_name',
                'client:id,name,email',
                'projectAdmin:id,name,email,designation,image',
                'currency:id,currency_symbol',
                'members.user:id,name,email,designation,image,phone',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Project created successfully',
                'data' => $this->formatProjectData($project, $user)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create project error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified project.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $project = Project::with([
                'category:id,category_name',
                'client:id,name,email',
                'projectAdmin:id,name,email,designation,image',
                'currency:id,currency_symbol',
                'members.user:id,name,email,designation,image,phone',
                'tasks:id,heading,status,priority,due_date,completed_on,taskboard_column_id',
                'tasks.category:id,category_name',
                'tasks.labels:id,label_name,color',
                'tasks.users:id,name,email',
                'tasks.timeLogged:id,start_time,end_time,total_hours,memo',
                'milestones:id,title,status,deadline,completed_on,description',
                'files:id,filename,size,added_by,created_at',
                'files.uploadedBy:id,name,email',
                'times:id,start_time,end_time,total_hours,memo,task_id',
                'times.task:id,heading',
                'discussions:id,message,created_at,updated_by',
                'discussions.user:id,name,email',
                'discussions.replies:id,message,created_at,updated_by,user_id',
                'discussions.replies.user:id,name,email',
                'labels:id,label_name,color',
                'company:id,name,address'
            ])->findOrFail($id);

            // Check if user has permission to view this project
            if (!$this->canViewProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this project'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Project retrieved successfully',
                'data' => $this->formatProjectData($project, $user, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get project error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified project.
     *
     * @param  \App\Http\Requests\Api\ProjectRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(ProjectRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to update this project
            if (!$this->canEditProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this project'
                ], 403);
            }

            $data = $request->except('users', 'members', 'labels');

            // Update project
            $project->update($data);

            // Update project members if provided
            $members = $request->input('members') ?? $request->input('users');
            if ($members) {
                // Remove existing members
                ProjectMember::where('project_id', $project->id)->delete();
                
                // Add new members
                if (is_array($members)) {
                    foreach ($members as $userId) {
                        ProjectMember::create([
                            'project_id' => $project->id,
                            'user_id' => $userId,
                            'added_by' => $user->id,
                        ]);
                    }
                }
            }

            DB::commit();

            // Load relationships for response
            $project->load([
                'category:id,category_name',
                'client:id,name,email',
                'projectAdmin:id,name,email,designation,image',
                'currency:id,currency_symbol',
                'members.user:id,name,email,designation,image,phone',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Project updated successfully',
                'data' => $this->formatProjectData($project, $user)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update project error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified project.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to delete this project
            if (!$this->canDeleteProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete this project'
                ], 403);
            }

            $project->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Project deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete project error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project statistics and summary.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats($id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to view this project
            if (!$this->canViewProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this project'
                ], 403);
            }

            $stats = [
                'total_tasks' => $project->tasks()->count(),
                'completed_tasks' => $project->tasks()->where('board_column_id', function($query) {
                    $query->select('id')->from('taskboard_columns')->where('column_name', 'Completed');
                })->count(),
                'overdue_tasks' => $project->tasks()->where('due_date', '<', now())->where('status', '!=', 'completed')->count(),
                'total_members' => $project->members()->count(),
                'total_hours_logged' => $project->times()->sum('total_hours'),
                'project_budget' => $project->project_budget,
                'hours_allocated' => $project->hours_allocated,
                'completion_percent' => $project->completion_percent,
                'status' => $project->status,
                'deadline' => $project->deadline,
                'start_date' => $project->start_date,
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Project statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Get project stats error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update project status and completion percentage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to update this project
            if (!$this->canEditProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this project'
                ], 403);
            }

            $request->validate([
                'status' => 'required|string|in:not started,in progress,on hold,finished,canceled',
                'completion_percent' => 'required|integer|min:0|max:100',
            ]);

            $project->update([
                'status' => $request->status,
                'completion_percent' => $request->completion_percent,
                'last_updated_by' => $user->id,
            ]);

            // Auto-update project status based on completion percentage
            if ($request->completion_percent == 100 && $project->status != 'finished') {
                $project->update(['status' => 'finished']);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Project status updated successfully',
                'data' => $this->formatProjectData($project, $user)
            ]);

        } catch (\Exception $e) {
            Log::error('Update project status error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update project status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project members.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function members($id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to view this project
            if (!$this->canViewProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this project'
                ], 403);
            }

            $members = $project->members()->with('user:id,name,email,designation,image,phone')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Project members retrieved successfully',
                'data' => $members->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'user_id' => $member->user_id,
                        'user' => $member->user,
                        'added_by' => $member->added_by,
                        'created_at' => $member->created_at,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get project members error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project members: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project assignment details including who assigned the project and to whom
     */
    public function assignmentDetails(Request $request)
    {
        try {
            $user = Auth::user();

            // Get projects based on user permissions
            $query = Project::with([
                'members.user:id,name,email,designation,image,phone',
                'members' => function($query) {
                    $query->with('addedBy:id,name,email');
                },
                'client:id,name',
                'category:id,category_name',
                'geolocation:id,location_name,latitude,longitude'
            ]);

            // Filter based on user permissions
            if (!$user->is_superadmin) {
                if ($user->permission('view_project') === 'owned') {
                    $query->where('added_by', $user->id);
                } elseif ($user->permission('view_project') === 'both') {
                    $query->where(function($q) use ($user) {
                        $q->where('added_by', $user->id)
                          ->orWhereHas('members', function($memberQuery) use ($user) {
                              $memberQuery->where('user_id', $user->id);
                          });
                    });
                } elseif ($user->permission('view_project') === 'added') {
                    $query->whereHas('members', function($memberQuery) use ($user) {
                        $memberQuery->where('user_id', $user->id);
                    });
                }
                // If permission is 'all', no additional filtering needed
            }

            // Apply filters
            if ($request->has('status') && !empty($request->status)) {
                $query->where('status', $request->status);
            }

            if ($request->has('client_id') && !empty($request->client_id)) {
                $query->where('client_id', $request->client_id);
            }

            if ($request->has('category_id') && !empty($request->category_id)) {
                $query->where('category_id', $request->category_id);
            }

            $projects = $query->paginate(15);

            $projectDetails = $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'project_name' => $project->project_name,
                    'status' => $project->status,
                    'start_date' => $project->start_date,
                    'deadline' => $project->deadline,
                    'client' => $project->client ? [
                        'id' => $project->client->id,
                        'name' => $project->client->name
                    ] : null,
                    'category' => $project->category ? [
                        'id' => $project->category->id,
                        'name' => $project->category->category_name
                    ] : null,
                    'geolocation' => $project->geolocation ? [
                        'id' => $project->geolocation->id,
                        'location_name' => $project->geolocation->location_name,
                        'latitude' => $project->geolocation->latitude,
                        'longitude' => $project->geolocation->longitude
                    ] : null,
                    'assigned_by' => $project->added_by ? [
                        'id' => $project->added_by,
                        'name' => $project->creator ? $project->creator->name : 'Unknown',
                        'assigned_at' => $project->created_at->format('d-m-Y H:i')
                    ] : null,
                    'assigned_members' => $project->members->map(function ($member) {
                        return [
                            'id' => $member->id,
                            'user' => [
                                'id' => $member->user->id,
                                'name' => $member->user->name,
                                'email' => $member->user->email,
                                'designation' => $member->user->designation
                            ],
                            'assigned_by' => $member->addedBy ? [
                                'id' => $member->addedBy->id,
                                'name' => $member->addedBy->name,
                                'email' => $member->addedBy->email
                            ] : null,
                            'assigned_at' => $member->created_at->format('d-m-Y H:i'),
                            'hourly_rate' => $member->hourly_rate
                        ];
                    }),
                    'total_members' => $project->members->count(),
                    'created_at' => $project->created_at->format('d-m-Y H:i'),
                    'updated_at' => $project->updated_at->format('d-m-Y H:i')
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Project assignment details retrieved successfully',
                'data' => $projectDetails,
                'pagination' => [
                    'total' => $projects->total(),
                    'per_page' => $projects->perPage(),
                    'current_page' => $projects->currentPage(),
                    'last_page' => $projects->lastPage(),
                    'from' => $projects->firstItem(),
                    'to' => $projects->lastItem()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get project assignment details error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project assignment details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add member to project.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function addMember(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to update this project
            if (!$this->canEditProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this project'
                ], 403);
            }

            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);

            // Check if user is already a member
            $existingMember = ProjectMember::where('project_id', $project->id)
                ->where('user_id', $request->user_id)
                ->first();

            if ($existingMember) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User is already a member of this project'
                ], 422);
            }

            ProjectMember::create([
                'project_id' => $project->id,
                'user_id' => $request->user_id,
                'added_by' => $user->id,
                'company_id' => $user->company_id,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Member added to project successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Add project member error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add member to project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove member from project.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeMember(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $project = Project::findOrFail($id);

            // Check if user has permission to update this project
            if (!$this->canEditProject($project, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this project'
                ], 403);
            }

            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);

            $member = ProjectMember::where('project_id', $project->id)
                ->where('user_id', $request->user_id)
                ->first();

            if (!$member) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User is not a member of this project'
                ], 404);
            }

            $member->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Member removed from project successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Remove project member error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove member from project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project categories.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function categories()
    {
        try {
            $categories = ProjectCategory::select('id', 'category_name')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('category_name')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Project categories retrieved successfully',
                'data' => $categories
            ]);

        } catch (\Exception $e) {
            Log::error('Get project categories error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get simplified project list with status, task category, labels, and priority.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function projectList(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Start with basic query
            $query = Project::query();

            // Filter by status
            if ($request->has('status') && $request->status !== '') {
                $query->where('status', $request->status);
            }

            // Filter by category
            if ($request->has('category_id') && $request->category_id !== '') {
                $query->where('category_id', $request->category_id);
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('project_name', 'like', "%{$search}%")
                      ->orWhere('project_summary', 'like', "%{$search}%")
                      ->orWhere('project_short_code', 'like', "%{$search}%");
                });
            }

            // Apply permissions filtering
            $this->applyPermissionFilters($query, $user);

            // Load relationships after applying filters
            $query->with([
                'category:id,category_name',
                'tasks:id,project_id,heading,status,priority,task_category_id',
                'tasks.category:id,category_name',
                'tasks.labels:id,label_name,color',
                'members.user:id,name,email,image'
            ]);

            $projects = $query->orderBy('created_at', 'desc')->get();

            $formattedProjects = $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'project_name' => $project->project_name,
                    'project_summary' => $project->project_summary,
                    'project_short_code' => $project->project_short_code,
                    'status' => $project->status,
                    'completion_percent' => $project->completion_percent,
                    'start_date' => $project->start_date ? $project->start_date->format('Y-m-d') : null,
                    'deadline' => $project->deadline ? $project->deadline->format('Y-m-d') : null,
                    'task_category' => ($project->tasks ?? collect())->pluck('category.category_name')->unique()->filter()->values(),
                    'labels' => ($project->tasks ?? collect())->flatMap(function($task) {
                        return $task->labels ?? collect();
                    })->unique('id')->map(function ($label) {
                        return [
                            'id' => $label->id,
                            'label_name' => $label->label_name,
                            'color' => $label->color,
                        ];
                    })->values(),
                    'priorities' => ($project->tasks ?? collect())->pluck('priority')->unique()->filter()->values(),
                    'task_count' => ($project->tasks ?? collect())->count(),
                    'members' => ($project->members ?? collect())->map(function ($member) {
                        return [
                            'id' => $member->id,
                            'user_id' => $member->user_id,
                            'user' => $member->user ? [
                                'id' => $member->user->id,
                                'name' => $member->user->name,
                                'email' => $member->user->email,
                                'image' => $member->user->image,
                            ] : null,
                            'added_by' => $member->added_by,
                            'created_at' => $member->created_at,
                        ];
                    })->values(),
                    'created_at' => $project->created_at,
                    'updated_at' => $project->updated_at,
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Project list retrieved successfully',
                'data' => $formattedProjects
            ]);

        } catch (\Exception $e) {
            Log::error('Get project list error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'user_id' => $user ? $user->id : null,
                'request_params' => $request->all()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apply permission filters to project query.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User $user
     * @return void
     */
    private function applyPermissionFilters($query, $user)
    {
        // Check if user is authenticated and has valid permissions
        if (!$user || !auth()->check()) {
            // If no authenticated user, only show public projects
            $query->where('public', 1);
            return;
        }

        try {
            $viewPermission = $user->permission('view_projects');
            
            // Handle null or empty permission
            if (!$viewPermission || !in_array($viewPermission, ['all', 'added', 'owned', 'both'])) {
                $viewPermission = 'all'; // Default to 'all' if permission is not set or invalid
            }
            
            if ($viewPermission === 'added') {
                $query->where(function($q) use ($user) {
                    $q->where('added_by', $user->id)
                      ->orWhere('public', 1);
                });
            } elseif ($viewPermission === 'owned') {
                $query->where(function($q) use ($user) {
                    $q->whereHas('members', function($subQ) use ($user) {
                        $subQ->where('user_id', $user->id);
                    })->orWhere('public', 1);
                });
            } elseif ($viewPermission === 'both') {
                $query->where(function($q) use ($user) {
                    $q->where('added_by', $user->id)
                      ->orWhereHas('members', function($subQ) use ($user) {
                          $subQ->where('user_id', $user->id);
                      })
                      ->orWhere('public', 1);
                });
            }
            // If 'all' permission, no filtering needed
        } catch (\Exception $e) {
            Log::error('Permission filter error: ' . $e->getMessage());
            // On error, default to showing only public projects for safety
            $query->where('public', 1);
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
     * Check if user can edit project.
     *
     * @param \App\Models\Project $project
     * @param \App\Models\User $user
     * @return bool
     */
    private function canEditProject($project, $user)
    {
        $editPermission = $user->permission('edit_projects');
        
        if ($editPermission === 'all') return true;
        if ($editPermission === 'added' && $project->added_by === $user->id) return true;
        if ($editPermission === 'owned' && $project->members()->where('user_id', $user->id)->exists()) return true;
        if ($editPermission === 'both' && ($project->added_by === $user->id || $project->members()->where('user_id', $user->id)->exists())) return true;
        if ($project->project_admin === $user->id) return true;
        
        return false;
    }

    /**
     * Check if user can delete project.
     *
     * @param \App\Models\Project $project
     * @param \App\Models\User $user
     * @return bool
     */
    private function canDeleteProject($project, $user)
    {
        $deletePermission = $user->permission('delete_projects');
        
        if ($deletePermission === 'all') return true;
        if ($deletePermission === 'added' && $project->added_by === $user->id) return true;
        if ($deletePermission === 'owned' && $project->members()->where('user_id', $user->id)->exists()) return true;
        if ($deletePermission === 'both' && ($project->added_by === $user->id || $project->members()->where('user_id', $user->id)->exists())) return true;
        if ($project->project_admin === $user->id) return true;
        
        return false;
    }

    /**
     * Generate project short code.
     *
     * @return string
     */
    private function generateProjectShortCode()
    {
        $lastProject = Project::orderBy('id', 'desc')->first();
        $lastNumber = $lastProject ? intval(substr($lastProject->project_short_code, -3)) : 0;
        $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        return 'PRJ' . $newNumber;
    }

    /**
     * Format project data for response.
     *
     * @param \App\Models\Project $project
     * @param \App\Models\User $user
     * @param bool $detailed
     * @return array
     */
    private function formatProjectData($project, $user, $detailed = false)
    {
        $data = [
            'id' => $project->id,
            'project_name' => $project->project_name,
            'project_summary' => $project->project_summary,
            'project_short_code' => $project->project_short_code,
            'start_date' => $project->start_date ? $project->start_date->format('Y-m-d') : null,
            'deadline' => $project->deadline ? $project->deadline->format('Y-m-d') : null,
            'status' => $project->status,
            'completion_percent' => $project->completion_percent,
            'project_budget' => $project->project_budget,
            'hours_allocated' => $project->hours_allocated,
            'public' => $project->public,
            'client_access' => $project->client_access,
            'added_by' => $project->added_by,
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
            'location' => [
                'latitude' => $project->latitude,
                'longitude' => $project->longitude,
                'location_name' => $project->location_name,
            ],
        ];

        if ($detailed) {
            // Enhanced category information
            $data['category'] = $project->category ? [
                'id' => $project->category->id,
                'category_name' => $project->category->category_name,
            ] : null;
            
            // Enhanced client information
            $data['client'] = $project->client ? [
                'id' => $project->client->id,
                'name' => $project->client->name,
                'email' => $project->client->email,
                'phone' => $project->client->phone ?? null,
                'address' => $project->client->address ?? null,
            ] : null;
            
            // Enhanced project admin information
            $data['project_admin'] = $project->projectAdmin ? [
                'id' => $project->projectAdmin->id,
                'name' => $project->projectAdmin->name,
                'email' => $project->projectAdmin->email,
                'designation' => $project->projectAdmin->designation ?? null,
                'image' => $project->projectAdmin->image ?? null,
                'image_url' => $project->projectAdmin->image_url ?? null,
            ] : null;
            
            // Enhanced currency information
            $data['currency'] = $project->currency ? [
                'id' => $project->currency->id,
                'currency_symbol' => $project->currency->currency_symbol,
                'currency_name' => $project->currency->currency_name ?? null,
            ] : null;
            
            // Enhanced members information
            $data['members'] = ($project->members ?? collect())->map(function ($member) {
                return [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'user' => $member->user ? [
                        'id' => $member->user->id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                        'designation' => $member->user->designation ?? null,
                        'image' => $member->user->image ?? null,
                        'image_url' => $member->user->image_url ?? null,
                        'phone' => $member->user->phone ?? null,
                    ] : null,
                    'added_by' => $member->added_by,
                    'created_at' => $member->created_at,
                ];
            })->values();
            
            // Enhanced tasks information
            $data['tasks'] = ($project->tasks ?? collect())->map(function ($task) {
                return [
                    'id' => $task->id,
                    'heading' => $task->heading,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'due_date' => $task->due_date ? $task->due_date->format('Y-m-d') : null,
                    'completed_on' => $task->completed_on ? $task->completed_on->format('Y-m-d') : null,
                    'taskboard_column_id' => $task->taskboard_column_id,
                    'category' => $task->category ? [
                        'id' => $task->category->id,
                        'category_name' => $task->category->category_name,
                    ] : null,
                    'labels' => ($task->labels ?? collect())->map(function ($label) {
                        return [
                            'id' => $label->id,
                            'label_name' => $label->label_name,
                            'color' => $label->color,
                        ];
                    })->values(),
                    'assigned_to' => ($task->users ?? collect())->first() ? [
                        'id' => $task->users->first()->id,
                        'name' => $task->users->first()->name,
                        'email' => $task->users->first()->email,
                    ] : null,
                    'times' => ($task->timeLogged ?? collect())->map(function ($time) {
                        return [
                            'id' => $time->id,
                            'start_time' => $time->start_time,
                            'end_time' => $time->end_time,
                            'total_hours' => $time->total_hours,
                            'description' => $time->memo ?? null,
                        ];
                    })->values(),
                ];
            })->values();
            
            // Enhanced milestones information
            $data['milestones'] = ($project->milestones ?? collect())->map(function ($milestone) {
                return [
                    'id' => $milestone->id,
                    'title' => $milestone->title,
                    'status' => $milestone->status,
                    'deadline' => $milestone->deadline ? $milestone->deadline->format('Y-m-d') : null,
                    'completed_on' => $milestone->completed_on ? $milestone->completed_on->format('Y-m-d') : null,
                    'description' => $milestone->description ?? null,
                ];
            })->values();
            
            // Enhanced files information
            $data['files'] = ($project->files ?? collect())->map(function ($file) {
                return [
                    'id' => $file->id,
                    'file_name' => $file->file_name,
                    'file_size' => $file->file_size,
                    'file_type' => $file->file_type,
                    'uploaded_by' => $file->uploaded_by,
                    'created_at' => $file->created_at,
                    'uploaded_by_user' => $file->uploadedBy ? [
                        'id' => $file->uploadedBy->id,
                        'name' => $file->uploadedBy->name,
                        'email' => $file->uploadedBy->email,
                    ] : null,
                ];
            })->values();
            
            // Enhanced time tracking information
            $data['times'] = ($project->times ?? collect())->map(function ($time) {
                return [
                    'id' => $time->id,
                    'start_time' => $time->start_time,
                    'end_time' => $time->end_time,
                    'total_hours' => $time->total_hours,
                    'description' => $time->memo ?? null,
                    'task_id' => $time->task_id,
                    'task' => $time->task ? [
                        'id' => $time->task->id,
                        'heading' => $time->task->heading,
                    ] : null,
                ];
            })->values();
            
            // Enhanced discussions information
            $data['discussions'] = ($project->discussions ?? collect())->map(function ($discussion) {
                return [
                    'id' => $discussion->id,
                    'message' => $discussion->message,
                    'created_at' => $discussion->created_at,
                    'updated_at' => $discussion->updated_at,
                    'updated_by' => $discussion->updated_by,
                    'user' => $discussion->user ? [
                        'id' => $discussion->user->id,
                        'name' => $discussion->user->name,
                        'email' => $discussion->user->email,
                    ] : null,
                    'replies' => ($discussion->replies ?? collect())->map(function ($reply) {
                        return [
                            'id' => $reply->id,
                            'message' => $reply->message,
                            'created_at' => $reply->created_at,
                            'updated_at' => $reply->updated_at,
                            'updated_by' => $reply->updated_by,
                            'user_id' => $reply->user_id,
                            'user' => $reply->user ? [
                                'id' => $reply->user->id,
                                'name' => $reply->user->name,
                                'email' => $reply->user->email,
                            ] : null,
                        ];
                    })->values(),
                ];
            })->values();
            
            // Project labels and categories
            $data['labels'] = ($project->labels ?? collect())->map(function ($label) {
                return [
                    'id' => $label->id,
                    'label_name' => $label->label_name,
                    'color' => $label->color,
                ];
            })->values();
            
            $data['task_categories'] = (($project->tasks ?? collect())->pluck('category') ?? collect())->filter()->unique('id')->map(function ($category) {
                return [
                    'id' => $category->id,
                    'category_name' => $category->category_name,
                ];
            })->values();
            
            // Company information
            $data['company'] = $project->company ? [
                'id' => $project->company->id,
                'name' => $project->company->name,
                'address' => $project->company->address ?? null,
                'phone' => $project->company->phone ?? null,
                'email' => $project->company->email ?? null,
            ] : null;
            
            // Summary statistics
            $data['task_count'] = $project->tasks()->count();
            $data['milestone_count'] = $project->milestones()->count();
            $data['file_count'] = $project->files()->count();
            $data['time_logged'] = $project->times()->sum('total_hours');
            $data['member_count'] = $project->members()->count();
            $data['discussion_count'] = $project->discussions()->count();
        } else {
            // Summary view for list
            $data['category'] = $project->category ? $project->category->category_name : null;
            $data['client'] = $project->client ? $project->client->name : null;
            $data['project_admin'] = $project->projectAdmin ? $project->projectAdmin->name : null;
            $data['currency'] = $project->currency ? $project->currency->currency_symbol : null;
            $data['member_count'] = $project->members()->count();
            $data['task_count'] = $project->tasks()->count();
        }

        return $data;
    }
}
