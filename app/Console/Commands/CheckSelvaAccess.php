<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckSelvaAccess extends Command
{
    protected $signature = 'debug:selva-access';
    protected $description = 'Check access permissions for Selva Kumar';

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

        foreach ($roles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $this->line("\nRole: {$role->name} (ID: {$role->id})");
                
                $modules = DB::table('module_settings')
                    ->where('role_id', $role->id)
                    ->where('status', 1)
                    ->pluck('module_name')->toArray();
                
                $this->info("Enabled modules: " . implode(', ', $modules));
                
                $hasTasksModule = DB::table('module_settings')
                    ->where('role_id', $role->id)
                    ->where('module_name', 'tasks')
                    ->where('status', 1)
                    ->exists();
                
                $this->info("Has tasks module: " . ($hasTasksModule ? 'YES' : 'NO'));
            }
        }

        // Check admin role for comparison
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $this->line("\n--- Admin Role for Comparison ---");
            $this->info("Admin Role ID: {$adminRole->id}");
            
            $adminModules = DB::table('module_settings')
                ->where('role_id', $adminRole->id)
                ->where('status', 1)
                ->pluck('module_name')->toArray();
            
            $this->info("Admin enabled modules: " . implode(', ', $adminModules));
            
            $adminHasTasks = DB::table('module_settings')
                ->where('role_id', $adminRole->id)
                ->where('module_name', 'tasks')
                ->where('status', 1)
                ->exists();
            
            $this->info("Admin has tasks module: " . ($adminHasTasks ? 'YES' : 'NO'));
        }
    }
}
