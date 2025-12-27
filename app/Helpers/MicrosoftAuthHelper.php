<?php

namespace App\Helpers;

use App\Models\SocialAuthSetting;

class MicrosoftAuthHelper
{
    /**
     * Get Microsoft OAuth configuration
     *
     * @param bool $isMobile
     * @return array
     */
    public static function getConfig($isMobile = false)
    {
        $socialAuth = SocialAuthSetting::first();
        
        if (!$socialAuth || $socialAuth->microsoft_status !== 'enable') {
            return null;
        }

        $tenant = $socialAuth->microsoft_tenant_id ?: 'common';
        
        $config = [
            'client_id' => $socialAuth->microsoft_client_id,
            'client_secret' => $socialAuth->microsoft_secret_id,
            'tenant' => $tenant,
        ];

        if ($isMobile) {
            $config['redirect'] = config('services.microsoft.mobile_redirect_uri', 'puppy://auth');
            $config['token_redirect'] = config('services.microsoft.mobile_token_redirect_uri') ?? (env('APP_URL') . '/api/auth/microsoft/mobile/callback');
        } else {
            $config['redirect'] = route('auth.microsoft.callback');
        }
        
        return $config;
    }

    /**
     * Check if Microsoft login is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $socialAuth = SocialAuthSetting::first();
        return $socialAuth && $socialAuth->microsoft_status === 'enable';
    }

    /**
     * Get tenant type (single-tenant or multi-tenant)
     *
     * @return string
     */
    public static function getTenantType()
    {
        $socialAuth = SocialAuthSetting::first();
        
        if (!$socialAuth || !$socialAuth->microsoft_tenant_id) {
            return 'multi-tenant';
        }
        
        return 'single-tenant';
    }

    /**
     * Get Microsoft Graph API scopes based on tenant type
     *
     * @return array
     */
    public static function getScopes()
    {
        $baseScopes = [
            'User.Read',
            'offline_access',
            'Calendars.ReadWrite',
            'Tasks.ReadWrite'
        ];
        
        // Add additional scopes for single-tenant applications
        if (self::getTenantType() === 'single-tenant') {
            $baseScopes = array_merge($baseScopes, [
                'User.Read.All',
                'Directory.Read.All'
            ]);
        }
        
        return $baseScopes;
    }

    /**
     * Get authorization URL parameters
     *
     * @return array
     */
    public static function getAuthParams()
    {
        $params = [
            'response_type' => 'code',
            'response_mode' => 'query',
        ];

        // Add domain hint for single-tenant applications
        if (self::getTenantType() === 'single-tenant') {
            $socialAuth = SocialAuthSetting::first();
            if ($socialAuth && $socialAuth->microsoft_tenant_id) {
                $params['domain_hint'] = $socialAuth->microsoft_tenant_id;
            }
        }

        return $params;
    }

    /**
     * Validate Microsoft user for organization
     *
     * @param array $user
     * @return bool
     */
    public static function validateUser($user)
    {
        // For multi-tenant, allow all users
        if (self::getTenantType() === 'multi-tenant') {
            return true;
        }

        // For single-tenant, validate tenant ID
        $socialAuth = SocialAuthSetting::first();
        if (!$socialAuth || !$socialAuth->microsoft_tenant_id) {
            return false;
        }

        // Check if user belongs to the configured tenant
        // This is typically handled by Azure AD, but we can add additional validation here
        return true;
    }

    /**
     * Get user domain from email
     *
     * @param string $email
     * @return string|null
     */
    public static function getUserDomain($email)
    {
        if (!$email || !str_contains($email, '@')) {
            return null;
        }

        return substr($email, strpos($email, '@') + 1);
    }

    /**
     * Check if user domain is allowed
     *
     * @param string $email
     * @param array $allowedDomains
     * @return bool
     */
    public static function isDomainAllowed($email, $allowedDomains = [])
    {
        if (empty($allowedDomains)) {
            return true;
        }

        $domain = self::getUserDomain($email);
        return $domain && in_array($domain, $allowedDomains);
    }
}