<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RatingStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderRating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Customers' ratings for the app (FEATURE-REVIEW item 4): the ones waiting for a decision first then the others (newest first in each), by status (all, pending, approved, hidden) with
 * each status's count, low ones (1–2 stars) on request, and the last 30 days' average. The owner approves or hides a
 * rating; only approved ones show on the site. Owner only (route group and OrderRatingPolicy).
 */
class RatingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', OrderRating::class);
        $request->validate([
            'low' => ['nullable', 'boolean'],
            'stars' => ['nullable', 'integer', 'between:1,5'],
            'status' => ['nullable', Rule::enum(RatingStatus::class)],
        ]);

        $ratings = OrderRating::query()
            ->with('order')
            ->when($request->boolean('low'), fn ($q) => $q->where('stars', '<=', OrderRating::LOW))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('stars'), fn ($q) => $q->where('stars', (int) $request->input('stars')))
            ->inboxOrder()
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'last_30_days' => OrderRating::lastDays(30),
            'counts' => OrderRating::statusCounts(),
            'data' => $ratings->getCollection()->map(fn (OrderRating $r): array => $this->row($r))->values(),
            'meta' => ['current_page' => $ratings->currentPage(), 'last_page' => $ratings->lastPage(), 'total' => $ratings->total()],
        ]);
    }

    /**
     * Approve (show on the site), hide, or send back to waiting.
     */
    public function status(Request $request, OrderRating $rating): JsonResponse
    {
        Gate::authorize('moderate', $rating);
        $data = $request->validate(['status' => ['required', Rule::enum(RatingStatus::class)]]);

        $rating->moveTo(RatingStatus::from($data['status']), $request->user());

        return response()->json(['data' => $this->row($rating->fresh('order')), 'counts' => OrderRating::statusCounts()]);
    }

    /** @return array<string, mixed> */
    private function row(OrderRating $r): array
    {
        return [
            'id' => $r->id,
            'stars' => $r->stars,
            'low' => $r->isLow(),
            'reasons' => $r->reasonLabels(),
            'comment' => $r->comment,
            'status' => $r->status->value,
            'status_label' => $r->status->getLabel(),
            'public_name' => $r->publicName(),
            'created_at' => $r->created_at->toIso8601String(),
            'order' => $r->order ? [
                'number' => $r->order->number,
                'reference' => $r->order->reference,
                'customer_name' => $r->order->customer_name,
                'customer_phone' => $r->order->customer_phone,
            ] : null,
        ];
    }
}
