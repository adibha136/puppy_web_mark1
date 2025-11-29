<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;

// Test login with EMP0001
$email = 'EMP0001';

$user = User::where(function($query) use ($email) {
        $query->where('email', $email)
              ->orWhereHas('employeeDetail', function($q) use ($email) {
                  $q->where('employee_id', $email);
              });
    })
    ->where('status', 'active')
    ->where('login', 'enable')
    ->first();

if ($user) {
    echo "Login successful for: " . $user->name . " (" . $user->email . ")\n";

    $roles = $user->roles->pluck('name');
    $permissions = $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique();

    echo "Roles: " . $roles->implode(', ') . "\n";
    echo "Permissions count: " . $permissions->count() . "\n";
    echo "First 5 permissions: " . $permissions->take(5)->implode(', ') . "\n";
} else {
    echo "Login failed - user not found\n";
}