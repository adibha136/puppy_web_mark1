# Project Creation API

## Overview

This API endpoint allows you to create a new project with a simplified set of fields. It's designed to be a lightweight alternative to the full project creation endpoint, providing only the essential fields needed for basic project setup.

## Endpoint

### POST http://192.168.1.2:8000/api/projects/create

Create a new project with the specified fields.

**Authentication Required:** Yes  
**Rate Limited:** Yes

## Request

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request Body

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `short_code` | string | No | Project unique short code (max: 50 characters) |
| `project_name` | string | Yes | Project name (max: 255 characters) |
| `start_date` | string | Yes | Project start date (YYYY-MM-DD format) |
| `deadline` | string | No | Project deadline (YYYY-MM-DD format, must be after or equal to start_date) |
| `project_category` | string | No | Project category name (max: 255 characters) |
| `department` | string | No | Department name (max: 255 characters) |
| `client` | string | No | Client name (max: 255 characters) |
| `project_summary` | string | No | Project description |
| `notes` | string | No | Additional project notes |
| `members` | array | Yes | Array of user IDs to assign as project members |

### Example Request

```json
{
  "project_name": "Website Redesign",
  "start_date": "2025-01-15",
  "deadline": "2025-03-15",
  "project_category": "Development",
  "department": "Marketing",
  "client": "Acme Corp",
  "project_summary": "Complete redesign of company website",
  "notes": "Priority project for Q1 2025",
  "members": [1, 2, 3]
}
```

## Response

### Success Response (201 Created)

```json
{
  "status": "success",
  "message": "Project created successfully",
  "data": {
    "id": 123,
    "short_code": "PRJ001",
    "project_name": "Website Redesign",
    "start_date": "2025-01-15",
    "deadline": "2025-03-15",
    "project_category": "Development",
    "department": null,
    "client": null,
    "project_summary": "Complete redesign of company website",
    "notes": "Priority project for Q1 2025\n\nDepartment: Marketing\n\nClient: Acme Corp",
    "members": [
      {
        "id": 1,
        "user_id": 1,
        "user": {
          "id": 1,
          "name": "John Doe",
          "email": "john@example.com"
        }
      },
      {
        "id": 2,
        "user_id": 2,
        "user": {
          "id": 2,
          "name": "Jane Smith",
          "email": "jane@example.com"
        }
      },
      {
        "id": 3,
        "user_id": 3,
        "user": {
          "id": 3,
          "name": "Bob Johnson",
          "email": "bob@example.com"
        }
      }
    ],
    "created_at": "2025-01-10T10:30:00Z",
    "updated_at": "2025-01-10T10:30:00Z"
  }
}
```

### Error Response (400 Bad Request)

```json
{
  "status": "error",
  "message": "The given data was invalid.",
  "errors": {
    "project_name": ["The project name is required."],
    "start_date": ["The start date must be a valid date."],
    "members": ["At least one member is required."]
  }
}
```

### Error Response (500 Internal Server Error)

```json
{
  "status": "error",
  "message": "Failed to create project: Database connection error"
}
```

## Field Mappings

The following table shows how the request fields are mapped to the database columns:

| Request Field | Database Column | Notes |
|---------------|-----------------|-------|
| `short_code` | `project_short_code` | Auto-generated if not provided |
| `project_name` | `project_name` | Direct mapping |
| `start_date` | `start_date` | Direct mapping |
| `deadline` | `deadline` | Direct mapping |
| `project_category` | `category_id` | Creates new category if doesn't exist |
| `department` | `notes` | Appended to existing notes |
| `client` | `notes` | Appended to existing notes |
| `project_summary` | `project_summary` | Direct mapping |
| `notes` | `notes` | Direct mapping |
| `members` | `project_members` | Creates project member records |

## Default Values

If certain fields are not provided, the following defaults are applied:

- `status`: "not started"
- `completion_percent`: 0
- `manual_timelog`: "yes"
- `calculate_task_progress`: "yes"
- `enable_miroboard`: 0
- `miro_board_id`: null

## Validation Rules

- `project_name`: Required, string, max 255 characters
- `start_date`: Required, valid date
- `deadline`: Optional, valid date, after or equal to start_date
- `members`: Required array, minimum 1 member, each member must exist
- All other fields: Optional with appropriate type and length constraints

## Rate Limiting

This endpoint is rate limited to prevent abuse. The specific rate limit configuration can be found in the API middleware settings.

## Authentication

This endpoint requires authentication via a valid Bearer token in the Authorization header.

## Error Handling

The API returns appropriate HTTP status codes and error messages:

- `201`: Project created successfully
- `400`: Validation errors
- `401`: Authentication required
- `403`: Insufficient permissions
- `422`: Validation failed
- `500`: Server error

## Notes

- The creator of the project is automatically added as a project admin and member
- If a project category with the given name doesn't exist, it will be created
- Department and client information are stored in the notes field for now
- The project short code is auto-generated in the format "PRJ###" if not provided
