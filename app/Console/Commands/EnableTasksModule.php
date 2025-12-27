<?php

namespace App\Console\Commands;

use App\Models\Module;
use App\Models\User;
use Illuminate\Console\Command;

class EnableTasksModule extends Command
{
    protected $signature = 'enable:tasks-module {--user= : User email}';
    protected $description = 'Enable tasks module for a user';

    public function handle()
    {
        $email = $this->option('user') ?: 'admin@renacto.com';
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: $email");
            return;
        }

        $this->info("=== Enabling Tasks Module ===");
        $this->line("User: {$user->email}");

        $module = Module::where('module_name', 'tasks')->first();
        if (!$module) {
            $this->error("Tasks module not found");
            return;
        }

        $user->modules()->syncWithoutDetaching([$module->id]);

        $this->info("✓ Tasks module enabled for {$user->email}");

        $modules = user_modules($user->id);
        $this->line("\nEnabled Modules: " . count($modules));
        foreach ($modules as $mod) {
            $this->line("  - $mod");
        }
    }
}
?>
