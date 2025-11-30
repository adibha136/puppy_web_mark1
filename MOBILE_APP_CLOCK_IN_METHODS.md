# Mobile App - Clock-In Methods Implementation Guide

## Overview

The system now supports restricting clock-in/out methods per employee. Mobile apps must implement validation to ensure only allowed methods can clock in/out.

---

## API Endpoints

### 1. Get Allowed Clock-In Methods

**Endpoint:** `GET /api/attendance/clock-in-methods`

**Authentication:** Bearer Token (Required)

**Description:** Retrieve the current user's allowed clock-in methods.

**Response (Success):**
```json
{
    "status": "success",
    "data": {
        "allowed_methods": ["mobile", "qr_scan"],
        "available_methods": ["web", "mobile", "desktop", "qr_scan"]
    }
}
```

**Response (Error):**
```json
{
    "status": "error",
    "message": "Failed to get clock-in methods: {error_message}"
}
```

---

### 2. Clock-In with Method Validation

**Endpoint:** `POST /api/attendance/clock-in`

**Authentication:** Bearer Token (Required)

**Request Body:**
```json
{
    "clock_in_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090",
    "location_id": null
}
```

**Parameters:**
- `clock_in_method` (string, optional): Clock-in method - `web`, `mobile`, `desktop`, `qr_scan`. Defaults to `web` if not provided.
- `working_from` (string, optional): Where employee is working - `office`, `home`, `other`
- `work_from_type` (string, optional): Type of work location
- `latitude` (string, optional): GPS latitude for location-based check
- `longitude` (string, optional): GPS longitude for location-based check
- `location_id` (integer, optional): Company location ID

**Response (Success - 200):**
```json
{
    "status": "success",
    "message": "Clock-in Successfully",
    "data": {
        "id": 123,
        "user_id": 5,
        "clock_in_time": "2025-11-30 14:30:00",
        "clock_in_method": "mobile",
        "status": "present",
        "working_from": "office"
    }
}
```

**Response (Method Not Allowed - 422):**
```json
{
    "status": "error",
    "message": "Clock-in method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```

**Response (Other Errors - 422):**
```json
{
    "status": "error",
    "message": "Not an authorized device / Not a valid location / etc"
}
```

---

### 3. Clock-Out with Method Validation

**Endpoint:** `POST /api/attendance/clock-out`

**Authentication:** Bearer Token (Required)

**Request Body:**
```json
{
    "id": 123,
    "clock_out_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090",
    "location_id": null
}
```

**Parameters:**
- `id` (integer, required): Attendance record ID
- `clock_out_method` (string, optional): Clock-out method - `web`, `mobile`, `desktop`, `qr_scan`. Defaults to `web` if not provided.
- `working_from` (string, optional): Where employee is working
- `work_from_type` (string, optional): Type of work location
- `latitude` (string, optional): GPS latitude for location-based check
- `longitude` (string, optional): GPS longitude for location-based check
- `location_id` (integer, optional): Company location ID

**Response (Success - 200):**
```json
{
    "status": "success",
    "message": "Clock-out Successfully",
    "data": {
        "id": 123,
        "user_id": 5,
        "clock_in_time": "2025-11-30 14:00:00",
        "clock_out_time": "2025-11-30 18:30:00",
        "clock_in_method": "mobile",
        "clock_out_method": "mobile",
        "total_hours": "4:30"
    }
}
```

**Response (Method Not Allowed - 422):**
```json
{
    "status": "error",
    "message": "Clock-out method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```

---

## Mobile App Implementation Steps

### Step 1: Check Allowed Methods on App Launch

When user opens the attendance/clock-in screen, fetch allowed methods first:

```javascript
// Pseudo code for mobile app (React Native / Flutter)

async function initClockInScreen() {
    try {
        const response = await fetch('https://api.puppy.renacto.com/api/attendance/clock-in-methods', {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${authToken}`,
                'Content-Type': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            const allowedMethods = data.data.allowed_methods;
            
            // If empty array, all methods are allowed
            if (allowedMethods.length === 0) {
                showMessage('All clock-in methods are allowed');
            } else {
                showMessage(`Allowed methods: ${allowedMethods.join(', ')}`);
            }
            
            // Store for later use
            storeAllowedMethods(allowedMethods);
        }
    } catch (error) {
        showError('Failed to fetch clock-in methods');
    }
}
```

### Step 2: Validate Before Clock-In

Before allowing user to clock in, verify the selected method is allowed:

```javascript
// Pseudo code for mobile app

async function handleClockIn(selectedMethod = 'mobile') {
    try {
        // Get stored allowed methods
        const allowedMethods = getStoredAllowedMethods();
        
        // Check if method is allowed
        if (allowedMethods.length > 0 && !allowedMethods.includes(selectedMethod)) {
            showError(
                `Clock-in via ${selectedMethod} is not allowed.\n` +
                `Allowed methods: ${allowedMethods.join(', ')}`
            );
            return;
        }
        
        // Get GPS location
        const location = await getCurrentLocation();
        
        // Perform clock-in
        const response = await fetch('https://api.puppy.renacto.com/api/attendance/clock-in', {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${authToken}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                clock_in_method: selectedMethod,
                working_from: 'office',
                work_from_type: 'office',
                latitude: location.latitude.toString(),
                longitude: location.longitude.toString()
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showSuccess('Clocked in successfully');
            storeAttendanceRecord(data.data);
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError('Clock-in failed: ' + error.message);
    }
}
```

### Step 3: Validate Before Clock-Out

Before allowing user to clock out, verify the selected method is allowed:

```javascript
// Pseudo code for mobile app

async function handleClockOut(attendanceId, selectedMethod = 'mobile') {
    try {
        // Get stored allowed methods
        const allowedMethods = getStoredAllowedMethods();
        
        // Check if method is allowed
        if (allowedMethods.length > 0 && !allowedMethods.includes(selectedMethod)) {
            showError(
                `Clock-out via ${selectedMethod} is not allowed.\n` +
                `Allowed methods: ${allowedMethods.join(', ')}`
            );
            return;
        }
        
        // Get GPS location
        const location = await getCurrentLocation();
        
        // Perform clock-out
        const response = await fetch('https://api.puppy.renacto.com/api/attendance/clock-out', {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${authToken}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: attendanceId,
                clock_out_method: selectedMethod,
                working_from: 'office',
                work_from_type: 'office',
                latitude: location.latitude.toString(),
                longitude: location.longitude.toString()
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showSuccess('Clocked out successfully');
            clearAttendanceRecord(attendanceId);
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError('Clock-out failed: ' + error.message);
    }
}
```

### Step 4: UI Implementation

**Disable unavailable methods:**

```javascript
// Pseudo code for UI rendering

function renderClockInButton() {
    const allowedMethods = getStoredAllowedMethods();
    
    // If no restriction, all methods available
    if (allowedMethods.length === 0) {
        return (
            <View>
                <Button 
                    title="Clock-In (Mobile)" 
                    onPress={() => handleClockIn('mobile')}
                    disabled={false}
                />
                <Button 
                    title="Clock-In (QR Scan)" 
                    onPress={() => handleClockIn('qr_scan')}
                    disabled={false}
                />
                <Button 
                    title="Clock-In (Desktop)" 
                    onPress={() => handleClockIn('desktop')}
                    disabled={false}
                />
            </View>
        );
    }
    
    // If restriction exists, disable unavailable methods
    return (
        <View>
            <Button 
                title="Clock-In (Mobile)" 
                onPress={() => handleClockIn('mobile')}
                disabled={!allowedMethods.includes('mobile')}
                style={{opacity: allowedMethods.includes('mobile') ? 1 : 0.5}}
            />
            <Button 
                title="Clock-In (QR Scan)" 
                onPress={() => handleClockIn('qr_scan')}
                disabled={!allowedMethods.includes('qr_scan')}
                style={{opacity: allowedMethods.includes('qr_scan') ? 1 : 0.5}}
            />
            <Button 
                title="Clock-In (Desktop)" 
                onPress={() => handleClockIn('desktop')}
                disabled={!allowedMethods.includes('desktop')}
                style={{opacity: allowedMethods.includes('desktop') ? 1 : 0.5}}
            />
        </View>
    );
}
```

---

## Error Handling

### Common Error Responses

**1. Method Not Allowed (422)**
```json
{
    "status": "error",
    "message": "Clock-in method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```
**Action:** Show error message and display allowed methods to user.

**2. Invalid Location (422)**
```json
{
    "status": "error",
    "message": "Not a valid location"
}
```
**Action:** Request user to enable GPS and try again.

**3. Unauthorized Device (422)**
```json
{
    "status": "error",
    "message": "Not an authorised device"
}
```
**Action:** Show message that device IP is not whitelisted.

**4. Server Error (500)**
```json
{
    "status": "error",
    "message": "Internal server error"
}
```
**Action:** Show generic error and suggest retry.

---

## Best Practices

1. **Cache allowed methods**: Store allowed methods locally to reduce API calls.
2. **Refresh on app resume**: Fetch updated methods when app resumes from background.
3. **Handle offline mode**: If offline, use cached methods; if not cached, show error.
4. **Show disabled methods**: Visually disable unavailable methods (greyed out / opacity).
5. **Provide user feedback**: Show clear messages about restrictions.
6. **Log failed attempts**: Track failed clock-in attempts for debugging.

---

## Testing

### Test Cases

```
Test 1: Employee with no restrictions
- Expected: All methods available
- Result: Clock-in succeeds with any method

Test 2: Employee with "Mobile" only
- Expected: Web/Desktop/QR blocked, Mobile allowed
- Result: Clock-in fails for web, succeeds for mobile

Test 3: Employee with multiple methods
- Expected: Only selected methods available
- Result: Clock-in succeeds for allowed methods only

Test 4: Get methods API
- Expected: Returns allowed_methods array
- Result: Array contains correct methods

Test 5: Offline scenario
- Expected: Use cached methods or show error
- Result: App handles gracefully
```

---

## Constants

Available clock-in methods:
- `web` - Web application
- `mobile` - Mobile application
- `desktop` - Desktop application
- `qr_scan` - QR code scan

---

## Support

For API issues or clarifications, refer to:
- API Documentation: `/CLOCK_IN_METHODS_FEATURE.md`
- Web UI Guide: `/WEB_UI_CLOCK_IN_METHODS.md`
