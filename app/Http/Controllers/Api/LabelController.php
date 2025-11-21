<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LabelRequest;
use App\Models\TaskLabelList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class LabelController extends Controller
{
    /**
     * Display a listing of labels.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = TaskLabelList::withCount('tasks')
                ->where('company_id', Auth::user()->company_id);

            // Filter by project (if labels are project-specific)
            if ($request->has('project_id') && $request->project_id !== '') {
                $query->whereHas('tasks', function($q) use ($request) {
                    $q->where('project_id', $request->project_id);
                });
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('label_name', 'like', "%{$search}%")
                      ->orWhere('label_description', 'like', "%{$search}%");
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            $labels = $query->orderBy('label_name')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'status' => 'success',
                'message' => 'Labels retrieved successfully',
                'data' => $labels->getCollection()->map(function ($label) {
                    return $this->formatLabelData($label);
                }),
                'pagination' => [
                    'total' => $labels->total(),
                    'per_page' => $labels->perPage(),
                    'current_page' => $labels->currentPage(),
                    'last_page' => $labels->lastPage(),
                    'from' => $labels->firstItem(),
                    'to' => $labels->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get labels error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve labels: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created label.
     *
     * @param  \App\Http\Requests\Api\LabelRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(LabelRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $data = $request->all();
            $data['company_id'] = Auth::user()->company_id;

            $label = TaskLabelList::create($data);

            DB::commit();

            // Load relationships for response
            $label->loadCount('tasks');

            return response()->json([
                'status' => 'success',
                'message' => 'Label created successfully',
                'data' => $this->formatLabelData($label)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create label error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create label: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified label.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $label = TaskLabelList::withCount('tasks')
                ->with(['tasks' => function($query) {
                    $query->select('id', 'heading', 'status', 'priority')
                          ->orderBy('heading');
                }])
                ->where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Label retrieved successfully',
                'data' => $this->formatLabelData($label, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get label error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve label: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified label.
     *
     * @param  \App\Http\Requests\Api\LabelRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(LabelRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $label = TaskLabelList::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            $label->update($request->all());

            DB::commit();

            // Load relationships for response
            $label->loadCount('tasks');

            return response()->json([
                'status' => 'success',
                'message' => 'Label updated successfully',
                'data' => $this->formatLabelData($label)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update label error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update label: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified label.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $label = TaskLabelList::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            // Check if label is being used
            if ($label->tasks()->count() > 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete label as it is being used by tasks'
                ], 422);
            }

            $label->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Label deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete label error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete label: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get label usage statistics.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats($id)
    {
        try {
            $label = TaskLabelList::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            $stats = [
                'total_tasks' => $label->tasks()->count(),
                'completed_tasks' => $label->tasks()->where('status', 'completed')->count(),
                'in_progress_tasks' => $label->tasks()->where('status', 'in progress')->count(),
                'overdue_tasks' => $label->tasks()
                    ->where('due_date', '<', now())
                    ->where('status', '!=', 'completed')
                    ->count(),
                'high_priority_tasks' => $label->tasks()->where('priority', 'high')->count(),
                'projects_count' => $label->tasks()->distinct('project_id')->count('project_id'),
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Label statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Get label stats error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve label statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get popular labels (most used).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function popular(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);

            $labels = TaskLabelList::withCount('tasks')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('tasks_count', 'desc')
                ->limit($limit)
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Popular labels retrieved successfully',
                'data' => $labels->map(function ($label) {
                    return $this->formatLabelData($label);
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get popular labels error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve popular labels: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get label suggestions for autocomplete.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function suggestions(Request $request)
    {
        try {
            $search = $request->input('search', '');
            $limit = $request->input('limit', 10);

            $labels = TaskLabelList::where('company_id', Auth::user()->company_id)
                ->where('label_name', 'like', "%{$search}%")
                ->orderBy('label_name')
                ->limit($limit)
                ->get(['id', 'label_name', 'label_color']);

            return response()->json([
                'status' => 'success',
                'message' => 'Label suggestions retrieved successfully',
                'data' => $labels
            ]);

        } catch (\Exception $e) {
            Log::error('Get label suggestions error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve label suggestions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format label data for response.
     *
     * @param \App\Models\TaskLabelList $label
     * @param bool $detailed
     * @return array
     */
    private function formatLabelData($label, $detailed = false)
    {
        $data = [
            'id' => $label->id,
            'label_name' => $label->label_name,
            'label_color' => $label->label_color,
            'label_description' => $label->label_description,
            'task_count' => $label->tasks_count,
            'created_at' => $label->created_at,
            'updated_at' => $label->updated_at,
        ];

        if ($detailed) {
            $data['tasks'] = $label->tasks->map(function ($task) {
                return [
                    'id' => $task->id,
                    'heading' => $task->heading,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'project' => $task->project ? $task->project->project_name : null,
                ];
            });
        }

        return $data;
    }
}
