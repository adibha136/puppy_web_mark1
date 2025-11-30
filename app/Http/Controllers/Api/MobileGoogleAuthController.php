<?php

namespace App\Http\Controllers\Api;

use App\Helpers\GoogleAuthHelper;
use App\Http\Controllers\Controller;
use App\Models\GoogleToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;
use GuzzleHttp\Client;

class MobileGoogleAuthController extends Controller
{
    public function getAuthUrl(Request $request)
    {
        try {
            if (!GoogleAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Google login is not enabled',
                ], 403);
            }

            $config = GoogleAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Google login configuration is invalid',
                ], 500);
            }

            $codeVerifier = $this->generateCodeVerifier();
            $codeChallenge = $this->generateCodeChallenge($codeVerifier);
            $state = Str::random(40);

            $params = [
                'client_id' => $config['client_id'],
                'response_type' => 'code',
                'redirect_uri' => $config['token_redirect'],
                'scope' => implode(' ', GoogleAuthHelper::getScopes()),
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
                'access_type' => 'offline',
                'prompt' => 'consent',
            ];

            $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

            return response()->json([
                'success' => true,
                'data' => [
                    'auth_url' => $authUrl,
                    'code_verifier' => $codeVerifier,
                    'state' => $state,
                    'redirect_uri' => $config['redirect'],
                    'scopes' => GoogleAuthHelper::getScopes(),
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Google auth URL generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate authorization URL: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function handleCallback(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'code' => 'required|string',
            'code_verifier' => 'required|string',
            'redirect_uri' => 'nullable|string',
            'state' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            if (!GoogleAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Google login is not enabled',
                ], 403);
            }

            $config = GoogleAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Google login configuration is invalid',
                ], 500);
            }

            $codeVerifier = $request->code_verifier;
            if (!$codeVerifier) {
                Log::error('Code verifier not provided in Google callback');
                return response()->json([
                    'success' => false,
                    'message' => 'Code verifier is required. Please restart authentication.',
                ], 400);
            }

            $redirectUri = $request->redirect_uri ?? ($config['token_redirect'] ?? $config['redirect']);

            $client = new Client();

            $tokenResponse = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'client_id' => $config['client_id'],
                    'client_secret' => $config['client_secret'],
                    'code' => $request->code,
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => $redirectUri,
                    'code_verifier' => $codeVerifier,
                ],
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            $tokenData = json_decode($tokenResponse->getBody(), true);

            if (!isset($tokenData['access_token'])) {
                Log::error('Failed to obtain Google access token', ['response' => $tokenData]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to obtain access token',
                ], 400);
            }

            $userResponse = $client->get('https://www.googleapis.com/oauth2/v2/userinfo', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $tokenData['access_token'],
                    'Accept' => 'application/json',
                ],
            ]);

            $googleUserData = json_decode($userResponse->getBody(), true);

            Log::info('Google user retrieved', [
                'id' => $googleUserData['id'],
                'email' => $googleUserData['email'],
                'name' => $googleUserData['name']
            ]);

            $user = $this->createOrUpdateUserFromGoogle($googleUserData);

            $roles = $user->roles->pluck('name')->implode(', ');
            Log::info("Google OAuth Login - Name: {$user->name}, Email: {$user->email}, Roles: {$roles}");

            $this->storeGoogleToken($user->id, $tokenData);

            $token = $user->createToken('mobile_google_auth')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                    'expires_in' => config('sanctum.expiration') * 60,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'image' => $user->image,
                        'roles' => $user->roles->pluck('name'),
                        'permissions' => $user->roles->pluck('permissions')->flatten()->pluck('permission.name')->unique(),
                        'company_id' => $user->company_id,
                        'last_login' => $user->last_login,
                        'two_factor_enabled' => $user->two_factor_enabled,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Google mobile callback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Authentication failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function createOrUpdateUserFromGoogle($googleUserData)
    {
        $user = User::where('email', $googleUserData['email'])->first();

        if ($user) {
            $user->update([
                'name' => $googleUserData['name'] ?? $user->name,
                'last_login' => now(),
            ]);
        } else {
            $user = User::create([
                'name' => $googleUserData['name'] ?? $googleUserData['email'],
                'email' => $googleUserData['email'],
                'password' => Hash::make(Str::random(16)),
                'last_login' => now(),
            ]);
        }

        return $user;
    }

    private function storeGoogleToken($userId, $tokenData)
    {
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = Carbon::now()->addSeconds($tokenData['expires_in']);
        }

        GoogleToken::updateOrCreate(
            ['user_id' => $userId],
            [
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'expires_at' => $expiresAt,
            ]
        );
    }

    private function generateCodeVerifier($length = 128)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
        $verifier = '';
        for ($i = 0; $i < $length; $i++) {
            $verifier .= $characters[mt_rand(0, strlen($characters) - 1)];
        }
        return $verifier;
    }

    private function generateCodeChallenge($verifier)
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }
}
