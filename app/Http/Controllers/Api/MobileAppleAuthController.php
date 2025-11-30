<?php

namespace App\Http\Controllers\Api;

use App\Helpers\AppleAuthHelper;
use App\Http\Controllers\Controller;
use App\Models\AppleToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;
use GuzzleHttp\Client;
use JWT;

class MobileAppleAuthController extends Controller
{
    public function getAuthUrl(Request $request)
    {
        try {
            if (!AppleAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Apple login is not enabled',
                ], 403);
            }

            $config = AppleAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Apple login configuration is invalid',
                ], 500);
            }

            $state = Str::random(40);
            $nonce = Str::random(32);

            $params = [
                'client_id' => $config['client_id'],
                'team_id' => $config['team_id'],
                'key_id' => $config['key_id'],
                'response_type' => 'code id_token',
                'response_mode' => 'form_post',
                'redirect_uri' => $config['token_redirect'],
                'scope' => implode(' ', AppleAuthHelper::getScopes()),
                'state' => $state,
                'nonce' => $nonce,
            ];

            $authUrl = 'https://appleid.apple.com/auth/authorize?' . http_build_query($params);

            return response()->json([
                'success' => true,
                'data' => [
                    'auth_url' => $authUrl,
                    'state' => $state,
                    'nonce' => $nonce,
                    'redirect_uri' => $config['redirect'],
                    'scopes' => AppleAuthHelper::getScopes(),
                ],
            ]);

        } catch (Exception $e) {
            Log::error('Apple auth URL generation failed', [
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
            'id_token' => 'nullable|string',
            'user' => 'nullable|string',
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
            if (!AppleAuthHelper::isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Apple login is not enabled',
                ], 403);
            }

            $config = AppleAuthHelper::getConfig(true);
            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Apple login configuration is invalid',
                ], 500);
            }

            $clientSecret = AppleAuthHelper::generateClientSecret();

            $client = new Client();

            $tokenResponse = $client->post('https://appleid.apple.com/auth/token', [
                'form_params' => [
                    'client_id' => $config['client_id'],
                    'client_secret' => $clientSecret,
                    'code' => $request->code,
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => $config['token_redirect'],
                ],
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            $tokenData = json_decode($tokenResponse->getBody(), true);

            if (!isset($tokenData['access_token'])) {
                Log::error('Failed to obtain Apple access token', ['response' => $tokenData]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to obtain access token',
                ], 400);
            }

            $appleUserData = $this->parseAppleUser($request->user, $tokenData['id_token'] ?? null);

            Log::info('Apple user retrieved', [
                'apple_id' => $appleUserData['apple_id'] ?? 'unknown',
                'email' => $appleUserData['email'] ?? 'unknown',
                'name' => $appleUserData['name'] ?? 'unknown'
            ]);

            $user = $this->createOrUpdateUserFromApple($appleUserData);

            $roles = $user->roles->pluck('name')->implode(', ');
            Log::info("Apple OAuth Login - Name: {$user->name}, Email: {$user->email}, Roles: {$roles}");

            $this->storeAppleToken($user->id, $tokenData, $appleUserData);

            $token = $user->createToken('mobile_apple_auth')->plainTextToken;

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
            Log::error('Apple mobile callback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Authentication failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function parseAppleUser($userJson, $idToken)
    {
        $userData = [
            'apple_id' => null,
            'email' => null,
            'name' => null,
        ];

        if ($userJson) {
            $user = json_decode($userJson, true);
            if (isset($user['user'])) {
                $userData['apple_id'] = $user['user'];
            }
            if (isset($user['email'])) {
                $userData['email'] = $user['email'];
            }
            if (isset($user['name'])) {
                $nameParts = [];
                if (isset($user['name']['firstName'])) {
                    $nameParts[] = $user['name']['firstName'];
                }
                if (isset($user['name']['lastName'])) {
                    $nameParts[] = $user['name']['lastName'];
                }
                if (!empty($nameParts)) {
                    $userData['name'] = implode(' ', $nameParts);
                }
            }
        }

        if ($idToken) {
            try {
                $decoded = jwt_decode($idToken, null, ['HS256']);
                if (isset($decoded->sub)) {
                    $userData['apple_id'] = $decoded->sub;
                }
                if (isset($decoded->email)) {
                    $userData['email'] = $decoded->email;
                }
            } catch (Exception $e) {
                Log::warning('Failed to decode Apple ID token', ['error' => $e->getMessage()]);
            }
        }

        return $userData;
    }

    private function createOrUpdateUserFromApple($appleUserData)
    {
        $email = $appleUserData['email'] ?? null;

        if (!$email) {
            throw new Exception('Email is required for Apple login');
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update([
                'name' => $appleUserData['name'] ?? $user->name,
                'last_login' => now(),
            ]);
        } else {
            $user = User::create([
                'name' => $appleUserData['name'] ?? $email,
                'email' => $email,
                'password' => Hash::make(Str::random(16)),
                'last_login' => now(),
            ]);
        }

        return $user;
    }

    private function storeAppleToken($userId, $tokenData, $appleUserData)
    {
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = Carbon::now()->addSeconds($tokenData['expires_in']);
        }

        AppleToken::updateOrCreate(
            ['user_id' => $userId],
            [
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'expires_at' => $expiresAt,
                'apple_id' => $appleUserData['apple_id'] ?? null,
                'email' => $appleUserData['email'] ?? null,
            ]
        );
    }
}
