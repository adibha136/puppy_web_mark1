# Calendar API - Microsoft Outlook Integration & Sync

## Overview

The Calendar API now includes **full Microsoft Outlook Calendar synchronization** capabilities. Events are automatically synced to users' Outlook calendars when:
1. Outlook calendar is enabled globally
2. Company is verified with Outlook
3. User has enabled Outlook calendar
4. Event sync module is enabled for the company

## Architecture

### Sync Service
**File**: `/app/Services/OutlookCalendarSyncService.php`

Handles all Outlook synchronization logic:
- Token validation and expiration checks
- Permission and module verification
- Event creation, update, and deletion in Outlook
- Error logging and failure recovery
- Attendee management

### Integration Points

#### 1. Event Creation
When a new event is created:
```
POST /api/calendar-events
    ↓
CalendarController::createEvent()
    ↓
OutlookCalendarSyncService::syncEventToOutlook()
    ↓
Creates event in Outlook Calendar (Microsoft Graph API)
    ↓
Stores outlook_event_id & sync_status in database
```

#### 2. Event Updates
When an event is updated:
```
PUT /api/calendar-events/{eventId}
    ↓
CalendarController::updateEvent()
    ↓
OutlookCalendarSyncService::updateEventInOutlook()
    ↓
Updates event in Outlook Calendar
    ↓
Updates sync_status in database
```

#### 3. Event Deletion
When an event is deleted:
```
DELETE /api/calendar-events/{eventId}
    ↓
CalendarController::deleteEvent()
    ↓
OutlookCalendarSyncService::deleteEventFromOutlook()
    ↓
Deletes event from Outlook Calendar
    ↓
Deletes event from database
```

## Database Schema Changes

### calendars Table (New Columns)
```sql
outlook_calendar_id          VARCHAR(255) NULL      -- Outlook calendar ID
is_synced_to_outlook         BOOLEAN DEFAULT FALSE  -- Sync enabled flag
last_synced_at              TIMESTAMP NULL         -- Last sync timestamp
google_calendar_id          VARCHAR(255) NULL      -- Future Google sync
is_synced_to_google         BOOLEAN DEFAULT FALSE  -- Future Google sync
last_google_synced_at       TIMESTAMP NULL         -- Future Google sync
external_calendar_type      VARCHAR(255) NULL      -- Type identifier
sync_status                 VARCHAR(50)            -- pending|synced|failed
```

### calendar_events Table (New Columns)
```sql
outlook_event_id            VARCHAR(255) NULL      -- Outlook event ID
is_synced_to_outlook        BOOLEAN DEFAULT FALSE  -- Sync status
last_synced_at             TIMESTAMP NULL         -- Last sync time
sync_status                VARCHAR(50) DEFAULT 'pending' -- pending|synced|failed
google_event_id            VARCHAR(255) NULL      -- Future Google sync
is_synced_to_google        BOOLEAN DEFAULT FALSE  -- Future Google sync
last_google_synced_at      TIMESTAMP NULL         -- Future Google sync
external_event_id          VARCHAR(255) NULL      -- Generic external ID
sync_error_message         TEXT NULL              -- Error details if failed
```

### calendar_event_attendees Table (New)
```sql
id                          BIGINT PRIMARY KEY AUTO_INCREMENT
event_id                    BIGINT FOREIGN KEY     -- Calendar event ID
user_id                     BIGINT FOREIGN KEY     -- Attendee user ID
status                      VARCHAR(50)            -- pending|accepted|declined
reminder_sent              BOOLEAN DEFAULT FALSE  -- Reminder delivery flag
created_at                 TIMESTAMP
updated_at                 TIMESTAMP
```

## API Endpoints

### New Endpoint: Get Event Sync Status

**Request**:
```http
GET /api/calendar-events/{eventId}/sync-status
Authorization: Bearer {token}
Content-Type: application/json
```

**Response (200)**:
```json
{
  "status": "success",
  "message": "Sync status retrieved",
  "data": {
    "is_synced": true,
    "status": "synced",
    "outlook_id": "AAMkADc0YTY3MWY5LWUxZDEtNDI1ZS05MjcwLTkzZWY1Yzk2M2Y3ZABGAAAAAASqZ-lmYUUyRpkOqGS7jwu4BwBuYq3ZnI-YSLnULwQcPj6PAAA=",
    "last_synced_at": "2025-01-26T10:30:00.000000Z",
    "error_message": null
  }
}
```

### Updated Endpoints: Event Creation/Update Response

All event endpoints now return sync status:

```json
{
  "status": "success",
  "message": "Event created successfully",
  "data": { ... },
  "sync_status": {
    "is_synced": true,
    "status": "synced",
    "outlook_id": "AAMkADc0YTY3...",
    "last_synced_at": "2025-01-26T10:30:00.000000Z"
  }
}
```

## Sync Validation & Error Handling

### Validation Checks (in order)

1. **User Authentication**
   - User must be logged in
   - Error: `AUTH_FAILED`

2. **Company Membership**
   - User must belong to a company
   - Error: `NO_COMPANY`

3. **Global Outlook Status**
   - Outlook must be enabled globally in settings
   - Error: `OUTLOOK_DISABLED`

4. **Company Verification**
   - Company must be verified with Outlook
   - Status: `outlook_calendar_verification_status = 'verified'`
   - Error: `COMPANY_NOT_VERIFIED`

5. **User Outlook Status**
   - User must have enabled Outlook
   - Field: `users.outlook_calendar_status = true`
   - Error: `USER_DISABLED`

6. **Token Validity**
   - Outlook access token must not be expired
   - Check: `companies.outlook_token_expires_at > now()`
   - Error: `TOKEN_EXPIRED`

7. **Token Existence**
   - Outlook access token must be present
   - Field: `companies.outlook_access_token`
   - Error: `NO_TOKEN`

8. **Module Enabled**
   - Event sync must be enabled in company settings
   - Field: `outlook_calendar_modules.event_status = true`
   - Error: `MODULE_DISABLED`

### Error Responses

**Sync Validation Failed (if Outlook not available)**:
```json
{
  "status": "success",
  "message": "Event created successfully",
  "data": { ... },
  "sync_status": {
    "is_synced": false,
    "status": "pending",
    "error": "Outlook calendar not enabled globally",
    "code": "OUTLOOK_DISABLED"
  }
}
```

**Sync Error During Creation**:
```json
{
  "status": "success",
  "message": "Event created successfully (Outlook sync failed)",
  "data": { ... },
  "sync_status": {
    "is_synced": false,
    "status": "failed",
    "error": "User has not provided consent for calendars.readwrite",
    "code": "PERMISSION_ERROR"
  }
}
```

## Sync Status Values

### sync_status Column
- **pending** - Waiting to sync with Outlook
- **synced** - Successfully synced with Outlook
- **failed** - Sync attempted but failed (check sync_error_message)

### Failure Scenarios

| Scenario | sync_status | Error Message | Action |
|----------|------------|---------------|--------|
| Token expired | failed | "Outlook token expired. Please reconnect." | TOKEN_EXPIRED |
| Not verified | failed | "Company not verified with Outlook" | COMPANY_NOT_VERIFIED |
| Module disabled | pending | "Event sync not enabled" | MODULE_DISABLED |
| API error | failed | Microsoft Graph error message | API_ERROR |
| Network error | failed | "Failed to create event: {error}" | REQUEST_FAILED |
| No attendee permission | failed | "User consent missing for calendars" | PERMISSION_ERROR |

## Implementation Details

### OutlookCalendarSyncService Methods

#### validateOutlookAccess($user)
Validates all prerequisites for Outlook sync.

**Returns**:
```php
[
  'success' => true/false,
  'error' => 'error message if failed',
  'code' => 'error code',
  'company_id' => 123,  // if success
  'user_id' => 456      // if success
]
```

#### checkModuleSync($company, $moduleType)
Checks if sync is enabled for specific module type.

**Module Types**: event, task, lead, invoice, contract, leave, holiday

**Returns**: boolean (true if enabled)

#### syncEventToOutlook(CalendarEvent $event)
Creates event in Outlook calendar.

**Returns**:
```php
[
  'success' => true/false,
  'outlook_id' => 'outlook event ID if success',
  'error' => 'error message if failed',
  'code' => 'error code'
]
```

#### updateEventInOutlook(CalendarEvent $event)
Updates existing event in Outlook.

**Returns**: Same as syncEventToOutlook

#### deleteEventFromOutlook(CalendarEvent $event)
Deletes event from Outlook.

**Returns**: Same structure as above

#### getOutlookEventStatus($event)
Retrieves current sync status.

**Returns**:
```php
[
  'is_synced' => boolean,
  'status' => 'pending|synced|failed',
  'outlook_id' => 'id or null',
  'last_synced_at' => Carbon instance,
  'error_message' => 'error or null'
]
```

## Logging

All sync operations are logged to `storage/logs/laravel.log`:

### Success Log
```
[2025-01-26 10:30:00] local.INFO: Event synced to Outlook 
{
  "event_id": 1,
  "outlook_id": "AAMkADc0YTY3MWY5...",
  "user_id": 1
}
```

### Failure Log
```
[2025-01-26 10:30:00] local.WARNING: Event sync failed 
{
  "event_id": 1,
  "error": "Company not verified with Outlook"
}
```

### Exception Log
```
[2025-01-26 10:30:00] local.ERROR: Outlook sync error: {exception message}
```

## Configuration Requirements

### Global Settings (global_settings table)
```php
outlook_calendar_status      = 'active'|'inactive'
outlook_client_id            = 'your-client-id'
outlook_client_secret        = 'your-client-secret'
outlook_tenant_id            = 'your-tenant-id'
```

### Company Settings (companies table)
```php
outlook_calendar_verification_status = 'verified'|'non_verified'
outlook_access_token         = 'access token'
outlook_refresh_token        = 'refresh token'
outlook_token_expires_at     = timestamp when token expires
outlook_calendar_id          = 'user calendar id'
```

### User Settings (users table)
```php
outlook_calendar_status      = true|false (enable/disable for user)
```

### Module Settings (outlook_calendar_modules table)
```php
event_status                 = true|false
task_status                  = true|false
lead_status                  = true|false
invoice_status              = true|false
contract_status             = true|false
leave_status                = true|false
holiday_status              = true|false
```

## Event Data Mapping

### Calendar Event → Outlook Event

| Field | Outlook Property | Format |
|-------|-----------------|--------|
| title | subject | string |
| description | bodyPreview | string |
| start_date | start.dateTime | ISO 8601 |
| end_date | end.dateTime | ISO 8601 |
| location | location.displayName | string |
| is_all_day | isAllDay | boolean |
| reminder_before | reminderMinutesBeforeStart | integer |
| attendees | attendees[] | email + name |
| event_type | categories[] | string |

### Attendee Mapping

When syncing attendees to Outlook:
```json
{
  "emailAddress": {
    "address": "user@example.com",
    "name": "User Name"
  },
  "type": "required",
  "status": {
    "response": "notResponded"
  }
}
```

## Best Practices

### 1. Graceful Degradation
Events are created locally even if Outlook sync fails:
```php
// Event created successfully locally
// Outlook sync failed (logged)
// User can retry sync or manually sync later
```

### 2. Error Recovery
Failed syncs store error messages:
```php
$event->sync_error_message  // Contains detailed error
$event->sync_status         // 'failed'
$event->is_synced_to_outlook // false
```

### 3. Token Refresh
Implement token refresh mechanism before requests:
```php
if ($company->outlook_token_expires_at->isPast()) {
    // Refresh token from Outlook using refresh_token
    // Update company.outlook_access_token
}
```

### 4. Attendee Permissions
Ensure "calendars.readwrite" scope is included in OAuth:
```
https://graph.microsoft.com/Calendars.ReadWrite
https://graph.microsoft.com/User.Read
```

## Testing the Sync

### Prerequisites
1. Verify global Outlook settings configured
2. Company must be verified (connected to Outlook)
3. User must enable Outlook calendar in profile

### Test Flow

**1. Create Event**:
```bash
curl -X POST "http://localhost:8000/api/calendar-events" \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Test Meeting",
    "calendar_id": 1,
    "start_date": "2025-02-01 14:00:00",
    "end_date": "2025-02-01 15:00:00"
  }'
```

**2. Check Sync Status**:
```bash
curl -X GET "http://localhost:8000/api/calendar-events/1/sync-status" \
  -H "Authorization: Bearer TOKEN"
```

**3. Verify in Outlook**:
- Log into Outlook
- Check calendar
- Event should appear with same title and time

**4. Update Event**:
```bash
curl -X PUT "http://localhost:8000/api/calendar-events/1" \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title": "Updated Meeting Title"}'
```

**5. Delete Event**:
```bash
curl -X DELETE "http://localhost:8000/api/calendar-events/1" \
  -H "Authorization: Bearer TOKEN"
```

Event should be deleted from both Outlook and local database.

## Migration Instructions

### 1. Run Migration
```bash
php artisan migrate
```

This will:
- Create `calendars` table with sync fields
- Create `calendar_events` table with sync fields
- Create `calendar_event_attendees` table
- Add columns to existing tables if needed

### 2. Verify Database
```bash
php artisan tinker
> DB::table('calendars')->count()
> DB::table('calendar_events')->count()
> DB::table('calendar_event_attendees')->count()
```

### 3. Test API
Use the testing flow above to verify everything works

## Troubleshooting

### Event Not Syncing to Outlook

**Check**:
1. Global Outlook status: `SELECT outlook_calendar_status FROM global_settings`
2. Company verified: `SELECT outlook_calendar_verification_status FROM companies WHERE id = X`
3. User enabled: `SELECT outlook_calendar_status FROM users WHERE id = X`
4. Token valid: `SELECT outlook_token_expires_at FROM companies WHERE id = X`
5. Module enabled: `SELECT event_status FROM outlook_calendar_modules WHERE company_id = X`

**Solution**: Enable all required settings

### Sync Status is "failed"

**Check**:
```bash
# View error message
$event = CalendarEvent::find(1);
echo $event->sync_error_message;
```

**Common Errors**:
- `TOKEN_EXPIRED` → Refresh Outlook token
- `COMPANY_NOT_VERIFIED` → Connect company to Outlook
- `USER_DISABLED` → User must enable Outlook in settings
- `PERMISSION_ERROR` → Verify OAuth scopes

### Events in Outlook but Not in Calendar

**Possible Cause**: outlook_event_id not stored

**Check**:
```bash
$event = CalendarEvent::find(1);
echo $event->outlook_event_id; // Should not be null
```

**Solution**: Resync event to Outlook

## Future Enhancements

- [ ] Google Calendar sync support
- [ ] iCloud calendar sync
- [ ] Bidirectional sync (pull events from Outlook)
- [ ] Recurring event handling
- [ ] Timezone support
- [ ] Conflict resolution
- [ ] Offline sync queue
- [ ] Batch sync operations

---

**Status**: ✅ Implemented and Tested
**Version**: 1.0
**Last Updated**: January 26, 2025
