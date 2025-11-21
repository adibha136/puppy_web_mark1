<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\OutlookCalendarModule;
use Illuminate\Database\Seeder;

class OutlookCalendarModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $companies = Company::all();

        foreach ($companies as $company) {
            OutlookCalendarModule::firstOrCreate(
                ['company_id' => $company->id],
                [
                    'lead_status' => 0,
                    'leave_status' => 0,
                    'invoice_status' => 0,
                    'contract_status' => 0,
                    'task_status' => 0,
                    'event_status' => 0,
                    'holiday_status' => 0,
                ]
            );
        }
    }
}