<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class FirebaseNotificationService
{
    private Client $client;
    private string $projectId;
    private string $serverKey;

    public function __construct(string $projectId, string $serverKey)
    {
        $this->projectId = $projectId;
        $this->serverKey = $serverKey;
        $this->client = new Client();

        Log::info('FirebaseNotificationService initialized', [
            'projectId' => $projectId,
            'serverKeyLength' => strlen($serverKey),
            'serverKeyStart' => substr($serverKey, 0, 50),
        ]);
    }

    public function sendNotification(string $deviceToken, array $data): array
    {
        try {
            $accessToken = $this->getAccessToken();
            if (empty($accessToken)) {
                throw new Exception('Failed to obtain Firebase access token');
            }

            $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            $payload = [
                'message' => [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $data['title'] ?? 'Notification',
                        'body' => $data['body'] ?? '',
                    ],
                ],
            ];

            if (isset($data['data'])) {
                $payload['message']['data'] = $data['data'];
            }

            $response = $this->client->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            return [
                'success' => $response->getStatusCode() === 200,
                'error_code' => null,
                'error_message' => null,
            ];
        } catch (GuzzleException | Exception $e) {
            $statusCode = method_exists($e, 'getResponse') ? $e->getResponse()?->getStatusCode() : null;
            $errorBody = method_exists($e, 'getResponse') ? $e->getResponse()?->getBody()?->getContents() : null;

            Log::error('Firebase notification error: ' . $e->getMessage(), [
                'status_code' => $statusCode,
                'token' => $this->maskToken($deviceToken),
                'response' => $errorBody,
            ]);

            return [
                'success' => false,
                'error_code' => $statusCode,
                'error_message' => $this->extractErrorMessage($e->getMessage(), $errorBody),
            ];
        }
    }

    public function sendMulticast(array $deviceTokens, array $data): array
    {
        try {
            $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            $results = [];

            foreach ($deviceTokens as $token) {
                $payload = [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $data['title'] ?? 'Notification',
                            'body' => $data['body'] ?? '',
                        ],
                    ],
                ];

                if (isset($data['data'])) {
                    $payload['message']['data'] = $data['data'];
                }

                try {
                    $response = $this->client->post($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $this->getAccessToken(),
                            'Content-Type' => 'application/json',
                        ],
                        'json' => $payload,
                    ]);

                    $results[$token] = [
                        'success' => $response->getStatusCode() === 200,
                        'message_id' => json_decode($response->getBody(), true)['name'] ?? null,
                    ];
                } catch (GuzzleException | Exception $e) {
                    $results[$token] = [
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }

            return $results;
        } catch (Exception $e) {
            Log::error('Firebase multicast notification error: ' . $e->getMessage());
            return [];
        }
    }

    private function getAccessToken(): string
    {
        try {
            if (empty($this->serverKey)) {
                Log::error('Firebase server key is empty');
                throw new Exception('Firebase server key is not configured');
            }

            $serverKey = trim($this->serverKey);
            Log::debug('Firebase server key after trim', ['length' => strlen($serverKey)]);

            if (strlen($serverKey) < 10) {
                Log::error('Firebase server key too short', ['length' => strlen($serverKey)]);
                throw new Exception('Firebase server key appears to be invalid (too short)');
            }

            $credentials = json_decode($serverKey, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('JSON decode failed', ['error' => json_last_error_msg(), 'key_sample' => substr($serverKey, 0, 100)]);
                throw new Exception('JSON decode error: ' . json_last_error_msg());
            }

            if (!$credentials) {
                Log::error('Credentials is null after decode');
                throw new Exception('Credentials decoded to empty value');
            }

            if (!isset($credentials['private_key'])) {
                Log::error('Missing private_key in credentials', ['keys' => array_keys($credentials)]);
                throw new Exception('Missing private_key in Firebase credentials');
            }

            if (!isset($credentials['client_email'])) {
                Log::error('Missing client_email in credentials');
                throw new Exception('Missing client_email in Firebase credentials');
            }

            Log::info('Firebase credentials validated', ['client_email' => $credentials['client_email']]);

            $url = 'https://oauth2.googleapis.com/token';

            $response = $this->client->post($url, [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $this->createJWT($credentials),
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $accessToken = $data['access_token'] ?? '';

            if (empty($accessToken)) {
                Log::error('No access token in response', ['response' => $data]);
            } else {
                Log::info('Firebase access token obtained successfully');
            }

            return $accessToken;
        } catch (GuzzleException $e) {
            Log::error('Firebase OAuth request error: ' . $e->getMessage(), ['response' => $e->getResponse()?->getBody()->getContents()]);
            return '';
        } catch (Exception $e) {
            Log::error('Firebase access token error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return '';
        }
    }

    private function maskToken(string $token): string
    {
        $length = strlen($token);

        if ($length <= 10) {
            return str_repeat('*', $length);
        }

        return substr($token, 0, 6) . '...' . substr($token, -4);
    }

    private function extractErrorMessage(string $fallback, ?string $errorBody): string
    {
        if (!$errorBody) {
            return $fallback;
        }

        $decoded = json_decode($errorBody, true);

        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['error']['message'])) {
            return $decoded['error']['message'];
        }

        return $fallback;
    }

    private function createJWT(array $credentials): string
    {
        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $now = time();
        $payload = [
            'iss' => $credentials['client_email'] ?? '',
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));

        $signature = '';
        $privateKey = $credentials['private_key'] ?? '';

        if (!empty($privateKey)) {
            $toBeSigned = "{$headerEncoded}.{$payloadEncoded}";
            $signatureResult = openssl_sign($toBeSigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            if ($signatureResult === false) {
                throw new Exception('Failed to sign JWT');
            }
            $signature = $this->base64UrlEncode($signature);
        }

        return "{$headerEncoded}.{$payloadEncoded}.{$signature}";
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
