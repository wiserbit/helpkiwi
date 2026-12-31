<?php

namespace Tests\Feature\Author;

use App\Models\AccountActivity;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConversationsInboxApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_chat_persists_visitor_telemetry(): void
    {
        config([
            'helpkiwi.llm.base_url' => 'https://llm.test/v1',
            'helpkiwi.llm.api_key' => 'test-key',
            'helpkiwi.llm.model' => 'gpt-4o-mini',
            'helpkiwi.llm.api_mode' => 'chat_completions',
        ]);

        Http::fake([
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'We support 30-day refunds.']]],
                'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 15],
            ], 200),
        ]);

        $owner = User::factory()->create(['plan' => 'starter']);
        $site = Site::factory()->for($owner)->create(['allowed_domains' => ['shop.test']]);

        $response = $this->withHeaders([
            'Origin' => 'https://shop.test',
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'CF-IPCountry' => 'DE',
        ])->postJson("/api/widget/{$site->site_key}/chat", [
            'message' => 'What is your refund policy?',
            'page_url' => 'https://shop.test/refunds',
            'page_title' => 'Refunds',
            'referrer' => 'https://www.google.com/search?q=shop+refunds',
            'language' => 'de-DE',
        ]);

        $response->assertOk();

        $conv = Conversation::findOrFail($response->json('conversation_id'));
        $this->assertSame('DE', $conv->country_code);
        $this->assertSame('desktop', $conv->device_type);
        $this->assertSame('macOS', $conv->os_name);
        $this->assertSame('Chrome', $conv->browser_name);
        $this->assertSame('de-DE', $conv->language);
        $this->assertSame('https://www.google.com/search?q=shop+refunds', $conv->referrer_url);
        $this->assertSame(64, strlen((string) $conv->visitor_ip_hash));
    }

    public function test_global_inbox_paginates_beyond_50_without_eager_loading_messages(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $siteA = Site::factory()->for($owner)->create(['name' => 'Alpha Site']);
        $siteB = Site::factory()->for($owner)->create(['name' => 'Beta Site']);
        $foreignSite = Site::factory()->for($otherUser)->create(['name' => 'Foreign Site']);

        for ($i = 1; $i <= 60; $i++) {
            $site = $i <= 40 ? $siteA : $siteB;
            $conv = Conversation::factory()->for($site)->create([
                'has_unanswered' => $i % 3 === 0,
                'has_lead' => $i % 5 === 0,
                'country_code' => $i % 2 === 0 ? 'US' : 'IL',
                'device_type' => $i % 2 === 0 ? 'desktop' : 'mobile',
                'last_message_at' => now()->subMinutes(70 - $i),
            ]);

            Message::factory()->for($conv)->create([
                'role' => 'user',
                'content' => "Visitor question #{$i}",
            ]);
            Message::factory()->for($conv)->create([
                'role' => 'assistant',
                'content' => "Assistant reply #{$i}",
                'unanswered' => $conv->has_unanswered,
            ]);

            if ($conv->has_lead) {
                Lead::factory()->for($site)->for($conv)->create([
                    'visitor_name' => "Lead {$i}",
                    'visitor_email' => "lead{$i}@example.com",
                ]);
            }
        }

        // Foreign user's conversation must never appear
        Conversation::factory()->for($foreignSite)->create([
            'page_title' => 'Secret Foreign Thread',
        ]);

        // Page 1 with per_page=25
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['per_page' => 25]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Conversations/Index')
                ->where('conversations.total', 60)
                ->where('conversations.per_page', 25)
                ->where('conversations.last_page', 3)
                ->has('conversations.data', 25)
                ->where('conversations.data.0.messages_count', 2)
                ->where('conversations.data.0.preview_question', 'Visitor question #60')
                ->where('conversations.data.0.lead_email', 'lead60@example.com')
                ->where('conversations.data.0.lead_name', 'Lead 60')
                ->missing('conversations.data.0.messages')
                ->where('counts.all', 60)
                ->where('counts.unanswered', 20)
                ->where('counts.answered', 40)
                ->where('counts.leads', 12)
                ->has('siteOptions', 2)
            );

        // Page 3 has remaining 10 items (proving > 50 rows accessible)
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['per_page' => 25, 'page' => 3]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.current_page', 3)
                ->has('conversations.data', 10)
            );

        // Filtering by foreign site_id returns 0 rows
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['site_id' => $foreignSite->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 0)
                ->where('counts.all', 0)
            );
    }

    public function test_search_category_device_and_sorting_work_on_global_and_per_site_inboxes(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create(['name' => 'Docs Portal']);

        $convA = Conversation::factory()->for($site)->create([
            'page_title' => 'Billing FAQ',
            'page_url' => 'https://docs.test/billing',
            'country_code' => 'GB',
            'device_type' => 'desktop',
            'has_unanswered' => false,
            'has_lead' => false,
            'last_message_at' => now()->subHours(5),
        ]);
        Message::factory()->for($convA)->create(['role' => 'user', 'content' => 'Where is my VAT invoice?']);

        $convB = Conversation::factory()->for($site)->create([
            'page_title' => 'Enterprise Pricing',
            'page_url' => 'https://docs.test/enterprise',
            'country_code' => 'US',
            'device_type' => 'mobile',
            'has_unanswered' => true,
            'has_lead' => true,
            'last_message_at' => now()->subHours(1),
        ]);
        Message::factory()->for($convB)->count(4)->create(['role' => 'user', 'content' => 'Need custom SLA']);
        Lead::factory()->for($site)->for($convB)->create([
            'visitor_name' => 'Dana Enterprise',
            'visitor_email' => 'dana@enterprise.io',
        ]);

        // Search by message content
        $this->actingAs($owner)
            ->get(route('author.sites.conversations', ['site' => $site->id, 'q' => 'VAT invoice']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $convA->id)
            );

        // Search by lead email
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['q' => 'dana@enterprise.io']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $convB->id)
            );

        // Category = answered
        $this->actingAs($owner)
            ->get(route('author.sites.conversations', ['site' => $site->id, 'category' => 'answered']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $convA->id)
                ->where('counts.answered', 1)
                ->where('counts.unanswered', 1)
            );

        // Filter by device = mobile
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['device' => 'mobile']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $convB->id)
            );

        // Sort by messages desc -> convB (4 msgs) first; sort oldest -> convA first
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['sort' => 'messages', 'dir' => 'desc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.data.0.id', $convB->id)
            );

        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.data.0.id', $convA->id)
            );
    }

    public function test_show_resolve_destroy_and_csv_export_with_activity_logs_and_user_isolation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $site = Site::factory()->for($owner)->create(['name' => 'ShopNova']);
        $conv = Conversation::factory()->for($site)->create([
            'page_title' => 'Checkout Help',
            'page_url' => 'https://shopnova.test/checkout',
            'has_unanswered' => true,
            'has_lead' => true,
            'country_code' => 'US',
            'device_type' => 'desktop',
            'os_name' => 'macOS',
            'browser_name' => 'Chrome',
            'language' => 'en-US',
            'referrer_url' => 'https://www.google.com/',
        ]);

        Message::factory()->for($conv)->create([
            'role' => 'user',
            'content' => 'Do you accept Apple Pay?',
            'unanswered' => false,
        ]);
        $unansweredMsg = Message::factory()->for($conv)->create([
            'role' => 'assistant',
            'content' => 'I could not confirm that.',
            'unanswered' => true,
        ]);
        Lead::factory()->for($site)->for($conv)->create([
            'visitor_name' => 'Alex Rivera',
            'visitor_email' => 'alex@visitor.test',
            'ai_summary' => 'Asked about Apple Pay at checkout.',
        ]);

        // Cross-user isolation -> 403
        $this->actingAs($intruder)->getJson(route('author.conversations.show', $conv))->assertForbidden();
        $this->actingAs($intruder)->patchJson(route('author.conversations.resolve', $conv))->assertForbidden();
        $this->actingAs($intruder)->deleteJson(route('author.conversations.destroy', $conv))->assertForbidden();

        // Owner lazy-load show
        $this->actingAs($owner)
            ->getJson(route('author.conversations.show', $conv))
            ->assertOk()
            ->assertJsonPath('conversation.id', $conv->id)
            ->assertJsonCount(2, 'conversation.messages')
            ->assertJsonCount(1, 'conversation.leads')
            ->assertJsonPath('conversation.site.name', 'ShopNova');

        // CSV Export (owner gets row; intruder gets header only)
        $ownerCsv = $this->actingAs($owner)
            ->get(route('author.conversations.export', ['category' => 'unanswered']));
        $ownerCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $ownerCsv->headers->get('content-type'));
        $csvBody = $ownerCsv->streamedContent();
        $this->assertStringContainsString('id,site,date,status,country,device,os,browser,language,referrer,page_url,messages_count,first_question,lead_name,lead_email,ai_summary', $csvBody);
        $this->assertStringContainsString('ShopNova', $csvBody);
        $this->assertStringContainsString('Do you accept Apple Pay?', $csvBody);
        $this->assertStringContainsString('alex@visitor.test', $csvBody);

        $intruderCsv = $this->actingAs($intruder)
            ->get(route('author.conversations.export'))
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('alex@visitor.test', $intruderCsv);

        // Resolve conversation
        $this->actingAs($owner)
            ->patchJson(route('author.conversations.resolve', $conv))
            ->assertOk()
            ->assertJsonPath('conversation.has_unanswered', false)
            ->assertJsonPath('resolved_messages', 1);

        $this->assertFalse($conv->fresh()->has_unanswered);
        $this->assertFalse($unansweredMsg->fresh()->unanswered);
        $this->assertTrue(
            AccountActivity::where('user_id', $owner->id)
                ->where('event', 'conversation.resolved')
                ->exists()
        );

        // Delete conversation
        $this->actingAs($owner)
            ->deleteJson(route('author.conversations.destroy', $conv))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_id', $conv->id);

        $this->assertDatabaseMissing('conversations', ['id' => $conv->id]);
        $this->assertTrue(
            AccountActivity::where('user_id', $owner->id)
                ->where('event', 'conversation.deleted')
                ->exists()
        );
    }

    public function test_inbox_returns_searches_and_exports_prechat_visitor_identity(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create(['name' => 'NovaCloud']);

        $prechatConv = Conversation::factory()->for($site)->create([
            'visitor_name' => 'Noam Levi',
            'visitor_email' => 'noam@novacloud.io',
            'has_lead' => true,
            'has_unanswered' => false,
            'last_message_at' => now()->subMinutes(5),
        ]);
        Message::factory()->for($prechatConv)->create([
            'role' => 'user',
            'content' => 'Do you have SOC2 compliance?',
        ]);

        $leadFallbackConv = Conversation::factory()->for($site)->create([
            'visitor_name' => null,
            'visitor_email' => null,
            'has_lead' => true,
            'has_unanswered' => true,
            'last_message_at' => now()->subMinutes(10),
        ]);
        Lead::factory()->for($site)->for($leadFallbackConv)->create([
            'visitor_name' => 'Fallback Lead',
            'visitor_email' => 'fallback@example.org',
        ]);

        // Search by pre-chat visitor_name
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['q' => 'Noam Levi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $prechatConv->id)
                ->where('conversations.data.0.visitor_name', 'Noam Levi')
                ->where('conversations.data.0.visitor_email', 'noam@novacloud.io')
            );

        // Search by pre-chat visitor_email
        $this->actingAs($owner)
            ->get(route('author.conversations.index', ['q' => 'noam@novacloud.io']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversations.total', 1)
                ->where('conversations.data.0.id', $prechatConv->id)
            );

        // CSV includes visitor_name & visitor_email with fallback to lead name/email
        $csv = $this->actingAs($owner)
            ->get(route('author.conversations.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('visitor_name,visitor_email', $csv);
        $this->assertStringContainsString('Noam Levi', $csv);
        $this->assertStringContainsString('noam@novacloud.io', $csv);
        $this->assertStringContainsString('Fallback Lead', $csv);
        $this->assertStringContainsString('fallback@example.org', $csv);
    }

    public function test_owner_can_create_update_and_delete_conversation_notes_with_isolation(): void
    {
        $owner = User::factory()->create(['name' => 'Site Owner']);
        $intruder = User::factory()->create();

        $site = Site::factory()->for($owner)->create(['name' => 'SupportHub']);
        $conv = Conversation::factory()->for($site)->create([
            'page_title' => 'Refund Request',
            'handoff_clicks_count' => 2,
        ]);

        // Intruder cannot add notes
        $this->actingAs($intruder)
            ->postJson(route('author.conversations.notes.store', $conv), [
                'body' => 'Unauthorized note',
            ])
            ->assertForbidden();

        // Owner adds a private note
        $created = $this->actingAs($owner)
            ->postJson(route('author.conversations.notes.store', $conv), [
                'body' => 'Replied via Gmail and issued refund.',
            ])
            ->assertCreated()
            ->assertJsonPath('note.body', 'Replied via Gmail and issued refund.')
            ->assertJsonPath('note.user.name', 'Site Owner');

        $noteId = $created->json('note.id');

        // Conversation detail returns notes + handoff_clicks_count
        $this->actingAs($owner)
            ->getJson(route('author.conversations.show', $conv))
            ->assertOk()
            ->assertJsonPath('conversation.handoff_clicks_count', 2)
            ->assertJsonCount(1, 'conversation.notes')
            ->assertJsonPath('conversation.notes.0.id', $noteId);

        // Owner edits the note
        $this->actingAs($owner)
            ->patchJson(route('author.conversations.notes.update', [$conv, $noteId]), [
                'body' => 'Replied via Gmail — customer confirmed refund received.',
            ])
            ->assertOk()
            ->assertJsonPath('note.body', 'Replied via Gmail — customer confirmed refund received.');

        // Owner deletes the note
        $this->actingAs($owner)
            ->deleteJson(route('author.conversations.notes.destroy', [$conv, $noteId]))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('conversation_notes', ['id' => $noteId]);
    }
}
