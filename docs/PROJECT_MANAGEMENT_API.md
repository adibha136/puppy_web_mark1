# Project Management API Documentation

## Overview

This API provides comprehensive project management functionality including creating, viewing, editing, and deleting projects. All endpoints require authentication and implement proper permission controls.

## Recent Updates & Fixes

### Fixed Members Image Loading (November 2025)
- **Issue**: Members' images were not loading in the `GET /api/projects/{id}` endpoint
- **Root Cause**: Documentation and frontend were using the `image` field which contains only the filename (e.g., `"user-uploads/avatar/john-doe.jpg"`), not a complete URL
- **Solution**: Use the `image_url` field from the API response which contains the full URL (e.g., `"https://api.example.com/user-uploads/avatar/john-doe.jpg"`). The API automatically generates proper image URLs including support for local files and S3 uploads
- **Status**: ✅ **FIXED** - Updated documentation to clarify using `image_url` for displaying member images
- **Implementation Note**: The `image` field is the database filename, while `image_url` is the computed URL. Always use `image_url` for displaying images in the frontend

### Fixed Project List Endpoint (September 2025)
- **Issue**: The `GET /api/projects/list` endpoint was returning a 500 error with the message "No query results for model [App\Models\Project] list"
- **Root Cause**: Incorrect table aliases in the `applyPermissionFilters` method causing database query failures
- **Solution**: Removed incorrect table aliases (`projects.public`, `projects.added_by`) and used direct column names (`public`, `added_by`)
- **Status**: ✅ **FIXED** - The endpoint now works correctly and returns the expected project list data

### Technical Details
The fix was applied to the `ProjectController` in the `applyPermissionFilters` method:
```php
// Before (causing the error):
$query->where('projects.public', 1);
$q->where('projects.added_by', $user->id);

// After (fixed):
$query->where('public', 1);
$q->where('added_by', $user->id);
```

## Base URL

```
/api
```

## Authentication

All endpoints require authentication using the `api.auth` middleware. Include the authentication token in the Authorization header:

```
Authorization: Bearer {token}
```

## Rate Limiting

All endpoints are subject to rate limiting (60 requests per minute) via the `api.rate_limit` middleware.

## Endpoints

### 1. List Projects

**Endpoint:** `GET /api/projects`

**Description:** Retrieve a paginated list of projects with filtering and search capabilities.

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `page` | integer | No | Page number (default: 1) |
| `per_page` | integer | No | Items per page (default: 15) |
| `status` | string | No | Filter by project status |
| `category_id` | integer | No | Filter by project category ID |
| `start_date` | date | No | Filter by start date (>=) |
| `end_date` | date | No | Filter by end date (<=) |
| `search` | string | No | Search in project name, summary, or short code |

**Response:**
```json
{
  "status": "success",
  "message": "Projects retrieved successfully",
  "data": [
    {
      "id": 1,
      "project_name": "Website Redesign",
      "project_summary": "Complete redesign of company website",
      "project_short_code": "PRJ001",
      "start_date": "2025-01-15",
      "deadline": "2025-03-15",
      "status": "in progress",
      "completion_percent": 45,
      "category": "Web Development",
      "client": "ABC Corp",
      "project_admin": "John Doe",
      "currency": "$",
      "member_count": 5,
      "task_count": 12,
      "created_at": "2025-01-15T10:00:00Z",
      "updated_at": "2025-01-20T14:30:00Z"
    }
  ],
  "pagination": {
    "total": 25,
    "per_page": 15,
    "current_page": 1,
    "last_page": 2,
    "from": 1,
    "to": 15
  }
}
```

### 2. View Project Details

**Endpoint:** `GET /api/projects/{id}`

**Description:** Retrieve detailed information about a specific project including members, tasks, milestones, and files.

**URL Parameters:**
- `id` (integer, required): Project ID

**Response:**
```json
{
  "status": "success",
  "message": "Project retrieved successfully",
  "data": {
    "id": 1,
    "project_name": "Website Redesign",
    "project_summary": "Complete redesign of company website",
    "project_short_code": "PRJ001",
    "start_date": "2025-01-15",
    "deadline": "2025-03-15",
    "status": "in progress",
    "completion_percent": 45,
    "project_budget": 50000,
    "hours_allocated": 200,
    "public": false,
    "client_access": false,
    "added_by": 1,
    "created_at": "2025-01-15T10:00:00Z",
    "updated_at": "2025-01-20T14:30:00Z",
    "category": {
      "id": 1,
      "category_name": "Web Development",
      "description": "Website and web application development"
    },
    "client": {
      "id": 1,
      "name": "ABC Corp",
      "email": "contact@abccorp.com",
      "phone": "+1234567890",
      "address": "123 Business St, City, Country"
    },
    "project_admin": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com",
      "designation": "Project Manager",
      "image": "user-uploads/avatar/john-doe.jpg",
      "image_url": "https://api.example.com/user-uploads/avatar/john-doe.jpg"
    },
    "currency": {
      "id": 1,
      "currency_symbol": "$",
      "currency_name": "US Dollar"
    },
    "members": [
      {
        "id": 1,
        "user_id": 2,
        "user": {
          "id": 2,
          "name": "John Doe",
          "email": "john@example.com",
          "designation": "Project Manager",
          "image": "user-uploads/avatar/john-doe.jpg",
          "image_url": "https://api.example.com/user-uploads/avatar/john-doe.jpg",
          "phone": "+1234567890"
        },
        "added_by": 1,
        "created_at": "2025-01-15T10:00:00Z"
      }
    ],
    "tasks": [
      {
        "id": 1,
        "heading": "Design Homepage",
        "status": "in progress",
        "priority": "high",
        "due_date": "2025-02-01",
        "completed_on": null,
        "taskboard_column_id": 1,
        "category": {
          "id": 1,
          "category_name": "Design"
        },
        "labels": [
          {
            "id": 1,
            "label_name": "UI/UX",
            "color": "#007bff"
          }
        ],
        "assigned_to": {
          "id": 3,
          "name": "Jane Smith",
          "email": "jane@example.com"
        },
        "times": [
          {
            "id": 1,
            "start_time": "2025-01-20T09:00:00Z",
            "end_time": "2025-01-20T17:00:00Z",
            "total_hours": 8,
            "description": "Initial design work"
          }
        ]
      }
    ],
    "milestones": [
      {
        "id": 1,
        "title": "Project Kickoff",
        "status": "completed",
        "deadline": "2025-01-15",
        "completed_on": "2025-01-15",
        "description": "Initial project meeting and requirements gathering"
      }
    ],
    "files": [
      {
        "id": 1,
        "file_name": "project_brief.pdf",
        "file_size": 2048000,
        "file_type": "application/pdf",
        "uploaded_by": 2,
        "created_at": "2025-01-15T10:00:00Z",
        "uploaded_by_user": {
          "id": 2,
          "name": "John Doe",
          "email": "john@example.com"
        }
      }
    ],
    "times": [
      {
        "id": 1,
        "start_time": "2025-01-20T09:00:00Z",
        "end_time": "2025-01-20T17:00:00Z",
        "total_hours": 8,
        "description": "Design work",
        "task_id": 1,
        "task": {
          "id": 1,
          "heading": "Design Homepage"
        }
      }
    ],
    "discussions": [
      {
        "id": 1,
        "message": "Let's discuss the project requirements",
        "created_at": "2025-01-15T10:00:00Z",
        "updated_at": "2025-01-15T10:00:00Z",
        "updated_by": 2,
        "user": {
          "id": 2,
          "name": "John Doe",
          "email": "john@example.com"
        },
        "replies": [
          {
            "id": 1,
            "message": "I agree, let's schedule a meeting",
            "created_at": "2025-01-15T11:00:00Z",
            "updated_at": "2025-01-15T11:00:00Z",
            "updated_by": 3,
            "user_id": 3,
            "user": {
              "id": 3,
              "name": "Jane Smith",
              "email": "jane@example.com"
            }
          }
        ]
      }
    ],
    "labels": [
      {
        "id": 1,
        "label_name": "High Priority",
        "color": "#ff0000"
      }
    ],
    "task_categories": [
      {
        "id": 1,
        "category_name": "Design"
      }
    ],
    "company": {
      "id": 1,
      "name": "ABC Company",
      "address": "123 Business St, City, Country",
      "phone": "+1234567890",
      "email": "info@abccompany.com"
    },
    "task_count": 12,
    "milestone_count": 3,
    "file_count": 8,
    "time_logged": 45.5,
    "member_count": 5,
    "discussion_count": 2
  }
}
```


### 4. Update Project

**Endpoint:** `PUT /api/projects/{id}` or `PATCH /api/projects/{id}`

**Description:** Update project information including details, members, and settings.

**URL Parameters:**
- `id` (integer, required): Project ID

**Request Body:**
```json
{
  "project_name": "Mobile App Development v2",
  "project_summary": "Enhanced development of iOS and Android mobile application",
  "start_date": "2025-02-01",
  "deadline": "2025-07-15",
  "status": "in progress",
  "completion_percent": 25,
  "category_id": 2,
  "client_id": 3,
  "currency_id": 1,
  "project_budget": 120000,
  "hours_allocated": 600,
  "users": [2, 3, 4, 5]
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Project updated successfully",
  "data": {
    "id": 2,
    "project_name": "Mobile App Development v2",
    "project_summary": "Enhanced development of iOS and Android mobile application",
    "project_short_code": "PRJ002",
    "start_date": "2025-02-01",
    "deadline": "2025-07-15",
    "status": "in progress",
    "completion_percent": 25,
    "category": "Mobile Development",
    "client": "XYZ Company",
    "project_admin": "John Doe",
    "currency": "$",
    "member_count": 4,
    "task_count": 8,
    "created_at": "2025-02-01T09:00:00Z",
    "updated_at": "2025-02-10T15:30:00Z"
  }
}
```

### 5. Delete Project

**Endpoint:** `DELETE /api/projects/{id}`

**Description:** Delete a project and all its associated data (tasks, milestones, files, etc.).

**URL Parameters:**
- `id` (integer, required): Project ID

**Response:**
```json
{
  "status": "success",
  "message": "Project deleted successfully"
}
```

### 6. Get Project Statistics

**Endpoint:** `GET /api/projects/{id}/stats`

**Description:** Retrieve comprehensive statistics about a project including task counts, hours logged, and completion metrics.

**URL Parameters:**
- `id` (integer, required): Project ID

**Response:**
```json
{
  "status": "success",
  "message": "Project statistics retrieved successfully",
  "data": {
    "total_tasks": 25,
    "completed_tasks": 15,
    "overdue_tasks": 3,
    "total_members": 6,
    "total_hours_logged": 125.5,
    "project_budget": 50000,
    "hours_allocated": 200,
    "completion_percent": 60,
    "status": "in progress",
    "deadline": "2025-03-15",
    "start_date": "2025-01-15"
  }
}
```

### 7. Update Project Status

**Endpoint:** `PUT /api/projects/{id}/status`

**Description:** Update project status and completion percentage. Automatically updates status to "finished" when completion reaches 100%.

**URL Parameters:**
- `id` (integer, required): Project ID

**Request Body:**
```json
{
  "status": "in progress",
  "completion_percent": 75
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Project status updated successfully",
  "data": {
    "id": 1,
    "project_name": "Website Redesign",
    "status": "in progress",
    "completion_percent": 75,
    "updated_at": "2025-01-25T16:45:00Z"
  }
}
```

### 8. Get Project Members

**Endpoint:** `GET /api/projects/{id}/members`

**Description:** Retrieve all members assigned to a project with their details.

**URL Parameters:**
- `id` (integer, required): Project ID

**Response:**
```json
{
  "status": "success",
  "message": "Project members retrieved successfully",
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "user": {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com",
        "designation": "Project Manager",
        "image": "path/to/image.jpg",
        "phone": "+1234567890"
      },
      "added_by": 1,
      "created_at": "2025-01-15T10:00:00Z"
    }
  ]
}
```

### 9. Add Project Member

**Endpoint:** `POST /api/projects/{id}/members`

**Description:** Add a new member to a project.

**URL Parameters:**
- `id` (integer, required): Project ID

**Request Body:**
```json
{
  "user_id": 5
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Member added to project successfully"
}
```

### 10. Remove Project Member

**Endpoint:** `DELETE /api/projects/{id}/members`

**Description:** Remove a member from a project.

**URL Parameters:**
- `id` (integer, required): Project ID

**Request Body:**
```json
{
  "user_id": 5
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Member removed from project successfully"
}
```

### 11. Get Project Categories

**Endpoint:** `GET /api/projects/categories`

**Description:** Retrieve all available project categories for the user's company.

**Response:**
```json
{
  "status": "success",
  "message": "Project categories retrieved successfully",
  "data": [
    {
      "id": 1,
      "category_name": "Web Development",
      "description": "Website and web application development"
    },
    {
      "id": 2,
      "category_name": "Mobile Development",
      "description": "iOS and Android mobile applications"
    }
  ]
}
```

### 12. Get Simplified Project List

**Endpoint:** `GET /api/projects/list`

**Description:** Retrieve a simplified list of projects with status, task categories, labels, and priorities for quick overview.

**Query Parameters:**
- `status` (string): Filter by project status
- `category_id` (integer): Filter by project category ID
- `search` (string): Search in project name, summary, or short code

**Response:**
```json
{
  "status": "success",
  "message": "Project list retrieved successfully",
  "data": [
    {
      "id": 1,
      "project_name": "Website Redesign",
      "project_summary": "Complete redesign of company website",
      "project_short_code": "PRJ001",
      "status": "in progress",
      "completion_percent": 45,
      "start_date": "2025-01-15",
      "deadline": "2025-03-15",
      "task_category": ["Frontend", "Backend"],
      "labels": [
        {
          "id": 1,
          "label_name": "High Priority",
          "color": "#ff0000"
        }
      ],
      "priorities": ["high", "medium"],
      "task_count": 12,
      "members": [
        {
          "id": 1,
          "user_id": 2,
          "user": {
            "id": 2,
            "name": "John Doe",
            "email": "john@example.com",
            "image": "path/to/image.jpg"
          },
          "added_by": 1,
          "created_at": "2025-01-15T10:00:00Z"
        }
      ],
      "created_at": "2025-01-15T10:00:00Z",
      "updated_at": "2025-01-20T14:30:00Z"
    }
  ]
}
```

## Error Responses

All endpoints return appropriate HTTP status codes and error messages:

| Status Code | Description |
|-------------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Validation Error |
| 500 | Internal Server Error |

**Error Response Format:**
```json
{
  "status": "error",
  "message": "Error description"
}
```

## Validation Rules

### Project Creation/Update

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| `project_name` | string | Yes | Max 255 characters |
| `start_date` | date | Yes | Valid date |
| `deadline` | date | No | Valid date, after or equal to start_date |
| `status` | string | No | In: not started, in progress, on hold, finished, canceled |
| `completion_percent` | integer | No | Min 0, Max 100 |
| `category_id` | integer | No | Valid category ID |
| `client_id` | integer | No | Valid client ID |
| `currency_id` | integer | No | Valid currency ID |
| `project_budget` | decimal | No | Valid monetary value |
| `hours_allocated` | decimal | No | Valid hours value |
| `users` | array | Yes | Array of valid user IDs |

### Member Management

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| `user_id` | integer | Yes | Valid user ID |

## Permissions

The API implements role-based access control with the following permissions:

- **view_projects**: Controls which projects users can see (all, added, owned, both)
- **edit_projects**: Controls which projects users can modify (all, added, owned, both)
- **delete_projects**: Controls which projects users can delete (all, added, owned, both)

## Rate Limiting

- **Authentication endpoints**: 5 requests per minute
- **All other endpoints**: 60 requests per minute

## Best Practices

1. **Use appropriate HTTP methods**: GET for retrieval, POST for creation, PUT/PATCH for updates, DELETE for deletion
2. **Handle errors gracefully**: Check status codes and error messages in your client application
3. **Implement pagination**: Use `page` and `per_page` parameters for large datasets
4. **Use filtering**: Apply filters to reduce the amount of data transferred
5. **Cache responses**: Consider caching frequently accessed project data
6. **Validate input**: Ensure all required fields are provided and properly formatted
7. **Handle permissions**: Check user permissions before performing operations

## Example Usage

### Create a project using curl:
```bash
curl -X POST "http://your-app.com/api/projects" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "project_name": "New Marketing Campaign",
    "project_summary": "Q1 2025 marketing campaign",
    "start_date": "2025-03-01",
    "deadline": "2025-06-30",
    "status": "not started",
    "users": [2, 3, 4]
  }'
```

### Get project list with filtering:
```bash
curl -X GET "http://your-app.com/api/projects?status=in progress&category_id=1&per_page=10" \
  -H "Authorization: Bearer {token}"
```

### Update project status:
```bash
curl -X PUT "http://your-app.com/api/projects/1/status" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "in progress",
    "completion_percent": 50
  }'
