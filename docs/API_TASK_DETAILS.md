# API Task Details

## Overview

The API Task Details endpoint provides comprehensive information about a specific task, including core details, related entities (subtasks, files, comments, notes), timesheet entries, and history. This is the REST API version accessible via `/api/account/tasks/{id}`, distinct from the web-based `/account/tasks/{id}` endpoint.

This documentation is based on the implementation in `App\Http\Controllers\Api\TaskController` and actual responses from task ID 32.

## Authentication

- **Required**: Bearer token (API authentication via Sanctum).
- **Middleware**: `api.auth` and `api.rate_limit`.
- **Example Header**: `Authorization: Bearer {token}`

Generate a test token using `php create_test_token.php` (outputs token for admin@renacto.com).

## Main Endpoint

### GET /api/account/tasks/{id}

Retrieves detailed task information.

#### Parameters
- **id** (path): Task ID (e.g., 32).

#### Headers
- `Accept: application/json`

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Task retrieved successfully",
    "data": {
        "id": 32,
        "heading": "sdfsd",
        "description": "<p>fasfasfcsdcsdc</p>",
        "project_id": 11,
        "project": {
            "id": 11,
            "name": "news",
            "short_code": "136sdsa",
            "client": null
        },
        "project_short_code": "136sdsa",
        "start_date": "2025-09-21",
        "due_date": "2025-09-25",
        "priority": "low",
        "status": "incomplete",
        "board_column_id": 1,
        "board_column": {
            "id": 1,
            "column_name": "Incomplete",
            "column_color": null
        },
        "milestone_id": null,
        "milestone": null,
        "is_private": 0,
        "billable": 1,
        "estimate_hours": 0,
        "estimate_minutes": 0,
        "total_estimated_minutes": 0,
        "completed_on": null,
        "created_at": "2025-09-21T14:01:51.000000Z",
        "updated_at": "2025-09-25T09:19:55.000000Z",
        "category": {
            "id": 1,
            "category_name": "dsad"
        },
        "created_by": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        },
        "added_by_user": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        },
        "users": [
            {
                "id": 1,
                "name": "Smart Tech",
                "email": "admin@renacto.com",
                "image": "3ee708add216d59e131be55466546217.png",
                "designation": null
            }
        ],
        "labels": [],
        "subtasks": [],  // Eager-loaded but empty in this case; count may differ
        "comments": [],
        "notes": [],
        "files": [],  // Use dedicated /files endpoint for full list
        "time_logged_entries": [  // Now includes formatted individual log hours
            {
                "id": 63,
                "start_time": "2025-09-25T09:04:00.000000Z",
                "end_time": "2025-09-25T09:04:00.000000Z",
                "total_hours": "0h 0m",
                "memo": "Task completed",
                "user": {
                    "id": 1,
                    "name": "Smart Tech"
                }
            }
            // ... more entries with formatted "Xh Ym"
        ],  // Use dedicated /timesheet endpoint for full list
        "subtask_count": 1,
        "comment_count": 0,
        "file_count": 2,
        "time_logged": "2h 59m",  // Total net hours excluding breaks, formatted as "Xh Ym"
        "is_overdue": true
    }
}
```

#### Error Responses
- **401 Unauthorized**: `{"message": "Unauthenticated."}`
- **403 Forbidden**: `{"status": "error", "message": "You do not have permission to view this task"}`
- **404 Not Found**: `{"status": "error", "message": "Task not found"}`

#### Permissions
- `view_tasks`: Controls access (added, owned, both, all).
- Private tasks restricted to authorized users.

## Related Endpoints

### GET /api/tasks/{id}/timesheet
Retrieves time log entries for the task.

#### Response Example (Task 32)
```json
{
    "data": [  // Array of 61 entries
        {
            "id": 63,
            "employee": "Smart Tech",
            "start_time": "25-09-2025 09:04",
            "end_time": "25-09-2025 09:04",
            "memo": "Task completed",
            "hours_logged": "0m",
            "total_minutes": 0,
            "formatted_time": "00:00",
            "hourly_rate": 0,
            "earnings": 0,
            "user": {
                "id": 1,
                "name": "Smart Tech",
                "email": "admin@renacto.com"
            }
        },
        // ... more entries
    ],
    "summary": {
        "total_entries": 61,
        "total_minutes": 1271,
        "total_formatted_time": "21:11",
        "total_earnings": 0
    },
    "message": "Task timesheet retrieved successfully."
}
```

### GET /api/tasks/{id}/comments
Retrieves comments (empty for task 32: total 0).

#### Response Structure
```json
{
    "data": [  // Array of comments
        {
            "id": 1,
            "comment": "Comment text",
            "created_at": "2025-09-25T10:00:00.000000Z",
            "user": {
                "id": 1,
                "name": "User Name",
                "email": "user@example.com"
            }
        }
    ],
    "total": 0,
    "message": "Comments retrieved successfully."
}
```

### GET /api/tasks/{id}/notes
Retrieves notes for a specific task.

#### Parameters
- **id** (path): The ID of the task.

#### Headers
- `Accept: application/json`
- `Authorization: Bearer {token}`

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Notes retrieved successfully",
    "data": [
        {
            "id": 101,
            "task_id": 32,
            "note": "This is the first note for the task.",
            "created_at": "2025-09-25T10:30:00.000000Z",
            "updated_at": "2025-09-25T10:30:00.000000Z",
            "user": {
                "id": 1,
                "name": "Smart Tech",
                "email": "admin@renacto.com"
            }
        },
        {
            "id": 102,
            "task_id": 32,
            "note": "This is another note, perhaps an update or a reminder.",
            "created_at": "2025-09-25T11:00:00.000000Z",
            "updated_at": "2025-09-25T11:00:00.000000Z",
            "user": {
                "id": 2,
                "name": "Another User",
                "email": "user@example.com"
            }
        }
        // ... more notes
    ],
    "total": 2
}
```

#### Error Responses
- **401 Unauthorized**: `{"message": "Unauthenticated."}`
- **403 Forbidden**: `{"status": "error", "message": "You do not have permission to view this task"}` (if notes are tied to task visibility)
- **404 Not Found**: `{"status": "error", "message": "Task not found"}` or `{"status": "error", "message": "No notes found for this task"}`

### GET /api/tasks/{id}/history
Retrieves activity history (89 entries for task 32, mostly timer actions).

#### Response Example (Task 32, truncated)
```json
{
    "data": [
        {
            "id": 128,
            "details": "timerStartedBy",
            "board_column_id": null,
            "sub_task_id": null,
            "created_at": "2025-09-25T09:04:09.000000Z",
            "user": {
                "id": 1,
                "name": "Smart Tech",
                "email": "admin@renacto.com"
            }
        },
        // ... 88 more (timerStoppedBy, timerPausedBy, fileActivity, etc.)
    ],
    "total": 89,
    "message": "Task history retrieved successfully."
}
```

### GET /api/account/tasks/{id}/files (Legacy)
Retrieves attached files (2 for task 32).

#### Response Example (Task 32)
```json
{
    "data": [
        {
            "id": 9,
            "filename": "9119255782_STNR26010017779.pdf",
            "size": "639887",
            "extension": "pdf",
            "file_url": "http://192.168.1.9:8000/user-uploads/task-files/32/69991c26133e33e785a853d39cda09ae.pdf",
            "description": null,
            "external_link": null,
            "external_link_name": null,
            "created_at": "2025-09-21T14:54:43.000000Z",
            "added_by": {
                "id": 1,
                "name": "Smart Tech",
                "email": "admin@renacto.com"
            }
        },
        // Second file (duplicate filename)
    ],
    "total": 2,
    "message": "Task files retrieved successfully."
}
```

## Subtasks
- No dedicated GET endpoint for listing subtasks (only POST to add via `/api/tasks/{id}/subtasks`).
- Subtasks are eager-loaded in the main `/tasks/{id}` response under `subtasks` array.
- Structure (when present):
  ```json
  {
      "id": 1,
      "title": "Subtask Title",
      "description": "Description",
      "status": "incomplete",
      "due_date": "2025-09-25",
      "start_date": "2025-09-21",
      "created_at": "2025-09-21T14:00:00.000000Z",
      "completed_on": null,
      "assigned_users": [ /* User objects */ ],
      "files": [ /* File objects */ ],
      "history": [ /* History objects */ ],
      "comments": [],
      "notes": [],
      "time_logs": []
  }
  ```
- For task 32: Empty array, but `subtask_count: 1` (possible data inconsistency; check database if needed).

## Usage Example (PowerShell/Curl)

```powershell
# Fetch main task details
Invoke-WebRequest -Uri 'http://192.168.1.9:8000/api/account/tasks/32' -Headers @{'Authorization'='Bearer {token}'; 'Accept'='application/json'} | Select-Object -ExpandProperty Content

# Fetch timesheet
Invoke-WebRequest -Uri 'http://192.168.1.9:8000/api/tasks/32/timesheet' -Headers @{'Authorization'='Bearer {token}'; 'Accept'='application/json'} | Select-Object -ExpandProperty Content

# Fetch notes
Invoke-WebRequest -Uri 'http://192.168.1.9:8000/api/tasks/32/notes' -Headers @{'Authorization'='Bearer {token}'; 'Accept'='application/json'} | Select-Object -ExpandProperty Content
```

## Time Logging Updates
- The `time_logged` field in the main response now provides the total net logged hours formatted as "Xh Ym" (e.g., "2h 59m"), calculated by summing work time across all time logs while excluding break durations (including active breaks/pauses). This includes both completed logs and any ongoing active timers.
- Individual entries in `time_logged_entries` now have `total_hours` formatted similarly (e.g., "0h 5m"), replacing the previous numeric value.
- For precise calculations, refer to the `ProjectTimeLog` model, which handles break subtractions via `breaks` and `activeBreak` relations.
- The dedicated `/timesheet` endpoint already uses this formatted logic and provides a summary with `total_formatted_time`.

## Notes
- **Eager Loading**: Main endpoint uses `with()` for relations; subtasks/files/comments/notes/time_logs may appear empty if not properly related in DB.
- **Permissions**: Enforced via `canViewTask()`, `view_task_files`, etc.
- **Differences from Web API**: Token-based auth vs. session; split endpoints for sub-resources.
- **Performance**: Uses eager loading to avoid N+1 queries.
- **Task 32 Specifics**: Overdue low-priority task with no comments/notes/subtasks loaded, but 2 PDF files, extensive timer history, and 21+ hours logged.

For updates, refer to `routes/api.php` and `TaskController.php`.


# TODO LIST RECOMMENDED
When starting a new task, it is recommended to create a todo list.




1. Include the task_progress parameter in your next tool call

2. Create a comprehensive checklist of all steps needed

3. Use markdown format: - [ ] for incomplete, - [x] for complete



**Benefits of creating a todo list now:**

	- Clear roadmap for implementation

	- Progress tracking throughout the task

	- Nothing gets forgotten or missed

	- Users can see, monitor, and edit the plan



**Example structure:**
```

- [ ] Analyze requirements

- [ ] Set up necessary files

- [ ] Implement main functionality

- [ ] Handle edge cases

- [ ] Test the implementation

- [ ] Verify results
```



Keeping the todo list updated helps track progress and ensures nothing is missed.
