# Calendar Management API Documentation

## Overview

A comprehensive Calendar Management API endpoint system that provides calendar and event management functionality. This API allows users to create calendars, manage events, set reminders, and handle recurring events with support for multiple attendees.

## Implementation Details

### 1. **Database Models**

#### Calendar Model
**File**: `/app/Models/Calendar.php`

Represents a user's calendar with the following properties:
- **name** - Calendar name
- **description** - Optional calendar description
- **color** - HEX color code for UI (e.g., #007BFF)
- **is_public** - Boolean flag for public/private calendar
- **is_default** - Boolean flag for default calendar
- **company_id** - Associated company
- **user_id** - Calendar owner
- **created_by/updated_by** - Audit trail

**Relationships**:
- `company()` - BelongsTo Company
- `user()` - BelongsTo User (calendar owner)
- `creator()` - BelongsTo User (created_by)
- `events()` - HasMany CalendarEvent
- `activeEvents()` - HasMany CalendarEvent (filtered)

#### CalendarEvent Model
**File**: `/app/Models/CalendarEvent.php`

Represents individual events in a calendar with properties:
- **title** - Event title
- **description** - Event description
- **start_date** - Event start date/time
- **end_date** - Event end date/time
- **start_time** - Specific start time
- **end_time** - Specific end time
- **location** - Event location
- **color** - Event color
- **status** - Event status (active, cancelled, completed)
- **is_all_day** - Boolean for all-day events
- **is_recurring** - Boolean for recurring events
- **recurrence_pattern** - Pattern type (daily, weekly, monthly, yearly)
- **recurrence_end_date** - When recurrence ends
- **event_type** - Type (meeting, deadline, reminder, birthday, task)
- **reminder_before** - Reminder time
- **reminder_unit** - Reminder unit (minutes, hours, days)

**Relationships**:
- `calendar()` - BelongsTo Calendar
- `project()` - BelongsTo Project (optional)
- `task()` - BelongsTo Task (optional)
- `user()` - BelongsTo User (event owner)
- `attendees()` - BelongsToMany User (with pivot: status, reminder_sent)

### 2. **API Controller**

**File**: `/app/Http/Controllers/Api/CalendarController.php`

Comprehensive controller with the following methods:

#### Calendar Management Methods

**index()** - GET `/api/calendars`
- Retrieves all calendars for authenticated user
- Supports pagination (per_page parameter)
- Returns user's private calendars + public calendars

**store()** - POST `/api/calendars`
- Creates a new calendar
- Required: name
- Optional: description, color, is_public

**show()** - GET `/api/calendars/{id}`
- Retrieves calendar details with active events
- Includes event count and upcoming events count

**update()** - PUT `/api/calendars/{id}`
- Updates calendar properties
- Only owner can update

**destroy()** - DELETE `/api/calendars/{id}`
- Deletes calendar and associated events
- Only owner can delete

#### Event Management Methods

**events()** - GET `/api/calendars/{id}/events`
- Retrieves events for a specific calendar
- Query parameters: start_date, end_date, search
- Returns paginated results

**createEvent()** - POST `/api/calendar-events`
- Creates a new event
- Supports attendees, recurring patterns, reminders
- Validates related resources (project, task, users)

**getEvent()** - GET `/api/calendar-events/{eventId}`
- Retrieves specific event details
- Includes attendees and related resources

**updateEvent()** - PUT `/api/calendar-events/{eventId}`
- Updates event properties
- Supports attendee sync

**deleteEvent()** - DELETE `/api/calendar-events/{eventId}`
- Deletes an event
- Only event creator or calendar owner can delete

**upcomingEvents()** - GET `/api/calendars/upcoming`
- Retrieves upcoming events for next N days
- Default: 30 days ahead
- Query parameter: days (optional)

### 3. **API Routes**

**File**: `/routes/api.php`

```php
// Calendar routes (all protected with api.auth and api.rate_limit middleware)

// Calendar CRUD
GET    /api/calendars              - List all calendars
POST   /api/calendars              - Create calendar
GET    /api/calendars/{id}         - Get calendar details
PUT    /api/calendars/{id}         - Update calendar
DELETE /api/calendars/{id}         - Delete calendar

// Calendar Events
GET    /api/calendars/{id}/events  - Get calendar events
POST   /api/calendar-events        - Create event
GET    /api/calendar-events/{id}   - Get event details
PUT    /api/calendar-events/{id}   - Update event
DELETE /api/calendar-events/{id}   - Delete event

// Special endpoints
GET    /api/calendars/upcoming     - Get upcoming events
```

## API Endpoints Details

### 1. List Calendars

**Request**:
```http
GET /api/calendars
Authorization: Bearer {token}
Content-Type: application/json
```

**Query Parameters**:
- `per_page` (integer, optional) - Items per page, default: 15
- `page` (integer, optional) - Page number, default: 1

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Calendars retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Work Calendar",
      "description": "My work events",
      "color": "#007BFF",
      "is_public": false,
      "is_default": true,
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "image": "https://api.example.com/storage/avatars/user1.jpg"
      },
      "created_by": {
        "id": 1,
        "name": "John Doe",
        "image": "https://api.example.com/storage/avatars/user1.jpg"
      },
      "created_at": "2025-01-15T10:30:00.000000Z",
      "updated_at": "2025-01-15T10:30:00.000000Z"
    }
  ],
  "pagination": {
    "total": 5,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1
  }
}
```

**Error Responses**:
- `401 Unauthorized` - Missing/invalid authentication token
- `403 Forbidden` - User not in a company
- `500 Internal Server Error` - Server error

### 2. Create Calendar

**Request**:
```http
POST /api/calendars
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Team Calendar",
  "description": "Shared team events",
  "color": "#28a745",
  "is_public": true
}
```

**Required Fields**:
- `name` - Calendar name (max 255 characters)

**Optional Fields**:
- `description` - Calendar description
- `color` - HEX color code (format: #RRGGBB)
- `is_public` - Boolean, default: false

**Success Response (201)**:
```json
{
  "status": "success",
  "message": "Calendar created successfully",
  "data": {
    "id": 1,
    "name": "Team Calendar",
    "description": "Shared team events",
    "color": "#28a745",
    "is_public": true,
    "is_default": false,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "image": "https://api.example.com/storage/avatars/user1.jpg"
    },
    "created_by": {
      "id": 1,
      "name": "John Doe",
      "image": "https://api.example.com/storage/avatars/user1.jpg"
    },
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### 3. Get Calendar Details

**Request**:
```http
GET /api/calendars/1
Authorization: Bearer {token}
Content-Type: application/json
```

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Calendar retrieved successfully",
  "data": {
    "id": 1,
    "name": "Team Calendar",
    "description": "Shared team events",
    "color": "#28a745",
    "is_public": true,
    "is_default": false,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "image": "https://api.example.com/storage/avatars/user1.jpg"
    },
    "events_count": 15,
    "upcoming_events_count": 8,
    "events": [
      {
        "id": 1,
        "title": "Team Meeting",
        "description": "Weekly sync",
        "start_date": "2025-01-20T10:00:00.000000Z",
        "end_date": "2025-01-20T11:00:00.000000Z",
        "location": "Conference Room A",
        "color": "#007BFF",
        "status": "active",
        "event_type": "meeting",
        "is_all_day": false,
        "is_recurring": true,
        "recurrence_pattern": "weekly",
        "reminder_before": 15,
        "reminder_unit": "minutes",
        "calendar": {
          "id": 1,
          "name": "Team Calendar",
          "color": "#28a745"
        },
        "user": {
          "id": 1,
          "name": "John Doe",
          "email": "john@example.com",
          "image": "https://api.example.com/storage/avatars/user1.jpg"
        },
        "project": null,
        "task": null,
        "attendees": [
          {
            "id": 2,
            "name": "Jane Smith",
            "email": "jane@example.com",
            "image": "https://api.example.com/storage/avatars/user2.jpg",
            "status": "accepted"
          }
        ],
        "created_at": "2025-01-15T10:30:00.000000Z",
        "updated_at": "2025-01-15T10:30:00.000000Z"
      }
    ],
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### 4. Update Calendar

**Request**:
```http
PUT /api/calendars/1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Updated Calendar Name",
  "color": "#dc3545",
  "is_public": false,
  "is_default": true
}
```

**Optional Fields**:
- `name` - New calendar name
- `description` - New description
- `color` - New HEX color
- `is_public` - Update public status
- `is_default` - Mark as default calendar

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Calendar updated successfully",
  "data": { }
}
```

### 5. Delete Calendar

**Request**:
```http
DELETE /api/calendars/1
Authorization: Bearer {token}
```

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Calendar deleted successfully"
}
```

### 6. Create Event

**Request**:
```http
POST /api/calendar-events
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Project Kickoff",
  "description": "Initial project meeting",
  "calendar_id": 1,
  "start_date": "2025-01-20 10:00:00",
  "end_date": "2025-01-20 11:30:00",
  "location": "Conference Room A",
  "color": "#007BFF",
  "is_all_day": false,
  "is_recurring": false,
  "event_type": "meeting",
  "reminder_before": 15,
  "reminder_unit": "minutes",
  "project_id": 5,
  "task_id": null,
  "attendees": [2, 3, 4]
}
```

**Required Fields**:
- `title` - Event title (max 255 characters)
- `calendar_id` - Target calendar ID (must exist and be owned by user)
- `start_date` - Start date/time (format: Y-m-d H:i:s)

**Optional Fields**:
- `description` - Event description
- `end_date` - End date/time (defaults to start_date)
- `start_time` - Specific start time (format: H:i)
- `end_time` - Specific end time (format: H:i)
- `location` - Event location
- `color` - HEX color code
- `is_all_day` - Boolean, default: false
- `is_recurring` - Boolean, default: false
- `recurrence_pattern` - daily|weekly|monthly|yearly
- `recurrence_end_date` - When recurrence stops (format: Y-m-d)
- `event_type` - meeting|deadline|reminder|birthday|task
- `reminder_before` - Minutes before event, default: 15
- `reminder_unit` - minutes|hours|days, default: minutes
- `project_id` - Associated project ID (optional)
- `task_id` - Associated task ID (optional)
- `attendees` - Array of user IDs

**Success Response (201)**:
```json
{
  "status": "success",
  "message": "Event created successfully",
  "data": {
    "id": 1,
    "title": "Project Kickoff",
    "description": "Initial project meeting",
    "start_date": "2025-01-20T10:00:00.000000Z",
    "end_date": "2025-01-20T11:30:00.000000Z",
    "start_time": "10:00",
    "end_time": "11:30",
    "location": "Conference Room A",
    "color": "#007BFF",
    "is_all_day": false,
    "is_recurring": false,
    "recurrence_pattern": null,
    "event_type": "meeting",
    "status": "active",
    "reminder_before": 15,
    "reminder_unit": "minutes",
    "calendar": {
      "id": 1,
      "name": "Team Calendar",
      "color": "#28a745"
    },
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "image": "https://api.example.com/storage/avatars/user1.jpg"
    },
    "project": {
      "id": 5,
      "name": "Website Redesign"
    },
    "task": null,
    "attendees": [
      {
        "id": 2,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "image": "https://api.example.com/storage/avatars/user2.jpg",
        "status": "pending"
      }
    ],
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### 7. Get Calendar Events

**Request**:
```http
GET /api/calendars/1/events?start_date=2025-01-01&end_date=2025-01-31&search=team
Authorization: Bearer {token}
Content-Type: application/json
```

**Query Parameters**:
- `start_date` - Start date filter (format: Y-m-d)
- `end_date` - End date filter (format: Y-m-d)
- `search` - Search in title, description, location
- `per_page` - Items per page, default: 50
- `page` - Page number, default: 1

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Events retrieved successfully",
  "data": [ { event objects } ],
  "pagination": { }
}
```

### 8. Get Upcoming Events

**Request**:
```http
GET /api/calendars/upcoming?days=30
Authorization: Bearer {token}
Content-Type: application/json
```

**Query Parameters**:
- `days` - Number of days ahead, default: 30
- `per_page` - Items per page, default: 20
- `page` - Page number, default: 1

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Upcoming events retrieved successfully",
  "data": [ { event objects } ],
  "pagination": { }
}
```

### 9. Update Event

**Request**:
```http
PUT /api/calendar-events/1
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Updated Meeting Title",
  "status": "cancelled",
  "attendees": [2, 3, 5]
}
```

**Optional Fields**:
- `title` - New title
- `description` - New description
- `start_date` - New start date
- `end_date` - New end date
- `location` - New location
- `color` - New color
- `is_all_day` - Update all-day flag
- `is_recurring` - Update recurring flag
- `event_type` - New event type
- `status` - active|cancelled|completed
- `attendees` - New attendee list (replaces existing)

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Event updated successfully",
  "data": { }
}
```

### 10. Delete Event

**Request**:
```http
DELETE /api/calendar-events/1
Authorization: Bearer {token}
```

**Success Response (200)**:
```json
{
  "status": "success",
  "message": "Event deleted successfully"
}
```

## Error Handling

### Common Error Responses

**401 Unauthorized**:
```json
{
  "status": "error",
  "message": "Unauthorized"
}
```

**403 Forbidden**:
```json
{
  "status": "error",
  "message": "User not in a company"
}
```

**404 Not Found**:
```json
{
  "status": "error",
  "message": "Calendar not found"
}
```

**422 Unprocessable Entity** (Validation Error):
```json
{
  "status": "error",
  "message": "Validation failed",
  "errors": {
    "name": ["The name field is required"],
    "color": ["The color format is invalid"]
  }
}
```

**500 Internal Server Error**:
```json
{
  "status": "error",
  "message": "Failed to retrieve calendar"
}
```

## Security & Permissions

### Access Control

- **Private Calendars**: Only owner can view/edit
- **Public Calendars**: All company members can view
- **Event Creation**: Only calendar owner can create events
- **Event Editing**: Only event creator or calendar owner
- **Event Deletion**: Only event creator or calendar owner
- **Company Isolation**: Users only see calendars/events from their company

### Authentication & Rate Limiting

- All endpoints require Bearer token authentication
- Protected by `api.auth` middleware
- Subject to `api.rate_limit` middleware (default: 60 requests/minute)

### Data Validation

- Email validation for invitations
- Color format validation (HEX codes)
- Date/time format validation
- Recursive validation for date ranges

## Usage Examples

### cURL Examples

**Create a Calendar**:
```bash
curl -X POST "http://localhost:8000/api/calendars" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Personal Calendar",
    "color": "#007BFF",
    "is_public": false
  }'
```

**Create an Event**:
```bash
curl -X POST "http://localhost:8000/api/calendar-events" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Team Standup",
    "calendar_id": 1,
    "start_date": "2025-01-20 09:00:00",
    "end_date": "2025-01-20 09:30:00",
    "event_type": "meeting",
    "is_recurring": true,
    "recurrence_pattern": "daily",
    "attendees": [2, 3, 4]
  }'
```

**Get Upcoming Events**:
```bash
curl -X GET "http://localhost:8000/api/calendars/upcoming?days=7" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

### JavaScript/Fetch Example

```javascript
const createEvent = async (eventData) => {
  const response = await fetch('http://localhost:8000/api/calendar-events', {
    method: 'POST',
    headers: {
      'Authorization': 'Bearer YOUR_TOKEN',
      'Content-Type': 'application/json'
    },
    body: JSON.stringify(eventData)
  });
  return response.json();
};

createEvent({
  title: 'Meeting',
  calendar_id: 1,
  start_date: '2025-01-20 10:00:00',
  end_date: '2025-01-20 11:00:00',
  attendees: [2, 3]
});
```

### Python Example

```python
import requests
from datetime import datetime, timedelta

headers = {'Authorization': 'Bearer YOUR_TOKEN'}
base_url = 'http://localhost:8000/api'

event_data = {
    'title': 'Project Review',
    'calendar_id': 1,
    'start_date': (datetime.now() + timedelta(days=7)).strftime('%Y-%m-%d %H:%M:%S'),
    'end_date': (datetime.now() + timedelta(days=7, hours=1)).strftime('%Y-%m-%d %H:%M:%S'),
    'event_type': 'meeting'
}

response = requests.post(
    f'{base_url}/calendar-events',
    headers=headers,
    json=event_data
)
print(response.json())
```

## Best Practices

1. **Caching**: Cache calendar lists for 5-10 minutes
2. **Pagination**: Always use pagination for large result sets
3. **Error Handling**: Implement proper error handling on client side
4. **Timezone**: Store all dates in UTC, convert on client
5. **Reminder Notifications**: Implement server-side job for reminder delivery
6. **Recurring Events**: Expand recurring events only when needed
7. **Attendee Invitations**: Send notifications when creating events with attendees
8. **Color Consistency**: Use consistent color scheme across calendars

## Related Endpoints

- `GET /api/projects` - Get projects for linking to events
- `GET /api/tasks` - Get tasks for linking to events
- `GET /api/users` - Get users for attendee selection
- `GET /api/dashboard` - Get dashboard statistics

## Database Notes

No database migrations are included in this API. The Calendar and CalendarEvent models expect the following tables:

```sql
CREATE TABLE calendars (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description LONGTEXT NULL,
  color VARCHAR(7) DEFAULT '#007BFF',
  is_public BOOLEAN DEFAULT FALSE,
  is_default BOOLEAN DEFAULT FALSE,
  company_id BIGINT NOT NULL,
  user_id BIGINT NOT NULL,
  created_by BIGINT NULL,
  updated_by BIGINT NULL,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  deleted_at TIMESTAMP NULL
);

CREATE TABLE calendar_events (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL,
  description LONGTEXT NULL,
  start_date DATETIME NOT NULL,
  end_date DATETIME NOT NULL,
  start_time TIME DEFAULT '00:00:00',
  end_time TIME DEFAULT '23:59:59',
  location VARCHAR(255) NULL,
  color VARCHAR(7) DEFAULT '#007BFF',
  status VARCHAR(50) DEFAULT 'active',
  is_all_day BOOLEAN DEFAULT FALSE,
  is_recurring BOOLEAN DEFAULT FALSE,
  recurrence_pattern VARCHAR(50) NULL,
  recurrence_end_date DATE NULL,
  event_type VARCHAR(50) DEFAULT 'reminder',
  reminder_before INT DEFAULT 15,
  reminder_unit VARCHAR(50) DEFAULT 'minutes',
  calendar_id BIGINT NOT NULL,
  project_id BIGINT NULL,
  task_id BIGINT NULL,
  user_id BIGINT NOT NULL,
  created_by BIGINT NULL,
  updated_by BIGINT NULL,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  deleted_at TIMESTAMP NULL
);

CREATE TABLE calendar_event_attendees (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  event_id BIGINT NOT NULL,
  user_id BIGINT NOT NULL,
  status VARCHAR(50) DEFAULT 'pending',
  reminder_sent BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP,
  updated_at TIMESTAMP
);
```

## Deployment Notes

- ✅ Models created and ready to use
- ✅ Controller with full API implementation
- ✅ Routes configured with proper middleware
- ✅ Error handling included
- ⚠️ Database migrations need to be created separately
- ⚠️ Event reminder jobs need to be scheduled
- ⚠️ Calendar synchronization features not included

## Version History

- **v1.0** (January 15, 2025) - Initial API release
  - Full calendar CRUD operations
  - Event management with recurring support
  - Attendee management
  - Date filtering and search
  - Company-level access control

## Support

For issues or questions about the Calendar API, please refer to the main API documentation at `/docs/INDEX.md` or contact the development team.

---

**Status**: ✅ Completed and Ready for Integration
**Last Updated**: January 26, 2025
