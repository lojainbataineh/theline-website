<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The app saves its Firebase Cloud Messaging token here after sign-in (and whenever Firebase renews it), and
 * removes it on sign-out. Pushes are sent in Step 5.
 */
class DeviceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:20'],
        ]);

        $device = DeviceToken::updateOrCreate(
            ['token_hash' => DeviceToken::hashOf($data['token'])],
            [
                'user_id' => $request->user()->id,
                'token' => $data['token'],
                'platform' => $data['platform'],
                'device_name' => $data['device_name'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'last_seen_at' => now(),
            ],
        );

        return response()->json(['id' => $device->id, 'platform' => $device->platform], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);

        DeviceToken::where('token_hash', DeviceToken::hashOf($data['token']))->where('user_id', $request->user()->id)->delete();

        return response()->noContent();
    }
}
