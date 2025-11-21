<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MicrosoftSocialAuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $socialAuth = \App\Models\SocialAuthSetting::first();
        
        if ($socialAuth) {
            // Update existing record with Microsoft fields if they don't exist
            if (!isset($socialAuth->microsoft_status)) {
                $socialAuth->microsoft_client_id = env('MICROSOFT_CLIENT_ID');
                $socialAuth->microsoft_secret_id = env('MICROSOFT_CLIENT_SECRET');
                $socialAuth->microsoft_tenant_id = env('MICROSOFT_TENANT_ID');
                $socialAuth->microsoft_status = 'disable';
                $socialAuth->save();
            }
        } else {
            // Create new record if none exists
            \App\Models\SocialAuthSetting::create([
                'google_client_id' => null,
                'google_secret_id' => null,
                'google_status' => 'disable',
                'facebook_client_id' => null,
                'facebook_secret_id' => null,
                'facebook_status' => 'disable',
                'twitter_client_id' => null,
                'twitter_secret_id' => null,
                'twitter_status' => 'disable',
                'linkedin_client_id' => null,
                'linkedin_secret_id' => null,
                'linkedin_status' => 'disable',
                'microsoft_client_id' => env('MICROSOFT_CLIENT_ID'),
                'microsoft_secret_id' => env('MICROSOFT_CLIENT_SECRET'),
                'microsoft_tenant_id' => env('MICROSOFT_TENANT_ID'),
                'microsoft_status' => 'disable',
            ]);
        }
    }
}
