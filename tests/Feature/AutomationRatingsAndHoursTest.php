<?php

namespace Tests\Feature;

use App\Jobs\CrawlSiteJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AutomationRatingsAndHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_scheduled_crawls_only_dispatches_due_active_pro_sites(): void
    {
        Queue::fake();

        $proUser = User::factory()->create(['plan' => 'pro']);
        $freeUser = User::factory()->create(['plan' => 'free']);

        $dueProSite = Site::create([
            'user_id' => $proUser->id,
            'name' => 'Due Pro Site',
            'primary_url' => 'https://due-pro.example.com',
            'status' => 'active',
            'recrawl_schedule' => 'daily',
            'next_recrawl_at' => now()->subMinutes(10),
        ]);

        $futureProSite = Site::create([
            'user_id' => $proUser->id,
            'name' => 'Future Pro Site',
            'primary_url' => 'https://future-pro.example.com',
            'status' => 'active',
            'recrawl_schedule' => 'weekly',
            'next_recrawl_at' => now()->addDays(2),
        ]);

        $pausedProSite = Site::create([
            'user_id' => $proUser->id,
            'name' => 'Paused Pro Site',
            'primary_url' => 'https://paused-pro.example.com',
            'status' => 'paused',
            'recrawl_schedule' => 'daily',
            'next_recrawl_at' => now()->subHour(),
        ]);

        $dueFreeSite = Site::create([
            'user_id' => $freeUser->id,
            'name' => 'Due Free Site',
            'primary_url' => 'https://due-free.example.com',
            'status' => 'active',
            'recrawl_schedule' => 'daily',
            'next_recrawl_at' => now()->subHour(),
        ]);

        $this->artisan('sites:dispatch-scheduled-crawls')
            ->expectsOutput('Dispatched 1 scheduled crawl(s).')
            ->assertExitCode(0);

        Queue::assertPushed(CrawlSiteJob::class, 1);
        Queue::assertPushed(CrawlSiteJob::class, fn (CrawlSiteJob $job) => $job->site->id === $dueProSite->id);

        $dueProSite->refresh();
        $this->assertTrue($dueProSite->next_recrawl_at->isFuture());
        $this->assertTrue($futureProSite->fresh()->next_recrawl_at->isFuture());
        $this->assertTrue($pausedProSite->fresh()->next_recrawl_at->isPast());
        $this->assertTrue($dueFreeSite->fresh()->next_recrawl_at->isPast());
    }

    public function test_schedule_update_is_plan_gated_and_logs_activity(): void
    {
        $freeUser = User::factory()->create(['plan' => 'free']);
        $freeSite = Site::create([
            'user_id' => $freeUser->id,
            'name' => 'Free Site',
            'primary_url' => 'https://free.example.com',
        ]);

        $this->actingAs($freeUser)
            ->patchJson(route('author.sites.schedule.update', $freeSite), [
                'recrawl_schedule' => 'weekly',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recrawl_schedule']);

        $proUser = User::factory()->create(['plan' => 'pro']);
        $proSite = Site::create([
            'user_id' => $proUser->id,
            'name' => 'Pro Site',
            'primary_url' => 'https://pro.example.com',
        ]);

        $this->actingAs($proUser)
            ->patchJson(route('author.sites.schedule.update', $proSite), [
                'recrawl_schedule' => 'weekly',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('recrawl_schedule', 'weekly');

        $proSite->refresh();
        $this->assertSame('weekly', $proSite->recrawl_schedule);
        $this->assertNotNull($proSite->next_recrawl_at);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $proUser->id,
            'site_id' => $proSite->id,
            'event' => 'kb.schedule_updated',
        ]);

        // Switching back to manual clears next_recrawl_at
        $this->actingAs($proUser)
            ->patchJson(route('author.sites.schedule.update', $proSite), [
                'recrawl_schedule' => 'manual',
            ])
            ->assertOk()
            ->assertJsonPath('next_recrawl_at', null);

        $this->assertNull($proSite->fresh()->next_recrawl_at);
    }

    public function test_widget_rate_message_endpoint_enforces_origin_and_saves_rating(): void
    {
        $user = User::factory()->create();
        $site = Site::create([
            'user_id' => $user->id,
            'name' => 'Rated Site',
            'primary_url' => 'https://rated.example.com',
            'allowed_domains' => ['rated.example.com'],
        ]);
        $otherSite = Site::create([
            'user_id' => $user->id,
            'name' => 'Other Site',
            'primary_url' => 'https://other.example.com',
            'allowed_domains' => ['other.example.com'],
        ]);

        $conv = Conversation::create([
            'site_id' => $site->id,
            'visitor_session_id' => 'sess-rate',
            'last_message_at' => now(),
        ]);
        $userMsg = Message::create([
            'conversation_id' => $conv->id,
            'role' => 'user',
            'content' => 'Hello?',
        ]);
        $botMsg = Message::create([
            'conversation_id' => $conv->id,
            'role' => 'assistant',
            'content' => 'Hi! How can I help?',
        ]);

        // Disallowed origin -> 403
        $this->postJson(
            route('api.widget.messages.rate', [$site->site_key, $botMsg->id]),
            ['rating' => 1],
            ['Origin' => 'https://evil.example.org']
        )->assertStatus(403);

        // Invalid rating value -> 422
        $this->postJson(
            route('api.widget.messages.rate', [$site->site_key, $botMsg->id]),
            ['rating' => 5],
            ['Origin' => 'https://rated.example.com']
        )->assertStatus(422);

        // Rating a user message -> 404
        $this->postJson(
            route('api.widget.messages.rate', [$site->site_key, $userMsg->id]),
            ['rating' => 1],
            ['Origin' => 'https://rated.example.com']
        )->assertStatus(404);

        // Rating message from another site -> 404
        $this->postJson(
            route('api.widget.messages.rate', [$otherSite->site_key, $botMsg->id]),
            ['rating' => 1],
            ['Origin' => 'https://other.example.com']
        )->assertStatus(404);

        // Valid thumbs up -> 200
        $this->postJson(
            route('api.widget.messages.rate', [$site->site_key, $botMsg->id]),
            ['rating' => 1],
            ['Origin' => 'https://rated.example.com']
        )
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message_id' => $botMsg->id,
                'rating' => 1,
            ]);

        $botMsg->refresh();
        $this->assertSame(1, $botMsg->rating);
        $this->assertNotNull($botMsg->rated_at);

        // Can update rating to thumbs down -> 200
        $this->postJson(
            route('api.widget.messages.rate', [$site->site_key, $botMsg->id]),
            ['rating' => -1],
            ['Origin' => 'https://rated.example.com']
        )
            ->assertOk()
            ->assertJson(['ok' => true, 'rating' => -1]);

        $this->assertSame(-1, $botMsg->fresh()->rating);
    }

    public function test_business_hours_update_and_widget_config_exposure(): void
    {
        $user = User::factory()->create();
        $site = Site::create([
            'user_id' => $user->id,
            'name' => 'Hours Site',
            'primary_url' => 'https://hours.example.com',
            'allowed_domains' => ['hours.example.com'],
        ]);

        $payload = [
            'enabled' => true,
            'timezone' => 'UTC',
            'days' => [
                'mon' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'tue' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'wed' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'thu' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'fri' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'sat' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
                'sun' => ['open' => true, 'start' => '00:00', 'end' => '23:59'],
            ],
            'online_message' => 'Team is online 24/7!',
            'offline_message' => 'Team is offline.',
        ];

        $this->actingAs($user)
            ->patchJson(route('author.sites.business-hours.update', $site), $payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('business_hours.enabled', true)
            ->assertJsonPath('status.is_online', true)
            ->assertJsonPath('status.status_message', 'Team is online 24/7!');

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'site_id' => $site->id,
            'event' => 'site.business_hours_updated',
        ]);

        // Widget config exposes evaluated business_hours
        $this->getJson(
            route('api.widget.config', $site->site_key),
            ['Origin' => 'https://hours.example.com']
        )
            ->assertOk()
            ->assertJsonPath('business_hours.enabled', true)
            ->assertJsonPath('business_hours.is_online', true)
            ->assertJsonPath('business_hours.status_message', 'Team is online 24/7!');
    }
}
