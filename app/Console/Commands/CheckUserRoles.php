<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CheckUserRoles extends Command
{
    protected $signature = 'check:user-roles {--user= : User email}';
    protected $description = 'Check user roles';

    public function handle()
    {
        $email = $this->option('user') ?: 'admin@renacto.com';
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: $email");
            return;
        }

        $this->info("=== User Roles ===");
        $this->line("User: {$user->email}");
        $this->line("Company ID: {$user->company_id}");
        $this->line("Admin Approval: " . ($user->admin_approval ? 'YES' : 'NO'));

        $roles = user_roles($user->id);
        $this->line("\nRoles: " . count($roles ?? []));
        if ($roles) {
            foreach ($roles as $role) {
                $this->line("  - $role");
            }
        } else {
            $this->error("User has NO roles assigned!");
        }

        $roleType = ($roles && in_array('admin', $roles)) ? 'admin' : 'employee';
        $moduleSettings = \DB::table('module_settings')
            ->where('type', $roleType)
            ->where('status', 'active')
            ->get();

        $this->line("\nModule Settings for " . (in_array('admin', $roles) ? 'admin' : 'employee') . ": " . count($moduleSettings));
        foreach ($moduleSettings as $setting) {
            $this->line("  - {$setting->module_name} ({$setting->status})");
        }
    }
}
?>
