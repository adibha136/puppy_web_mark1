# Mobile App - Clock-In Methods API Quick Reference

## Base URL
```
https://puppy.renacto.com/api
```

---

## Authentication
All endpoints require Bearer token authentication:
```
Authorization: Bearer YOUR_ACCESS_TOKEN
Content-Type: application/json
```

---

## API Endpoints

### 1️⃣ Get Allowed Clock-In Methods
**Check which methods are allowed for the logged-in employee**

```
GET /attendance/clock-in-methods
```

**cURL Example:**
```bash
curl -X GET "https://puppy.renacto.com/api/attendance/clock-in-methods" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

**Response:**
```json
{
    "status": "success",
    "data": {
        "allowed_methods": ["mobile", "qr_scan"],
        "available_methods": ["web", "mobile", "desktop", "qr_scan"]
    }
}
```

---

### 2️⃣ Clock-In
**Clock in the employee**

```
POST /attendance/clock-in
```

**Request Body:**
```json
{
    "clock_in_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090"
}
```

**cURL Example:**
```bash
curl -X POST "https://puppy.renacto.com/api/attendance/clock-in" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "clock_in_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090"
  }'
```

**Success Response (200):**
```json
{
    "status": "success",
    "message": "Clock-in Successfully",
    "data": {
        "id": 123,
        "user_id": 5,
        "clock_in_time": "2025-11-30 14:30:00",
        "clock_in_method": "mobile",
        "status": "present"
    }
}
```

**Error Response (422) - Method Not Allowed:**
```json
{
    "status": "error",
    "message": "Clock-in method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```

---

### 3️⃣ Clock-Out
**Clock out the employee**

```
POST /attendance/clock-out
```

**Request Body:**
```json
{
    "id": 123,
    "clock_out_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090"
}
```

**cURL Example:**
```bash
curl -X POST "https://puppy.renacto.com/api/attendance/clock-out" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "id": 123,
    "clock_out_method": "mobile",
    "working_from": "office",
    "work_from_type": "office",
    "latitude": "28.6139",
    "longitude": "77.2090"
  }'
```

**Success Response (200):**
```json
{
    "status": "success",
    "message": "Clock-out Successfully",
    "data": {
        "id": 123,
        "clock_in_time": "2025-11-30 14:00:00",
        "clock_out_time": "2025-11-30 18:30:00",
        "clock_in_method": "mobile",
        "clock_out_method": "mobile"
    }
}
```

**Error Response (422) - Method Not Allowed:**
```json
{
    "status": "error",
    "message": "Clock-out method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```

---

## Request Parameters

### Clock-In & Clock-Out Parameters

| Parameter | Type | Required | Values | Default | Description |
|-----------|------|----------|--------|---------|-------------|
| `clock_in_method` | string | No | web, mobile, desktop, qr_scan | web | Method used for clocking in |
| `clock_out_method` | string | No | web, mobile, desktop, qr_scan | web | Method used for clocking out |
| `working_from` | string | No | office, remote, home | office | Work location type |
| `work_from_type` | string | No | office, remote, home | office | Work location type (alternate) |
| `latitude` | number | No | -90 to 90 | - | GPS latitude for location check |
| `longitude` | number | No | -180 to 180 | - | GPS longitude for location check |
| `location_id` | integer | No | - | - | Company address location ID |
| `id` | integer | Yes (Clock-out only) | - | - | Attendance record ID |

---

## HTTP Status Codes

| Code | Meaning | When |
|------|---------|------|
| 200 | Success | Clock-in/out successful |
| 422 | Validation Error | Method not allowed, invalid location, unauthorized device |
| 500 | Server Error | Internal server error |

---

## Validation Error Messages

```json
{
    "status": "error",
    "message": "Clock-in method mobile is not allowed. Allowed methods: web, desktop",
    "allowed_methods": ["web", "desktop"]
}
```

When you get this error:
1. Extract `allowed_methods` from response
2. Only allow user to use those methods
3. Show message: "You can only clock-in using: web, desktop"

---

## Implementation Workflow

### Recommended Flow:

```
1. User opens app
   ↓
2. GET /attendance/clock-in-methods
   ↓
3. Store allowed_methods locally
   ↓
4. Disable buttons for non-allowed methods
   ↓
5. User clicks "Clock-In (Mobile)"
   ↓
6. POST /attendance/clock-in (clock_in_method: "mobile")
   ↓
7. Handle response (success/error)
   ↓
8. Show confirmation or error message
```

---

## Code Examples

### React Native
```javascript
// Get allowed methods
const getClockInMethods = async (token) => {
    try {
        const response = await fetch(
            'https://puppy.renacto.com/api/attendance/clock-in-methods',
            {
                headers: { Authorization: `Bearer ${token}` }
            }
        );
        return await response.json();
    } catch (error) {
        console.error('Error:', error);
    }
};

// Clock-in
const clockIn = async (token, method = 'mobile') => {
    try {
        const location = await getCurrentLocation();
        
        const response = await fetch(
            'https://puppy.renacto.com/api/attendance/clock-in',
            {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    clock_in_method: method,
                    latitude: location.latitude.toString(),
                    longitude: location.longitude.toString(),
                    working_from: 'office'
                })
            }
        );
        
        const data = await response.json();
        
        if (data.status === 'success') {
            Alert.alert('Success', 'Clocked in successfully');
        } else {
            Alert.alert('Error', data.message);
        }
        
        return data;
    } catch (error) {
        Alert.alert('Error', error.message);
    }
};
```

### Flutter (Dart)
```dart
import 'package:http/http.dart' as http;
import 'dart:convert';

// Get allowed methods
Future<Map> getClockInMethods(String token) async {
    final response = await http.get(
        Uri.parse('https://puppy.renacto.com/api/attendance/clock-in-methods'),
        headers: {'Authorization': 'Bearer $token'}
    );
    
    if (response.statusCode == 200) {
        return jsonDecode(response.body);
    } else {
        throw Exception('Failed to load methods');
    }
}

// Clock-in
Future<Map> clockIn(String token, String method) async {
    // Get location
    // ...
    
    final response = await http.post(
        Uri.parse('https://puppy.renacto.com/api/attendance/clock-in'),
        headers: {
            'Authorization': 'Bearer $token',
            'Content-Type': 'application/json'
        },
        body: jsonEncode({
            'clock_in_method': method,
            'latitude': latitude,
            'longitude': longitude,
            'working_from': 'office'
        })
    );
    
    if (response.statusCode == 200) {
        return jsonDecode(response.body);
    } else {
        throw Exception('Clock-in failed');
    }
}
```

---

## Common Issues & Solutions

### Issue 1: "Clock-in method mobile is not allowed"
**Solution:** 
- Get allowed methods via API
- Only show/enable allowed methods
- Show user which methods are available

### Issue 2: "Not an authorized device"
**Solution:**
- IP whitelist is enabled
- Contact admin to add device IP
- Or disable IP check in attendance settings

### Issue 3: "Not a valid location"
**Solution:**
- Location radius check is enabled
- Enable GPS/Location permission in app
- Ensure you're within allowed radius

---

## Testing Checklist

- [ ] API returns correct allowed methods
- [ ] Clock-in fails for non-allowed method
- [ ] Clock-in succeeds for allowed method
- [ ] Clock-out fails for non-allowed method
- [ ] Clock-out succeeds for allowed method
- [ ] Location validation works
- [ ] GPS coordinates are accurate
- [ ] Error messages are clear
