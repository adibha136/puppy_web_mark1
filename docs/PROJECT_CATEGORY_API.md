# Project Category API Documentation

## Overview

The Project Category API provides endpoints for managing project categories within the application. It allows users to create, read, update, and delete project categories, as well as retrieve statistics and suggestions.

## Base URL

```
http://192.168.1.2:8000/api
```

## Authentication

All endpoints require authentication using a Bearer token. Include the token in the Authorization header:

```
Authorization: Bearer {your_api_token}
```

## Endpoints

### 1. List All Project Categories

**Endpoint:** `GET /project-categories`

**Description:** Retrieves a paginated list of project categories for the authenticated user's company.

**Query Parameters:**
- `search` (optional): Search term to filter categories by name
- `per_page` (optional): Number of items per page (default: 15)
- `page` (optional): Page number (default: 1)

**Response:**
```json
{
    "status": "success",
    "message": "Project categories retrieved successfully",
    "data": [
        {
            "id": 1,
            "category_name": "Development Projects",
            "project_count": 5,
            "added_by": 1,
            "last_updated_by": 1,
            "created_at": "2025-01-01T10:00:00.000000Z",
            "updated_at": "2025-01-01T10:00:00.000000Z"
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

**Example Request:**
```bash
curl -X GET "http://192.168.1.2:8000/api/project-categories?search=dev&per_page=10" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

---

### 2. Create Project Category

**Endpoint:** `POST /project-categories`

**Description:** Creates a new project category for the authenticated user's company.

**Request Body:**
```json
{
    "category_name": "Development Projects"
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Project category created successfully",
    "data": {
        "id": 2,
        "category_name": "Development Projects",
        "project_count": 0,
        "added_by": 1,
        "last_updated_by": null,
        "created_at": "2025-01-01T10:00:00.000000Z",
        "updated_at": "2025-01-01T10:00:00.000000Z"
    }
}
```

**Example Request:**
```bash
curl -X POST "http://192.168.1.2:8000/api/project-categories" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"category_name": "Development Projects"}'
```

---

### 3. Get Specific Project Category

**Endpoint:** `GET /project-categories/{id}`

**Description:** Retrieves details of a specific project category including its associated projects.

**Parameters:**
- `id` (required): The ID of the project category

**Response:**
```json
{
    "status": "success",
    "message": "Project category retrieved successfully",
    "data": {
        "id": 1,
        "category_name": "Development Projects",
        "project_count": 5,
        "added_by": 1,
        "last_updated_by": 1,
        "created_at": "2025-01-01T10:00:00.000000Z",
        "updated_at": "2025-01-01T10:00:00.000000Z",
        "projects": [
            {
                "id": 1,
                "project_name": "Website Redesign",
                "status": "active",
                "progress": 75
            }
        ]
    }
}
```

**Example Request:**
```bash
curl -X GET "http://192.168.1.2:8000/api/project-categories/1" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

---

### 4. Update Project Category

**Endpoint:** `PUT /project-categories/{id}`

**Description:** Updates an existing project category.

**Parameters:**
- `id` (required): The ID of the project category to update

**Request Body:**
```json
{
    "category_name": "Development Projects Updated"
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Project category updated successfully",
    "data": {
        "id": 1,
        "category_name": "Development Projects Updated",
        "project_count": 5,
        "added_by": 1,
        "last_updated_by": 1,
        "created_at": "2025-01-01T10:00:00.000000Z",
        "updated_at": "2025-01-01T10:30:00.000000Z"
    }
}
```

**Example Request:**
```bash
curl -X PUT "http://192.168.1.2:8000/api/project-categories/1" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"category_name": "Development Projects Updated"}'
```

---

### 5. Delete Project Category

**Endpoint:** `DELETE /project-categories/{id}`

**Description:** Deletes a project category. Cannot delete categories that are associated with existing projects.

**Parameters:**
- `id` (required): The ID of the project category to delete

**Response:**
```json
{
    "status": "success",
    "message": "Project category deleted successfully"
}
```

**Error Response (if category has projects):**
```json
{
    "status": "error",
    "message": "Cannot delete project category as it is being used by projects"
}
```

**Example Request:**
```bash
curl -X DELETE "http://192.168.1.2:8000/api/project-categories/1" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

---

### 6. Get Project Category Statistics

**Endpoint:** `GET /project-categories/{id}/stats`

**Description:** Retrieves usage statistics for a specific project category.

**Parameters:**
- `id` (required): The ID of the project category

**Response:**
```json
{
    "status": "success",
    "message": "Project category statistics retrieved successfully",
    "data": {
        "total_projects": 5,
        "active_projects": 3,
        "completed_projects": 1,
        "on_hold_projects": 1,
        "in_progress_projects": 1
    }
}
```

**Example Request:**
```bash
curl -X GET "http://192.168.1.2:8000/api/project-categories/1/stats" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

---

### 7. Get Popular Project Categories

**Endpoint:** `GET /project-categories/popular`

**Description:** Retrieves the most frequently used project categories.

**Query Parameters:**
- `limit` (optional): Number of categories to return (default: 10)

**Response:**
```json
{
    "status": "success",
    "message": "Popular project categories retrieved successfully",
    "data": [
        {
            "id": 1,
            "category_name": "Development Projects",
            "project_count": 5,
            "added_by": 1,
            "last_updated_by": 1,
            "created_at": "2025-01-01T10:00:00.000000Z",
            "updated_at": "2025-01-01T10:00:00.000000Z"
        }
    ]
}
```

**Example Request:**
```bash
curl -X GET "http://192.168.1.2:8000/api/project-categories/popular?limit=5" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

---

### 8. Get Project Category Suggestions

**Endpoint:** `GET /project-categories/suggestions`

**Description:** Retrieves project category suggestions for autocomplete functionality.

**Query Parameters:**
- `search` (optional): Search term to filter suggestions
- `limit` (optional): Number of suggestions to return (default: 10)

**Response:**
```json
{
    "status": "success",
    "message": "Project category suggestions retrieved successfully",
    "data": [
        {
            "id": 1,
            "category_name": "Development Projects"
        },
        {
            "id": 2,
            "category_name": "Design Projects"
        }
    ]
}
```

**Example Request:**
```bash
curl -X GET "http://192.168.1.2:8000/api/project-categories/suggestions?search=dev&limit=5" \
     -H "Authorization: Bearer {your_api_token}" \
     -H "Accept: application/json"
```

## Error Responses

All endpoints may return the following error responses:

### 401 Unauthorized
```json
{
    "status": "error",
    "message": "Unauthenticated"
}
```

### 403 Forbidden
```json
{
    "status": "error",
    "message": "This action is unauthorized"
}
```

### 404 Not Found
```json
{
    "status": "error",
    "message": "Project category not found"
}
```

### 422 Validation Error
```json
{
    "status": "error",
    "message": "The category name field is required."
}
```

### 500 Server Error
```json
{
    "status": "error",
    "message": "Failed to retrieve project categories: [error details]"
}
```

## Rate Limiting

All endpoints are subject to rate limiting. Exceeding the rate limit will result in a 429 status code.

## Data Models

### Project Category
```json
{
    "id": 1,
    "category_name": "Development Projects",
    "project_count": 5,
    "added_by": 1,
    "last_updated_by": 1,
    "created_at": "2025-01-01T10:00:00.000000Z",
    "updated_at": "2025-01-01T10:00:00.000000Z"
}
```

### Project Category Statistics
```json
{
    "total_projects": 5,
    "active_projects": 3,
    "completed_projects": 1,
    "on_hold_projects": 1,
    "in_progress_projects": 1
}
```

## Testing

A test script is available at `test_project_category_api.php` to verify all endpoints. Update the API token in the script before running:

```bash
php test_project_category_api.php
```

## Implementation Details

- **Framework:** Laravel
- **Authentication:** Bearer token with JWT
- **Middleware:** `api.auth` and `api.rate_limit`
- **Database:** MySQL with company-based data isolation
- **Validation:** Custom request class with unique validation per company
