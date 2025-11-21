<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API Security Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains security-related configurations for your API endpoints.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Token Expiration
    |--------------------------------------------------------------------------
    |
    | Set the token expiration time in minutes. Set to null for no expiration.
    |
    */
    'token_expiration' => env('API_TOKEN_EXPIRATION', 1440), // 24 hours

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting for different types of API endpoints.
    |
    */
    'rate_limits' => [
        'auth' => [
            'attempts' => env('AUTH_RATE_LIMIT_ATTEMPTS', 5),
            'decay_minutes' => env('AUTH_RATE_LIMIT_DECAY', 1),
        ],
        'api' => [
            'attempts' => env('API_RATE_LIMIT_ATTEMPTS', 60),
            'decay_minutes' => env('API_RATE_LIMIT_DECAY', 1),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | CORS Configuration
    |--------------------------------------------------------------------------
    |
    | Configure CORS settings for API endpoints.
    |
    */
    'cors' => [
        'allowed_origins' => explode(',', env('API_CORS_ORIGINS', 'http://localhost:3000,http://localhost:8080')),
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['*'],
        'exposed_headers' => ['X-RateLimit-Limit', 'X-RateLimit-Remaining', 'X-RateLimit-Reset'],
        'max_age' => 86400,
        'supports_credentials' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    |
    | Configure security headers to be added to API responses.
    |
    */
    'security_headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https:;",
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Configure two-factor authentication settings.
    |
    */
    'two_factor' => [
        'enabled' => env('TWO_FACTOR_ENABLED', true),
        'lifetime' => env('TWO_FACTOR_LIFETIME', 10), // minutes
        'window' => env('TWO_FACTOR_WINDOW', 1), // login attempts window
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Requirements
    |--------------------------------------------------------------------------
    |
    | Configure password complexity requirements.
    |
    */
    'password' => [
        'min_length' => env('PASSWORD_MIN_LENGTH', 8),
        'require_uppercase' => env('PASSWORD_REQUIRE_UPPERCASE', true),
        'require_lowercase' => env('PASSWORD_REQUIRE_LOWERCASE', true),
        'require_numbers' => env('PASSWORD_REQUIRE_NUMBERS', true),
        'require_special_chars' => env('PASSWORD_REQUIRE_SPECIAL_CHARS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Security
    |--------------------------------------------------------------------------
    |
    | Configure session security settings.
    |
    */
    'session' => [
        'http_only' => true,
        'secure' => env('SESSION_SECURE', false),
        'same_site' => 'lax',
        'lifetime' => env('SESSION_LIFETIME', 120), // minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Whitelisting
    |--------------------------------------------------------------------------
    |
    | Configure IP whitelisting for API endpoints.
    |
    */
    'ip_whitelist' => explode(',', env('API_IP_WHITELIST', '')),

    /*
    |--------------------------------------------------------------------------
    | API Key Authentication
    |--------------------------------------------------------------------------
    |
    | Configure API key authentication if needed.
    |
    */
    'api_key' => [
        'enabled' => env('API_KEY_ENABLED', false),
        'header_name' => env('API_KEY_HEADER', 'X-API-Key'),
        'model' => env('API_KEY_MODEL', App\Models\ApiKey::class),
    ],

    /*
    |--------------------------------------------------------------------------
    | Request Logging
    |--------------------------------------------------------------------------
    |
    | Configure request logging for security monitoring.
    |
    */
    'logging' => [
        'enabled' => env('API_LOGGING_ENABLED', true),
        'log_failed_auth' => env('LOG_FAILED_AUTH', true),
        'log_successful_auth' => env('LOG_SUCCESSFUL_AUTH', false),
        'log_level' => env('API_LOG_LEVEL', 'info'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Suspicious Activity Detection
    |--------------------------------------------------------------------------
    |
    | Configure settings for detecting suspicious activity.
    |
    */
    'suspicious_activity' => [
        'enabled' => env('SUSPICIOUS_ACTIVITY_ENABLED', true),
        'max_failed_attempts' => env('MAX_FAILED_ATTEMPTS', 5),
        'lockout_duration' => env('LOCKOUT_DURATION', 15), // minutes
        'track_ip_changes' => env('TRACK_IP_CHANGES', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Encryption
    |--------------------------------------------------------------------------
    |
    | Configure settings for data encryption.
    |
    */
    'encryption' => [
        'encrypt_sensitive_data' => env('ENCRYPT_SENSITIVE_DATA', true),
        'encryption_algorithm' => env('ENCRYPTION_ALGORITHM', 'AES-256-CBC'),
        'key_rotation_days' => env('KEY_ROTATION_DAYS', 90),
    ],
];
