<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helper\Reply;
use App\Http\Requests\Project\StoreProjectGeolocation;
use App\Models\ProjectGeolocation;
use Illuminate\Http\Request;

class ProjectGeolocationController extends Controller
{
    /**
     * Display a listing of project geolocations.
     */
    public function index(Request $request)
    {
        $this->viewPermission = user()->permission('view_project_geolocation');
        abort_403(!in_array($this->viewPermission, ['all', 'added']));

        $query = ProjectGeolocation::with(['projects', 'company']);

        // Filter by company if not super admin
        if (!user()->is_superadmin) {
            $query->where('company_id', user()->company_id);
        }

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('location_name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        $geolocations = $query->paginate(15);

        return Reply::successWithData(__('messages.geolocationsRetrieved'), [
            'data' => $geolocations,
            'total' => $geolocations->total(),
            'per_page' => $geolocations->perPage(),
            'current_page' => $geolocations->currentPage(),
            'last_page' => $geolocations->lastPage()
        ]);
    }

    /**
     * Store a newly created project geolocation.
     */
    public function store(StoreProjectGeolocation $request)
    {
        $this->addPermission = user()->permission('manage_project_geolocation');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        $geolocation = new ProjectGeolocation();
        $geolocation->location_name = $request->location_name;
        $geolocation->latitude = $request->latitude;
        $geolocation->longitude = $request->longitude;
        $geolocation->description = $request->description;
        $geolocation->company_id = user()->company_id;
        $geolocation->added_by = user()->id;
        $geolocation->save();

        return Reply::successWithData(__('messages.recordSaved'), [
            'data' => $geolocation->load(['projects', 'company'])
        ]);
    }

    /**
     * Display the specified project geolocation.
     */
    public function show($id)
    {
        $this->viewPermission = user()->permission('view_project_geolocation');
        abort_403(!in_array($this->viewPermission, ['all', 'added']));

        $geolocation = ProjectGeolocation::with(['projects', 'company'])->findOrFail($id);

        // Check company access
        if (!user()->is_superadmin && $geolocation->company_id !== user()->company_id) {
            abort_403(true);
        }

        return Reply::successWithData(__('messages.geolocationRetrieved'), [
            'data' => $geolocation
        ]);
    }

    /**
     * Update the specified project geolocation.
     */
    public function update(StoreProjectGeolocation $request, $id)
    {
        $this->editPermission = user()->permission('manage_project_geolocation');
        abort_403(!in_array($this->editPermission, ['all', 'added']));

        $geolocation = ProjectGeolocation::findOrFail($id);

        // Check company access
        if (!user()->is_superadmin && $geolocation->company_id !== user()->company_id) {
            abort_403(true);
        }

        $geolocation->location_name = strip_tags($request->location_name);
        $geolocation->latitude = $request->latitude;
        $geolocation->longitude = $request->longitude;
        $geolocation->description = $request->description;
        $geolocation->last_updated_by = user()->id;
        $geolocation->save();

        return Reply::successWithData(__('messages.updateSuccess'), [
            'data' => $geolocation->load(['projects', 'company'])
        ]);
    }

    /**
     * Remove the specified project geolocation.
     */
    public function destroy($id)
    {
        $this->deletePermission = user()->permission('manage_project_geolocation');
        abort_403(!in_array($this->deletePermission, ['all', 'added']));

        $geolocation = ProjectGeolocation::findOrFail($id);

        // Check company access
        if (!user()->is_superadmin && $geolocation->company_id !== user()->company_id) {
            abort_403(true);
        }

        // Check if geolocation is being used by projects
        if ($geolocation->projects()->count() > 0) {
            return Reply::error(__('messages.geolocationInUse'));
        }

        $geolocation->delete();

        return Reply::success(__('messages.deleteSuccess'));
    }

    /**
     * Get all geolocations for dropdown/options.
     */
    public function dropdown(Request $request)
    {
        $this->viewPermission = user()->permission('view_project_geolocation');
        abort_403(!in_array($this->viewPermission, ['all', 'added']));

        $query = ProjectGeolocation::select('id', 'location_name', 'latitude', 'longitude');

        if (!user()->is_superadmin) {
            $query->where('company_id', user()->company_id);
        }

        $geolocations = $query->get();

        return Reply::successWithData(__('messages.geolocationsRetrieved'), [
            'data' => $geolocations
        ]);
    }

    /**
     * Get geolocations with document access tracking for map marking
     */
    public function mapMarkers(Request $request)
    {
        $this->viewPermission = user()->permission('view_project_geolocation');
        abort_403(!in_array($this->viewPermission, ['all', 'added']));

        try {
            $user = auth()->user();

            // Get geolocations with project and document access data
            $query = ProjectGeolocation::with([
                'projects' => function($query) use ($user) {
                    $query->with(['tasks' => function($taskQuery) use ($user) {
                        $taskQuery->whereHas('users', function($userQuery) use ($user) {
                            $userQuery->where('user_id', $user->id);
                        })->with(['files', 'timeLogs' => function($timeLogQuery) use ($user) {
                            $timeLogQuery->where('user_id', $user->id)
                                        ->whereNotNull('end_time')
                                        ->with('breaks')
                                        ->latest();
                        }]);
                    }, 'members' => function($memberQuery) {
                        $memberQuery->with('user');
                    }]);
                }
            ]);

            if (!user()->is_superadmin) {
                $query->where('company_id', user()->company_id);
            }

            // Filter by date range if provided
            if ($request->has('start_date') && $request->has('end_date')) {
                $startDate = $request->start_date;
                $endDate = $request->end_date;
                $query->whereHas('projects.tasks.timeLogs', function($timeLogQuery) use ($startDate, $endDate, $user) {
                    $timeLogQuery->where('user_id', $user->id)
                                ->whereBetween('start_time', [$startDate, $endDate]);
                });
            }

            $geolocations = $query->get();

            $mapMarkers = [];

            foreach ($geolocations as $geolocation) {
                $totalProjects = $geolocation->projects->count();
                $totalTasks = 0;
                $totalDocuments = 0;
                $totalTimeSpent = 0;
                $lastActivity = null;
                $docOpenedCount = 0;

                foreach ($geolocation->projects as $project) {
                    $totalTasks += $project->tasks->count();

                    foreach ($project->tasks as $task) {
                        $totalDocuments += $task->files->count();

                        // Count documents that have been accessed (simulated by time logs)
                        if ($task->timeLogs->isNotEmpty()) {
                            $docOpenedCount += $task->files->count();
                        }

                        // Calculate total time spent
                        foreach ($task->timeLogs as $timeLog) {
                            if ($timeLog->end_time && $timeLog->start_time) {
                                $grossMinutes = $timeLog->start_time->diffInMinutes($timeLog->end_time);
                                $breakMinutes = ($timeLog->breaks && $timeLog->breaks->count() > 0) ? $timeLog->breaks->sum('total_minutes') : 0;
                                $totalTimeSpent += max(0, $grossMinutes - $breakMinutes);

                                if (!$lastActivity || $timeLog->end_time > $lastActivity) {
                                    $lastActivity = $timeLog->end_time;
                                }
                            }
                        }
                    }
                }

                if ($totalProjects > 0) { // Only include geolocations with projects
                    $mapMarkers[] = [
                        'id' => $geolocation->id,
                        'location_name' => $geolocation->location_name,
                        'latitude' => $geolocation->latitude,
                        'longitude' => $geolocation->longitude,
                        'description' => $geolocation->description,
                        'stats' => [
                            'total_projects' => $totalProjects,
                            'total_tasks' => $totalTasks,
                            'total_documents' => $totalDocuments,
                            'documents_opened' => $docOpenedCount,
                            'document_access_percentage' => $totalDocuments > 0 ? round(($docOpenedCount / $totalDocuments) * 100, 2) : 0,
                            'total_time_spent_minutes' => $totalTimeSpent,
                            'total_time_spent_formatted' => $this->formatTime($totalTimeSpent),
                            'last_activity' => $lastActivity ? $lastActivity->format('d-m-Y H:i') : null
                        ],
                        'marker_type' => $this->getMarkerType($docOpenedCount, $totalDocuments, $lastActivity),
                        'projects' => $geolocation->projects->map(function($project) use ($user) {
                            $projectTasks = $project->tasks->filter(function($task) use ($user) {
                                return $task->users->contains('id', $user->id);
                            });

                            return [
                                'id' => $project->id,
                                'name' => $project->project_name,
                                'status' => $project->status,
                                'assigned_tasks' => $projectTasks->count(),
                                'completed_tasks' => $projectTasks->where('status', 'completed')->count(),
                                'assigned_members' => $project->members->map(function($member) {
                                    return [
                                        'id' => $member->user->id,
                                        'name' => $member->user->name,
                                        'email' => $member->user->email,
                                        'image' => $member->user->image_url
                                    ];
                                })
                            ];
                        })
                    ];
                }
            }

            return Reply::successWithData(__('messages.mapMarkersRetrieved'), [
                'data' => $mapMarkers,
                'total_markers' => count($mapMarkers),
                'user_id' => $user->id,
                'user_image' => $user->image_url
            ]);

        } catch (\Exception $e) {
            \Log::error('Error retrieving map markers: ' . $e->getMessage());
            return Reply::error(__('messages.errorRetrievingMapMarkers'), null, 500);
        }
    }

    /**
     * Helper method to format time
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
     * Determine marker type based on activity
     */
    private function getMarkerType($openedDocs, $totalDocs, $lastActivity)
    {
        if ($totalDocs === 0) {
            return 'inactive';
        }

        $accessPercentage = ($openedDocs / $totalDocs) * 100;

        if ($accessPercentage >= 80) {
            return 'highly_active';
        } elseif ($accessPercentage >= 50) {
            return 'active';
        } elseif ($accessPercentage >= 20) {
            return 'moderately_active';
        } elseif ($openedDocs > 0) {
            return 'low_activity';
        } else {
            return 'inactive';
        }
    }
}