<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$company = \App\Models\Company::first();
if ($company) {
    echo "=== Company Token Status ===\n";
    echo "Company ID: " . $company->id . "\n";
    echo "Access Token: " . ($company->outlook_access_token ? 'SET (' . strlen($company->outlook_access_token) . ' chars)' : 'NOT SET') . "\n";
    echo "Refresh Token: " . ($company->outlook_refresh_token ? 'SET (' . strlen($company->outlook_refresh_token) . ' chars)' : 'NOT SET') . "\n";
    echo "Expires At: " . ($company->outlook_token_expires_at ?? 'NULL') . "\n";
    echo "Is Expired: " . (($company->outlook_token_expires_at && $company->outlook_token_expires_at <= now()) ? 'YES' : 'NO') . "\n";
}

$settings = \DB::table('global_settings')->first();
if ($settings) {
    echo "\n=== Microsoft Settings ===\n";
    echo "Client ID: " . ($settings->outlook_client_id ? 'SET (' . strlen($settings->outlook_client_id) . ' chars)' : 'NOT SET') . "\n";
    echo "Client Secret: " . ($settings->outlook_client_secret ? 'SET (' . strlen($settings->outlook_client_secret) . ' chars)' : 'NOT SET') . "\n";
    echo "Tenant ID: " . ($settings->outlook_tenant_id ?? 'NOT SET') . "\n";
}
?>
