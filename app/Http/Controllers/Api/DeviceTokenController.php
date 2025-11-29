<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => 'required|string',
            'device_type' => 'nullable|string|in:web,mobile,ios,android',
        ]);

        $deviceType = $validated['device_type'] ?? 'web';

        DeviceToken::updateOrCreate(
            [
                'user_id' => auth()->id(),
                'fcm_token' => $validated['fcm_token'],
            ],
            [
                'device_type' => $deviceType,
                'is_active' => true,
            ]
        );

        return response()->json(['message' => 'Device token registered successfully'], 201);
    }

    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => 'required|string',
        ]);

        DeviceToken::where('user_id', auth()->id())
            ->where('fcm_token', $validated['fcm_token'])
            ->delete();

        return response()->json(['message' => 'Device token removed successfully']);
    }

    public function list()
    {
        $tokens = DeviceToken::where('user_id', auth()->id())
            ->where('is_active', true)
            ->get(['id', 'device_type', 'created_at', 'updated_at']);

        return response()->json($tokens);
    }
}
