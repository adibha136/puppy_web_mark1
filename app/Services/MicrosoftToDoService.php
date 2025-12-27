<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MicrosoftToDoService
{
    private const TOKEN_REFRESH_BUFFER = 300;
    private const MICROSOFT_GRAPH_API = 'https://graph.microsoft.com/v1.0';

    public function validateMicrosoftAccess($user)
    {
        try {
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not authenticated',
                    'code' => 'AUTH_FAILED'
                ];
            }

            $company = $user->company;
            if (!$company) {
                return [
                    'success' => false,
                    'error' => 'User not associated with a company',
                    'code' => 'NO_COMPANY'
                ];
            }

            if (!$company->outlook_access_token) {
                return [
                    'success' => false,
                    'error' => 'No Microsoft access token found',
                    'code' => 'NO_TOKEN'
                ];
            }

            $tokenExpiresAt = $company->outlook_token_expires_at;
            $refreshBuffer = now()->addSeconds(self::TOKEN_REFRESH_BUFFER);

            if ($tokenExpiresAt && $tokenExpiresAt <= $refreshBuffer) {
                $refreshed = $this->refreshOutlookToken($company);
                if (!$refreshed) {
                    return [
                        'success' => false,
                        'error' => 'Microsoft token expired and refresh failed. Please reconnect.',
                        'code' => 'TOKEN_EXPIRED'
                    ];
                }
                $company = $company->fresh();
            }

            if (!$company->outlook_access_token) {
                return [
                    'success' => false,
                    'error' => 'No Microsoft access token found',
                    'code' => 'NO_TOKEN'
                ];
            }

            return [
                'success' => true,
                'company_id' => $company->id,
                'user_id' => $user->id
            ];
        } catch (\Exception $e) {
            Log::error('Microsoft access validation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Validation error: ' . $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ];
        }
    }

    private function refreshOutlookToken($company)
    {
        try {
            if (!$company->outlook_refresh_token) {
                Log::warning('No refresh token available for company', ['company_id' => $company->id]);
                return false;
            }

            $settings = DB::table('global_settings')->first();
            if (!$settings || !$settings->outlook_client_id || !$settings->outlook_client_secret) {
                Log::warning('Outlook credentials not configured', ['company_id' => $company->id]);
                return false;
            }

            $tenant = $settings->outlook_tenant_id ?? 'common';
            $tokenUrl = "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token";

            $response = Http::post($tokenUrl, [
                'client_id' => $settings->outlook_client_id,
                'client_secret' => $settings->outlook_client_secret,
                'refresh_token' => $company->outlook_refresh_token,
                'grant_type' => 'refresh_token',
                'scope' => 'Tasks.Read offline_access'
            ]);

            if (!$response->successful()) {
                Log::error('Microsoft token refresh failed', [
                    'company_id' => $company->id,
                    'response' => $response->json()
                ]);
                return false;
            }

            $data = $response->json();
            $expiresIn = $data['expires_in'] ?? 3600;

            $company->update([
                'outlook_access_token' => $data['access_token'],
                'outlook_refresh_token' => $data['refresh_token'] ?? $company->outlook_refresh_token,
                'outlook_token_expires_at' => now()->addSeconds($expiresIn)
            ]);

            Log::info('Microsoft token refreshed successfully', [
                'company_id' => $company->id,
                'expires_at' => $company->outlook_token_expires_at
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Microsoft token refresh exception: ' . $e->getMessage(), [
                'company_id' => $company->id
            ]);
            return false;
        }
    }

    public function fetchTodoLists($user)
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            Log::info('To Do lists - validation result', ['success' => $validation['success'], 'code' => $validation['code'] ?? null]);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            Log::info('To Do lists - calling Microsoft API', ['company_id' => $company->id]);

            $response = Http::withToken($accessToken)
                ->get(self::MICROSOFT_GRAPH_API . '/me/todo/lists');

            Log::info('To Do lists - response status', ['status' => $response->status()]);

            if ($response->successful()) {
                $lists = $response->json('value', []);
                Log::info('To Do lists - fetched', ['count' => count($lists)]);
                return [
                    'success' => true,
                    'data' => $lists
                ];
            } elseif ($response->status() === 401) {
                Log::warning('To Do lists - token expired, attempting refresh');
                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    return $this->fetchTodoLists($user);
                }
                return [
                    'success' => false,
                    'error' => 'Microsoft token expired',
                    'code' => 'TOKEN_EXPIRED'
                ];
            }

            $responseBody = $response->json();
            $errorMsg = $responseBody['error']['message'] ?? $responseBody['error'] ?? 'Failed to fetch to-do lists';
            Log::error('Failed to fetch Microsoft To Do lists', [
                'status' => $response->status(),
                'error' => $errorMsg,
                'full_response' => $responseBody
            ]);
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'FETCH_ERROR',
                'status' => $response->status()
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching To Do lists: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function fetchTodoTasksByList($user, $listId)
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            $response = Http::withToken($accessToken)
                ->get(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$listId}/tasks", [
                    '\$filter' => 'status ne \'completed\'',
                    '\$select' => 'id,title,bodyContent,bodyContentType,importance,dueDateTime,isReminderOn,status,createdDateTime,lastModifiedDateTime,categories,hasAttachments,recurrence,isCompleted,completedDateTime'
                ]);

            if ($response->successful()) {
                $tasks = $response->json('value', []);
                $firstTask = $tasks[0] ?? null;
                Log::info('Tasks list fetched from list', [
                    'list_id' => $listId,
                    'count' => count($tasks),
                    'first_task_keys' => $firstTask ? array_keys($firstTask) : [],
                    'first_task_bodyContent' => $firstTask['bodyContent'] ?? 'MISSING',
                    'first_task_bodyPreview' => $firstTask['bodyPreview'] ?? 'MISSING'
                ]);
                return [
                    'success' => true,
                    'data' => $tasks
                ];
            } elseif ($response->status() === 401) {
                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    return $this->fetchTodoTasksByList($user, $listId);
                }
                return [
                    'success' => false,
                    'error' => 'Microsoft token expired',
                    'code' => 'TOKEN_EXPIRED'
                ];
            }

            $responseBody = $response->json();
            $errorMsg = $responseBody['error']['message'] ?? $responseBody['error'] ?? 'Failed to fetch tasks';
            Log::error('Failed to fetch Microsoft To Do tasks', [
                'status' => $response->status(),
                'error' => $errorMsg,
                'full_response' => $responseBody,
                'list_id' => $listId
            ]);
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'FETCH_ERROR',
                'status' => $response->status()
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching To Do tasks: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function fetchAllTodoTasks($user)
    {
        try {
            $listsResult = $this->fetchTodoLists($user);

            if (!$listsResult['success']) {
                return $listsResult;
            }

            $allTasks = [];

            foreach ($listsResult['data'] as $list) {
                $tasksResult = $this->fetchTodoTasksByList($user, $list['id']);

                if ($tasksResult['success']) {
                    foreach ($tasksResult['data'] as $task) {
                        $task['listId'] = $list['id'];
                        $task['listDisplayName'] = $list['displayName'];
                        $allTasks[] = $task;
                    }
                }
            }

            return [
                'success' => true,
                'data' => $allTasks,
                'count' => count($allTasks)
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching all To Do tasks: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function fetchTodoTaskDetail($user, $listId, $taskId)
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            $response = Http::withToken($accessToken)
                ->get(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$listId}/tasks/{$taskId}", [
                    '\$select' => 'id,title,bodyContent,bodyContentType,importance,dueDateTime,isReminderOn,status,createdDateTime,lastModifiedDateTime,categories,hasAttachments,recurrence,isCompleted,completedDateTime'
                ]);

            if ($response->successful()) {
                $task = $response->json();
                $task['listId'] = $listId;
                
                Log::info('Task detail fetched', [
                    'task_id' => $task['id'] ?? null,
                    'title' => $task['title'] ?? null,
                    'has_bodyContent' => isset($task['bodyContent']),
                    'bodyContent_value' => $task['bodyContent'] ?? 'MISSING',
                    'has_bodyPreview' => isset($task['bodyPreview']),
                    'bodyPreview_value' => $task['bodyPreview'] ?? 'MISSING',
                    'has_attachments' => $task['hasAttachments'] ?? false,
                    'categories_count' => count($task['categories'] ?? []),
                    'has_recurrence' => isset($task['recurrence']) && $task['recurrence'] !== null,
                    'all_keys' => array_keys($task)
                ]);
                
                return [
                    'success' => true,
                    'data' => $task
                ];
            } elseif ($response->status() === 401) {
                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    return $this->fetchTodoTaskDetail($user, $listId, $taskId);
                }
                return [
                    'success' => false,
                    'error' => 'Microsoft token expired',
                    'code' => 'TOKEN_EXPIRED'
                ];
            }

            $responseBody = $response->json();
            $errorMsg = $responseBody['error']['message'] ?? $responseBody['error'] ?? 'Failed to fetch task details';
            Log::error('Failed to fetch To Do task details', [
                'status' => $response->status(),
                'error' => $errorMsg,
                'full_response' => $responseBody,
                'task_id' => $taskId,
                'list_id' => $listId
            ]);
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'FETCH_ERROR',
                'status' => $response->status()
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching To Do task details: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function updateTask($user, $listId, $taskId, $updates = [])
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            $payload = [];
            
            if (isset($updates['title'])) {
                $payload['title'] = $updates['title'];
            }
            if (isset($updates['body'])) {
                $payload['bodyContent'] = $updates['body'];
                $payload['bodyContentType'] = 'text';
            }
            if (isset($updates['dueDateTime'])) {
                $dueDateTime = $updates['dueDateTime'];
                if (is_string($dueDateTime)) {
                    $payload['dueDateTime'] = [
                        'dateTime' => $dueDateTime,
                        'timeZone' => 'UTC'
                    ];
                } elseif (is_array($dueDateTime)) {
                    $payload['dueDateTime'] = $dueDateTime;
                }
            }
            if (isset($updates['priority'])) {
                $payload['importance'] = $updates['priority'];
            }
            if (isset($updates['status'])) {
                $payload['status'] = $updates['status'];
            }
            if (isset($updates['isReminderOn'])) {
                $payload['isReminderOn'] = $updates['isReminderOn'];
            }

            $response = Http::withToken($accessToken)
                ->patch(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$listId}/tasks/{$taskId}", $payload);

            if ($response->successful()) {
                Log::info('Task updated successfully', [
                    'list_id' => $listId,
                    'task_id' => $taskId,
                    'updates' => array_keys($updates)
                ]);
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            } elseif ($response->status() === 401) {
                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    return $this->updateTask($user, $listId, $taskId, $updates);
                }
                return [
                    'success' => false,
                    'error' => 'Microsoft token expired',
                    'code' => 'TOKEN_EXPIRED'
                ];
            }

            $responseBody = $response->json();
            $errorMsg = $responseBody['error']['message'] ?? $responseBody['error'] ?? 'Failed to update task';
            Log::error('Failed to update Microsoft To Do task', [
                'status' => $response->status(),
                'error' => $errorMsg,
                'full_response' => $responseBody,
                'task_id' => $taskId,
                'list_id' => $listId,
                'payload_keys' => array_keys($payload)
            ]);
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'UPDATE_ERROR',
                'status' => $response->status()
            ];
        } catch (\Exception $e) {
            Log::error('Error updating To Do task: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function markTaskComplete($user, $listId, $taskId)
    {
        return $this->updateTask($user, $listId, $taskId, ['status' => 'completed']);
    }

    public function markTaskIncomplete($user, $listId, $taskId)
    {
        return $this->updateTask($user, $listId, $taskId, ['status' => 'notStarted']);
    }

    public function updateTaskTitle($user, $listId, $taskId, $title)
    {
        return $this->updateTask($user, $listId, $taskId, ['title' => $title]);
    }

    public function updateTaskDescription($user, $listId, $taskId, $description)
    {
        return $this->updateTask($user, $listId, $taskId, ['body' => $description]);
    }

    public function updateTaskPriority($user, $listId, $taskId, $priority)
    {
        $validPriorities = ['low', 'normal', 'high'];
        if (!in_array($priority, $validPriorities)) {
            return [
                'success' => false,
                'error' => 'Invalid priority. Must be: low, normal, or high',
                'code' => 'INVALID_PRIORITY'
            ];
        }
        return $this->updateTask($user, $listId, $taskId, ['priority' => $priority]);
    }

    public function updateTaskDueDate($user, $listId, $taskId, $dueDateTime)
    {
        try {
            if (!$this->isValidDateTime($dueDateTime)) {
                return [
                    'success' => false,
                    'error' => 'Invalid date format. Use ISO 8601 format (e.g., 2025-12-25T10:00:00)',
                    'code' => 'INVALID_DATE_FORMAT'
                ];
            }
            return $this->updateTask($user, $listId, $taskId, ['dueDateTime' => $dueDateTime]);
        } catch (\Exception $e) {
            Log::error('Error updating task due date: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function moveTaskToList($user, $fromListId, $toListId, $taskId)
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            $taskDetail = $this->fetchTodoTaskDetail($user, $fromListId, $taskId);
            if (!$taskDetail['success']) {
                return $taskDetail;
            }

            $task = $taskDetail['data'];
            $createPayload = [
                'title' => $task['title'] ?? '',
                'bodyContent' => $task['bodyContent'] ?? '',
                'bodyContentType' => $task['bodyContentType'] ?? 'text',
                'importance' => $task['importance'] ?? 'normal',
                'isReminderOn' => $task['isReminderOn'] ?? false,
                'categories' => $task['categories'] ?? []
            ];

            if (isset($task['dueDateTime']) && $task['dueDateTime'] !== null) {
                $createPayload['dueDateTime'] = $task['dueDateTime'];
            }

            if (isset($task['recurrence']) && $task['recurrence'] !== null) {
                $createPayload['recurrence'] = $task['recurrence'];
            }

            $createResponse = Http::withToken($accessToken)
                ->post(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$toListId}/tasks", $createPayload);

            if (!$createResponse->successful()) {
                $createResponseBody = $createResponse->json();
                $createErrorMsg = $createResponseBody['error']['message'] ?? $createResponseBody['error'] ?? 'Failed to create task in new list';
                Log::error('Failed to create task in new list', [
                    'status' => $createResponse->status(),
                    'error' => $createErrorMsg,
                    'full_response' => $createResponseBody,
                    'to_list_id' => $toListId
                ]);
                return [
                    'success' => false,
                    'error' => $createErrorMsg,
                    'code' => 'CREATE_ERROR',
                    'status' => $createResponse->status()
                ];
            }

            $deleteResponse = Http::withToken($accessToken)
                ->delete(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$fromListId}/tasks/{$taskId}");

            if (!$deleteResponse->successful()) {
                $deleteResponseBody = $deleteResponse->json();
                $deleteErrorMsg = $deleteResponseBody['error']['message'] ?? $deleteResponseBody['error'] ?? 'Failed to delete from original list';
                Log::error('Failed to delete task from old list', [
                    'status' => $deleteResponse->status(),
                    'error' => $deleteErrorMsg,
                    'full_response' => $deleteResponseBody,
                    'from_list_id' => $fromListId,
                    'task_id' => $taskId
                ]);
                return [
                    'success' => false,
                    'error' => 'Task moved but ' . strtolower($deleteErrorMsg),
                    'code' => 'DELETE_ERROR',
                    'status' => $deleteResponse->status()
                ];
            }

            Log::info('Task moved successfully', [
                'from_list' => $fromListId,
                'to_list' => $toListId,
                'task_id' => $taskId
            ]);

            return [
                'success' => true,
                'data' => $createResponse->json(),
                'message' => 'Task moved successfully'
            ];
        } catch (\Exception $e) {
            Log::error('Error moving task to list: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    public function fetchTaskAttachments($user, $listId, $taskId)
    {
        try {
            $validation = $this->validateMicrosoftAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $accessToken = $company->outlook_access_token;

            $response = Http::withToken($accessToken)
                ->get(self::MICROSOFT_GRAPH_API . "/me/todo/lists/{$listId}/tasks/{$taskId}/attachments");

            if ($response->successful()) {
                $attachments = $response->json('value', []);
                Log::info('Task attachments fetched', [
                    'task_id' => $taskId,
                    'list_id' => $listId,
                    'count' => count($attachments)
                ]);
                return [
                    'success' => true,
                    'data' => $attachments,
                    'count' => count($attachments)
                ];
            } elseif ($response->status() === 401) {
                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    return $this->fetchTaskAttachments($user, $listId, $taskId);
                }
                return [
                    'success' => false,
                    'error' => 'Microsoft token expired',
                    'code' => 'TOKEN_EXPIRED'
                ];
            }

            $responseBody = $response->json();
            $errorMsg = $responseBody['error']['message'] ?? $responseBody['error'] ?? 'Failed to fetch attachments';
            Log::error('Failed to fetch task attachments', [
                'status' => $response->status(),
                'error' => $errorMsg,
                'full_response' => $responseBody,
                'task_id' => $taskId,
                'list_id' => $listId
            ]);
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'FETCH_ERROR',
                'status' => $response->status()
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching task attachments: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 'EXCEPTION'
            ];
        }
    }

    private function isValidDateTime($dateTime)
    {
        try {
            \DateTime::createFromFormat('Y-m-d\TH:i:s', $dateTime);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
