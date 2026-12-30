<?php

namespace Tests\Unit;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Site;
use App\Models\User;
use App\Services\KnowledgeGapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeGapServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_clusters_repeated_unanswered_and_thumbs_down_questions_by_site(): void
    {
        $user = User::factory()->create();
        $site = Site::create([
            'user_id' => $user->id,
            'name' => 'Gap Site',
            'primary_url' => 'https://gap.example.com',
        ]);
        $otherSite = Site::create([
            'user_id' => $user->id,
            'name' => 'Other Site',
            'primary_url' => 'https://other.example.com',
        ]);

        // Conversation 1: unanswered refund question
        $conv1 = Conversation::create([
            'site_id' => $site->id,
            'visitor_session_id' => 'sess-1',
            'has_unanswered' => true,
            'last_message_at' => now()->subHours(3),
        ]);
        Message::create(['conversation_id' => $conv1->id, 'role' => 'user', 'content' => 'What is your refund policy?']);
        Message::create(['conversation_id' => $conv1->id, 'role' => 'assistant', 'content' => 'Sorry, I do not know.', 'unanswered' => true]);

        // Conversation 2: same refund question with different casing/punctuation + thumbs down
        $conv2 = Conversation::create([
            'site_id' => $site->id,
            'visitor_session_id' => 'sess-2',
            'has_unanswered' => false,
            'last_message_at' => now()->subHour(),
        ]);
        Message::create(['conversation_id' => $conv2->id, 'role' => 'user', 'content' => '  what is your refund policy!! ']);
        Message::create(['conversation_id' => $conv2->id, 'role' => 'assistant', 'content' => 'Maybe 14 days?', 'unanswered' => false, 'rating' => -1, 'rated_at' => now()]);

        // Conversation 3: different single unanswered question + answered helpful question
        $conv3 = Conversation::create([
            'site_id' => $site->id,
            'visitor_session_id' => 'sess-3',
            'has_unanswered' => true,
            'last_message_at' => now()->subMinutes(10),
        ]);
        Message::create(['conversation_id' => $conv3->id, 'role' => 'user', 'content' => 'Do you support SSO?']);
        Message::create(['conversation_id' => $conv3->id, 'role' => 'assistant', 'content' => 'Not sure.', 'unanswered' => true]);
        Message::create(['conversation_id' => $conv3->id, 'role' => 'user', 'content' => 'Where is pricing?']);
        Message::create(['conversation_id' => $conv3->id, 'role' => 'assistant', 'content' => 'On /pricing.', 'unanswered' => false, 'rating' => 1, 'rated_at' => now()]);

        // Other site's unanswered question (must not leak)
        $otherConv = Conversation::create([
            'site_id' => $otherSite->id,
            'visitor_session_id' => 'sess-other',
            'has_unanswered' => true,
            'last_message_at' => now(),
        ]);
        Message::create(['conversation_id' => $otherConv->id, 'role' => 'user', 'content' => 'Other site secret question?']);
        Message::create(['conversation_id' => $otherConv->id, 'role' => 'assistant', 'content' => 'Nope.', 'unanswered' => true]);

        $service = new KnowledgeGapService();
        $gaps = $service->topGapsForSite($site);

        $this->assertCount(2, $gaps);

        // Top gap should be the refund policy cluster with 2 occurrences (1 unanswered, 1 thumbs down)
        $this->assertSame(2, $gaps[0]['occurrences']);
        $this->assertSame(1, $gaps[0]['unanswered_count']);
        $this->assertSame(1, $gaps[0]['thumbs_down_count']);
        $this->assertContains($gaps[0]['sample_conversation_id'], [$conv1->id, $conv2->id]);

        // Second gap should be SSO
        $this->assertSame('Do you support SSO?', $gaps[1]['question']);
        $this->assertSame(1, $gaps[1]['occurrences']);
        $this->assertSame(1, $gaps[1]['unanswered_count']);
        $this->assertSame(0, $gaps[1]['thumbs_down_count']);
    }
}
