<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestInlineFunction extends Command
{
    protected $signature = 'debug:test-inline';
    protected $description = 'Test inline function';

    public function handle()
    {
        // Define function inline
        if (!function_exists('test_user_modules')) {
            function test_user_modules($userId)
            {
                $u = \App\Models\User::with('roles')->find($userId);
                if (!$u) {
                    return [];
                }

                if (!$u->roles || $u->roles->isEmpty()) {
                    return [];
                }

                $userRoles = $u->roles->pluck('name')->toArray();
                if (empty($userRoles)) {
                    return [];
                }

                $companyId = $u->company_id;
                if (!$companyId) {
                    return [];
                }

                $modules = DB::table('module_settings')
                    ->where('company_id', $companyId)
                    ->where('status', 'active')
                    ->whereIn('type', $userRoles)
                    ->pluck('module_name')
                    ->toArray();

                return $modules;
            }
        }

        $userId = 2;
        $this->info("Testing inline function with userId: $userId");

        $result = test_user_modules($userId);
        $this->info("Result count: " . count($result));
        $this->info("Result: " . implode(', ', $result));

        if (in_array('tasks', $result)) {
            $this->info("✓ Has 'tasks' module");
        } else {
            $this->error("✗ Does NOT have 'tasks' module");
        }

        // Now test the actual user_modules function
        $this->info("\n=== Testing actual user_modules function ===");
        $result2 = user_modules($userId);
        $this->info("Result count: " . count($result2));
        $this->info("Result: " . implode(', ', $result2));
    }
}
