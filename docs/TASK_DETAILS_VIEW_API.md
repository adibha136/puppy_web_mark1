# Task Details View API Documentation

## Overview

This document describes the Task Details View API endpoint (`GET /api/tasks/{id}`) that retrieves comprehensive information about a specific task. This endpoint provides detailed task data including all relationships, statistics, and metadata.

## API Endpoint

### GET /api/tasks/{id}

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

Retrieves detailed information about a specific task including all related data such as assignees, labels, subtasks, comments, files, and time logs.

## URL Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | integer | Yes | The unique identifier of the task to retrieve |

## Response Structure

The API returns a comprehensive task object with the following structure:

### Core Task Information
- **id**: Task unique identifier
- **heading**: Task title/name
- **description**: Detailed task description
- **project_id**: Associated project ID
- **start_date**: Task start date (Y-m-d format)
- **due_date**: Task due date (Y-m-d format)
- **priority**: Task priority (low, medium, high, urgent)
- **status**: Current task status
- **is_private**: Whether the task is private
- **billable**: Whether the task is billable
- **estimate_hours**: Estimated hours to complete
- **estimate_minutes**: Estimated minutes to complete
- **completed_on**: Task completion timestamp
- **created_at**: Task creation timestamp
- **updated_at**: Last update timestamp

### Related Information
- **project**: Project details with client information, including latitude and longitude
- **category**: Task category information
- **board_column**: Kanban board column details
- **milestone**: Associated milestone information
- **users**: Assigned users with designations
- **labels**: Task labels with colors
- **created_by**: User who created the task
- **added_by_user**: User who added the task
- **subtasks**: List of subtasks with status
- **comments**: Task comments with timestamps
- **files**: Attached files with metadata
- **time_logged**: Time tracking entries

### Location Information
- **latitude**: Latitude coordinate of the project (from project's latitude field)
- **longitude**: Longitude coordinate of the project (from project's longitude field)
- **location_required**: Whether the task requires a specific location
- **task latitude**: Latitude coordinate specific to the task
- **task longitude**: Longitude coordinate specific to the task

### Statistics
- **subtask_count**: Number of subtasks
- **comment_count**: Number of comments
- **file_count**: Number of attached files
- **time_logged**: Total hours logged
- **is_overdue**: Whether the task is overdue

## Success Response Example (200 OK)

```json
{
  "status": "success",
  "message": "Task retrieved successfully",
  "data": {
    "id": 1,
    "heading": "Implement User Authentication System",
    "description": "Create a comprehensive user authentication system with login, registration, password reset, and two-factor authentication features. Include proper validation, security measures, and user session management.",
    "project_id": 1,
    "project": "E-Commerce Platform",
    "project_short_code": "ECP001",
    "start_date": "2025-01-16",
    "due_date": "2025-01-25",
    "priority": "high",
    "status": "in progress",
    "board_column_id": 3,
    "milestone_id": 2,
    "is_private": false,
    "billable": true,
    "estimate_hours": 40,
    "estimate_minutes": 0,
    "total_estimated_minutes": 2400,
    "completed_on": null,
    "created_at": "2025-01-16T09:00:00.000000Z",
    "updated_at": "2025-01-18T14:30:00.000000Z",
    "category": {
      "id": 1,
      "category_name": "Backend Development"
    },
    "board_column": {
      "id": 3,
      "column_name": "In Progress",
      "column_color": "#3498db"
    },
    "milestone": {
      "id": 2,
      "title": "Authentication Module Completion",
      "deadline": "2025-01-30",
      "completed_on": null
    },
    "created_by": {
      "id": 1,
      "name": "John Smith",
      "email": "john.smith@company.com"
    },
    "added_by_user": {
      "id": 1,
      "name": "John Smith",
      "email": "john.smith@company.com"
    },
    "users": [
      {
        "id": 2,
        "name": "Alice Johnson",
        "email": "alice.johnson@company.com",
        "image": "https://example.com/avatars/alice.jpg",
        "designation": "Senior Backend Developer"
      },
      {
        "id": 3,
        "name": "Bob Wilson",
        "email": "bob.wilson@company.com",
        "image": null,
        "designation": "Security Specialist"
      }
    ],
    "labels": [
      {
        "id": 1,
        "label_name": "Critical",
        "color": "#e74c3c"
      },
      {
        "id": 2,
        "label_name": "Backend",
        "color": "#2ecc71"
      },
      {
        "id": 3,
        "label_name": "Security",
        "color": "#f39c12"
      }
    ],
    "subtask_count": 5,
    "comment_count": 12,
    "file_count": 3,
    "time_logged": 18.5,
    "is_overdue": false
  }
}
```

## Enhanced Response with Full Details

When the detailed view is requested, additional information is included:

```json
{
  "status": "success",
  "message": "Task retrieved successfully",
  "data": {
    "id": 1,
    "heading": "Implement User Authentication System",
    "description": "Create a comprehensive user authentication system...",
    "project": {
      "id": 1,
      "name": "E-Commerce Platform",
      "short_code": "ECP001",
      "latitude": 40.7128,
      "longitude": -74.0060,
      "client": {
        "id": 1,
        "name": "TechCorp Solutions",
        "email": "contact@techcorp.com"
      }
    },
    "subtasks": [
      {
        "id": 1,
        "title": "Design authentication database schema",
        "status": "completed"
      },
      {
        "id": 2,
        "title": "Implement user registration API",
        "status": "completed"
      },
      {
        "id": 3,
        "title": "Create login functionality",
        "status": "in progress"
      },
      {
        "id": 4,
        "title": "Add password reset feature",
        "status": "pending"
      },
      {
        "id": 5,
        "title": "Implement two-factor authentication",
        "status": "pending"
      }
    ],
    "comments": [
      {
        "id": 1,
        "comment": "Started working on the database schema design. Using Laravel migrations for better version control.",
        "created_at": "2025-01-16T10:30:00.000000Z",
        "updated_by": 2
      },
      {
        "id": 2,
        "comment": "Database schema completed and reviewed. Moving to API implementation.",
        "created_at": "2025-01-17T09:15:00.000000Z",
        "updated_by": 2
      },
      {
        "id": 3,
        "comment": "Registration API is working well. Added comprehensive validation and error handling.",
        "created_at": "2025-01-17T16:45:00.000000Z",
        "updated_by": 2
      }
    ],
    "files": [
      {
        "id": 1,
        "filename": "authentication_schema.sql",
        "size": 4096
      },
      {
        "id": 2,
        "filename": "api_documentation.pdf",
        "size": 2048576
      },
      {
        "id": 3,
        "filename": "security_requirements.docx",
        "size": 1024000
      }
    ],
    "time_logged": [
      {
        "id": 1,
        "start_time": "2025-01-16T09:00:00.000000Z",
        "end_time": "2025-01-16T12:30:00.000000Z",
        "total_hours": 3.5
      },
      {
        "id": 2,
        "start_time": "2025-01-16T13:30:00.000000Z",
        "end_time": "2025-01-16T17:00:00.000000Z",
        "total_hours": 3.5
      },
      {
        "id": 3,
        "start_time": "2025-01-17T09:00:00.000000Z",
        "end_time": "2025-01-17T18:00:00.000000Z",
        "total_hours": 8.0
      }
    ]
  }
}
```

## Error Responses

### Task Not Found (404)
```json
{
  "status": "error",
  "message": "No query results for model [App\\Models\\Task] 999"
}
```

### Permission Denied (403)
```json
{
  "status": "error",
  "message": "You do not have permission to view this task"
}
```

### Unauthorized Access (401)
```json
{
  "status": "error",
  "message": "Unauthenticated"
}
```

### Server Error (500)
```json
{
  "status": "error",
  "message": "Failed to retrieve task: Database connection failed"
}
```

## Usage Examples

### Basic Task Details Retrieval

```bash
curl -X GET "https://your-app.com/api/tasks/1" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"
```

### Using JavaScript/Fetch

```javascript
const taskId = 1;
const token = 'your_access_token_here';

fetch(`https://your-app.com/api/tasks/${taskId}`, {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.status === 'success') {
    console.log('Task Details:', data.data);
    console.log('Task Title:', data.data.heading);
    console.log('Assignees:', data.data.users);
    console.log('Progress:', `${data.data.subtask_count} subtasks, ${data.data.time_logged} hours logged`);
  } else {
    console.error('Error:', data.message);
  }
})
.catch(error => {
  console.error('Request failed:', error);
});
```

### Using PHP/cURL

```php
<?php
$taskId = 1;
$token = 'your_access_token_here';
$url = "https://your-app.com/api/tasks/{$taskId}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json',
    'Accept: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);
    if ($data['status'] === 'success') {
        $task = $data['data'];
        echo "Task: " . $task['heading'] . "\n";
        echo "Status: " . $task['status'] . "\n";
        echo "Priority: " . $task['priority'] . "\n";
        echo "Assignees: " . count($task['users']) . "\n";
        echo "Time Logged: " . $task['time_logged'] . " hours\n";
    }
} else {
    echo "Error: HTTP {$httpCode}\n";
}
?>
```

### Using Python/Requests

```python
import requests
import json

task_id = 1
token = 'your_access_token_here'
url = f'https://your-app.com/api/tasks/{task_id}'

headers = {
    'Authorization': f'Bearer {token}',
    'Content-Type': 'application/json',
    'Accept': 'application/json'
}

try:
    response = requests.get(url, headers=headers)
    response.raise_for_status()
    
    data = response.json()
    if data['status'] == 'success':
        task = data['data']
        print(f"Task: {task['heading']}")
        print(f"Status: {task['status']}")
        print(f"Priority: {task['priority']}")
        print(f"Assignees: {len(task['users'])}")
        print(f"Time Logged: {task['time_logged']} hours")
        
        # Display subtasks
        print(f"\nSubtasks ({task['subtask_count']}):")
        for subtask in task.get('subtasks', []):
            print(f"  - {subtask['title']} ({subtask['status']})")
            
    else:
        print(f"Error: {data['message']}")
        
except requests.exceptions.RequestException as e:
    print(f"Request failed: {e}")
```

## Data Relationships

The task details endpoint loads the following relationships:

### Direct Relationships
- **Project**: Basic project information and client details
- **Category**: Task category with ID and name
- **Board Column**: Kanban column with color information
- **Milestone**: Associated milestone with deadline
- **Users**: All assigned users with designations
- **Labels**: All task labels with colors

### Extended Relationships (Detailed View)
- **Subtasks**: All subtasks with titles and status
- **Comments**: All comments with timestamps and authors
- **Files**: All attached files with metadata
- **Time Logs**: All time tracking entries
- **Created By**: User who originally created the task
- **Added By**: User who added the task to the system

## Permission System

The API implements a comprehensive permission system:

### Access Control
1. **Authentication Required**: Valid bearer token must be provided
2. **Project Access**: User must have access to the project containing the task
3. **Private Tasks**: Private tasks are only visible to assignees and project members
4. **Role-Based Access**: Different user roles may have different access levels

### Permission Checks
The system performs the following checks:
- User authentication status
- Project membership or access rights
- Task privacy settings
- User role and permissions

## Performance Considerations

### Optimizations
- **Eager Loading**: All relationships are loaded in a single query to prevent N+1 problems
- **Selective Fields**: Only necessary fields are loaded for each relationship
- **Caching**: Consider implementing caching for frequently accessed tasks
- **Database Indexing**: Proper indexes on task_id, project_id, and user relationships

### Response Size
The detailed task response can be large due to:
- Multiple assignees with full user information
- Complete comment history
- All attached files metadata
- Full time logging history
- All subtasks and labels

Consider implementing response compression or pagination for very large datasets.

## Security Features

### Data Protection
- **Input Validation**: Task ID is validated and sanitized
- **SQL Injection Prevention**: Uses Eloquent ORM for safe database queries
- **Access Control**: Comprehensive permission checking
- **Rate Limiting**: Prevents abuse and brute force attacks

### Privacy Controls
- **Private Tasks**: Respect task privacy settings
- **User Information**: Only expose necessary user information
- **Project Boundaries**: Users can only access tasks from projects they have access to

## Integration Examples

### Frontend Integration

```javascript
// React component example
import React, { useState, useEffect } from 'react';

const TaskDetailsView = ({ taskId, authToken }) => {
  const [task, setTask] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchTaskDetails = async () => {
      try {
        const response = await fetch(`/api/tasks/${taskId}`, {
          headers: {
            'Authorization': `Bearer ${authToken}`,
            'Content-Type': 'application/json'
          }
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
          setTask(data.data);
        } else {
          setError(data.message);
        }
      } catch (err) {
        setError('Failed to load task details');
      } finally {
        setLoading(false);
      }
    };

    fetchTaskDetails();
  }, [taskId, authToken]);

  if (loading) return <div>Loading task details...</div>;
  if (error) return <div>Error: {error}</div>;
  if (!task) return <div>Task not found</div>;

  return (
    <div className="task-details">
      <h1>{task.heading}</h1>
      <div className="task-meta">
        <span className={`priority priority-${task.priority}`}>
          {task.priority.toUpperCase()}
        </span>
        <span className={`status status-${task.status.replace(' ', '-')}`}>
          {task.status.toUpperCase()}
        </span>
      </div>
      
      <div className="task-info">
        <p><strong>Project:</strong> {task.project}</p>
        <p><strong>Due Date:</strong> {task.due_date}</p>
        <p><strong>Time Logged:</strong> {task.time_logged} hours</p>
      </div>
      
      <div className="task-description">
        <h3>Description</h3>
        <p>{task.description}</p>
      </div>
      
      <div className="task-assignees">
        <h3>Assignees ({task.users.length})</h3>
        {task.users.map(user => (
          <div key={user.id} className="assignee">
            <img src={user.image || '/default-avatar.png'} alt={user.name} />
            <div>
              <div>{user.name}</div>
              <div className="designation">{user.designation}</div>
            </div>
          </div>
        ))}
      </div>
      
      <div className="task-progress">
        <h3>Progress</h3>
        <p>Subtasks: {task.subtask_count}</p>
        <p>Comments: {task.comment_count}</p>
        <p>Files: {task.file_count}</p>
        {task.is_overdue && <p className="overdue">⚠️ This task is overdue</p>}
      </div>
    </div>
  );
};

export default TaskDetailsView;
```

## Testing

### Unit Tests
```php
<?php
// tests/Feature/Api/TaskDetailsApiTest.php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TaskDetailsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_retrieve_task_details()
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id]);
        
        $response = $this->actingAs($user, 'api')
            ->getJson("/api/tasks/{$task->id}");
            
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'heading',
                    'description',
                    'project_id',
                    'start_date',
                    'due_date',
                    'priority',
                    'status',
                    'users',
                    'labels'
                ]
            ]);
    }
    
    public function test_cannot_retrieve_task_without_permission()
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        
        $response = $this->actingAs($user, 'api')
            ->getJson("/api/tasks/{$task->id}");
            
        $response->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'You do not have permission to view this task'
            ]);
    }
    
    public function test_returns_404_for_nonexistent_task()
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user, 'api')
            ->getJson('/api/tasks/999999');
            
        $response->assertStatus(404);
    }
}
```

### Manual Testing Checklist
- [ ] Retrieve task with valid ID and permissions
- [ ] Attempt to retrieve task without authentication
- [ ] Attempt to retrieve task without permissions
- [ ] Retrieve non-existent task
- [ ] Verify all relationships are loaded correctly
- [ ] Check response format matches documentation
- [ ] Test with private tasks
- [ ] Verify overdue task detection
- [ ] Check time logging calculations
- [ ] Validate user information in response

## Troubleshooting

### Common Issues

1. **404 Not Found**
   - Verify the task ID exists in the database
   - Check if the task has been soft-deleted
   - Ensure the URL format is correct

2. **403 Forbidden**
   - Verify user has access to the project containing the task
   - Check if the task is private and user is not assigned
   - Confirm user authentication is working

3. **500 Server Error**
   - Check database connectivity
   - Verify all required relationships exist
   - Review server logs for detailed error information

4. **Slow Response Times**
   - Consider implementing caching
   - Check database indexes
   - Monitor query performance
   - Consider pagination for large datasets

### Debug Information
Enable debug mode to get detailed error information:
```php
// In .env file
APP_DEBUG=true
LOG_LEVEL=debug
```

## Changelog

### Version 1.0.0 (2025-01-16)
- Initial implementation of task details API
- Comprehensive relationship loading
- Permission-based access control
- Detailed response formatting
- Error handling and validation

## Mark Task as Completed

### POST /api/tasks/{id}/complete

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

Marks a specific task as completed. This is a convenience endpoint that sets the task status to "completed" and records the completion timestamp.

#### URL Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | integer | Yes | The unique identifier of the task to complete |

#### Success Response (200)

```json
{
    "status": "success",
    "message": "Task completed successfully",
    "data": {
        "id": 123,
        "heading": "Sample Task",
        "status": "completed",
        "completed_on": "2025-01-16 18:30:00",
        "last_updated_by": 5,
        // ... other task data
    }
}
```

#### Already Completed Response (200)

```json
{
    "status": "success",
    "message": "Task is already completed",
    "data": {
        // ... task data
    }
}
```

#### Error Responses

**Permission Denied (403)**
```json
{
    "status": "error",
    "message": "You do not have permission to complete this task"
}
```

**Task Not Found (404)**
```json
{
    "status": "error",
    "message": "No query results for model [App\\Models\\Task] 123"
}
```

**Server Error (500)**
```json
{
    "status": "error",
    "message": "Failed to complete task: [error details]"
}
```

#### Business Logic

1. **Permission Check**: Verifies user has permission to edit the task
2. **Status Check**: Returns success if task is already completed
3. **Completion Process**:
   - Sets status to "completed"
   - Records completion timestamp (`completed_on`)
   - Updates `last_updated_by` field
   - Auto-updates board column based on status
   - Logs completion in task history
4. **Response**: Returns updated task data

#### Usage Example

```javascript
// Complete a task
const response = await fetch('/api/tasks/123/complete', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + token,
        'Content-Type': 'application/json'
    }
});

const result = await response.json();
if (result.status === 'success') {
    console.log('Task completed:', result.data.heading);
    console.log('Completed on:', result.data.completed_on);
}
```

---

**Last Updated:** 2025-01-16  
**Version:** 1.1.0  
**Related Documentation:** 
- [Task Creation API](TASK_CREATION_API.md)
- [Task Fetch API](TASK_FETCH_API.md)
- [Task Status Update API](API_TASK_CRUD_ENDPOINTS.md#update-task-status)