<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DetailedDebugModules extends Command
{
    protected $signature = 'debug:detailed-modules';
    protected $description = 'Detailed debug of user_modules';

    public function handle()
    {
        $userId = 2;

        $this->info("=== Step 1: Find user ===");
        $u = User::with('roles')->find($userId);
        $this->line("User found: " . ($u ? 'YES' : 'NO'));
        
        if (!$u) {
            $this->error("User not found!");
            return;
        }

        $this->info("\n=== Step 2: Get roles ===");
        $this->line("Roles relation: " . json_encode($u->roles->pluck('name')->toArray()));

        $userRoles = $u->roles->pluck('name')->toArray();
        $this->line("User roles array: " . implode(', ', $userRoles));
        $this->line("Roles empty: " . (empty($userRoles) ? 'YES' : 'NO'));

        $this->info("\n=== Step 3: Get company ID ===");
        $companyId = $u->company_id;
        $this->line("Company ID: " . $companyId);
        $this->line("Company ID empty: " . (empty($companyId) ? 'YES' : 'NO'));

        if (empty($userRoles) || empty($companyId)) {
            $this->error("Missing roles or company ID!");
            return;
        }

        $this->info("\n=== Step 4: Query modules ===");
        $query = DB::table('module_settings')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereIn('type', $userRoles);

        $this->line("Query: " . $query->toSql());
        $this->line("Bindings: " . json_encode($query->getBindings()));

        $modules = $query->pluck('module_name')->toArray();

        $this->info("\n=== Results ===");
        $this->line("Modules count: " . count($modules));
        $this->line("Modules: " . implode(', ', $modules));

        // Now test the function
        $this->info("\n=== Testing user_modules() function ===");
        $funcResult = user_modules($userId);
        $this->line("Function result count: " . count($funcResult));
        $this->line("Function result: " . implode(', ', $funcResult));
    }
}
