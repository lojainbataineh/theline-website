<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OrderRating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Customers' ratings for the app (FEATURE-REVIEW item 4): newest first, low ones (1–2 stars) on request, with the
 * last 30 days' average. Owner only (route group and OrderRatingPolicy). Read only.
 */
class RatingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', OrderRating::class);
        $request->validate(['low' => ['nullable', 'boolean'], 'stars' => ['nullable', 'integer', 'between:1,5']]);

        $ratings = OrderRating::query()
            ->with('order')
            ->when($request->boolean('low'), fn ($q) => $q->where('stars', '<=', OrderRating::LOW))
            ->when($request->filled('stars'), fn ($q) => $q->where('stars', (int) $request->input('stars')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'last_30_days' => OrderRating::lastDays(30),
            'data' => $ratings->getCollection()->map(fn (OrderRating $r): array => [
                'id' => $r->id,
                'stars' => $r->stars,
                'low' => $r->isLow(),
                'reasons' => $r->reasonLabels(),
                'comment' => $r->comment,
                'created_at' => $r->created_at->toIso8601String(),
                'order' => $r->order ? [
                    'number' => $r->order->number,
                    'reference' => $r->order->reference,
                    'customer_name' => $r->order->customer_name,
                    'customer_phone' => $r->order->customer_phone,
                ] : null,
            ])->values(),
            'meta' => ['current_page' => $ratings->currentPage(), 'last_page' => $ratings->lastPage(), 'total' => $ratings->total()],
        ]);
    }
}
