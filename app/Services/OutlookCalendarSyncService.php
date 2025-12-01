<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Calendar;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class OutlookCalendarSyncService
{
    private const OUTLOOK_CALENDAR_TYPE = 'outlook';
    private const GOOGLE_CALENDAR_TYPE = 'google';
    private const TOKEN_REFRESH_BUFFER = 300; // Refresh token 5 minutes before expiry

    public function validateOutlookAccess($user)
    {
        try {
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not authenticated',
                    'code' => 'AUTH_FAILED'
                ];
            }

            $company = $user->company;
            if (!$company) {
                return [
                    'success' => false,
                    'error' => 'User not associated with a company',
                    'code' => 'NO_COMPANY'
                ];
            }

            $globalSettings = DB::table('global_settings')->first();
            if (!$globalSettings || $globalSettings->outlook_calendar_status !== 'active') {
                return [
                    'success' => false,
                    'error' => 'Outlook calendar not enabled globally',
                    'code' => 'OUTLOOK_DISABLED'
                ];
            }

            if ($company->outlook_calendar_verification_status !== 'verified') {
                return [
                    'success' => false,
                    'error' => 'Company not verified with Outlook',
                    'code' => 'COMPANY_NOT_VERIFIED'
                ];
            }

            if (!$user->outlook_calendar_status) {
                return [
                    'success' => false,
                    'error' => 'User has Outlook calendar disabled',
                    'code' => 'USER_DISABLED'
                ];
            }

            if (!$company->outlook_token_expires_at) {
                return [
                    'success' => false,
                    'error' => 'No Outlook token expiration time found',
                    'code' => 'NO_TOKEN_EXPIRY'
                ];
            }

            $tokenExpiresAt = $company->outlook_token_expires_at;
            $refreshBuffer = now()->addSeconds(self::TOKEN_REFRESH_BUFFER);

            if ($tokenExpiresAt <= $refreshBuffer) {
                $refreshed = $this->refreshOutlookToken($company);
                if (!$refreshed) {
                    return [
                        'success' => false,
                        'error' => 'Outlook token expired and refresh failed. Please reconnect.',
                        'code' => 'TOKEN_EXPIRED'
                    ];
                }
                $company = $company->fresh();
            }

            if (!$company->outlook_access_token) {
                return [
                    'success' => false,
                    'error' => 'No Outlook access token found',
                    'code' => 'NO_TOKEN'
                ];
            }

            return [
                'success' => true,
                'company_id' => $company->id,
                'user_id' => $user->id
            ];
        } catch (\Exception $e) {
            Log::error('Outlook access validation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Validation error: ' . $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ];
        }
    }

    private function refreshOutlookToken($company)
    {
        try {
            if (!$company->outlook_refresh_token) {
                Log::warning('No refresh token available for company', ['company_id' => $company->id]);
                return false;
            }

            $settings = DB::table('global_settings')->first();
            if (!$settings || !$settings->outlook_client_id || !$settings->outlook_client_secret) {
                Log::warning('Outlook credentials not configured', ['company_id' => $company->id]);
                return false;
            }

            $tenant = $settings->outlook_tenant_id ?? 'common';
            $tokenUrl = "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token";

            $response = Http::post($tokenUrl, [
                'client_id' => $settings->outlook_client_id,
                'client_secret' => $settings->outlook_client_secret,
                'refresh_token' => $company->outlook_refresh_token,
                'grant_type' => 'refresh_token',
                'scope' => 'Calendars.ReadWrite offline_access'
            ]);

            if (!$response->successful()) {
                Log::error('Outlook token refresh failed', [
                    'company_id' => $company->id,
                    'response' => $response->json()
                ]);
                return false;
            }

            $data = $response->json();
            $expiresIn = $data['expires_in'] ?? 3600;

            $company->update([
                'outlook_access_token' => $data['access_token'],
                'outlook_refresh_token' => $data['refresh_token'] ?? $company->outlook_refresh_token,
                'outlook_token_expires_at' => now()->addSeconds($expiresIn)
            ]);

            Log::info('Outlook token refreshed successfully', [
                'company_id' => $company->id,
                'expires_at' => $company->outlook_token_expires_at
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Outlook token refresh exception: ' . $e->getMessage(), [
                'company_id' => $company->id
            ]);
            return false;
        }
    }

    public function checkModuleSync($company, $moduleType = 'event')
    {
        try {
            if (!$company) {
                return false;
            }

            $settings = $company->outlookCalendarModules;
            if (!$settings) {
                return false;
            }

            return match($moduleType) {
                'event' => (bool) $settings->event_status,
                'task' => (bool) $settings->task_status,
                'lead' => (bool) $settings->lead_status,
                'invoice' => (bool) $settings->invoice_status,
                'contract' => (bool) $settings->contract_status,
                'leave' => (bool) $settings->leave_status,
                'holiday' => (bool) $settings->holiday_status,
                default => false
            };
        } catch (\Exception $e) {
            Log::error('Module sync check failed: ' . $e->getMessage());
            return false;
        }
    }

    public function syncEventToOutlook(CalendarEvent $event)
    {
        try {
            $user = $event->user;
            $validation = $this->validateOutlookAccess($user);

            if (!$validation['success']) {
                $this->logSyncFailure($event, $validation['error']);
                return $validation;
            }

            $company = $user->company;
            if (!$this->checkModuleSync($company, 'event')) {
                return [
                    'success' => false,
                    'error' => 'Event sync not enabled for this company',
                    'code' => 'MODULE_DISABLED'
                ];
            }

            $eventData = $this->formatEventForOutlook($event, $company);
            $result = $this->createOutlookEvent($eventData, $company);

            if ($result['success']) {
                $event->update([
                    'outlook_event_id' => $result['outlook_id'],
                    'is_synced_to_outlook' => true,
                    'sync_status' => 'synced',
                    'last_synced_at' => now(),
                    'sync_error_message' => null
                ]);

                Log::info('Event synced to Outlook', [
                    'event_id' => $event->id,
                    'outlook_id' => $result['outlook_id'],
                    'user_id' => $user->id
                ]);

                return ['success' => true, 'outlook_id' => $result['outlook_id']];
            } else {
                $this->logSyncFailure($event, $result['error']);
                return $result;
            }
        } catch (\Exception $e) {
            $errorMsg = 'Outlook sync error: ' . $e->getMessage();
            Log::error($errorMsg);
            $this->logSyncFailure($event, $e->getMessage());
            return [
                'success' => false,
                'error' => $errorMsg,
                'code' => 'SYNC_ERROR'
            ];
        }
    }

    public function updateEventInOutlook(CalendarEvent $event)
    {
        try {
            if (!$event->outlook_event_id) {
                return ['success' => false, 'error' => 'No Outlook event ID to update'];
            }

            $user = $event->user;
            $validation = $this->validateOutlookAccess($user);

            if (!$validation['success']) {
                $this->logSyncFailure($event, $validation['error']);
                return $validation;
            }

            $company = $user->company;
            $eventData = $this->formatEventForOutlook($event, $company);
            $result = $this->updateOutlookEvent($event->outlook_event_id, $eventData, $company);

            if ($result['success']) {
                $event->update([
                    'is_synced_to_outlook' => true,
                    'sync_status' => 'synced',
                    'last_synced_at' => now(),
                    'sync_error_message' => null
                ]);

                Log::info('Event updated in Outlook', ['event_id' => $event->id]);
                return $result;
            } else {
                $this->logSyncFailure($event, $result['error']);
                return $result;
            }
        } catch (\Exception $e) {
            $errorMsg = 'Update Outlook sync error: ' . $e->getMessage();
            Log::error($errorMsg);
            $this->logSyncFailure($event, $e->getMessage());
            return ['success' => false, 'error' => $errorMsg];
        }
    }

    public function deleteEventFromOutlook(CalendarEvent $event)
    {
        try {
            if (!$event->outlook_event_id) {
                return ['success' => true, 'message' => 'No Outlook event to delete'];
            }

            $user = $event->user;
            $validation = $this->validateOutlookAccess($user);

            if (!$validation['success']) {
                return $validation;
            }

            $company = $user->company;
            $result = $this->deleteOutlookEvent($event->outlook_event_id, $company);

            if ($result['success']) {
                Log::info('Event deleted from Outlook', ['event_id' => $event->id]);
            } else {
                Log::warning('Failed to delete from Outlook', ['error' => $result['error']]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('Delete Outlook sync error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function formatEventForOutlook(CalendarEvent $event, $company)
    {
        return [
            'title' => $event->title,
            'description' => $event->description,
            'start' => [
                'dateTime' => $event->start_date->toIso8601String(),
                'timeZone' => $company->timezone ?? 'UTC'
            ],
            'end' => [
                'dateTime' => $event->end_date->toIso8601String(),
                'timeZone' => $company->timezone ?? 'UTC'
            ],
            'location' => $event->location,
            'isReminderOn' => $event->reminder_before > 0,
            'reminderMinutesBeforeStart' => $event->reminder_before,
            'categories' => [$event->event_type],
            'isOnlineMeeting' => false,
            'attendees' => $this->formatAttendees($event)
        ];
    }

    private function formatAttendees(CalendarEvent $event)
    {
        return $event->attendees->map(function ($attendee) {
            return [
                'emailAddress' => [
                    'address' => $attendee->email,
                    'name' => $attendee->name
                ],
                'type' => 'required',
                'status' => ['response' => 'notResponded']
            ];
        })->toArray();
    }

    private function createOutlookEvent($eventData, $company)
    {
        try {
            $accessToken = $company->outlook_access_token;
            $calendarId = $company->outlook_calendar_id ?? 'calendar';

            $response = Http::withToken($accessToken)
                ->post("https://graph.microsoft.com/v1.0/me/calendars/{$calendarId}/events", $eventData);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'outlook_id' => $response->json('id')
                ];
            } elseif ($response->status() === 401) {
                Log::warning('Outlook token expired during event creation, attempting refresh', [
                    'company_id' => $company->id
                ]);

                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    $accessToken = $company->outlook_access_token;

                    $retryResponse = Http::withToken($accessToken)
                        ->post("https://graph.microsoft.com/v1.0/me/calendars/{$calendarId}/events", $eventData);

                    if ($retryResponse->successful()) {
                        return [
                            'success' => true,
                            'outlook_id' => $retryResponse->json('id')
                        ];
                    }

                    $errorMsg = $retryResponse->json('error.message', 'Unknown error after token refresh');
                    Log::error('Outlook API error after token refresh', ['error' => $retryResponse->json()]);
                    return [
                        'success' => false,
                        'error' => $errorMsg,
                        'code' => 'API_ERROR'
                    ];
                } else {
                    return [
                        'success' => false,
                        'error' => 'Outlook token expired and refresh failed',
                        'code' => 'TOKEN_REFRESH_FAILED'
                    ];
                }
            } else {
                $errorMsg = $response->json('error.message', 'Unknown error');
                Log::error('Outlook API error', ['error' => $response->json()]);
                return [
                    'success' => false,
                    'error' => $errorMsg,
                    'code' => 'API_ERROR'
                ];
            }
        } catch (\Exception $e) {
            Log::error('Outlook event creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to create event: ' . $e->getMessage(),
                'code' => 'REQUEST_FAILED'
            ];
        }
    }

    private function updateOutlookEvent($outlookEventId, $eventData, $company)
    {
        try {
            $accessToken = $company->outlook_access_token;

            $response = Http::withToken($accessToken)
                ->patch("https://graph.microsoft.com/v1.0/me/events/{$outlookEventId}", $eventData);

            if ($response->successful()) {
                return ['success' => true];
            } elseif ($response->status() === 401) {
                Log::warning('Outlook token expired during event update, attempting refresh', [
                    'company_id' => $company->id
                ]);

                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    $accessToken = $company->outlook_access_token;

                    $retryResponse = Http::withToken($accessToken)
                        ->patch("https://graph.microsoft.com/v1.0/me/events/{$outlookEventId}", $eventData);

                    if ($retryResponse->successful()) {
                        return ['success' => true];
                    }

                    Log::error('Outlook API error after token refresh during update', ['error' => $retryResponse->json()]);
                    return [
                        'success' => false,
                        'error' => $retryResponse->json('error.message', 'Unknown error after token refresh')
                    ];
                } else {
                    return [
                        'success' => false,
                        'error' => 'Outlook token expired and refresh failed'
                    ];
                }
            } else {
                Log::error('Outlook update error', ['error' => $response->json()]);
                return [
                    'success' => false,
                    'error' => $response->json('error.message', 'Unknown error')
                ];
            }
        } catch (\Exception $e) {
            Log::error('Outlook event update failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to update event: ' . $e->getMessage()
            ];
        }
    }

    private function deleteOutlookEvent($outlookEventId, $company)
    {
        try {
            $accessToken = $company->outlook_access_token;

            $response = Http::withToken($accessToken)
                ->delete("https://graph.microsoft.com/v1.0/me/events/{$outlookEventId}");

            if ($response->status() === 204 || $response->successful()) {
                return ['success' => true];
            } elseif ($response->status() === 401) {
                Log::warning('Outlook token expired during event deletion, attempting refresh', [
                    'company_id' => $company->id
                ]);

                if ($this->refreshOutlookToken($company)) {
                    $company = $company->fresh();
                    $accessToken = $company->outlook_access_token;

                    $retryResponse = Http::withToken($accessToken)
                        ->delete("https://graph.microsoft.com/v1.0/me/events/{$outlookEventId}");

                    if ($retryResponse->status() === 204 || $retryResponse->successful()) {
                        return ['success' => true];
                    }

                    Log::error('Outlook API error after token refresh during delete', ['error' => $retryResponse->json()]);
                    return [
                        'success' => false,
                        'error' => $retryResponse->json('error.message', 'Unknown error after token refresh')
                    ];
                } else {
                    return [
                        'success' => false,
                        'error' => 'Outlook token expired and refresh failed'
                    ];
                }
            } else {
                Log::error('Outlook delete error', ['error' => $response->json()]);
                return [
                    'success' => false,
                    'error' => $response->json('error.message', 'Unknown error')
                ];
            }
        } catch (\Exception $e) {
            Log::error('Outlook event deletion failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to delete event: ' . $e->getMessage()
            ];
        }
    }

    private function logSyncFailure(CalendarEvent $event, $errorMessage)
    {
        try {
            $event->update([
                'sync_status' => 'failed',
                'sync_error_message' => substr($errorMessage, 0, 255),
                'is_synced_to_outlook' => false
            ]);

            Log::warning('Event sync failed', [
                'event_id' => $event->id,
                'error' => $errorMessage
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log sync failure: ' . $e->getMessage());
        }
    }

    public function getOutlookEventStatus($event)
    {
        return [
            'is_synced' => $event->is_synced_to_outlook,
            'status' => $event->sync_status,
            'outlook_id' => $event->outlook_event_id,
            'last_synced_at' => $event->last_synced_at,
            'error_message' => $event->sync_error_message
        ];
    }
}
