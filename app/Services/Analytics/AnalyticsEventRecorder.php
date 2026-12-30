<?php

namespace App\Services\Analytics;

interface AnalyticsEventRecorder
{
    /**
     * Record a high-volume product/widget telemetry event.
     *
     * Stage 1 uses NullAnalyticsEventRecorder (zero extra infra).
     * Stage 3 swaps in PubSub / ClickHouse batching without touching controllers.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(string $event, array $properties = []): void;
}
