<?php

namespace App\Services;

use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;

class PlanQuotaService
{
    /**
     * @return array{
     *     name: string,
     *     price_monthly: int,
     *     max_sites: int,
     *     max_pages_per_site: int,
     *     max_replies_per_month: int,
     *     show_badge: bool,
     *     auto_recrawl: bool
     * }
     */
    public function planConfig(User|string $userOrPlan): array
    {
        $plans = config('helpkiwi.plans', []);
        $key = $userOrPlan instanceof User ? $userOrPlan->planKey() : $userOrPlan;

        return $plans[$key] ?? $plans['free'];
    }

    public function maxSites(User $user): int
    {
        return (int) $this->planConfig($user)['max_sites'];
    }

    public function canCreateSite(User $user): bool
    {
        return $user->sites()->count() < $this->maxSites($user);
    }

    public function maxPagesPerSite(User $user): int
    {
        return (int) $this->planConfig($user)['max_pages_per_site'];
    }

    public function canAddPage(Site $site, int $additionalPages = 1): bool
    {
        $owner = $site->user;
        if (! $owner) {
            return false;
        }

        return ($site->knowledgePages()->count() + $additionalPages) <= $this->maxPagesPerSite($owner);
    }

    public function maxRepliesPerMonth(User $user): int
    {
        return (int) $this->planConfig($user)['max_replies_per_month'];
    }

    public function monthlyRepliesUsed(User $user, ?string $yearMonth = null): int
    {
        $ym = $yearMonth ?? now()->format('Y-m');
        $siteIds = $user->sites()->pluck('id');

        if ($siteIds->isEmpty()) {
            return 0;
        }

        return (int) UsageMonthly::whereIn('site_id', $siteIds)
            ->where('year_month', $ym)
            ->sum('ai_replies');
    }

    public function siteMonthlyRepliesUsed(Site $site, ?string $yearMonth = null): int
    {
        $ym = $yearMonth ?? now()->format('Y-m');

        return (int) UsageMonthly::where('site_id', $site->id)
            ->where('year_month', $ym)
            ->value('ai_replies');
    }

    public function canSendReply(Site $site, ?string $yearMonth = null): bool
    {
        $owner = $site->user;
        if (! $owner) {
            return false;
        }

        return $this->monthlyRepliesUsed($owner, $yearMonth) < $this->maxRepliesPerMonth($owner);
    }

    public function requiresBadge(User $user): bool
    {
        return (bool) $this->planConfig($user)['show_badge'];
    }

    public function allowsAutoRecrawl(User $user): bool
    {
        return (bool) $this->planConfig($user)['auto_recrawl'];
    }

    /**
     * @return array<string, mixed>
     */
    public function summaryForUser(User $user): array
    {
        $config = $this->planConfig($user);
        $sitesCount = $user->sites()->count();
        $repliesUsed = $this->monthlyRepliesUsed($user);

        return [
            'plan' => $user->planKey(),
            'plan_name' => $config['name'],
            'price_monthly' => $config['price_monthly'],
            'sites_used' => $sitesCount,
            'max_sites' => $config['max_sites'],
            'can_create_site' => $sitesCount < $config['max_sites'],
            'max_pages_per_site' => $config['max_pages_per_site'],
            'replies_used' => $repliesUsed,
            'max_replies_per_month' => $config['max_replies_per_month'],
            'show_badge' => $config['show_badge'],
            'auto_recrawl' => $config['auto_recrawl'],
        ];
    }
}
