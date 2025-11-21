<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckTableStructure extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:table {table}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the structure of a database table';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tableName = $this->argument('table');
        
        if (!Schema::hasTable($tableName)) {
            $this->error("Table {$tableName} does not exist!");
            return 1;
        }

        $columns = Schema::getColumnListing($tableName);
        
        $this->info("Table: {$tableName}");
        $this->info("Columns: " . implode(', ', $columns));
        
        if (in_array('updated_by', $columns)) {
            $this->info('✓ updated_by column exists');
        } else {
            $this->error('✗ updated_by column missing');
        }
        
        return 0;
    }
}
