<?php

namespace App\Helpers;

use App\Models\Company;
use App\Models\GlobalSetting;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class OutlookCalendarHelper
{
    /**
     * Check if Outlook Calendar is enabled
     */
    public static function isEnabled(): bool
    {
        $globalSetting = global_setting();
        $company = company();
        
        return $globalSetting->outlook_calendar_status === 'active' && 
               $company && 
               $company->outlook_calendar_verification_status === 'verified';
    }

    /**
     * Get Outlook Calendar configuration
     */
    public static function getConfig(): ?array
    {
        $globalSetting = global_setting();
        
        if (!$globalSetting->outlook_client_id || !$globalSetting->outlook_client_secret) {
            return null;
        }

        return [
            'client_id' => $globalSetting->outlook_client_id,
            'client_secret' => $globalSetting->outlook_client_secret,
            'tenant_id' => $globalSetting->outlook_tenant_id ?: 'common',
            'redirect_uri' => route('outlook.callback'),
        ];
    }

    /**
     * Get HTTP client for Microsoft Graph API
     */
    private static function getHttpClient($company = null): ?Client
    {
        try {
            $company = $company ?: company();
            if (!$company || !$company->outlook_access_token) {
                return null;
            }

            return new Client([
                'base_uri' => 'https://graph.microsoft.com/v1.0/',
                'headers' => [
                    'Authorization' => 'Bearer ' . $company->outlook_access_token,
                    'Content-Type' => 'application/json',
                ]
            ]);
            
        } catch (Exception $e) {
            Log::error('Failed to create HTTP client: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Refresh access token if needed
     */
    public static function refreshTokenIfNeeded(): bool
    {
        try {
            $company = company();
            if (!$company || !$company->outlook_refresh_token) {
                return false;
            }

            // Check if token is expired or will expire in next 5 minutes
            if ($company->outlook_token_expires_at && 
                Carbon::parse($company->outlook_token_expires_at)->subMinutes(5)->isFuture()) {
                return true; // Token is still valid
            }

            $config = self::getConfig();
            if (!$config) {
                Log::error('Outlook Calendar configuration is missing');
                return false;
            }

            Log::info('Refreshing Outlook access token');

            $refreshResponse = \Illuminate\Support\Facades\Http::asForm()->post(
                "https://login.microsoftonline.com/{$config['tenant_id']}/oauth2/v2.0/token",
                [
                    'client_id' => $config['client_id'],
                    'client_secret' => $config['client_secret'],
                    'refresh_token' => $company->outlook_refresh_token,
                    'grant_type' => 'refresh_token',
                    'scope' => 'https://graph.microsoft.com/Calendars.ReadWrite https://graph.microsoft.com/User.Read',
                ]
            );

            if (!$refreshResponse->successful()) {
                Log::error('Outlook token refresh failed', [
                    'status' => $refreshResponse->status(),
                    'body' => $refreshResponse->body()
                ]);
                return false;
            }

            $tokenData = $refreshResponse->json();

            // Update tokens in database
            $company->outlook_access_token = $tokenData['access_token'];
            if (isset($tokenData['refresh_token'])) {
                $company->outlook_refresh_token = $tokenData['refresh_token'];
            }
            $company->outlook_token_expires_at = Carbon::now()->addSeconds($tokenData['expires_in']);
            $company->save();

            Log::info('Outlook access token refreshed successfully');
            return true;
            
        } catch (Exception $e) {
            Log::error('Failed to refresh Outlook token: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create event in Outlook Calendar
     */
    public static function createEvent(array $eventData, $company = null): ?string
    {
        try {
            if (!self::refreshTokenIfNeeded()) {
                Log::warning('Could not refresh Outlook token before creating event');
            }

            $client = self::getHttpClient($company);
            if (!$client) {
                return null;
            }

            $event = [
                'subject' => $eventData['subject'],
                'body' => [
                    'contentType' => 'text',
                    'content' => $eventData['body'] ?? ''
                ],
                'start' => [
                    'dateTime' => $eventData['start_time'],
                    'timeZone' => $eventData['timezone'] ?? 'UTC'
                ],
                'end' => [
                    'dateTime' => $eventData['end_time'],
                    'timeZone' => $eventData['timezone'] ?? 'UTC'
                ]
            ];

            $response = $client->post('me/calendar/events', [
                'json' => $event
            ]);

            $result = json_decode($response->getBody()->getContents(), true);
            
            return $result['id'] ?? null;
            
        } catch (RequestException $e) {
            Log::error('Failed to create Outlook event: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update event in Outlook Calendar
     */
    public static function updateEvent(string $eventId, array $eventData, $company = null): bool
    {
        try {
            $client = self::getHttpClient($company);
            if (!$client) {
                return false;
            }

            $event = [
                'subject' => $eventData['subject'],
                'body' => [
                    'contentType' => 'text',
                    'content' => $eventData['body'] ?? ''
                ],
                'start' => [
                    'dateTime' => $eventData['start_time'],
                    'timeZone' => $eventData['timezone'] ?? 'UTC'
                ],
                'end' => [
                    'dateTime' => $eventData['end_time'],
                    'timeZone' => $eventData['timezone'] ?? 'UTC'
                ]
            ];

            $client->patch("me/calendar/events/{$eventId}", [
                'json' => $event
            ]);
            
            return true;
            
        } catch (RequestException $e) {
            Log::error('Failed to update Outlook event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete event from Outlook Calendar
     */
    public static function deleteEvent(string $eventId, $company = null): bool
    {
        try {
            $client = self::getHttpClient($company);
            if (!$client) {
                return false;
            }

            $client->delete("me/calendar/events/{$eventId}");
            
            return true;
            
        } catch (RequestException $e) {
            Log::error('Failed to delete Outlook event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get events from Outlook Calendar
     */
    public static function getEvents(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        try {
            $company = company();
            if (!$company) {
                Log::error('No company found for Outlook events');
                return [];
            }

            if (!self::refreshTokenIfNeeded()) {
                Log::warning('Token refresh failed or no refresh token available for Outlook events');
            }

            $client = self::getHttpClient();
            if (!$client) {
                return [];
            }

            $queryParams = [];
            if ($startDate && $endDate) {
                $queryParams['$filter'] = "start/dateTime ge '{$startDate->toISOString()}' and end/dateTime le '{$endDate->toISOString()}'";
            }

            $url = 'me/calendar/events';
            if (!empty($queryParams)) {
                $url .= '?' . http_build_query($queryParams);
            }

            $response = $client->get($url);
            $data = json_decode($response->getBody()->getContents(), true);
            
            $eventList = [];
            if (isset($data['value'])) {
                foreach ($data['value'] as $event) {
                    $eventList[] = [
                        'id' => $event['id'] ?? '',
                        'subject' => $event['subject'] ?? '',
                        'body' => $event['body']['content'] ?? '',
                        'start' => $event['start']['dateTime'] ?? null,
                        'end' => $event['end']['dateTime'] ?? null,
                        'timezone' => $event['start']['timeZone'] ?? 'UTC',
                    ];
                }
            }
            
            return $eventList;
            
        } catch (RequestException $e) {
            Log::error('Failed to get Outlook events: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get OAuth authorization URL
     */
    public static function getAuthorizationUrl(): ?string
    {
        $config = self::getConfig();
        if (!$config) {
            return null;
        }

        $scopes = [
            'https://graph.microsoft.com/Calendars.ReadWrite',
            'https://graph.microsoft.com/User.Read'
        ];

        $params = [
            'client_id' => $config['client_id'],
            'response_type' => 'code',
            'redirect_uri' => $config['redirect_uri'],
            'scope' => implode(' ', $scopes),
            'response_mode' => 'query',
            'state' => csrf_token(),
        ];

        $baseUrl = "https://login.microsoftonline.com/{$config['tenant_id']}/oauth2/v2.0/authorize";
        
        return $baseUrl . '?' . http_build_query($params);
    }
}