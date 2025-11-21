# Geo-Location Based Timer Control Implementation

## Overview

This implementation restricts timer operations (start, stop, resume, pause) to users within a 50-meter radius of a designated project location. The system continuously monitors user location and automatically disables timer controls when users move outside the allowed area.

## Core Components

### 1. Location State Management
```javascript
const geoTimerState = {
  // Project location (set by admin/manager)
  projectLocation: {
    latitude: null,
    longitude: null,
    address: null
  },
  
  // Current user location
  userLocation: {
    latitude: null,
    longitude: null,
    accuracy: null,
    timestamp: null
  },
  
  // Geo restrictions
  allowedRadius: 50, // meters
  isWithinRadius: false,
  isLocationEnabled: false,
  locationPermissionGranted: false,
  
  // Timer controls state
  timerControlsEnabled: false,
  lastLocationCheck: null,
  locationCheckInterval: 10000 // 10 seconds
};
```

### 2. Distance Calculation
```javascript
/**
 * Calculate distance between two coordinates using Haversine formula
 * @param {number} lat1 - Latitude of first point
 * @param {number} lon1 - Longitude of first point
 * @param {number} lat2 - Latitude of second point
 * @param {number} lon2 - Longitude of second point
 * @returns {number} Distance in meters
 */
function calculateDistance(lat1, lon1, lat2, lon2) {
  const R = 6371000; // Earth's radius in meters
  const dLat = toRadians(lat2 - lat1);
  const dLon = toRadians(lon2 - lon1);
  
  const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
    Math.sin(dLon / 2) * Math.sin(dLon / 2);
  
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  return R * c;
}

function toRadians(degrees) {
  return degrees * (Math.PI / 180);
}
```

### 3. Location Permission & Access
```javascript
/**
 * Request location permissions from user
 */
async function requestLocationPermission() {
  try {
    if (Platform.OS === 'ios') {
      const permission = await request(PERMISSIONS.IOS.LOCATION_WHEN_IN_USE);
      return permission === RESULTS.GRANTED;
    } else {
      const permission = await request(PERMISSIONS.ANDROID.ACCESS_FINE_LOCATION);
      return permission === RESULTS.GRANTED;
    }
  } catch (error) {
    console.error('Permission request failed:', error);
    return false;
  }
}

/**
 * Check if location services are enabled
 */
async function checkLocationEnabled() {
  try {
    const enabled = await Location.hasServicesEnabledAsync();
    geoTimerState.isLocationEnabled = enabled;
    return enabled;
  } catch (error) {
    console.error('Location check failed:', error);
    return false;
  }
}
```

### 4. Current Location Tracking
```javascript
/**
 * Get current user location
 */
async function getCurrentLocation() {
  try {
    const location = await Location.getCurrentPositionAsync({
      accuracy: Location.Accuracy.High,
      timeout: 10000,
      maximumAge: 5000
    });
    
    geoTimerState.userLocation = {
      latitude: location.coords.latitude,
      longitude: location.coords.longitude,
      accuracy: location.coords.accuracy,
      timestamp: Date.now()
    };
    
    return geoTimerState.userLocation;
  } catch (error) {
    console.error('Failed to get current location:', error);
    throw error;
  }
}

/**
 * Start continuous location monitoring
 */
function startLocationMonitoring() {
  return Location.watchPositionAsync(
    {
      accuracy: Location.Accuracy.High,
      timeInterval: geoTimerState.locationCheckInterval,
      distanceInterval: 5 // Update when user moves 5 meters
    },
    (location) => {
      updateUserLocation(location);
      checkLocationRadius();
    }
  );
}
```

### 5. Radius Validation
```javascript
/**
 * Check if user is within allowed radius of project location
 */
function checkLocationRadius() {
  if (!geoTimerState.projectLocation.latitude || !geoTimerState.userLocation.latitude) {
    geoTimerState.isWithinRadius = false;
    geoTimerState.timerControlsEnabled = false;
    return false;
  }
  
  const distance = calculateDistance(
    geoTimerState.userLocation.latitude,
    geoTimerState.userLocation.longitude,
    geoTimerState.projectLocation.latitude,
    geoTimerState.projectLocation.longitude
  );
  
  geoTimerState.isWithinRadius = distance <= geoTimerState.allowedRadius;
  geoTimerState.timerControlsEnabled = geoTimerState.isWithinRadius && 
                                      geoTimerState.isLocationEnabled && 
                                      geoTimerState.locationPermissionGranted;
  
  // Log location check for audit
  logLocationCheck(distance, geoTimerState.isWithinRadius);
  
  // Notify UI about control state change
  onTimerControlsStateChanged(geoTimerState.timerControlsEnabled);
  
  return geoTimerState.isWithinRadius;
}

/**
 * Log location check for audit trail
 */
function logLocationCheck(distance, withinRadius) {
  const logEntry = {
    timestamp: new Date().toISOString(),
    userLocation: geoTimerState.userLocation,
    projectLocation: geoTimerState.projectLocation,
    distance: Math.round(distance * 100) / 100, // Round to 2 decimal places
    withinRadius: withinRadius,
    allowedRadius: geoTimerState.allowedRadius
  };
  
  // Store in local storage or send to server
  storeLocationLog(logEntry);
}
```

### 6. Enhanced Timer Controls with Geo-Validation
```javascript
/**
 * Validate location before allowing timer operation
 */
function validateLocationForTimerOperation() {
  if (!geoTimerState.locationPermissionGranted) {
    throw new Error('Location permission required for timer operations');
  }
  
  if (!geoTimerState.isLocationEnabled) {
    throw new Error('Please enable location services to use timer');
  }
  
  if (!geoTimerState.isWithinRadius) {
    throw new Error(`You must be within ${geoTimerState.allowedRadius}m of the project location to control timer`);
  }
  
  return true;
}

/**
 * Enhanced timer start with location validation
 */
async function startTimerWithGeoValidation() {
  try {
    // Get fresh location before starting timer
    await getCurrentLocation();
    checkLocationRadius();
    
    // Validate location
    validateLocationForTimerOperation();
    
    // Start timer if validation passes
    startTimer();
    
    // Log timer start event
    logTimerEvent('START', geoTimerState.userLocation);
    
  } catch (error) {
    console.error('Failed to start timer:', error.message);
    showLocationError(error.message);
  }
}

/**
 * Enhanced timer pause with location validation
 */
async function pauseTimerWithGeoValidation() {
  try {
    validateLocationForTimerOperation();
    pauseTimer();
    logTimerEvent('PAUSE', geoTimerState.userLocation);
  } catch (error) {
    console.error('Failed to pause timer:', error.message);
    showLocationError(error.message);
  }
}

/**
 * Enhanced timer resume with location validation
 */
async function resumeTimerWithGeoValidation() {
  try {
    await getCurrentLocation();
    checkLocationRadius();
    validateLocationForTimerOperation();
    
    resumeTimer();
    logTimerEvent('RESUME', geoTimerState.userLocation);
  } catch (error) {
    console.error('Failed to resume timer:', error.message);
    showLocationError(error.message);
  }
}

/**
 * Enhanced timer stop with location validation
 */
async function stopTimerWithGeoValidation() {
  try {
    validateLocationForTimerOperation();
    stopTimer();
    logTimerEvent('STOP', geoTimerState.userLocation);
  } catch (error) {
    console.error('Failed to stop timer:', error.message);
    showLocationError(error.message);
  }
}
```

## React Native Implementation

### 1. Geo-Timer Hook
```javascript
import { useState, useEffect, useRef } from 'react';
import * as Location from 'expo-location';

function useGeoTimer() {
  const [geoState, setGeoState] = useState(geoTimerState);
  const [locationError, setLocationError] = useState(null);
  const locationWatcher = useRef();
  
  // Initialize geo-location system
  const initializeGeoLocation = async () => {
    try {
      // Request permissions
      const permissionGranted = await requestLocationPermission();
      setGeoState(prev => ({ 
        ...prev, 
        locationPermissionGranted: permissionGranted 
      }));
      
      if (!permissionGranted) {
        setLocationError('Location permission denied');
        return;
      }
      
      // Check if location services are enabled
      const locationEnabled = await checkLocationEnabled();
      if (!locationEnabled) {
        setLocationError('Location services disabled');
        return;
      }
      
      // Get initial location
      await getCurrentLocation();
      checkLocationRadius();
      
      // Start monitoring
      locationWatcher.current = await startLocationMonitoring();
      
    } catch (error) {
      setLocationError(error.message);
    }
  };
  
  // Set project location (called by admin/manager)
  const setProjectLocation = (latitude, longitude, address) => {
    setGeoState(prev => ({
      ...prev,
      projectLocation: { latitude, longitude, address }
    }));
    
    // Recheck radius with new project location
    if (geoState.userLocation.latitude) {
      checkLocationRadius();
    }
  };
  
  // Cleanup location monitoring
  useEffect(() => {
    return () => {
      if (locationWatcher.current) {
        locationWatcher.current.remove();
      }
    };
  }, []);
  
  return {
    geoState,
    locationError,
    setLocationError,
    initializeGeoLocation,
    setProjectLocation,
    startTimerWithGeo: startTimerWithGeoValidation,
    pauseTimerWithGeo: pauseTimerWithGeoValidation,
    resumeTimerWithGeo: resumeTimerWithGeoValidation,
    stopTimerWithGeo: stopTimerWithGeoValidation,
    checkLocationRadius,
    getCurrentLocation
  };
}
```

### 2. Geo-Timer Component
```javascript
import React, { useEffect, useState } from 'react';
import { View, Text, TouchableOpacity, Alert, StyleSheet } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

function GeoTimerComponent({ projectLocation }) {
  const {
    geoState,
    locationError,
    initializeGeoLocation,
    setProjectLocation,
    startTimerWithGeo,
    pauseTimerWithGeo,
    resumeTimerWithGeo,
    stopTimerWithGeo
  } = useGeoTimer();
  
  const [timer, setTimer] = useState({
    time: 0,
    isRunning: false,
    isPaused: false
  });
  
  useEffect(() => {
    initializeGeoLocation();
    
    if (projectLocation) {
      setProjectLocation(
        projectLocation.latitude,
        projectLocation.longitude,
        projectLocation.address
      );
    }
  }, [projectLocation]);
  
  const handleStartPause = async () => {
    if (!timer.isRunning) {
      await startTimerWithGeo();
    } else if (timer.isPaused) {
      await resumeTimerWithGeo();
    } else {
      await pauseTimerWithGeo();
    }
  };
  
  const handleStop = async () => {
    await stopTimerWithGeo();
  };
  
  const getLocationStatusColor = () => {
    if (!geoState.locationPermissionGranted || !geoState.isLocationEnabled) {
      return '#FF6B6B'; // Red
    }
    return geoState.isWithinRadius ? '#4ECDC4' : '#FFE66D'; // Green or Yellow
  };
  
  const getLocationStatusText = () => {
    if (!geoState.locationPermissionGranted) {
      return 'Location permission required';
    }
    if (!geoState.isLocationEnabled) {
      return 'Location services disabled';
    }
    if (!geoState.projectLocation.latitude) {
      return 'Project location not set';
    }
    if (!geoState.userLocation.latitude) {
      return 'Getting your location...';
    }
    
    const distance = calculateDistance(
      geoState.userLocation.latitude,
      geoState.userLocation.longitude,
      geoState.projectLocation.latitude,
      geoState.projectLocation.longitude
    );
    
    if (geoState.isWithinRadius) {
      return `Within project area (${Math.round(distance)}m away)`;
    } else {
      return `Outside project area (${Math.round(distance)}m away - max ${geoState.allowedRadius}m)`;
    }
  };
  
  return (
    <View style={styles.container}>
      {/* Location Status Indicator */}
      <View style={[styles.locationStatus, { backgroundColor: getLocationStatusColor() }]}>
        <Ionicons 
          name={geoState.isWithinRadius ? 'location' : 'location-outline'} 
          size={20} 
          color="white" 
        />
        <Text style={styles.locationStatusText}>
          {getLocationStatusText()}
        </Text>
      </View>
      
      {/* Timer Display */}
      <Text style={styles.timerDisplay}>
        {formatTime(timer.time)}
      </Text>
      
      {/* Timer Controls */}
      <View style={styles.controls}>
        <TouchableOpacity
          onPress={handleStartPause}
          disabled={!geoState.timerControlsEnabled}
          style={[
            styles.button,
            styles.primaryButton,
            !geoState.timerControlsEnabled && styles.disabledButton
          ]}
        >
          <Text style={styles.buttonText}>
            {!timer.isRunning ? 'Start' : timer.isPaused ? 'Resume' : 'Pause'}
          </Text>
        </TouchableOpacity>
        
        <TouchableOpacity
          onPress={handleStop}
          disabled={!geoState.timerControlsEnabled || !timer.isRunning}
          style={[
            styles.button,
            styles.secondaryButton,
            (!geoState.timerControlsEnabled || !timer.isRunning) && styles.disabledButton
          ]}
        >
          <Text style={styles.buttonText}>Stop</Text>
        </TouchableOpacity>
      </View>
      
      {/* Error Display */}
      {locationError && (
        <View style={styles.errorContainer}>
          <Text style={styles.errorText}>{locationError}</Text>
          <TouchableOpacity 
            onPress={initializeGeoLocation}
            style={styles.retryButton}
          >
            <Text style={styles.retryButtonText}>Retry</Text>
          </TouchableOpacity>
        </View>
      )}
      
      {/* Project Location Info */}
      {geoState.projectLocation.address && (
        <View style={styles.projectInfo}>
          <Text style={styles.projectLabel}>Project Location:</Text>
          <Text style={styles.projectAddress}>{geoState.projectLocation.address}</Text>
          <Text style={styles.radiusInfo}>Allowed radius: {geoState.allowedRadius}m</Text>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    padding: 20,
    alignItems: 'center'
  },
  locationStatus: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 15,
    paddingVertical: 10,
    borderRadius: 20,
    marginBottom: 20
  },
  locationStatusText: {
    color: 'white',
    marginLeft: 8,
    fontSize: 14,
    fontWeight: '500'
  },
  timerDisplay: {
    fontSize: 48,
    fontWeight: 'bold',
    marginBottom: 30,
    fontFamily: 'monospace'
  },
  controls: {
    flexDirection: 'row',
    gap: 15,
    marginBottom: 20
  },
  button: {
    paddingHorizontal: 30,
    paddingVertical: 15,
    borderRadius: 25,
    minWidth: 100,
    alignItems: 'center'
  },
  primaryButton: {
    backgroundColor: '#007AFF'
  },
  secondaryButton: {
    backgroundColor: '#FF6B6B'
  },
  disabledButton: {
    backgroundColor: '#CCCCCC',
    opacity: 0.6
  },
  buttonText: {
    color: 'white',
    fontSize: 16,
    fontWeight: '600'
  },
  errorContainer: {
    backgroundColor: '#FFE6E6',
    padding: 15,
    borderRadius: 10,
    marginTop: 10,
    alignItems: 'center'
  },
  errorText: {
    color: '#D32F2F',
    textAlign: 'center',
    marginBottom: 10
  },
  retryButton: {
    backgroundColor: '#007AFF',
    paddingHorizontal: 20,
    paddingVertical: 8,
    borderRadius: 15
  },
  retryButtonText: {
    color: 'white',
    fontSize: 14
  },
  projectInfo: {
    marginTop: 20,
    padding: 15,
    backgroundColor: '#F5F5F5',
    borderRadius: 10,
    alignItems: 'center'
  },
  projectLabel: {
    fontSize: 12,
    color: '#666',
    textTransform: 'uppercase',
    letterSpacing: 1
  },
  projectAddress: {
    fontSize: 14,
    marginTop: 5,
    textAlign: 'center',
    fontWeight: '500'
  },
  radiusInfo: {
    fontSize: 12,
    color: '#666',
    marginTop: 5
  }
});
```

## Security & Privacy Considerations

### 1. Data Protection
```javascript
// Encrypt location data before storing
function encryptLocationData(locationData) {
  // Use appropriate encryption library
  return CryptoJS.AES.encrypt(JSON.stringify(locationData), SECRET_KEY).toString();
}

// Store only necessary location data
function sanitizeLocationData(location) {
  return {
    latitude: Math.round(location.latitude * 10000) / 10000, // 4 decimal precision (~11m accuracy)
    longitude: Math.round(location.longitude * 10000) / 10000,
    timestamp: location.timestamp,
    accuracy: Math.round(location.accuracy)
  };
}
```

### 2. Location Data Retention
```javascript
// Auto-delete old location logs
function cleanupOldLocationLogs() {
  const thirtyDaysAgo = Date.now() - (30 * 24 * 60 * 60 * 1000);
  
  // Remove logs older than 30 days
  const filteredLogs = locationLogs.filter(log => 
    new Date(log.timestamp).getTime() > thirtyDaysAgo
  );
  
  updateLocationLogs(filteredLogs);
}
```

## Testing Scenarios

### 1. Location Accuracy Testing
```javascript
function testLocationAccuracy() {
  // Test various GPS accuracies
  const testCases = [
    { accuracy: 5, shouldAllow: true },
    { accuracy: 15, shouldAllow: true },
    { accuracy: 50, shouldAllow: false }, // Low accuracy
    { accuracy: 100, shouldAllow: false }
  ];
  
  testCases.forEach(testCase => {
    const mockLocation = {
      ...geoTimerState.userLocation,
      accuracy: testCase.accuracy
    };
    
    const result = validateLocationAccuracy(mockLocation);
    console.assert(result === testCase.shouldAllow, 
      `Accuracy test failed for ${testCase.accuracy}m`);
  });
}
```

### 2. Distance Boundary Testing
```javascript
function testDistanceBoundaries() {
  const projectLat = 40.7128;
  const projectLon = -74.0060;
  
  const testCases = [
    { distance: 25, shouldAllow: true },
    { distance: 49, shouldAllow: true },
    { distance: 50, shouldAllow: true }, // Boundary
    { distance: 51, shouldAllow: false },
    { distance: 100, shouldAllow: false }
  ];
  
  testCases.forEach(testCase => {
    // Calculate test coordinates at specified distance
    const testCoords = generateCoordinatesAtDistance(
      projectLat, projectLon, testCase.distance
    );
    
    const calculatedDistance = calculateDistance(
      projectLat, projectLon, testCoords.lat, testCoords.lon
    );
    
    const withinRadius = calculatedDistance <= 50;
    console.assert(withinRadius === testCase.shouldAllow,
      `Distance test failed for ${testCase.distance}m`);
  });
}
```

## Error Handling & User Experience

### 1. Network Connectivity Issues
```javascript
function handleLocationNetworkError() {
  // Fallback to last known good location with timestamp check
  const lastLocationAge = Date.now() - geoTimerState.userLocation.timestamp;
  const maxAge = 5 * 60 * 1000; // 5 minutes
  
  if (lastLocationAge < maxAge) {
    // Use cached location for validation
    return checkLocationRadius();
  } else {
    // Location too old, disable timer controls
    geoTimerState.timerControlsEnabled = false;
    showLocationError('Unable to verify current location. Please check your connection.');
  }
}
```

### 2. Graceful Degradation
```javascript
function handleLocationServiceFailure() {
  // If location services fail completely
  const fallbackOptions = {
    allowManualOverride: false, // Admin setting
    notifyManagement: true,
    logIncident: true
  };
  
  if (fallbackOptions.allowManualOverride) {
    // Show manual check-in option
    showManualLocationVerification();
  } else {
    // Disable timer completely
    disableAllTimerControls();
    notifyLocationServiceFailure();
  }
}
```

This implementation provides robust geo-location based timer control with comprehensive error handling, security considerations, and user experience optimization for mobile applications.