<?php

namespace App\Shop\Maps;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The driving distance from the shop's pin to a customer's pin, always worked out on the server (protocol Step 8):
 * the browser sends a point, never a distance or a fee. Asks Google's Routes API (computeRoutes, DRIVE, distance
 * and duration, 5-second limit; the duration feeds the order time, protocol Step 10 item 12) and keeps an answer 10 minutes per rounded pair of points. When there is no server key or
 * Google does not answer, the distance is the straight line × 1.3 and marked as an estimate, so an order is never
 * lost to an outage.
 */
class DrivingDistance
{
    public const ENDPOINT = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    public const ESTIMATE_FACTOR = 1.3;

    /**
     * @return array{km: float, estimated: bool, minutes: int|null}
     */
    public function measure(float $lat, float $lng): array
    {
        $origin = config('shop.delivery.origin');
        $fromLat = (float) $origin['lat'];
        $fromLng = (float) $origin['lng'];
        $key = (string) config('services.google_maps.server_key');

        if ($key !== '') {
            $cacheKey = sprintf('drive:%.4f,%.4f:%.4f,%.4f', $fromLat, $fromLng, $lat, $lng);
            $cached = Cache::get($cacheKey);
            $route = is_array($cached) ? $cached : $this->ask($key, $fromLat, $fromLng, $lat, $lng);

            if ($route !== null) {
                Cache::put($cacheKey, $route, now()->addMinutes(10));

                return ['km' => $route['km'], 'estimated' => false, 'minutes' => $route['minutes']];
            }
        }

        // No Google answer: the order time uses the distance × minutes per km (OrderTimes::driveMinutes).
        return ['km' => round(self::straightKm($fromLat, $fromLng, $lat, $lng) * self::ESTIMATE_FACTOR, 2), 'estimated' => true, 'minutes' => null];
    }

    /**
     * @return array{km: float, minutes: int|null}|null
     */
    private function ask(string $key, float $fromLat, float $fromLng, float $lat, float $lng): ?array
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration'])
                ->post(self::ENDPOINT, [
                    'origin' => ['location' => ['latLng' => ['latitude' => $fromLat, 'longitude' => $fromLng]]],
                    'destination' => ['location' => ['latLng' => ['latitude' => $lat, 'longitude' => $lng]]],
                    'travelMode' => 'DRIVE',
                ]);
        } catch (Throwable $e) {
            Log::warning('Routes API did not answer: '.$e->getMessage());

            return null;
        }

        $meters = $response->json('routes.0.distanceMeters');

        if (! $response->successful() || ! is_numeric($meters)) {
            Log::warning('Routes API gave no distance', ['status' => $response->status(), 'error' => $response->json('error.message')]);

            return null;
        }

        // The duration comes as seconds with an "s" ("754s").
        $seconds = (int) rtrim((string) $response->json('routes.0.duration', ''), 's');

        return ['km' => round(((float) $meters) / 1000, 2), 'minutes' => $seconds > 0 ? (int) ceil($seconds / 60) : null];
    }

    /** Great-circle distance in km. */
    public static function straightKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
