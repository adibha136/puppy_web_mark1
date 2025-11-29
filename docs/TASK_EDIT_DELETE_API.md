# Task Edit & Delete API Documentation

## Overview

This documentation covers the Update and Delete operations for tasks in the API. All endpoints require authentication via Bearer token and implement proper permission controls.

## Base URL

```
/api
```

## Authentication

All endpoints require authentication using the `api.auth` middleware. Include the authentication token in the Authorization header:

```
Authorization: Bearer {token}
```

Generate a test token using `php create_test_token.php` (outputs token for admin@renacto.com).

## Rate Limiting

All endpoints are subject to rate limiting (60 requests per minute) via the `api.rate_limit` middleware.

---

## Endpoints

### 1. Update Task

**Endpoint:** `PUT /api/tasks/{id}` or `PATCH /api/tasks/{id}`

**Description:** Update an existing task with new information.

**URL Parameters:**
- `id` (integer, required): Task ID

**Request Headers:**
- `Content-Type: application/json`
- `Authorization: Bearer {token}`

**Request Body:**

```json
{
  "title": "Updated Task Title",
  "description": "<p>Updated task description</p>",
  "project_id": 1,
  "start_date": "2025-01-20",
  "due_date": "2025-01-30",
  "status": "in progress",
  "priority": "high",
  "category_id": 1,
  "milestone_id": 1,
  "board_column_id": 2,
  "is_private": false,
  "is_billable": true,
  "assigned_to": [2, 3, 4],
  "labels": [1, 2],
  "location_required": false,
  "latitude": null,
  "longitude": null
}
```

**Optional Fields Description:**

| Field | Type | Description |
|-------|------|-------------|
| `title` | string | Task title (max 255 characters) |
| `description` | string | Task description with HTML support |
| `project_id` | integer | Project ID this task belongs to |
| `start_date` | date | Start date in format Y-m-d |
| `due_date` | date | Due date in format Y-m-d |
| `status` | string | Task status: pending, in progress, review, testing, completed |
| `priority` | string | Priority level: low, medium, high, urgent |
| `category_id` | integer | Task category ID |
| `milestone_id` | integer | Milestone ID |
| `board_column_id` | integer | Taskboard column ID |
| `is_private` | boolean | Whether task is private |
| `is_billable` | boolean | Whether task is billable |
| `assigned_to` | array | Array of user IDs to assign to task |
| `labels` | array | Array of label IDs |
| `location_required` | boolean | Whether location is required |
| `latitude` | decimal | Location latitude (when location_required is true) |
| `longitude` | decimal | Location longitude (when location_required is true) |

**Success Response (200 OK):**

```json
{
  "status": "success",
  "message": "Task updated successfully",
  "data": {
    "id": 1,
    "title": "Updated Task Title",
    "description": "<p>Updated task description</p>",
    "project": {
      "id": 1,
      "project_name": "Website Redesign",
      "project_short_code": "PRJ001"
    },
    "start_date": "2025-01-20",
    "due_date": "2025-01-30",
    "status": "in progress",
    "priority": "high",
    "completion_percent": 50,
    "category": {
      "id": 1,
      "category_name": "Design"
    },
    "milestone": {
      "id": 1,
      "title": "Phase 1 Complete",
      "status": "in progress"
    },
    "board_column": {
      "id": 2,
      "column_name": "In Progress",
      "label_color": "#FFA500"
    },
    "users": [
      {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com",
        "designation": "Designer",
        "image": "user-uploads/avatar/john-doe.jpg",
        "image_url": "https://api.example.com/user-uploads/avatar/john-doe.jpg",
        "phone": "+1234567890"
      },
      {
        "id": 3,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "designation": "Developer",
        "image": "user-uploads/avatar/jane-smith.jpg",
        "image_url": "https://api.example.com/user-uploads/avatar/jane-smith.jpg",
        "phone": "+0987654321"
      }
    ],
    "labels": [
      {
        "id": 1,
        "label_name": "UI/UX",
        "color": "#007bff"
      }
    ],
    "is_private": false,
    "is_billable": true,
    "location_required": false,
    "created_at": "2025-01-15T10:00:00Z",
    "updated_at": "2025-01-25T14:30:00Z",
    "created_by": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@example.com"
    }
  }
}
```

**Error Responses:**

### 403 Forbidden - Insufficient Permissions
```json
{
  "status": "error",
  "message": "You do not have permission to update this task"
}
```

### 404 Not Found - Task not found
```json
{
  "status": "error",
  "message": "Failed to retrieve task: No query results for model [App\Models\Task]"
}
```

### 422 Unprocessable Entity - Validation Error
```json
{
  "message": "The title field is required.",
  "errors": {
    "title": ["The title field is required."],
    "due_date": ["The due date must be a date after 2025-01-20."]
  }
}
```

---

### 2. Delete Task

**Endpoint:** `DELETE /api/tasks/{id}`

**Description:** Permanently delete a task and all its associated data (subtasks, comments, files, time logs, etc.).

**URL Parameters:**
- `id` (integer, required): Task ID

**Request Headers:**
- `Authorization: Bearer {token}`

**Success Response (200 OK):**

```json
{
  "status": "success",
  "message": "Task deleted successfully"
}
```

**Error Responses:**

### 403 Forbidden - Insufficient Permissions
```json
{
  "status": "error",
  "message": "You do not have permission to delete this task"
}
```

### 404 Not Found - Task not found
```json
{
  "status": "error",
  "message": "Failed to retrieve task: No query results for model [App\Models\Task]"
}
```

---

### 3. Update Task Status

**Endpoint:** `PUT /api/tasks/{id}/status`

**Description:** Update only the status and completion percentage of a task.

**URL Parameters:**
- `id` (integer, required): Task ID

**Request Body:**

```json
{
  "status": "completed",
  "completion_percent": 100
}
```

**Required Fields:**

| Field | Type | Validation | Description |
|-------|------|-----------|-------------|
| `status` | string | Required, one of: not started, in progress, on hold, finished, canceled | Task status |
| `completion_percent` | integer | Required, min: 0, max: 100 | Completion percentage |

**Success Response (200 OK):**

```json
{
  "status": "success",
  "message": "Task status updated successfully",
  "data": {
    "id": 1,
    "title": "Design Homepage",
    "status": "completed",
    "completion_percent": 100,
    "completed_on": "2025-01-25T15:00:00Z",
    "updated_at": "2025-01-25T15:00:00Z"
  }
}
```

**Error Responses:**

### 422 Unprocessable Entity - Validation Error
```json
{
  "message": "The status field is required.",
  "errors": {
    "status": ["The status field must be one of: not started, in progress, on hold, finished, canceled"],
    "completion_percent": ["The completion percent must be a number between 0 and 100."]
  }
}
```

---

## Permission Model

Task edit and delete operations follow a permission-based access control system:

**Edit Permissions:**
- Users can edit tasks if:
  - They created the task (`added_by` == user_id)
  - They are assigned to the task
  - They are the project admin
  - They have the "all" edit permission

**Delete Permissions:**
- Users can delete tasks if:
  - They created the task (`added_by` == user_id)
  - They are assigned to the task
  - They are the project admin
  - They have the "all" delete permission

---

## Field Validation Rules

### Date Fields
- Must be in format: `Y-m-d`
- `due_date` must be equal to or after `start_date`
- `due_date` must be before or equal to project `deadline`

### Text Fields
- `title`: Required, max 255 characters
- `description`: Optional, supports HTML

### Numeric Fields
- `completion_percent`: Integer between 0-100
- `latitude`/`longitude`: Decimal with 8 precision

### Array Fields
- `assigned_to`: Array of user IDs (each must exist)
- `labels`: Array of label IDs (each must exist)

---

## Status Values

| Status | Description |
|--------|-------------|
| `pending` | Task is pending/not started |
| `in progress` | Task is actively being worked on |
| `review` | Task is under review |
| `testing` | Task is being tested |
| `completed` | Task is finished |

---

## Priority Values

| Priority | Level |
|----------|-------|
| `low` | Low priority |
| `medium` | Medium priority |
| `high` | High priority |
| `urgent` | Urgent/Critical priority |

---

## Common HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | Success - Operation completed successfully |
| `201` | Created - Resource created successfully |
| `400` | Bad Request - Invalid request parameters |
| `401` | Unauthorized - Missing or invalid authentication token |
| `403` | Forbidden - Insufficient permissions to perform action |
| `404` | Not Found - Resource does not exist |
| `422` | Unprocessable Entity - Validation failed |
| `500` | Internal Server Error - Server encountered an error |

---

## Example cURL Requests

### Update Task
```bash
curl -X PUT https://puppy.renacto.com/api/tasks/1 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Updated Task Title",
    "status": "in progress",
    "priority": "high",
    "assigned_to": [2, 3]
  }'
```

### Delete Task
```bash
curl -X DELETE https://puppy.renacto.com/api/tasks/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Update Task Status
```bash
curl -X PUT https://puppy.renacto.com/api/tasks/1/status \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "completed",
    "completion_percent": 100
  }'
```

---

## Related Endpoints

For managing task sub-entities, see:
- **Subtasks**: POST, PUT, DELETE `/api/tasks/{id}/subtasks/{subtask_id}`
- **Comments**: POST, PUT, DELETE `/api/tasks/{id}/comments/{comment_id}`
- **Notes**: POST, PUT, DELETE `/api/tasks/{id}/notes/{note_id}`
- **Attachments**: POST, DELETE `/api/tasks/{id}/attachments/{attachment_id}`
- **Task Status**: PUT `/api/tasks/{id}/status`

