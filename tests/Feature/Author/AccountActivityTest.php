<?php

namespace Tests\Feature\Author;

use App\Models\AccountActivity;
use App\Models\Conversation;
use App\Models\Site;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(fn (string $host): array => str_ends_with($host, '.test') ? ['93.184.216.34'] : []);
        });
    }

    public function test_owner_operations_automatically_record_account_activities(): void
    {
        Http::fake([
            'https://docs.alpha.test/faq' => Http::response(
                '<html><head><title>Alpha FAQ</title></head><body><main><h1>Alpha FAQ</h1><p>Answers to common questions.</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $owner = User::factory()->create(['plan' => 'pro']);

        // 1. site.created
        $createResp = $this->actingAs($owner)->postJson('/author/sites', [
            'name' => 'Alpha Docs',
            'primary_url' => 'https://docs.alpha.test',
        ]);
        $createResp->assertCreated();
        $site = Site::findOrFail($createResp->json('site.id'));

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'site_name' => 'Alpha Docs',
            'event' => 'site.created',
            'outcome' => 'succeeded',
        ]);

        // 2. kb.url_added
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/url", [
                'url' => 'https://docs.alpha.test/faq',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'event' => 'kb.url_added',
            'outcome' => 'succeeded',
        ]);

        // 3. kb.file_uploaded
        $file = UploadedFile::fake()->createWithContent('guide.md', "# Getting Started\n\nInstall the script tag.");
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/pages/upload", [
                'file' => $file,
                'title' => 'Getting Started Guide',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'event' => 'kb.file_uploaded',
            'outcome' => 'succeeded',
        ]);

        // 4. snippet.created
        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/snippets", [
                'question' => 'Do you offer SLA guarantees?',
                'answer' => 'Yes, 99.9% uptime SLA on Pro plans.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'event' => 'snippet.created',
            'outcome' => 'succeeded',
        ]);

        // 5. conversation.taught
        $conversation = Conversation::create([
            'site_id' => $site->id,
            'visitor_session_id' => 'vis-teach-test',
            'page_url' => 'https://docs.alpha.test/faq',
            'has_unanswered' => true,
            'last_message_at' => now(),
        ]);
        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'I do not have that info yet.',
            'unanswered' => true,
        ]);

        $this->actingAs($owner)
            ->postJson("/author/sites/{$site->id}/conversations/{$conversation->id}/teach", [
                'question' => 'Where are servers hosted?',
                'answer' => 'All data is hosted in EU and US regions.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $owner->id,
            'site_id' => $site->id,
            'event' => 'conversation.taught',
            'outcome' => 'succeeded',
        ]);

        // 6. site.deleted preserves site_name snapshot while site_id becomes null
        $this->actingAs($owner)
            ->delete("/author/sites/{$site->id}")
            ->assertRedirect(route('author.sites.index'));

        $deletedRow = AccountActivity::query()
            ->where('user_id', $owner->id)
            ->where('event', 'site.deleted')
            ->firstOrFail();

        $this->assertNull($deletedRow->site_id);
        $this->assertSame('Alpha Docs', $deletedRow->site_name);

        // Prior rows had site_id nulled via nullOnDelete, but retain site_name snapshot
        $createdRow = AccountActivity::query()
            ->where('user_id', $owner->id)
            ->where('event', 'site.created')
            ->firstOrFail();

        $this->assertNull($createdRow->site_id);
        $this->assertSame('Alpha Docs', $createdRow->site_name);
    }

    public function test_activity_log_filters_search_and_pagination_work(): void
    {
        $owner = User::factory()->create(['plan' => 'pro']);
        $siteA = Site::factory()->for($owner)->create(['name' => 'Marketing Site']);
        $siteB = Site::factory()->for($owner)->create(['name' => 'Docs Portal']);

        $service = app(ActivityLogService::class);

        for ($i = 1; $i <= 12; $i++) {
            $service->record(
                user: $owner,
                event: 'snippet.created',
                title: "Added snippet #{$i}",
                site: $siteA,
                summary: "Routine FAQ entry {$i}",
                outcome: 'succeeded',
            );
        }

        $service->record(
            user: $owner,
            event: 'kb.crawled',
            title: 'Crawl blocked for Docs Portal',
            site: $siteB,
            summary: 'Target host resolved to a private IP address.',
            outcome: 'failed',
        );

        $service->record(
            user: $owner,
            event: 'plan.checkout_started',
            title: 'Started Stripe checkout for Pro plan',
            site: null,
            summary: 'Checkout ready.',
            outcome: 'info',
        );

        // Default page with per_page=10 -> 14 total, 10 on page 1
        $this->actingAs($owner)
            ->get('/author/activity?per_page=10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Activity/Index')
                ->where('summary.total', 14)
                ->where('activities.total', 14)
                ->where('activities.per_page', 10)
                ->has('activities.data', 10)
            );

        // Page 2 has remaining 4 rows
        $this->actingAs($owner)
            ->get('/author/activity?per_page=10&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.current_page', 2)
                ->has('activities.data', 4)
            );

        // Filter by outcome=failed
        $this->actingAs($owner)
            ->get('/author/activity?outcome=failed')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.total', 1)
                ->where('activities.data.0.event', 'kb.crawled')
                ->where('activities.data.0.outcome', 'failed')
            );

        // Filter by site_id=siteB
        $this->actingAs($owner)
            ->get("/author/activity?site_id={$siteB->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.total', 1)
                ->where('activities.data.0.site_name', 'Docs Portal')
            );

        // Filter by event=plan.checkout_started
        $this->actingAs($owner)
            ->get('/author/activity?event=plan.checkout_started')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.total', 1)
                ->where('activities.data.0.outcome', 'info')
            );

        // Search q=private IP
        $this->actingAs($owner)
            ->get('/author/activity?q=private%20IP')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.total', 1)
                ->where('activities.data.0.title', 'Crawl blocked for Docs Portal')
            );
    }

    public function test_activity_log_enforces_strict_user_isolation(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $siteA = Site::factory()->for($userA)->create(['name' => 'Secret Site A']);
        $siteB = Site::factory()->for($userB)->create(['name' => 'User B Site']);

        $service = app(ActivityLogService::class);

        $service->record(
            user: $userA,
            event: 'site.created',
            title: 'Created Secret Site A',
            site: $siteA,
            summary: 'Confidential site A activity.',
        );

        $service->record(
            user: $userB,
            event: 'site.created',
            title: 'Created User B Site',
            site: $siteB,
            summary: 'User B own activity.',
        );

        // User B sees only their own 1 activity
        $this->actingAs($userB)
            ->get('/author/activity')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 1)
                ->where('activities.total', 1)
                ->where('activities.data.0.title', 'Created User B Site')
            );

        // User B passing User A's site_id gets 0 rows (no leakage!)
        $this->actingAs($userB)
            ->get("/author/activity?site_id={$siteA->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.total', 0)
                ->has('activities.data', 0)
            );
    }
}
