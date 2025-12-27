<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DebugUserAccess extends Command
{
    protected $signature = 'debug:user-access {--user= : User email}';
    protected $description = 'Debug user access settings';

    public function handle()
    {
        $email = $this->option('user') ?: 'admin@renacto.com';
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: $email");
            return;
        }

        $this->info("=== User Access Debug ===");
        $this->line("User ID: {$user->id}");
        $this->line("Email: {$user->email}");
        $this->line("Company ID: {$user->company_id}");
        $this->line("Admin Approval: " . ($user->admin_approval ? 'YES' : 'NO'));

        $roleUsers = DB::table('role_user')
            ->where('user_id', $user->id)
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->select('roles.id', 'roles.name', 'roles.display_name')
            ->get();

        $this->line("\nDirect Role-User Entries: " . count($roleUsers));
        foreach ($roleUsers as $ru) {
            $this->line("  - {$ru->name} ({$ru->display_name})");
        }

        $moduleSettings = DB::table('module_settings')
            ->where('type', 'admin')
            ->where('status', 'active')
            ->get();

        $this->line("\nActive Admin Module Settings: " . count($moduleSettings));
        foreach ($moduleSettings as $ms) {
            $this->line("  - {$ms->module_name}");
        }

        $this->line("\nCalling user_modules()...");
        $modules = user_modules($user->id);
        $this->line("Result: " . count($modules ?? []));
        if ($modules) {
            foreach ($modules as $m) {
                $this->line("  - $m");
            }
        }

        $this->line("\nChecking user() helper...");
        if (!auth()->check()) {
            $this->warn("User is not authenticated! Auth::check() returned false");
        } else {
            $this->info("User is authenticated");
            $this->line("Auth user ID: " . auth()->id());
        }
    }
}
?>
