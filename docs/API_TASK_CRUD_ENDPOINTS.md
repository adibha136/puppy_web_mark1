# Task CRUD API Endpoints Documentation

## Overview

This documentation covers the complete CRUD (Create, Read, Update, Delete) operations for task-related entities including file attachments, subtasks, notes, and comments. All endpoints require authentication via Bearer token.

## Authentication

- **Required**: Bearer token (API authentication via Sanctum)
- **Middleware**: `api.auth` and `api.rate_limit`
- **Example Header**: `Authorization: Bearer {token}`

Generate a test token using `php create_test_token.php` (outputs token for admin@renacto.com).

## Base URL

All endpoints are prefixed with `/api/`

---

## File Attachments

### POST /api/tasks/{id}/attachments (multipart/form-data)

Upload a file and attach to task.

#### Parameters
- **id** (path): Task ID

#### Request Body (multipart/form-data)
```
file: File (required_without:external_link) - Max 10MB
external_link: URL (required_without:file)
external_link_name: String (required_with:external_link, max:255)
description: String (optional, max:500)
```

#### Response (201 Created)
```json
{
    "data": {
        "id": 123,
        "filename": "document.pdf",
        "file_url": "storage/task_files/1234567890_document.pdf",
        "external_link": null,
        "external_link_name": null,
        "description": "Important project document",
        "size": 1024000,
        "created_at": "2025-01-15T10:30:00.000000Z"
    },
    "message": "File uploaded successfully."
}
```

### DELETE /api/tasks/{id}/attachments/{attachment_id}

Delete an attachment and its storage file.

#### Parameters
- **id** (path): Task ID
- **attachment_id** (path): Attachment ID

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Attachment deleted successfully."
}
```

#### Error Responses
- **403 Forbidden**: User can only delete attachments they uploaded
- **404 Not Found**: Task or attachment not found

---

## Subtasks

### POST /api/tasks/{id}/subtasks

Create a subtask.

#### Parameters
- **id** (path): Task ID

#### Request Body (JSON)
```json
{
    "title": "Subtask title",
    "description": "Optional description",
    "due_date": "2025-01-20",
    "status": "incomplete"
}
```

#### Response (201 Created)
```json
{
    "data": {
        "id": 456,
        "title": "Subtask title",
        "description": "Optional description",
        "due_date": "2025-01-20",
        "status": "incomplete",
        "created_at": "2025-01-15T10:30:00.000000Z",
        "added_by": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        }
    },
    "message": "Sub task added successfully."
}
```

### PUT /api/tasks/{id}/subtasks/{subtask_id}

Update a subtask.

#### Parameters
- **id** (path): Task ID
- **subtask_id** (path): Subtask ID

#### Request Body (JSON)
```json
{
    "title": "Updated subtask title",
    "description": "Updated description",
    "due_date": "2025-01-25",
    "start_date": "2025-01-16",
    "status": "complete",
    "assigned_to": 2
}
```

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Subtask updated successfully.",
    "data": {
        "id": 456,
        "title": "Updated subtask title",
        "description": "Updated description",
        "status": "complete",
        "due_date": "2025-01-25T00:00:00.000000Z",
        "start_date": "2025-01-16T00:00:00.000000Z",
        "completed_on": "2025-01-15T10:35:00.000000Z",
        "created_at": "2025-01-15T10:30:00.000000Z",
        "updated_at": "2025-01-15T10:35:00.000000Z",
        "assigned_to": {
            "id": 2,
            "name": "John Doe",
            "email": "john@example.com",
            "image": "profile.jpg",
            "image_url": "http://example.com/storage/profile.jpg"
        }
    }
}
```

### DELETE /api/tasks/{id}/subtasks/{subtask_id}

Delete a subtask.

#### Parameters
- **id** (path): Task ID
- **subtask_id** (path): Subtask ID

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Subtask deleted successfully."
}
```

### POST /api/tasks/{id}/subtasks/{subtask_id}/complete

Toggle/mark complete a subtask (returns updated subtask).

#### Parameters
- **id** (path): Task ID
- **subtask_id** (path): Subtask ID

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Subtask status updated successfully.",
    "data": {
        "id": 456,
        "title": "Subtask title",
        "description": "Description",
        "status": "complete",
        "due_date": "2025-01-20T00:00:00.000000Z",
        "start_date": null,
        "completed_on": "2025-01-15T10:40:00.000000Z",
        "created_at": "2025-01-15T10:30:00.000000Z",
        "updated_at": "2025-01-15T10:40:00.000000Z",
        "assigned_to": null
    }
}
```

---

## Notes

### POST /api/tasks/{id}/notes

Create a note (text/optional attachments).

#### Parameters
- **id** (path): Task ID

#### Request Body (JSON)
```json
{
    "note": "This is an important note about the task progress."
}
```

#### Response (201 Created)
```json
{
    "data": {
        "id": 789,
        "note": "This is an important note about the task progress.",
        "created_at": "2025-01-15T10:45:00.000000Z",
        "user": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        }
    },
    "message": "Note added successfully."
}
```

### PUT /api/tasks/{id}/notes/{note_id}

Update a note.

#### Parameters
- **id** (path): Task ID
- **note_id** (path): Note ID

#### Request Body (JSON)
```json
{
    "note": "Updated note content with additional information."
}
```

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Note updated successfully.",
    "data": {
        "id": 789,
        "note": "Updated note content with additional information.",
        "created_at": "2025-01-15T10:45:00.000000Z",
        "updated_at": "2025-01-15T10:50:00.000000Z",
        "user": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        }
    }
}
```

### DELETE /api/tasks/{id}/notes/{note_id}

Delete a note.

#### Parameters
- **id** (path): Task ID
- **note_id** (path): Note ID

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Note deleted successfully."
}
```

#### Error Responses
- **403 Forbidden**: User can only delete notes they created

---

## Comments

### POST /api/tasks/{id}/comments

Create a comment.

#### Parameters
- **id** (path): Task ID

#### Request Body (JSON)
```json
{
    "comment": "This is a comment on the task."
}
```

#### Response (201 Created)
```json
{
    "data": {
        "id": 101,
        "comment": "This is a comment on the task.",
        "created_at": "2025-01-15T11:00:00.000000Z",
        "user": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        }
    },
    "message": "Comment added successfully."
}
```

### PUT /api/tasks/{id}/comments/{comment_id}

Edit a comment.

#### Parameters
- **id** (path): Task ID
- **comment_id** (path): Comment ID

#### Request Body (JSON)
```json
{
    "comment": "Updated comment with corrected information."
}
```

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Comment updated successfully.",
    "data": {
        "id": 101,
        "comment": "Updated comment with corrected information.",
        "created_at": "2025-01-15T11:00:00.000000Z",
        "updated_at": "2025-01-15T11:05:00.000000Z",
        "user": {
            "id": 1,
            "name": "Smart Tech",
            "email": "admin@renacto.com"
        }
    }
}
```

### DELETE /api/tasks/{id}/comments/{comment_id}

Delete a comment.

#### Parameters
- **id** (path): Task ID
- **comment_id** (path): Comment ID

#### Response (200 OK)
```json
{
    "status": "success",
    "message": "Comment deleted successfully."
}
```

#### Error Responses
- **403 Forbidden**: User can only delete comments they created

---

## Common Error Responses

### 401 Unauthorized
```json
{
    "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
    "status": "error",
    "message": "You do not have permission to perform this action."
}
```

### 404 Not Found
```json
{
    "status": "error",
    "message": "Resource not found."
}
```

### 422 Validation Error
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "field_name": [
            "The field is required."
        ]
    }
}
```

### 500 Internal Server Error
```json
{
    "status": "error",
    "message": "An error occurred while processing the request."
}
```

---

## Permission System

### Task Access Control
- Users can only access tasks they are assigned to or have created
- Admin users have access to all tasks
- Private tasks have additional restrictions

### Resource-Specific Permissions
- **Attachments**: Users can only delete attachments they uploaded (or admin)
- **Notes**: Users can only update/delete notes they created (or admin)
- **Comments**: Users can only update/delete comments they created (or admin)
- **Subtasks**: All task members can create/update/delete subtasks

---

## Usage Examples

### PowerShell Examples

#### Upload File
```powershell
$headers = @{
    'Authorization' = 'Bearer your-token-here'
}

$form = @{
    'file' = Get-Item 'C:\path\to\document.pdf'
    'description' = 'Project documentation'
}

Invoke-RestMethod -Uri 'http://localhost:8000/api/tasks/32/files' -Method POST -Headers $headers -Form $form
```

#### Create Subtask
```powershell
$headers = @{
    'Authorization' = 'Bearer your-token-here'
    'Content-Type' = 'application/json'
}

$body = @{
    'title' = 'Review documentation'
    'description' = 'Review and approve the project documentation'
    'due_date' = '2025-01-20'
    'status' = 'incomplete'
} | ConvertTo-Json

Invoke-RestMethod -Uri 'http://localhost:8000/api/tasks/32/subtasks' -Method POST -Headers $headers -Body $body
```

#### Update Comment
```powershell
$headers = @{
    'Authorization' = 'Bearer your-token-here'
    'Content-Type' = 'application/json'
}

$body = @{
    'comment' = 'Updated comment with additional details'
} | ConvertTo-Json

Invoke-RestMethod -Uri 'http://localhost:8000/api/tasks/32/comments/101' -Method PUT -Headers $headers -Body $body
```

### cURL Examples

#### Delete Attachment
```bash
curl -X DELETE \
  'http://localhost:8000/api/tasks/32/attachments/123' \
  -H 'Authorization: Bearer your-token-here' \
  -H 'Accept: application/json'
```

#### Toggle Subtask Complete
```bash
curl -X POST \
  'http://localhost:8000/api/tasks/32/subtasks/456/complete' \
  -H 'Authorization: Bearer your-token-here' \
  -H 'Accept: application/json'
```

---

## Rate Limiting

All endpoints are subject to rate limiting as configured in the `api.rate_limit` middleware. Default limits apply per user per minute.

## Changelog

- **v1.0**: Initial implementation of all CRUD endpoints
- Added comprehensive permission system
- Implemented file deletion with physical file cleanup
- Added subtask completion toggle functionality
- Enhanced error handling and validation

---

For additional information about existing read-only endpoints (GET operations), refer to `API_TASK_DETAILS.md`.