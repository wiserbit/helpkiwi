<?php

namespace Tests\Feature\Author;

use App\Models\Conversation;
use App\Models\KnowledgePage;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlaygroundTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_playground_and_non_owner_is_forbidden(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('author.sites.playground', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Playground')
                ->where('site.id', $site->id)
                ->has('kbSummary')
            );

        $this->actingAs($other)
            ->get(route('author.sites.playground', $site))
            ->assertForbidden();

        $this->actingAs($other)
            ->postJson(route('author.sites.playground.chat', $site), ['message' => 'Hi'])
            ->assertForbidden();
    }

    public function test_playground_chat_answers_with_sources_counts_usage_and_does_not_pollute_inbox(): void
    {
        config()->set('helpkiwi.llm.api_key', 'test-key');
        config()->set('helpkiwi.llm.base_url', 'https://api.openai.com/v1');
        config()->set('helpkiwi.llm.model', 'gpt-6-luna');
        config()->set('helpkiwi.llm.api_mode', 'responses');

        $owner = User::factory()->create(['plan' => 'starter']);
        $site = Site::factory()->for($owner)->create();
        $page = KnowledgePage::factory()->for($site)->create([
            'url' => 'https://example.com/pricing',
            'title' => 'Pricing Page',
            'markdown_content' => 'Starter plan is $9/mo.',
            'enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => 'Starter costs $9/mo. [SOURCES: 1]',
                'usage' => ['input_tokens' => 420, 'output_tokens' => 28],
            ], 200),
        ]);

        $response = $this->actingAs($owner)
            ->postJson(route('author.sites.playground.chat', $site), [
                'message' => 'How much is Starter?',
                'page_url' => 'https://example.com/pricing',
                'page_title' => 'Pricing',
                'visitor_name' => 'Sarah',
            ]);

        $response->assertOk()
            ->assertJson([
                'reply' => 'Starter costs $9/mo.',
                'unanswered' => false,
                'prompt_tokens' => 420,
                'completion_tokens' => 28,
                'strategy' => 'full',
            ])
            ->assertJsonPath('sources.0.url', $page->url);

        // Must NOT create fake visitor conversations in the inbox
        $this->assertSame(0, Conversation::where('site_id', $site->id)->count());

        // Must count toward monthly usage
        $usage = UsageMonthly::where('site_id', $site->id)->first();
        $this->assertNotNull($usage);
        $this->assertSame(1, (int) $usage->ai_replies);
    }

    public function test_playground_chat_enforces_monthly_quota_and_teach_saves_snippet(): void
    {
        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create();

        UsageMonthly::create([
            'site_id' => $site->id,
            'year_month' => now()->format('Y-m'),
            'ai_replies' => 100,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
        ]);

        $this->actingAs($owner)
            ->postJson(route('author.sites.playground.chat', $site), [
                'message' => 'Are you there?',
            ])
            ->assertStatus(429);

        $this->actingAs($owner)
            ->postJson(route('author.sites.playground.teach', $site), [
                'question' => 'What are your hours?',
                'answer' => 'Monday to Friday, 9am to 6pm EST.',
            ])
            ->assertCreated()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('knowledge_snippets', [
            'site_id' => $site->id,
            'question' => 'What are your hours?',
            'source' => 'teach',
        ]);
    }
}
