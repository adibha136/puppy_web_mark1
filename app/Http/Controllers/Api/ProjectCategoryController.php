<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProjectCategoryRequest;
use App\Models\ProjectCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProjectCategoryController extends Controller
{
    /**
     * Display a listing of project categories.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = ProjectCategory::withCount('projects')
                ->where('company_id', Auth::user()->company_id);

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('category_name', 'like', "%{$search}%");
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            $categories = $query->orderBy('category_name')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'status' => 'success',
                'message' => 'Project categories retrieved successfully',
                'data' => $categories->getCollection()->map(function ($category) {
                    return $this->formatCategoryData($category);
                }),
                'pagination' => [
                    'total' => $categories->total(),
                    'per_page' => $categories->perPage(),
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'from' => $categories->firstItem(),
                    'to' => $categories->lastItem(),
                ]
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
     * Store a newly created project category.
     *
     * @param  \App\Http\Requests\Api\ProjectCategoryRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(ProjectCategoryRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $data = $request->all();
            $data['company_id'] = Auth::user()->company_id;
            $data['added_by'] = Auth::user()->id;

            $category = ProjectCategory::create($data);

            DB::commit();

            // Load relationships for response
            $category->loadCount('projects');

            return response()->json([
                'status' => 'success',
                'message' => 'Project category created successfully',
                'data' => $this->formatCategoryData($category)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create project category error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create project category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified project category.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $category = ProjectCategory::withCount('projects')
                ->with(['project' => function($query) {
                    $query->select('id', 'project_name', 'status', 'progress')
                          ->orderBy('project_name');
                }])
                ->where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Project category retrieved successfully',
                'data' => $this->formatCategoryData($category, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get project category error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified project category.
     *
     * @param  \App\Http\Requests\Api\ProjectCategoryRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(ProjectCategoryRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $category = ProjectCategory::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            $data = $request->all();
            $data['last_updated_by'] = Auth::user()->id;

            $category->update($data);

            DB::commit();

            // Load relationships for response
            $category->loadCount('projects');

            return response()->json([
                'status' => 'success',
                'message' => 'Project category updated successfully',
                'data' => $this->formatCategoryData($category)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update project category error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update project category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified project category.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $category = ProjectCategory::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            // Check if category is being used
            if ($category->project()->count() > 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete project category as it is being used by projects'
                ], 422);
            }

            $category->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Project category deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete project category error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete project category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project category usage statistics.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats($id)
    {
        try {
            $category = ProjectCategory::where('company_id', Auth::user()->company_id)
                ->findOrFail($id);

            $stats = [
                'total_projects' => $category->project()->count(),
                'active_projects' => $category->project()->where('status', 'active')->count(),
                'completed_projects' => $category->project()->where('status', 'completed')->count(),
                'on_hold_projects' => $category->project()->where('status', 'on hold')->count(),
                'in_progress_projects' => $category->project()->where('status', 'in progress')->count(),
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Project category statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Get project category stats error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project category statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get popular project categories (most used).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function popular(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);

            $categories = ProjectCategory::withCount('projects')
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('projects_count', 'desc')
                ->limit($limit)
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Popular project categories retrieved successfully',
                'data' => $categories->map(function ($category) {
                    return $this->formatCategoryData($category);
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get popular project categories error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve popular project categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get project category suggestions for autocomplete.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function suggestions(Request $request)
    {
        try {
            $search = $request->input('search', '');
            $limit = $request->input('limit', 10);

            $categories = ProjectCategory::where('company_id', Auth::user()->company_id)
                ->where('category_name', 'like', "%{$search}%")
                ->orderBy('category_name')
                ->limit($limit)
                ->get(['id', 'category_name']);

            return response()->json([
                'status' => 'success',
                'message' => 'Project category suggestions retrieved successfully',
                'data' => $categories
            ]);

        } catch (\Exception $e) {
            Log::error('Get project category suggestions error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project category suggestions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all project categories as a simple list.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function list(Request $request)
    {
        try {
            $query = ProjectCategory::where('company_id', Auth::user()->company_id);

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where('category_name', 'like', "%{$search}%");
            }

            // Order by category name
            $categories = $query->orderBy('category_name')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Project categories retrieved successfully',
                'data' => $categories->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'category_name' => $category->category_name,
                        'project_count' => $category->project()->count(),
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get project categories list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve project categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format project category data for response.
     *
     * @param \App\Models\ProjectCategory $category
     * @param bool $detailed
     * @return array
     */
    private function formatCategoryData($category, $detailed = false)
    {
        $data = [
            'id' => $category->id,
            'category_name' => $category->category_name,
            'project_count' => $category->projects_count,
            'added_by' => $category->added_by,
            'last_updated_by' => $category->last_updated_by,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
        ];

        if ($detailed) {
            $data['projects'] = $category->project->map(function ($project) {
                return [
                    'id' => $project->id,
                    'project_name' => $project->project_name,
                    'status' => $project->status,
                    'progress' => $project->progress,
                ];
            });
        }

        return $data;
    }
}
