<?php

namespace Tests\Feature;

use App\Models\KnowledgePage;
use App\Models\Message;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteCrawlerService;
use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiQualityAndExclusionsTest extends TestCase
{
    use RefreshDatabase;

    protected function stubPublicDns(): void
    {
        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(fn (string $host): array => ['93.184.216.34']);
        });
    }

    public function test_crawler_skips_excluded_url_patterns_and_strips_css_selectors(): void
    {
        $this->stubPublicDns();

        Http::fake([
            'https://docs.example.com/sitemap.xml' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><urlset><url><loc>https://docs.example.com/admin/secret</loc></url><url><loc>https://docs.example.com/guide</loc></url></urlset>',
                200,
                ['Content-Type' => 'application/xml'],
            ),
            'https://docs.example.com/' => Http::response(
                '<html><head><title>Home</title></head><body><main><h1>Welcome</h1><div class="cookie-popup">Dismiss cookies</div><p>Main docs home.</p><a href="/cart/checkout">Cart</a><a href="/guide">Guide</a></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://docs.example.com/guide' => Http::response(
                '<html><head><title>Guide</title></head><body><main><h1>Setup Guide</h1><section id="promo-box">Buy now!</section><p>Install HelpKiwi in 2 minutes.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://docs.example.com/admin/secret' => Http::response(
                '<html><body><main><h1>Admin Panel</h1><p>Secret admin content.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://docs.example.com/cart/checkout' => Http::response(
                '<html><body><main><h1>Cart</h1><p>Shopping cart.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $user = User::factory()->create(['plan' => 'starter']);
        $site = Site::factory()->for($user)->create([
            'primary_url' => 'https://docs.example.com/',
            'crawl_exclusions' => [
                'url_patterns' => ['/admin/*', '/cart/*', '*.pdf'],
                'css_selectors' => ['.cookie-popup', '#promo-box'],
            ],
        ]);

        $crawler = app(SiteCrawlerService::class);
        $this->assertTrue($crawler->isUrlExcluded('https://docs.example.com/admin/users', ['/admin/*']));
        $this->assertTrue($crawler->isUrlExcluded('https://docs.example.com/files/manual.pdf', ['*.pdf']));
        $this->assertFalse($crawler->isUrlExcluded('https://docs.example.com/guide', ['/admin/*', '*.pdf']));

        $result = $crawler->crawlSite($site);

        $this->assertSame(2, $result['pages_crawled']);
        $urls = $site->knowledgePages()->pluck('url')->all();
        $this->assertContains('https://docs.example.com/', $urls);
        $this->assertContains('https://docs.example.com/guide', $urls);
        $this->assertNotContains('https://docs.example.com/admin/secret', $urls);
        $this->assertNotContains('https://docs.example.com/cart/checkout', $urls);

        $homePage = $site->knowledgePages()->where('url', 'https://docs.example.com/')->first();
        $guidePage = $site->knowledgePages()->where('url', 'https://docs.example.com/guide')->first();
        $this->assertStringNotContainsString('Dismiss cookies', (string) $homePage?->markdown_content);
        $this->assertStringNotContainsString('Buy now!', (string) $guidePage?->markdown_content);
        $this->assertStringContainsString('Install HelpKiwi in 2 minutes.', (string) $guidePage?->markdown_content);
    }

    public function test_owner_can_update_exclusions_and_context_strategy_with_activity_log_and_authorization(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        // Other user blocked
        $this->actingAs($other)
            ->patchJson(route('author.sites.exclusions.update', $site), [
                'context_strategy' => 'selective',
            ])
            ->assertForbidden();

        // Invalid context_strategy rejected
        $this->actingAs($owner)
            ->patchJson(route('author.sites.exclusions.update', $site), [
                'context_strategy' => 'invalid-mode',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['context_strategy']);

        // Valid update with newline-separated strings
        $this->actingAs($owner)
            ->patchJson(route('author.sites.exclusions.update', $site), [
                'url_patterns' => "/admin/*\n/cart/*\n/admin/*",
                'css_selectors' => ".cookie-banner\n#sidebar\n[data-noindex]",
                'context_strategy' => 'selective',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'context_strategy' => 'selective',
                'crawl_exclusions' => [
                    'url_patterns' => ['/admin/*', '/cart/*'],
                    'css_selectors' => ['.cookie-banner', '#sidebar', '[data-noindex]'],
                ],
            ]);

        $site->refresh();
        $this->assertSame('selective', $site->context_strategy);
        $this->assertSame(['/admin/*', '/cart/*'], $site->crawl_exclusions['url_patterns']);
        $this->assertSame(['.cookie-banner', '#sidebar', '[data-noindex]'], $site->crawl_exclusions['css_selectors']);

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'event' => 'kb.exclusions_updated',
        ]);
    }

    public function test_custom_instructions_validation_and_persistence_in_widget_settings(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        // Reject > 600 chars
        $this->actingAs($owner)
            ->patch(route('author.sites.widget-settings', $site), [
                'custom_instructions' => str_repeat('a', 601),
            ])
            ->assertSessionHasErrors(['custom_instructions']);

        // Accept valid <= 600 chars
        $this->actingAs($owner)
            ->patch(route('author.sites.widget-settings', $site), [
                'custom_instructions' => 'Mention our 14-day free trial when asked about pricing.',
            ])
            ->assertSessionHasNoErrors();

        $site->refresh();
        $this->assertSame(
            'Mention our 14-day free trial when asked about pricing.',
            $site->widget_settings['custom_instructions'],
        );
    }

    public function test_widget_chat_returns_verified_sources_persists_them_and_guardrails_custom_instructions(): void
    {
        config([
            'helpkiwi.llm.base_url' => 'https://llm.test/v1',
            'helpkiwi.llm.api_key' => 'test-secret-key',
            'helpkiwi.llm.model' => 'gpt-4o-mini',
            'helpkiwi.llm.api_mode' => 'chat_completions',
        ]);

        Http::fake([
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => "Our Starter plan is \$9/month and includes a 14-day free trial.\n\n[SOURCES: 1, 99]",
                        ],
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 300,
                    'completion_tokens' => 28,
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['plan' => 'starter']);
        $site = Site::factory()->for($user)->create([
            'name' => 'Acme SaaS',
            'allowed_domains' => ['acme.test'],
            'widget_settings' => array_merge(Site::defaultWidgetSettings(), [
                'custom_instructions' => 'Always mention our 14-day free trial on pricing questions.',
            ]),
        ]);

        KnowledgePage::factory()->for($site)->create([
            'title' => 'Pricing Plans',
            'url' => 'https://acme.test/pricing',
            'markdown_content' => 'Starter plan is $9/month with 2,000 replies.',
            'enabled' => true,
        ]);

        $response = $this->withHeaders(['Origin' => 'https://acme.test'])
            ->postJson("/api/widget/{$site->site_key}/chat", [
                'message' => 'How much is Starter?',
                'page_url' => 'https://acme.test/pricing',
            ]);

        $response->assertOk()
            ->assertJson([
                'reply' => 'Our Starter plan is $9/month and includes a 14-day free trial.',
                'unanswered' => false,
                'sources' => [
                    [
                        'title' => 'Pricing Plans',
                        'url' => 'https://acme.test/pricing',
                    ],
                ],
            ]);

        $assistantMsg = Message::find($response->json('message_id'));
        $this->assertNotNull($assistantMsg);
        $this->assertSame([
            ['title' => 'Pricing Plans', 'url' => 'https://acme.test/pricing'],
        ], $assistantMsg->sources);

        Http::assertSent(function ($request) {
            $system = $request->data()['messages'][0]['content'] ?? '';

            return str_contains($system, 'Always mention our 14-day free trial on pricing questions.')
                && str_contains($system, 'PRECEDENCE RULE:')
                && str_contains($system, '[SOURCE 1] Page: Pricing Plans')
                && str_contains($system, '[SOURCES: 1, 2]');
        });
    }
}
