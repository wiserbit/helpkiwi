<?php

namespace Tests\Feature\Api;

use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DemoApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(function (string $host): array {
                if (str_ends_with($host, '.test')) {
                    return ['93.184.216.34'];
                }

                return [];
            });
        });
    }

    public function test_demo_crawl_blocks_ssrf_urls(): void
    {
        $this->postJson('/api/demo/crawl', [
            'url' => 'http://169.254.169.254/latest/meta-data/',
        ])->assertStatus(422);

        $this->postJson('/api/demo/crawl', [
            'url' => 'file:///etc/passwd',
        ])->assertStatus(422);
    }

    public function test_demo_crawl_and_chat_flow_caches_up_to_5_pages_and_answers(): void
    {
        config([
            'helpkiwi.llm.base_url' => 'https://llm.test/v1',
            'helpkiwi.llm.api_key' => 'test-demo-key',
            'helpkiwi.llm.api_mode' => 'chat_completions',
        ]);

        Http::fake([
            'https://demo-site.test/sitemap.xml' => Http::response('', 404),
            'https://demo-site.test/' => Http::response(
                '<html><head><title>Demo Bakery</title></head><body><main><h1>Demo Bakery</h1><p>Fresh sourdough baked daily at 7am. <a href="/hours">Hours</a></p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://demo-site.test/hours' => Http::response(
                '<html><head><title>Hours</title></head><body><main><h1>Opening Hours</h1><p>Open Tuesday to Sunday from 7am to 4pm.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Demo Bakery is open Tuesday to Sunday from 7am to 4pm.',
                        ],
                    ],
                ],
                'usage' => ['prompt_tokens' => 150, 'completion_tokens' => 18],
            ], 200),
        ]);

        $crawl = $this->postJson('/api/demo/crawl', [
            'url' => 'https://demo-site.test',
        ]);

        $crawl->assertOk()
            ->assertJson([
                'site_title' => 'Demo Bakery',
                'pages_crawled' => 2,
            ])
            ->assertJsonStructure([
                'demo_token',
                'site_title',
                'pages_crawled',
                'token_count',
                'pages' => [['url', 'title']],
            ]);

        $token = $crawl->json('demo_token');

        $chat = $this->postJson('/api/demo/chat', [
            'demo_token' => $token,
            'message' => 'When are you open?',
            'history' => [],
        ]);

        $chat->assertOk()
            ->assertJson([
                'reply' => 'Demo Bakery is open Tuesday to Sunday from 7am to 4pm.',
                'unanswered' => false,
            ]);

        // Expired / unknown token returns 404
        $this->postJson('/api/demo/chat', [
            'demo_token' => 'demo_nonexistent_token',
            'message' => 'Hello?',
        ])->assertNotFound();
    }
}
