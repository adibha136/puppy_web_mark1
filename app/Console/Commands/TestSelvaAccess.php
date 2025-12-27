<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class TestSelvaAccess extends Command
{
    protected $signature = 'debug:test-selva';
    protected $description = 'Test Selva Kumar access to Microsoft To Do';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        if (!$user) {
            $this->error('Selva Kumar not found');
            return;
        }

        $this->info("User: {$user->name}");
        $this->info("User ID: {$user->id}");
        $this->info("Company ID: {$user->company_id}");

        $roles = $user->roles()->pluck('name')->toArray();
        $this->info("Roles: " . implode(', ', $roles));

        $modules = user_modules($user->id);
        $this->info("Available modules: " . implode(', ', $modules));

        if (in_array('tasks', $modules)) {
            $this->info("✓ Has access to 'tasks' module");
        } else {
            $this->error("✗ Does NOT have access to 'tasks' module");
        }
    }
}
