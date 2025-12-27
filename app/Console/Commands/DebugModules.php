<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DebugModules extends Command
{
    protected $signature = 'debug:modules';
    protected $description = 'Debug module settings';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();

        $this->info("=== User Info ===");
        $this->line("User: " . $user->name);
        $this->line("Company ID: " . $user->company_id);
        $this->line("User Roles:");
        
        $roles = $user->roles()->pluck('name')->toArray();
        foreach ($roles as $role) {
            $this->line("  - " . $role);
        }

        $this->info("\n=== Module Settings Query ===");
        $this->line("Query: WHERE company_id = " . $user->company_id . " AND status = 'active' AND type IN (" . implode(', ', array_map(function($r) { return "'$r'"; }, $roles)) . ")");

        $modules = DB::table('module_settings')
            ->where('company_id', $user->company_id)
            ->where('status', 'active')
            ->whereIn('type', $roles)
            ->get();

        $this->info("\n=== Results ===");
        foreach ($modules as $module) {
            $this->line("Module: {$module->module_name} (Type: {$module->type}, Status: {$module->status})");
        }

        if (count($modules) === 0) {
            $this->warn("No modules found for this user!");
            
            $this->info("\n=== All module_settings for company ===");
            $allModules = DB::table('module_settings')
                ->where('company_id', $user->company_id)
                ->get();
            
            foreach ($allModules as $mod) {
                $this->line("- {$mod->module_name} (Type: {$mod->type}, Status: {$mod->status})");
            }
        }
    }
}
