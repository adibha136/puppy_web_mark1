<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckTaskFilesTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:task-files';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the structure of task_files table';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('Checking task_files table structure...');
            
            if (!Schema::hasTable('task_files')) {
                $this->error('task_files table does not exist!');
                return 1;
            }
            
            $columns = Schema::getColumnListing('task_files');
            $this->info("Columns in task_files table:");
            foreach ($columns as $column) {
                $this->line("- {$column}");
            }
            
            if (in_array('extension', $columns)) {
                $this->info("'extension' column exists.");
            } else {
                $this->error("'extension' column is MISSING!");
                $this->info('This is likely causing the SQL error in your application.');
            }
            
            return 0;
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            return 1;
        }
    }
}
