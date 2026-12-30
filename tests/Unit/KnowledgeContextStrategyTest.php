<?php

namespace Tests\Unit;

use App\Models\KnowledgePage;
use App\Models\KnowledgeSnippet;
use App\Models\Site;
use App\Models\User;
use App\Services\Knowledge\FullContextStrategy;
use App\Services\Knowledge\KnowledgeContextResolver;
use App\Services\Knowledge\KnowledgeContextStrategy;
use App\Services\Knowledge\SelectiveContextStrategy;
use App\Services\LlmProviderService;
use App\Services\TokenEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeContextStrategyTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_context_strategy_includes_all_enabled_pages_and_numbers_http_sources(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create(['token_count' => 1200]);

        KnowledgeSnippet::factory()->for($site)->create([
            'question' => 'Support hours?',
            'answer' => 'Mon-Fri 9am-5pm UTC.',
            'enabled' => true,
        ]);

        KnowledgePage::factory()->for($site)->create([
            'title' => 'Pricing',
            'url' => 'https://acme.test/pricing',
            'markdown_content' => 'Starter plan is $9/mo.',
            'token_count' => 100,
            'enabled' => true,
        ]);

        KnowledgePage::factory()->for($site)->create([
            'title' => 'Internal Handbook',
            'url' => 'upload://handbook-abc123',
            'source' => 'upload',
            'markdown_content' => 'Uploaded guide content.',
            'token_count' => 100,
            'enabled' => true,
        ]);

        KnowledgePage::factory()->for($site)->create([
            'title' => 'Disabled Page',
            'url' => 'https://acme.test/disabled',
            'markdown_content' => 'Should never appear.',
            'token_count' => 100,
            'enabled' => false,
        ]);

        $strategy = new FullContextStrategy(new TokenEstimator);
        $result = $strategy->build($site, 'pricing');

        $this->assertSame('full', $result['strategy']);
        $this->assertSame(2, $result['pages_used']);
        $this->assertSame(2, $result['total_pages']);
        $this->assertStringContainsString('Support hours?', $result['markdown']);
        $this->assertStringContainsString('[SOURCE 1] Page: Pricing', $result['markdown']);
        $this->assertStringContainsString('Uploaded guide content.', $result['markdown']);
        $this->assertStringNotContainsString('Should never appear.', $result['markdown']);

        // Only http(s) pages appear in candidate_sources
        $this->assertCount(1, $result['candidate_sources']);
        $this->assertSame([
            'title' => 'Pricing',
            'url' => 'https://acme.test/pricing',
        ], $result['candidate_sources'][0]);
    }

    public function test_selective_context_strategy_prioritizes_current_page_snippets_and_bm25_matches_within_budget(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create(['token_count' => 95000]);

        KnowledgeSnippet::factory()->for($site)->create([
            'question' => 'Refund policy?',
            'answer' => 'Full refund within 30 days.',
            'enabled' => true,
        ]);

        // Unrelated filler pages with large content
        for ($i = 1; $i <= 5; $i++) {
            KnowledgePage::factory()->for($site)->create([
                'title' => "Unrelated Blog Post {$i}",
                'url' => "https://acme.test/blog/post-{$i}",
                'markdown_content' => str_repeat("Gardening tips and seasonal flowers article {$i}. ", 80),
                'token_count' => 1000,
                'enabled' => true,
            ]);
        }

        // Relevant BM25 target page
        KnowledgePage::factory()->for($site)->create([
            'title' => 'Webhook Signatures & API Security',
            'url' => 'https://acme.test/docs/webhooks',
            'markdown_content' => 'Verify webhook HMAC-SHA256 signatures using your signing secret header.',
            'token_count' => 80,
            'enabled' => true,
        ]);

        // Current visitor page (no keyword overlap, must still be prioritized first)
        KnowledgePage::factory()->for($site)->create([
            'title' => 'Checkout Overview',
            'url' => 'https://acme.test/checkout',
            'markdown_content' => 'Complete your order securely with credit card or PayPal.',
            'token_count' => 80,
            'enabled' => true,
        ]);

        // Tight token budget (2200 tokens) so not all pages fit
        $strategy = new SelectiveContextStrategy(new TokenEstimator, tokenBudget: 2200, topK: 4);
        $result = $strategy->build($site, 'How do I verify webhook HMAC signatures?', 'https://acme.test/checkout/?ref=nav');

        $this->assertSame('selective', $result['strategy']);
        $this->assertSame(7, $result['total_pages']);
        $this->assertLessThanOrEqual(4, $result['pages_used']);

        // Snippets, current page, and BM25-relevant webhook page must all be present
        $this->assertStringContainsString('Full refund within 30 days.', $result['markdown']);
        $this->assertStringContainsString('Checkout Overview', $result['markdown']);
        $this->assertStringContainsString('Webhook Signatures & API Security', $result['markdown']);

        // Current page should be SOURCE 1 and BM25 top hit should be SOURCE 2
        $this->assertSame('https://acme.test/checkout', $result['candidate_sources'][0]['url']);
        $this->assertSame('https://acme.test/docs/webhooks', $result['candidate_sources'][1]['url']);
    }

    public function test_resolver_switches_automatically_at_60k_tokens_and_respects_overrides(): void
    {
        $tokens = new TokenEstimator;
        $full = new FullContextStrategy($tokens);
        $selective = new SelectiveContextStrategy($tokens);
        $resolver = new KnowledgeContextResolver($full, $selective);

        $user = User::factory()->create();
        $smallSite = Site::factory()->for($user)->create([
            'token_count' => 59999,
            'context_strategy' => 'auto',
        ]);
        $largeSite = Site::factory()->for($user)->create([
            'token_count' => 75000,
            'context_strategy' => 'auto',
        ]);

        $this->assertInstanceOf(FullContextStrategy::class, $resolver->resolve($smallSite));
        $this->assertInstanceOf(SelectiveContextStrategy::class, $resolver->resolve($largeSite));

        // Explicit overrides
        $smallSite->context_strategy = 'selective';
        $largeSite->context_strategy = 'full';

        $this->assertInstanceOf(SelectiveContextStrategy::class, $resolver->resolve($smallSite));
        $this->assertInstanceOf(FullContextStrategy::class, $resolver->resolve($largeSite));

        // Tier 3 Hybrid RAG extension hook
        $fakeRag = new class implements KnowledgeContextStrategy
        {
            public function build(Site $site, string $query, ?string $currentPageUrl = null): array
            {
                return [
                    'markdown' => 'RAG context',
                    'strategy' => 'rag',
                    'pages_used' => 1,
                    'total_pages' => 1,
                    'candidate_sources' => [],
                ];
            }
        };

        $ragResolver = new KnowledgeContextResolver($full, $selective, $fakeRag);
        $hugeSite = Site::factory()->for($user)->create([
            'token_count' => 300000,
            'context_strategy' => 'auto',
        ]);
        $this->assertSame('rag', $ragResolver->build($hugeSite, 'test')['strategy']);
    }

    public function test_parse_sources_tag_strips_tag_and_resolves_only_verified_http_sources(): void
    {
        $llm = new LlmProviderService(new TokenEstimator);

        $candidates = [
            ['title' => 'Pricing', 'url' => 'https://acme.test/pricing'],
            ['title' => 'FAQ', 'url' => 'https://acme.test/faq'],
            ['title' => 'Unsafe', 'url' => 'javascript:alert(1)'],
        ];

        $parsed = $llm->parseSourcesTag(
            "Our Starter plan is \$9/mo and includes a 30-day refund.\n\n[SOURCES: 1, 2, 1, 3, 99]",
            $candidates,
            ['https://acme.test/pricing', 'https://acme.test/faq'],
        );

        $this->assertSame('Our Starter plan is $9/mo and includes a 30-day refund.', $parsed['reply']);
        $this->assertSame([
            ['title' => 'Pricing', 'url' => 'https://acme.test/pricing'],
            ['title' => 'FAQ', 'url' => 'https://acme.test/faq'],
        ], $parsed['sources']);
    }
}
