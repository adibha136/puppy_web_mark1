# Task Creation API Documentation

## Overview

This document describes the Task Creation API endpoint that allows users to create new tasks within projects. The API endpoint provides comprehensive validation, automatic user assignment, and proper error handling.

## API Endpoint

### POST /api/tasks/create

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

## Required Fields

| Field | Type | Description | Validation |
|-------|------|-------------|------------|
| `title` | string | The task title | Required, max 255 characters |
| `project_id` | integer | ID of the project this task belongs to | Required, must exist in projects table |
| `start_date` | string | Task start date | Required, format: Y-m-d |

## Optional Fields

| Field | Type | Default | Description | Validation |
|-------|------|---------|-------------|------------|
| `task_category` | string | null | Task category name | Max 255 characters |
| `due_date` | string | null | Task due date | Format: Y-m-d, must be after or equal to start_date |
| `status` | string | "pending" | Task status | Must be one: pending, in progress, review, testing, completed |
| `assigned_to` | array | [creator_id] | Array of user IDs to assign to task | Each ID must exist in users table |
| `label` | string | null | Task label | Max 255 characters |
| `milestones` | string | null | Related milestones | Max 255 characters |
| `priority` | string | "medium" | Task priority | Must be one: low, medium, high, urgent |
| `is_private` | boolean | false | Whether task is private | Boolean |
| `is_billable` | boolean | true | Whether task is billable | Boolean |
| `repeat` | boolean | false | Whether task repeats | Boolean |
| `repeat_every` | integer | 1 | Repeat interval in days | Required if repeat=true, min 1, max 365 |
| `cycles` | integer | null | Number of repeat cycles | Optional if repeat=true, min 1, max 100 |
| `client_signature` | boolean | false | Whether client signature is required | Boolean |
| `location_required` | boolean | false | Whether location tracking is required | Boolean |
| `latitude` | decimal | null | Task location latitude (when location_required is true) | Decimal, 8 precision |
| `longitude` | decimal | null | Task location longitude (when location_required is true) | Decimal, 8 precision |

## Request Example

```json
{
  "title": "Complete Project Documentation",
  "project_id": 1,
  "start_date": "2025-01-16",
  "due_date": "2025-01-20",
  "priority": "high",
  "status": "in progress",
  "assigned_to": [1, 2, 3],
  "label": "Urgent",
  "milestones": "Milestone 1",
  "is_private": true,
  "is_billable": true,
  "repeat": true,
  "repeat_every": 7,
  "cycles": 4,
  "client_signature": true,
  "location_required": true
}
```

## Response Examples

### Success Response (201 Created)

```json
{
  "status": "success",
  "message": "Task created successfully",
  "data": {
    "id": 1,
    "title": "Complete Project Documentation",
    "description": null,
    "project_id": 1,
    "project": "Project Name",
    "project_short_code": "PROJ001",
    "start_date": "2025-01-16",
    "due_date": "2025-01-20",
    "priority": "high",
    "status": "in progress",
    "assigned_to": [1, 2, 3],
    "assignees": [
      {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "image": null
      },
      {
        "id": 2,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "image": null
      },
      {
        "id": 3,
        "name": "Bob Johnson",
        "email": "bob@example.com",
        "image": null
      }
    ],
    "is_private": true,
    "is_billable": true,
    "repeat": false,
    "repeat_every": null,
    "cycles": null,
    "client_signature": true,
    "location_required": true,
    "latitude": 40.7128,
    "longitude": -74.0060,
    "created_at": "2025-01-16T10:30:00Z",
    "updated_at": "2025-01-16T10:30:00Z"
  }
}
```

### Error Response (422 Validation Error)

```json
{
  "status": "error",
  "message": "The given data was invalid.",
  "errors": {
    "title": ["The title field is required."],
    "project_id": ["The project id field is required."],
    "start_date": ["The start date field is required."]
  }
}
```

### Error Response (403 Forbidden)

```json
{
  "status": "error",
  "message": "You do not have permission to create tasks for this project"
}
```

### Error Response (500 Server Error)

```json
{
  "status": "error",
  "message": "Failed to create task: [error message]"
}
```

## Features

### 1. Comprehensive Validation
- Validates all required fields
- Checks if project_id exists in the database
- Validates date formats and relationships
- Validates assigned user IDs exist
- Validates repeat fields when repeat=true

### 2. Automatic User Assignment
- The task creator is automatically assigned to the task
- If assigned_to is provided, the creator is still included
- Uses TaskUser model for proper user-task relationships

### 3. Default Values
- `status`: "pending"
- `priority`: "medium"
- `is_private`: false
- `is_billable`: true
- `repeat`: false

### 4. Database Transactions
- Uses database transactions for data integrity
- Rolls back on errors
- Ensures atomic operations

### 5. Permission Checking
- Validates user has permission to view the project
- Checks project ownership/view permissions

### 6. Error Handling
- Proper HTTP status codes
- Detailed error messages
- Validation error formatting
- Database error logging

### 7. Response Formatting
- Consistent JSON response structure
- Includes all relevant task data
- Includes assigned user details
- Proper date formatting
- Includes `client_signature` and `location_required` fields for all task operations
- Includes `latitude` and `longitude` fields when location tracking is enabled
- Location coordinates are copied from the project during task creation if available

## Implementation Details

### Files Created/Modified

1. **app/Http/Requests/Api/CreateTaskRequest.php**
   - Request validation class
   - Comprehensive validation rules
   - Custom error messages
   - Data preparation for validation

2. **app/Http/Controllers/Api/CreateTaskController.php**
   - Controller with store method
   - Business logic implementation
   - Database operations
   - Response formatting

3. **routes/api.php**
   - Added POST route for /api/tasks/create
   - Configured middleware (auth, rate limiting)

4. **tests/Feature/Api/CreateTaskApiTest.php**
   - Comprehensive test suite
   - Tests for success cases
   - Tests for validation errors
   - Tests for authentication requirements

### Database Models Used

- **Task**: Main task model
- **TaskUser**: User-task assignment model
- **Project**: Project model (for validation)
- **User**: User model (for validation)

### Middleware

- `api.auth`: Ensures user is authenticated
- `api.rate_limit`: Applies rate limiting to prevent abuse

## Usage Examples

### Basic Task Creation

```bash
curl -X POST "http://your-app.com/api/tasks/create" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Setup Development Environment",
    "project_id": 1,
    "start_date": "2025-01-16"
  }'
```

### Task with All Fields

```bash
curl -X POST "http://your-app.com/api/tasks/create" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Implement User Authentication",
    "project_id": 1,
    "start_date": "2025-01-16",
    "due_date": "2025-01-25",
    "priority": "high",
    "status": "in progress",
    "assigned_to": [1, 2, 3],
    "is_private": false,
    "is_billable": true,
    "repeat": false,
    "client_signature": false,
    "location_required": false,
    "latitude": null,
    "longitude": null
  }'
```

### Repeating Task

```bash
curl -X POST "http://your-app.com/api/tasks/create" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Weekly Team Meeting",
    "project_id": 1,
    "start_date": "2025-01-16",
    "priority": "medium",
    "repeat": true,
    "repeat_every": 7,
    "cycles": 12
  }'
```

## Testing

Run the test suite:

```bash
php artisan test tests/Feature/Api/CreateTaskApiTest.php
```

Or run all API tests:

```bash
php artisan test tests/Feature/Api/
```

## Security Considerations

1. **Authentication**: All requests require valid authentication token
2. **Authorization**: Users can only create tasks for projects they have access to
3. **Input Validation**: All inputs are validated before processing
4. **SQL Injection Prevention**: Uses Eloquent ORM for safe database operations
5. **Rate Limiting**: Prevents abuse and brute force attacks

## Error Handling

The API handles various error scenarios:

- **Validation Errors**: 422 Unprocessable Entity
- **Authentication Errors**: 401 Unauthorized
- **Permission Errors**: 403 Forbidden
- **Not Found Errors**: 404 Not Found
- **Server Errors**: 500 Internal Server Error

## Future Enhancements

Potential future improvements:

1. **File Upload Support**: Allow attaching files to tasks
2. **Subtasks Support**: Create subtasks during task creation
3. **Custom Fields**: Support for project-specific custom fields
4. **Webhooks**: Notify external systems when tasks are created
5. **Bulk Creation**: Support for creating multiple tasks at once
6. **Templates**: Task templates for common task types
7. **Advanced Filtering**: Enhanced filtering options for task queries

## Support

For issues or questions regarding this API endpoint:

1. Check the error messages in the response
2. Verify all required fields are provided
3. Ensure the project_id exists and you have access
4. Check that your authentication token is valid
5. Review the validation rules for specific field requirements

---

**Last Updated:** 2025-01-20
**Version:** 1.1.0

## Additional Notes

### Task Viewing API Updates
The `client_signature`, `location_required`, `latitude`, and `longitude` fields are now included in responses from all task viewing API endpoints:
- `GET /api/tasks` - List all tasks
- `GET /api/tasks/{id}` - Get specific task details
- `GET /api/tasks/{id}/assignees` - Get task assignees
- `GET /api/tasks/{id}/files` - Get task files
- `GET /api/tasks/{id}/subtasks` - Get task subtasks
- `GET /api/tasks/{id}/comments` - Get task comments
- `GET /api/tasks/{id}/notes` - Get task notes
- `GET /api/tasks/{id}/history` - Get task history
- `GET /api/tasks/{id}/timesheet` - Get task timesheet

This ensures consistency across all task-related API operations. When `location_required` is true, the latitude and longitude values will be provided if available.
