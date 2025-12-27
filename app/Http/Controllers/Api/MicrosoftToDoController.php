<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MicrosoftToDoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MicrosoftToDoController extends Controller
{
    protected $toDoService;

    public function __construct(MicrosoftToDoService $toDoService)
    {
        $this->toDoService = $toDoService;
    }

    public function lists(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $result = $this->toDoService->fetchTodoLists($user);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'To Do lists fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@lists: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function tasksByList(Request $request, $listId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID is required'
                ], 400);
            }

            $result = $this->toDoService->fetchTodoTasksByList($user, $listId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'count' => count($result['data']),
                'message' => 'To Do tasks fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@tasksByList: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function allTasks(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $result = $this->toDoService->fetchAllTodoTasks($user);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'count' => $result['count'],
                'message' => 'All To Do tasks fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@allTasks: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function taskDetail(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $result = $this->toDoService->fetchTodoTaskDetail($user, $listId, $taskId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'To Do task detail fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@taskDetail: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateTask(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $updates = $request->only(['title', 'body', 'dueDateTime', 'priority', 'status', 'isReminderOn']);

            if (empty($updates)) {
                return response()->json([
                    'success' => false,
                    'error' => 'At least one field to update is required'
                ], 400);
            }

            $result = $this->toDoService->updateTask($user, $listId, $taskId, $updates);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task updated successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@updateTask: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markComplete(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $result = $this->toDoService->markTaskComplete($user, $listId, $taskId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task marked as complete'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@markComplete: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markIncomplete(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $result = $this->toDoService->markTaskIncomplete($user, $listId, $taskId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task marked as incomplete'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@markIncomplete: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updatePriority(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $priority = $request->input('priority');
            if (!$priority) {
                return response()->json([
                    'success' => false,
                    'error' => 'Priority field is required (low, normal, or high)'
                ], 400);
            }

            $result = $this->toDoService->updateTaskPriority($user, $listId, $taskId, $priority);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task priority updated successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@updatePriority: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateDueDate(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $dueDateTime = $request->input('dueDateTime');
            if (!$dueDateTime) {
                return response()->json([
                    'success' => false,
                    'error' => 'dueDateTime field is required (ISO 8601 format: 2025-12-25T10:00:00)'
                ], 400);
            }

            $result = $this->toDoService->updateTaskDueDate($user, $listId, $taskId, $dueDateTime);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task due date updated successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@updateDueDate: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function moveTask(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $toListId = $request->input('toListId');
            if (!$toListId) {
                return response()->json([
                    'success' => false,
                    'error' => 'toListId field is required'
                ], 400);
            }

            $result = $this->toDoService->moveTaskToList($user, $listId, $toListId, $taskId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'Task moved successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@moveTask: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function taskAttachments(Request $request, $listId, $taskId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            if (!$listId || !$taskId) {
                return response()->json([
                    'success' => false,
                    'error' => 'List ID and Task ID are required'
                ], 400);
            }

            $result = $this->toDoService->fetchTaskAttachments($user, $listId, $taskId);

            if (!$result['success']) {
                return response()->json($result, 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'count' => $result['count'],
                'message' => 'Task attachments fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in MicrosoftToDoController@taskAttachments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
