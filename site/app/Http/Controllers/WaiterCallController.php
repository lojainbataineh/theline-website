<?php

namespace App\Http\Controllers;

use App\Models\WaiterCall;
use App\Shop\OpeningHours;
use App\Shop\Push\StaffPush;
use App\Shop\TableSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Call the waiter" from a table session, as on Baianati Platform: an optional note, then a 5-minute wait before the
 * same table session can call again. The call shows on the live orders screen.
 */
class WaiterCallController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $session = $this->tableSession();

        return response()->json([
            'policy_allows_waiter' => (bool) $session && OpeningHours::isOpen(),
            'cooldown_remaining_seconds' => $session ? $this->cooldown($request, $session) : 0,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $session = $this->tableSession();

        abort_unless($session, 403);

        // Outside the working hours nobody is there to come (protocol Step 10, item 10); the team's pause does not stop
        // calls from guests already seated.
        if (! OpeningHours::isOpen()) {
            return response()->json(['message' => __('hours.waiter_refused')], 423);
        }

        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $wait = $this->cooldown($request, $session);

        if ($wait > 0) {
            return response()->json(['message' => __('shop.waiter_wait', ['t' => gmdate('i:s', $wait)]), 'cooldown_remaining_seconds' => $wait], 429);
        }

        $call = WaiterCall::create([
            'sales_unit_id' => $session->unit->id,
            'session_id' => $request->session()->getId(),
            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
        ]);
        $request->session()->put($this->sessionKey($session), now()->getTimestamp());
        StaffPush::waiterCall($call);

        return response()->json(['message' => __('shop.waiter_sent'), 'cooldown_remaining_seconds' => WaiterCall::COOLDOWN_SECONDS], 201);
    }

    private function tableSession(): ?TableSession
    {
        $session = TableSession::current();

        return $session?->showsWaiterButton() ? $session : null;
    }

    /**
     * Seconds left before this table session may call again.
     */
    private function cooldown(Request $request, TableSession $session): int
    {
        $last = (int) $request->session()->get($this->sessionKey($session), 0);

        return $last ? max(0, WaiterCall::COOLDOWN_SECONDS - (now()->getTimestamp() - $last)) : 0;
    }

    private function sessionKey(TableSession $session): string
    {
        return 'waiter_called_at.'.$session->unit->id;
    }
}
