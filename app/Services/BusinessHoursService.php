<?php

namespace App\Services;

use App\Models\Site;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeZone;
use Throwable;

class BusinessHoursService
{
    /**
     * @var array<int, string>
     */
    protected const DAY_MAP = [
        1 => 'mon',
        2 => 'tue',
        3 => 'wed',
        4 => 'thu',
        5 => 'fri',
        6 => 'sat',
        7 => 'sun',
    ];

    /**
     * Evaluate whether a site's team is currently online according to its business hours config.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{enabled: bool, is_online: bool, status_message: string}
     */
    public function evaluate(?array $config, ?CarbonInterface $now = null): array
    {
        $normalized = $this->normalize($config);

        if (! $normalized['enabled']) {
            return [
                'enabled' => false,
                'is_online' => false,
                'status_message' => '',
            ];
        }

        $timezone = $this->resolveTimezone($normalized['timezone']);
        $localNow = ($now ? Carbon::instance($now) : now())->copy()->setTimezone($timezone);

        $dayKey = self::DAY_MAP[(int) $localNow->format('N')] ?? 'mon';
        $daySchedule = $normalized['days'][$dayKey] ?? ['open' => false, 'start' => '09:00', 'end' => '17:00'];

        $isOnline = false;
        if (! empty($daySchedule['open'])) {
            $currentTime = $localNow->format('H:i');
            $start = (string) ($daySchedule['start'] ?? '09:00');
            $end = (string) ($daySchedule['end'] ?? '17:00');

            if ($start <= $end) {
                $isOnline = $currentTime >= $start && $currentTime < $end;
            } else {
                // Overnight window (e.g. 22:00 to 06:00)
                $isOnline = $currentTime >= $start || $currentTime < $end;
            }
        }

        return [
            'enabled' => true,
            'is_online' => $isOnline,
            'status_message' => $isOnline
                ? $normalized['online_message']
                : $normalized['offline_message'],
        ];
    }

    /**
     * Normalize a raw business hours payload against defaults.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     enabled: bool,
     *     timezone: string,
     *     days: array<string, array{open: bool, start: string, end: string}>,
     *     online_message: string,
     *     offline_message: string
     * }
     */
    public function normalize(?array $config): array
    {
        $defaults = Site::defaultBusinessHours();
        $raw = is_array($config) ? $config : [];

        $days = [];
        $rawDays = is_array($raw['days'] ?? null) ? $raw['days'] : [];

        foreach ($defaults['days'] as $dayKey => $dayDefaults) {
            $entry = is_array($rawDays[$dayKey] ?? null) ? $rawDays[$dayKey] : [];
            $start = is_string($entry['start'] ?? null) && preg_match('/^\d{2}:\d{2}$/', $entry['start'])
                ? $entry['start']
                : $dayDefaults['start'];
            $end = is_string($entry['end'] ?? null) && preg_match('/^\d{2}:\d{2}$/', $entry['end'])
                ? $entry['end']
                : $dayDefaults['end'];

            $days[$dayKey] = [
                'open' => array_key_exists('open', $entry) ? (bool) $entry['open'] : $dayDefaults['open'],
                'start' => $start,
                'end' => $end,
            ];
        }

        $onlineMessage = trim((string) ($raw['online_message'] ?? ''));
        $offlineMessage = trim((string) ($raw['offline_message'] ?? ''));
        $timezone = trim((string) ($raw['timezone'] ?? ''));

        return [
            'enabled' => (bool) ($raw['enabled'] ?? $defaults['enabled']),
            'timezone' => $this->resolveTimezone($timezone !== '' ? $timezone : $defaults['timezone'])->getName(),
            'days' => $days,
            'online_message' => $onlineMessage !== '' ? $onlineMessage : $defaults['online_message'],
            'offline_message' => $offlineMessage !== '' ? $offlineMessage : $defaults['offline_message'],
        ];
    }

    /**
     * Common IANA timezones for dashboard ComboSelect dropdowns.
     *
     * @return list<array{value: string, label: string}>
     */
    public function timezoneOptions(?string $current = null): array
    {
        $zones = [
            'UTC',
            'America/New_York',
            'America/Chicago',
            'America/Denver',
            'America/Los_Angeles',
            'America/Toronto',
            'America/Sao_Paulo',
            'Europe/London',
            'Europe/Dublin',
            'Europe/Paris',
            'Europe/Berlin',
            'Europe/Amsterdam',
            'Europe/Madrid',
            'Europe/Rome',
            'Europe/Warsaw',
            'Europe/Athens',
            'Asia/Jerusalem',
            'Asia/Dubai',
            'Asia/Kolkata',
            'Asia/Singapore',
            'Asia/Tokyo',
            'Asia/Seoul',
            'Asia/Shanghai',
            'Australia/Sydney',
            'Pacific/Auckland',
        ];

        if ($current && ! in_array($current, $zones, true)) {
            try {
                new DateTimeZone($current);
                array_unshift($zones, $current);
            } catch (Throwable) {
                // ignore invalid timezone
            }
        }

        return array_map(
            fn (string $tz): array => [
                'value' => $tz,
                'label' => str_replace('_', ' ', $tz),
            ],
            $zones,
        );
    }

    protected function resolveTimezone(string $tz): DateTimeZone
    {
        try {
            return new DateTimeZone($tz);
        } catch (Throwable) {
            return new DateTimeZone('UTC');
        }
    }
}
