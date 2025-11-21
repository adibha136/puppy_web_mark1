<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Project;
use App\Models\TaskCategory;
use App\Models\TaskboardColumn;
use App\Models\ProjectMilestone;
use App\Models\TaskLabelList;

class CreateTaskApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $project;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        // Create a test project
        $this->project = Project::factory()->create([
            'added_by' => $this->user->id,
        ]);

        // Create a task board column
        $this->boardColumn = TaskboardColumn::factory()->create([
            'column_name' => 'To Do',
            'priority' => 1,
        ]);

        // Get API token for the user
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $this->token = $response->json('data.token');
    }

    /** @test */
    public function it_creates_a_task_with_required_fields()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'status' => 'pending',
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'title',
                    'description',
                    'project_id',
                    'project',
                    'start_date',
                    'due_date',
                    'priority',
                    'status',
                    'assigned_to',
                    'assignees',
                    'is_private',
                    'is_billable',
                    'repeat',
                    'repeat_every',
                    'cycles',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $this->assertDatabaseHas('tasks', [
            'heading' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'status' => 'pending',
            'added_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_creates_a_task_with_all_fields()
    {
        $taskData = [
            'title' => 'Complete Project Documentation',
            'task_category' => 'Documentation',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'due_date' => '2025-01-20',
            'status' => 'in progress',
            'assigned_to' => [$this->user->id],
            'label' => 'Urgent',
            'milestones' => 'Milestone 1',
            'priority' => 'high',
            'is_private' => true,
            'is_billable' => true,
            'repeat' => true,
            'repeat_every' => 7,
            'cycles' => 4,
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Task created successfully',
            ]);

        $this->assertDatabaseHas('tasks', [
            'heading' => 'Complete Project Documentation',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'due_date' => '2025-01-20',
            'priority' => 'high',
            'status' => 'in progress',
            'is_private' => 1,
            'billable' => 1,
            'repeat' => 1,
            'repeat_every' => 7,
            'repeat_cycles' => 4,
            'added_by' => $this->user->id,
        ]);

        // Check if the user is assigned to the task
        $this->assertDatabaseHas('task_users', [
            'task_id' => $response->json('data.id'),
            'user_id' => $this->user->id,
            'added_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $taskData = [
            'title' => 'Test Task',
            // Missing required fields: project_id, start_date
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['project_id', 'start_date']);
    }

    /** @test */
    public function it_validates_project_exists()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => 99999, // Non-existent project ID
            'start_date' => '2025-01-16',
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['project_id']);
    }

    /** @test */
    public function it_validates_date_format()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => 'invalid-date', // Invalid date format
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_date']);
    }

    /** @test */
    public function it_validates_due_date_after_start_date()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-20',
            'due_date' => '2025-01-16', // Due date before start date
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    /** @test */
    public function it_validates_assigned_users_exist()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'assigned_to' => [99999], // Non-existent user ID
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['assigned_to.0']);
    }

    /** @test */
    public function it_requires_authentication()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
        ];

        $response = $this->postJson('/api/tasks/create', $taskData);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_sets_default_values()
    {
        $taskData = [
            'title' => 'Test Task',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(201);

        $taskId = $response->json('data.id');
        
        // Check default values
        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'priority' => 'medium', // Default priority
            'status' => 'pending', // Default status
            'is_private' => 0, // Default false
            'billable' => 1, // Default true
            'repeat' => 0, // Default false
        ]);
    }

    /** @test */
    public function it_creates_task_without_due_date()
    {
        $taskData = [
            'title' => 'Test Task Without Due Date',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'due_date' => null, // No due date
        ];

        $response = $this->postJson('/api/tasks/create', $taskData, [
            'Authorization' => 'Bearer ' . $this->token,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('tasks', [
            'heading' => 'Test Task Without Due Date',
            'project_id' => $this->project->id,
            'start_date' => '2025-01-16',
            'due_date' => null,
        ]);
    }
}
