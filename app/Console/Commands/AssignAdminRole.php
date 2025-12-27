<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Role;
use App\Models\RoleUser;
use Illuminate\Console\Command;

class AssignAdminRole extends Command
{
    protected $signature = 'user:assign-admin-role {--user= : User email}';
    protected $description = 'Assign admin role to a user';

    public function handle()
    {
        $email = $this->option('user') ?: 'admin@renacto.com';
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: $email");
            return;
        }

        $this->info("=== Assigning Admin Role ===");
        $this->line("User: {$user->email}");

        $adminRole = Role::where('name', 'admin')->first();
        if (!$adminRole) {
            $this->error("Admin role not found");
            return;
        }

        $this->line("Admin Role ID: {$adminRole->id}");

        $exists = RoleUser::where('user_id', $user->id)
            ->where('role_id', $adminRole->id)
            ->exists();

        if ($exists) {
            $this->info("✓ User already has admin role");
        } else {
            RoleUser::create([
                'user_id' => $user->id,
                'role_id' => $adminRole->id,
            ]);
            $this->info("✓ Admin role assigned to user");
        }

        \cache()->flush();
        $this->info("✓ Cache cleared");

        $roles = user_roles($user->id);
        $this->line("\nUser Roles: " . count($roles ?? []));
        foreach ($roles ?? [] as $role) {
            $this->line("  - $role");
        }

        $modules = user_modules($user->id);
        $this->line("\nAvailable Modules: " . count($modules ?? []));
        foreach ($modules ?? [] as $mod) {
            $this->line("  - $mod");
        }
    }
}
?>
