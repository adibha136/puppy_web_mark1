<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckDatabaseTokens extends Command
{
    protected $signature = 'microsoft:check-db-tokens';
    protected $description = 'Check Microsoft tokens directly from database';

    public function handle()
    {
        $company = DB::table('companies')->select(['id', 'outlook_access_token', 'outlook_refresh_token', 'outlook_token_expires_at'])->first();
        
        if (!$company) {
            $this->error('No company found');
            return;
        }

        $this->info('=== Direct Database Check ===');
        $this->line('Company ID: ' . $company->id);
        $this->line('Access Token: ' . ($company->outlook_access_token ? 'SET (' . strlen($company->outlook_access_token) . ' chars)' : 'NULL'));
        $this->line('Refresh Token: ' . ($company->outlook_refresh_token ? 'SET (' . strlen($company->outlook_refresh_token) . ' chars)' : 'NULL'));
        $this->line('Expires At: ' . ($company->outlook_token_expires_at ?? 'NULL'));
    }
}
?>
