<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\EmployeeShift;
use App\Models\EmployeeShiftSchedule;
use App\Models\CompanyAddress;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\Api\ClockInRequest;
use App\Http\Requests\Api\ClockOutRequest;
use App\Http\Requests\Api\AttendanceHistoryRequest;

class AttendanceController extends Controller
{
    /**
     * Clock in the authenticated user
     *
     * @param  \App\Http\Requests\Api\ClockInRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clockIn(ClockInRequest $request)
    {
        try {
            $user = Auth::user();
            
            // Get current time in user's timezone
            $now = now($user->company->timezone ?? config('app.timezone'));
            $todayDate = $now->format('Y-m-d');
            
            // Check if user already has an active clock in for today using correct timezone
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            $todayAttendance = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->first();
                
            if ($todayAttendance && is_null($todayAttendance->clock_out_time)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You are already clocked in for today'
                ], 422);
            }
            
            // Get attendance settings
            $attendanceSettings = AttendanceSetting::first();
            if (!$attendanceSettings) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Attendance settings not configured'
                ], 500);
            }
            
            // Check if user is within allowed time range
            $officeStartTime = Carbon::parse($attendanceSettings->office_start_time, $user->company->timezone ?? config('app.timezone'));
            $officeEndTime = Carbon::parse($attendanceSettings->office_end_time, $user->company->timezone ?? config('app.timezone'));
            
            // Check if current time is outside working hours
            // Check if clock in is allowed before working hours based on settings
            if ($attendanceSettings->restrict_clockin === 'yes' && $attendanceSettings->early_clock_in === 'no' && $now->lt($officeStartTime)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Clock in is not allowed before working hours'
                ], 422);
            }

            // If early clock-in is allowed, check if the current time is before a certain threshold (e.g., 1 hour before office start)
            if ($attendanceSettings->restrict_clockin === 'yes' && $attendanceSettings->early_clock_in === 'yes' && $now->lt($officeStartTime->subHours(1))) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Clock in is not allowed before working hours'
                ], 422);
            }
            
            if ($now->gt($officeEndTime) && $attendanceSettings->restrict_clockin === 'yes') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Clock in is not allowed after working hours'
                ], 422);
            }
            
            // Get shift information
            $shift = null;
            $shiftSchedule = EmployeeShiftSchedule::where('user_id', $user->id)
                ->whereDate('date', $now->format('Y-m-d'))
                ->with('shift')
                ->first();
                
            if ($shiftSchedule) {
                $shift = $shiftSchedule->shift;
            } else {
                $shift = EmployeeShift::find($attendanceSettings->default_employee_shift);
            }
            
            // Get user's employee details for allowed clock-in methods
            $employeeDetail = $user->employeeDetail;
            $allowedMethods = $employeeDetail?->allowed_clock_in_methods;
            $requestedMethod = $request->input('clock_in_method', 'web');

            // Validate against allowed methods if configured
            if ($allowedMethods && is_array($allowedMethods) && count($allowedMethods) > 0) {
                if (!in_array($requestedMethod, $allowedMethods)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Clock-in method ' . $requestedMethod . ' is not allowed. Allowed methods: ' . implode(', ', $allowedMethods),
                        'allowed_methods' => $allowedMethods,
                    ], 422);
                }
            }

            // Prepare attendance data
            $attendanceData = [
                'user_id' => $user->id,
                'clock_in_time' => $now->utc(), // Store in UTC in database
                'clock_in_ip' => $request->ip(),
                'clock_in_method' => $requestedMethod,
                'working_from' => $request->input('working_from', 'office'),
                'work_from_type' => $request->input('work_from_type', 'office'),
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'status' => 'present',
                'company_id' => $user->company_id,
            ];
            
            // Add location if provided
            if ($request->input('location_id')) {
                $attendanceData['location_id'] = $request->input('location_id');
            }
            
            // Add shift information if available
            if ($shift) {
                $attendanceData['employee_shift_id'] = $shift->id;
                $attendanceData['shift_start_time'] = $shift->shift_start_time;
                $attendanceData['shift_end_time'] = $shift->shift_end_time;
            }
            
            // Check if user is late
            if ($shift && $now->gt($officeStartTime)) {
                $attendanceData['late'] = 'yes';
            }
            
            // Create attendance record
            $attendance = Attendance::create($attendanceData);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Clock in successful',
                'data' => [
                    'id' => $attendance->id,
                    'clock_in_time' => $attendance->clock_in_time->setTimezone($user->company->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s'),
                    'working_from' => $attendance->working_from,
                    'late' => $attendance->late,
                    'shift' => $shift ? [
                        'id' => $shift->id,
                        'name' => $shift->shift_name,
                        'start_time' => $shift->shift_start_time?->format('H:i:s'),
                        'end_time' => $shift->shift_end_time?->format('H:i:s'),
                    ] : null,
                ]
            ], 201);
            
        } catch (\Exception $e) {
            Log::error('Clock in error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to clock in: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Clock out the authenticated user
     *
     * @param  \App\Http\Requests\Api\ClockOutRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clockOut(ClockOutRequest $request)
    {
        try {
            $user = Auth::user();
            
            // Get current time in user's timezone
            $now = now($user->company->timezone ?? config('app.timezone'));
            $todayDate = $now->format('Y-m-d');
            
            // Get today's active attendance record using the correct timezone
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            $attendance = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->whereNull('clock_out_time')
                ->first();
                
            if (!$attendance) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No active clock in found for today'
                ], 422);
            }
            
            // Get attendance settings
            $attendanceSettings = AttendanceSetting::first();
            if (!$attendanceSettings) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Attendance settings not configured'
                ], 500);
            }

            $officeStartTime = Carbon::parse($attendanceSettings->office_start_time, $user->company->timezone ?? config('app.timezone'));
            $officeEndTime = Carbon::parse($attendanceSettings->office_end_time, $user->company->timezone ?? config('app.timezone'));

            // Convert clock_in_time to user's timezone for proper comparison
            $clockInTimeInUserTz = $attendance->clock_in_time->setTimezone($user->company->timezone ?? config('app.timezone'));

            // Prevent clock out if attempting to clock out before office start time on the same day, and clocked in late
            if ($clockInTimeInUserTz->toDateString() === $now->toDateString() && $attendance->late === 'yes' && $now->lt($officeStartTime)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You cannot clock out before office start time.'
                ], 422);
            }

            // Prevent clock out if outside office hours and restriction is enabled
            if ($attendanceSettings->restrict_clockin === 'yes' && $attendanceSettings->early_clock_in === 'no' && $now->gt($officeEndTime)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Clock out is not allowed after office hours.'
                ], 422);
            }

            // Get user's employee details for allowed clock-out methods
            $employeeDetail = $user->employeeDetail;
            $allowedMethods = $employeeDetail?->allowed_clock_in_methods;
            $requestedMethod = $request->input('clock_out_method', 'web');

            // Validate against allowed methods if configured
            if ($allowedMethods && is_array($allowedMethods) && count($allowedMethods) > 0) {
                if (!in_array($requestedMethod, $allowedMethods)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Clock-out method ' . $requestedMethod . ' is not allowed. Allowed methods: ' . implode(', ', $allowedMethods),
                        'allowed_methods' => $allowedMethods,
                    ], 422);
                }
            }

            // Calculate work duration using proper timezone conversion
            $clockInTime = Carbon::parse($attendance->clock_in_time)->setTimezone($user->company->timezone ?? config('app.timezone'));
            $clockOutTime = $now;
            $duration = $clockOutTime->diffInMinutes($clockInTime);

            // Update attendance record with the current time in user's timezone
            $attendance->update([
                'clock_out_time' => $clockOutTime->utc(), // Store in UTC in database
                'clock_out_ip' => $request->ip(),
                'clock_out_method' => $requestedMethod,
                'status' => 'completed',
            ]);

            // Calculate if it's a half day
            if ($duration < (4 * 60)) { // Less than 4 hours
                $attendance->update(['half_day' => 'yes']);
            }

            // Refresh the model to get the updated data
            $attendance->refresh();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Clock out successful',
                'data' => [
                    'id' => $attendance->id,
                    'clock_in_time' => $attendance->clock_in_time->setTimezone($user->company->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s'),
                    'clock_out_time' => $attendance->clock_out_time->setTimezone($user->company->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s'),
                    'duration_minutes' => $duration,
                    'duration_hours' => round($duration / 60, 2),
                    'half_day' => $attendance->half_day,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Clock out error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to clock out: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get today's attendance for the authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function todayAttendance()
    {
        try {
            $user = Auth::user();
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            $now = now($userTimezone);
            
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            $attendance = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->with(['shift', 'location'])
                ->first();
                
            if (!$attendance) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'No attendance record found for today',
                    'data' => null
                ]);
            }
            
            $clockInTime = Carbon::parse($attendance->clock_in_time)->setTimezone($userTimezone);
            $clockOutTime = $attendance->clock_out_time ? Carbon::parse($attendance->clock_out_time)->setTimezone($userTimezone) : null;
            $duration = $clockOutTime ? $clockOutTime->diffInMinutes($clockInTime) : null;
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $attendance->id,
                    'clock_in_time' => $attendance->clock_in_time->timezone($user->company->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s'),
                    'clock_out_time' => $attendance->clock_out_time ? $attendance->clock_out_time->timezone($user->company->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s') : null,
                    'working_from' => $attendance->working_from,
                    'work_from_type' => $attendance->work_from_type,
                    'late' => $attendance->late,
                    'half_day' => $attendance->half_day,
                    'status' => $attendance->status,
                    'duration_minutes' => $duration,
                    'duration_hours' => $duration ? round($duration / 60, 2) : null,
                    'shift' => $attendance->shift ? [
                        'id' => $attendance->shift->id,
                        'name' => $attendance->shift->shift_name,
                        'start_time' => $attendance->shift->shift_start_time?->format('H:i:s'),
                        'end_time' => $attendance->shift->shift_end_time?->format('H:i:s'),
                    ] : null,
                    'location' => $attendance->location ? [
                        'id' => $attendance->location->id,
                        'location' => $attendance->location->location,
                    ] : null,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get today attendance error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get attendance: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get attendance activity for today for the authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function activityToday()
    {
        try {
            $user = Auth::user();
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            $now = now($userTimezone);
            
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            // Get all attendance records for today
            $attendances = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->with(['shift', 'location'])
                ->orderBy('clock_in_time', 'asc')
                ->get();
                
            $currentlyClocked = false;
            $totalDurationMinutes = 0;
            $activities = [];
            
            // Calculate total duration using the same method as admin panel
            $firstClockInTime = null;
            $lastClockOutTime = null;
            $totalDurationSeconds = 0; // Use seconds like admin panel
            $totalDurationFromFirstToLast = 0; // Keep this for span calculation
            
            if ($attendances->isNotEmpty()) {
                $firstAttendance = $attendances->first();
                $firstClockInTime = Carbon::parse($firstAttendance->clock_in_time)->setTimezone($userTimezone);
                
                // Find the last clock-out time or determine if still active
                foreach ($attendances as $attendance) {
                    if ($attendance->clock_out_time) {
                        $clockOutTime = Carbon::parse($attendance->clock_out_time)->setTimezone($userTimezone);
                        if (!$lastClockOutTime || $clockOutTime->gt($lastClockOutTime)) {
                            $lastClockOutTime = $clockOutTime;
                        }
                    } else {
                        $currentlyClocked = true;
                    }
                }
                
                // Calculate total duration from first clock-in to last clock-out (or now if still active) - for span
                if ($lastClockOutTime) {
                    $totalDurationFromFirstToLast = $lastClockOutTime->diffInMinutes($firstClockInTime);
                } elseif ($currentlyClocked) {
                    // Use current time for accurate span calculation when still active
                    $currentTime = now($userTimezone);
                    $totalDurationFromFirstToLast = $currentTime->diffInMinutes($firstClockInTime);
                }
                
                // Calculate total working time using admin panel method (sum of individual sessions)
                foreach ($attendances as $attendance) {
                    $clockInTime = Carbon::parse($attendance->clock_in_time)->setTimezone($userTimezone);
                    $clockOutTime = $attendance->clock_out_time ? Carbon::parse($attendance->clock_out_time)->setTimezone($userTimezone) : null;
                    
                    if ($clockOutTime) {
                        // Completed session - add actual duration
                        $totalDurationSeconds += $clockOutTime->diffInSeconds($clockInTime);
                    } else {
                        // Active session - add duration from clock-in to current time (refresh timestamp)
                        $currentTime = now($userTimezone);
                        $totalDurationSeconds += $currentTime->diffInSeconds($clockInTime);
                    }
                }
            }
            
            foreach ($attendances as $attendance) {
                $clockInTime = Carbon::parse($attendance->clock_in_time)->setTimezone($userTimezone);
                $clockOutTime = $attendance->clock_out_time ? Carbon::parse($attendance->clock_out_time)->setTimezone($userTimezone) : null;
                
                // Calculate duration for individual session
                $durationMinutes = null;
                if ($clockOutTime) {
                    $durationMinutes = $clockOutTime->diffInMinutes($clockInTime);
                    $totalDurationMinutes += $durationMinutes;
                } else {
                    // Currently clocked in - use current time for accurate duration
                    $currentTime = now($userTimezone);
                    $durationMinutes = $currentTime->diffInMinutes($clockInTime);
                }
                
                $activities[] = [
                    'id' => $attendance->id,
                    'clock_in_time' => $clockInTime->format('Y-m-d H:i:s'),
                    'clock_out_time' => $clockOutTime ? $clockOutTime->format('Y-m-d H:i:s') : null,
                    'clock_out_status' => $clockOutTime ? 'clocked_out' : 'did_not_clock_out',
                    'working_from' => $attendance->working_from,
                    'work_from_type' => $attendance->work_from_type,
                    'late' => $attendance->late,
                    'half_day' => $attendance->half_day,
                    'status' => $attendance->status,
                    'duration_minutes' => $durationMinutes,
                    'duration_hours' => $durationMinutes ? round($durationMinutes / 60, 2) : null,
                    'shift' => $attendance->shift ? [
                        'id' => $attendance->shift->id,
                        'name' => $attendance->shift->shift_name,
                        'short_code' => $attendance->shift->shift_short_code ?? null,
                        'color' => $attendance->shift->color ?? null,
                        'start_time' => $attendance->shift->shift_start_time?->format('H:i:s'),
                        'end_time' => $attendance->shift->shift_end_time?->format('H:i:s'),
                    ] : null,
                    'location' => $attendance->location ? [
                        'id' => $attendance->location->id,
                        'location' => $attendance->location->location,
                    ] : null,
                ];
            }
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'date' => $now->format('Y-m-d'),
                    'currently_clocked_in' => $currentlyClocked,
                    'first_clock_in_time' => $firstClockInTime ? $firstClockInTime->format('Y-m-d H:i:s') : null,
                    'last_clock_out_time' => $lastClockOutTime ? $lastClockOutTime->format('Y-m-d H:i:s') : null,
                    'total_activities' => count($activities),
                    'total_duration_minutes' => floor($totalDurationSeconds / 60), // Total working time (sum of sessions) - matches admin panel (no rounding)
                    'total_duration_hours' => round($totalDurationSeconds / 3600, 2),
                    'total_duration_seconds' => $totalDurationSeconds, // Raw seconds for precision
                    'total_duration_formatted' => $this->formatDurationLikeAdmin($totalDurationSeconds), // Human readable format like admin panel
                    'span_duration_minutes' => $totalDurationFromFirstToLast, // Total span from first clock-in to last clock-out
                    'span_duration_hours' => round($totalDurationFromFirstToLast / 60, 2),
                    'session_duration_minutes' => $totalDurationMinutes, // Legacy field - sum of completed sessions only
                    'session_duration_hours' => round($totalDurationMinutes / 60, 2),
                    'activities' => $activities,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get activity today error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get activity today: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create or update attendance activity details
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateActivity(Request $request)
    {
        try {
            $user = Auth::user();
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            $now = now($userTimezone);
            
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            // Get today's attendance record
            $attendance = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->first();
                
            if (!$attendance) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No attendance record found for today'
                ], 404);
            }
            
            // Prepare update data
            $updateData = [];
            
            // Update working location if provided
            if ($request->has('working_from')) {
                $updateData['working_from'] = $request->input('working_from');
                $updateData['work_from_type'] = $request->input('work_from_type', $request->input('working_from', 'office'));
            }
            
            // Update location if provided
            if ($request->has('location_id')) {
                $updateData['location_id'] = $request->input('location_id');
            }
            
            // Update coordinates if provided
            if ($request->has('latitude')) {
                $updateData['latitude'] = $request->input('latitude');
            }
            
            if ($request->has('longitude')) {
                $updateData['longitude'] = $request->input('longitude');
            }
            
            // Update status if provided
            if ($request->has('status')) {
                $updateData['status'] = $request->input('status');
            }
            
            // Update shift if provided
            if ($request->has('employee_shift_id')) {
                $updateData['employee_shift_id'] = $request->input('employee_shift_id');
            }
            
            // Update late status if needed
            if ($request->has('late')) {
                $updateData['late'] = $request->input('late');
            }
            
            // Update half day status if needed
            if ($request->has('half_day')) {
                $updateData['half_day'] = $request->input('half_day');
            }
            
            // If there's data to update, apply the changes
            if (!empty($updateData)) {
                $attendance->update($updateData);
                
                // Refresh the model to get updated data
                $attendance->refresh();
            }
            
            return response()->json([
                'status' => 'success',
                'message' => 'Attendance activity updated successfully',
                'data' => [
                    'id' => $attendance->id,
                    'clock_in_time' => $attendance->clock_in_time->setTimezone($userTimezone)->format('Y-m-d H:i:s'),
                    'clock_out_time' => $attendance->clock_out_time ? $attendance->clock_out_time->setTimezone($userTimezone)->format('Y-m-d H:i:s') : null,
                    'working_from' => $attendance->working_from,
                    'work_from_type' => $attendance->work_from_type,
                    'late' => $attendance->late,
                    'half_day' => $attendance->half_day,
                    'status' => $attendance->status,
                    'latitude' => $attendance->latitude,
                    'longitude' => $attendance->longitude,
                    'location_id' => $attendance->location_id,
                    'employee_shift_id' => $attendance->employee_shift_id,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Update activity error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update attendance activity: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get attendance history for the authenticated user
     *
     * @param  \App\Http\Requests\Api\AttendanceHistoryRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function attendanceHistory(AttendanceHistoryRequest $request)
    {
        try {
            $user = Auth::user();
            
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            $now = now($userTimezone);
            
            $startDate = $request->input('start_date', $now->subDays(30)->format('Y-m-d'));
            $endDate = $request->input('end_date', $now->format('Y-m-d'));
            $limit = $request->input('limit');
            
            $query = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [
                    Carbon::parse($startDate, $userTimezone)->startOfDay()->utc(),
                    Carbon::parse($endDate, $userTimezone)->endOfDay()->utc()
                ])
                ->with(['shift', 'location'])
                ->orderBy('clock_in_time', 'desc');
                
            if ($limit) {
                $query->limit($limit);
            }
            
            $attendances = $query->get();
                
            // Group attendances by date to calculate total duration per day
            $groupedByDate = $attendances->groupBy(function ($attendance) use ($userTimezone) {
                return Carbon::parse($attendance->clock_in_time)->setTimezone($userTimezone)->format('Y-m-d');
            });
            
            $formattedAttendances = collect();
            
            foreach ($groupedByDate as $date => $dayAttendances) {
                // Sort by clock_in_time to get first and last
                $sortedAttendances = $dayAttendances->sortBy('clock_in_time');
                
                // Get first clock-in and last clock-out for the day
                $firstAttendance = $sortedAttendances->first();
                $lastAttendance = $sortedAttendances->last();
                
                $firstClockInTime = Carbon::parse($firstAttendance->clock_in_time)->setTimezone($userTimezone);
                
                // Find the last clock-out time from all sessions of the day
                $lastClockOutTime = null;
                $hasActiveSession = false;
                
                foreach ($sortedAttendances as $att) {
                    if ($att->clock_out_time) {
                        $clockOutTime = Carbon::parse($att->clock_out_time)->setTimezone($userTimezone);
                        if (!$lastClockOutTime || $clockOutTime->gt($lastClockOutTime)) {
                            $lastClockOutTime = $clockOutTime;
                        }
                    } else {
                        $hasActiveSession = true;
                    }
                }
                
                // Calculate total duration using admin panel method (sum of individual sessions)
                $totalDurationSeconds = 0;
                $spanDuration = null;
                
                foreach ($sortedAttendances as $att) {
                    $clockInTime = Carbon::parse($att->clock_in_time)->setTimezone($userTimezone);
                    $clockOutTime = $att->clock_out_time ? Carbon::parse($att->clock_out_time)->setTimezone($userTimezone) : null;
                    
                    if ($clockOutTime) {
                        // Completed session - add actual duration
                        $totalDurationSeconds += $clockOutTime->diffInSeconds($clockInTime);
                    } else {
                        // Active session - add duration from clock-in to current time (refresh timestamp)
                        $currentTime = now($userTimezone);
                        $totalDurationSeconds += $currentTime->diffInSeconds($clockInTime);
                    }
                }
                
                $totalDuration = round($totalDurationSeconds / 60); // Convert to minutes
                
                // Also calculate span duration (first clock-in to last clock-out) for reference
                if ($lastClockOutTime) {
                    $spanDuration = $lastClockOutTime->diffInMinutes($firstClockInTime);
                } elseif ($hasActiveSession) {
                    // Use current time for accurate span calculation when session is still active
                    $currentTime = now($userTimezone);
                    $spanDuration = $currentTime->diffInMinutes($firstClockInTime);
                }
                
                // Create a summary record for the day
                $dayRecord = [
                    'id' => $firstAttendance->id, // Use first attendance ID as reference
                    'date' => $date,
                    'first_clock_in_time' => $firstClockInTime->format('Y-m-d H:i:s'),
                    'last_clock_out_time' => $lastClockOutTime ? $lastClockOutTime->format('Y-m-d H:i:s') : null,
                    'working_from' => $firstAttendance->working_from,
                    'work_from_type' => $firstAttendance->work_from_type,
                    'late' => $firstAttendance->late,
                    'half_day' => $firstAttendance->half_day,
                    'status' => $hasActiveSession ? 'active' : 'completed',
                    'is_active' => $hasActiveSession,
                    'total_sessions' => $dayAttendances->count(),
                    'duration_minutes' => $totalDuration, // Total working time (sum of sessions) - matches admin panel
                    'duration_hours' => $totalDuration ? round($totalDuration / 60, 2) : null,
                    'duration_seconds' => $totalDurationSeconds, // Raw seconds for precision
                    'duration_formatted' => $this->formatDurationLikeAdmin($totalDurationSeconds), // Human readable format like admin panel
                    'span_duration_minutes' => $spanDuration, // Total span from first clock-in to last clock-out
                    'span_duration_hours' => $spanDuration ? round($spanDuration / 60, 2) : null,
                    'shift' => $firstAttendance->shift ? [
                        'id' => $firstAttendance->shift->id,
                        'name' => $firstAttendance->shift->shift_name,
                        'start_time' => $firstAttendance->shift->shift_start_time?->format('H:i:s'),
                        'end_time' => $firstAttendance->shift->shift_end_time?->format('H:i:s'),
                    ] : null,
                    'location' => $firstAttendance->location ? [
                        'id' => $firstAttendance->location->id,
                        'location' => $firstAttendance->location->location,
                    ] : null,
                    'sessions' => $sortedAttendances->map(function ($attendance) use ($userTimezone) {
                        $clockInTime = Carbon::parse($attendance->clock_in_time)->setTimezone($userTimezone);
                        $clockOutTime = $attendance->clock_out_time ? Carbon::parse($attendance->clock_out_time)->setTimezone($userTimezone) : null;
                        
                        return [
                            'id' => $attendance->id,
                            'clock_in_time' => $clockInTime->format('Y-m-d H:i:s'),
                            'clock_out_time' => $clockOutTime ? $clockOutTime->format('Y-m-d H:i:s') : null,
                            'working_from' => $attendance->working_from,
                            'status' => $attendance->status,
                        ];
                    })->values()
                ];
                
                $formattedAttendances->push($dayRecord);
            }
            
            // Sort by date descending
            $formattedAttendances = $formattedAttendances->sortByDesc('date')->values();
            
            return response()->json([
                'status' => 'success',
                'data' => $formattedAttendances,
                'meta' => [
                    'total_records' => $formattedAttendances->count(),
                    'date_range' => [
                        'start_date' => $startDate,
                        'end_date' => $endDate
                    ],
                    'limit_applied' => $limit ? $limit : null,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get attendance history error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get attendance history: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get allowed clock in/out days information for the authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function allowedClockDays()
    {
        try {
            $user = Auth::user();
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            $now = now($userTimezone);
            
            // Get current month's first and last day
            $currentMonthStart = $now->startOfMonth();
            $currentMonthEnd = $now->endOfMonth();
            
            // Get attendance settings
            $attendanceSettings = AttendanceSetting::first();
            if (!$attendanceSettings) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Attendance settings not configured'
                ], 500);
            }
            
            // Get user's current shift
            $shift = null;
            $shiftSchedule = EmployeeShiftSchedule::where('user_id', $user->id)
                ->whereDate('date', $now->format('Y-m-d'))
                ->with('shift')
                ->first();
                
            if ($shiftSchedule) {
                $shift = $shiftSchedule->shift;
            } else {
                $shift = EmployeeShift::find($attendanceSettings->default_employee_shift);
            }
            
            // Get total working days in current month
            $totalWorkingDays = $this->getTotalWorkingDays($currentMonthStart, $currentMonthEnd, $attendanceSettings);
            
            // Get user's clocked in days in current month
            $userClockedInDays = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [
                    $currentMonthStart->startOfDay()->utc(),
                    $currentMonthEnd->endOfDay()->utc()
                ])
                ->select(DB::raw('DATE(clock_in_time) as date'))
                ->distinct()
                ->pluck('date');
            
            $clockedInDaysCount = $userClockedInDays->count();
            
            // Calculate remaining days
            $remainingDays = $totalWorkingDays - $clockedInDaysCount;
            
            // Get upcoming working days
            $upcomingWorkingDays = $this->getUpcomingWorkingDays($now, $attendanceSettings);
            
            // Get user's clock status for today
            $todayStart = $now->copy()->startOfDay()->utc();
            $todayEnd = $now->copy()->endOfDay()->utc();
            
            $todayAttendance = Attendance::where('user_id', $user->id)
                ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
                ->first();
            
            $clockedInToday = $todayAttendance && is_null($todayAttendance->clock_out_time);
            $clockedOutToday = $todayAttendance && !is_null($todayAttendance->clock_out_time);
            
            // Get per-day clock in/out count
            $perDayClockInfo = $this->getPerDayClockInOutCount($user, $now, $attendanceSettings, $shift);
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'current_month' => [
                        'year' => $now->format('Y'),
                        'month' => $now->format('m'),
                        'total_working_days' => $totalWorkingDays,
                        'clocked_in_days' => $clockedInDaysCount,
                        'remaining_days' => max(0, $remainingDays),
                    ],
                    'today_status' => [
                        'date' => $now->format('Y-m-d'),
                        'clocked_in' => $clockedInToday,
                        'clocked_out' => $clockedOutToday,
                        'can_clock_in' => !$clockedInToday,
                        'can_clock_out' => $clockedInToday && !$clockedOutToday,
                    ],
                    'per_day_clock_info' => $perDayClockInfo,
                    'upcoming_working_days' => $upcomingWorkingDays,
                    'settings' => [
                        'office_start_time' => $shift && $shift->office_start_time ? $shift->office_start_time : $attendanceSettings->office_start_time,
                        'office_end_time' => $shift && $shift->office_end_time ? $shift->office_end_time : $attendanceSettings->office_end_time,
                        'restrict_clockin' => $attendanceSettings->restrict_clockin,
                        'early_clock_in' => $shift && $shift->early_clock_in ? $shift->early_clock_in : ($attendanceSettings->early_clock_in ?? 'no'),
                        'max_clockins_per_day' => $shift && $shift->clockin_in_day ? $shift->clockin_in_day : $attendanceSettings->clockin_in_day,
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get allowed clock days error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get allowed clock days: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Calculate total working days in a date range
     *
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @param \App\Models\AttendanceSetting $attendanceSettings
     * @return int
     */
    private function getTotalWorkingDays($startDate, $endDate, $attendanceSettings)
    {
        $workingDays = 0;
        $currentDate = $startDate->copy();
        
        // Parse office open days
        $officeOpenDays = explode(',', $attendanceSettings->office_open_days ?? '1,2,3,4,5,6,0');
        
        while ($currentDate->lte($endDate)) {
            // Check if current day is a working day
            if (in_array($currentDate->dayOfWeek, $officeOpenDays)) {
                $workingDays++;
            }
            $currentDate->addDay();
        }
        
        return $workingDays;
    }
    
    /**
     * Get upcoming working days
     *
     * @param \Carbon\Carbon $currentDate
     * @param \App\Models\AttendanceSetting $attendanceSettings
     * @return array
     */
    private function getUpcomingWorkingDays($currentDate, $attendanceSettings)
    {
        $upcomingDays = [];
        $officeOpenDays = explode(',', $attendanceSettings->office_open_days ?? '1,2,3,4,5,6,0');
        
        // Get next 7 days
        for ($i = 1; $i <= 7; $i++) {
            $checkDate = $currentDate->copy()->addDays($i);
            $dayOfWeek = $checkDate->dayOfWeek;
            
            if (in_array($dayOfWeek, $officeOpenDays)) {
                $upcomingDays[] = [
                    'date' => $checkDate->format('Y-m-d'),
                    'day_name' => $checkDate->format('l'),
                    'is_weekend' => in_array($dayOfWeek, [0, 6]), // 0 = Sunday, 6 = Saturday
                ];
            }
        }
        
        return $upcomingDays;
    }
    
    /**
     * Get per-day clock in/out count information
     *
     * @param \App\Models\User $user
     * @param \Carbon\Carbon $currentDate
     * @param \App\Models\AttendanceSetting $attendanceSettings
     * @return array
     */
    private function getPerDayClockInOutCount($user, $currentDate, $attendanceSettings, $shift = null)
    {
        $userTimezone = $user->company->timezone ?? config('app.timezone');
        $today = $currentDate->format('Y-m-d');
        
        // Get today's start and end in user's timezone
        $todayStart = $currentDate->copy()->startOfDay()->utc();
        $todayEnd = $currentDate->copy()->endOfDay()->utc();
        
        // Get today's clock in count
        $todayClockInCount = Attendance::where('user_id', $user->id)
            ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
            ->count();
        
        // Get today's clock out count
        $todayClockOutCount = Attendance::where('user_id', $user->id)
            ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
            ->whereNotNull('clock_out_time')
            ->count();
        
        // Get today's active clock in (if any)
        $activeClockIn = Attendance::where('user_id', $user->id)
            ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
            ->whereNull('clock_out_time')
            ->first();
        
        // Calculate remaining clock ins allowed for today - use shift-specific setting if available
        $maxClockInsPerDay = $shift && $shift->clockin_in_day ? $shift->clockin_in_day : $attendanceSettings->clockin_in_day;
        $remainingClockIns = max(0, $maxClockInsPerDay - $todayClockInCount);
        
        // Check if user can clock in more times today
        $canClockInMore = $todayClockInCount < $maxClockInsPerDay;
        
        // Get today's clock in times
        $todayClockInTimes = Attendance::where('user_id', $user->id)
            ->whereBetween('clock_in_time', [$todayStart, $todayEnd])
            ->orderBy('clock_in_time', 'asc')
            ->get()
            ->map(function ($attendance) use ($userTimezone) {
                return [
                    'id' => $attendance->id,
                    'clock_in_time' => $attendance->clock_in_time->setTimezone($userTimezone)->format('H:i:s'),
                    'clock_out_time' => $attendance->clock_out_time ? $attendance->clock_out_time->setTimezone($userTimezone)->format('H:i:s') : null,
                    'working_from' => $attendance->working_from,
                    'status' => $attendance->clock_out_time ? 'completed' : 'active',
                ];
            })
            ->values();
        
        // Check office hours - use shift-specific settings if available
        $startTime = $shift && $shift->office_start_time ? $shift->office_start_time : $attendanceSettings->office_start_time;
        $endTime = $shift && $shift->office_end_time ? $shift->office_end_time : $attendanceSettings->office_end_time;
        $officeStartTime = Carbon::parse($startTime, $userTimezone);
        $officeEndTime = Carbon::parse($endTime, $userTimezone);
        $now = now($userTimezone);
        
        // Check if current time is within office hours
        $isWithinOfficeHours = $now->gte($officeStartTime) && $now->lte($officeEndTime);
        
        // Check if user is currently clocked in
        $isClockedIn = $activeClockIn !== null;
        
        return [
            'date' => $today,
            'max_clockins_per_day' => $maxClockInsPerDay,
            'today_clock_in_count' => $todayClockInCount,
            'today_clock_out_count' => $todayClockOutCount,
            'remaining_clock_ins' => $remainingClockIns,
            'can_clock_in_more' => $canClockInMore,
            'active_clock_in' => $activeClockIn ? [
                'id' => $activeClockIn->id,
                'clock_in_time' => $activeClockIn->clock_in_time->setTimezone($userTimezone)->format('Y-m-d H:i:s'),
                'working_from' => $activeClockIn->working_from,
            ] : null,
            'clock_in_times' => $todayClockInTimes,
            'office_hours' => [
                'start_time' => $officeStartTime->format('H:i:s'),
                'end_time' => $officeEndTime->format('H:i:s'),
                'is_within_office_hours' => $isWithinOfficeHours,
            ],
            'current_status' => [
                'is_clocked_in' => $isClockedIn,
                'current_time' => $now->format('Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * Get shift details configuration
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function shiftDetails()
    {
        try {
            $user = Auth::user();
            $userTimezone = $user->company->timezone ?? config('app.timezone');
            
            // Get attendance settings
            $attendanceSettings = AttendanceSetting::first();
            if (!$attendanceSettings) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Attendance settings not configured'
                ], 500);
            }
            
            // Get user's current shift
            $shift = null;
            $now = now($userTimezone);
            $shiftSchedule = EmployeeShiftSchedule::where('user_id', $user->id)
                ->whereDate('date', $now->format('Y-m-d'))
                ->with('shift')
                ->first();
                
            if ($shiftSchedule) {
                $shift = $shiftSchedule->shift;
            } else {
                $shift = EmployeeShift::find($attendanceSettings->default_employee_shift);
            }
            
            // Parse office open days - prioritize shift settings over attendance settings
            $officeOpenDaysRaw = ($shift && $shift->office_open_days) ? $shift->office_open_days : ($attendanceSettings->office_open_days ?? '[1,2,3,4,5,6,0]');
            
            // Try to decode as JSON first, fallback to comma-separated string
            $officeOpenDays = json_decode($officeOpenDaysRaw, true);
            if (!is_array($officeOpenDays)) {
                // Fallback to comma-separated string format
                $officeOpenDays = explode(',', $officeOpenDaysRaw);
            }
            
            $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            
            $formattedOfficeOpenDays = [];
            foreach ($officeOpenDays as $dayIndex) {
                $dayIndex = (int)$dayIndex;
                if ($dayIndex >= 0 && $dayIndex <= 6) {
                    $formattedOfficeOpenDays[] = [
                        'day_index' => $dayIndex,
                        'day_name' => $dayNames[$dayIndex],
                    ];
                }
            }
            
            // Use shift-specific settings if available, otherwise fall back to global settings
            $maxCheckInAllowed = $shift && $shift->clockin_in_day ? $shift->clockin_in_day : $attendanceSettings->clockin_in_day;
            $startTime = $shift && $shift->office_start_time ? $shift->office_start_time : $attendanceSettings->office_start_time;
            $endTime = $shift && $shift->office_end_time ? $shift->office_end_time : $attendanceSettings->office_end_time;
            $halfDayTime = $shift && $shift->halfday_mark_time ? $shift->halfday_mark_time : $attendanceSettings->halfday_mark_time;
            $lateMarkDuration = $shift && $shift->late_mark_duration ? $shift->late_mark_duration : $attendanceSettings->late_mark_duration;
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'start_time' => $startTime,
                    'half_day' => $halfDayTime,
                    'end_time' => $endTime,
                    'late_mark_after_minutes' => $lateMarkDuration,
                    'maximum_check_in_allowed_in_a_day' => $maxCheckInAllowed,
                    'office_open_days' => $formattedOfficeOpenDays,
                    'current_shift' => $shift ? [
                        'id' => $shift->id,
                        'name' => $shift->shift_name,
                        'short_code' => $shift->shift_short_code,
                        'color' => $shift->color,
                        'office_start_time' => $shift->office_start_time,
                        'office_end_time' => $shift->office_end_time,
                        'auto_clock_out_time' => $shift->auto_clock_out_time,
                        'halfday_mark_time' => $shift->halfday_mark_time,
                        'late_mark_duration' => $shift->late_mark_duration,
                        'clockin_in_day' => $shift->clockin_in_day,
                        'office_open_days' => $shift->office_open_days,
                        'early_clock_in' => $shift->early_clock_in,
                    ] : null,
                    'settings' => [
                        'restrict_clockin' => $attendanceSettings->restrict_clockin,
                        'early_clock_in' => $attendanceSettings->early_clock_in ?? 'no',
                        'auto_clock_in' => $attendanceSettings->auto_clock_in,
                        'allow_shift_change' => $attendanceSettings->allow_shift_change,
                        'show_clock_in_button' => $attendanceSettings->show_clock_in_button,
                    ],
                    'timezone' => $userTimezone,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get shift details error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get shift details: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get the current user's allowed clock-in methods
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getClockInMethods()
    {
        try {
            $user = Auth::user();
            $employeeDetail = $user->employeeDetail;
            
            $allowedMethods = $employeeDetail?->allowed_clock_in_methods ?? [];
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'allowed_methods' => $allowedMethods,
                    'available_methods' => \App\Enums\ClockInMethod::all(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get clock in methods error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get clock-in methods: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the current user's allowed clock-in methods
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateClockInMethods(Request $request)
    {
        try {
            $request->validate([
                'allowed_methods' => 'required|array',
                'allowed_methods.*' => 'string|in:web,mobile,desktop,qr_scan',
            ]);

            $user = Auth::user();
            $employeeDetail = $user->employeeDetail;

            if (!$employeeDetail) {
                $employeeDetail = $user->employee()->firstOrCreate([
                    'user_id' => $user->id,
                ]);
            }

            $employeeDetail->update([
                'allowed_clock_in_methods' => $request->input('allowed_methods'),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Clock-in methods updated successfully',
                'data' => [
                    'allowed_methods' => $employeeDetail->allowed_clock_in_methods,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update clock in methods error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update clock-in methods: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format duration in seconds to human readable format like admin panel
     * 
     * @param int $seconds
     * @return string
     */
    private function formatDurationLikeAdmin($seconds)
    {
        if ($seconds <= 0) {
            return '0s';
        }
        
        return CarbonInterval::seconds($seconds)->cascade()->forHumans(['short' => true]);
    }
}
