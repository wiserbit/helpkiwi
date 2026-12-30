<?php

namespace Tests\Feature\Admin;

use App\Models\AiSetting;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CostMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_and_non_admins_get_403_on_admin_costs(): void
    {
        $this->get('/admin/costs')->assertRedirect('/login');

        $member = User::factory()->create(['is_admin' => false]);
        $this->actingAs($member)->get('/admin/costs')->assertForbidden();
    }

    public function test_admin_can_view_costs_page_with_accurate_metrics_and_month_filter(): void
    {
        config([
            'helpkiwi.llm.input_cost_per_1m' => 0.25,
            'helpkiwi.llm.output_cost_per_1m' => 0.75,
        ]);

        $admin = User::factory()->create(['name' => 'Admin User', 'is_admin' => true, 'plan' => 'pro']);
        $customer = User::factory()->create(['name' => 'Acme Customer', 'is_admin' => false, 'plan' => 'starter']);
        $site = Site::factory()->for($customer)->create(['name' => 'Acme Docs']);

        UsageMonthly::query()->create([
            'site_id' => $site->id,
            'year_month' => '2026-12',
            'ai_replies' => 500,
            'prompt_tokens' => 2_000_000,     // $0.50
            'completion_tokens' => 1_000_000, // $0.75 -> total $1.25
        ]);

        // MRR = $29 (admin pro) + $9 (customer starter) = $38.00
        // Gross margin = $36.75; % = round(36.75/38 * 100, 1) = 96.7
        // Cost per 1K replies = (1.25 / 500) * 1000 = $2.50
        $this->actingAs($admin)
            ->get('/admin/costs?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Costs/Index')
                ->where('filters.month', '2026-12')
                ->where('report.year_month', '2026-12')
                ->where('report.totals.ai_replies', 500)
                ->where('report.totals.estimated_ai_cost_usd', 1.25)
                ->where('report.totals.estimated_mrr_usd', 38)
                ->where('report.totals.gross_margin_usd', 36.75)
                ->where('report.totals.gross_margin_percent', 96.7)
                ->where('report.totals.cost_per_1k_replies_usd', 2.5)
                ->has('report.users', 2)
                ->where('report.users.0.name', 'Acme Customer')
                ->where('report.users.0.estimated_cost_usd', 1.25)
                ->where('report.users.0.margin_status', 'healthy')
                ->has('report.top_sites', 1)
                ->where('report.top_sites.0.name', 'Acme Docs')
            );

        // Search filter works
        $this->actingAs($admin)
            ->get('/admin/costs?month=2026-12&q=Acme')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Costs/Index')
                ->where('filters.q', 'Acme')
                ->has('report.users', 1)
                ->where('report.users.0.name', 'Acme Customer')
            );
    }

    public function test_updating_token_pricing_in_ai_settings_updates_cost_calculations(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'plan' => 'pro']);
        $site = Site::factory()->for($admin)->create(['name' => 'HQ Site']);

        UsageMonthly::query()->create([
            'site_id' => $site->id,
            'year_month' => '2026-12',
            'ai_replies' => 100,
            'prompt_tokens' => 1_000_000,
            'completion_tokens' => 1_000_000,
        ]);

        $this->actingAs($admin)
            ->patch('/admin/ai-settings', [
                'model' => 'gpt-6-luna',
                'api_mode' => 'responses',
                'base_url' => 'https://api.openai.com/v1',
                'prompt_caching' => true,
                'max_output_tokens' => 800,
                'temperature' => 0.2,
                'input_cost_per_1m' => 1.5,
                'output_cost_per_1m' => 3.5,
            ])
            ->assertRedirect(route('admin.ai-settings.index'));

        $setting = AiSetting::query()->first();
        $this->assertNotNull($setting);
        $this->assertSame(1.5, $setting->input_cost_per_1m);
        $this->assertSame(3.5, $setting->output_cost_per_1m);

        // 1M * $1.50 + 1M * $3.50 = $5.00
        $this->actingAs($admin)
            ->get('/admin/costs?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.pricing.input_cost_per_1m', 1.5)
                ->where('report.pricing.output_cost_per_1m', 3.5)
                ->where('report.totals.estimated_ai_cost_usd', 5)
            );

        // Admin dashboard exposes costSummary prop
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->has('costSummary.estimated_ai_cost_usd')
                ->has('costSummary.gross_margin_percent')
            );
    }
}
