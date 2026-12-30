<?php

namespace Tests\Unit;

use App\Services\BusinessHoursService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class BusinessHoursServiceTest extends TestCase
{
    protected BusinessHoursService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BusinessHoursService();
    }

    public function test_disabled_business_hours_returns_disabled_status(): void
    {
        $result = $this->service->evaluate(['enabled' => false]);

        $this->assertFalse($result['enabled']);
        $this->assertFalse($result['is_online']);
        $this->assertSame('', $result['status_message']);
    }

    public function test_evaluates_online_and_offline_in_configured_timezone(): void
    {
        $config = [
            'enabled' => true,
            'timezone' => 'America/New_York',
            'days' => [
                'mon' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'tue' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'wed' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'thu' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'fri' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'sat' => ['open' => false, 'start' => '09:00', 'end' => '17:00'],
                'sun' => ['open' => false, 'start' => '09:00', 'end' => '17:00'],
            ],
            'online_message' => 'We are live now!',
            'offline_message' => 'We are closed right now.',
        ];

        // Monday 15:00 UTC = 10:00 EST (January) -> Online
        $mondayMorningNy = Carbon::create(2026, 1, 5, 15, 0, 0, 'UTC');
        $online = $this->service->evaluate($config, $mondayMorningNy);

        $this->assertTrue($online['enabled']);
        $this->assertTrue($online['is_online']);
        $this->assertSame('We are live now!', $online['status_message']);

        // Monday 23:00 UTC = 18:00 EST -> Offline
        $mondayEveningNy = Carbon::create(2026, 1, 5, 23, 0, 0, 'UTC');
        $offline = $this->service->evaluate($config, $mondayEveningNy);

        $this->assertTrue($offline['enabled']);
        $this->assertFalse($offline['is_online']);
        $this->assertSame('We are closed right now.', $offline['status_message']);

        // Saturday 15:00 UTC = 10:00 EST -> Closed day -> Offline
        $saturdayNy = Carbon::create(2026, 1, 10, 15, 0, 0, 'UTC');
        $weekend = $this->service->evaluate($config, $saturdayNy);

        $this->assertFalse($weekend['is_online']);
        $this->assertSame('We are closed right now.', $weekend['status_message']);
    }

    public function test_handles_overnight_business_hours_window(): void
    {
        $config = [
            'enabled' => true,
            'timezone' => 'UTC',
            'days' => [
                'mon' => ['open' => true, 'start' => '22:00', 'end' => '06:00'],
            ],
            'online_message' => 'Night shift online.',
            'offline_message' => 'Night shift offline.',
        ];

        $lateNight = Carbon::create(2026, 1, 5, 23, 30, 0, 'UTC'); // Monday 23:30
        $earlyMorning = Carbon::create(2026, 1, 5, 3, 15, 0, 'UTC'); // Monday 03:15
        $midday = Carbon::create(2026, 1, 5, 12, 0, 0, 'UTC'); // Monday 12:00

        $this->assertTrue($this->service->evaluate($config, $lateNight)['is_online']);
        $this->assertTrue($this->service->evaluate($config, $earlyMorning)['is_online']);
        $this->assertFalse($this->service->evaluate($config, $midday)['is_online']);
    }

    public function test_invalid_timezone_falls_back_to_utc(): void
    {
        $normalized = $this->service->normalize([
            'enabled' => true,
            'timezone' => 'Mars/Olympus_Mons',
        ]);

        $this->assertSame('UTC', $normalized['timezone']);
    }
}
