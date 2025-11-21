# Attendance API Documentation

This document provides a comprehensive guide to the Attendance API endpoints for clocking in and out.

## Table of Contents

1. [Overview](#overview)
2. [Authentication](#authentication)
3. [API Endpoints](#api-endpoints)
   - [Clock In](#clock-in)
   - [Clock Out](#clock-out)
   - [Today's Attendance](#todays-attendance)
   - [Attendance Activity Today](#attendance-activity-today)
   - [Attendance History](#attendance-history)
   - [Allowed Clock Days](#allowed-clock-days)
4. [Request/Response Examples](#requestresponse-examples)
5. [Error Codes](#error-codes)
6. [Rate Limiting](#rate-limiting)
7. [Best Practices](#best-practices)

## Overview

The Attendance API allows users to clock in and out of work, track their working hours, and view their attendance history. All endpoints require authentication via API tokens.

### Timezone Handling

The API automatically handles timezone conversions based on the user's company timezone settings:

- **Storage**: All timestamps are stored in UTC in the database
- **Display**: All API responses return timestamps in the user's company timezone
- **Queries**: Date-based filtering uses the user's timezone for accurate results

This ensures consistent time handling across different timezones and prevents issues like clock-out times appearing on the "next day".

## Authentication

All Attendance API endpoints require authentication using Laravel Sanctum tokens.

### How to Get an API Token

1. First, authenticate with the login endpoint:
   ```http
   POST /api/auth/login
   ```

2. Use the returned access token in subsequent requests:
   ```http
   Authorization: Bearer {access_token}
   ```

## API Endpoints

### Clock In

Clock in to start your workday.

**Endpoint:** `POST /api/attendance/clock-in`

**Headers:**
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "working_from": "office|remote|home",
    "latitude": 40.7128,
    "longitude": -74.0060,
    "location_id": 1
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `working_from` | string | Optional | Location: "office", "remote", or "home" |
| `latitude` | float | Optional | GPS latitude (for location tracking) |
| `longitude` | float | Optional | GPS longitude (for location tracking) |
| `location_id` | integer | Optional | ID of the company address for clock-in location |

**Success Response (201):**
```json
{
    "status": "success",
    "message": "Successfully clocked in",
    "data": {
        "id": 1,
        "clock_in_time": "2023-11-15 09:00:00",
        "working_from": "office",
        "late": "no",
        "shift": {
            "id": 1,
            "name": "Day Shift",
            "start_time": "09:00:00",
            "end_time": "17:00:00"
        }
    }
}
```

**Error Responses:**

**422 - Validation Error:**
```json
{
    "status": "error",
    "message": "The given data was invalid.",
    "errors": {
        "working_from": ["The working from field is required."],
        "latitude": ["The latitude must be between -90 and 90."]
    }
}
```

**422 - Clock In Not Allowed Before/After Working Hours:**
```json
{
    "status": "error",
    "message": "Clock in is not allowed before working hours"
}
```
OR
```json
{
    "status": "error",
    "message": "Clock in is not allowed after working hours"
}
```

**422 - Already Clocked In:**
```json
{
    "status": "error",
    "message": "You are already clocked in for today"
}
```

### Clock Out

Clock out to end your workday.

**Endpoint:** `POST /api/attendance/clock-out`

**Note:** The API automatically handles timezone conversions. Clock out times are stored in UTC but displayed in your company's timezone, ensuring accurate time tracking regardless of your location.

**Headers:**
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Request Body:**
```json
{}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|

**Success Response (200):**
```json
{
    "status": "success",
    "message": "Successfully clocked out",
    "data": {
        "id": 1,
        "clock_in_time": "2023-11-15 09:00:00",
        "clock_out_time": "2023-11-15 17:30:00",
        "duration_minutes": 510,
        "duration_hours": 8.5,
        "half_day": "no"
    }
}
```

**Error Responses:**

**422 - Validation Error:**
```json
{
    "status": "error",
    "message": "The given data was invalid.",
    "errors": {
        "break_duration": ["The break duration must be between 0 and 480."]
    }
}
```

**422 - Clock Out Not Allowed Before/After Office Hours:**
```json
{
    "status": "error",
    "message": "You cannot clock out before office start time."
}
```
OR
```json
{
    "status": "error",
    "message": "Clock out is not allowed after office hours."
}
```

**422 - No Active Clock In:**
```json
{
    "status": "error",
    "message": "No active clock in found for today"
}
```

### Today's Attendance

Get today's attendance record.

**Endpoint:** `GET /api/attendance/today`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "status": "success",
    "data": {
        "id": 1,
        "clock_in_time": "2023-11-15 09:00:00",
        "clock_out_time": "2023-11-15 17:30:00",
        "working_from": "office",
        "work_from_type": "office",
        "late": "no",
        "half_day": "no",
        "status": "completed",
        "duration_minutes": 510,
        "duration_hours": 8.5,
        "shift": {
            "id": 1,
            "name": "Day Shift",
            "start_time": "09:00:00",
            "end_time": "17:00:00"
        },
        "location": {
            "id": 1,
            "location": "Main Office"
        }
    }
}
```

**No Record Found (200):**
```json
{
    "status": "success",
    "message": "No attendance record found for today",
    "data": null
}
```

### Attendance Activity Today

Get all attendance activities for the authenticated user for today. This endpoint returns a complete activity log showing all clock-in/clock-out entries for the current day, including incomplete entries where the user hasn't clocked out yet.

**Endpoint:** `GET /api/attendance/activity-today`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "status": "success",
    "data": {
        "date": "2025-09-14",
        "currently_clocked_in": true,
        "first_clock_in_time": "2025-09-14 21:35:53",
        "last_clock_out_time": "2025-09-14 21:37:06",
        "total_activities": 2,
        "total_duration_minutes": 41,
        "total_duration_hours": 0.68,
        "total_duration_seconds": 2500,
        "total_duration_formatted": "41m 40s",
        "span_duration_minutes": 485,
        "span_duration_hours": 8.08,
        "session_duration_minutes": 131,
        "session_duration_hours": 2.18,
        "activities": [
            {
                "id": 1,
                "clock_in_time": "2025-09-14 21:35:53",
                "clock_out_time": "2025-09-14 21:37:06",
                "clock_out_status": "clocked_out",
                "working_from": "office",
                "work_from_type": "office",
                "late": true,
                "half_day": true,
                "status": "present",
                "duration_minutes": 73,
                "duration_hours": 1.22,
                "shift": {
                    "id": 2,
                    "name": "General Shift",
                    "short_code": "GS",
                    "color": "#99C7F1",
                    "start_time": "16:00:00",
                    "end_time": "11:00:00"
                },
                "location": {
                    "id": 1,
                    "location": "Main Office"
                }
            },
            {
                "id": 2,
                "clock_in_time": "2025-09-14 22:02:13",
                "clock_out_time": null,
                "clock_out_status": "did_not_clock_out",
                "working_from": "office",
                "work_from_type": "office",
                "late": true,
                "half_day": true,
                "status": "present",
                "duration_minutes": 58,
                "duration_hours": 0.97,
                "shift": {
                    "id": 2,
                    "name": "General Shift",
                    "short_code": "GS",
                    "color": "#99C7F1",
                    "start_time": "16:00:00",
                    "end_time": "11:00:00"
                },
                "location": {
                    "id": 1,
                    "location": "Main Office"
                }
            }
        ]
    }
}
```

**No Activities Found (200):**
```json
{
    "status": "success",
    "data": {
        "date": "2025-09-14",
        "currently_clocked_in": false,
        "first_clock_in_time": null,
        "last_clock_out_time": null,
        "total_activities": 0,
        "total_duration_minutes": 0,
        "total_duration_hours": 0,
        "session_duration_minutes": 0,
        "session_duration_hours": 0,
        "activities": []
    }
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `date` | string | Current date in Y-m-d format |
| `currently_clocked_in` | boolean | Whether user is currently clocked in |
| `first_clock_in_time` | string\|null | First clock-in time of the day |
| `last_clock_out_time` | string\|null | Last clock-out time of the day (null if still active) |
| `total_activities` | integer | Total number of clock-in/clock-out activities for today |
| `total_duration_minutes` | integer | **Total working time** - Sum of all session durations (matches admin panel calculation, no rounding) |
| `total_duration_hours` | float | Total working time in hours (matches admin panel calculation) |
| `total_duration_seconds` | integer | Total working time in seconds (for precision) |
| `total_duration_formatted` | string | Human-readable duration format like admin panel (e.g., "41m 40s") |
| `span_duration_minutes` | integer | **Total time span** - From first clock-in to last clock-out (or current time if active) |
| `span_duration_hours` | float | Total time span in hours (includes breaks between sessions) |
| `session_duration_minutes` | integer | Sum of completed individual session durations only (legacy field) |
| `session_duration_hours` | float | Sum of completed individual session durations in hours (legacy field) |
| `activities` | array | Array of all attendance activities for today |

**Activity Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Attendance record ID |
| `clock_in_time` | string | Clock-in timestamp in user's timezone |
| `clock_out_time` | string\|null | Clock-out timestamp or null if not clocked out |
| `clock_out_status` | string | Either "clocked_out" or "did_not_clock_out" |
| `working_from` | string | Work location: "office", "remote", or "home" |
| `work_from_type` | string | Work type: "office", "remote", or "home" |
| `late` | boolean | Whether the clock-in was late |
| `half_day` | boolean | Whether this is marked as half day |
| `status` | string | Attendance status: "present", "absent", or "leave" |
| `duration_minutes` | integer\|null | Duration in minutes (current duration if not clocked out) |
| `duration_hours` | float\|null | Duration in hours (current duration if not clocked out) |
| `shift` | object\|null | Shift information |
| `location` | object\|null | Location information |

**Features:**
- **Multiple Activities**: Shows all clock-in/clock-out entries for the day (supports multiple sessions)
- **Incomplete Sessions**: Properly handles cases where user hasn't clocked out with `"did_not_clock_out"` status
- **Real-time Duration**: For incomplete sessions, shows current duration since clock-in
- **Complete Details**: Includes shift information, location, late/half-day status
- **Summary Statistics**: Provides totals and current status overview

### Update Attendance Activity

Create or update attendance activity details for today.

**Endpoint:** `POST /api/attendance/update-activity`

**Headers:**
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "working_from": "office|remote|home",
    "work_from_type": "office|remote|home",
    "location_id": 1,
    "latitude": 40.7128,
    "longitude": -74.0060,
    "status": "present|absent|leave",
    "employee_shift_id": 1,
    "late": "yes|no",
    "half_day": "yes|no"
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `working_from` | string | Optional | Location: "office", "remote", or "home" |
| `work_from_type` | string | Optional | Work from type: "office", "remote", or "home" |
| `location_id` | integer | Optional | ID of the company address |
| `latitude` | float | Optional | GPS latitude for location tracking |
| `longitude` | float | Optional | GPS longitude for location tracking |
| `status` | string | Optional | Attendance status: "present", "absent", or "leave" |
| `employee_shift_id` | integer | Optional | ID of the employee shift |
| `late` | string | Optional | Late status: "yes" or "no" |
| `half_day` | string | Optional | Half day status: "yes" or "no" |

**Success Response (200):**
```json
{
    "status": "success",
    "message": "Attendance activity updated successfully",
    "data": {
        "id": 1,
        "clock_in_time": "2023-11-15 09:00:00",
        "clock_out_time": null,
        "working_from": "office",
        "work_from_type": "office",
        "late": "no",
        "half_day": "no",
        "status": "present",
        "latitude": 40.7128,
        "longitude": -74.0060,
        "location_id": 1,
        "employee_shift_id": 1
    }
}
```

**Error Responses:**

**404 - Not Found:**
```json
{
    "status": "error",
    "message": "No attendance record found for today"
}
```

**422 - Validation Error:**
```json
{
    "status": "error",
    "message": "The given data was invalid.",
    "errors": {
        "working_from": ["The working from field is required."],
        "latitude": ["The latitude must be between -90 and 90."]
    }
}
```

### Allowed Clock Days

Get information about allowed clock in/out days for the authenticated user.

**Endpoint:** `GET /api/attendance/allowed-days`

**Headers:**
````
Authorization: Bearer {access_token}
````

**Success Response (200):**
```json
{
    "status": "success",
    "data": {
        "current_month": {
            "year": 2023,
            "month": 11,
            "total_working_days": 22,
            "clocked_in_days": 15,
            "remaining_days": 7
        },
        "today_status": {
            "date": "2023-11-15",
            "clocked_in": false,
            "clocked_out": false,
            "can_clock_in": true,
            "can_clock_out": false
        },
        "per_day_clock_info": {
            "date": "2023-11-15",
            "max_clockins_per_day": 2,
            "today_clock_in_count": 1,
            "today_clock_out_count": 0,
            "remaining_clock_ins": 1,
            "can_clock_in_more": true,
            "active_clock_in": {
                "id": 1,
                "clock_in_time": "2023-11-15 09:00:00",
                "working_from": "office"
            },
            "clock_in_times": [
                {
                    "id": 1,
                    "clock_in_time": "09:00:00",
                    "clock_out_time": null,
                    "working_from": "office",
                    "status": "active"
                }
            ]
        },
        "upcoming_working_days": [
            {
                "date": "2023-11-16",
                "day_name": "Thursday",
                "is_weekend": false
            },
            {
                "date": "2023-11-17",
                "day_name": "Friday",
                "is_weekend": false
            },
            {
                "date": "2023-11-20",
                "day_name": "Monday",
                "is_weekend": false
            }
        ],
        "settings": {
            "office_start_time": "09:00:00",
            "office_end_time": "17:00:00",
            "restrict_clockin": "yes",
            "early_clock_in": "no",
            "max_clockins_per_day": 2
        }
    }
}
```

**Error Responses:**

**500 - Server Error:**
```json
{
    "status": "error",
    "message": "Attendance settings not configured"
}
```

### Shift Details

Get shift details configuration including start time, half day time, end time, late mark duration, maximum check-ins, and office open days.

**Endpoint:** `GET /api/attendance/shift-details`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "status": "success",
    "data": {
        "start_time": "16:00",
        "half_day": "23:00",
        "end_time": "11:00",
        "late_mark_after_minutes": 20,
        "maximum_check_in_allowed_in_a_day": 5,
        "office_open_days": [
            {
                "day_index": 1,
                "day_name": "Monday"
            },
            {
                "day_index": 2,
                "day_name": "Tuesday"
            },
            {
                "day_index": 3,
                "day_name": "Wednesday"
            },
            {
                "day_index": 4,
                "day_name": "Thursday"
            },
            {
                "day_index": 5,
                "day_name": "Friday"
            },
            {
                "day_index": 6,
                "day_name": "Saturday"
            },
            {
                "day_index": 0,
                "day_name": "Sunday"
            }
        ],
        "current_shift": {
            "id": 1,
            "name": "Day Shift",
            "short_code": "DS",
            "color": "#4CAF50",
            "office_start_time": "16:00",
            "office_end_time": "11:00",
            "auto_clock_out_time": "23:00",
            "halfday_mark_time": "23:00",
            "late_mark_duration": 20,
            "clockin_in_day": 5,
            "office_open_days": ["1","2","3","4","5","6","0"],
            "early_clock_in": "no"
        },
        "settings": {
            "restrict_clockin": "yes",
            "early_clock_in": "no",
            "auto_clock_in": "no",
            "allow_shift_change": "yes",
            "show_clock_in_button": "yes"
        },
        "timezone": "Asia/Calcutta"
    }
}
```

**Error Responses:**

**500 - Server Error:**
```json
{
    "status": "error",
    "message": "Attendance settings not configured"
}
```

### Attendance History

Get attendance history with optional date filtering and pagination.

**Endpoint:** `GET /api/attendance/history`

**Key Features:**
- **Total Daily Duration**: Calculates total duration from **first clock-in** to **last clock-out** for each day (handles multiple sessions per day)
- **Active Session Duration**: For users who are still clocked in, calculates duration from first clock-in to current time
- **Multiple Sessions Support**: Groups multiple clock-in/clock-out sessions by date and provides session details
- **Pagination Support**: Use the `limit` parameter to control the number of records returned
- **Flexible Date Range**: Defaults to the last 30 days if no dates are specified
- **Active Session Indicator**: The `is_active` field indicates whether a user is currently clocked in
- **Metadata**: Response includes metadata about total records, date range, and applied limits

**Headers:**
```
Authorization: Bearer {access_token}
```

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `start_date` | date | No | Start date (YYYY-MM-DD). Defaults to 30 days ago |
| `end_date` | date | No | End date (YYYY-MM-DD). Defaults to today |
| `limit` | integer | No | Number of records to return (1-1000). No default limit |

**Success Response (200):**
```json
{
    "status": "success",
    "data": [
        {
            "id": 1,
            "date": "2023-11-15",
            "first_clock_in_time": "2023-11-15 09:00:00",
            "last_clock_out_time": "2023-11-15 17:30:00",
            "working_from": "office",
            "work_from_type": "office",
            "late": false,
            "half_day": false,
            "status": "completed",
            "is_active": false,
            "total_sessions": 2,
            "duration_minutes": 510,
            "duration_hours": 8.5,
            "shift": {
                "id": 1,
                "name": "Day Shift",
                "start_time": "09:00:00",
                "end_time": "17:00:00"
            },
            "location": {
                "id": 1,
                "location": "Main Office"
            },
            "sessions": [
                {
                    "id": 1,
                    "clock_in_time": "2023-11-15 09:00:00",
                    "clock_out_time": "2023-11-15 12:00:00",
                    "working_from": "office",
                    "status": "completed"
                },
                {
                    "id": 2,
                    "clock_in_time": "2023-11-15 13:00:00",
                    "clock_out_time": "2023-11-15 17:30:00",
                    "working_from": "office",
                    "status": "completed"
                }
            ]
        },
        {
            "id": 3,
            "date": "2023-11-14",
            "first_clock_in_time": "2023-11-14 08:45:00",
            "last_clock_out_time": null,
            "working_from": "remote",
            "work_from_type": "remote",
            "late": false,
            "half_day": false,
            "status": "active",
            "is_active": true,
            "total_sessions": 1,
            "duration_minutes": 485,
            "duration_hours": 8.08,
            "shift": {
                "id": 1,
                "name": "Day Shift",
                "start_time": "09:00:00",
                "end_time": "17:00:00"
            },
            "location": {
                "id": 1,
                "location": "Home Office"
            },
            "sessions": [
                {
                    "id": 3,
                    "clock_in_time": "2023-11-14 08:45:00",
                    "clock_out_time": null,
                    "working_from": "remote",
                    "status": "present"
                }
            ]
        }
    ],
    "meta": {
        "total_records": 2,
        "date_range": {
            "start_date": "2023-10-16",
            "end_date": "2023-11-15"
        },
        "limit_applied": 50
    }
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Reference attendance record ID (first session of the day) |
| `date` | string | Date in Y-m-d format |
| `first_clock_in_time` | string | **NEW**: First clock-in time of the day |
| `last_clock_out_time` | string\|null | **NEW**: Last clock-out time of the day (null if still active) |
| `working_from` | string | Work location: "office", "remote", or "home" |
| `work_from_type` | string | Work type: "office", "remote", or "home" |
| `late` | boolean | Whether the first clock-in was late |
| `half_day` | boolean | Whether this is marked as half day |
| `status` | string | Day status: "active" (still clocked in) or "completed" |
| `is_active` | boolean | Whether the user is currently clocked in |
| `total_sessions` | integer | **NEW**: Number of clock-in/clock-out sessions for the day |
| `duration_minutes` | integer\|null | **IMPROVED**: Total duration from first clock-in to last clock-out (or current time) |
| `duration_hours` | float\|null | **IMPROVED**: Total duration in hours from first clock-in to last clock-out (or current time) |
| `shift` | object\|null | Shift information |
| `location` | object\|null | Location information |
| `sessions` | array | **NEW**: Array of all individual clock-in/clock-out sessions for the day |

**Meta Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `total_records` | integer | Number of records returned |
| `date_range.start_date` | string | Start date used for filtering |
| `date_range.end_date` | string | End date used for filtering |
| `limit_applied` | integer\|null | Limit parameter applied (null if no limit) |

**Session Object Fields (within sessions array):**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Individual attendance session ID |
| `clock_in_time` | string | Clock-in timestamp for this session |
| `clock_out_time` | string\|null | Clock-out timestamp for this session (null if not clocked out) |
| `working_from` | string | Work location for this session |
| `status` | string | Session status: "present", "completed", etc. |

**Error Responses:**

**422 - Validation Error:**
```json
{
    "status": "error",
    "message": "The given data was invalid.",
    "errors": {
        "start_date": ["The start date is not a valid date."],
        "end_date": ["The end date must be after the start date."],
        "limit": ["The limit must be an integer.", "The limit must be at least 1.", "The limit cannot exceed 1000."]
    }
}
```

## Request/Response Examples

### Complete Workflow Example

**1. Clock In:**
```bash
curl -X POST "http://yourdomain.com/api/attendance/clock-in" \
  -H "Authorization: Bearer {access_token}" \
  -H "Content-Type: application/json" \
  -d '{
    "working_from": "office",
    "latitude": 40.7128,
    "longitude": -74.0060,
    "location_id": 1
  }'
```

**2. Get Today's Attendance:**
```bash
curl -X GET "http://yourdomain.com/api/attendance/today" \
  -H "Authorization: Bearer {access_token}"
```

**3. Get Attendance Activity Today:**
```bash
curl -X GET "http://yourdomain.com/api/attendance/activity-today" \
  -H "Authorization: Bearer {access_token}"
```

**3. Clock Out:**
```bash
curl -X POST "http://yourdomain.com/api/attendance/clock-out" \
  -H "Authorization: Bearer {access_token}" \
  -H "Content-Type: application/json" \
  -d '{}'
```

**4. Get Attendance History:**
```bash
curl -X GET "http://yourdomain.com/api/attendance/history?start_date=2023-11-01&end_date=2023-11-15" \
  -H "Authorization: Bearer {access_token}"
```

## Error Codes

| HTTP Status Code | Error Type | Description |
|------------------|------------|-------------|
| 400 | Bad Request | Invalid request parameters |
| 401 | Unauthorized | Authentication required or invalid token |
| 403 | Forbidden | Insufficient permissions |
| 409 | Conflict | Business logic conflict (e.g., already clocked in) |
| 422 | Unprocessable Entity | Validation error |
| 500 | Internal Server Error | Server error |

## Rate Limiting

The Attendance API is subject to rate limiting to prevent abuse:

- **Clock In/Out endpoints**: 60 requests per minute
- **Read endpoints**: 120 requests per minute

Rate limit headers are included in responses:
```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-RateLimit-Reset: 1637184000
```

## Best Practices

### 1. Clock In/Out Workflow
- Always check if you're already clocked in before attempting to clock in
- Handle clock out gracefully even if there's no active clock in
- Store the API token securely and refresh it when needed

### 2. Error Handling
- Check for HTTP status codes before processing responses
- Handle validation errors appropriately in your UI
- Implement retry logic for transient errors

### 3. Data Validation
- Validate all input data on the client side before sending requests
- Server-side validation is always enforced
- Check response schemas for expected data structures

### 4. Security
- Always use HTTPS in production
- Store API tokens securely (never in local storage)
- Implement proper token refresh mechanisms

### 5. Performance
- Use pagination for history requests
- Cache frequently accessed data where appropriate
- Implement offline functionality for mobile apps

### 6. Mobile App Considerations
- Handle network connectivity issues gracefully
- Implement background sync for clock in/out operations
- Store location data when available for accurate tracking

## Testing

You can test the API endpoints using the provided test suite:

```bash
php artisan test tests/Feature/ApiAttendanceTest.php
```

The test suite covers:
- Authentication requirements
- Clock in/out functionality
- Validation rules
- Error scenarios
- Edge cases

## Troubleshooting

### Common Issues

1. **401 Unauthorized Errors**
   - Check if your API token is valid
   - Ensure the token is properly included in the Authorization header
   - Verify the token hasn't expired

2. **422 Validation Errors**
   - Check all required parameters are included
   - Validate data types and formats
   - Review parameter constraints

3. **409 Conflict Errors**
   - For clock in: Check if already clocked in today
   - For clock out: Verify there's an active clock in record

4. **Timezone-Related Issues**
   - Clock out times appearing on "next day": This has been fixed with proper timezone handling
   - Incorrect time display: Ensure your company timezone is properly configured
   - Date filtering issues: The API now uses user timezone for accurate date queries

5. **500 Server Errors**
   - Check server logs for detailed error information
   - Verify database connectivity
   - Ensure all required services are running

### Debug Tips

- Use Laravel's built-in logging for debugging
- Enable API request logging in your development environment
- Test with minimal data to isolate issues
- Check server resources and database performance

## Support

For additional support or to report issues:
- Check the Laravel application logs
- Review the test cases for expected behavior
- Consult the main application documentation
- Contact the development team for assistance
