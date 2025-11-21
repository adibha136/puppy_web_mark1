# Timer Management API Documentation

## Overview

The Timer Management API provides endpoints for tracking time spent on tasks. Users can start, stop, and resume timers, as well as retrieve time tracking data and timesheets.

## Base URL

```
https://your-domain.com/api
```

## Authentication

All timer API endpoints require authentication using a Bearer token.

**Required Headers:**
```
Authorization: Bearer {your_api_token}
Content-Type: application/json
Accept: application/json
```

## Timer Endpoints

### 1. Start Timer

Start a timer for the specified task.

**Endpoint:** `POST /tasks/{task_id}/timer/start`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Request Body:**
```json
{
  "memo": "Description for the timer session"
}
```

**Example Request:**
```bash
curl -X POST "https://your-domain.com/api/tasks/123/timer/start" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Working on feature implementation"}'
```

**Success Response (200):**
```json
{
  "data": {
    "id": 456,
    "task_id": 123,
    "start_time": "2024-01-15T10:30:00.000000Z",
    "memo": "Working on feature implementation"
  },
  "message": "Timer started successfully."
}
```

**Error Responses:**
- **400 (Bad Request):** You already have an active timer running.
- **403 (Forbidden):** You do not have permission to start timer for this task.

---

### 2. Pause Timer

Pause the active timer for the specified task (creates a break period).

**Endpoint:** `POST /tasks/{task_id}/timer/pause`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Request Body:**
```json
{
  "memo": "Description for the break period"
}
```

**Example Request:**
```bash
curl -X POST "https://your-domain.com/api/tasks/123/timer/pause" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Taking lunch break"}'
```

**Success Response (200):**
```json
{
  "data": {
    "id": 456,
    "task_id": 123,
    "start_time": "2024-01-15T10:30:00.000000Z",
    "break_id": 789,
    "break_start_time": "2024-01-15T12:30:00.000000Z",
    "memo": "Working on feature implementation",
    "status": "paused"
  },
  "message": "Timer paused successfully."
}
```

**Error Responses:**
- **403 (Forbidden):** You do not have permission to pause timer for this task.
- **404 (Not Found):** No active timer found for this task.
- **400 (Bad Request):** Timer is already paused.

---

### 3. Stop Timer

Stop the active timer for the specified task.

**Endpoint:** `POST /tasks/{task_id}/timer/stop`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Request Body:**
```json
{
  "memo": "Updated description for the timer session"
}
```

**Example Request:**
```bash
curl -X POST "https://your-domain.com/api/tasks/123/timer/stop" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Completed feature implementation"}'
```

**Success Response (200):**
```json
{
  "data": {
    "id": 456,
    "task_id": 123,
    "start_time": "2024-01-15T10:30:00.000000Z",
    "end_time": "2024-01-15T12:30:00.000000Z",
    "total_minutes": 120,
    "formatted_time": "02:00",
    "memo": "Completed feature implementation"
  },
  "message": "Timer stopped successfully."
}
```

**Error Responses:**
- **404 (Not Found):** No active timer found for this task.

---

### 4. Resume Timer

Resume the paused timer for the specified task (from break state).

**Endpoint:** `POST /tasks/{task_id}/timer/resume`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Example Request:**
```bash
curl -X POST "https://your-domain.com/api/tasks/123/timer/resume" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json"
```

**Success Response (200):**
```json
{
  "data": {
    "id": 457,
    "task_id": 123,
    "start_time": "2024-01-15T10:30:00.000000Z",
    "break_id": 789,
    "break_start_time": "2024-01-15T11:45:00.000000Z",
    "break_end_time": "2024-01-15T12:00:000000Z",
    "break_duration_minutes": 15,
    "break_duration_formatted": "00:15",
    "memo": "Working on feature implementation",
    "status": "resumed"
  },
  "message": "Timer resumed successfully after break."
}
```

**Error Responses:**
- **403 (Forbidden):** You do not have permission to resume timer for this task.
- **404 (Not Found):** No active timer break found to resume.

---

### 5. Get Current Timer State

Get the current timer state for the specified task, including elapsed time and status.

**Endpoint:** `GET /tasks/{task_id}/timer/state`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Example Request:**
```bash
curl -X GET "https://your-domain.com/api/tasks/123/timer/state" \
  -H "Authorization: Bearer your_token" \
  -H "Accept: application/json"
```

**Success Response (200) - Active Timer:**
```json
{
  "data": {
    "id": 458,
    "task_id": 123,
    "start_time": "2024-01-15T10:30:00.000000Z",
    "current_time": "2024-01-15T11:45:23.000000Z",
    "elapsed_minutes": 75,
    "formatted_time": "01:15",
    "memo": "Working on feature implementation",
    "status": "active",
    "is_paused": false,
    "break_info": null
  },
  "message": "Timer state retrieved successfully."
}
```

**Success Response (200) - No Active Timer:**
```json
{
  "data": null,
  "message": "No active timer found for this task."
}
```

**Error Responses:**
- **403 (Forbidden):** You do not have permission to view timer state for this task.
- **404 (Not Found):** Task not found.

---

## Time Tracking Endpoints

### 6. Get Timesheet

Retrieve time tracking data for the specified task.

**Endpoint:** `GET /tasks/{task_id}/timesheet`

**Parameters:**
- `task_id` (integer, required): ID of the task

**Example Request:**
```bash
curl -X GET "https://your-domain.com/api/tasks/123/timesheet" \
  -H "Authorization: Bearer your_token" \
  -H "Accept: application/json"
```

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 501,
      "start_time": "2024-01-15T10:30:00.000000Z",
      "end_time": "2024-01-15T12:30:00.000000Z",
      "total_minutes": 120,
      "formatted_time": "02:00",
      "memo": "Working on feature implementation",
      "hourly_rate": 50.00,
      "earnings": 100.00,
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      }
    },
    {
      "id": 500,
      "start_time": "2024-01-14T14:00:00.000000Z",
      "end_time": "2024-01-14T16:30:00.000000Z",
      "total_minutes": 150,
      "formatted_time": "02:30",
      "memo": "Initial research and planning",
      "hourly_rate": 50.00,
      "earnings": 125.00,
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      }
    }
  ],
  "summary": {
    "total_entries": 2,
    "total_minutes": 270,
    "total_formatted_time": "04:30",
    "total_earnings": 225.00
  },
  "message": "Task timesheet retrieved successfully."
}
```

## Common Error Responses

| Status Code | Description | Response Example |
|-------------|-------------|------------------|
| **401** | Unauthorized - Invalid or missing API token | `{"message": "Unauthenticated.", "error": {"message": "Unauthenticated.", "code": 401}}` |
| **403** | Forbidden - User doesn't have permission | `{"message": "You do not have permission to access this resource.", "error": {"message": "You do not have permission to access this resource.", "code": 403}}` |
| **404** | Not Found - Task not found | `{"message": "Task not found.", "error": {"message": "Task not found.", "code": 404}}` |
| **422** | Validation Error - Invalid input data | `{"message": "The given data was invalid.", "errors": {"field_name": ["The field_name field is required."]}}` |
| **429** | Too Many Requests - Rate limit exceeded | `{"message": "Too Many Attempts.", "error": {"message": "Too Many Attempts.", "code": 429}}` |
| **500** | Internal Server Error | `{"message": "An error occurred while processing your request.", "error": {"message": "An error occurred while processing your request.", "code": 500}}` |

## Usage Scenarios

### 1. Basic Timer Workflow

```bash
# 1. Start a timer for task 123
curl -X POST "https://your-domain.com/api/tasks/123/timer/start" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Implementing user authentication"}'

# 2. Stop the timer after work is completed
curl -X POST "https://your-domain.com/api/tasks/123/timer/stop" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Completed user authentication feature"}'

# 3. Get the timesheet to see logged time
curl -X GET "https://your-domain.com/api/tasks/123/timesheet" \
  -H "Authorization: Bearer your_token" \
  -H "Accept: application/json"
```

### 2. Timer with Break

```bash
# 1. Start timer
curl -X POST "https://your-domain.com/api/tasks/123/timer/start" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Developing dashboard"}'

# 2. Take a break (timer automatically pauses)
# 3. Resume work after break
curl -X POST "https://your-domain.com/api/tasks/123/timer/resume" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json"

# 4. Stop timer when done
curl -X POST "https://your-domain.com/api/tasks/123/timer/stop" \
  -H "Authorization: Bearer your_token" \
  -H "Content-Type: application/json" \
  -d '{"memo": "Completed dashboard development"}'
```

### 3. Check Timer Status

```bash
# Check current timer state to see elapsed time
curl -X GET "https://your-domain.com/api/tasks/123/timer/state" \
  -H "Authorization: Bearer your_token" \
  -H "Accept: application/json"

# Response will show:
# - Current elapsed time (01:15)
# - Timer status (active/paused/stopped)
# - Start time and current time
# - Memo/description

# Use this to:
# - Display live timer in UI
# - Check if timer is already running
# - Get elapsed time for display
# - Verify timer status before starting/stopping
```

## Data Models

### ProjectTimeLog
Stores time tracking data for tasks.

**Fields:**
- `id` - Primary key
- `project_id` - Project ID
- `task_id` - Task ID
- `user_id` - User who logged the time
- `start_time` - When the timer started
- `end_time` - When the timer stopped
- `memo` - Description of the work done
- `hourly_rate` - Rate per hour (for billing)

### Timer Status Flow
1. **No Timer** → **Start Timer** → **Active Timer**
2. **Active Timer** → **Stop Timer** → **No Timer**
3. **Active Timer** → **Automatic Break** → **Paused Timer**
4. **Paused Timer** → **Resume Timer** → **Active Timer**

## Rate Limiting

The API implements rate limiting to prevent abuse. If you make too many requests in a short period, you'll receive a 429 status code with the message "Too Many Attempts."

## Best Practices

1. **Always check for active timers** before starting a new one to avoid conflicts
2. **Use descriptive memos** to track what work was done during each time session
3. **Stop timers promptly** when work is completed to ensure accurate time tracking
4. **Handle errors gracefully** in your application code
5. **Use the timesheet endpoint** to get comprehensive time tracking data

## Postman Collection

A Postman collection is available for testing these endpoints. You can import the collection from the main API documentation file.

## Support

If you encounter any issues with the Timer Management API, please contact the development team or check the main API documentation for additional information.
