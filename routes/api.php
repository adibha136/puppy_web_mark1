<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public routes - no authentication required
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('auth/microsoft-login', [AuthController::class, 'microsoftLogin']);
Route::post('auth/two-factor-login', [AuthController::class, 'twoFactorLogin']);

// Mobile Microsoft OAuth routes
Route::get('auth/microsoft/mobile/url', [\App\Http\Controllers\Api\MobileMicrosoftAuthController::class, 'getAuthUrl']);
Route::post('auth/microsoft/mobile/callback', [\App\Http\Controllers\Api\MobileMicrosoftAuthController::class, 'handleCallback']);
Route::post('auth/microsoft/mobile/exchange', [\App\Http\Controllers\Api\MobileMicrosoftAuthController::class, 'exchangeCode']);
Route::post('auth/microsoft/sync-profile-image', [\App\Http\Controllers\Api\MobileMicrosoftAuthController::class, 'syncProfileImage'])->middleware('api.auth');

// Mobile Google OAuth routes
Route::get('auth/google/mobile/url', [\App\Http\Controllers\Api\MobileGoogleAuthController::class, 'getAuthUrl']);
Route::post('auth/google/mobile/callback', [\App\Http\Controllers\Api\MobileGoogleAuthController::class, 'handleCallback']);

// Mobile Apple OAuth routes
Route::get('auth/apple/mobile/url', [\App\Http\Controllers\Api\MobileAppleAuthController::class, 'getAuthUrl']);
Route::post('auth/apple/mobile/callback', [\App\Http\Controllers\Api\MobileAppleAuthController::class, 'handleCallback']);

// Protected routes - require authentication
Route::middleware(['api.auth', 'api.rate_limit'])->group(function () {
    // Authentication endpoints
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);
    Route::get('auth/me', [AuthController::class, 'me']);
    
    // User roles and permissions
    Route::get('user/roles-permissions', [AuthController::class, 'rolesAndPermissions']);
    
    // Dynamic menu based on permissions
    Route::get('user/menu', [AuthController::class, 'menu']);
    
    // Dashboard
    Route::get('dashboard', [\App\Http\Controllers\Api\DashboardController::class, 'index']);
    
    // Client management
    Route::get('clients/list', [\App\Http\Controllers\Api\ClientController::class, 'fetch']);
    Route::get('clients/{id}/details', [\App\Http\Controllers\Api\ClientController::class, 'details']);
    Route::apiResource('clients', \App\Http\Controllers\Api\ClientController::class);
    
    // Attendance routes
    Route::post('attendance/clock-in', [\App\Http\Controllers\Api\AttendanceController::class, 'clockIn']);
    Route::post('attendance/clock-out', [\App\Http\Controllers\Api\AttendanceController::class, 'clockOut']);
    Route::get('attendance/today', [\App\Http\Controllers\Api\AttendanceController::class, 'todayAttendance']);
    Route::get('attendance/activity-today', [\App\Http\Controllers\Api\AttendanceController::class, 'activityToday']);
    Route::post('attendance/update-activity', [\App\Http\Controllers\Api\AttendanceController::class, 'updateActivity']);
    Route::get('attendance/history', [\App\Http\Controllers\Api\AttendanceController::class, 'attendanceHistory']);
    Route::get('attendance/allowed-days', [\App\Http\Controllers\Api\AttendanceController::class, 'allowedClockDays']);
    Route::get('attendance/shift-details', [\App\Http\Controllers\Api\AttendanceController::class, 'shiftDetails']);
    Route::get('attendance/clock-in-methods', [\App\Http\Controllers\Api\AttendanceController::class, 'getClockInMethods']);
    Route::post('attendance/clock-in-methods', [\App\Http\Controllers\Api\AttendanceController::class, 'updateClockInMethods']);
});

// Rate limiting for authentication endpoints
Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('auth/microsoft-login', [AuthController::class, 'microsoftLogin']);
    Route::post('auth/two-factor-login', [AuthController::class, 'twoFactorLogin']);
});

// User Management API Routes
Route::apiResource('users', \App\Http\Controllers\Api\UserController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('users/roles', [\App\Http\Controllers\Api\UserController::class, 'roles'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('users/permissions', [\App\Http\Controllers\Api\UserController::class, 'permissions'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('users/designations', [\App\Http\Controllers\Api\UserController::class, 'designations'])->middleware(['api.auth', 'api.rate_limit']);

// Label Management API Routes
Route::apiResource('labels', \App\Http\Controllers\Api\LabelController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('labels/{label}/stats', [\App\Http\Controllers\Api\LabelController::class, 'stats'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('labels/popular', [\App\Http\Controllers\Api\LabelController::class, 'popular'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('labels/suggestions', [\App\Http\Controllers\Api\LabelController::class, 'suggestions'])->middleware(['api.auth', 'api.rate_limit']);

// Project Management API Routes - Specific routes must come BEFORE apiResource
Route::get('projects/list', [\App\Http\Controllers\Api\ProjectController::class, 'projectList'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('projects/categories', [\App\Http\Controllers\Api\ProjectController::class, 'categories'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('projects/{project}/stats', [\App\Http\Controllers\Api\ProjectController::class, 'stats'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('projects/{project}/status', [\App\Http\Controllers\Api\ProjectController::class, 'updateStatus'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('projects/{project}/members', [\App\Http\Controllers\Api\ProjectController::class, 'members'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('projects/{project}/members', [\App\Http\Controllers\Api\ProjectController::class, 'addMember'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('projects/{project}/members', [\App\Http\Controllers\Api\ProjectController::class, 'removeMember'])->middleware(['api.auth', 'api.rate_limit']);

// Project CRUD API Routes
Route::apiResource('projects', \App\Http\Controllers\Api\ProjectController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('projects/assignment/details', [\App\Http\Controllers\Api\ProjectController::class, 'assignmentDetails'])->middleware(['api.auth', 'api.rate_limit']);

// Project Category Management API Routes
Route::get('project-categories/all', [\App\Http\Controllers\Api\ProjectCategoryController::class, 'list'])->middleware(['api.auth', 'api.rate_limit']);
Route::apiResource('project-categories', \App\Http\Controllers\Api\ProjectCategoryController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('project-categories/{projectCategory}/stats', [\App\Http\Controllers\Api\ProjectCategoryController::class, 'stats'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('project-categories/popular', [\App\Http\Controllers\Api\ProjectCategoryController::class, 'popular'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('project-categories/suggestions', [\App\Http\Controllers\Api\ProjectCategoryController::class, 'suggestions'])->middleware(['api.auth', 'api.rate_limit']);

// Project Geolocation Management API Routes
Route::get('project-geolocations/dropdown', [\App\Http\Controllers\Api\ProjectGeolocationController::class, 'dropdown'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('project-geolocations/map-markers', [\App\Http\Controllers\Api\ProjectGeolocationController::class, 'mapMarkers'])->middleware(['api.auth', 'api.rate_limit']);
Route::apiResource('project-geolocations', \App\Http\Controllers\Api\ProjectGeolocationController::class)->middleware(['api.auth', 'api.rate_limit']);

// Simplified Project Creation API Route
Route::post('projects/create', [\App\Http\Controllers\Api\CreateProjectController::class, 'store'])->middleware(['api.auth', 'api.rate_limit']);

// Simplified Task Creation API Route
Route::post('tasks/create', [\App\Http\Controllers\Api\CreateTaskController::class, 'store'])->middleware(['api.auth', 'api.rate_limit']);

// Simplified Client Creation API Route
Route::post('clients/create', [\App\Http\Controllers\Api\CreateClientController::class, 'store'])->middleware(['api.auth', 'api.rate_limit']);

// Simplified Leave Creation API Route
Route::post('leaves/create', [\App\Http\Controllers\Api\CreateLeaveController::class, 'store'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('leaves/{id}/files', [\App\Http\Controllers\Api\CreateLeaveController::class, 'uploadFiles'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('leaves/{leaveId}/files/{fileId}', [\App\Http\Controllers\Api\CreateLeaveController::class, 'deleteFile'])->middleware(['api.auth', 'api.rate_limit']);

// Leave Types and Management Routes
Route::get('leaves/types', [\App\Http\Controllers\Api\LeaveController::class, 'types'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('leaves/balance', [\App\Http\Controllers\Api\LeaveController::class, 'balance'])->middleware(['api.auth', 'api.rate_limit']);
Route::apiResource('leaves', \App\Http\Controllers\Api\LeaveController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::post('leaves/{leave}/approve', [\App\Http\Controllers\Api\LeaveController::class, 'approve'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('leaves/{leave}/reject', [\App\Http\Controllers\Api\LeaveController::class, 'reject'])->middleware(['api.auth', 'api.rate_limit']);

// Department Management API Routes (View Only)
Route::apiResource('departments', \App\Http\Controllers\Api\DepartmentController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('departments/{department}/members', [\App\Http\Controllers\Api\DepartmentController::class, 'members'])->middleware(['api.auth', 'api.rate_limit']);

// Member Management API Routes (View Only)
Route::apiResource('members', \App\Http\Controllers\Api\MemberController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('members/department/{departmentId}', [\App\Http\Controllers\Api\MemberController::class, 'byDepartment'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('members/departments', [\App\Http\Controllers\Api\MemberController::class, 'departments'])->middleware(['api.auth', 'api.rate_limit']);

Route::get('tasks/dropdowns', [\App\Http\Controllers\Api\TaskController::class, 'dropdowns'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/map-markers/debug', [\App\Http\Controllers\Api\TaskController::class, 'mapMarkersDebug'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/map-markers', [\App\Http\Controllers\Api\TaskController::class, 'mapMarkers'])->middleware(['api.auth', 'api.rate_limit']);
Route::apiResource('tasks', \App\Http\Controllers\Api\TaskController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/stats', [\App\Http\Controllers\Api\TaskController::class, 'stats'])->middleware(['api.auth', 'api.rate_limit']);

Route::put('tasks/{task}/status', [\App\Http\Controllers\Api\TaskController::class, 'updateStatus'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/complete', [\App\Http\Controllers\Api\TaskController::class, 'markAsCompleted'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/assignees', [\App\Http\Controllers\Api\TaskController::class, 'assignees'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/assignees', [\App\Http\Controllers\Api\TaskController::class, 'addAssignee'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('tasks/{task}/assignees', [\App\Http\Controllers\Api\TaskController::class, 'removeAssignee'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/labels', [\App\Http\Controllers\Api\TaskController::class, 'labels'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/board-columns', [\App\Http\Controllers\Api\TaskController::class, 'boardColumns'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/categories', [\App\Http\Controllers\Api\TaskController::class, 'categories'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('projects/{project}/milestones', [\App\Http\Controllers\Api\TaskController::class, 'milestones'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/ai-view', [\App\Http\Controllers\Api\TaskController::class, 'aiView'])->middleware(['api.auth', 'api.rate_limit']);

// Task Timer Routes
Route::post('tasks/{task}/timer/start', [\App\Http\Controllers\Api\TaskController::class, 'startTimer'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/timer/stop', [\App\Http\Controllers\Api\TaskController::class, 'stopTimer'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/timer/pause', [\App\Http\Controllers\Api\TaskController::class, 'pauseTimer'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/timer/resume', [\App\Http\Controllers\Api\TaskController::class, 'resumeTimer'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/timer/state', [\App\Http\Controllers\Api\TaskController::class, 'getTimerState'])->middleware(['api.auth', 'api.rate_limit']);

// Task File Upload Routes
Route::post('tasks/{task}/files', [\App\Http\Controllers\Api\TaskController::class, 'uploadFile'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('tasks/{task}/attachments/{attachment}', [\App\Http\Controllers\Api\TaskController::class, 'deleteAttachment'])->middleware(['api.auth', 'api.rate_limit']);

// Task Sub Task Routes
Route::get('tasks/{task}/subtasks', [\App\Http\Controllers\Api\TaskController::class, 'getSubTasks'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/subtasks', [\App\Http\Controllers\Api\TaskController::class, 'addSubTask'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('tasks/{task}/subtasks/{subtask}', [\App\Http\Controllers\Api\TaskController::class, 'updateSubTask'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('tasks/{task}/subtasks/{subtask}', [\App\Http\Controllers\Api\TaskController::class, 'deleteSubTask'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('tasks/{task}/subtasks/{subtask}/complete', [\App\Http\Controllers\Api\TaskController::class, 'toggleSubTaskComplete'])->middleware(['api.auth', 'api.rate_limit']);

// Task Comment Routes
Route::post('tasks/{task}/comments', [\App\Http\Controllers\Api\TaskController::class, 'addComment'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/comments', [\App\Http\Controllers\Api\TaskController::class, 'getComments'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('tasks/{task}/comments/{comment}', [\App\Http\Controllers\Api\TaskController::class, 'updateComment'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('tasks/{task}/comments/{comment}', [\App\Http\Controllers\Api\TaskController::class, 'deleteComment'])->middleware(['api.auth', 'api.rate_limit']);

// Task Note Routes
Route::post('tasks/{task}/notes', [\App\Http\Controllers\Api\TaskController::class, 'addNote'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/{task}/notes', [\App\Http\Controllers\Api\TaskController::class, 'getNotes'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('tasks/{task}/notes/{note}', [\App\Http\Controllers\Api\TaskController::class, 'updateNote'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('tasks/{task}/notes/{note}', [\App\Http\Controllers\Api\TaskController::class, 'deleteNote'])->middleware(['api.auth', 'api.rate_limit']);

// Task History Routes
Route::get('tasks/{task}/history', [\App\Http\Controllers\Api\TaskController::class, 'getHistory'])->middleware(['api.auth', 'api.rate_limit']);

// Task Timesheet Routes
Route::get('tasks/{task}/timesheet', [\App\Http\Controllers\Api\TaskController::class, 'getTimesheet'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('tasks/assigned/timer-details', [\App\Http\Controllers\Api\TaskController::class, 'getAssignedTasksTimerDetails'])->middleware(['api.auth', 'api.rate_limit']);

// Legacy/Incorrect URL support - for backward compatibility
Route::get('account/tasks/{task}', [\App\Http\Controllers\Api\TaskController::class, 'show'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('account/tasks/{task}/files', [\App\Http\Controllers\Api\TaskController::class, 'files'])->middleware(['api.auth', 'api.rate_limit']);

// Click List API Routes
Route::apiResource('click-lists', \App\Http\Controllers\Api\ClickListController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('click-lists/{clickList}/items', [\App\Http\Controllers\Api\ClickListController::class, 'items'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('click-lists/{clickList}/items', [\App\Http\Controllers\Api\ClickListController::class, 'addItem'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('click-lists/{clickList}/items', [\App\Http\Controllers\Api\ClickListController::class, 'removeItem'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('click-lists/{clickList}/track-click', [\App\Http\Controllers\Api\ClickListController::class, 'trackClick'])->middleware(['api.auth', 'api.rate_limit']);

// Calendar Management API Routes
Route::get('calendars/upcoming', [\App\Http\Controllers\Api\CalendarController::class, 'upcomingEvents'])->middleware(['api.auth', 'api.rate_limit']);
Route::apiResource('calendars', \App\Http\Controllers\Api\CalendarController::class)->middleware(['api.auth', 'api.rate_limit']);
Route::get('calendars/{id}/events', [\App\Http\Controllers\Api\CalendarController::class, 'events'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('calendar-events', [\App\Http\Controllers\Api\CalendarController::class, 'createEvent'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('calendar-events/{eventId}', [\App\Http\Controllers\Api\CalendarController::class, 'getEvent'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('calendar-events/{eventId}', [\App\Http\Controllers\Api\CalendarController::class, 'updateEvent'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('calendar-events/{eventId}', [\App\Http\Controllers\Api\CalendarController::class, 'deleteEvent'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('calendar-events/{eventId}/sync-status', [\App\Http\Controllers\Api\CalendarController::class, 'getEventSyncStatus'])->middleware(['api.auth', 'api.rate_limit']);

// Microsoft To Do Management API Routes
Route::get('microsoft-todo/lists', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'lists'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/lists/{listId}/tasks', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'tasksByList'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/all-tasks', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'allTasks'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/lists/{listId}/tasks/{taskId}', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'taskDetail'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updateTask'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/complete', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'markComplete'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/incomplete', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'markIncomplete'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}/priority', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updatePriority'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}/due-date', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updateDueDate'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/move', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'moveTask'])->middleware(['api.auth', 'api.rate_limit']);

// Device Token Management API Routes
Route::post('device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'store'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'destroy'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'list'])->middleware(['api.auth', 'api.rate_limit']);

// Notification Management API Routes
Route::get('notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('notifications/count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('notifications/mark-all/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('notifications/{id}', [\App\Http\Controllers\Api\NotificationController::class, 'show'])->middleware(['api.auth', 'api.rate_limit']);
Route::put('notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('notifications/{id}', [\App\Http\Controllers\Api\NotificationController::class, 'destroy'])->middleware(['api.auth', 'api.rate_limit']);
Route::delete('notifications', [\App\Http\Controllers\Api\NotificationController::class, 'destroyAll'])->middleware(['api.auth', 'api.rate_limit']);

// Microsoft To Do API Routes
Route::get('microsoft-todo/lists', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'lists'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/all-tasks', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'allTasks'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/lists/{listId}/tasks', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'tasksByList'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/lists/{listId}/tasks/{taskId}', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'taskDetail'])->middleware(['api.auth', 'api.rate_limit']);
Route::get('microsoft-todo/lists/{listId}/tasks/{taskId}/attachments', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'taskAttachments'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updateTask'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/mark-complete', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'markComplete'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/mark-incomplete', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'markIncomplete'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}/priority', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updatePriority'])->middleware(['api.auth', 'api.rate_limit']);
Route::patch('microsoft-todo/lists/{listId}/tasks/{taskId}/due-date', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'updateDueDate'])->middleware(['api.auth', 'api.rate_limit']);
Route::post('microsoft-todo/lists/{listId}/tasks/{taskId}/move', [\App\Http\Controllers\Api\MicrosoftToDoController::class, 'moveTask'])->middleware(['api.auth', 'api.rate_limit']);

// Additional API routes for other modules can be added here
Route::group(['namespace' => 'App\Http\Controllers\Api'], function () {
    // Additional routes can be added here
});
