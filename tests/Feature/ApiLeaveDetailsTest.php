<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiLeaveDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $admin;
    protected $leaveType;
    protected $leave;

    protected function setUp(): void
    {
        parent::setUp();

        // Create leave type
        $this->leaveType = LeaveType::factory()->create([
            'type_name' => 'Annual Leave',
            'no_of_leaves' => 20,
            'paid' => 1,
        ]);

        // Create a regular user
        $this->user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        // Create admin user
        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        // Create employee role
        $employeeRole = Role::factory()->create(['name' => 'employee']);
        $this->user->roles()->attach($employeeRole->id);

        // Create admin role with manage_leaves permission
        $adminRole = Role::factory()->create(['name' => 'admin']);
        $managePermission = Permission::factory()->create(['name' => 'manage_leaves']);
        $adminRole->permissions()->attach($managePermission->id);
        $this->admin->roles()->attach($adminRole->id);

        // Create a leave request
        $this->leave = Leave::factory()->create([
            'user_id' => $this->user->id,
            'leave_type_id' => $this->leaveType->id,
            'duration' => 'full day',
            'leave_date' => now()->addDays(5),
            'reason' => 'Personal vacation',
            'status' => 'pending',
            'paid' => 1,
        ]);
    }

    /**
     * Test authenticated user can view their own leave details
     */
    public function test_user_can_view_own_leave_details()
    {
        $token = $this->getAuthToken($this->user);

        $response = $this->getJson("/api/leaves/{$this->leave->id}", [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Leave retrieved successfully',
                'data' => [
                    'id' => $this->leave->id,
                    'user_id' => $this->user->id,
                    'leave_type_id' => $this->leaveType->id,
                    'duration' => 'full day',
                    'reason' => 'Personal vacation',
                    'status' => 'pending',
                    'paid' => true,
                ],
            ])
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'leave_type_id',
                    'duration',
                    'leave_date',
                    'reason',
                    'status',
                    'paid',
                    'count',
                    'created_at',
                    'updated_at',
                    'user' => [
                        'id',
                        'name',
                        'email',
                    ],
                    'type' => [
                        'id',
                        'type_name',
                    ],
                    'files',
                ],
            ]);
    }

    /**
     * Test unauthenticated user cannot view leave details
     */
    public function test_unauthenticated_user_cannot_view_leave_details()
    {
        $response = $this->getJson("/api/leaves/{$this->leave->id}");

        $response->assertStatus(401);
    }

    /**
     * Test viewing non-existent leave returns 404
     */
    public function test_viewing_non_existent_leave_returns_404()
    {
        $token = $this->getAuthToken($this->user);

        $response = $this->getJson('/api/leaves/999999', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(404);
    }

    /**
     * Test viewing approved leave with approval details
     */
    public function test_viewing_approved_leave_with_approval_details()
    {
        $approvedLeave = Leave::factory()->create([
            'user_id' => $this->user->id,
            'leave_type_id' => $this->leaveType->id,
            'duration' => 'full day',
            'leave_date' => now()->addDays(10),
            'reason' => 'Medical reason',
            'status' => 'approved',
            'approved_by' => $this->admin->id,
            'approved_at' => now(),
            'approve_reason' => 'Approved for medical leave',
            'paid' => 1,
        ]);

        $token = $this->getAuthToken($this->user);

        $response = $this->getJson("/api/leaves/{$approvedLeave->id}", [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $approvedLeave->id,
                    'status' => 'approved',
                    'approve_reason' => 'Approved for medical leave',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'approved_at',
                    'approvedBy' => [
                        'id',
                        'name',
                    ],
                ],
            ]);
    }

    /**
     * Test viewing rejected leave with rejection details
     */
    public function test_viewing_rejected_leave_with_rejection_details()
    {
        $rejectedLeave = Leave::factory()->create([
            'user_id' => $this->user->id,
            'leave_type_id' => $this->leaveType->id,
            'duration' => 'half day',
            'leave_date' => now()->addDays(15),
            'reason' => 'Personal reasons',
            'status' => 'rejected',
            'reject_reason' => 'Cannot approve at this time',
            'half_day_type' => 'first_half',
            'paid' => 0,
        ]);

        $token = $this->getAuthToken($this->user);

        $response = $this->getJson("/api/leaves/{$rejectedLeave->id}", [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $rejectedLeave->id,
                    'status' => 'rejected',
                    'reject_reason' => 'Cannot approve at this time',
                    'duration' => 'half day',
                    'half_day_type' => 'first_half',
                    'paid' => false,
                ],
            ]);
    }

    /**
     * Helper method to get authentication token
     */
    private function getAuthToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        return $response->json('data.access_token');
    }
}
