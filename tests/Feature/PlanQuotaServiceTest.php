<?php

namespace Tests\Feature;

use App\Models\KnowledgePage;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\PlanQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanQuotaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_limits_and_feature_flags_match_configuration(): void
    {
        $service = app(PlanQuotaService::class);

        $free = User::factory()->plan('free')->create();
        $starter = User::factory()->starter()->create();
        $pro = User::factory()->pro()->create();

        $this->assertSame(1, $service->maxSites($free));
        $this->assertSame(15, $service->maxPagesPerSite($free));
        $this->assertSame(100, $service->maxRepliesPerMonth($free));
        $this->assertTrue($service->requiresBadge($free));
        $this->assertFalse($service->allowsAutoRecrawl($free));

        $this->assertSame(1, $service->maxSites($starter));
        $this->assertSame(50, $service->maxPagesPerSite($starter));
        $this->assertSame(2000, $service->maxRepliesPerMonth($starter));
        $this->assertFalse($service->requiresBadge($starter));
        $this->assertFalse($service->allowsAutoRecrawl($starter));

        $this->assertSame(5, $service->maxSites($pro));
        $this->assertSame(200, $service->maxPagesPerSite($pro));
        $this->assertSame(10000, $service->maxRepliesPerMonth($pro));
        $this->assertFalse($service->requiresBadge($pro));
        $this->assertTrue($service->allowsAutoRecrawl($pro));
    }

    public function test_page_and_monthly_reply_quotas_are_enforced(): void
    {
        $service = app(PlanQuotaService::class);
        $user = User::factory()->plan('free')->create();
        $site = Site::factory()->for($user)->create();

        KnowledgePage::factory()->count(15)->for($site)->create();
        $this->assertFalse($service->canAddPage($site));

        $ym = now()->format('Y-m');
        UsageMonthly::factory()->for($site)->create([
            'year_month' => $ym,
            'ai_replies' => 99,
        ]);
        $this->assertTrue($service->canSendReply($site, $ym));

        UsageMonthly::where('site_id', $site->id)
            ->where('year_month', $ym)
            ->update(['ai_replies' => 100]);

        $this->assertFalse($service->canSendReply($site, $ym));
    }
}
