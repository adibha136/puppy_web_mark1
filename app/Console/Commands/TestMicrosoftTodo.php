<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use App\Services\MicrosoftToDoService;
use Illuminate\Console\Command;

class TestMicrosoftTodo extends Command
{
    protected $signature = 'microsoft:test-todo';
    protected $description = 'Test Microsoft To Do API';

    public function handle()
    {
        $user = User::first();
        if (!$user) {
            $this->error('No user found');
            return;
        }

        $company = $user->company;
        if (!$company) {
            $this->error('User has no company');
            return;
        }

        $this->info('=== Testing Microsoft To Do API ===');
        $this->line('User: ' . $user->email);
        $this->line('Company: ' . $company->id);
        $this->line('Access Token: ' . ($company->outlook_access_token ? 'SET' : 'NOT SET'));
        $this->line('Refresh Token: ' . ($company->outlook_refresh_token ? 'SET' : 'NOT SET'));

        $service = new MicrosoftToDoService();
        
        $this->info('\n--- Validating Access ---');
        $validation = $service->validateMicrosoftAccess($user);
        $this->line('Valid: ' . ($validation['success'] ? 'YES' : 'NO'));
        if (!$validation['success']) {
            $this->line('Error: ' . $validation['error']);
            return;
        }

        $this->info('\n--- Fetching Lists ---');
        $listsResult = $service->fetchTodoLists($user);
        $this->line('Success: ' . ($listsResult['success'] ? 'YES' : 'NO'));
        if ($listsResult['success']) {
            $this->line('Lists: ' . count($listsResult['data']));
            foreach ($listsResult['data'] as $list) {
                $this->line('  - ' . ($list['displayName'] ?? 'N/A') . ' (ID: ' . ($list['id'] ?? 'N/A') . ')');
            }
        } else {
            $this->line('Error: ' . $listsResult['error']);
        }

        $this->info('\n--- Fetching All Tasks ---');
        $tasksResult = $service->fetchAllTodoTasks($user);
        $this->line('Success: ' . ($tasksResult['success'] ? 'YES' : 'NO'));
        $this->line('Tasks: ' . count($tasksResult['data'] ?? []));
        if (!$tasksResult['success']) {
            $this->line('Error: ' . $tasksResult['error']);
        }
    }
}
?>
