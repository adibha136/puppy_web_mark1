<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateProjectRequest;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\ProjectCategory;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CreateProjectController extends Controller
{
    /**
     * Store a newly created project with simplified fields.
     *
     * @param  \App\Http\Requests\Api\CreateProjectRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(CreateProjectRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->all();
            
            // Add company_id if not present
            if (!isset($data['company_id'])) {
                $data['company_id'] = $user->company_id;
            }
            
            // Add user_id if not present
            if (!isset($data['added_by'])) {
                $data['added_by'] = $user->id;
            }
            
            // Map the new field names to the database column names
            $mappedData = [
                'project_name' => $data['project_name'],
                'project_short_code' => $data['short_code'] ?? $this->generateProjectShortCode(),
                'start_date' => $data['start_date'],
                'deadline' => $data['deadline'] ?? null,
                'project_summary' => $data['project_summary'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $data['status'] ?? 'not started',
                'completion_percent' => $data['completion_percent'] ?? 0,
                'manual_timelog' => 'yes',
                'calculate_task_progress' => 'yes',
                'enable_miroboard' => 0,
                'miro_board_id' => null,
                'added_by' => $data['added_by'],
                'company_id' => $data['company_id'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'location_name' => $data['location_name'] ?? null,
            ];
            
            // Handle optional fields
            if (!empty($data['project_category'])) {
                $category = $this->createOrUpdateCategory($data['project_category'], $user->company_id);
                $mappedData['category_id'] = $category->id;
            }
            
            if (!empty($data['department'])) {
                $mappedData['notes'] = ($mappedData['notes'] ?? '') . "\n\nDepartment: " . $data['department'];
            }
            
            if (isset($data['client_id'])) {
                $mappedData['client_id'] = $data['client_id'];
            } elseif (isset($data['client'])) {
                $mappedData['client_id'] = $data['client'];
            }
            
            
            // Create the project
            $project = Project::create($mappedData);

            // Add project members if provided
            if ($request->has('members') && is_array($request->members)) {
                foreach ($request->members as $userId) {
                    ProjectMember::create([
                        'project_id' => $project->id,
                        'user_id' => $userId,
                        'added_by' => $user->id,
                    ]);
                }
            }

            // Add creator as project admin and member
            $project->update(['project_admin' => $user->id]);
            
            ProjectMember::firstOrCreate([
                'project_id' => $project->id,
                'user_id' => $user->id,
            ]);

            DB::commit();

            // Load relationships for response
            $project->load([
                'category:id,category_name',
                'client',
                'projectAdmin',
                'currency:id,currency_symbol',
                'members.user',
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
     * Create or update project category.
     *
     * @param string $categoryName
     * @param int $companyId
     * @return \App\Models\ProjectCategory
     */
    private function createOrUpdateCategory($categoryName, $companyId)
    {
        $category = ProjectCategory::where('category_name', $categoryName)
            ->where('company_id', $companyId)
            ->first();
        
        if (!$category) {
            $category = ProjectCategory::create([
                'category_name' => $categoryName,
                'company_id' => $companyId,
                'description' => null,
            ]);
        }
        
        return $category;
    }

    /**
     * Format project data for response.
     *
     * @param \App\Models\Project $project
     * @param \App\Models\User $user
     * @return array
     */
    private function formatProjectData($project, $user)
    {
        return [
            'id' => $project->id,
            'short_code' => $project->project_short_code,
            'project_name' => $project->project_name,
            'start_date' => $project->start_date ? $project->start_date->format('Y-m-d') : null,
            'deadline' => $project->deadline ? $project->deadline->format('Y-m-d') : null,
            'status' => $project->status,
            'completion_percent' => $project->completion_percent,
            'project_category' => $project->category ? $project->category->category_name : null,
            'department' => null,
            'client' => $project->client ? [
                'id' => $project->client->id,
                'name' => $project->client->name,
                'email' => $project->client->email,
            ] : null,
            'project_summary' => $project->project_summary,
            'notes' => $project->notes,
            'location' => [
                'latitude' => $project->latitude,
                'longitude' => $project->longitude,
                'location_name' => $project->location_name,
            ],
            'members' => collect($project->members ?? [])->map(function ($member) {
                return [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'user' => $member->user ? [
                        'id' => $member->user->id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                    ] : null,
                ];
            })->values(),
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ];
    }
}
