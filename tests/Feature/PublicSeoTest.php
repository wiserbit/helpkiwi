<?php

namespace Tests\Feature;

use App\Http\Controllers\HelpController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function indexablePublicPaths(): array
    {
        $paths = [
            '/',
            '/chat-widget',
            '/wordpress',
            '/shopify',
            '/html',
            '/pricing',
            '/docs',
            '/help',
            '/contact',
            '/terms',
            '/privacy',
        ];

        foreach (HelpController::articles() as $article) {
            $paths[] = '/help/'.$article['slug'];
        }

        return $paths;
    }

    public function test_all_public_routes_have_unique_metadata_single_h1_and_clean_canonicals(): void
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $seenTitles = [];
        $seenDescriptions = [];

        foreach ($this->indexablePublicPaths() as $path) {
            $expectedCanonical = $baseUrl.$path;

            $response = $this->withHeaders(['Host' => 'evil-spoofed-host.test'])
                ->get($path.'?utm_source=test&ref=123');

            $response->assertOk();
            $html = $response->getContent();
            $this->assertIsString($html);

            // Unique <title>
            $this->assertSame(1, preg_match('/<title>(.*?)<\/title>/s', $html, $titleMatch), "Missing <title> on {$path}");
            $title = trim(html_entity_decode($titleMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $this->assertNotSame('', $title, "Empty <title> on {$path}");
            $this->assertArrayNotHasKey($title, $seenTitles, "Duplicate <title> '{$title}' on {$path} and ".($seenTitles[$title] ?? ''));
            $seenTitles[$title] = $path;

            // Unique <meta name="description">
            $this->assertSame(1, preg_match('/<meta\s+name="description"\s+content="([^"]+)"/i', $html, $descMatch), "Missing meta description on {$path}");
            $description = trim(html_entity_decode($descMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $this->assertNotSame('', $description, "Empty meta description on {$path}");
            $this->assertArrayNotHasKey($description, $seenDescriptions, "Duplicate meta description on {$path} and ".($seenDescriptions[$description] ?? ''));
            $seenDescriptions[$description] = $path;

            // Single <h1>
            $h1Count = preg_match_all('/<h1\b[^>]*>.*?<\/h1>/is', $html);
            $this->assertSame(1, $h1Count, "Expected exactly one <h1> on {$path}, found {$h1Count}");

            // Clean canonical & og:url (configured app.url, no query params, no spoofed host)
            $response->assertSee('<link rel="canonical" href="'.$expectedCanonical.'">', false);
            $response->assertSee('<meta property="og:url" content="'.$expectedCanonical.'">', false);
            $response->assertDontSee('evil-spoofed-host.test', false);
            $response->assertDontSee('utm_source=test', false);

            // Open Graph & Twitter Card tags
            $response->assertSee('<meta property="og:site_name" content="HelpKiwi">', false);
            $response->assertSee('<meta property="og:image" content="'.$baseUrl.'/og-image.svg">', false);
            $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        }

        $this->assertFileExists(public_path('og-image.svg'));
    }

    public function test_homepage_has_target_seo_copy_and_valid_json_ld(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('<title>Free AI Chatbot &amp; Chat Widget for Websites | HelpKiwi</title>', false)
            ->assertSee('Smarter support. Happier customers.')
            ->assertSee('Previews up to 5 public pages — no signup required');

        $html = (string) $response->getContent();
        $this->assertSame(1, preg_match('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Match));
        $h1Text = trim(preg_replace('/\s+/', ' ', strip_tags($h1Match[1])));
        $this->assertSame('Add an AI chatbot to your website', $h1Text);

        $schemas = $this->extractJsonLdBlocks($html);
        $types = array_column($schemas, '@type');

        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('FAQPage', $types);

        $faqSchema = collect($schemas)->firstWhere('@type', 'FAQPage');
        $this->assertNotEmpty($faqSchema['mainEntity']);
        foreach ($faqSchema['mainEntity'] as $item) {
            $this->assertSame('Question', $item['@type']);
            $this->assertStringContainsString($item['name'], html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }

    public function test_pricing_and_chat_widget_pages_have_valid_software_application_json_ld_without_fake_ratings(): void
    {
        $expectedPrices = array_map(
            static fn (array $plan): string => (string) $plan['price_monthly'],
            array_values(config('helpkiwi.plans', []))
        );

        foreach (['/pricing', '/chat-widget'] as $path) {
            $response = $this->get($path);
            $response->assertOk();

            $schemas = $this->extractJsonLdBlocks((string) $response->getContent());
            $appSchema = collect($schemas)->firstWhere('@type', 'SoftwareApplication');

            $this->assertNotNull($appSchema, "Missing SoftwareApplication JSON-LD on {$path}");
            $this->assertArrayNotHasKey('aggregateRating', $appSchema);
            $this->assertArrayNotHasKey('review', $appSchema);

            $actualPrices = array_map(static fn (array $offer): string => (string) $offer['price'], $appSchema['offers']);
            $this->assertSame($expectedPrices, $actualPrices);
        }
    }

    public function test_sitemap_xml_has_exact_parity_with_indexable_routes(): void
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $expectedUrls = array_map(static fn (string $path): string => $baseUrl.$path, $this->indexablePublicPaths());

        $response = $this->get('/sitemap.xml');
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);

        $sitemapUrls = [];
        foreach ($xml->url as $urlNode) {
            $sitemapUrls[] = (string) $urlNode->loc;
        }

        sort($expectedUrls);
        sort($sitemapUrls);
        $this->assertSame($expectedUrls, $sitemapUrls);

        foreach ($sitemapUrls as $loc) {
            $path = parse_url($loc, PHP_URL_PATH) ?: '/';
            $this->get($path)->assertOk();
        }
    }

    public function test_robots_txt_disallows_private_routes_and_references_sitemap(): void
    {
        $baseUrl = rtrim((string) config('app.url'), '/');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /author/')
            ->assertSee('Disallow: /admin/')
            ->assertSee('Disallow: /dashboard')
            ->assertSee('Disallow: /login')
            ->assertSee('Disallow: /register')
            ->assertSee('Disallow: /api/')
            ->assertSee('Sitemap: '.$baseUrl.'/sitemap.xml');
    }

    public function test_inertia_app_routes_render_noindex_nofollow_and_unknown_routes_return_404(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/this-route-does-not-exist-helpkiwi-404')
            ->assertNotFound();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractJsonLdBlocks(string $html): array
    {
        preg_match_all('/<script\s+type="application\/ld\+json">(.*?)<\/script>/is', $html, $matches);
        $this->assertNotEmpty($matches[1], 'Expected at least one JSON-LD script block');

        $decoded = [];
        foreach ($matches[1] as $rawJson) {
            $data = json_decode(trim($rawJson), true);
            $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'Invalid JSON-LD block: '.json_last_error_msg());
            $this->assertIsArray($data);
            $decoded[] = $data;
        }

        return $decoded;
    }
}
