<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\OrderRating;
use App\Shop\LiveOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What is new in each section of the app's side menu, in one call: the numbers on the menu's badges. The keys are
 * the app's section names. Each account gets its own sections only: staff get the live orders and the waiter calls;
 * the owner gets the customers' messages and the ratings as well. A section with nothing new answers 0 and shows no
 * badge. The app asks with its present refresh and on each push, never on a faster loop of its own.
 */
class CountsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['data' => self::for($request->user()->isOwner())]);
    }

    /** @return array<string, int> */
    public static function for(bool $owner): array
    {
        ['pending' => $pending, 'calls' => $calls] = LiveOrders::now();

        $counts = [
            // New orders waiting for the team's answer
            'live' => $pending->count(),
            // Open waiter calls
            'calls' => $calls->count(),
        ];

        if ($owner) {
            // Unread messages from the contact page
            $counts['messages'] = ContactMessage::unreadCount();
            // Ratings waiting for the owner's decision (approve or hide)
            $counts['ratings'] = OrderRating::pendingCount();
        }

        return $counts;
    }
}
