# Timer Logic Implementation Guide for Mobile Apps

## Core Timer Components

### 1. Timer State Management
```javascript
const timerState = {
  currentTime: 0,        // Current timer value in seconds
  isRunning: false,      // Timer running status
  isPaused: false,       // Timer paused status
  startTime: null,       // Timestamp when timer started
  pausedTime: 0,         // Total paused duration
  targetTime: 0,         // Target time for countdown timers
  mode: 'stopwatch'      // 'stopwatch' or 'countdown'
};
```

### 2. Timer Functions

#### Start Timer
```javascript
function startTimer() {
  if (!timerState.isRunning) {
    timerState.startTime = Date.now() - timerState.pausedTime;
    timerState.isRunning = true;
    timerState.isPaused = false;
    startTimerInterval();
  }
}
```

#### Pause Timer
```javascript
function pauseTimer() {
  if (timerState.isRunning && !timerState.isPaused) {
    timerState.isPaused = true;
    timerState.pausedTime = Date.now() - timerState.startTime;
    clearInterval(timerInterval);
  }
}
```

#### Resume Timer
```javascript
function resumeTimer() {
  if (timerState.isPaused) {
    timerState.startTime = Date.now() - timerState.pausedTime;
    timerState.isPaused = false;
    startTimerInterval();
  }
}
```

#### Reset Timer
```javascript
function resetTimer() {
  clearInterval(timerInterval);
  timerState.currentTime = 0;
  timerState.isRunning = false;
  timerState.isPaused = false;
  timerState.startTime = null;
  timerState.pausedTime = 0;
}
```

#### Stop Timer
```javascript
function stopTimer() {
  clearInterval(timerInterval);
  timerState.isRunning = false;
  timerState.isPaused = false;
  // Keep currentTime for display
}
```

### 3. Timer Interval Logic
```javascript
let timerInterval;

function startTimerInterval() {
  timerInterval = setInterval(() => {
    if (timerState.mode === 'stopwatch') {
      timerState.currentTime = Math.floor((Date.now() - timerState.startTime) / 1000);
    } else if (timerState.mode === 'countdown') {
      const elapsed = Math.floor((Date.now() - timerState.startTime) / 1000);
      timerState.currentTime = Math.max(0, timerState.targetTime - elapsed);
      
      if (timerState.currentTime === 0) {
        onTimerComplete();
      }
    }
    updateDisplay();
  }, 100); // Update every 100ms for smooth display
}
```

## Mobile-Specific Considerations

### 1. Background Timer Support
```javascript
// For React Native
import BackgroundTimer from 'react-native-background-timer';

function startBackgroundTimer() {
  BackgroundTimer.start();
  // Timer logic continues in background
}

function stopBackgroundTimer() {
  BackgroundTimer.stop();
}
```

### 2. App State Handling
```javascript
// Handle app state changes
function handleAppStateChange(nextAppState) {
  if (nextAppState === 'background' && timerState.isRunning) {
    // Store timestamp when app goes to background
    timerState.backgroundTime = Date.now();
  } else if (nextAppState === 'active' && timerState.backgroundTime) {
    // Calculate time spent in background and update timer
    const backgroundDuration = Date.now() - timerState.backgroundTime;
    timerState.startTime -= backgroundDuration;
    timerState.backgroundTime = null;
  }
}
```

### 3. Notification Support
```javascript
function scheduleTimerNotification(duration) {
  // For countdown timers
  const notificationTime = new Date(Date.now() + duration * 1000);
  
  // Schedule local notification
  scheduleLocalNotification({
    title: 'Timer Complete',
    body: 'Your timer has finished!',
    date: notificationTime,
    sound: true
  });
}
```

## Time Formatting

### 1. Format Display Time
```javascript
function formatTime(seconds) {
  const hours = Math.floor(seconds / 3600);
  const minutes = Math.floor((seconds % 3600) / 60);
  const secs = seconds % 60;
  
  if (hours > 0) {
    return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  }
  return `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
}
```

### 2. Parse Time Input
```javascript
function parseTimeInput(timeString) {
  const parts = timeString.split(':').map(Number);
  
  if (parts.length === 3) {
    return parts[0] * 3600 + parts[1] * 60 + parts[2];
  } else if (parts.length === 2) {
    return parts[0] * 60 + parts[1];
  }
  return parts[0] || 0;
}
```

## React Native Implementation Example

### 1. Timer Hook
```javascript
import { useState, useEffect, useRef } from 'react';

function useTimer(initialTime = 0, mode = 'stopwatch') {
  const [time, setTime] = useState(initialTime);
  const [isRunning, setIsRunning] = useState(false);
  const [isPaused, setIsPaused] = useState(false);
  const intervalRef = useRef();
  const startTimeRef = useRef();
  
  const start = () => {
    if (!isRunning) {
      startTimeRef.current = Date.now() - (time * 1000);
      setIsRunning(true);
      setIsPaused(false);
    }
  };
  
  const pause = () => {
    if (isRunning && !isPaused) {
      setIsPaused(true);
      clearInterval(intervalRef.current);
    }
  };
  
  const resume = () => {
    if (isPaused) {
      startTimeRef.current = Date.now() - (time * 1000);
      setIsPaused(false);
    }
  };
  
  const reset = () => {
    clearInterval(intervalRef.current);
    setTime(mode === 'countdown' ? initialTime : 0);
    setIsRunning(false);
    setIsPaused(false);
  };
  
  useEffect(() => {
    if (isRunning && !isPaused) {
      intervalRef.current = setInterval(() => {
        const now = Date.now();
        const elapsed = Math.floor((now - startTimeRef.current) / 1000);
        
        if (mode === 'stopwatch') {
          setTime(elapsed);
        } else {
          const remaining = Math.max(0, initialTime - elapsed);
          setTime(remaining);
          
          if (remaining === 0) {
            setIsRunning(false);
            // Trigger completion callback
          }
        }
      }, 100);
    } else {
      clearInterval(intervalRef.current);
    }
    
    return () => clearInterval(intervalRef.current);
  }, [isRunning, isPaused, mode, initialTime]);
  
  return {
    time,
    isRunning,
    isPaused,
    start,
    pause,
    resume,
    reset,
    formattedTime: formatTime(time)
  };
}
```

### 2. Timer Component
```javascript
import React from 'react';
import { View, Text, TouchableOpacity, StyleSheet } from 'react-native';

function TimerComponent({ initialTime = 0, mode = 'stopwatch', onComplete }) {
  const {
    time,
    isRunning,
    isPaused,
    start,
    pause,
    resume,
    reset,
    formattedTime
  } = useTimer(initialTime, mode);
  
  const handlePlayPause = () => {
    if (!isRunning) {
      start();
    } else if (isPaused) {
      resume();
    } else {
      pause();
    }
  };
  
  return (
    <View style={styles.container}>
      <Text style={styles.timeDisplay}>{formattedTime}</Text>
      
      <View style={styles.controls}>
        <TouchableOpacity onPress={handlePlayPause} style={styles.button}>
          <Text>{!isRunning ? 'Start' : isPaused ? 'Resume' : 'Pause'}</Text>
        </TouchableOpacity>
        
        <TouchableOpacity onPress={reset} style={styles.button}>
          <Text>Reset</Text>
        </TouchableOpacity>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    padding: 20
  },
  timeDisplay: {
    fontSize: 48,
    fontWeight: 'bold',
    marginBottom: 30
  },
  controls: {
    flexDirection: 'row',
    gap: 20
  },
  button: {
    backgroundColor: '#007AFF',
    paddingHorizontal: 20,
    paddingVertical: 10,
    borderRadius: 8
  }
});
```

## Performance Optimization

### 1. Efficient Updates
- Use `requestAnimationFrame` for smooth animations
- Update display at 60fps for visual elements
- Use background timers for actual time tracking

### 2. Memory Management
- Clear intervals when component unmounts
- Remove event listeners properly
- Use weak references where appropriate

### 3. Battery Optimization
- Reduce update frequency when app is backgrounded
- Use native timer APIs when available
- Implement smart wake-up strategies

## Testing Considerations

### 1. Time Accuracy Tests
```javascript
function testTimerAccuracy() {
  const timer = new Timer();
  const startTime = Date.now();
  
  timer.start();
  
  setTimeout(() => {
    timer.stop();
    const actualDuration = Date.now() - startTime;
    const timerDuration = timer.getTime() * 1000;
    const accuracy = Math.abs(actualDuration - timerDuration);
    
    console.log(`Timer accuracy: ${accuracy}ms`);
  }, 5000);
}
```

### 2. State Persistence Tests
- Test timer state after app backgrounding
- Verify timer continues accurately when resumed
- Test notification delivery timing

## Error Handling

### 1. Invalid Time Input
```javascript
function validateTimeInput(input) {
  if (isNaN(input) || input < 0) {
    throw new Error('Invalid time input');
  }
  if (input > 86400) { // 24 hours
    throw new Error('Time exceeds maximum duration');
  }
}
```

### 2. Timer State Conflicts
```javascript
function safeTimerOperation(operation) {
  try {
    operation();
  } catch (error) {
    console.error('Timer operation failed:', error);
    resetTimer(); // Fallback to safe state
  }
}
```

This documentation provides a comprehensive guide for implementing robust timer functionality in mobile applications with proper state management, background support, and performance considerations.