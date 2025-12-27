<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MicrosoftToDoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DebugSelvaTasksDisplay extends Command
{
    protected $signature = 'debug:selva-tasks';
    protected $description = 'Debug why tasks are not showing for Selva';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        $company = $user->company;

        $this->info("=== Debugging Tasks Display for Selva Kumar ===\n");
        
        $this->line("User: {$user->name}");
        $this->line("Company: {$company->name}");
        $this->line("Company ID: {$company->id}");

        // Check if tokens exist
        $this->info("\n=== Microsoft Tokens ===");
        $this->line("Access Token: " . (empty($company->outlook_access_token) ? 'MISSING' : 'EXISTS (length: ' . strlen($company->outlook_access_token) . ')'));
        $this->line("Refresh Token: " . (empty($company->outlook_refresh_token) ? 'MISSING' : 'EXISTS (length: ' . strlen($company->outlook_refresh_token) . ')'));
        $this->line("Token Expires At: " . ($company->outlook_token_expires_at ?? 'NULL'));

        if (empty($company->outlook_access_token)) {
            $this->error("\n✗ ERROR: No Microsoft access token found!");
            $this->line("User needs to authenticate with Microsoft first.");
            return;
        }

        // Test the service
        $this->info("\n=== Testing MicrosoftToDoService ===");
        $service = app(MicrosoftToDoService::class);
        
        $validation = $service->validateMicrosoftAccess($user);
        $this->line("Validation Result: " . json_encode($validation));

        if (!$validation['success']) {
            $this->error("✗ Validation failed: {$validation['error']}");
            return;
        }

        // Try to fetch lists first
        $this->info("\n=== Fetching To Do Lists ===");
        $listsResult = $service->fetchTodoLists($user);
        $this->line("Lists Success: " . ($listsResult['success'] ? 'YES' : 'NO'));
        
        if (!$listsResult['success']) {
            $this->error("✗ Failed to fetch lists: {$listsResult['error']}");
            return;
        }

        $lists = $listsResult['data'] ?? [];
        $this->info("✓ Found " . count($lists) . " lists");
        
        // Try to fetch all tasks
        $this->info("\n=== Fetching All Tasks ===");
        $tasksResult = $service->fetchAllTodoTasks($user);
        $this->line("Tasks Success: " . ($tasksResult['success'] ? 'YES' : 'NO'));
        
        if (!$tasksResult['success']) {
            $this->error("✗ Failed to fetch tasks: {$tasksResult['error']}");
            return;
        }

        $tasks = $tasksResult['data'] ?? [];
        $this->info("✓ Found " . count($tasks) . " total tasks");
        
        if (count($tasks) === 0) {
            $this->warn("No tasks found (but API call was successful)");
        } else {
            foreach (array_slice($tasks, 0, 3) as $task) {
                $this->line("  - {$task['title']} (List: {$task['listDisplayName']})");
            }
        }
    }
}
