<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DebugUserModulesFunction extends Command
{
    protected $signature = 'debug:user-modules-func';
    protected $description = 'Debug user_modules function';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        $userId = $user->id;

        $this->info("Testing user_modules() function for user ID: {$userId}");

        $userRoles = $user->roles()->pluck('name')->toArray();
        $this->line("User roles: " . implode(', ', $userRoles));

        $companyId = $user->company_id;
        $this->line("Company ID: " . $companyId);

        $modules = DB::table('module_settings')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereIn('type', $userRoles)
            ->pluck('module_name')
            ->toArray();

        $this->line("Modules from DB query: " . implode(', ', $modules));

        $funcResult = user_modules($userId);
        $this->line("Result from user_modules() function: " . implode(', ', $funcResult));

        if ($funcResult === $modules) {
            $this->info("✓ Results match!");
        } else {
            $this->error("✗ Results don't match");
            $this->line("DB Result: " . json_encode($modules));
            $this->line("Function Result: " . json_encode($funcResult));
        }
    }
}
