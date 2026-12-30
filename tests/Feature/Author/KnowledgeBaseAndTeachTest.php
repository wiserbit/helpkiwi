<?php

namespace Tests\Feature\Author;

use App\Models\Conversation;
use App\Models\KnowledgePage;
use App\Models\Site;
use App\Models\User;
use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KnowledgeBaseAndTeachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(fn (string $host): array => str_ends_with($host, '.test') ? ['93.184.216.34'] : []);
        });
    }

    public function test_owner_can_trigger_crawl_toggle_and_delete_pages_and_recalc_tokens(): void
    {
        Http::fake([
            'https://owner-site.test/sitemap.xml' => Http::response('', 404),
            'https://owner-site.test/' => Http::response(
                '<html><head><title>Owner Site</title></head><body><main><h1>Owner Site</h1><p>Helpful documentation about our service.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $site = Site::factory()->for($owner)->create([
            'primary_url' => 'https://owner-site.test',
        ]);

        // Another user is forbidden
        $this->actingAs($other)
            ->postJson("/author/sites/{$site->id}/crawl")
            ->assertForbidden();

        // Owner triggers crawl
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/crawl")
            ->assertOk()
            ->assertJson(['ok' => true, 'pages_count' => 1]);

        $page = KnowledgePage::where('site_id', $site->id)->firstOrFail();
        $this->assertGreaterThan(0, $site->fresh()->token_count);

        // Disable page -> site token_count drops to 0
        $this->actingAs($owner)
            ->patchJson("/author/sites/{$site->id}/pages/{$page->id}", ['enabled' => false])
            ->assertOk()
            ->assertJson(['site_token_count' => 0]);

        $this->assertFalse($page->fresh()->enabled);
        $this->assertSame(0, $site->fresh()->token_count);

        // Re-enable page -> site token_count restored
        $this->actingAs($owner)
            ->patchJson("/author/sites/{$site->id}/pages/{$page->id}", ['enabled' => true])
            ->assertOk()
            ->assertJson(['site_token_count' => $page->token_count]);

        // Delete page -> site token_count drops to 0
        $this->actingAs($owner)
            ->deleteJson("/author/sites/{$site->id}/pages/{$page->id}")
            ->assertOk()
            ->assertJson(['ok' => true, 'site_token_count' => 0]);

        $this->assertDatabaseMissing('knowledge_pages', ['id' => $page->id]);
    }

    public function test_owner_can_crud_custom_qa_snippets_with_token_recalculation(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create(['token_count' => 0]);

        // Create
        $create = $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/snippets", [
                'question' => 'Do you offer annual billing?',
                'answer' => 'Yes, annual billing saves 20%.',
            ]);

        $create->assertCreated()
            ->assertJsonPath('snippet.source', 'manual');

        $snippetId = $create->json('snippet.id');
        $this->assertGreaterThan(0, $site->fresh()->token_count);

        // Update & disable
        $this->actingAs($owner)
            ->patchJson("/author/sites/{$site->id}/snippets/{$snippetId}", [
                'answer' => 'Yes, annual billing saves 25%.',
                'enabled' => false,
            ])
            ->assertOk()
            ->assertJson([
                'site_token_count' => 0,
            ]);

        $this->assertSame(0, $site->fresh()->token_count);

        // Delete
        $this->actingAs($owner)
            ->deleteJson("/author/sites/{$site->id}/snippets/{$snippetId}")
            ->assertOk()
            ->assertJson(['ok' => true, 'site_token_count' => 0]);

        $this->assertDatabaseMissing('knowledge_snippets', ['id' => $snippetId]);
    }

    public function test_one_click_teach_creates_teach_snippet_and_resolves_unanswered_conversation(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create(['token_count' => 0]);

        $conversation = Conversation::factory()->for($site)->create([
            'has_unanswered' => true,
        ]);

        $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Do you ship to Canada?',
            'unanswered' => false,
        ]);

        $unansweredMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'I do not have shipping info.',
            'unanswered' => true,
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/conversations/{$conversation->id}/teach", [
                'question' => 'Do you ship to Canada?',
                'answer' => 'Yes, we ship to all Canadian provinces within 3-5 business days.',
                'message_id' => $unansweredMessage->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('snippet.source', 'teach')
            ->assertJsonPath('conversation.has_unanswered', false);

        $this->assertDatabaseHas('knowledge_snippets', [
            'site_id' => $site->id,
            'question' => 'Do you ship to Canada?',
            'source' => 'teach',
            'enabled' => true,
        ]);

        $this->assertFalse($unansweredMessage->fresh()->unanswered);
        $this->assertFalse($conversation->fresh()->has_unanswered);
        $this->assertGreaterThan(0, $site->fresh()->token_count);
    }

    public function test_json_site_creation_supports_auto_crawl_flag(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)
            ->postJson('/author/sites', [
                'name' => 'Modal Site',
                'primary_url' => 'https://modal-site.test',
                'handoff_email' => 'team@modal-site.test',
                'allowed_domains' => ['modal-site.test', 'docs.modal-site.test'],
                'auto_crawl' => true,
            ]);

        $response->assertCreated()
            ->assertJson([
                'ok' => true,
                'auto_crawl' => true,
            ])
            ->assertJsonPath('site.name', 'Modal Site')
            ->assertJsonPath('site.allowed_domains', ['modal-site.test', 'docs.modal-site.test']);

        $siteId = $response->json('site.id');
        $this->assertStringContainsString("/author/sites/{$siteId}", (string) $response->json('redirect_url'));
    }

    public function test_crawl_status_endpoint_returns_live_progress_and_enforces_authorization(): void
    {
        Http::fake([
            'https://status-site.test/sitemap.xml' => Http::response('', 404),
            'https://status-site.test/' => Http::response(
                '<html><head><title>Status Home</title></head><body><main><h1>Status Home</h1><p>Crawl status content.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $site = Site::factory()->for($owner)->create([
            'primary_url' => 'https://status-site.test',
        ]);

        $this->actingAs($other)
            ->getJson("/author/sites/{$site->id}/crawl-status")
            ->assertForbidden();

        $this->actingAs($owner)
            ->getJson("/author/sites/{$site->id}/crawl-status")
            ->assertOk()
            ->assertJson([
                'crawl_status' => 'idle',
                'pages_count' => 0,
            ]);

        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/crawl")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'pages_crawled' => 1,
                'crawl_status' => 'completed',
            ]);

        $this->actingAs($owner)
            ->getJson("/author/sites/{$site->id}/crawl-status")
            ->assertOk()
            ->assertJson([
                'crawl_status' => 'completed',
                'pages_count' => 1,
            ])
            ->assertJsonPath('crawl_progress.percent', 100);

        $page = KnowledgePage::where('site_id', $site->id)->firstOrFail();
        $this->assertSame('crawl', $page->source);
    }

    public function test_owner_can_add_external_specific_url_with_ssrf_and_page_cap_enforcement(): void
    {
        Http::fake([
            'https://external-docs.test/guide' => Http::response(
                '<html><head><title>External Guide</title></head><body><main><h1>External Guide</h1><p>External Notion or GitBook documentation.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://external-docs.test/over-cap' => Http::response(
                '<html><head><title>Over Cap</title></head><body><main><p>Should not be added.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create([
            'primary_url' => 'https://primary-app.test',
            'token_count' => 0,
        ]);

        // External URL (different host than site.primary_url) succeeds
        $response = $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/url", [
                'url' => 'https://external-docs.test/guide',
            ]);

        $response->assertCreated()
            ->assertJson([
                'ok' => true,
            ])
            ->assertJsonPath('page.source', 'url')
            ->assertJsonPath('page.title', 'External Guide');

        $this->assertGreaterThan(0, $site->fresh()->token_count);

        // SSRF URL blocked
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/url", [
                'url' => 'http://127.0.0.1/admin',
            ])
            ->assertUnprocessable();

        // Fill up to free plan cap (15 pages total; 1 already exists -> add 14 more)
        $maxPages = (int) config('helpkiwi.plans.free.max_pages_per_site', 15);
        for ($i = 1; $i < $maxPages; $i++) {
            KnowledgePage::create([
                'site_id' => $site->id,
                'url' => "https://primary-app.test/page-{$i}",
                'source' => 'crawl',
                'title' => "Page {$i}",
                'markdown_content' => "Content {$i}",
                'token_count' => 10,
                'enabled' => true,
            ]);
        }

        // New URL rejected at plan cap
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/url", [
                'url' => 'https://external-docs.test/over-cap',
            ])
            ->assertUnprocessable();

        // Re-fetching an already existing URL still succeeds
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/url", [
                'url' => 'https://external-docs.test/guide',
            ])
            ->assertCreated();
    }

    public function test_owner_can_upload_markdown_and_text_files_with_validation_and_page_cap(): void
    {
        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create(['token_count' => 0]);

        // Upload .md file
        $mdFile = UploadedFile::fake()->createWithContent(
            'refund-policy.md',
            "# Refund Policy\n\nWe offer a full 30-day money-back guarantee."
        );

        $mdResponse = $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/upload", [
                'file' => $mdFile,
                'title' => 'Refund Policy Doc',
            ]);

        $mdResponse->assertCreated()
            ->assertJson(['ok' => true])
            ->assertJsonPath('page.source', 'upload')
            ->assertJsonPath('page.title', 'Refund Policy Doc');

        $this->assertStringStartsWith('upload://refund-policy-doc-', (string) $mdResponse->json('page.url'));
        $this->assertGreaterThan(0, $site->fresh()->token_count);

        // Upload .txt file without explicit title (defaults to filename)
        $txtFile = UploadedFile::fake()->createWithContent(
            'support-hours.txt',
            'Support is available Monday through Friday from 9am to 6pm EST.'
        );

        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/upload", [
                'file' => $txtFile,
            ])
            ->assertCreated()
            ->assertJsonPath('page.source', 'upload')
            ->assertJsonPath('page.title', 'support-hours');

        // Invalid extension rejected
        $badFile = UploadedFile::fake()->createWithContent('script.php', '<?php echo "nope";');

        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/upload", [
                'file' => $badFile,
            ])
            ->assertUnprocessable();

        // Fill up to plan page cap and verify upload is blocked
        $maxPages = (int) config('helpkiwi.plans.free.max_pages_per_site', 15);
        $currentCount = $site->knowledgePages()->count();
        for ($i = $currentCount; $i < $maxPages; $i++) {
            KnowledgePage::create([
                'site_id' => $site->id,
                'url' => "https://primary-app.test/cap-{$i}",
                'source' => 'crawl',
                'title' => "Cap {$i}",
                'markdown_content' => "Cap content {$i}",
                'token_count' => 10,
                'enabled' => true,
            ]);
        }

        $overCapFile = UploadedFile::fake()->createWithContent('extra.md', '# Extra doc');
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/upload", [
                'file' => $overCapFile,
            ])
            ->assertUnprocessable();
    }
}
