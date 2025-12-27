<?php

namespace App\Console\Commands;

use App\Http\Controllers\MicrosoftToDoController;
use App\Models\User;
use App\Services\MicrosoftToDoService;
use Illuminate\Console\Command;

class SimulateMicrosoftToDoIndex extends Command
{
    protected $signature = 'simulate:microsoft-todo-index';
    protected $description = 'Simulate the Microsoft To Do index action';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        
        $this->info("=== Simulating MicrosoftToDoController@index for Selva Kumar ===\n");

        // Authenticate as Selva
        \Auth::setUser($user);

        $service = app(MicrosoftToDoService::class);

        // Simulate the index method
        $this->line("Step 1: Fetch all tasks");
        $result = $service->fetchAllTodoTasks($user);

        $this->line("Success: " . ($result['success'] ? 'YES' : 'NO'));

        if (!$result['success']) {
            $this->error("✗ Failed to fetch tasks: {$result['error']}");
            return;
        }

        $tasks = $result['data'] ?? [];
        $groupedTasks = collect($tasks)->groupBy('listDisplayName')->toArray();

        $this->info("\nStep 2: Data that would be passed to view");
        $this->line("pageTitle: Microsoft To Do");
        $this->line("pageIcon: fa-tasks");
        $this->line("tasks count: " . count($tasks));
        $this->line("groupedTasks count: " . count($groupedTasks));
        $this->line("taskCount: " . count($tasks));
        $this->line("error: null");

        $this->info("\nStep 3: View would display:");
        if (count($tasks) > 0) {
            $this->info("✓ Would show tasks (taskCount > 0)");
            $this->line("Groups:");
            foreach ($groupedTasks as $listName => $listTasks) {
                $this->line("  - $listName: " . count($listTasks) . " tasks");
            }
        } else {
            $this->warn("Would show 'No records found'");
        }
    }
}
