<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;

class ClearMicrosoftTokens extends Command
{
    protected $signature = 'microsoft:clear-tokens';
    protected $description = 'Clear expired Microsoft tokens';

    public function handle()
    {
        $company = Company::first();
        if (!$company) {
            $this->error('No company found');
            return;
        }

        $company->update([
            'outlook_access_token' => null,
            'outlook_refresh_token' => null,
            'outlook_token_expires_at' => null
        ]);

        $this->info('Tokens cleared for company ' . $company->id);
    }
}
?>
