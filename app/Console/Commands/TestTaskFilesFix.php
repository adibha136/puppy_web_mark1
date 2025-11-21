<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestTaskFilesFix extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:task-files-fix';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the task_files extension column fix';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('Testing task_files extension column fix...');
            
            // Test 1: Check if extension column exists
            $this->line('Test 1: Checking if extension column exists...');
            $columns = DB::select("SHOW COLUMNS FROM task_files LIKE 'extension'");
            
            if (empty($columns)) {
                $this->error('❌ ERROR: extension column still doesn\'t exist!');
                return 1;
            }
            $this->info('✅ Extension column exists in database');
            
            // Test 2: Try to query the task_files table with extension column
            $this->line('Test 2: Testing query with extension column...');
            $result = DB::table('task_files')
                ->select('id', 'filename', 'size', 'extension', 'created_at')
                ->where('task_id', 31)
                ->orderBy('id', 'desc')
                ->first();
            
            if ($result) {
                $this->info('✅ Successfully queried task_files table with extension column');
                $this->line("   Sample record: ID={$result->id}, Filename={$result->filename}, Extension={$result->extension}");
            } else {
                $this->line('ℹ No records found for task_id 31 (this is okay)');
            }
            
            // Test 3: Check if the query from the error message works
            $this->line('Test 3: Testing the original error query...');
            $errorQuery = "SELECT `id`, `filename`, `size`, `extension`, `created_at` FROM `task_files` WHERE `task_files`.`task_id` IN (31) ORDER BY `id` DESC";
            $errorResult = DB::select($errorQuery);
            
            if (!empty($errorResult)) {
                $this->info('✅ Original error query now works successfully');
                $this->line("   Found " . count($errorResult) . " records");
            } else {
                $this->line('ℹ Original error query executed but returned no results (this is okay)');
            }
            
            $this->info("\n🎉 All tests passed! The SQL error should be resolved.");
            $this->info("The original error was:");
            $this->error("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'extension' in 'field list'");
            $this->info("This should no longer occur.");
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            return 1;
        }
    }
}
