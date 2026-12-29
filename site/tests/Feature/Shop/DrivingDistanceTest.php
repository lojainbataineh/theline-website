<?php

namespace Tests\Feature\Shop;

use App\Shop\Maps\DrivingDistance;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Protocol Step 8: the driving distance comes from Google's Routes API on the server; when there is no key or
 * Google does not answer, it is the straight line × 1.3, marked as an estimate.
 */
class DrivingDistanceTest extends TestCase
{
    private const LAT = 32.5500;

    private const LNG = 35.8500;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google_maps.server_key' => 'server-test-key', 'shop.delivery.origin' => ['lat' => 32.538234, 'lng' => 35.865936]]);
    }

    private function estimate(): float
    {
        return round(DrivingDistance::straightKm(32.538234, 35.865936, self::LAT, self::LNG) * 1.3, 2);
    }

    public function test_the_routes_answer_gives_the_driving_distance_and_minutes(): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => [['distanceMeters' => 2680, 'duration' => '425s']]])]);

        $this->assertSame(['km' => 2.68, 'estimated' => false, 'minutes' => 8], app(DrivingDistance::class)->measure(self::LAT, self::LNG));
    }

    public function test_an_answer_without_a_duration_leaves_the_minutes_to_the_distance(): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => [['distanceMeters' => 2680]]])]);

        $this->assertSame(['km' => 2.68, 'estimated' => false, 'minutes' => null], app(DrivingDistance::class)->measure(self::LAT, self::LNG));
    }

    public function test_an_answer_is_kept_for_ten_minutes(): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => [['distanceMeters' => 1010]]])]);

        app(DrivingDistance::class)->measure(self::LAT, self::LNG);
        app(DrivingDistance::class)->measure(self::LAT, self::LNG);

        Http::assertSentCount(1);
    }

    public function test_an_error_gives_the_marked_estimate(): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['error' => ['message' => 'API key not valid']], 400)]);

        $this->assertSame(['km' => $this->estimate(), 'estimated' => true, 'minutes' => null], app(DrivingDistance::class)->measure(self::LAT, self::LNG));
    }

    public function test_an_answer_without_a_route_gives_the_estimate(): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => []])]);

        $this->assertTrue(app(DrivingDistance::class)->measure(self::LAT, self::LNG)['estimated']);
    }

    public function test_a_time_out_gives_the_estimate(): void
    {
        Http::fake(fn () => throw new ConnectionException('Operation timed out'));

        $this->assertSame(['km' => $this->estimate(), 'estimated' => true, 'minutes' => null], app(DrivingDistance::class)->measure(self::LAT, self::LNG));
    }

    public function test_without_a_key_nothing_is_asked(): void
    {
        config(['services.google_maps.server_key' => '']);
        Http::fake();

        $this->assertTrue(app(DrivingDistance::class)->measure(self::LAT, self::LNG)['estimated']);
        Http::assertNothingSent();
    }
}
