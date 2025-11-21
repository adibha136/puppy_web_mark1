<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Team;
use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\Event;
use App\Models\TaskboardColumn;
use Illuminate\Http\Request;
use App\Models\ProjectCategory;
use Illuminate\Support\Facades\DB;
use App\Models\ProjectStatusSetting;
use App\Helpers\OutlookCalendarHelper;

class ProjectCalendarController extends AccountBaseController
{

    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.projectCalendar';
        $this->middleware(function ($request, $next) {
            abort_403(!in_array('projects', $this->user->modules));

            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        $viewPermission = user()->permission('view_projects');

        if (in_array('client', user_roles())) {
            $this->clients = User::client();
        }
        else {
            $this->clients = User::allClients();
            $this->allEmployees = User::allEmployees(null, true, ($viewPermission == 'all' ? 'all' : null));
        }

        $this->categories = ProjectCategory::all();
        $this->departments = Team::all();
        $this->projectStatus = ProjectStatusSetting::where('status', 'active')->get();

        if ($request->start && $request->end) {
            $startDate = Carbon::parse($request->start)->format('Y-m-d');
            $endDate = Carbon::parse($request->end)->format('Y-m-d');


            if ($startDate !== null && $endDate !== null) {
                $model = Project::where(function ($q) use ($startDate, $endDate) {
                        $q->whereBetween(DB::raw('DATE(projects.`deadline`)'), [$startDate, $endDate]);
                        $q->orWhereBetween(DB::raw('DATE(projects.`start_date`)'), [$startDate, $endDate]);
                        $q->orWhere(function ($q1) use ($startDate, $endDate) {
                            $q1->where('projects.start_date', '<=', $startDate)
                                ->where('projects.deadline', '>=', $endDate);
                            return $q1;
                        });
                });
            }

            if (!is_null($request->categoryId) && $request->categoryId != 'all') {
                $model->where('category_id', $request->categoryId);
            }

            if ($request->pinned == 'pinned') {
                $model->join('pinned', 'pinned.project_id', 'projects.id');
                $model->where('pinned.user_id', user()->id);
            }

            if (!is_null($request->employeeId) && $request->employeeId != 'all') {
                $model->leftJoin('project_members', 'project_members.project_id', 'projects.id')
                    ->selectRaw('projects.id, projects.project_short_code, projects.hash, projects.added_by,
                    projects.project_name, projects.start_date, projects.deadline, projects.client_id,
                    projects.completion_percent, projects.project_budget, projects.currency_id,
                    projects.status');
                $model->where('project_members.user_id', $request->employeeId);
            }

            if (!is_null($request->teamId) && $request->teamId != 'all') {
                $model->where('team_id', $request->teamId);
            }

            if (!is_null($request->clientID) && $request->clientID != 'all') {
                $model->where('projects.client_id', $request->clientID);
            }

            if (!is_null($request->status) && $request->status != 'all') {

                if ($request->status == 'overdue') {
                    $model->where('projects.completion_percent', '!=', 100);

                    if ($request->deadLineStartDate == '' && $request->deadLineEndDate == '') {
                        $model->whereDate('projects.deadline', '<', now(company()->timezone)->toDateString());
                    }
                }
                else {
                    $model->where('projects.status', $request->status);
                }
            }

            if ($request->progress) {
                $progressData = explode(',', $request->progress);
                $model->where(function ($q) use ($progressData) {
                    foreach ($progressData as $progress) {
                        $completionPercent = explode('-', $progress);
                        $q->orWhereBetween('projects.completion_percent', [$completionPercent[0], $completionPercent[1]]);
                    }
                });
            }

            if ($request->searchText != '') {
                $model->where(function ($query) use($request) {
                    $query->where('projects.project_name', 'like', '%' . $request->searchText . '%')
                        ->orWhere('projects.project_short_code', 'like', '%' . $request->searchText . '%'); // project short code
                });
            }

            $model = $model->get();
            $calendarData = [];

            // Add Projects
            foreach ($model as $key => $value) {
                $projectStatus = ProjectStatusSetting::where('status_name', $value->status)->first();
                $calendarData[] = [
                    'id' => 'project_' . $value->id,
                    'title' => '[Project] ' . $value->project_name,
                    'start' => $value->start_date->format('Y-m-d'),
                    'end' => (!is_null($value->deadline) ? $value->deadline->format('Y-m-d') : $value->start_date->format('Y-m-d')),
                    'color' => isset($projectStatus->color) ? $projectStatus->color : '#00b5ff',
                    'event_type' => 'project'
                ];
            }

            // Add Tasks related to projects
            $viewTaskPerm = user()->permission('view_tasks');
            if (!is_null($viewTaskPerm) && $viewTaskPerm != 'none') {
                $completedTaskColumn = TaskboardColumn::completeColumn();
                
                $taskQuery = Task::with(['boardColumn', 'project'])
                    ->where('board_column_id', '<>', $completedTaskColumn->id)
                    ->whereNotNull('project_id')
                    ->where(function ($q) use ($startDate, $endDate) {
                        $q->whereBetween(DB::raw('DATE(tasks.`due_date`)'), [$startDate, $endDate]);
                        $q->orWhereBetween(DB::raw('DATE(tasks.`start_date`)'), [$startDate, $endDate]);
                    });

                // Apply project filters to tasks
                if (!is_null($request->categoryId) && $request->categoryId != 'all') {
                    $taskQuery->whereHas('project', function($q) use ($request) {
                        $q->where('category_id', $request->categoryId);
                    });
                }

                if (!is_null($request->clientID) && $request->clientID != 'all') {
                    $taskQuery->whereHas('project', function($q) use ($request) {
                        $q->where('client_id', $request->clientID);
                    });
                }

                $tasks = $taskQuery->get();

                foreach ($tasks as $task) {
                    $calendarData[] = [
                        'id' => 'task_' . $task->id,
                        'title' => '[Task] ' . $task->heading . ($task->project ? ' (' . $task->project->project_name . ')' : ''),
                        'start' => $task->start_date ? $task->start_date->format('Y-m-d') : $task->due_date->format('Y-m-d'),
                        'end' => $task->due_date ? $task->due_date->format('Y-m-d') : $task->start_date->format('Y-m-d'),
                        'color' => $task->boardColumn->label_color,
                        'event_type' => 'task'
                    ];
                }
            }

            // Add Events related to projects
            $viewEventPerm = user()->permission('view_events');
            if (!is_null($viewEventPerm) && $viewEventPerm != 'none') {
                $eventQuery = Event::whereBetween(DB::raw('DATE(start_date_time)'), [$startDate, $endDate]);
                
                $events = $eventQuery->get();

                foreach ($events as $event) {
                    $calendarData[] = [
                        'id' => 'event_' . $event->id,
                        'title' => '[Event] ' . $event->event_name,
                        'start' => Carbon::parse($event->start_date_time)->format('Y-m-d H:i:s'),
                        'end' => Carbon::parse($event->end_date_time)->format('Y-m-d H:i:s'),
                        'color' => $event->label_color ?: '#1d82f5',
                        'event_type' => 'event'
                    ];
                }
            }

            // Add Outlook Calendar events if enabled
            if (OutlookCalendarHelper::isEnabled() && user()->outlook_calendar_status) {
                try {
                    $outlookEvents = OutlookCalendarHelper::getEvents(Carbon::parse($startDate), Carbon::parse($endDate));
                    
                    foreach ($outlookEvents as $outlookEvent) {
                        // Skip events that were created by this system (to avoid duplicates)
                        if (strpos($outlookEvent['subject'], '[WorkSuite]') === false) {
                            $calendarData[] = [
                                'id' => 'outlook_' . $outlookEvent['id'],
                                'title' => '[Outlook] ' . $outlookEvent['subject'],
                                'start' => $outlookEvent['start'],
                                'end' => $outlookEvent['end'],
                                'color' => '#0078d4', // Microsoft blue
                                'event_type' => 'outlook_event'
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    // Log error but don't break the calendar
                    \Log::error('Failed to fetch Outlook calendar events in project calendar: ' . $e->getMessage());
                }
            }

            return $calendarData;
        }

        return view('projects.calendar', $this->data);
    }

}
