# API Documentation

This document outlines the API endpoints for the Laravel CRM project.

## Authentication

### Login
**Endpoint:** `POST /api/auth/login`
**Description:** Authenticates a user with username (or email) and password.
**Request Body:**
```json
{
  "username": "user@example.com",
  "password": "password123",
  "fcm_token": "fcm-device-token",
  "device_type": "android"
}
```
**Notes:**
- `fcm_token` is required whenever `device_type` is `mobile`, `ios`, or `android`; it remains optional for `web` logins.
- `device_type` defaults to `web` when omitted and accepts `web`, `mobile`, `ios`, or `android`.

**Response:**
```json
{
    "success": true,
    "data": {
        "access_token": "1|...token...",
        "token_type": "Bearer",
        "expires_in": 3600,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "user@example.com",
            "roles": ["admin"],
            "permissions": ["view_projects", "create_tasks"],
            "company_id": 1
        }
    }
}
```

### Microsoft Login
**Endpoint:** `POST /api/auth/microsoft-login`
**Description:** Authenticates a user using a Microsoft Access Token.
**Request Body:**
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbG...",
  "fcm_token": "fcm-device-token",
  "device_type": "ios"
}
```
**Notes:**
- `fcm_token` is required whenever `device_type` is `mobile`, `ios`, or `android`; optional for `web` clients.
- `device_type` accepts `web`, `mobile`, `ios`, or `android`.

**Response:**
Same as Login response.

### Device Tokens

#### Register Device Token
**Endpoint:** `POST /api/device-tokens`
**Headers:** `Authorization: Bearer <token>`
**Request Body:**
```json
{
  "fcm_token": "fcm-device-token",
  "device_type": "android"
}
```
**Response:**
```json
{
  "message": "Device token registered successfully"
}
```

#### Remove Device Token
**Endpoint:** `DELETE /api/device-tokens`
**Headers:** `Authorization: Bearer <token>`
**Request Body:**
```json
{
  "fcm_token": "fcm-device-token"
}
```
**Response:**
```json
{
  "message": "Device token removed successfully"
}
```

#### List Device Tokens
**Endpoint:** `GET /api/device-tokens`
**Headers:** `Authorization: Bearer <token>`
**Response:**
```json
[
  {
    "id": 1,
    "device_type": "android",
    "created_at": "2025-11-27T06:00:00Z",
    "updated_at": "2025-11-27T06:00:00Z"
  }
]
```

**Notes:**
- Device tokens are also stored automatically when `fcm_token` is provided during login, Microsoft login, or two-factor verification.
- Mobile apps must call `POST /api/device-tokens` whenever Firebase issues a new token (initial retrieval or refresh) to keep the server in sync.
- Use these endpoints to manage additional devices or clean up stale tokens.

### Mobile Microsoft OAuth Login

#### Get Authorization URL
**Endpoint:** `GET /api/auth/microsoft/mobile/url`
**Description:** Generates Microsoft OAuth authorization URL for mobile applications.
**Response:**
```json
{
  "success": true,
  "data": {
    "auth_url": "https://login.microsoftonline.com/...",
    "scopes": ["User.Read", "User.Read.All"]
  }
}
```

#### Handle OAuth Callback
**Endpoint:** `POST /api/auth/microsoft/mobile/callback`
**Description:** Processes the authorization code from Microsoft OAuth callback.
**Request Body:**
```json
{
  "code": "authorization_code_from_microsoft",
  "state": "optional_state_parameter"
}
```
**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "api_token_for_mobile_app",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "User Name",
      "email": "user@example.com",
      "company_id": 1
    }
  }
}
```

#### Exchange Authorization Code
**Endpoint:** `POST /api/auth/microsoft/mobile/exchange`
**Description:** Exchanges authorization code for API tokens (alternative method).
**Request Body:**
```json
{
  "code": "authorization_code_from_microsoft",
  "redirect_uri": "your_mobile_app_redirect_uri"
}
```
**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "api_token_for_mobile_app",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "User Name",
      "email": "user@example.com",
      "company_id": 1
    }
  }
}
```

---

## Dashboard

### Get Dashboard Data
**Endpoint:** `GET /api/dashboard`
**Description:** Retrieves dashboard statistics based on the authenticated user's role (Admin, Client, or Employee).
**Headers:** `Authorization: Bearer <token>`
**Response:**
```json
{
    "status": "success",
    "message": "Dashboard data retrieved successfully",
    "data": {
        "role": "admin",
        "counts": {
            "projects": 10,
            "clients": 5,
            "employees": 20,
            "pending_tasks": 15,
            "today_attendance": 18
        },
        "recent_projects": [
            {
                "id": 1,
                "name": "Website Redesign",
                "status": "in progress",
                "completion": 45
            }
        ]
    }
}
```

---

## Clients

### List Clients
**Endpoint:** `GET /api/clients`
**Description:** Retrieves a list of clients.
**Headers:** `Authorization: Bearer <token>`
**Response:**
```json
{
    "status": "success",
    "data": [
        {
            "id": 1,
            "name": "Client Name",
            "email": "client@example.com",
            "client_details": {
                "company_name": "Company Inc."
            }
        }
    ]
}
```

### Create Client
**Endpoint:** `POST /api/clients`
**Description:** Creates a new client.
**Request Body:**
```json
{
    "name": "New Client",
    "email": "newclient@example.com",
    "password": "password123",
    "company_name": "New Co."
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Client created successfully",
    "data": { ...client_object... }
}
```

### Get Client Details
**Endpoint:** `GET /api/clients/{id}/details`
**Description:** Retrieves comprehensive details about a specific client, including contact information, company details, statistics, and recent activity.
**Headers:** `Authorization: Bearer <token>`
**URL Parameters:** `id` (Client user ID)
**Response:**
```json
{
    "status": "success",
    "message": "Client details retrieved successfully",
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "mobile": "+1234567890",
        "company": {
            "id": 1,
            "name": "Company Name"
        },
        "client_details": {
            "company_name": "Client Company",
            "address": "123 Business St",
            "website": "https://example.com"
        },
        "statistics": {
            "total_projects": 5,
            "active_projects": 3,
            "total_invoices": 12,
            "total_tasks": 25
        }
    }
}
```

---

## Projects

### List Projects
**Endpoint:** `GET /api/projects`
**Description:** Retrieves a list of projects. Supports filtering by status, category, etc.
**Headers:** `Authorization: Bearer <token>`
**Query Parameters:** `status`, `category_id`, `search`, `page`
**Response:**
```json
{
    "status": "success",
    "message": "Projects retrieved successfully",
    "data": [ ...list_of_projects... ],
    "pagination": { ... }
}
```

### Create Project
**Endpoint:** `POST /api/projects`
**Description:** Creates a new project.
**Request Body:**
```json
{
    "project_name": "New Project",
    "start_date": "2023-01-01",
    "deadline": "2023-12-31",
    "client_id": 1,
    "category_id": 2
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Project created successfully",
    "data": { ...project_object... }
}
```

---

## Tasks

### List Tasks
**Endpoint:** `GET /api/tasks`
**Description:** Retrieves a list of tasks. Supports filtering.
**Headers:** `Authorization: Bearer <token>`
**Query Parameters:** `project_id`, `status`, `assigned_to`, `search`
**Response:**
```json
{
    "status": "success",
    "message": "Tasks retrieved successfully",
    "data": [ ...list_of_tasks... ],
    "pagination": { ... }
}
```

### Create Task
**Endpoint:** `POST /api/tasks`
**Description:** Creates a new task.
**Request Body:**
```json
{
    "heading": "Fix Login Bug",
    "description": "Login page throws 500 error",
    "project_id": 1,
    "start_date": "2023-10-01",
    "due_date": "2023-10-05",
    "priority": "high",
    "users": [1, 2] // Array of user IDs to assign
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Task created successfully",
    "data": { ...task_object... }
}
```

---

## Attendance

### Clock In
**Endpoint:** `POST /api/attendance/clock-in`
**Description:** Clocks in the authenticated user.
**Headers:** `Authorization: Bearer <token>`
**Request Body:**
```json
{
    "working_from": "office", // or "home"
    "latitude": "12.3456",
    "longitude": "78.9012"
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Clock in successful",
    "data": {
        "id": 101,
        "clock_in_time": "2023-10-01 09:00:00",
        "working_from": "office"
    }
}
```

### Clock Out
**Endpoint:** `POST /api/attendance/clock-out`
**Description:** Clocks out the authenticated user.
**Response:**
```json
{
    "status": "success",
    "message": "Clock out successful",
    "data": {
        "id": 101,
        "clock_out_time": "2023-10-01 18:00:00",
        "duration_hours": 9
    }
}
```

---

## Leaves

### List Leaves
**Endpoint:** `GET /api/leaves`
**Description:** Retrieves a list of leaves.
**Headers:** `Authorization: Bearer <token>`
**Response:**
```json
{
    "status": "success",
    "data": [ ...list_of_leaves... ]
}
```

### Apply for Leave
**Endpoint:** `POST /api/leaves`
**Description:** Submits a new leave request.
**Request Body:**
```json
{
    "leave_type_id": 1,
    "duration": "single_day",
    "leave_date": "2023-11-01",
    "reason": "Personal work"
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Leave request submitted successfully",
    "data": { ...leave_object... }
}
```

---

## Project Geolocations

### List Project Geolocations
**Endpoint:** `GET /api/project-geolocations`
**Description:** Retrieves a list of project geolocations with pagination.
**Headers:** `Authorization: Bearer <token>`
**Query Parameters:** `search`, `page`
**Response:**
```json
{
    "status": "success",
    "message": "Geolocations retrieved successfully",
    "data": [
        {
            "id": 1,
            "location_name": "Office Building A",
            "latitude": "12.3456",
            "longitude": "78.9012",
            "description": "Main office location",
            "projects_count": 5,
            "created_at": "2023-01-01T00:00:00.000000Z"
        }
    ],
    "total": 10,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1,
    "from": 1,
    "to": 10
}
```

### Create Project Geolocation
**Endpoint:** `POST /api/project-geolocations`
**Description:** Creates a new project geolocation.
**Request Body:**
```json
{
    "location_name": "New Office Location",
    "latitude": "12.3456",
    "longitude": "78.9012",
    "description": "Branch office location"
}
```
**Response:**
```json
{
    "status": "success",
    "message": "Geolocation created successfully",
    "data": {
        "id": 1,
        "location_name": "New Office Location",
        "latitude": "12.3456",
        "longitude": "78.9012",
        "description": "Branch office location",
        "company_id": 1,
        "added_by": 1,
        "created_at": "2023-01-01T00:00:00.000000Z"
    }
}
```

### Get Project Geolocation
**Endpoint:** `GET /api/project-geolocations/{id}`
**Description:** Retrieves a specific project geolocation.
**Response:**
```json
{
    "status": "success",
    "message": "Geolocation retrieved successfully",
    "data": {
        "id": 1,
        "location_name": "Office Building A",
        "latitude": "12.3456",
        "longitude": "78.9012",
        "description": "Main office location",
        "projects": [...],
        "company": {...}
    }
}
```

### Update Project Geolocation
**Endpoint:** `PUT /api/project-geolocations/{id}`
**Description:** Updates a project geolocation.
**Request Body:**
```json
{
    "location_name": "Updated Office Location",
    "latitude": "12.3456",
    "longitude": "78.9012",
    "description": "Updated description"
}
```

### Delete Project Geolocation
**Endpoint:** `DELETE /api/project-geolocations/{id}`
**Description:** Deletes a project geolocation (only if no projects are assigned).

### Get Geolocations Dropdown
**Endpoint:** `GET /api/project-geolocations/dropdown`
**Description:** Gets geolocations for dropdown options.
**Response:**
```json
{
    "status": "success",
    "message": "Geolocations retrieved successfully",
    "data": [
        {
            "id": 1,
            "location_name": "Office Building A",
            "latitude": "12.3456",
            "longitude": "78.9012"
        }
    ]
}
```

### Get Map Markers with Document Access
**Endpoint:** `GET /api/project-geolocations/map-markers`
**Description:** Gets geolocations with document access tracking for map visualization.
**Query Parameters:** `start_date`, `end_date`
**Response:**
```json
{
    "status": "success",
    "message": "Map markers retrieved successfully",
    "data": [
        {
            "id": 1,
            "location_name": "Office Building A",
            "latitude": "12.3456",
            "longitude": "78.9012",
            "description": "Main office location",
            "stats": {
                "total_projects": 3,
                "total_tasks": 15,
                "total_documents": 45,
                "documents_opened": 32,
                "document_access_percentage": 71.11,
                "total_time_spent_minutes": 480,
                "total_time_spent_formatted": "8h 0m",
                "last_activity": "15-11-2023 17:30"
            },
            "marker_type": "active",
            "projects": [
                {
                    "id": 1,
                    "name": "Website Redesign",
                    "status": "in_progress",
                    "assigned_tasks": 5,
                    "completed_tasks": 2,
                    "assigned_members": [
                        {
                            "id": 1,
                            "name": "John Doe",
                            "email": "john@example.com",
                            "image": "https://example.com/images/users/john.jpg"
                        },
                        {
                            "id": 2,
                            "name": "Jane Smith",
                            "email": "jane@example.com",
                            "image": "https://example.com/images/users/jane.jpg"
                        }
                    ]
                }
            ]
        }
    ],
    "total_markers": 5,
    "user_id": 1,
    "user_image": "https://example.com/images/users/profile.jpg"
}
```

---

## Project Assignment Details

### Get Project Assignment Details
**Endpoint:** `GET /api/projects/assignment/details`
**Description:** Gets detailed information about project assignments including who assigned projects and to whom.
**Query Parameters:** `status`, `client_id`, `category_id`, `page`
**Response:**
```json
{
    "status": "success",
    "message": "Project assignment details retrieved successfully",
    "data": [
        {
            "id": 1,
            "project_name": "Website Redesign",
            "status": "in_progress",
            "start_date": "2023-01-01",
            "deadline": "2023-12-31",
            "client": {
                "id": 1,
                "name": "ABC Corp"
            },
            "category": {
                "id": 1,
                "name": "Web Development"
            },
            "geolocation": {
                "id": 1,
                "location_name": "Office Building A",
                "latitude": "12.3456",
                "longitude": "78.9012"
            },
            "assigned_by": {
                "id": 1,
                "name": "Admin User",
                "assigned_at": "01-01-2023 09:00"
            },
            "assigned_members": [
                {
                    "id": 1,
                    "user": {
                        "id": 2,
                        "name": "John Doe",
                        "email": "john@example.com",
                        "designation": "Developer"
                    },
                    "assigned_by": {
                        "id": 1,
                        "name": "Admin User",
                        "email": "admin@example.com"
                    },
                    "assigned_at": "01-01-2023 09:00",
                    "hourly_rate": 50
                }
            ],
            "total_members": 3,
            "created_at": "01-01-2023 09:00",
            "updated_at": "15-11-2023 17:30"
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

---

## Task Timer Details

### Get Assigned Tasks Timer Details
**Endpoint:** `GET /api/tasks/assigned/timer-details`
**Description:** Gets timer details (start, pause, resume) for all tasks assigned to the current user.
**Response:**
```json
{
    "status": "success",
    "message": "Assigned tasks timer details retrieved successfully",
    "data": [
        {
            "task_id": 1,
            "task_name": "Implement login functionality",
            "project_name": "Website Redesign",
            "assigned_users": [
                {
                    "id": 1,
                    "name": "John Doe",
                    "email": "john@example.com"
                }
            ],
            "current_timer": {
                "timer_id": 123,
                "start_time": "15-11-2023 14:30",
                "is_active": true,
                "is_paused": false,
                "current_session_minutes": 45,
                "total_break_minutes": 5,
                "net_work_minutes": 40,
                "formatted_net_time": "40m",
                "last_break": null,
                "breaks_count": 1
            },
            "recent_timers": [
                {
                    "id": 122,
                    "start_time": "15-11-2023 09:00",
                    "end_time": "15-11-2023 12:30",
                    "net_minutes": 210,
                    "formatted_time": "3h 30m",
                    "breaks_count": 2,
                    "memo": "Completed login implementation"
                }
            ],
            "has_active_timer": true
        }
    ],
    "total_tasks": 5
}
```
