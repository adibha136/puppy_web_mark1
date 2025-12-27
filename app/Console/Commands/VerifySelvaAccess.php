<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifySelvaAccess extends Command
{
    protected $signature = 'verify:selva-access';
    protected $description = 'Verify Selva Kumar can access Microsoft To Do';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();

        $this->info("=== Verifying Selva Kumar Access ===\n");
        $this->line("User: {$user->name}");
        $this->line("Company ID: {$user->company_id}");

        $userRoles = $user->roles()->pluck('name')->toArray();
        $this->line("Roles: " . implode(', ', $userRoles));

        // Simulate the middleware check
        $hasTasksModule = DB::table('module_settings')
            ->where('company_id', $user->company_id)
            ->where('module_name', 'tasks')
            ->where('status', 'active')
            ->whereIn('type', $userRoles)
            ->exists();

        $this->line("\n=== Middleware Check Result ===");
        if ($hasTasksModule) {
            $this->info("✓ HAS ACCESS to Microsoft To Do (tasks module is enabled)");
        } else {
            $this->error("✗ NO ACCESS to Microsoft To Do (tasks module is disabled)");
        }
    }
}
