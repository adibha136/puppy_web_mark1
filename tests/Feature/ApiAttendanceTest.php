<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use Carbon\Carbon;

class ApiAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create([
            'status' => 'active',
            'login' => 'enable',
        ]);
        
        // Create an API token for the user
        $this->token = $this->user->createToken('test-token')->plainTextToken;
        
        // Create attendance settings
        AttendanceSetting::create([
            'office_start_time' => '09:00:00',
            'office_end_time' => '17:00:00',
            'restrict_clockin' => 'no',
            'default_employee_shift' => 1,
            'show_clock_in_button' => 'yes',
            'employee_clock_in_out' => 'yes',
        ]);
    }

    /**
     * Test clock in endpoint
     *
     * @return void
     */
    public function test_user_can_clock_in()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-in', [
            'working_from' => 'office',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'clock_in_time',
                    'working_from',
                    'late',
                    'shift'
                ]
            ]);

        // Verify attendance record was created
        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->user->id,
            'clock_in_time' => now(),
            'clock_out_time' => null,
        ]);
    }

    /**
     * Test user cannot clock in twice in the same day
     *
     * @return void
     */
    public function test_user_cannot_clock_in_twice_in_same_day()
    {
        // First clock in
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-in');

        // Try to clock in again
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-in');

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'You are already clocked in for today'
            ]);
    }

    /**
     * Test clock out endpoint
     *
     * @return void
     */
    public function test_user_can_clock_out()
    {
        // First clock in
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-in');

        // Then clock out
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-out');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'clock_in_time',
                    'clock_out_time',
                    'duration_minutes',
                    'duration_hours',
                    'half_day'
                ]
            ]);

        // Verify attendance record was updated
        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->user->id,
            'clock_out_time' => now(),
        ]);
    }

    /**
     * Test user cannot clock out without clocking in first
     *
     * @return void
     */
    public function test_user_cannot_clock_out_without_clocking_in()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-out');

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'No active clock in found for today'
            ]);
    }

    /**
     * Test get today's attendance endpoint
     *
     * @return void
     */
    public function test_user_can_get_today_attendance()
    {
        // Create an attendance record
        Attendance::create([
            'user_id' => $this->user->id,
            'clock_in_time' => now(),
            'clock_out_time' => now()->addHours(8),
            'working_from' => 'office',
            'status' => 'completed',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/attendance/today');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id',
                    'clock_in_time',
                    'clock_out_time',
                    'working_from',
                    'status',
                    'duration_minutes',
                    'duration_hours'
                ]
            ]);
    }

    /**
     * Test get today's attendance when no record exists
     *
     * @return void
     */
    public function test_get_today_attendance_returns_null_when_no_record()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/attendance/today');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'No attendance record found for today',
                'data' => null
            ]);
    }

    /**
     * Test get attendance history endpoint
     *
     * @return void
     */
    public function test_user_can_get_attendance_history()
    {
        // Create attendance records
        Attendance::create([
            'user_id' => $this->user->id,
            'clock_in_time' => now()->subDays(5),
            'clock_out_time' => now()->subDays(5)->addHours(8),
            'working_from' => 'office',
            'status' => 'completed',
        ]);

        Attendance::create([
            'user_id' => $this->user->id,
            'clock_in_time' => now()->subDays(3),
            'working_from' => 'remote',
            'status' => 'present',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/attendance/history');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'date',
                        'clock_in_time',
                        'clock_out_time',
                        'working_from',
                        'status',
                        'duration_minutes',
                        'duration_hours'
                    ]
                ]
            ]);

        // Should return 2 records
        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Test get attendance history with date range
     *
     * @return void
     */
    public function test_user_can_get_attendance_history_with_date_range()
    {
        // Create attendance records
        Attendance::create([
            'user_id' => $this->user->id,
            'clock_in_time' => now()->subDays(10),
            'clock_out_time' => now()->subDays(10)->addHours(8),
            'working_from' => 'office',
            'status' => 'completed',
        ]);

        Attendance::create([
            'user_id' => $this->user->id,
            'clock_in_time' => now()->subDays(5),
            'clock_out_time' => now()->subDays(5)->addHours(8),
            'working_from' => 'office',
            'status' => 'completed',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/attendance/history?start_date=' . now()->subDays(7)->format('Y-m-d') . '&end_date=' . now()->subDays(3)->format('Y-m-d'));

        $response->assertStatus(200);

        // Should return 1 record (within the date range)
        $this->assertCount(1, $response->json('data'));
    }

    /**
     * Test authentication is required for all endpoints
     *
     * @return void
     */
    public function test_authentication_is_required()
    {
        $endpoints = [
            'POST /api/attendance/clock-in',
            'POST /api/attendance/clock-out',
            'GET /api/attendance/today',
            'GET /api/attendance/history',
        ];

        foreach ($endpoints as $endpoint) {
            $method = explode(' ', $endpoint)[0];
            $url = explode(' ', $endpoint)[1];

            $response = $this->$methodJson($url);
            $response->assertStatus(401);
        }
    }

    /**
     * Test validation for clock in endpoint
     *
     * @return void
     */
    public function test_clock_in_validation()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/attendance/clock-in', [
            'working_from' => 'invalid_value',
            'latitude' => 91, // Invalid latitude
            'longitude' => 181, // Invalid longitude
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['working_from', 'latitude', 'longitude']);
    }

    /**
     * Test validation for attendance history endpoint
     *
     * @return void
     */
    public function test_attendance_history_validation()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/attendance/history?start_date=invalid-date&end_date=2023-13-01');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_date', 'end_date']);
    }
}
