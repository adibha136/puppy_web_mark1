<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\EmployeeDetails;

// Search for users with EMP0001 in various fields
echo "Searching for EMP0001...\n";

$user = User::where('login', 'EMP0001')->first();
if ($user) {
    echo "Found by login: " . $user->name . " (" . $user->email . ")\n";
} else {
    $user = User::where('email', 'EMP0001')->first();
    if ($user) {
        echo "Found by email: " . $user->name . " (" . $user->email . ")\n";
    } else {
        // Check employee details
        $employee = EmployeeDetails::where('employee_id', 'EMP0001')->first();
        if ($employee) {
            echo "Found employee with ID EMP0001: " . $employee->user->name . " (" . $employee->user->email . ")\n";
            $user = $employee->user;
        } else {
            echo "User EMP0001 not found by login, email, or employee_id\n";
            echo "Checking some users in the database:\n";
            $users = User::take(10)->get();
            foreach ($users as $u) {
                echo "- Login: " . $u->login . ", Email: " . $u->email . ", Name: " . $u->name . ", Status: " . $u->status . "\n";
            }
            exit;
        }
    }
}

echo "User found: " . $user->name . " (" . $user->email . ")\n";
echo "Status: " . $user->status . "\n";
echo "Login: " . $user->login . "\n";

echo "\nRoles:\n";
$roles = $user->roles;
if ($roles->isEmpty()) {
    echo "No roles found\n";
} else {
    foreach ($roles as $role) {
        echo "- " . $role->name . " (" . $role->display_name . ")\n";
    }
}

echo "\nPermissions via roles->pluck('permissions')->flatten()->pluck('permission.name'):\n";
$permissions = $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique();
if ($permissions->isEmpty()) {
    echo "No permissions found\n";
} else {
    foreach ($permissions as $permission) {
        echo "- " . $permission . "\n";
    }
}

echo "\nPermissions via roles->pluck('rolePermissions')->flatten()->pluck('name'):\n";
$permissions2 = $user->roles->pluck('rolePermissions')->flatten()->pluck('name')->unique();
if ($permissions2->isEmpty()) {
    echo "No permissions found\n";
} else {
    foreach ($permissions2 as $permission) {
        echo "- " . $permission . "\n";
    }
}