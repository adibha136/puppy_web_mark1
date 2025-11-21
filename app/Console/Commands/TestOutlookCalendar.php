<?php

namespace App\Console\Commands;

use App\Helpers\OutlookCalendarHelper;
use App\Models\OutlookCalendarModule;
use Illuminate\Console\Command;

class TestOutlookCalendar extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'outlook:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Outlook Calendar integration';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Testing Outlook Calendar Integration...');

        // Test configuration
        $config = OutlookCalendarHelper::getConfig();
        if ($config) {
            $this->info('✓ Outlook Calendar configuration found');
            $this->line('  Client ID: ' . substr($config['client_id'], 0, 10) . '...');
            $this->line('  Tenant ID: ' . ($config['tenant_id'] ?: 'common'));
        } else {
            $this->error('✗ Outlook Calendar configuration not found');
        }

        // Test if enabled
        if (OutlookCalendarHelper::isEnabled()) {
            $this->info('✓ Outlook Calendar is enabled');
        } else {
            $this->warn('⚠ Outlook Calendar is not enabled or not verified');
        }

        // Test module settings
        $modules = OutlookCalendarModule::all();
        $this->info('✓ Found ' . $modules->count() . ' Outlook Calendar module configurations');

        // Test authorization URL generation
        $authUrl = OutlookCalendarHelper::getAuthorizationUrl();
        if ($authUrl) {
            $this->info('✓ Authorization URL can be generated');
        } else {
            $this->error('✗ Cannot generate authorization URL');
        }

        $this->info('Outlook Calendar integration test completed!');
        
        return Command::SUCCESS;
    }
}