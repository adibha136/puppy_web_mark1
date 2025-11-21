<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Helpers\OutlookCalendarHelper;
use App\Models\Company;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OutlookAuthController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Redirect to Outlook OAuth
     */
    public function redirectToOutlook()
    {
        try {
            $authUrl = OutlookCalendarHelper::getAuthorizationUrl();
            
            if (!$authUrl) {
                return Reply::error('Outlook Calendar configuration is invalid.');
            }

            return redirect($authUrl);
            
        } catch (Exception $e) {
            Log::error('Outlook OAuth redirect error: ' . $e->getMessage());
            return Reply::error('Failed to redirect to Outlook authentication.');
        }
    }

    /**
     * Handle Outlook OAuth callback
     */
    public function handleCallback(Request $request)
    {
        try {
            if ($request->has('error')) {
                Log::error('Outlook OAuth error: ' . $request->get('error_description', $request->get('error')));
                return redirect()->route('outlook-calendar-settings.index')
                    ->with('error', 'Outlook authentication failed: ' . $request->get('error_description', $request->get('error')));
            }

            if (!$request->has('code')) {
                return redirect()->route('outlook-calendar-settings.index')
                    ->with('error', 'No authorization code received from Outlook.');
            }

            $config = OutlookCalendarHelper::getConfig();
            if (!$config) {
                return redirect()->route('outlook-calendar-settings.index')
                    ->with('error', 'Outlook Calendar configuration is invalid.');
            }

            // Exchange authorization code for access token
            $tokenResponse = Http::asForm()->post("https://login.microsoftonline.com/{$config['tenant_id']}/oauth2/v2.0/token", [
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'code' => $request->get('code'),
                'redirect_uri' => $config['redirect_uri'],
                'grant_type' => 'authorization_code',
                'scope' => 'https://graph.microsoft.com/Calendars.ReadWrite https://graph.microsoft.com/User.Read',
            ]);

            if (!$tokenResponse->successful()) {
                Log::error('Outlook token exchange failed: ' . $tokenResponse->body());
                return redirect()->route('outlook-calendar-settings.index')
                    ->with('error', 'Failed to exchange authorization code for access token.');
            }

            $tokenData = $tokenResponse->json();

            // Save tokens to company
            $company = company();
            $company->outlook_access_token = $tokenData['access_token'];
            $company->outlook_refresh_token = $tokenData['refresh_token'] ?? null;
            $company->outlook_token_expires_at = Carbon::now()->addSeconds($tokenData['expires_in']);
            $company->outlook_calendar_verification_status = 'verified';
            $company->save();

            return redirect()->route('outlook-calendar-settings.index')
                ->with('success', 'Outlook Calendar has been successfully connected!');

        } catch (Exception $e) {
            Log::error('Outlook OAuth callback error: ' . $e->getMessage());
            return redirect()->route('outlook-calendar-settings.index')
                ->with('error', 'Failed to complete Outlook authentication.');
        }
    }

    /**
     * Disconnect Outlook Calendar
     */
    public function destroy()
    {
        try {
            $company = company();
            $company->outlook_access_token = null;
            $company->outlook_refresh_token = null;
            $company->outlook_token_expires_at = null;
            $company->outlook_calendar_verification_status = 'non_verified';
            $company->outlook_calendar_id = null;
            $company->save();

            return Reply::success('Outlook Calendar has been disconnected successfully.');

        } catch (Exception $e) {
            Log::error('Outlook disconnect error: ' . $e->getMessage());
            return Reply::error('Failed to disconnect Outlook Calendar.');
        }
    }
}