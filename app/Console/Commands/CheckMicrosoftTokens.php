<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckMicrosoftTokens extends Command
{
    protected $signature = 'microsoft:check-tokens';
    protected $description = 'Check Microsoft token status';

    public function handle()
    {
        $company = Company::first();
        if (!$company) {
            $this->error('No company found');
            return;
        }

        $this->info('=== Company Token Status ===');
        $this->line('Company ID: ' . $company->id);
        $this->line('Access Token: ' . ($company->outlook_access_token ? 'SET (' . strlen($company->outlook_access_token) . ' chars)' : 'NOT SET'));
        $this->line('Refresh Token: ' . ($company->outlook_refresh_token ? 'SET (' . strlen($company->outlook_refresh_token) . ' chars)' : 'NOT SET'));
        $this->line('Expires At: ' . ($company->outlook_token_expires_at ?? 'NULL'));
        $this->line('Is Expired: ' . (($company->outlook_token_expires_at && $company->outlook_token_expires_at <= now()) ? 'YES' : 'NO'));

        $settings = DB::table('global_settings')->first();
        if ($settings) {
            $this->info('=== Microsoft Settings ===');
            $this->line('Client ID: ' . ($settings->outlook_client_id ? 'SET (' . strlen($settings->outlook_client_id) . ' chars)' : 'NOT SET'));
            $this->line('Client Secret: ' . ($settings->outlook_client_secret ? 'SET (' . strlen($settings->outlook_client_secret) . ' chars)' : 'NOT SET'));
            $this->line('Tenant ID: ' . ($settings->outlook_tenant_id ?? 'NOT SET'));
        }
    }
}
?>
