<?php

namespace App\Http\Controllers;

use App\Services\MicrosoftToDoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MicrosoftToDoController extends AccountBaseController
{
    protected $toDoService;

    public function __construct(MicrosoftToDoService $toDoService)
    {
        $this->toDoService = $toDoService;
        parent::__construct();
    }

    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $this->pageTitle = 'Microsoft To Do';
            $this->pageIcon = 'fa-tasks';

            Log::info('Fetching To Do tasks for user', ['user_id' => $user->id, 'company_id' => $user->company_id]);

            $result = $this->toDoService->fetchAllTodoTasks($user);

            Log::info('To Do fetch result', [
                'success' => $result['success'] ?? false,
                'error' => $result['error'] ?? null,
                'task_count' => count($result['data'] ?? [])
            ]);

            if (!$result['success']) {
                $this->tasks = [];
                $this->error = $result['error'] ?? 'Failed to fetch tasks';
                $this->taskCount = 0;
                return view('microsoft-todo.index', $this->data);
            }

            $tasks = $result['data'] ?? [];
            $groupedTasks = collect($tasks)->groupBy('listDisplayName')->toArray();

            $this->tasks = $tasks;
            $this->groupedTasks = $groupedTasks;
            $this->taskCount = count($tasks);
            $this->error = null;

            Log::info('Index rendering with tasks', [
                'task_count' => count($tasks),
                'grouped_count' => count($groupedTasks),
                'groups' => array_keys($groupedTasks)
            ]);

            return view('microsoft-todo.index', $this->data);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@index: ' . $e->getMessage());
            $this->pageTitle = 'Microsoft To Do';
            $this->pageIcon = 'fa-tasks';
            $this->tasks = [];
            $this->error = $e->getMessage();
            $this->taskCount = 0;
            return view('microsoft-todo.index', $this->data);
        }
    }

    public function lists(Request $request)
    {
        try {
            $user = Auth::user();
            $this->pageTitle = 'Microsoft To Do Lists';
            $this->pageIcon = 'fa-list';

            $result = $this->toDoService->fetchTodoLists($user);

            if (!$result['success']) {
                $this->data['lists'] = [];
                $this->error = $result['error'] ?? 'Failed to fetch lists';
                $this->listCount = 0;
                return view('microsoft-todo.lists', $this->data);
            }

            $lists = $result['data'] ?? [];

            $this->data['lists'] = $lists;
            $this->listCount = count($lists);
            $this->error = null;

            return view('microsoft-todo.lists', $this->data);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@lists: ' . $e->getMessage());
            $this->pageTitle = 'Microsoft To Do Lists';
            $this->pageIcon = 'fa-list';
            $this->data['lists'] = [];
            $this->error = $e->getMessage();
            $this->listCount = 0;
            return view('microsoft-todo.lists', $this->data);
        }
    }

    public function show($listId, Request $request)
    {
        try {
            $user = Auth::user();
            $this->pageTitle = 'Microsoft To Do Tasks';
            $this->pageIcon = 'fa-tasks';

            $result = $this->toDoService->fetchTodoTasksByList($user, $listId);

            if (!$result['success']) {
                $this->tasks = [];
                $this->listId = $listId;
                $this->error = $result['error'] ?? 'Failed to fetch tasks';
                $this->taskCount = 0;
                return view('microsoft-todo.show', $this->data);
            }

            $tasks = $result['data'] ?? [];

            $this->tasks = $tasks;
            $this->listId = $listId;
            $this->taskCount = count($tasks);
            $this->error = null;

            return view('microsoft-todo.show', $this->data);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@show: ' . $e->getMessage());
            $this->pageTitle = 'Microsoft To Do Tasks';
            $this->pageIcon = 'fa-tasks';
            $this->tasks = [];
            $this->listId = $listId;
            $this->error = $e->getMessage();
            $this->taskCount = 0;
            return view('microsoft-todo.show', $this->data);
        }
    }

    public function detail($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $this->pageTitle = 'Task Details';
            $this->pageIcon = 'fa-task';

            $result = $this->toDoService->fetchTodoTaskDetail($user, $listId, $taskId);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to fetch task details');
            }

            $task = $result['data'] ?? [];

            $this->task = $task;
            $this->listId = $listId;
            $this->error = null;

            return view('microsoft-todo.detail', $this->data);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@detail: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function markComplete($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $result = $this->toDoService->markTaskComplete($user, $listId, $taskId);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to mark task complete');
            }

            return back()->with('success', 'Task marked as complete');
        } catch (\Exception $e) {
            Log::error('Error marking task complete: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function markIncomplete($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $result = $this->toDoService->markTaskIncomplete($user, $listId, $taskId);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to mark task incomplete');
            }

            return back()->with('success', 'Task marked as incomplete');
        } catch (\Exception $e) {
            Log::error('Error marking task incomplete: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $status = $request->input('status');

            if (!$status) {
                return back()->with('error', 'Status is required');
            }

            $result = $this->toDoService->updateTask($user, $listId, $taskId, ['status' => $status]);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to update task status');
            }

            return back()->with('success', 'Task status updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating task status: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updatePriority($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $priority = $request->input('priority');

            if (!$priority) {
                return back()->with('error', 'Priority is required');
            }

            $result = $this->toDoService->updateTaskPriority($user, $listId, $taskId, $priority);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to update priority');
            }

            return back()->with('success', 'Task priority updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating task priority: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateDueDate($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $dueDateTime = $request->input('dueDateTime');

            if (!$dueDateTime) {
                return back()->with('error', 'Due date is required');
            }

            $result = $this->toDoService->updateTaskDueDate($user, $listId, $taskId, $dueDateTime);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to update due date');
            }

            return back()->with('success', 'Task due date updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating task due date: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateTitle($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $title = $request->input('title');

            if (!$title) {
                return back()->with('error', 'Title is required');
            }

            $result = $this->toDoService->updateTaskTitle($user, $listId, $taskId, $title);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to update title');
            }

            return back()->with('success', 'Task title updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating task title: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function moveToList($listId, $taskId, Request $request)
    {
        try {
            $user = Auth::user();
            $toListId = $request->input('toListId');

            if (!$toListId) {
                return back()->with('error', 'Target list is required');
            }

            $result = $this->toDoService->moveTaskToList($user, $listId, $toListId, $taskId);

            if (!$result['success']) {
                return back()->with('error', $result['error'] ?? 'Failed to move task');
            }

            return back()->with('success', 'Task moved successfully');
        } catch (\Exception $e) {
            Log::error('Error moving task: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }
}
