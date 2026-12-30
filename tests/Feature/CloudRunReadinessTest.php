<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Services\Analytics\AnalyticsEventRecorder;
use App\Services\Analytics\NullAnalyticsEventRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloudRunReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok_json(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJson([
                'status' => 'ok',
                'mode' => 'web',
            ])
            ->assertJsonStructure(['status', 'app', 'mode', 'timestamp']);
    }

    public function test_widget_config_includes_cdn_cache_control_and_vary_origin_headers(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create([
            'allowed_domains' => ['example.com'],
        ]);

        $response = $this->withHeader('Origin', 'https://example.com')
            ->getJson("/api/widget/{$site->site_key}/config");

        $response->assertOk();
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('s-maxage=60', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('Origin', (string) $response->headers->get('Vary'));
    }

    public function test_ga4_snippet_is_silent_when_unset_and_renders_when_configured(): void
    {
        config()->set('helpkiwi.analytics.ga_measurement_id', '');
        $this->get('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtag/js', false);

        config()->set('helpkiwi.analytics.ga_measurement_id', 'G-TEST12345');
        $this->get('/')
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST12345', false)
            ->assertSee('anonymize_ip: true', false);
    }

    public function test_analytics_event_recorder_is_bound_to_null_recorder_by_default(): void
    {
        $recorder = app(AnalyticsEventRecorder::class);
        $this->assertInstanceOf(NullAnalyticsEventRecorder::class, $recorder);
        $recorder->record('widget_open', ['site_key' => 'hk_test']);
    }
}
