<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TraceUserModules extends Command
{
    protected $signature = 'debug:trace-user-modules';
    protected $description = 'Trace user_modules function execution';

    public function handle()
    {
        $userId = 2;

        $this->info("=== Tracing user_modules($userId) ===\n");

        // Manually trace each step
        echo "Step 1: Get user\n";
        $u = User::with('roles')->find($userId);
        echo "  User found: " . ($u ? 'YES' : 'NO') . "\n";
        
        if (!$u) {
            echo "  ERROR: User not found\n";
            return;
        }

        echo "Step 2: Check roles\n";
        echo "  Roles count: " . $u->roles->count() . "\n";
        echo "  Roles isEmpty: " . ($u->roles->isEmpty() ? 'YES' : 'NO') . "\n";

        if (!$u->roles || $u->roles->isEmpty()) {
            echo "  ERROR: No roles\n";
            return;
        }

        echo "Step 3: Get role names\n";
        $userRoles = $u->roles->pluck('name')->toArray();
        echo "  User roles: " . implode(', ', $userRoles) . "\n";
        echo "  Empty: " . (empty($userRoles) ? 'YES' : 'NO') . "\n";

        if (empty($userRoles)) {
            echo "  ERROR: Roles array is empty\n";
            return;
        }

        echo "Step 4: Get company ID\n";
        $companyId = $u->company_id;
        echo "  Company ID: " . $companyId . "\n";
        echo "  Empty: " . (empty($companyId) ? 'YES' : 'NO') . "\n";

        if (!$companyId) {
            echo "  ERROR: No company ID\n";
            return;
        }

        echo "Step 5: Query modules\n";
        $query = DB::table('module_settings')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereIn('type', $userRoles);

        echo "  SQL: " . $query->toSql() . "\n";
        echo "  Bindings: " . json_encode($query->getBindings()) . "\n";

        $modules = $query->pluck('module_name')->toArray();
        echo "  Modules count: " . count($modules) . "\n";
        echo "  Modules: " . implode(', ', $modules) . "\n";

        // Now let's actually call the function
        echo "\nStep 6: Call user_modules() function\n";
        $result = user_modules($userId);
        echo "  Result count: " . count($result) . "\n";
        echo "  Result: " . implode(', ', $result) . "\n";

        if (empty($result) && !empty($modules)) {
            echo "\n*** MISMATCH: Manual query works but function returns empty ***\n";
        }
    }
}
