<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckModuleSettings extends Command
{
    protected $signature = 'debug:module-settings';
    protected $description = 'Check module_settings table structure and content';

    public function handle()
    {
        $this->info('=== Module Settings Table Structure ===');
        $columns = DB::select("DESCRIBE module_settings");
        foreach ($columns as $col) {
            $this->line($col->Field . " (" . $col->Type . ")");
        }

        $this->info("\n=== Sample Records ===");
        $records = DB::table('module_settings')->limit(10)->get();
        foreach ($records as $record) {
            $this->line(json_encode($record));
        }

        // Check for tasks module
        $this->info("\n=== Checking for 'tasks' module ===");
        $taskModules = DB::table('module_settings')
            ->where('module_name', 'tasks')
            ->get();
        
        foreach ($taskModules as $mod) {
            $this->line(json_encode($mod));
        }
    }
}
