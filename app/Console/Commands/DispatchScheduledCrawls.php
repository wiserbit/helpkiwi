<?php

namespace App\Console\Commands;

use App\Jobs\CrawlSiteJob;
use App\Models\Site;
use App\Services\PlanQuotaService;
use Illuminate\Console\Command;

class DispatchScheduledCrawls extends Command
{
    protected $signature = 'sites:dispatch-scheduled-crawls';

    protected $description = 'Dispatch CrawlSiteJob for active sites due for automatic scheduled re-crawling.';

    public function handle(PlanQuotaService $quotas): int
    {
        $now = now();

        $dueSites = Site::query()
            ->with('user')
            ->where('status', 'active')
            ->where('recrawl_schedule', '!=', 'manual')
            ->whereNotNull('next_recrawl_at')
            ->where('next_recrawl_at', '<=', $now)
            ->orderBy('next_recrawl_at')
            ->get();

        $dispatched = 0;

        foreach ($dueSites as $site) {
            $owner = $site->user;
            if (! $owner || ! $quotas->allowsAutoRecrawl($owner)) {
                continue;
            }

            $nextRun = Site::computeNextRecrawlAt((string) $site->recrawl_schedule, $now);

            $site->update([
                'next_recrawl_at' => $nextRun,
            ]);

            CrawlSiteJob::dispatch($site);
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} scheduled crawl(s).");

        return self::SUCCESS;
    }
}
