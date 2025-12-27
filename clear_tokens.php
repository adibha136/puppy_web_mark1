<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$company = \App\Models\Company::first();
if ($company) {
    $company->update([
        'outlook_access_token' => null,
        'outlook_refresh_token' => null,
        'outlook_token_expires_at' => null
    ]);
    echo "Tokens cleared for company " . $company->id . "\n";
}
?>
