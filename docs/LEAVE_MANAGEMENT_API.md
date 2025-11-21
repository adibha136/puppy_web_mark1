# Leave Management API Documentation

## Overview

This API provides comprehensive leave management functionality including creating leave requests, viewing leave history, approving/rejecting requests, and checking leave balances. All endpoints require authentication and implement proper permission controls for employees, managers, and admins.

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

### 0. Get Leave Types (Dropdown Data)

**Endpoint:** `GET /api/leaves/types`

**Description:** Retrieve a list of all available leave types. Useful for populating dropdown menus in forms.

**Authentication:** Required (Bearer token)

**Query Parameters:** None

**Response:**
```json
{
  "status": "success",
  "message": "Leave types retrieved successfully",
  "data": [
    {
      "id": 1,
      "type_name": "Casual",
      "no_of_leaves": 5,
      "color": "#16813D",
      "paid": 1,
      "monthly_limit": 0
    },
    {
      "id": 2,
      "type_name": "Sick",
      "no_of_leaves": 5,
      "color": "#DB1313",
      "paid": 1,
      "monthly_limit": 0
    },
    {
      "id": 3,
      "type_name": "Earned",
      "no_of_leaves": 5,
      "color": "#B078C6",
      "paid": 1,
      "monthly_limit": 0
    }
  ]
}
```

### 0a. Get Leave Balance

**Endpoint:** `GET /api/leaves/balance`

**Description:** Retrieve the leave balance for the authenticated user or a specific user (admin only).

**Authentication:** Required (Bearer token)

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `user_id` | integer | No | User ID to check balance (admin only) |
| `year` | integer | No | Year to check balance (default: current year) |

**Response:**
```json
{
  "status": "success",
  "message": "Leave balance retrieved successfully",
  "data": {
    "user_id": 2,
    "year": 2025,
    "taken": 3,
    "quota": 20,
    "balance": 17
  }
}
```

### 1. List Leaves

**Endpoint:** `GET /api/leaves`

**Description:** Retrieve a paginated list of leaves. Employees see only their own leaves. Managers/Admins can see all or filter by user.

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `page` | integer | No | Page number (default: 1) |
| `per_page` | integer | No | Items per page (default: 15) |
| `status` | string | No | Filter by status (pending, approved, rejected) |
| `leave_type_id` | integer | No | Filter by leave type ID |
| `start_date` | date | No | Filter by leave date (>=) |
| `end_date` | date | No | Filter by leave date (<=) |
| `user_id` | integer | No | Filter by user ID (admins only) |
| `search` | string | No | Search in reason or user name |

**Response:**
```json
{
  "status": "success",
  "message": "Leaves retrieved successfully",
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "leave_type_id": 1,
      "duration": "full day",
      "leave_date": "2025-01-20",
      "reason": "Personal vacation",
      "status": "approved",
      "paid": true,
      "half_day_type": null,
      "count": 1,
      "approved_at": "2025-01-15T10:00:00Z",
      "created_at": "2025-01-15T09:00:00Z",
      "updated_at": "2025-01-15T10:00:00Z",
      "user": {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com"
      },
      "type": {
        "id": 1,
        "type_name": "Annual Leave",
        "days": 20
      },
      "files": [],
      "approvedBy": {
        "id": 1,
        "name": "Admin User"
      }
    }
  ],
  "pagination": {
    "total": 10,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  }
}
```

### 2. Create Leave Request

**Endpoint:** `POST /api/leaves`

**Description:** Submit a new leave request. Automatically sets status to 'pending' and user_id to authenticated user.

**Request Body:**
```json
{
  "leave_type_id": 1,
  "duration": "full day",
  "leave_date": "2025-01-20",
  "reason": "Personal vacation",
  "half_day_type": "first_half",
  "count": 1,
  "paid": true
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave request submitted successfully",
  "data": {
    "id": 1,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Personal vacation",
    "status": "pending",
    "paid": true,
    "created_at": "2025-01-15T09:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe"
    },
    "type": {
      "id": 1,
      "type_name": "Annual Leave"
    }
  }
}
```

### 2a. Create Leave Request (Simplified)

**Endpoint:** `POST /api/leaves/create`

**Description:** Submit a new leave request using a simplified endpoint. Automatically sets status to 'pending' and user_id to authenticated user. This is an alternative endpoint with the same functionality as POST /api/leaves.

**Request Body:**
```json
{
  "leave_type_id": 1,
  "duration": "full day",
  "leave_date": "2025-01-20",
  "reason": "Personal vacation",
  "half_day_type": null,
  "count": 1,
  "paid": true
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave request submitted successfully",
  "data": {
    "id": 1,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Personal vacation",
    "status": "pending",
    "half_day_type": null,
    "count": 1,
    "paid": true,
    "created_at": "2025-01-15T09:00:00Z",
    "updated_at": "2025-01-15T09:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 1,
      "type_name": "Annual Leave",
      "days": 20
    },
    "files": []
  }
}
```

**Multipart Request Example (with files):**
```
POST /api/leaves/create
Content-Type: multipart/form-data

leave_type_id: 1
duration: full day
leave_date: 2025-01-20
reason: Sick leave - doctor's note attached
half_day_type: null
count: 1
paid: true
files: [doctor_note.pdf, medical_report.pdf]
```

### 2b. Upload Files to Existing Leave

**Endpoint:** `POST /api/leaves/{id}/files`

**Description:** Upload one or multiple files to an existing leave request. Only the leave requester or admins with manage_leaves permission can upload files.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Request Body (Multipart Form Data):**
```
POST /api/leaves/1/files
Content-Type: multipart/form-data

files: [doctor_note.pdf, supporting_document.pdf]
```

**Response:**
```json
{
  "status": "success",
  "message": "2 file(s) uploaded successfully",
  "data": [
    {
      "id": 1,
      "file_name": "doctor_note.pdf",
      "file_size": 102400,
      "file_url": "/storage/leave-files/1/abc123def456_doctor_note.pdf",
      "created_at": "2025-01-15T09:05:00Z"
    },
    {
      "id": 2,
      "file_name": "supporting_document.pdf",
      "file_size": 51200,
      "file_url": "/storage/leave-files/1/xyz789uvw012_supporting_document.pdf",
      "created_at": "2025-01-15T09:05:00Z"
    }
  ]
}
```

### 2c. Delete File from Leave

**Endpoint:** `DELETE /api/leaves/{leaveId}/files/{fileId}`

**Description:** Delete a specific file from a leave request. Only the leave requester or admins with manage_leaves permission can delete files.

**URL Parameters:**
- `leaveId` (integer, required): Leave ID
- `fileId` (integer, required): File ID

**Response:**
```json
{
  "status": "success",
  "message": "File deleted successfully"
}
```

### 3. View Leave Details

**Endpoint:** `GET /api/leaves/{id}`

**Description:** Retrieve detailed information about a specific leave request.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Response:**
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": {
    "id": 1,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Personal vacation",
    "status": "approved",
    "reject_reason": null,
    "approve_reason": "Approved for vacation",
    "paid": true,
    "half_day_type": null,
    "count": 1,
    "approved_at": "2025-01-15T10:00:00Z",
    "created_at": "2025-01-15T09:00:00Z",
    "updated_at": "2025-01-15T10:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 1,
      "type_name": "Annual Leave",
      "days": 20
    },
    "files": [
      {
        "id": 1,
        "file_name": "doctor_note.pdf",
        "file_size": 102400,
        "created_at": "2025-01-15T09:05:00Z"
      }
    ],
    "approvedBy": {
      "id": 1,
      "name": "Admin User"
    }
  }
}
```

### 4. Update Leave Request

**Endpoint:** `PUT /api/leaves/{id}` or `PATCH /api/leaves/{id}`

**Description:** Update leave request details. Employees can only update their own pending requests. Admins can update any.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Request Body:**
```json
{
  "leave_date": "2025-01-21",
  "reason": "Updated: Family emergency"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave updated successfully",
  "data": {
    "id": 1,
    "leave_date": "2025-01-21",
    "reason": "Updated: Family emergency",
    "status": "pending"
  }
}
```

### 5. Delete Leave Request

**Endpoint:** `DELETE /api/leaves/{id}`

**Description:** Delete a leave request. Only pending requests can be deleted. Employees can delete their own; admins can delete any.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Response:**
```json
{
  "status": "success",
  "message": "Leave deleted successfully"
}
```

### 6. Approve Leave Request

**Endpoint:** `POST /api/leaves/{id}/approve`

**Description:** Approve a pending leave request. Requires 'manage_leaves' permission.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Request Body:**
```json
{
  "approve_reason": "Approved for annual vacation"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave approved successfully",
  "data": {
    "id": 1,
    "status": "approved",
    "approved_at": "2025-01-15T10:00:00Z",
    "approve_reason": "Approved for annual vacation"
  }
}
```

### 7. Reject Leave Request

**Endpoint:** `POST /api/leaves/{id}/reject`

**Description:** Reject a pending leave request. Requires 'manage_leaves' permission.

**URL Parameters:**
- `id` (integer, required): Leave ID

**Request Body:**
```json
{
  "reject_reason": "Insufficient remaining leave balance"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave rejected successfully",
  "data": {
    "id": 1,
    "status": "rejected",
    "reject_reason": "Insufficient remaining leave balance"
  }
}
```

### 8. Get Leave Types

**Endpoint:** `GET /api/leaves/types`

**Description:** Retrieve all available leave types for the company.

**Response:**
```json
{
  "status": "success",
  "message": "Leave types retrieved successfully",
  "data": [
    {
      "id": 1,
      "type_name": "Annual Leave",
      "days": 20
    },
    {
      "id": 2,
      "type_name": "Sick Leave",
      "days": 10
    }
  ]
}
```

### 9. Get Leave Balance

**Endpoint:** `GET /api/leaves/balance`

**Description:** Retrieve leave balance for the authenticated user or specified user (admins only).

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `user_id` | integer | No | User ID (admins only) |
| `year` | integer | No | Year for balance calculation (default: current year) |

**Response:**
```json
{
  "status": "success",
  "message": "Leave balance retrieved successfully",
  "data": {
    "user_id": 2,
    "year": 2025,
    "taken": 5.5,
    "quota": 20,
    "balance": 14.5
  }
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

### Create Leave Request

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| `leave_type_id` | integer | Yes | Exists in leave_types |
| `duration` | string | Yes | In: full day, half day |
| `leave_date` | date | Yes | After or equal to today |
| `reason` | string | Yes | Max 1000 characters |
| `half_day_type` | string | If half day | In: first_half, second_half |
| `count` | integer | No | Min 0 |
| `paid` | boolean | No | Boolean |

### Update Leave Request

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| `leave_type_id` | integer | No | Exists in leave_types |
| `duration` | string | No | In: full day, half day |
| `leave_date` | date | No | Valid date |
| `reason` | string | No | Max 1000 characters |
| `status` | string | No | In: pending, approved, rejected |

### Approve/Reject

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| `approve_reason` | string | Yes (approve) | String |
| `reject_reason` | string | Yes (reject) | String |

## Permissions

The API implements role-based access control with the following permissions:

- **manage_leaves**: Allows approving/rejecting leaves and viewing all leaves
- **view_leaves**: Controls visibility (own, department, all)
- **create_leaves**: Allows submitting leave requests
- **edit_leaves**: Allows editing own pending requests
- **delete_leaves**: Allows deleting own pending requests

Employees typically have create_leaves, edit_leaves, delete_leaves for their own records. Managers/Admins have manage_leaves.

## Best Practices

1. **Use appropriate HTTP methods**: GET for retrieval, POST for creation/approval, PUT/PATCH for updates, DELETE for deletion
2. **Handle errors gracefully**: Check status codes and error messages
3. **Implement pagination**: Use `page` and `per_page` for lists
4. **Validate leave balance**: Check balance before submitting requests
5. **Include reasons**: Always provide clear reasons for requests and approvals/rejections
6. **Use filters**: Apply status and date filters to reduce data transfer
7. **Secure file uploads**: Attach supporting documents when necessary

## Example Usage

### Create a leave request using curl:
```bash
curl -X POST "http://your-app.com/api/leaves" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Family vacation"
  }'
```

### Get leave balance:
```bash
curl -X GET "http://your-app.com/api/leaves/balance?year=2025" \
  -H "Authorization: Bearer {token}"
```

### Approve a leave:
```bash
curl -X POST "http://your-app.com/api/leaves/1/approve" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "approve_reason": "Approved for annual leave"
  }'
