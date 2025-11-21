# Task Fetch API Documentation

## Overview

This document describes the Task Fetch/View API endpoints that allow users to retrieve task information within projects. The API provides comprehensive filtering, searching, and detailed task information with proper authentication and permission handling.

## API Endpoints

### GET /api/tasks

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

Retrieves a paginated list of tasks with optional filtering and searching capabilities.

### GET /api/tasks/{id}

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

Retrieves detailed information about a specific task including all related data.

> **📖 For comprehensive documentation of this endpoint, see [Task Details View API](TASK_DETAILS_VIEW_API.md)**

## Query Parameters for Task List (GET /api/tasks)

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `project_id` | integer | Filter tasks by project ID | `?project_id=1` |
| `status` | string | Filter by task status | `?status=in progress` |
| `priority` | string | Filter by task priority | `?priority=high` |
| `user_id` | integer | Filter tasks assigned to specific user | `?user_id=5` |
| `start_date` | string | Filter tasks starting from date | `?start_date=2025-01-16` |
| `end_date` | string | Filter tasks ending before date | `?end_date=2025-01-30` |
| `milestone_id` | integer | Filter tasks by milestone | `?milestone_id=3` |
| `search` | string | Search in task title and description | `?search=documentation` |
| `overdue` | boolean | Show only overdue tasks | `?overdue=true` |
| `my_tasks` | boolean | Show only tasks assigned to current user | `?my_tasks=true` |
| `per_page` | integer | Number of tasks per page (default: 15) | `?per_page=25` |
| `page` | integer | Page number (default: 1) | `?page=2` |

## Valid Status Values

- `pending`
- `in progress`
- `review`
- `testing`
- `completed`

## Valid Priority Values

- `low`
- `medium`
- `high`
- `urgent`

## Response Examples

### Success Response - Task List (200 OK)

```json
{
  "status": "success",
  "message": "Tasks retrieved successfully",
  "data": [
    {
      "id": 1,
      "title": "Complete Project Documentation",
      "description": "Create comprehensive documentation for the project",
      "project": {
        "id": 1,
        "name": "Project Alpha",
        "short_code": "PA001"
      },
      "category": {
        "id": 2,
        "name": "Documentation"
      },
      "board_column": {
        "id": 3,
        "name": "In Progress",
        "color": "#3498db"
      },
      "milestone": {
        "id": 1,
        "title": "Phase 1 Completion"
      },
      "start_date": "2025-01-16",
      "due_date": "2025-01-20",
      "priority": "high",
      "status": "in progress",
      "is_private": false,
      "is_billable": true,
      "estimate_hours": 8,
      "estimate_minutes": 30,
      "assignees": [
        {
          "id": 1,
          "name": "John Doe",
          "email": "john@example.com",
          "image": null,
          "designation": "Senior Developer"
        },
        {
          "id": 2,
          "name": "Jane Smith",
          "email": "jane@example.com",
          "image": null,
          "designation": "Technical Writer"
        }
      ],
      "labels": [
        {
          "id": 1,
          "name": "Urgent",
          "color": "#e74c3c"
        },
        {
          "id": 2,
          "name": "Documentation",
          "color": "#9b59b6"
        }
      ],
      "created_by": {
        "id": 3,
        "name": "Project Manager",
        "email": "pm@example.com"
      },
      "added_by": {
        "id": 3,
        "name": "Project Manager",
        "email": "pm@example.com"
      },
      "created_at": "2025-01-16T10:30:00Z",
      "updated_at": "2025-01-16T14:15:00Z"
    }
  ],
  "pagination": {
    "total": 45,
    "per_page": 15,
    "current_page": 1,
    "last_page": 3,
    "from": 1,
    "to": 15
  }
}
```

### Success Response - Single Task (200 OK)

```json
{
  "status": "success",
  "message": "Task retrieved successfully",
  "data": {
    "id": 1,
    "title": "Complete Project Documentation",
    "description": "Create comprehensive documentation for the project including API docs, user guides, and technical specifications",
    "project": {
      "id": 1,
      "name": "Project Alpha",
      "short_code": "PA001",
      "client": {
        "id": 1,
        "name": "Acme Corporation",
        "email": "contact@acme.com"
      }
    },
    "category": {
      "id": 2,
      "name": "Documentation"
    },
    "board_column": {
      "id": 3,
      "name": "In Progress",
      "color": "#3498db"
    },
    "milestone": {
      "id": 1,
      "title": "Phase 1 Completion",
      "deadline": "2025-01-25"
    },
    "start_date": "2025-01-16",
    "due_date": "2025-01-20",
    "priority": "high",
    "status": "in progress",
    "is_private": false,
    "is_billable": true,
    "estimate_hours": 8,
    "estimate_minutes": 30,
    "assignees": [
      {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "image": null,
        "designation": "Senior Developer"
      },
      {
        "id": 2,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "image": null,
        "designation": "Technical Writer"
      }
    ],
    "labels": [
      {
        "id": 1,
        "name": "Urgent",
        "color": "#e74c3c"
      },
      {
        "id": 2,
        "name": "Documentation",
        "color": "#9b59b6"
      }
    ],
    "subtasks": [
      {
        "id": 1,
        "title": "Create API Documentation",
        "status": "completed"
      },
      {
        "id": 2,
        "title": "Write User Guide",
        "status": "in progress"
      }
    ],
    "comments": [
      {
        "id": 1,
        "comment": "Started working on the API documentation",
        "created_at": "2025-01-16T11:00:00Z",
        "updated_by": 1
      }
    ],
    "files": [
      {
        "id": 1,
        "filename": "api_spec.pdf",
        "size": 2048576
      }
    ],
    "time_logged": [
      {
        "id": 1,
        "start_time": "2025-01-16T09:00:00Z",
        "end_time": "2025-01-16T12:00:00Z",
        "total_hours": 3.0
      }
    ],
    "created_by": {
      "id": 3,
      "name": "Project Manager",
      "email": "pm@example.com"
    },
    "added_by": {
      "id": 3,
      "name": "Project Manager",
      "email": "pm@example.com"
    },
    "created_at": "2025-01-16T10:30:00Z",
    "updated_at": "2025-01-16T14:15:00Z"
  }
}
```

### Error Response (404 Not Found)

```json
{
  "status": "error",
  "message": "Task not found"
}
```

### Error Response (403 Forbidden)

```json
{
  "status": "error",
  "message": "You do not have permission to view this task"
}
```

### Error Response (401 Unauthorized)

```json
{
  "status": "error",
  "message": "Unauthenticated"
}
```

### Error Response (500 Server Error)

```json
{
  "status": "error",
  "message": "Failed to retrieve tasks: [error message]"
}
```

## Additional API Endpoints

### GET /api/tasks/dropdowns

Retrieves dropdown data for task filtering and creation.

**Response:**
```json
{
  "status": "success",
  "data": {
    "statuses": ["pending", "in progress", "review", "testing", "completed"],
    "priorities": ["low", "medium", "high", "urgent"],
    "categories": [
      {"id": 1, "name": "Development"},
      {"id": 2, "name": "Documentation"}
    ],
    "board_columns": [
      {"id": 1, "name": "To Do", "color": "#95a5a6"},
      {"id": 2, "name": "In Progress", "color": "#3498db"}
    ]
  }
}
```

### GET /api/tasks/{id}/stats

Retrieves statistics for a specific task.

**Response:**
```json
{
  "status": "success",
  "data": {
    "total_time_logged": 24.5,
    "total_comments": 8,
    "total_files": 3,
    "total_subtasks": 5,
    "completed_subtasks": 3,
    "completion_percentage": 60
  }
}
```

### PUT /api/tasks/{id}/status

Updates only the status of a specific task.

**Request Body:**
```json
{
  "status": "completed"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Task status updated successfully",
  "data": {
    "id": 1,
    "status": "completed",
    "completed_on": "2025-01-20T16:30:00Z"
  }
}
```

### GET /api/tasks/{id}/assignees

Retrieves assignees for a specific task.

### POST /api/tasks/{id}/assignees

Adds assignees to a specific task.

### DELETE /api/tasks/{id}/assignees

Removes assignees from a specific task.

### GET /api/projects/{project}/milestones

Retrieves milestones for a specific project (used for task filtering).

### GET /api/tasks/{id}/ai-view

Retrieves AI-enhanced view of a task with insights and suggestions.

## Features

### 1. Comprehensive Filtering
- Filter by project, status, priority, assignee
- Date range filtering
- Milestone-based filtering
- Search functionality across title and description
- Overdue tasks filtering
- Personal tasks filtering

### 2. Detailed Task Information
- Complete task details with all relationships
- Project and client information
- Assignee details with designations
- Labels with colors
- Subtasks with status
- Comments and files
- Time logging information
- Milestone information

### 3. Pagination Support
- Configurable page size
- Complete pagination metadata
- Efficient database queries

### 4. Permission-Based Access
- Users can only view tasks they have permission to see
- Project-level permission checking
- Private task filtering

### 5. Performance Optimized
- Eager loading of relationships
- Efficient database queries
- Proper indexing support

### 6. Search Capabilities
- Full-text search in task titles and descriptions
- Case-insensitive searching
- Partial match support

## Usage Examples

### Fetch All Tasks

```bash
curl -X GET "http://your-app.com/api/tasks" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch Tasks for Specific Project

```bash
curl -X GET "http://your-app.com/api/tasks?project_id=1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch High Priority Tasks

```bash
curl -X GET "http://your-app.com/api/tasks?priority=high" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch My Tasks Only

```bash
curl -X GET "http://your-app.com/api/tasks?my_tasks=true" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Search Tasks

```bash
curl -X GET "http://your-app.com/api/tasks?search=documentation" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch Overdue Tasks

```bash
curl -X GET "http://your-app.com/api/tasks?overdue=true" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch Tasks with Date Range

```bash
curl -X GET "http://your-app.com/api/tasks?start_date=2025-01-16&end_date=2025-01-30" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch Single Task Details

```bash
curl -X GET "http://your-app.com/api/tasks/1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Fetch Task Statistics

```bash
curl -X GET "http://your-app.com/api/tasks/1/stats" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Update Task Status Only

```bash
curl -X PUT "http://your-app.com/api/tasks/1/status" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "completed"
  }'
```

## Advanced Filtering Examples

### Complex Filter Combination

```bash
curl -X GET "http://your-app.com/api/tasks?project_id=1&status=in progress&priority=high&user_id=5&per_page=25" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Date Range with Search

```bash
curl -X GET "http://your-app.com/api/tasks?start_date=2025-01-01&end_date=2025-01-31&search=API&priority=high" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

## Security Considerations

1. **Authentication**: All requests require valid authentication token
2. **Authorization**: Users can only view tasks they have permission to access
3. **Project Permissions**: Task visibility is controlled by project access rights
4. **Private Tasks**: Private tasks are only visible to assignees and project members
5. **Rate Limiting**: Prevents abuse and ensures system stability

## Performance Considerations

1. **Eager Loading**: All related data is loaded efficiently to prevent N+1 queries
2. **Pagination**: Large result sets are paginated to improve response times
3. **Indexing**: Database indexes on commonly filtered fields
4. **Caching**: Consider implementing caching for frequently accessed data

## Error Handling

The API handles various error scenarios:

- **Authentication Errors**: 401 Unauthorized
- **Permission Errors**: 403 Forbidden
- **Not Found Errors**: 404 Not Found
- **Validation Errors**: 422 Unprocessable Entity
- **Server Errors**: 500 Internal Server Error

## Testing

Run the test suite for task API endpoints:

```bash
php artisan test tests/Feature/Api/TaskApiTest.php
```

Or run all API tests:

```bash
php artisan test tests/Feature/Api/
```

## Integration with Task Creation API

This Fetch API works seamlessly with the [Task Creation API](TASK_CREATION_API.md):

1. **Create a task** using `POST /api/tasks/create`
2. **Fetch the created task** using `GET /api/tasks/{id}`
3. **List all tasks** using `GET /api/tasks`
4. **Update task status** using `PUT /api/tasks/{id}/status`

## Future Enhancements

Potential future improvements:

1. **Real-time Updates**: WebSocket support for live task updates
2. **Advanced Search**: Full-text search with relevance scoring
3. **Export Functionality**: Export filtered tasks to various formats
4. **Bulk Operations**: Bulk status updates and assignments
5. **Custom Views**: Save and share custom filter combinations
6. **Analytics**: Task completion trends and performance metrics

## Support

For issues or questions regarding this API endpoint:

1. Check the error messages in the response
2. Verify your authentication token is valid
3. Ensure you have permission to view the requested tasks
4. Check that filter parameters are using valid values
5. Review the API documentation for correct parameter formats

---

**Last Updated:** 2025-01-16  
**Version:** 1.0.0  
**Related Documentation:** [Task Creation API](TASK_CREATION_API.md)