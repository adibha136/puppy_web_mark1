<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MicrosoftToDoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\View;

class TestViewRendering extends Command
{
    protected $signature = 'test:view-rendering';
    protected $description = 'Test view rendering with actual data';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        \Auth::setUser($user);

        $this->info("=== Testing View Rendering ===\n");

        $service = app(MicrosoftToDoService::class);
        $result = $service->fetchAllTodoTasks($user);

        if (!$result['success']) {
            $this->error("✗ Failed to fetch tasks: {$result['error']}");
            return;
        }

        $tasks = $result['data'] ?? [];
        $groupedTasks = collect($tasks)->groupBy('listDisplayName')->toArray();

        // Prepare data like the controller does
        $data = [
            'pageTitle' => 'Microsoft To Do',
            'pageIcon' => 'fa-tasks',
            'tasks' => $tasks,
            'groupedTasks' => $groupedTasks,
            'taskCount' => count($tasks),
            'error' => null,
            'user' => $user,
            'company' => $user->company,
        ];

        $this->info("Data being passed to view:");
        $this->line("  pageTitle: " . $data['pageTitle']);
        $this->line("  pageIcon: " . $data['pageIcon']);
        $this->line("  taskCount: " . $data['taskCount']);
        $this->line("  groupedTasks: " . count($data['groupedTasks']) . " groups");
        $this->line("  error: " . ($data['error'] ?? 'null'));

        // Try to render the view
        $this->info("\nAttempting to render view...");
        try {
            $html = View::make('microsoft-todo.index', $data)->render();
            
            $this->info("✓ View rendered successfully");
            $this->line("\nView output length: " . strlen($html) . " chars");

            // Check if tasks are in the HTML
            if (strpos($html, $tasks[0]['title'] ?? '') !== false) {
                $this->info("✓ Task titles found in rendered HTML");
            } else {
                $this->warn("⚠ Task titles NOT found in rendered HTML");
                $this->line("First task title: " . ($tasks[0]['title'] ?? 'N/A'));
            }

            // Check for "No records found"
            if (strpos($html, 'noRecordFound') !== false) {
                $this->warn("⚠ 'No records found' message is in the rendered HTML");
            }

            // Check for task count badge
            if (strpos($html, (string)$data['taskCount']) !== false) {
                $this->info("✓ Task count badge found in HTML");
            } else {
                $this->warn("⚠ Task count badge NOT found in HTML");
            }

        } catch (\Exception $e) {
            $this->error("✗ Error rendering view: " . $e->getMessage());
            $this->line($e->getTraceAsString());
        }
    }
}
