<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShopState;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shop\ShopStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The shop status (open, busy, paused) for the app, for the owner and staff alike.
 */
class ShopStatusController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => ShopStatus::current()->toArray(), 'server_time' => now()->toIso8601String()]);
    }

    /**
     * Busy needs extra_minutes (10, 20, 30 or 45) and may have duration_minutes (30, 60 or 120); without it, busy
     * lasts until someone changes the status.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ShopState::class)],
            'extra_minutes' => ['exclude_unless:status,busy', 'required', 'integer', Rule::in(ShopStatus::EXTRA_MINUTES)],
            'duration_minutes' => ['exclude_unless:status,busy', 'nullable', 'integer', Rule::in(ShopStatus::DURATIONS)],
        ]);
        $user = $request->user();

        ShopStatus::change(
            ShopState::from($data['status']),
            $user instanceof User ? $user : null,
            'app',
            isset($data['extra_minutes']) ? (int) $data['extra_minutes'] : null,
            isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
        );

        return $this->show();
    }
}
