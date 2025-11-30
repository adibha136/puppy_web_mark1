<?php

namespace App\Helpers;

use App\Models\SocialAuthSetting;

class GoogleAuthHelper
{
    public static function isEnabled()
    {
        $socialAuth = SocialAuthSetting::first();
        return $socialAuth && $socialAuth->google_status === 'enable';
    }

    public static function getConfig($isMobile = false)
    {
        if (!env('GOOGLE_CLIENT_ID') || !env('GOOGLE_CLIENT_SECRET')) {
            return null;
        }

        $config = [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        ];

        if ($isMobile) {
            $config['redirect'] = env('GOOGLE_MOBILE_REDIRECT_URI', 'puppy://auth');
            $config['token_redirect'] = env('GOOGLE_MOBILE_TOKEN_REDIRECT_URI') ?? (env('APP_URL') . '/api/auth/google/mobile/callback');
        } else {
            $config['redirect'] = env('GOOGLE_REDIRECT', env('APP_URL') . '/auth/google/callback');
        }

        return $config;
    }

    public static function getScopes()
    {
        return [
            'https://www.googleapis.com/auth/userinfo.email',
            'https://www.googleapis.com/auth/userinfo.profile',
        ];
    }
}
