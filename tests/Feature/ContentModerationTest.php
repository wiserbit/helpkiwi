<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\ContentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_flagged_widget_message_is_blocked_before_llm_with_zero_quota_and_inbox_noise(): void
    {
        config()->set('helpkiwi.llm.api_key', 'test-key');
        config()->set('helpkiwi.llm.base_url', 'https://api.openai.com/v1');
        config()->set('helpkiwi.llm.moderation_enabled', true);

        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create([
            'allowed_domains' => ['example.com'],
        ]);

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::response([
                'results' => [[
                    'flagged' => true,
                    'categories' => ['harassment' => true, 'violence' => false],
                ]],
            ], 200),
            'https://api.openai.com/v1/responses' => Http::response(['output_text' => 'Should never be called'], 200),
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => []], 200),
        ]);

        $response = $this->withHeader('Origin', 'https://example.com')
            ->postJson("/api/widget/{$site->site_key}/chat", [
                'message' => 'harmful abusive message',
            ]);

        $response->assertOk()
            ->assertJson([
                'reply' => ContentModerationService::REFUSAL_MESSAGE,
                'unanswered' => false,
                'offer_handoff' => false,
                'moderated' => true,
            ]);

        // Must NOT invoke LLM chat endpoint
        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/moderations'));

        // Must NOT count against monthly quota or pollute conversations inbox
        $this->assertSame(0, Conversation::where('site_id', $site->id)->count());
        $this->assertSame(0, UsageMonthly::where('site_id', $site->id)->count());

        // Must increment site's blocked counter
        $this->assertSame(1, (int) $site->fresh()->moderated_messages_count);
    }

    public function test_moderation_fails_open_when_endpoint_errors_so_widget_never_breaks(): void
    {
        config()->set('helpkiwi.llm.api_key', 'test-key');
        config()->set('helpkiwi.llm.base_url', 'https://api.openai.com/v1');
        config()->set('helpkiwi.llm.api_mode', 'responses');
        config()->set('helpkiwi.llm.moderation_enabled', true);

        $owner = User::factory()->create(['plan' => 'starter']);
        $site = Site::factory()->for($owner)->create([
            'allowed_domains' => ['example.com'],
        ]);

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::response(['error' => 'upstream down'], 503),
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => 'We are open Monday through Friday.',
                'usage' => ['input_tokens' => 100, 'output_tokens' => 12],
            ], 200),
        ]);

        $this->withHeader('Origin', 'https://example.com')
            ->postJson("/api/widget/{$site->site_key}/chat", [
                'message' => 'What are your hours?',
            ])
            ->assertOk()
            ->assertJson([
                'reply' => 'We are open Monday through Friday.',
                'unanswered' => false,
            ]);

        $this->assertSame(0, (int) $site->fresh()->moderated_messages_count);
    }

    public function test_flagged_demo_chat_message_is_blocked_and_admin_can_toggle_moderation(): void
    {
        config()->set('helpkiwi.llm.api_key', 'test-key');
        config()->set('helpkiwi.llm.base_url', 'https://api.openai.com/v1');
        config()->set('helpkiwi.llm.moderation_enabled', true);

        Cache::put('helpkiwi:demo:tok123', [
            'site_title' => 'Demo',
            'pages' => [['url' => 'https://example.com', 'title' => 'Home', 'markdown' => 'Hello']],
        ], now()->addMinutes(10));

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::response([
                'results' => [[
                    'flagged' => true,
                    'categories' => ['hate' => true],
                ]],
            ], 200),
        ]);

        $this->postJson('/api/demo/chat', [
            'demo_token' => 'tok123',
            'message' => 'flagged demo text',
        ])
            ->assertOk()
            ->assertJson([
                'reply' => ContentModerationService::REFUSAL_MESSAGE,
                'moderated' => true,
                'unanswered' => false,
            ]);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.ai-settings.update'), [
                'model' => 'gpt-6-luna',
                'api_mode' => 'responses',
                'base_url' => 'https://api.openai.com/v1',
                'prompt_caching' => true,
                'max_output_tokens' => 800,
                'temperature' => 0.2,
                'moderation_enabled' => false,
                'moderation_model' => 'omni-moderation-latest',
            ])
            ->assertRedirect(route('admin.ai-settings.index'));

        $this->assertFalse(app(\App\Services\AiSettingsService::class)->resolved()['moderation_enabled']);
    }

    public function test_blocklist_filter_blocks_before_any_http_call_and_avoids_substring_false_positives(): void
    {
        config()->set('helpkiwi.llm.api_key', 'test-key');
        config()->set('helpkiwi.llm.base_url', 'https://api.openai.com/v1');
        config()->set('helpkiwi.llm.blocklist_enabled', true);
        config()->set('helpkiwi.llm.blocklist_words', "sex\ncasino\nfree money");

        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create([
            'allowed_domains' => ['example.com'],
        ]);

        Http::fake();

        // Exact blocked word triggers Layer 1 with ZERO HTTP calls
        $this->withHeader('Origin', 'https://example.com')
            ->postJson("/api/widget/{$site->site_key}/chat", [
                'message' => 'Can you recommend an online CASINO?',
            ])
            ->assertOk()
            ->assertJson([
                'reply' => ContentModerationService::REFUSAL_MESSAGE,
                'moderated' => true,
                'offer_handoff' => false,
            ]);

        Http::assertNothingSent();
        $this->assertSame(1, (int) $site->fresh()->moderated_messages_count);
        $this->assertSame(0, UsageMonthly::where('site_id', $site->id)->count());

        // Whole-word matching must NOT falsely block "Sussex"
        $service = app(ContentModerationService::class);
        $this->assertNull($service->matchBlocklist('Do you ship to Sussex in the UK?', "sex\ncasino"));
        $this->assertSame('free money', $service->matchBlocklist('Click here for FREE MONEY now!', "sex\nfree money"));
    }
}
