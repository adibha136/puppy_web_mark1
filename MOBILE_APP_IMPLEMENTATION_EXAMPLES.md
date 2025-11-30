# Mobile App - Implementation Examples

## Scenario 1: Basic Clock-In/Out Flow

### Employee with restrictions: Only "Mobile" allowed

```
User Opens App
    ↓
Fetch Allowed Methods: GET /api/attendance/clock-in-methods
Response: {"allowed_methods": ["mobile"]}
    ↓
Display Clock-In Screen
    ├─ "Clock-In (Mobile)" ✅ ENABLED
    ├─ "Clock-In (Web)" ❌ DISABLED
    ├─ "Clock-In (Desktop)" ❌ DISABLED
    └─ "Clock-In (QR Scan)" ❌ DISABLED
    ↓
User Clicks "Clock-In (Mobile)"
    ↓
POST /api/attendance/clock-in
{
    "clock_in_method": "mobile",
    "latitude": "28.6139",
    "longitude": "77.2090",
    "working_from": "office"
}
    ↓
✅ Success: "Clocked in at 9:30 AM"
    ↓
Store attendance ID for clock-out
```

---

## Scenario 2: Error Handling - Method Not Allowed

### Employee with restrictions attempts unauthorized method

```
User Opens App
    ↓
Fetch Allowed Methods: GET /api/attendance/clock-in-methods
Response: {"allowed_methods": ["qr_scan"]}
    ↓
Display Clock-In Screen
    ├─ "Clock-In (Mobile)" ❌ DISABLED
    ├─ "Clock-In (Web)" ❌ DISABLED
    ├─ "Clock-In (Desktop)" ❌ DISABLED
    └─ "Clock-In (QR Scan)" ✅ ENABLED
    ↓
User (through code/bug) tries: POST /api/attendance/clock-in
{
    "clock_in_method": "mobile",  // NOT ALLOWED!
    "latitude": "28.6139",
    "longitude": "77.2090"
}
    ↓
❌ Error Response (422):
{
    "status": "error",
    "message": "Clock-in method mobile is not allowed. Allowed methods: qr_scan",
    "allowed_methods": ["qr_scan"]
}
    ↓
Show Error: "Clock-in via Mobile is not allowed"
Show Info: "You can only use: QR Scan"
```

---

## Scenario 3: Multiple Methods Allowed

### Employee allowed to use Web or Mobile

```
Setup: Employee restrictions = ["web", "mobile"]
    ↓
Fetch Allowed Methods: GET /api/attendance/clock-in-methods
Response: {"allowed_methods": ["web", "mobile"]}
    ↓
Display Clock-In Screen
    ├─ "Clock-In (Mobile)" ✅ ENABLED
    ├─ "Clock-In (Web)" ✅ ENABLED
    ├─ "Clock-In (Desktop)" ❌ DISABLED
    └─ "Clock-In (QR Scan)" ❌ DISABLED
    ↓
User Clicks "Clock-In (Web)"
    ↓
POST /api/attendance/clock-in
{
    "clock_in_method": "web",
    "latitude": "28.6139",
    "longitude": "77.2090",
    "working_from": "office"
}
    ↓
✅ Success: Clocked in via Web at 9:30 AM
```

---

## Scenario 4: No Restrictions (Backward Compatibility)

### Employee has no clock-in method restrictions

```
Setup: Employee restrictions = [] (empty)
    ↓
Fetch Allowed Methods: GET /api/attendance/clock-in-methods
Response: {"allowed_methods": []}  // Empty = All allowed
    ↓
Display Clock-In Screen
    ├─ "Clock-In (Mobile)" ✅ ENABLED
    ├─ "Clock-In (Web)" ✅ ENABLED
    ├─ "Clock-In (Desktop)" ✅ ENABLED
    └─ "Clock-In (QR Scan)" ✅ ENABLED
    ↓
User can choose any method
    ↓
POST /api/attendance/clock-in with any clock_in_method
    ↓
✅ Success for all methods
```

---

## Scenario 5: Offline Handling

### Mobile app in offline mode

```
App Starts
    ↓
Try GET /api/attendance/clock-in-methods
    ↓
❌ No Internet Connection
    ↓
Check Local Cache
    ├─ If cached methods exist:
    │   └─ Use cached allowed methods for UI
    ├─ If no cache:
    │   └─ Show error: "Cannot reach server. Please check internet."
    ↓
If cache exists, allow user to attempt clock-in
    ↓
Try POST /api/attendance/clock-in
    ↓
❌ No Internet
    ↓
Queue request in local storage
    ↓
Show: "Request queued. Will sync when online."
    ↓
When internet restored
    ↓
Retry queued request
```

---

## Code Implementation: React Native

### Complete Clock-In Flow Component

```javascript
import React, { useState, useEffect } from 'react';
import { View, Button, Alert, ActivityIndicator, FlatList } from 'react-native';
import * as Location from 'expo-location';
import AsyncStorage from '@react-native-async-storage/async-storage';

const ClockInScreen = ({ authToken }) => {
    const [allowedMethods, setAllowedMethods] = useState([]);
    const [loading, setLoading] = useState(true);
    const [clocking, setClocking] = useState(false);
    const API_URL = 'https://puppy.renacto.com/api';

    // Fetch allowed methods on component mount
    useEffect(() => {
        fetchAllowedMethods();
    }, []);

    const fetchAllowedMethods = async () => {
        try {
            setLoading(true);
            
            const response = await fetch(
                `${API_URL}/attendance/clock-in-methods`,
                {
                    headers: { 
                        'Authorization': `Bearer ${authToken}`,
                        'Content-Type': 'application/json'
                    }
                }
            );

            const data = await response.json();

            if (data.status === 'success') {
                const methods = data.data.allowed_methods;
                setAllowedMethods(methods);
                // Cache for offline use
                await AsyncStorage.setItem('allowedMethods', JSON.stringify(methods));
            } else {
                Alert.alert('Error', data.message);
            }
        } catch (error) {
            // Try to use cached methods if offline
            const cached = await AsyncStorage.getItem('allowedMethods');
            if (cached) {
                setAllowedMethods(JSON.parse(cached));
                Alert.alert('Offline', 'Using cached methods');
            } else {
                Alert.alert('Error', 'Failed to fetch methods: ' + error.message);
            }
        } finally {
            setLoading(false);
        }
    };

    const getCurrentLocation = async () => {
        try {
            const { status } = await Location.requestForegroundPermissionsAsync();
            if (status !== 'granted') {
                Alert.alert('Permission Denied', 'Location permission required');
                return null;
            }

            const location = await Location.getCurrentPositionAsync({});
            return {
                latitude: location.coords.latitude,
                longitude: location.coords.longitude
            };
        } catch (error) {
            Alert.alert('Error', 'Failed to get location: ' + error.message);
            return null;
        }
    };

    const handleClockIn = async (method) => {
        try {
            // Validate method is allowed
            if (allowedMethods.length > 0 && !allowedMethods.includes(method)) {
                Alert.alert(
                    'Not Allowed',
                    `Clock-in via ${method} is not allowed.\nAllowed methods: ${allowedMethods.join(', ')}`
                );
                return;
            }

            setClocking(true);
            const location = await getCurrentLocation();

            if (!location) {
                return;
            }

            const response = await fetch(`${API_URL}/attendance/clock-in`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${authToken}`,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    clock_in_method: method,
                    latitude: location.latitude.toString(),
                    longitude: location.longitude.toString(),
                    working_from: 'office',
                    work_from_type: 'office'
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                Alert.alert(
                    'Success',
                    `Clocked in at ${new Date().toLocaleTimeString()}`
                );
                // Store attendance ID for clock-out
                await AsyncStorage.setItem('currentAttendanceId', data.data.id.toString());
            } else {
                Alert.alert('Error', data.message);
            }
        } catch (error) {
            Alert.alert('Error', error.message);
        } finally {
            setClocking(false);
        }
    };

    const isMethodAllowed = (method) => {
        // If no restrictions, all methods allowed
        if (allowedMethods.length === 0) return true;
        // Otherwise, check if method is in allowed list
        return allowedMethods.includes(method);
    };

    const methods = [
        { id: 'mobile', label: 'Clock-In (Mobile)' },
        { id: 'web', label: 'Clock-In (Web)' },
        { id: 'desktop', label: 'Clock-In (Desktop)' },
        { id: 'qr_scan', label: 'Clock-In (QR Scan)' }
    ];

    if (loading) {
        return <ActivityIndicator size="large" />;
    }

    return (
        <View style={{ padding: 20 }}>
            <FlatList
                data={methods}
                keyExtractor={(item) => item.id}
                renderItem={({ item }) => (
                    <Button
                        title={item.label}
                        onPress={() => handleClockIn(item.id)}
                        disabled={!isMethodAllowed(item.id) || clocking}
                        color={isMethodAllowed(item.id) ? '#007bff' : '#ccc'}
                    />
                )}
            />

            {allowedMethods.length > 0 && (
                <View style={{ marginTop: 20, padding: 10, backgroundColor: '#f0f7ff' }}>
                    <Text>Allowed methods: {allowedMethods.join(', ')}</Text>
                </View>
            )}
        </View>
    );
};

export default ClockInScreen;
```

---

## Code Implementation: Flutter

### Complete Clock-In Flow Widget

```dart
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:geolocator/geolocator.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';

class ClockInScreen extends StatefulWidget {
    final String authToken;

    ClockInScreen({required this.authToken});

    @override
    _ClockInScreenState createState() => _ClockInScreenState();
}

class _ClockInScreenState extends State<ClockInScreen> {
    List<String> allowedMethods = [];
    bool loading = true;
    bool clocking = false;
    final String apiUrl = 'https://puppy.renacto.com/api';

    @override
    void initState() {
        super.initState();
        _fetchAllowedMethods();
    }

    Future<void> _fetchAllowedMethods() async {
        try {
            setState(() => loading = true);

            final response = await http.get(
                Uri.parse('$apiUrl/attendance/clock-in-methods'),
                headers: {
                    'Authorization': 'Bearer ${widget.authToken}',
                    'Content-Type': 'application/json'
                }
            ).timeout(Duration(seconds: 10));

            final data = jsonDecode(response.body);

            if (data['status'] == 'success') {
                final methods = List<String>.from(data['data']['allowed_methods']);
                setState(() => allowedMethods = methods);
                
                // Cache for offline
                final prefs = await SharedPreferences.getInstance();
                await prefs.setStringList('allowedMethods', methods);
            } else {
                _showError('Error', data['message']);
            }
        } catch (e) {
            // Try to load from cache if offline
            final prefs = await SharedPreferences.getInstance();
            final cached = prefs.getStringList('allowedMethods');
            
            if (cached != null) {
                setState(() => allowedMethods = cached);
                _showError('Offline', 'Using cached methods');
            } else {
                _showError('Error', 'Failed to fetch methods: ${e.toString()}');
            }
        } finally {
            setState(() => loading = false);
        }
    }

    Future<Position?> _getCurrentLocation() async {
        try {
            LocationPermission permission = await Geolocator.checkPermission();
            if (permission == LocationPermission.denied) {
                permission = await Geolocator.requestPermission();
            }

            if (permission == LocationPermission.deniedForever) {
                _showError('Permission Denied', 'Location permission required');
                return null;
            }

            return await Geolocator.getCurrentPosition(
                desiredAccuracy: LocationAccuracy.best
            );
        } catch (e) {
            _showError('Error', 'Failed to get location: ${e.toString()}');
            return null;
        }
    }

    Future<void> _handleClockIn(String method) async {
        try {
            // Validate method is allowed
            if (allowedMethods.isNotEmpty && !allowedMethods.contains(method)) {
                _showError(
                    'Not Allowed',
                    'Clock-in via $method is not allowed.\nAllowed: ${allowedMethods.join(", ")}'
                );
                return;
            }

            setState(() => clocking = true);
            
            final location = await _getCurrentLocation();
            if (location == null) return;

            final response = await http.post(
                Uri.parse('$apiUrl/attendance/clock-in'),
                headers: {
                    'Authorization': 'Bearer ${widget.authToken}',
                    'Content-Type': 'application/json'
                },
                body: jsonEncode({
                    'clock_in_method': method,
                    'latitude': location.latitude.toString(),
                    'longitude': location.longitude.toString(),
                    'working_from': 'office',
                    'work_from_type': 'office'
                })
            ).timeout(Duration(seconds: 30));

            final data = jsonDecode(response.body);

            if (data['status'] == 'success') {
                // Store attendance ID for clock-out
                final prefs = await SharedPreferences.getInstance();
                await prefs.setInt('currentAttendanceId', data['data']['id']);
                
                _showSuccess('Success', 'Clocked in successfully');
            } else {
                _showError('Error', data['message']);
            }
        } catch (e) {
            _showError('Error', e.toString());
        } finally {
            setState(() => clocking = false);
        }
    }

    bool _isMethodAllowed(String method) {
        if (allowedMethods.isEmpty) return true;
        return allowedMethods.contains(method);
    }

    void _showError(String title, String message) {
        showDialog(
            context: context,
            builder: (context) => AlertDialog(
                title: Text(title),
                content: Text(message),
                actions: [
                    TextButton(
                        onPressed: () => Navigator.pop(context),
                        child: Text('OK')
                    )
                ],
            )
        );
    }

    void _showSuccess(String title, String message) {
        ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('$title: $message'))
        );
    }

    @override
    Widget build(BuildContext context) {
        if (loading) {
            return Center(child: CircularProgressIndicator());
        }

        final methods = [
            ('mobile', 'Clock-In (Mobile)'),
            ('web', 'Clock-In (Web)'),
            ('desktop', 'Clock-In (Desktop)'),
            ('qr_scan', 'Clock-In (QR Scan)')
        ];

        return Scaffold(
            appBar: AppBar(title: Text('Clock-In')),
            body: Column(
                children: [
                    Expanded(
                        child: ListView.builder(
                            itemCount: methods.length,
                            itemBuilder: (context, index) {
                                final (methodId, label) = methods[index];
                                final allowed = _isMethodAllowed(methodId);

                                return Padding(
                                    padding: EdgeInsets.all(8),
                                    child: ElevatedButton(
                                        onPressed: allowed && !clocking
                                            ? () => _handleClockIn(methodId)
                                            : null,
                                        child: Text(label),
                                        style: ElevatedButton.styleFrom(
                                            backgroundColor: allowed
                                                ? Colors.blue
                                                : Colors.grey,
                                        )
                                    )
                                );
                            }
                        )
                    ),
                    if (allowedMethods.isNotEmpty)
                        Container(
                            padding: EdgeInsets.all(16),
                            color: Colors.blue.shade50,
                            child: Text(
                                'Allowed methods: ${allowedMethods.join(", ")}',
                                style: TextStyle(color: Colors.blue.shade900)
                            )
                        )
                ]
            )
        );
    }
}
```

---

## Testing Scenarios

### Test 1: Verify Allowed Methods Fetching
```
Expected: API returns correct allowed methods
Steps:
1. Open app
2. Verify GET /api/attendance/clock-in-methods succeeds
3. Verify response contains allowed_methods array
Result: ✅ PASS if correct methods displayed
```

### Test 2: Verify Method Restriction
```
Expected: Clock-in blocked for non-allowed method
Steps:
1. Setup employee with ["mobile"] only
2. Try to clock-in with method="web"
3. Verify API returns 422 error
Result: ✅ PASS if error shown to user
```

### Test 3: Verify UI Disabling
```
Expected: Non-allowed methods are disabled in UI
Steps:
1. Setup employee with ["mobile"] only
2. Open app
3. Verify only "Mobile" button is enabled
4. Verify other buttons are disabled/greyed
Result: ✅ PASS if UI reflects restrictions
```

### Test 4: Verify Offline Caching
```
Expected: App works offline with cached methods
Steps:
1. Open app (online) - methods cached
2. Go offline
3. Try to clock-in
4. Verify it uses cached methods
Result: ✅ PASS if offline mode works
```

---

## Troubleshooting

### Issue: "Failed to decode response"
- Check if API URL is correct
- Verify authentication token is valid
- Check network connectivity

### Issue: "Method not allowed" error on valid method
- Verify allowed methods were fetched correctly
- Check if employee restrictions were updated
- Try refreshing allowed methods

### Issue: Location not found
- Check if location permission is granted
- Verify GPS is enabled
- Check if device is in location service area

### Issue: Offline mode not working
- Ensure app has permission to access local storage
- Verify SharedPreferences/AsyncStorage is working
- Check if methods were cached before going offline
