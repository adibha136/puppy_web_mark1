<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckTasksModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = auth()->user();
        
        Log::info('CheckTasksModuleAccess: Middleware triggered', [
            'user' => $u ? $u->id : 'null',
            'route' => $request->route() ? $request->route()->getName() : 'unknown'
        ]);
        
        if (!$u) {
            Log::warning('CheckTasksModuleAccess: User not authenticated');
            abort(403, 'Unauthorized');
        }

        $userRoles = $u->roles()->pluck('name')->toArray();
        
        Log::info('CheckTasksModuleAccess middleware check', [
            'user_id' => $u->id,
            'company_id' => $u->company_id,
            'roles' => $userRoles,
            'route' => $request->route() ? $request->route()->getName() : 'unknown'
        ]);

        $hasTasksModule = DB::table('module_settings')
            ->where('company_id', $u->company_id)
            ->where('module_name', 'tasks')
            ->where('status', 'active')
            ->whereIn('type', $userRoles)
            ->exists();

        if (!$hasTasksModule) {
            Log::warning('CheckTasksModuleAccess: Access denied - no tasks module', [
                'user_id' => $u->id,
                'company_id' => $u->company_id,
                'roles' => $userRoles
            ]);
            abort(403, 'Permission Denied - Tasks module not enabled for your role');
        }

        Log::info('CheckTasksModuleAccess: Access granted');
        return $next($request);
    }
}
