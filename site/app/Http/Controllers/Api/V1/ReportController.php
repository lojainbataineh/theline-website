<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The owner's sales summary in the dashboard app: the same numbers as the web admin's dashboard and reports.
 */
class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $today = new SalesReport(today()->toDateString(), today()->toDateString());
        $month = new SalesReport;

        return response()->json([
            'today' => $this->figures($today->summary()),
            'last_30_days' => $this->figures($month->summary()),
            'daily' => collect($month->daily())->map(fn (float $sales, string $day): array => ['date' => $day, 'sales' => $sales])->values(),
            'top_products' => collect($month->topProducts(5))->map(fn (array $row): array => [
                'name' => $row['name'],
                'qty' => $row['qty'],
                'sales' => $row['sales'],
            ])->values(),
        ]);
    }

    /**
     * @param  array{orders: int, sales: float, average: float, cancelled: int, offer_discounts: float, reward_discounts: float, rewards_used: int, points_discounts: float, points_redeemed: int, points_orders: int}  $summary
     * @return array{orders: int, sales: float, average: float, cancelled: int, offer_discounts: float, reward_discounts: float, rewards_used: int, points_discounts: float, points_redeemed: int, points_orders: int}
     */
    private function figures(array $summary): array
    {
        return [
            'orders' => $summary['orders'],
            'sales' => $summary['sales'],
            'average' => $summary['average'],
            'cancelled' => $summary['cancelled'],
            // Kept apart (FEATURE-REVIEW item 13); new fields, older app builds ignore them
            'offer_discounts' => $summary['offer_discounts'],
            'reward_discounts' => $summary['reward_discounts'],
            'rewards_used' => $summary['rewards_used'],
            'points_discounts' => $summary['points_discounts'],
            'points_redeemed' => $summary['points_redeemed'],
            'points_orders' => $summary['points_orders'],
        ];
    }
}
