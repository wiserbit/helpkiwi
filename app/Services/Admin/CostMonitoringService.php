<?php

namespace App\Services\Admin;

use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\AiSettingsService;
use Carbon\Carbon;

class CostMonitoringService
{
    public const STATUS_HEALTHY = 'healthy';

    public const STATUS_WATCH = 'watch';

    public const STATUS_UNPROFITABLE = 'unprofitable';

    public function __construct(
        protected AiSettingsService $aiSettings,
    ) {}

    public function estimateCost(
        int $promptTokens,
        int $completionTokens,
        ?float $inputCostPer1m = null,
        ?float $outputCostPer1m = null,
    ): float {
        if ($inputCostPer1m === null || $outputCostPer1m === null) {
            $resolved = $this->aiSettings->resolved();
            $inputCostPer1m ??= (float) $resolved['input_cost_per_1m'];
            $outputCostPer1m ??= (float) $resolved['output_cost_per_1m'];
        }

        $inputCost = (max(0, $promptTokens) / 1_000_000) * max(0.0, $inputCostPer1m);
        $outputCost = (max(0, $completionTokens) / 1_000_000) * max(0.0, $outputCostPer1m);

        return round($inputCost + $outputCost, 4);
    }

    public function marginStatus(float $revenueUsd, float $costUsd): string
    {
        $netMargin = $revenueUsd - $costUsd;

        if ($netMargin < 0) {
            return self::STATUS_UNPROFITABLE;
        }

        if ($revenueUsd > 0 && ($netMargin / $revenueUsd) < 0.5) {
            return self::STATUS_WATCH;
        }

        return self::STATUS_HEALTHY;
    }

    public function normalizeYearMonth(?string $yearMonth): string
    {
        $candidate = trim((string) $yearMonth);
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $candidate) === 1) {
            return $candidate;
        }

        return now()->format('Y-m');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function availableMonths(): array
    {
        $currentMonth = now()->format('Y-m');

        $months = UsageMonthly::query()
            ->select('year_month')
            ->distinct()
            ->orderByDesc('year_month')
            ->pluck('year_month')
            ->filter(fn ($ym) => is_string($ym) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) === 1)
            ->values()
            ->all();

        if (! in_array($currentMonth, $months, true)) {
            array_unshift($months, $currentMonth);
        }

        rsort($months);

        return array_map(function (string $ym): array {
            $label = Carbon::createFromFormat('Y-m', $ym)->format('F Y');

            return [
                'value' => $ym,
                'label' => $label,
            ];
        }, $months);
    }

    /**
     * Build full monthly cost & profitability report for /admin/costs.
     *
     * @return array<string, mixed>
     */
    public function monthlyReport(?string $yearMonth = null, ?string $search = null): array
    {
        $ym = $this->normalizeYearMonth($yearMonth);
        $resolved = $this->aiSettings->resolved();
        $inputRate = (float) $resolved['input_cost_per_1m'];
        $outputRate = (float) $resolved['output_cost_per_1m'];
        $plans = config('helpkiwi.plans', []);

        $usageBySite = UsageMonthly::query()
            ->where('year_month', $ym)
            ->get(['site_id', 'ai_replies', 'prompt_tokens', 'completion_tokens'])
            ->keyBy('site_id');

        $users = User::query()
            ->select(['id', 'name', 'email', 'plan', 'is_admin'])
            ->get()
            ->keyBy('id');

        $sites = Site::query()
            ->select(['id', 'user_id', 'name', 'primary_url', 'status'])
            ->get();

        $userBuckets = [];
        foreach ($users as $user) {
            $planKey = $user->planKey();
            $planConfig = $plans[$planKey] ?? ['name' => ucfirst($planKey), 'price_monthly' => 0];

            $userBuckets[$user->id] = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => (bool) $user->is_admin,
                'plan' => $planKey,
                'plan_name' => (string) ($planConfig['name'] ?? ucfirst($planKey)),
                'plan_revenue_usd' => round((float) ($planConfig['price_monthly'] ?? 0), 2),
                'sites_count' => 0,
                'ai_replies' => 0,
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'total_tokens' => 0,
                'estimated_cost_usd' => 0.0,
                'net_margin_usd' => 0.0,
                'margin_status' => self::STATUS_HEALTHY,
            ];
        }

        $siteRows = [];
        $totalReplies = 0;
        $totalPromptTokens = 0;
        $totalCompletionTokens = 0;

        foreach ($sites as $site) {
            $usage = $usageBySite->get($site->id);
            $replies = (int) ($usage->ai_replies ?? 0);
            $promptTokens = (int) ($usage->prompt_tokens ?? 0);
            $completionTokens = (int) ($usage->completion_tokens ?? 0);
            $siteTokens = $promptTokens + $completionTokens;
            $siteCost = $this->estimateCost($promptTokens, $completionTokens, $inputRate, $outputRate);

            $totalReplies += $replies;
            $totalPromptTokens += $promptTokens;
            $totalCompletionTokens += $completionTokens;

            if (isset($userBuckets[$site->user_id])) {
                $userBuckets[$site->user_id]['sites_count']++;
                $userBuckets[$site->user_id]['ai_replies'] += $replies;
                $userBuckets[$site->user_id]['prompt_tokens'] += $promptTokens;
                $userBuckets[$site->user_id]['completion_tokens'] += $completionTokens;
                $userBuckets[$site->user_id]['total_tokens'] += $siteTokens;
            }

            $owner = $users->get($site->user_id);

            $siteRows[] = [
                'id' => $site->id,
                'name' => $site->name,
                'primary_url' => $site->primary_url,
                'status' => $site->status,
                'owner' => $owner ? [
                    'id' => $owner->id,
                    'name' => $owner->name,
                    'email' => $owner->email,
                    'plan' => $owner->planKey(),
                ] : null,
                'ai_replies' => $replies,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'tokens' => $siteTokens,
                'estimated_cost_usd' => $siteCost,
            ];
        }

        $estimatedMrr = 0.0;
        $unprofitableCount = 0;
        $watchCount = 0;

        foreach ($userBuckets as &$bucket) {
            $cost = $this->estimateCost(
                $bucket['prompt_tokens'],
                $bucket['completion_tokens'],
                $inputRate,
                $outputRate,
            );
            $revenue = $bucket['plan_revenue_usd'];
            $netMargin = round($revenue - $cost, 4);
            $status = $this->marginStatus($revenue, $cost);

            $bucket['estimated_cost_usd'] = $cost;
            $bucket['net_margin_usd'] = $netMargin;
            $bucket['margin_status'] = $status;

            $estimatedMrr += $revenue;
            if ($status === self::STATUS_UNPROFITABLE) {
                $unprofitableCount++;
            } elseif ($status === self::STATUS_WATCH) {
                $watchCount++;
            }
        }
        unset($bucket);

        $estimatedMrr = round($estimatedMrr, 2);
        $totalAiCost = $this->estimateCost($totalPromptTokens, $totalCompletionTokens, $inputRate, $outputRate);
        $grossMarginUsd = round($estimatedMrr - $totalAiCost, 4);
        $grossMarginPercent = $estimatedMrr > 0
            ? round(($grossMarginUsd / $estimatedMrr) * 100, 1)
            : ($totalAiCost > 0 ? -100.0 : 100.0);
        $costPer1kReplies = $totalReplies > 0
            ? round(($totalAiCost / $totalReplies) * 1000, 4)
            : 0.0;

        $userRows = array_values($userBuckets);
        usort($userRows, function (array $a, array $b): int {
            $costCmp = $b['estimated_cost_usd'] <=> $a['estimated_cost_usd'];
            if ($costCmp !== 0) {
                return $costCmp;
            }

            $revCmp = $b['plan_revenue_usd'] <=> $a['plan_revenue_usd'];
            if ($revCmp !== 0) {
                return $revCmp;
            }

            return strcmp($a['name'], $b['name']);
        });

        $query = mb_strtolower(trim((string) $search));
        if ($query !== '') {
            $userRows = array_values(array_filter($userRows, function (array $row) use ($query): bool {
                return str_contains(mb_strtolower($row['name']), $query)
                    || str_contains(mb_strtolower($row['email']), $query)
                    || str_contains(mb_strtolower($row['plan']), $query)
                    || str_contains(mb_strtolower($row['plan_name']), $query)
                    || str_contains(mb_strtolower($row['margin_status']), $query);
            }));
        }

        usort($siteRows, function (array $a, array $b): int {
            $costCmp = $b['estimated_cost_usd'] <=> $a['estimated_cost_usd'];
            if ($costCmp !== 0) {
                return $costCmp;
            }

            $repliesCmp = $b['ai_replies'] <=> $a['ai_replies'];
            if ($repliesCmp !== 0) {
                return $repliesCmp;
            }

            return strcmp($a['name'], $b['name']);
        });

        $topSites = array_slice($siteRows, 0, 15);

        return [
            'year_month' => $ym,
            'totals' => [
                'ai_replies' => $totalReplies,
                'prompt_tokens' => $totalPromptTokens,
                'completion_tokens' => $totalCompletionTokens,
                'total_tokens' => $totalPromptTokens + $totalCompletionTokens,
                'estimated_ai_cost_usd' => $totalAiCost,
                'estimated_mrr_usd' => $estimatedMrr,
                'gross_margin_usd' => $grossMarginUsd,
                'gross_margin_percent' => $grossMarginPercent,
                'cost_per_1k_replies_usd' => $costPer1kReplies,
                'total_accounts' => count($userBuckets),
                'unprofitable_accounts' => $unprofitableCount,
                'watch_accounts' => $watchCount,
            ],
            'pricing' => [
                'model' => $resolved['model'],
                'input_cost_per_1m' => $inputRate,
                'output_cost_per_1m' => $outputRate,
            ],
            'users' => $userRows,
            'top_sites' => $topSites,
            'available_months' => $this->availableMonths(),
        ];
    }

    /**
     * Compact monthly cost & margin summary for Admin Dashboard KPI card.
     *
     * @return array{
     *     year_month: string,
     *     estimated_ai_cost_usd: float,
     *     estimated_mrr_usd: float,
     *     gross_margin_usd: float,
     *     gross_margin_percent: float,
     *     cost_per_1k_replies_usd: float,
     *     unprofitable_accounts: int
     * }
     */
    public function dashboardSummary(?string $yearMonth = null): array
    {
        $report = $this->monthlyReport($yearMonth);
        $totals = $report['totals'];

        return [
            'year_month' => $report['year_month'],
            'estimated_ai_cost_usd' => $totals['estimated_ai_cost_usd'],
            'estimated_mrr_usd' => $totals['estimated_mrr_usd'],
            'gross_margin_usd' => $totals['gross_margin_usd'],
            'gross_margin_percent' => $totals['gross_margin_percent'],
            'cost_per_1k_replies_usd' => $totals['cost_per_1k_replies_usd'],
            'unprofitable_accounts' => $totals['unprofitable_accounts'],
        ];
    }
}
