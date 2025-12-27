<?php

namespace App\Console\Commands;

use App\Models\Module;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EnableTasksModuleDb extends Command
{
    protected $signature = 'tasks:enable-module';
    protected $description = 'Enable tasks module via ModuleSetting';

    public function handle()
    {
        $this->info("=== Enabling Tasks Module ===");

        $tasksSetting = DB::table('module_settings')
            ->where('module_name', 'tasks')
            ->where('type', 'admin')
            ->first();

        if (!$tasksSetting) {
            $this->error("Tasks module setting not found for admin role");
            $this->line("Available module settings:");
            $settings = DB::table('module_settings')->get();
            foreach ($settings as $s) {
                $this->line("  - {$s->module_name} (type: {$s->type}, status: {$s->status})");
            }
            return;
        }

        $this->line("Found: {$tasksSetting->module_name} for {$tasksSetting->type} (Current status: {$tasksSetting->status})");

        if ($tasksSetting->status === 'active') {
            $this->info("✓ Tasks module is already active for admins");
        } else {
            DB::table('module_settings')
                ->where('module_name', 'tasks')
                ->where('type', 'admin')
                ->update(['status' => 'active', 'updated_at' => now()]);
            $this->info("✓ Tasks module activated for admins");
        }

        cache()->flush();
        $this->info("✓ Cache cleared");

        $modules = user_modules();
        $this->line("\nAvailable Modules: " . count($modules));
        foreach ($modules as $mod) {
            $this->line("  - $mod");
        }
    }
}
?>
