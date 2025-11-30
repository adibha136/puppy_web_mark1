<?php

namespace App\Helpers;

use App\Models\SocialAuthSetting;

class AppleAuthHelper
{
    public static function isEnabled()
    {
        $socialAuth = SocialAuthSetting::first();
        return $socialAuth && $socialAuth->apple_status === 'enable';
    }

    public static function getConfig($isMobile = false)
    {
        if (!env('APPLE_CLIENT_ID') || !env('APPLE_TEAM_ID') || !env('APPLE_KEY_ID')) {
            return null;
        }

        $config = [
            'client_id' => env('APPLE_CLIENT_ID'),
            'team_id' => env('APPLE_TEAM_ID'),
            'key_id' => env('APPLE_KEY_ID'),
            'key_path' => env('APPLE_PRIVATE_KEY_PATH'),
        ];

        if ($isMobile) {
            $config['redirect'] = env('APPLE_MOBILE_REDIRECT_URI', 'puppy://auth');
            $config['token_redirect'] = env('APPLE_MOBILE_TOKEN_REDIRECT_URI') ?? (env('APP_URL') . '/api/auth/apple/mobile/callback');
        } else {
            $config['redirect'] = env('APPLE_REDIRECT', env('APP_URL') . '/auth/apple/callback');
        }

        return $config;
    }

    public static function getScopes()
    {
        return ['name', 'email'];
    }

    public static function generateClientSecret()
    {
        $header = [
            'kid' => env('APPLE_KEY_ID'),
            'alg' => 'ES256',
            'typ' => 'JWT',
        ];

        $claims = [
            'iss' => env('APPLE_TEAM_ID'),
            'sub' => env('APPLE_CLIENT_ID'),
            'aud' => 'https://appleid.apple.com',
            'exp' => time() + 3600,
            'iat' => time(),
        ];

        $header_encoded = base64_encode(json_encode($header));
        $claims_encoded = base64_encode(json_encode($claims));

        $signature_input = $header_encoded . '.' . $claims_encoded;

        $private_key = file_get_contents(env('APPLE_PRIVATE_KEY_PATH'));
        openssl_sign($signature_input, $signature, $private_key, 'sha256');

        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        return $signature_input . '.' . $signature_encoded;
    }
}
