# Task Signature API Documentation

## Overview
The Task Signature feature allows tasks to be signed by clients, storing signature data and images for proof of completion or acknowledgment. The signature information is available through the task details API endpoint.

## Endpoints

### Get Task with Signature Details
**GET** `/api/tasks/{id}`

Retrieves complete task details including signature information.

**Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| id | integer | Task ID |

**Response (200 OK):**
```json
{
  "status": "success",
  "message": "Task retrieved successfully",
  "data": {
    "id": 67,
    "heading": "Good afternoon",
    "description": "Task description...",
    "project_id": 20,
    "project": "Project Name",
    "project_short_code": "PROJ",
    "start_date": "2025-11-19",
    "due_date": "2025-11-22",
    "priority": "medium",
    "status": "incomplete",
    "is_private": false,
    "billable": false,
    "created_at": "2025-11-28T10:15:30",
    "updated_at": "2025-11-28T18:31:01",
    "users": [...],
    "labels": [...],
    "category": {...},
    "board_column": {...},
    "milestone": {...},
    "created_by": {...},
    "added_by_user": {...},
    "project": {...},
    "signature": {
      "client_signature": true,
      "signature_data": "data:image/png;base64,iVBORw0KGgoAAAANS...",
      "signature_image": "/storage/signatures/task_67_signature.png"
    },
    "subtasks": [...],
    "comments": [...],
    "notes": [...],
    "files": [...],
    "time_logs": [...],
    "subtask_count": 3,
    "comment_count": 2,
    "file_count": 5,
    "time_logged": "5h 30m",
    "is_overdue": false
  }
}
```

## Signature Fields

### `client_signature` (boolean)
Indicates whether the task has been signed by a client.
- `true`: Task has been signed
- `false`: Task has not been signed yet

### `signature_data` (string | null)
Base64 encoded signature image data. This is the raw signature drawing captured on the client side.

**Example:**
```
"data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAUA..."
```

### `signature_image` (string | null)
URL or file path to the stored signature image file on the server.

**Example:**
```
"/storage/signatures/task_67_signature.png"
```

## Usage Examples

### JavaScript/Flutter Example

```javascript
// Get task with signature
const response = await fetch('https://api.example.com/api/tasks/67', {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json'
  }
});

const taskData = await response.json();

if (taskData.data.signature.client_signature) {
  console.log('Task has been signed');
  
  // Display signature image
  const signatureUrl = taskData.data.signature.signature_image;
  const signatureBase64 = taskData.data.signature.signature_data;
  
  // Use signature_image for direct display
  document.getElementById('signature').src = signatureUrl;
  
  // Or use signature_data (base64) if needed for offline storage
  localStorage.setItem('task_67_signature', signatureBase64);
} else {
  console.log('Task signature pending');
}
```

### cURL Example

```bash
curl -X GET 'https://api.example.com/api/tasks/67' \
  -H 'Authorization: Bearer your_token_here' \
  -H 'Accept: application/json'
```

## Signature Data Structure

### Base64 Format
- Format: PNG image encoded in Base64
- Prefix: `data:image/png;base64,`
- Use case: Offline storage, email attachments, direct embedding in HTML

### Server File Path
- Format: Relative or absolute path to signature file
- Example: `/storage/signatures/task_67_signature.png`
- Use case: Direct download, viewing in browser, archival

## Related Fields

The signature information is part of the detailed task view and includes related information:

- **client_signature**: Boolean flag for signature status
- **location_required**: Whether task requires location data
- **latitude/longitude**: Location coordinates if applicable
- **completed_on**: When the task was marked complete (may coincide with signing)

## Notes

1. Signature fields are only included in the detailed task view (GET /api/tasks/{id})
2. They are NOT included in the task list view (GET /api/tasks)
3. Both `signature_data` and `signature_image` can be null if no signature has been captured
4. The `client_signature` boolean is independent of the presence of signature data
5. Signature data is typically captured through a signature pad UI component on the client side

## Error Handling

**403 Forbidden:**
```json
{
  "status": "error",
  "message": "You do not have permission to view this task"
}
```

**404 Not Found:**
```json
{
  "status": "error",
  "message": "Failed to retrieve task: No query results found for model [App\\Models\\Task]"
}
```

**500 Internal Server Error:**
```json
{
  "status": "error",
  "message": "Failed to retrieve task: [error details]"
}
```

## Access Control

Signature information is only visible if:
- User is authenticated (token provided)
- User has permission to view the task
- Task exists in the database

## Related Endpoints

- **GET** `/api/tasks` - List all tasks (signature data NOT included)
- **POST** `/api/tasks` - Create new task
- **PUT** `/api/tasks/{id}` - Update task
- **DELETE** `/api/tasks/{id}` - Delete task
