# Web Task Details View API

## Overview

The web-based Task Details View API allows you to retrieve comprehensive task information through the web interface while returning JSON data when requested with appropriate headers.

## Endpoint

```
GET /account/tasks/{id}
```

## Authentication

This endpoint requires user authentication through the web interface (session-based authentication).

## Request Headers

To receive JSON response instead of HTML view, include one of the following headers:

```
Accept: application/json
```

or

```
Content-Type: application/json
```

## Response Format

### Success Response (200 OK)

```json
{
    "status": "success",
    "message": "Task retrieved successfully",
    "data": {
        "id": 31,
        "heading": "Task Title",
        "description": "Task description",
        "task_short_code": "TSK-001",
        "project_id": 15,
        "project": {
            "id": 15,
            "project_name": "Project Name",
            "project_short_code": "PRJ-001",
            "client": {
                "id": 5,
                "name": "Client Name",
                "email": "client@example.com"
            }
        },
        "start_date": "2025-09-19",
        "due_date": "2025-09-25",
        "priority": "medium",
        "status": "in_progress",
        "board_column_id": 2,
        "board_column": {
            "id": 2,
            "column_name": "In Progress",
            "label_color": "#f39c12"
        },
        "milestone_id": 3,
        "milestone": {
            "id": 3,
            "milestone_title": "Phase 1 Completion",
            "end_date": "2025-09-30"
        },
        "task_category_id": 1,
        "category": {
            "id": 1,
            "category_name": "Development"
        },
        "is_private": false,
        "billable": true,
        "estimate_hours": 8,
        "estimate_minutes": 30,
        "total_estimated_minutes": 510,
        "completed_on": null,
        "created_at": "2025-09-19T10:00:00.000000Z",
        "updated_at": "2025-09-20T15:30:00.000000Z",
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
                "id": 2,
                "name": "Jane Smith",
                "email": "jane@example.com",
                "image": "profile.jpg",
                "image_url": "http://example.com/storage/profile.jpg",
                "designation": "Senior Developer"
            }
        ],
        "labels": [
            {
                "id": 1,
                "label_name": "Frontend",
                "color": "#3498db"
            },
            {
                "id": 2,
                "label_name": "Urgent",
                "color": "#e74c3c"
            }
        ],
        "subtasks": [
            {
                "id": 10,
                "title": "Setup Database Schema",
                "description": "Create initial database tables",
                "status": "completed",
                "due_date": "2025-09-20",
                "start_date": "2025-09-19",
                "created_at": "2025-09-19T10:00:00.000000Z",
                "completed_on": "2025-09-20T14:00:00.000000Z",
                "assigned_users": [
                    {
                        "id": 2,
                        "name": "Jane Smith",
                        "email": "jane@example.com",
                        "image": "jane.jpg",
                        "image_url": "http://example.com/storage/jane.jpg"
                    }
                ],
                "files": [
                    {
                        "id": 15,
                        "filename": "schema.sql",
                        "hashname": "xyz789abc123.sql",
                        "size": 2048,
                        "extension": "sql",
                        "created_at": "2025-09-19T11:30:00.000000Z",
                        "added_by": {
                            "id": 2,
                            "name": "Jane Smith"
                        },
                        "url": "http://example.com/storage/files/xyz789abc123.sql"
                    }
                ],
                "history": [
                    {
                        "id": 25,
                        "details": "Subtask status changed from 'in_progress' to 'completed'",
                        "created_at": "2025-09-20T14:00:00.000000Z",
                        "user": {
                            "id": 2,
                            "name": "Jane Smith",
                            "image_url": "http://example.com/storage/jane.jpg"
                        },
                        "board_column": {
                            "id": 4,
                            "column_name": "Completed",
                            "label_color": "#27ae60"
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
                "id": 5,
                "comment": "Task is progressing well",
                "created_at": "2025-09-20T12:00:00.000000Z",
                "updated_at": "2025-09-20T12:00:00.000000Z",
                "user": {
                    "id": 2,
                    "name": "Jane Smith",
                    "email": "jane@example.com",
                    "image_url": "http://example.com/storage/jane.jpg"
                }
            }
        ],
        "notes": [
            {
                "id": 3,
                "note": "Remember to test the database connection after schema setup",
                "created_at": "2025-09-19T15:30:00.000000Z",
                "updated_at": "2025-09-19T15:30:00.000000Z",
                "user": {
                    "id": 1,
                    "name": "John Doe",
                    "email": "john@example.com",
                    "image_url": "http://example.com/storage/john.jpg"
                }
            }
        ],
        "files": [
            {
                "id": 3,
                "filename": "requirements.pdf",
                "hashname": "abc123def456.pdf",
                "size": 1024000,
                "extension": "pdf",
                "created_at": "2025-09-19T11:00:00.000000Z",
                "added_by": {
                    "id": 1,
                    "name": "John Doe"
                },
                "url": "http://example.com/storage/files/abc123def456.pdf"
            }
        ],
        "time_logged_entries": [
            {
                "id": 8,
                "start_time": "2025-09-20 09:00:00",
                "end_time": "2025-09-20 12:00:00",
                "total_hours": 3.0,
                "total_minutes": 180,
                "memo": "Working on frontend components",
                "created_at": "2025-09-20T12:00:00.000000Z",
                "user": {
                    "id": 2,
                    "name": "Jane Smith",
                    "image_url": "http://example.com/storage/jane.jpg"
                }
            }
        ],
        "subtask_count": 3,
        "comment_count": 2,
        "file_count": 1,
        "active_timer_count": 0,
        "total_time_logged": 5.5,
        "is_overdue": false,
        "break_minutes": 15
    }
}
```

### Error Responses

#### 401 Unauthorized
```json
{
    "message": "Unauthenticated."
}
```

#### 403 Forbidden
```json
{
    "message": "This action is unauthorized."
}
```

#### 404 Not Found
```json
{
    "status": "error",
    "message": "Task not found"
}
```

## Usage Examples

### JavaScript (Fetch API)

```javascript
// With authentication cookie
fetch('/account/tasks/31', {
    method: 'GET',
    headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    },
    credentials: 'same-origin'
})
.then(response => response.json())
.then(data => {
    if (data.status === 'success') {
        console.log('Task data:', data.data);
        // Process task data
        displayTaskDetails(data.data);
    } else {
        console.error('Error:', data.message);
    }
})
.catch(error => {
    console.error('Network error:', error);
});
```

### JavaScript (Axios)

```javascript
// Configure axios with CSRF token
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

axios.get('/account/tasks/31', {
    headers: {
        'Accept': 'application/json'
    }
})
.then(response => {
    const taskData = response.data.data;
    console.log('Task retrieved:', taskData);
    
    // Access specific data
    console.log('Task title:', taskData.heading);
    console.log('Project:', taskData.project.project_name);
    console.log('Assignees:', taskData.users.map(user => user.name));
    console.log('Subtasks:', taskData.subtasks.length);
})
.catch(error => {
    if (error.response.status === 403) {
        console.error('Access denied to this task');
    } else if (error.response.status === 404) {
        console.error('Task not found');
    } else {
        console.error('Error fetching task:', error.response.data.message);
    }
});
```

### jQuery

```javascript
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

$.ajax({
    url: '/account/tasks/31',
    method: 'GET',
    headers: {
        'Accept': 'application/json'
    },
    success: function(response) {
        if (response.status === 'success') {
            const task = response.data;
            
            // Update UI with task data
            $('#task-title').text(task.heading);
            $('#task-description').text(task.description);
            $('#task-status').text(task.status);
            $('#task-priority').text(task.priority);
            
            // Display assignees
            const assigneesList = task.users.map(user => 
                `<span class="badge">${user.name}</span>`
            ).join(' ');
            $('#task-assignees').html(assigneesList);
            
            // Display labels
            const labelsList = task.labels.map(label => 
                `<span class="label" style="background-color: ${label.color}">${label.label_name}</span>`
            ).join(' ');
            $('#task-labels').html(labelsList);
        }
    },
    error: function(xhr) {
        console.error('Error:', xhr.responseJSON.message);
    }
});
```

## Data Structure Details

### Task Core Information
- **id**: Unique task identifier
- **heading**: Task title/name
- **description**: Detailed task description
- **task_short_code**: Short code for task reference
- **priority**: Task priority (low, medium, high, urgent)
- **status**: Current task status
- **start_date**: Task start date (YYYY-MM-DD)
- **due_date**: Task due date (YYYY-MM-DD)
- **is_private**: Boolean indicating if task is private
- **billable**: Boolean indicating if task is billable
- **estimate_hours**: Estimated hours to complete
- **estimate_minutes**: Estimated minutes to complete
- **total_estimated_minutes**: Total estimated time in minutes

### Related Data
- **project**: Complete project information with client details
- **board_column**: Task status column information
- **milestone**: Associated milestone details
- **category**: Task category information
- **users**: All assigned users with designation info
- **labels**: All task labels with colors
- **subtasks**: All subtasks with status and dates
- **comments**: All comments with user information
- **files**: All attached files with metadata
- **time_logged_entries**: All time log entries with user details

### Statistics
- **subtask_count**: Number of subtasks
- **comment_count**: Number of comments
- **file_count**: Number of attached files
- **active_timer_count**: Number of active timers
- **total_time_logged**: Total hours logged
- **is_overdue**: Boolean indicating if task is overdue
- **break_minutes**: Total break time in minutes

## Permission System

The API respects the existing permission system:

- **view_tasks**: Controls general task viewing permissions
- **view_task_files**: Controls file viewing permissions
- **view_sub_tasks**: Controls subtask viewing permissions
- **view_task_comments**: Controls comment viewing permissions
- **view_task_notes**: Controls note viewing permissions
- **view_unassigned_tasks**: Controls unassigned task viewing

Users can only view tasks they have permission to access based on:
- Tasks they created
- Tasks assigned to them
- Tasks in projects they have access to
- Public tasks (if not private)

## Integration with Existing API

This web-based API complements the existing REST API at `/api/tasks/{id}`. Key differences:

| Feature | Web API (`/account/tasks/{id}`) | REST API (`/api/tasks/{id}`) |
|---------|--------------------------------|------------------------------|
| Authentication | Session-based (web login) | Token-based (Bearer token) |
| Access Control | Web permissions | API permissions |
| Response Format | Same JSON structure | Same JSON structure |
| Rate Limiting | Web rate limits | API rate limits |
| CSRF Protection | Required | Not required |

## Best Practices

1. **Always include CSRF token** for web requests
2. **Handle authentication errors** gracefully
3. **Check response status** before processing data
4. **Use appropriate error handling** for different HTTP status codes
5. **Cache responses** when appropriate to reduce server load
6. **Validate permissions** on the frontend before making requests

## Security Considerations

- All requests must be authenticated through web session
- CSRF protection is enforced
- Permission checks are applied based on user roles
- Private tasks are only accessible to authorized users
- Rate limiting prevents abuse

## Performance Notes

- The API uses eager loading to prevent N+1 query problems
- Large datasets are paginated where appropriate
- Response includes only necessary data fields
- Database queries are optimized for performance

This enhanced web-based Task Details View API provides comprehensive task information while maintaining security and performance standards.
