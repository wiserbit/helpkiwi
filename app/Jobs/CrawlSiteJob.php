<?php

namespace App\Jobs;

use App\Models\Site;
use App\Services\SiteCrawlerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

class CrawlSiteJob implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public Site $site,
    ) {}

    public function handle(SiteCrawlerService $crawler): void
    {
        $crawler->crawlSite($this->site);
    }
}
