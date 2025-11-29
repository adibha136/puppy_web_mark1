<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Http\Requests\PushSetting\UpdateRequest;
use App\Models\DeviceToken;
use App\Models\EmailNotificationSetting;
use App\Models\PushNotificationSetting;
use App\Models\User;
use App\Notifications\TestPush;

class PushNotificationController extends AccountBaseController
{

    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.pushNotifications';
        $this->activeSettingMenu = 'notification_settings';
        $this->middleware(function ($request, $next) {
            abort_403(!(user()->permission('manage_notification_setting') == 'all'));
            return $next($request);
        });
    }

    //phpcs:ignore
    public function update(UpdateRequest $request, $id)
    {
        $this->savePushNotificationSettings($request);

        $setting = PushNotificationSetting::first();
        $setting->onesignal_app_id = $request->onesignal_app_id;
        $setting->onesignal_rest_api_key = $request->onesignal_rest_api_key;
        $setting->status = ($request->has('status') ? $request->status : 'inactive');
        $setting->beams_push_status = ($request->has('beams_push_status') ? $request->beams_push_status : 'inactive');
        $setting->instance_id = $request->instance_id;
        $setting->beam_secret = $request->beam_secret;
        $setting->firebase_push_status = ($request->has('firebase_push_status') ? $request->firebase_push_status : 'inactive');
        $setting->firebase_project_id = $request->firebase_project_id;
        $setting->firebase_server_key = $request->firebase_server_key;
        $setting->firebase_credentials = $request->firebase_credentials;
        $setting->save();

        session()->forget('email_notification_setting');
        cache()->forget('push_setting');

        return Reply::success(__('messages.updateSuccess'));
    }

    public function sendTestNotification()
    {
        try {
            $user = User::findOrFail($this->user->id);
            $testToken = request()->get('test_fcm_token');

            $setting = PushNotificationSetting::first();
            if ($setting->firebase_push_status == 'active') {
                $result = $this->sendFirebaseTestNotification($user, $setting, $testToken);
                $message = $this->buildFirebaseTestMessage($result);
            } elseif ($setting->beams_push_status == 'active') {
                $user->notify(new TestPush());
                $message = 'Test notification sent successfully.';
            } else {
                $user->notify(new TestPush());
                $message = 'Test notification sent successfully.';
            }

            return Reply::success($message);
        } catch (\Exception $e) {
            return Reply::error($e->getMessage());
        }
    }

    private function sendFirebaseTestNotification(User $user, PushNotificationSetting $setting, $testToken = null): array
    {
        try {
            if (empty($setting->firebase_project_id)) {
                throw new \Exception('Firebase Project ID not configured');
            }

            if (empty($setting->firebase_server_key)) {
                throw new \Exception('Firebase Service Account JSON not configured');
            }

            if (!empty($testToken)) {
                $deviceTokens = [$testToken];
                \Log::info('Using test FCM token for notification');
            } else {
                $deviceTokens = DeviceToken::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->pluck('fcm_token')
                    ->toArray();

                if (empty($deviceTokens)) {
                    \Log::warning('No active device tokens found for user', ['user_id' => $user->id]);
                    throw new \Exception('No registered devices found. Please register a device to receive notifications or provide a test FCM token.');
                }
            }

            \Log::info('Firebase credentials check passed', [
                'project_id' => $setting->firebase_project_id,
                'device_count' => count($deviceTokens),
            ]);

            $firebaseService = new \App\Services\FirebaseNotificationService(
                $setting->firebase_project_id,
                $setting->firebase_server_key
            );

            $notificationData = [
                'title' => 'Test Notification',
                'body' => 'This is a test notification from your application',
            ];

            $successCount = 0;
            $failedTokens = [];
            foreach ($deviceTokens as $token) {
                $result = $firebaseService->sendNotification($token, $notificationData);

                if ($result['success']) {
                    $successCount++;
                    continue;
                }

                $failedEntry = [
                    'token' => $this->maskToken($token),
                    'error' => $result['error_message'],
                    'deactivated' => false,
                ];

                if ($result['error_code'] === 404) {
                    $this->deactivateInvalidToken($user->id, $token);
                    $failedEntry['deactivated'] = true;
                }

                $failedTokens[] = $failedEntry;
            }

            if ($successCount === 0) {
                \Log::warning('Firebase test notifications failed for all devices', [
                    'total' => count($deviceTokens),
                    'failedTokens' => $failedTokens,
                ]);
                throw new \Exception($this->formatFailureMessage($failedTokens));
            }

            if (!empty($failedTokens)) {
                \Log::warning('Firebase test notifications partially failed', [
                    'successful' => $successCount,
                    'total' => count($deviceTokens),
                    'failedTokens' => $failedTokens,
                ]);
            } else {
                \Log::info('Firebase test notifications sent successfully', [
                    'successful' => $successCount,
                    'total' => count($deviceTokens),
                ]);
            }

            return [
                'success_count' => $successCount,
                'failed' => $failedTokens,
                'total' => count($deviceTokens),
            ];
        } catch (\Exception $e) {
            \Log::error('Firebase test notification error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
    }

    private function buildFirebaseTestMessage(array $result): string
    {
        if (empty($result['failed'])) {
            return 'Test notification sent successfully.';
        }

        $failedSummary = [];

        foreach ($result['failed'] as $failed) {
            $suffix = $failed['deactivated'] ? 'disabled' : 'needs attention';
            $failedSummary[] = $failed['token'] . ' (' . $failed['error'] . ', ' . $suffix . ')';
        }

        return 'Sent ' . $result['success_count'] . ' notification(s). ' . count($result['failed']) . ' token(s) failed: ' . implode(', ', $failedSummary);
    }

    private function deactivateInvalidToken(int $userId, string $token): void
    {
        DeviceToken::where('user_id', $userId)
            ->where('fcm_token', $token)
            ->update(['is_active' => false]);
    }

    private function formatFailureMessage(array $failedTokens): string
    {
        if (empty($failedTokens)) {
            return 'Failed to send notifications. Invalid FCM token or Firebase configuration issue.';
        }

        $parts = [];

        foreach ($failedTokens as $failed) {
            $parts[] = $failed['token'] . ' (' . $failed['error'] . ')';
        }

        return 'Failed to send notifications: ' . implode(', ', $parts);
    }

    private function maskToken(string $token): string
    {
        $length = strlen($token);

        if ($length <= 10) {
            return str_repeat('*', $length);
        }

        return substr($token, 0, 6) . '...' . substr($token, -4);
    }

    public function savePushNotificationSettings($request)
    {
        EmailNotificationSetting::where('send_push', 'yes')->update(['send_push' => 'no']);

        if($request->send_push) {
            EmailNotificationSetting::whereIn('id', $request->send_push)->update(['send_push' => 'yes']);
        }
    }

}
