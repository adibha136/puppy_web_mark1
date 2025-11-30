# Multi-Select Clock-In Methods Feature

## Overview

This feature allows configuring multiple clock-in/out methods for each employee. Employees can be restricted to use specific methods (Web, Mobile App, Desktop, QR Scan) for their attendance.

## Database Changes

### New Columns Added

**employee_details table:**
- `allowed_clock_in_methods` (JSON): Array of allowed clock-in methods for an employee

**attendances table:**
- `clock_in_method` (string): The method used for clock-in (web, mobile, desktop, qr_scan)
- `clock_out_method` (string): The method used for clock-out (web, mobile, desktop, qr_scan)

## Available Clock-In Methods

```
- web
- mobile
- desktop
- qr_scan
```

## API Endpoints

### 1. Get Current User's Allowed Clock-In Methods

**Endpoint:** `GET /api/attendance/clock-in-methods`

**Response:**
```json
{
    "status": "success",
    "data": {
        "allowed_methods": ["web", "mobile", "desktop"],
        "available_methods": ["web", "mobile", "desktop", "qr_scan"]
    }
}
```

### 2. Update Current User's Allowed Clock-In Methods

**Endpoint:** `POST /api/attendance/clock-in-methods`

**Request Body:**
```json
{
    "allowed_methods": ["web", "mobile", "desktop"]
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Clock-in methods updated successfully",
    "data": {
        "allowed_methods": ["web", "mobile", "desktop"]
    }
}
```

### 3. Clock-In with Method

**Endpoint:** `POST /api/attendance/clock-in`

**Request Body:**
```json
{
    "working_from": "office",
    "latitude": 40.7128,
    "longitude": -74.0060,
    "clock_in_method": "mobile"
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Clock in successful",
    "data": {
        "id": 123,
        "clock_in_time": "2025-11-30 13:45:30",
        "working_from": "office",
        "late": "no",
        "shift": null
    }
}
```

**Error Response (Method Not Allowed):**
```json
{
    "status": "error",
    "message": "Clock-in method qr_scan is not allowed. Allowed methods: web, mobile, desktop",
    "allowed_methods": ["web", "mobile", "desktop"]
}
```

### 4. Clock-Out with Method

**Endpoint:** `POST /api/attendance/clock-out`

**Request Body:**
```json
{
    "clock_out_method": "mobile"
}
```

## Backward Compatibility

✅ **The feature is fully backward compatible:**

1. **No Required Changes**: Existing clock-in/out calls work without specifying `clock_in_method` or `clock_out_method`
   - Default method is `'web'` if not specified
   - Data type: `clock_in_method` and `clock_out_method` columns are nullable

2. **No Restrictions by Default**: If an employee has no `allowed_clock_in_methods` configured:
   - All methods are allowed
   - No validation errors
   - Existing behavior unchanged

3. **Gradual Adoption**: Organizations can:
   - Deploy the feature without immediate configuration
   - Configure methods for specific employees when needed
   - Continue using the old API calls without modification

## Implementation Details

### Enum: `App\Enums\ClockInMethod`

Located at: `app/Enums/ClockInMethod.php`

Available methods:
- `web`
- `mobile`
- `desktop`
- `qr_scan`

### Model Updates

**EmployeeDetails Model:**
- Added `allowed_clock_in_methods` attribute with array casting

**Attendance Model:**
- Added `clock_in_method` and `clock_out_method` properties
- Includes query builder methods for filtering

### Controller: AttendanceController

Added methods:
- `getClockInMethods()`: Get user's allowed methods
- `updateClockInMethods()`: Update user's allowed methods

Modified methods:
- `clockIn()`: Validates clock-in method against allowed methods
- `clockOut()`: Validates clock-out method against allowed methods

## Usage Examples

### Configure Clock-In Methods for an Employee

```bash
curl -X POST https://api.example.com/api/attendance/clock-in-methods \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "allowed_methods": ["web", "mobile", "qr_scan"]
  }'
```

### Clock-In via Mobile

```bash
curl -X POST https://api.example.com/api/attendance/clock-in \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "working_from": "office",
    "clock_in_method": "mobile",
    "latitude": 40.7128,
    "longitude": -74.0060
  }'
```

### Check Allowed Methods

```bash
curl -X GET https://api.example.com/api/attendance/clock-in-methods \
  -H "Authorization: Bearer {token}"
```

## Database Migration

Two migrations were created:

1. **add_allowed_clock_in_methods_to_employee_details_table**
   - Adds `allowed_clock_in_methods` JSON column to `employee_details` table

2. **add_clock_in_method_to_attendance_table**
   - Adds `clock_in_method` string column to `attendances` table
   - Adds `clock_out_method` string column to `attendances` table

## Validation Rules

**clock_in_method** and **clock_out_method**:
- Type: string
- Allowed values: `web`, `mobile`, `desktop`, `qr_scan`
- Nullable in database

**allowed_methods** (when updating):
- Type: array
- Required if updating
- Each element must be: `web`, `mobile`, `desktop`, or `qr_scan`

## Error Handling

### Method Not Allowed
```json
{
    "status": "error",
    "message": "Clock-in method xyz is not allowed. Allowed methods: web, mobile",
    "allowed_methods": ["web", "mobile"],
    "status_code": 422
}
```

### Invalid Method Format
```json
{
    "status": "error",
    "message": "The clock in method field must be one of: web, mobile, desktop, qr_scan."
}
```

### Employee Details Not Found
```json
{
    "status": "success",
    "message": "Clock-in methods updated successfully",
    "data": {
        "allowed_methods": ["web", "mobile"]
    }
}
```
(Employee details are auto-created if needed)

## Feature Characteristics

✅ **Multi-Select**: Choose one or multiple methods per employee  
✅ **Granular Control**: Admin can set restrictions per employee  
✅ **Audit Trail**: Method used is recorded in attendance records  
✅ **No Breaking Changes**: Fully backward compatible  
✅ **Flexible**: No configuration needed for unrestricted access  
✅ **Clear Errors**: Users get helpful error messages when using disallowed methods  

## Testing the Feature

### Test 1: Old API Calls Still Work
```bash
# Should succeed with default method 'web'
curl -X POST https://api.example.com/api/attendance/clock-in \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "working_from": "office"
  }'
```

### Test 2: No Restrictions by Default
```bash
# Set allowed methods
curl -X POST https://api.example.com/api/attendance/clock-in-methods \
  -H "Authorization: Bearer {token}" \
  -d '{"allowed_methods": []}'

# Clock-in should succeed (empty array = no restrictions)
curl -X POST https://api.example.com/api/attendance/clock-in \
  -H "Authorization: Bearer {token}" \
  -d '{"clock_in_method": "any_value"}'
```

### Test 3: Method Validation Works
```bash
# Set allowed methods
curl -X POST https://api.example.com/api/attendance/clock-in-methods \
  -H "Authorization: Bearer {token}" \
  -d '{"allowed_methods": ["web"]}'

# Try to clock-in with disallowed method
curl -X POST https://api.example.com/api/attendance/clock-in \
  -H "Authorization: Bearer {token}" \
  -d '{"clock_in_method": "mobile"}'

# Should return 422 error
```
