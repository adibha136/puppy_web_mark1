# Department and Member API Documentation

This document provides comprehensive documentation for the Department and Member API endpoints. These endpoints are designed to provide view-only access to department and member information within the application.

## Authentication

All endpoints in this API require authentication using the `api.auth` middleware. Users must include a valid authentication token in their requests.

## Base URL

```
/api
```

## Department API Endpoints

### Get All Departments

**Endpoint:** `GET /departments`

**Description:** Retrieves all departments for the authenticated user's company. Access is limited based on user permissions.

**Authentication:** Required

**Parameters:**
- None

**Response:**
```json
{
    "status": "success",
    "message": "Departments retrieved successfully",
    "data": [
        {
            "id": 1,
            "name": "Engineering",
            "parent_id": null,
            "members_count": 15,
            "childs_count": 2,
            "created_at": "2023-01-01T00:00:00.000000Z",
            "updated_at": "2023-01-15T00:00:00.000000Z",
            "members": [
                {
                    "id": 1,
                    "user_id": 101,
                    "name": "John Doe",
                    "email": "john@example.com"
                }
            ],
            "sub_departments": [
                {
                    "id": 2,
                    "name": "Frontend",
                    "parent_id": 1
                }
            ]
        }
    ]
}
```

### Get Specific Department

**Endpoint:** `GET /departments/{id}`

**Description:** Retrieves a specific department by its ID. Access is restricted based on user permissions.

**Authentication:** Required

**Parameters:**
- `id` (integer, required): The ID of the department to retrieve

**Response:**
```json
{
    "status": "success",
    "message": "Department retrieved successfully",
    "data": {
        "id": 1,
        "name": "Engineering",
        "parent_id": null,
        "members_count": 15,
        "childs_count": 2,
        "added_by": {
            "id": 1,
            "name": "Admin User"
        },
        "last_updated_by": {
            "id": 1,
            "name": "Admin User"
        },
        "created_at": "2023-01-01T00:00:00.000000Z",
        "updated_at": "2023-01-15T00:00:00.000000Z",
        "members": [
            {
                "id": 1,
                "user_id": 101,
                "employee_id": "EMP001",
                "name": "John Doe",
                "email": "john@example.com",
                "designation_id": 5,
                "joined_at": "2023-01-01T00:00:00.000000Z"
            }
        ],
        "sub_departments": [
            {
                "id": 2,
                "name": "Frontend",
                "parent_id": 1,
                "members_count": 8
            }
        ]
    }
}
```

### Get Department Members

**Endpoint:** `GET /departments/{id}/members`

**Description:** Retrieves all members belonging to a specific department. Access is restricted based on user permissions.

**Authentication:** Required

**Parameters:**
- `id` (integer, required): The ID of the department

**Response:**
```json
{
    "status": "success",
    "message": "Department members retrieved successfully",
    "data": [
        {
            "id": 1,
            "user_id": 101,
            "employee_id": "EMP001",
            "name": "John Doe",
            "email": "john@example.com",
            "designation_id": 5,
            "joined_at": "2023-01-01T00:00:00.000000Z"
        }
    ]
}
```

## Member API Endpoints

### Get All Members

**Endpoint:** `GET /members`

**Description:** Retrieves all members for the authenticated user's company. Access is limited based on user permissions. Supports filtering and searching.

**Authentication:** Required

**Query Parameters:**
- `search` (string, optional): Search by name, email, or employee ID
- `department_id` (integer, optional): Filter by department ID
- `designation_id` (integer, optional): Filter by designation ID
- `status` (string, optional): Filter by status ('active' or 'inactive')

**Response:**
```json
{
    "status": "success",
    "message": "Members retrieved successfully",
    "data": [
        {
            "id": 1,
            "user_id": 101,
            "employee_id": "EMP001",
            "name": "John Doe",
            "email": "john@example.com",
            "image": "profile.jpg",
            "image_url": "https://example.com/storage/avatar/profile.jpg",
            "designation": {
                "id": 5,
                "name": "Software Engineer"
            },
            "department": {
                "id": 1,
                "name": "Engineering"
            },
            "reporting_to": {
                "id": 102,
                "name": "Jane Smith",
                "email": "jane@example.com",
                "image": "jane.jpg",
                "image_url": "https://example.com/storage/avatar/jane.jpg"
            },
            "joining_date": "2023-01-01",
            "last_date": null,
            "status": "active",
            "created_at": "2023-01-01T00:00:00.000000Z",
            "updated_at": "2023-01-15T00:00:00.000000Z"
        }
    ]
}
```

### Get Specific Member

**Endpoint:** `GET /members/{id}`

**Description:** Retrieves a specific member by their ID. Access is restricted based on user permissions.

**Authentication:** Required

**Parameters:**
- `id` (integer, required): The ID of the member to retrieve

**Response:**
```json
{
    "status": "success",
        "message": "Member retrieved successfully",
    "data": {
        "id": 1,
        "user_id": 101,
        "employee_id": "EMP001",
        "name": "John Doe",
        "email": "john@example.com",
        "image": "profile.jpg",
        "image_url": "https://example.com/storage/avatar/profile.jpg",
        "address": "123 Main St",
        "hourly_rate": 50.00,
        "slack_username": "johndoe",
        "joining_date": "2023-01-01",
        "last_date": null,
        "date_of_birth": "1990-01-01",
        "about_me": "Passionate software developer",
        "employment_type": "full-time",
        "marital_status": "single",
        "contract_end_date": null,
        "probation_end_date": "2023-04-01",
        "notice_period_start_date": null,
        "notice_period_end_date": null,
        "status": "active",
        "designation": {
            "id": 5,
            "name": "Software Engineer"
        },
        "department": {
            "id": 1,
            "name": "Engineering"
        },
        "reporting_to": {
            "id": 102,
            "name": "Jane Smith",
            "email": "jane@example.com"
        },
        "added_by": {
            "id": 1,
            "name": "Admin User"
        },
        "last_updated_by": {
            "id": 1,
            "name": "Admin User"
        },
        "created_at": "2023-01-01T00:00:00.000000Z",
        "updated_at": "2023-01-15T00:00:00.000000Z"
    }
}
```

### Get Members by Department

**Endpoint:** `GET /members/department/{departmentId}`

**Description:** Retrieves all members belonging to a specific department. Access is restricted based on user permissions.

**Authentication:** Required

**Parameters:**
- `departmentId` (integer, required): The ID of the department

**Response:**
```json
{
    "status": "success",
    "message": "Department members retrieved successfully",
    "data": [
        {
            "id": 1,
            "user_id": 101,
            "employee_id": "EMP001",
            "name": "John Doe",
            "email": "john@example.com",
            "image": "profile.jpg",
            "image_url": "https://example.com/storage/avatar/profile.jpg",
            "designation": {
                "id": 5,
                "name": "Software Engineer"
            },
            "department": {
                "id": 1,
                "name": "Engineering"
            },
            "joining_date": "2023-01-01",
            "status": "active"
        }
    ]
}
```

### Get Departments for Member Filtering

**Endpoint:** `GET /members/departments`

**Description:** Retrieves all departments available for member filtering. Access is limited based on user permissions.

**Authentication:** Required

**Parameters:**
- None

**Response:**
```json
{
    "status": "success",
    "message": "Departments retrieved successfully",
    "data": [
        {
            "id": 1,
            "name": "Engineering",
            "members_count": 15
        },
        {
            "id": 2,
            "name": "Marketing",
            "members_count": 8
        }
    ]
}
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
    "message": "You do not have permission to view this resource"
}
```

### 404 Not Found
```json
{
    "status": "error",
    "message": "Resource not found"
}
```

### 500 Internal Server Error
```json
{
    "status": "error",
    "message": "Failed to retrieve resource: [error details]"
}
```

## Rate Limiting

All endpoints are subject to rate limiting as defined by the `api.rate_limit` middleware. Exceeding the rate limit will result in a 429 Too Many Requests response.

## Permissions

The API respects the following user permissions:
- `view_department`: Controls access to department data ('all', 'own', 'none')
- `view_employee`: Controls access to employee/member data ('all', 'own', 'none')

## Data Relationships

### Department Relationships
- `teamMembers`: Relationship to EmployeeDetails model
- `childs`: Relationship to Team model (sub-departments)
- `addedBy`: Relationship to User model
- `lastUpdatedBy`: Relationship to User model

### Member Relationships
- `user`: Relationship to User model
- `designation`: Relationship to Designation model
- `department`: Relationship to Team model
- `reportingTo`: Relationship to User model
- `company`: Relationship to Company model
- `addedBy`: Relationship to User model
- `lastUpdatedBy`: Relationship to User model
