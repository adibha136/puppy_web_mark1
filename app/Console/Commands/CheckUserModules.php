<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CheckUserModules extends Command
{
    protected $signature = 'check:user-modules {--user= : User email}';
    protected $description = 'Check enabled modules for a user';

    public function handle()
    {
        $email = $this->option('user') ?: 'admin@renacto.com';
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: $email");
            return;
        }

        $this->info("=== User Modules ===");
        $this->line("User: {$user->email}");
        $this->line("Company: {$user->company_id}");

        $modules = user_modules($user->id);
        $this->line("\nEnabled Modules: " . count($modules));
        foreach ($modules as $module) {
            $this->line("  - $module");
        }

        $this->line("\n'tasks' module enabled: " . (in_array('tasks', $modules) ? 'YES' : 'NO'));
    }
}
?>
