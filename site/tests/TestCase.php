<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests run at any hour, so the shop is open around the clock unless a test sets its own working hours
     * (tests/Feature/Shop/WorkingHoursTest.php).
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.hours.days' => array_map(
            fn (string $day): array => ['day' => $day, 'open' => true, 'from' => '00:00', 'until' => '00:00'],
            ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'],
        )]);
    }
}
