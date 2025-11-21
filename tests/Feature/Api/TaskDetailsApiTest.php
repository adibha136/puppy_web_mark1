<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\Project;
use App\Models\TaskUser;
use App\Models\TaskComment;
use App\Models\SubTask;
use App\Models\TaskFile;
use App\Models\ProjectTimeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class TaskDetailsApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $project;
    protected $task;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->project = Project::factory()->create();
        $this->task = Task::factory()->create([
            'project_id' => $this->project->id,
            'heading' => 'Test Task',
            'description' => 'This is a test task description',
            'priority' => 'high',
            'status' => 'in progress',
            'start_date' => now(),
            'due_date' => now()->addDays(7),
        ]);
        
        // Assign user to task
        TaskUser::create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'added_by' => $this->user->id,
        ]);
    }

    public function test_can_retrieve_task_details_successfully()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'heading',
                    'description',
                    'project_id',
                    'start_date',
                    'due_date',
                    'priority',
                    'status',
                    'is_private',
                    'billable',
                    'estimate_hours',
                    'estimate_minutes',
                    'created_at',
                    'updated_at',
                    'category',
                    'board_column',
                    'milestone',
                    'created_by',
                    'added_by_user',
                    'users',
                    'labels',
                    'subtasks',
                    'comments',
                    'files',
                    'time_logged_entries',
                    'project',
                    'subtask_count',
                    'comment_count',
                    'file_count',
                    'time_logged',
                    'is_overdue'
                ]
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Task retrieved successfully',
                'data' => [
                    'id' => $this->task->id,
                    'heading' => 'Test Task',
                    'description' => 'This is a test task description',
                    'priority' => 'high',
                    'status' => 'in progress',
                ]
            ]);
    }

    public function test_task_details_include_related_data()
    {
        // Create related data
        $subtask = SubTask::factory()->create([
            'task_id' => $this->task->id,
            'title' => 'Test Subtask',
            'status' => 'pending'
        ]);

        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'comment' => 'Test comment',
            'updated_by' => $this->user->id
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        // Check subtasks are included
        $this->assertIsArray($data['subtasks']);
        $this->assertCount(1, $data['subtasks']);
        $this->assertEquals('Test Subtask', $data['subtasks'][0]['title']);
        
        // Check comments are included
        $this->assertIsArray($data['comments']);
        $this->assertCount(1, $data['comments']);
        $this->assertEquals('Test comment', $data['comments'][0]['comment']);
        
        // Check files array exists
        $this->assertIsArray($data['files']);
        
        // Check time logged entries array exists
        $this->assertIsArray($data['time_logged_entries']);
        
        // Check statistics
        $this->assertEquals(1, $data['subtask_count']);
        $this->assertEquals(1, $data['comment_count']);
        $this->assertEquals(0, $data['file_count']);
    }

    public function test_task_details_include_assignee_information()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        // Check users array
        $this->assertIsArray($data['users']);
        $this->assertCount(1, $data['users']);
        $this->assertEquals($this->user->id, $data['users'][0]['id']);
        $this->assertEquals($this->user->name, $data['users'][0]['name']);
        $this->assertEquals($this->user->email, $data['users'][0]['email']);
    }

    public function test_task_details_include_project_information()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        // Check project information
        $this->assertIsArray($data['project']);
        $this->assertEquals($this->project->id, $data['project']['id']);
        $this->assertEquals($this->project->project_name, $data['project']['name']);
        $this->assertEquals($this->project->project_short_code, $data['project']['short_code']);
    }

    public function test_overdue_task_detection()
    {
        // Create an overdue task
        $overdueTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'due_date' => now()->subDays(1),
            'status' => 'in progress'
        ]);
        
        TaskUser::create([
            'task_id' => $overdueTask->id,
            'user_id' => $this->user->id,
            'added_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$overdueTask->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertTrue($data['is_overdue']);
    }

    public function test_completed_task_not_overdue()
    {
        // Create a completed task that's past due date
        $completedTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'due_date' => now()->subDays(1),
            'status' => 'completed'
        ]);
        
        TaskUser::create([
            'task_id' => $completedTask->id,
            'user_id' => $this->user->id,
            'added_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$completedTask->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertFalse($data['is_overdue']);
    }

    public function test_cannot_retrieve_task_without_authentication()
    {
        $response = $this->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(401);
    }

    public function test_cannot_retrieve_nonexistent_task()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/tasks/999999');

        $response->assertStatus(404);
    }

    public function test_cannot_retrieve_task_without_permission()
    {
        // Create another user and task they don't have access to
        $otherUser = User::factory()->create();
        $otherProject = Project::factory()->create();
        $otherTask = Task::factory()->create(['project_id' => $otherProject->id]);

        $response = $this->actingAs($otherUser, 'api')
            ->getJson("/api/tasks/{$otherTask->id}");

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'You do not have permission to view this task'
            ]);
    }

    public function test_response_format_matches_documentation()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson("/api/tasks/{$this->task->id}");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        // Verify all required fields are present
        $requiredFields = [
            'id', 'heading', 'description', 'project_id', 'start_date', 'due_date',
            'priority', 'status', 'is_private', 'billable', 'estimate_hours',
            'estimate_minutes', 'created_at', 'updated_at', 'users', 'labels',
            'subtasks', 'comments', 'files', 'time_logged_entries', 'project',
            'subtask_count', 'comment_count', 'file_count', 'time_logged', 'is_overdue'
        ];
        
        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $data, "Missing required field: {$field}");
        }
        
        // Verify data types
        $this->assertIsInt($data['id']);
        $this->assertIsString($data['heading']);
        $this->assertIsString($data['priority']);
        $this->assertIsString($data['status']);
        $this->assertIsBool($data['is_private']);
        $this->assertIsBool($data['billable']);
        $this->assertIsArray($data['users']);
        $this->assertIsArray($data['labels']);
        $this->assertIsArray($data['subtasks']);
        $this->assertIsArray($data['comments']);
        $this->assertIsArray($data['files']);
        $this->assertIsArray($data['time_logged_entries']);
        $this->assertIsInt($data['subtask_count']);
        $this->assertIsInt($data['comment_count']);
        $this->assertIsInt($data['file_count']);
        $this->assertIsBool($data['is_overdue']);
    }
}