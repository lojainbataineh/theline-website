<?php

namespace Tests\Feature\Shop;

use App\Shop\DeliveryPricing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The shop has no delivery bands today (source/admin-audit.md), so delivery is off. The rules are tested with
 * sample bands, the way the shop would add them; a boundary distance belongs to the lower band.
 */
class DeliveryPricingTest extends TestCase
{
    /**
     * @return array<string, array{float, float|null}>
     */
    public static function distances(): array
    {
        return [
            'at the shop' => [0, 1.0],
            'first boundary' => [2, 1.0],
            'just past it' => [2.01, 1.5],
            '4 km' => [4, 1.5],
            '5 km' => [5, 1.5],
            '8 km' => [8, 2.5],
            'the last km' => [10, 2.5],
            'past the limit' => [10.01, null],
            'a negative distance' => [-1, null],
        ];
    }

    #[DataProvider('distances')]
    public function test_the_fee_follows_the_distance_bands(float $km, ?float $fee): void
    {
        $this->useSampleBands();
        $pricing = app(DeliveryPricing::class);

        $this->assertSame($fee, $pricing->feeFor($km));
        $this->assertSame($fee !== null, $pricing->isDeliverable($km));
    }

    public function test_the_limits_come_from_the_bands(): void
    {
        $this->useSampleBands();
        $pricing = app(DeliveryPricing::class);

        $this->assertSame(10.0, $pricing->maxDistance());
        $this->assertSame(1.0, $pricing->lowestFee());
        $this->assertCount(3, $pricing->bands());
    }

    public function test_without_bands_every_distance_is_blocked(): void
    {
        $pricing = app(DeliveryPricing::class);

        $this->assertFalse(config('shop.delivery.enabled'));
        $this->assertFalse($pricing->hasBands());
        $this->assertNull($pricing->feeFor(1));
        $this->assertNull($pricing->maxDistance());
        $this->assertNull($pricing->lowestFee());
    }

    private function useSampleBands(): void
    {
        config(['shop.delivery.bands' => [
            ['from' => 0, 'to' => 2, 'fee' => 1.0],
            ['from' => 2, 'to' => 5, 'fee' => 1.5],
            ['from' => 5, 'to' => 10, 'fee' => 2.5],
        ]]);
    }
}
