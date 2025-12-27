<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestUserModulesSimple extends Command
{
    protected $signature = 'debug:test-modules-simple';
    protected $description = 'Test user_modules function simply';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        $userId = $user->id;

        $this->info("User ID: {$userId}");
        $this->info("Company ID: " . $user->company_id);
        
        $roles = $user->roles()->pluck('name')->toArray();
        $this->info("Roles: " . implode(', ', $roles));

        // Manually execute what user_modules should do
        $this->info("\n=== Testing inline code ===");
        
        $modules = DB::table('module_settings')
            ->where('company_id', $user->company_id)
            ->where('status', 'active')
            ->whereIn('type', $roles)
            ->pluck('module_name')
            ->toArray();

        $this->info("Inline result: " . implode(', ', $modules));
        $this->info("Count: " . count($modules));
        
        if (in_array('tasks', $modules)) {
            $this->info("✓ 'tasks' is in modules");
        } else {
            $this->error("✗ 'tasks' is NOT in modules");
        }
    }
}
