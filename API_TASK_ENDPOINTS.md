# Task API Documentation

## Base URL
```
/api
```

## Authentication
All endpoints require authentication via `Authorization: Bearer {token}` header.

---

## 1. Get Task List

### Endpoint
```
GET /api/tasks
```

### Description
Retrieve a paginated list of tasks with filtering and search capabilities.

### Query Parameters

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `page` | integer | Page number (default: 1) | `1` |
| `per_page` | integer | Items per page (default: 15) | `10` |
| `project_id` | integer | Filter by project ID | `5` |
| `status` | string | Filter by status (todo, in progress, review, testing, completed) | `in progress` |
| `priority` | string | Filter by priority | `high` |
| `user_id` | integer | Filter by assigned user ID | `3` |
| `start_date` | date | Filter tasks starting from date (Y-m-d) | `2025-01-01` |
| `end_date` | date | Filter tasks ending on date (Y-m-d) | `2025-12-31` |
| `milestone_id` | integer | Filter by milestone ID | `2` |
| `search` | string | Search in heading and description | `login feature` |
| `overdue` | boolean | Filter overdue tasks (true/false) | `true` |
| `my_tasks` | boolean | Show only assigned tasks (true/false) | `true` |

### Example Request
```bash
curl -X GET "http://localhost:8000/api/tasks?page=1&per_page=10&status=in progress&project_id=5" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Success Response (200)
```json
{
  "status": "success",
  "message": "Tasks retrieved successfully",
  "data": [
    {
      "id": 67,
      "heading": "User Authentication Module",
      "description": "Implement user login and registration",
      "project_id": 5,
      "project": "Mobile App",
      "project_short_code": "MA",
      "start_date": "2025-01-15",
      "due_date": "2025-02-15",
      "priority": "high",
      "status": "in progress",
      "board_column_id": 2,
      "board_column": "In Progress",
      "milestone_id": 1,
      "milestone": "Phase 1",
      "is_private": false,
      "billable": true,
      "estimate_hours": 8,
      "estimate_minutes": 30,
      "total_estimated_minutes": 510,
      "completed_on": null,
      "client_signature": null,
      "location_required": false,
      "latitude": null,
      "longitude": null,
      "created_at": "2025-11-20T10:30:00.000000Z",
      "updated_at": "2025-11-21T14:45:00.000000Z",
      "users": [
        {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image": "profile_image_url",
          "designation": "Developer"
        }
      ],
      "labels": [
        {
          "id": 1,
          "label_name": "Backend",
          "color": "#FF5733"
        }
      ]
    }
  ],
  "pagination": {
    "total": 42,
    "per_page": 10,
    "current_page": 1,
    "last_page": 5,
    "from": 1,
    "to": 10
  }
}
```

### Error Response (500)
```json
{
  "status": "error",
  "message": "Failed to retrieve tasks: Database connection error"
}
```

---

## 2. Get Task Details

### Endpoint
```
GET /api/tasks/{id}
```

**OR**

```
GET /api/account/tasks/{id}
```

### Description
Retrieve detailed information about a specific task, including subtasks, comments, notes, files, and time logs.

### URL Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | integer | Yes | Task ID |

### Example Request
```bash
curl -X GET "http://localhost:8000/api/tasks/67" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Success Response (200)
```json
{
  "status": "success",
  "message": "Task retrieved successfully",
  "data": {
    "id": 67,
    "heading": "User Authentication Module",
    "description": "Implement user login and registration with OAuth2 support",
    "project_id": 5,
    "project": "Mobile App",
    "project_short_code": "MA",
    "start_date": "2025-01-15",
    "due_date": "2025-02-15",
    "priority": "high",
    "status": "in progress",
    "board_column_id": 2,
    "board_column": {
      "id": 2,
      "column_name": "In Progress",
      "column_color": "#FFA500"
    },
    "milestone_id": 1,
    "milestone": {
      "id": 1,
      "title": "Phase 1",
      "deadline": "2025-02-28",
      "completed_on": null
    },
    "is_private": false,
    "billable": true,
    "estimate_hours": 8,
    "estimate_minutes": 30,
    "total_estimated_minutes": 510,
    "completed_on": null,
    "client_signature": null,
    "location_required": false,
    "latitude": null,
    "longitude": null,
    "created_at": "2025-11-20T10:30:00.000000Z",
    "updated_at": "2025-11-21T14:45:00.000000Z",
    "created_by": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "added_by_user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "users": [
      {
        "id": 3,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "image": "profile_image_url",
        "designation": "Developer"
      }
    ],
    "labels": [
      {
        "id": 1,
        "label_name": "Backend",
        "color": "#FF5733"
      }
    ],
    "subtasks": [
      {
        "id": 101,
        "title": "Setup OAuth2 provider",
        "description": "Configure OAuth2 with Google and Facebook",
        "status": "completed",
        "due_date": "2025-01-20",
        "start_date": "2025-01-15",
        "created_at": "2025-11-20T10:35:00.000000Z",
        "assigned_user": {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image": "profile_image_url",
          "image_url": "profile_image_url"
        },
        "files": [
          {
            "id": 45,
            "filename": "oauth-config.md",
            "hashname": "1234567890_oauth-config.md",
            "size": 5120,
            "extension": "md",
            "created_at": "2025-11-20T11:00:00.000000Z",
            "added_by": {
              "id": 3,
              "name": "Jane Smith"
            },
            "url": "storage/subtask_files/1234567890_oauth-config.md"
          }
        ],
        "history": [
          {
            "id": 1,
            "details": "Subtask marked as completed",
            "created_at": "2025-11-21T14:45:00.000000Z",
            "user": {
              "id": 3,
              "name": "Jane Smith",
              "image_url": "profile_image_url"
            },
            "board_column": {
              "id": 3,
              "column_name": "Completed",
              "label_color": "#28A745"
            }
          }
        ],
        "comments": [],
        "notes": [],
        "time_logs": []
      }
    ],
    "comments": [
      {
        "id": 1,
        "comment": "Need to add JWT token support as well",
        "created_at": "2025-11-21T10:00:00.000000Z",
        "updated_at": "2025-11-21T10:00:00.000000Z",
        "user": {
          "id": 1,
          "name": "John Doe",
          "email": "john@example.com",
          "image_url": "profile_image_url"
        }
      }
    ],
    "notes": [
      {
        "id": 1,
        "note": "Remember to test with mobile clients",
        "created_at": "2025-11-20T15:30:00.000000Z",
        "updated_at": "2025-11-20T15:30:00.000000Z",
        "user": {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image_url": "profile_image_url"
        }
      }
    ],
    "files": [
      {
        "id": 67,
        "filename": "IMG-20251122-WA0017.jpg",
        "hashname": "1763795669_IMG-20251122-WA0017.jpg",
        "size": 110908,
        "extension": "jpg",
        "created_at": "2025-11-22T07:14:29.000000Z",
        "added_by": {
          "id": 1,
          "name": "John Doe"
        },
        "url": "storage/task_files/1763795669_IMG-20251122-WA0017.jpg"
      }
    ],
    "time_logged_entries": [
      {
        "id": 1,
        "user_id": 3,
        "start_time": "2025-11-21T09:00:00.000000Z",
        "end_time": "2025-11-21T12:30:00.000000Z",
        "total_minutes": 180,
        "breaks": [
          {
            "id": 1,
            "start_time": "2025-11-21T11:00:00.000000Z",
            "end_time": "2025-11-21T11:15:00.000000Z",
            "total_minutes": 15
          }
        ],
        "user": {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image_url": "profile_image_url"
        }
      }
    ]
  }
}
```

### Error Responses

**404 - Task Not Found**
```json
{
  "status": "error",
  "message": "Failed to retrieve task: No query results found"
}
```

**403 - Permission Denied**
```json
{
  "status": "error",
  "message": "You do not have permission to view this task"
}
```

**500 - Server Error**
```json
{
  "status": "error",
  "message": "Failed to retrieve task: Database connection error"
}
```

---

## Response Field Descriptions

### Task Object Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Unique task identifier |
| `heading` | string | Task title/name |
| `description` | string | Detailed task description |
| `project_id` | integer | Associated project ID |
| `project` | string | Project name |
| `project_short_code` | string | Project short code |
| `start_date` | date | Task start date (Y-m-d) |
| `due_date` | date | Task due date (Y-m-d) |
| `priority` | string | Task priority (low, medium, high) |
| `status` | string | Task status (todo, in progress, review, testing, completed) |
| `board_column_id` | integer | Kanban board column ID |
| `board_column` | object | Board column details (detailed view only) |
| `milestone_id` | integer | Associated milestone ID |
| `milestone` | object | Milestone details (detailed view only) |
| `is_private` | boolean | Whether task is private |
| `billable` | boolean | Whether task is billable |
| `estimate_hours` | integer | Estimated hours to complete |
| `estimate_minutes` | integer | Estimated minutes (additional) |
| `total_estimated_minutes` | integer | Total estimated time in minutes |
| `completed_on` | datetime | Task completion timestamp |
| `client_signature` | string | Client signature for approval |
| `location_required` | boolean | Whether location tracking is required |
| `latitude` | decimal | Task location latitude |
| `longitude` | decimal | Task location longitude |
| `created_at` | datetime | Task creation timestamp |
| `updated_at` | datetime | Task last update timestamp |
| `users` | array | Array of assigned users (id, name, email, image, designation) |
| `labels` | array | Array of task labels (id, label_name, color) |
| `subtasks` | array | Array of subtasks (detailed view only) |
| `comments` | array | Array of comments (detailed view only) |
| `notes` | array | Array of notes (detailed view only) |
| `files` | array | Array of attached files (detailed view only) |
| `time_logged_entries` | array | Array of time log entries (detailed view only) |

---

## Related Endpoints

### Task Management
- `POST /api/tasks` - Create a new task
- `PUT /api/tasks/{id}` - Update task
- `DELETE /api/tasks/{id}` - Delete task
- `PUT /api/tasks/{id}/status` - Update task status
- `POST /api/tasks/{id}/complete` - Mark task as completed

### Task Files
- `POST /api/tasks/{id}/files` - Upload task file
- `DELETE /api/tasks/{id}/attachments/{attachment}` - Delete attachment
- `GET /api/account/tasks/{id}/files` - Get task files

### Task Comments & Notes
- `POST /api/tasks/{id}/comments` - Add comment
- `GET /api/tasks/{id}/comments` - Get comments
- `POST /api/tasks/{id}/notes` - Add note
- `GET /api/tasks/{id}/notes` - Get notes

### Task Subtasks
- `GET /api/tasks/{id}/subtasks` - Get subtasks
- `POST /api/tasks/{id}/subtasks` - Add subtask
- `PUT /api/tasks/{id}/subtasks/{subtask}` - Update subtask
- `DELETE /api/tasks/{id}/subtasks/{subtask}` - Delete subtask

### Task Time Tracking
- `POST /api/tasks/{id}/timer/start` - Start timer
- `POST /api/tasks/{id}/timer/stop` - Stop timer
- `POST /api/tasks/{id}/timer/pause` - Pause timer
- `POST /api/tasks/{id}/timer/resume` - Resume timer
- `GET /api/tasks/{id}/timer/state` - Get timer state
- `GET /api/tasks/{id}/timesheet` - Get timesheet

### Task Assignees
- `GET /api/tasks/{id}/assignees` - Get task assignees
- `POST /api/tasks/{id}/assignees` - Add assignee
- `DELETE /api/tasks/{id}/assignees` - Remove assignee

### Dropdowns & Reference Data
- `GET /api/tasks/dropdowns` - Get task creation dropdowns
- `GET /api/tasks/{id}/stats` - Get task statistics

---

## Status Codes

| Code | Description |
|------|-------------|
| `200` | Success - Data retrieved |
| `201` | Created - Resource created successfully |
| `400` | Bad Request - Invalid parameters |
| `403` | Forbidden - No permission to access |
| `404` | Not Found - Resource doesn't exist |
| `500` | Internal Server Error - Server error occurred |

---

## Rate Limiting
All endpoints are rate-limited. Ensure to handle rate limit responses appropriately.

---

## 3. Get Task Map Markers

### Endpoint
```
GET /api/tasks/map-markers
```

### Description
Retrieve all tasks with location data (latitude and longitude) for displaying on a map. Returns all tasks that have location information set, filtered based on user permissions and company. Optional query parameters can be used to further refine results.

### Query Parameters

| Parameter | Type | Required | Description | Example |
|-----------|------|----------|-------------|---------|
| `location_required` | boolean | No | Filter tasks that require location tracking | `true` |
| `status` | string | No | Filter by task status | `in progress` |
| `priority` | string | No | Filter by priority (low, medium, high) | `high` |
| `project_id` | integer | No | Filter by project ID | `5` |
| `start_date` | datetime | No | Filter time logs starting from date | `2025-01-15T00:00:00Z` |
| `end_date` | datetime | No | Filter time logs ending on date | `2025-02-15T23:59:59Z` |

### Example Request
```bash
curl -X GET "http://localhost:8000/api/tasks/map-markers" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Success Response (200)
```json
{
  "status": "success",
  "message": "Map markers retrieved successfully",
  "data": [
    {
      "id": 67,
      "heading": "Field Survey Task",
      "description": "Survey work at location A",
      "latitude": 28.6139,
      "longitude": 77.2090,
      "project": {
        "id": 5,
        "name": "Mobile App",
        "short_code": "MA"
      },
      "status": "in progress",
      "priority": "high",
      "location_required": true,
      "due_date": "2025-02-15",
      "assigned_users": [
        {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image": "profile_image_url",
          "designation": "Developer",
          "has_location_or_timer": 1
        }
      ],
      "user_location_or_timer_flag": 1,
      "active_user_mentions": "Jane Smith",
      "stats": {
        "total_files": 2,
        "total_time_spent_minutes": 240,
        "total_time_spent_formatted": "4h 0m",
        "last_activity": "21-11-2025 14:45"
      },
      "marker_type": "high_priority",
      "board_column": {
        "id": 2,
        "name": "In Progress",
        "color": "#FFA500"
      }
    }
  ],
  "total_markers": 12,
  "user_id": 1
}
```

### Response Field Descriptions

**Task Marker Fields:**
- **user_location_or_timer_flag**: Integer (0 or 1) - Indicates if any assigned user has location data from today's attendance or an active timer. 1 = user has location or active timer, 0 = no location or active timer
- **active_user_mentions**: String - Comma-separated list of assigned user names who have location data or active timers. Null if no users are active
- **assigned_users[].has_location_or_timer**: Integer (0 or 1) - Per-user flag indicating if this specific user has location data from today's attendance or an active timer

**Location Detection Logic:**
- Checks if the assigned user has clocked in today with valid latitude and longitude coordinates in their latest attendance record
- OR checks if the user has an active timer (ProjectTimeLog with no end_time) on this specific task
- If either condition is true, flag is set to 1

### Marker Types

| Type | Description |
|------|-------------|
| `completed` | Task is completed |
| `high_priority` | Task has high priority |
| `normal` | Regular priority task |

### Error Response (500)
```json
{
  "status": "error",
  "message": "Failed to retrieve map markers: {error_details}"
}
```

### Notes
- Only returns tasks with valid latitude and longitude coordinates (non-null and non-zero)
- Filters by company for non-superadmin users
- Time data is calculated for the authenticated user
- Breaks are subtracted from total time spent
- Timestamps are in ISO 8601 format (UTC)

---

## Notes
- Timestamps are returned in ISO 8601 format (UTC)
- Dates are formatted as Y-m-d
- All monetary values are in the project's configured currency
- File URLs are relative to the storage directory
