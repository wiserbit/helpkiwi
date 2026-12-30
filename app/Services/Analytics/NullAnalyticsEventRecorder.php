<?php

namespace App\Services\Analytics;

class NullAnalyticsEventRecorder implements AnalyticsEventRecorder
{
    public function record(string $event, array $properties = []): void
    {
        // Stage 1 no-op recorder; swap via ANALYTICS_DRIVER in Stage 3 (Pub/Sub -> ClickHouse).
    }
}
