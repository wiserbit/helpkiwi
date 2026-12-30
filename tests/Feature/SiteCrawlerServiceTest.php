<?php

namespace Tests\Feature;

use App\Jobs\CrawlSiteJob;
use App\Models\KnowledgePage;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteCrawlerService;
use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SiteCrawlerServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Bind deterministic offline DNS resolver for public test domains
        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(function (string $host): array {
                if (str_ends_with($host, '.test') || str_ends_with($host, 'example.com')) {
                    return ['93.184.216.34'];
                }

                return [];
            });
        });
    }

    public function test_it_crawls_primary_url_sitemap_and_same_host_links_and_updates_site_totals(): void
    {
        Http::fake([
            'https://acme.test/sitemap.xml' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?>
                <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
                    <url><loc>https://acme.test/pricing</loc></url>
                    <url><loc>https://external.test/ignore-me</loc></url>
                </urlset>',
                200,
                ['Content-Type' => 'application/xml'],
            ),
            'https://acme.test/' => Http::response(
                '<html><head><title>Acme Home</title></head><body><main><h1>Welcome to Acme</h1><p>We build widgets. See our <a href="/faq">FAQ</a> or <a href="/brochure.pdf">PDF</a>.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html; charset=utf-8'],
            ),
            'https://acme.test/pricing' => Http::response(
                '<html><head><title>Pricing</title></head><body><main><h1>Pricing</h1><p>Pro plan is $29 per month.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://acme.test/faq' => Http::response(
                '<html><head><title>FAQ</title></head><body><main><h1>FAQ</h1><p>We offer a 30-day money-back guarantee.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $user = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($user)->create([
            'primary_url' => 'https://acme.test',
        ]);

        CrawlSiteJob::dispatchSync($site);

        $site->refresh();

        $this->assertNotNull($site->last_crawled_at);
        $this->assertGreaterThan(0, $site->token_count);
        $this->assertSame(3, $site->knowledgePages()->count());

        $urls = $site->knowledgePages()->pluck('url')->sort()->values()->all();
        $this->assertSame([
            'https://acme.test/',
            'https://acme.test/faq',
            'https://acme.test/pricing',
        ], $urls);

        $expectedTokens = (int) KnowledgePage::where('site_id', $site->id)->sum('token_count');
        $this->assertSame($expectedTokens, $site->token_count);
    }

    public function test_it_enforces_plan_max_pages_limit(): void
    {
        $sitemapEntries = [];
        $responses = [
            'https://many.test/' => Http::response(
                '<html><head><title>Home</title></head><body><main><h1>Home Page</h1><p>Welcome content here.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ];

        for ($i = 1; $i <= 20; $i++) {
            $url = "https://many.test/page-{$i}";
            $sitemapEntries[] = "<url><loc>{$url}</loc></url>";
            $responses[$url] = Http::response(
                "<html><head><title>Page {$i}</title></head><body><main><h1>Page {$i}</h1><p>Content for page {$i}.</p></main></body></html>",
                200,
                ['Content-Type' => 'text/html'],
            );
        }

        $responses['https://many.test/sitemap.xml'] = Http::response(
            '<?xml version="1.0" encoding="UTF-8"?><urlset>'.implode('', $sitemapEntries).'</urlset>',
            200,
            ['Content-Type' => 'application/xml'],
        );

        Http::fake($responses);

        $user = User::factory()->create(['plan' => 'free']); // max 15 pages
        $site = Site::factory()->for($user)->create([
            'primary_url' => 'https://many.test',
        ]);

        $result = app(SiteCrawlerService::class)->crawlSite($site);

        $this->assertSame(15, $result['pages_crawled']);
        $this->assertSame(15, $site->knowledgePages()->count());
    }

    public function test_it_blocks_ssrf_redirect_targets_and_enforces_max_redirects(): void
    {
        Http::fake([
            'https://redirect-ssrf.test/' => Http::response('', 302, [
                'Location' => 'http://169.254.169.254/latest/meta-data/',
            ]),
            'https://loop.test/1' => Http::response('', 302, ['Location' => 'https://loop.test/2']),
            'https://loop.test/2' => Http::response('', 302, ['Location' => 'https://loop.test/3']),
            'https://loop.test/3' => Http::response('', 302, ['Location' => 'https://loop.test/4']),
            'https://loop.test/4' => Http::response('', 302, ['Location' => 'https://loop.test/5']),
        ]);

        $crawler = app(SiteCrawlerService::class);

        try {
            $crawler->fetchUrl('https://redirect-ssrf.test/');
            $this->fail('Expected SSRF redirect to be blocked.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('blocked', strtolower($e->getMessage()));
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Maximum redirects');
        $crawler->fetchUrl('https://loop.test/1');
    }

    public function test_it_enforces_2mb_response_size_cap(): void
    {
        $oversizedBody = str_repeat('a', (2 * 1024 * 1024) + 10);

        Http::fake([
            'https://huge.test/' => Http::response($oversizedBody, 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $crawler = app(SiteCrawlerService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('maximum allowed size');
        $crawler->fetchUrl('https://huge.test/');
    }
}
