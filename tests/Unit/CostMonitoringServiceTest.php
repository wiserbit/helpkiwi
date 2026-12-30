<?php

namespace Tests\Unit;

use App\Models\AiSetting;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\Admin\CostMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostMonitoringServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_estimate_cost_uses_defaults_and_custom_rates(): void
    {
        config([
            'helpkiwi.llm.input_cost_per_1m' => 0.25,
            'helpkiwi.llm.output_cost_per_1m' => 0.75,
        ]);

        $service = app(CostMonitoringService::class);

        // 2M prompt tokens * $0.25 + 1M completion tokens * $0.75 = $0.50 + $0.75 = $1.25
        $this->assertSame(1.25, $service->estimateCost(2_000_000, 1_000_000));

        // Zero tokens => 0.0
        $this->assertSame(0.0, $service->estimateCost(0, 0));

        // Explicit rate override: 500k in @ $1.00 + 250k out @ $2.00 = $0.50 + $0.50 = $1.00
        $this->assertSame(1.0, $service->estimateCost(500_000, 250_000, 1.0, 2.0));
    }

    public function test_margin_status_thresholds(): void
    {
        $service = app(CostMonitoringService::class);

        // Healthy: >= 50% margin or $0 spend on free
        $this->assertSame(CostMonitoringService::STATUS_HEALTHY, $service->marginStatus(29.0, 5.0));
        $this->assertSame(CostMonitoringService::STATUS_HEALTHY, $service->marginStatus(9.0, 4.5));
        $this->assertSame(CostMonitoringService::STATUS_HEALTHY, $service->marginStatus(0.0, 0.0));

        // Watch: positive margin < 50%
        $this->assertSame(CostMonitoringService::STATUS_WATCH, $service->marginStatus(9.0, 5.0));

        // Unprofitable: cost exceeds revenue
        $this->assertSame(CostMonitoringService::STATUS_UNPROFITABLE, $service->marginStatus(9.0, 10.0));
        $this->assertSame(CostMonitoringService::STATUS_UNPROFITABLE, $service->marginStatus(0.0, 0.01));
    }

    public function test_monthly_report_computes_totals_per_user_profitability_and_top_sites_scoped_by_month(): void
    {
        AiSetting::query()->create([
            'model' => 'gpt-6-luna',
            'api_mode' => 'responses',
            'base_url' => 'https://api.openai.com/v1',
            'input_cost_per_1m' => 1.00,
            'output_cost_per_1m' => 2.00,
        ]);

        // Pro user ($29/mo) -> healthy ($2 cost)
        $proUser = User::factory()->create(['name' => 'Pro Owner', 'plan' => 'pro']);
        $proSite = Site::factory()->for($proUser)->create(['name' => 'Pro Site']);

        // Starter user ($9/mo) -> watch ($6 cost -> $3 margin = 33.3%)
        $starterUser = User::factory()->create(['name' => 'Starter Owner', 'plan' => 'starter']);
        $starterSite = Site::factory()->for($starterUser)->create(['name' => 'Starter Site']);

        // Free user ($0/mo) -> unprofitable ($1 cost -> -$1 margin)
        $freeUser = User::factory()->create(['name' => 'Free Owner', 'plan' => 'free']);
        $freeSite = Site::factory()->for($freeUser)->create(['name' => 'Free Site']);

        $month = '2026-12';
        $otherMonth = '2026-11';

        // Pro: 1M in ($1) + 0.5M out ($1) = $2.00, 1000 replies
        UsageMonthly::query()->create([
            'site_id' => $proSite->id,
            'year_month' => $month,
            'ai_replies' => 1000,
            'prompt_tokens' => 1_000_000,
            'completion_tokens' => 500_000,
        ]);

        // Starter: 4M in ($4) + 1M out ($2) = $6.00, 2000 replies
        UsageMonthly::query()->create([
            'site_id' => $starterSite->id,
            'year_month' => $month,
            'ai_replies' => 2000,
            'prompt_tokens' => 4_000_000,
            'completion_tokens' => 1_000_000,
        ]);

        // Free: 1M in ($1) + 0 out ($0) = $1.00, 1000 replies
        UsageMonthly::query()->create([
            'site_id' => $freeSite->id,
            'year_month' => $month,
            'ai_replies' => 1000,
            'prompt_tokens' => 1_000_000,
            'completion_tokens' => 0,
        ]);

        // Other month usage must NOT leak into 2026-12
        UsageMonthly::query()->create([
            'site_id' => $proSite->id,
            'year_month' => $otherMonth,
            'ai_replies' => 9999,
            'prompt_tokens' => 50_000_000,
            'completion_tokens' => 10_000_000,
        ]);

        $service = app(CostMonitoringService::class);
        $report = $service->monthlyReport($month);

        // Totals: MRR = $29 + $9 + $0 = $38.00; AI Cost = $2 + $6 + $1 = $9.00
        // Gross margin = $29.00; Margin % = round(29/38 * 100, 1) = 76.3%
        // Replies = 4000; Cost per 1K replies = (9 / 4000) * 1000 = $2.25
        $this->assertSame($month, $report['year_month']);
        $this->assertSame(4000, $report['totals']['ai_replies']);
        $this->assertSame(6_000_000, $report['totals']['prompt_tokens']);
        $this->assertSame(1_500_000, $report['totals']['completion_tokens']);
        $this->assertSame(9.0, $report['totals']['estimated_ai_cost_usd']);
        $this->assertSame(38.0, $report['totals']['estimated_mrr_usd']);
        $this->assertSame(29.0, $report['totals']['gross_margin_usd']);
        $this->assertSame(76.3, $report['totals']['gross_margin_percent']);
        $this->assertSame(2.25, $report['totals']['cost_per_1k_replies_usd']);
        $this->assertSame(1, $report['totals']['unprofitable_accounts']);
        $this->assertSame(1, $report['totals']['watch_accounts']);

        // Users sorted by estimated_cost_usd DESC: Starter ($6), Pro ($2), Free ($1)
        $this->assertSame('Starter Owner', $report['users'][0]['name']);
        $this->assertSame(CostMonitoringService::STATUS_WATCH, $report['users'][0]['margin_status']);
        $this->assertSame(3.0, $report['users'][0]['net_margin_usd']);

        $this->assertSame('Pro Owner', $report['users'][1]['name']);
        $this->assertSame(CostMonitoringService::STATUS_HEALTHY, $report['users'][1]['margin_status']);
        $this->assertSame(27.0, $report['users'][1]['net_margin_usd']);

        $this->assertSame('Free Owner', $report['users'][2]['name']);
        $this->assertSame(CostMonitoringService::STATUS_UNPROFITABLE, $report['users'][2]['margin_status']);
        $this->assertSame(-1.0, $report['users'][2]['net_margin_usd']);

        // Top sites sorted by cost DESC
        $this->assertSame('Starter Site', $report['top_sites'][0]['name']);
        $this->assertSame(6.0, $report['top_sites'][0]['estimated_cost_usd']);
        $this->assertSame('Pro Site', $report['top_sites'][1]['name']);
        $this->assertSame('Free Site', $report['top_sites'][2]['name']);

        // Search filter narrows user rows while preserving platform totals
        $filtered = $service->monthlyReport($month, 'unprofitable');
        $this->assertCount(1, $filtered['users']);
        $this->assertSame('Free Owner', $filtered['users'][0]['name']);
        $this->assertSame(9.0, $filtered['totals']['estimated_ai_cost_usd']);
    }
}
