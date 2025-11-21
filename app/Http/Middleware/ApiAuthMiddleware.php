<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Log;

class ApiAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check for Authorization header
        $token = $request->bearerToken();
        Log::info('Received Token: ' . $token);
        
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token not provided.',
            ], 401);
        }

        // Find the token
        $accessToken = PersonalAccessToken::findToken($token);
        Log::info('Access Token Found: ' . ($accessToken ? $accessToken->id : 'null'));
        
        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ], 401);
        }

        // Check if token is expired
        if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Token expired.',
            ], 401);
        }

        // Authenticate the user
        $user = $accessToken->tokenable;
        
        if (!$user || $user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'User is inactive or not found.',
            ], 401);
        }

        // Set the authenticated user
        Auth::setUser($user);

        return $next($request);
    }
}
