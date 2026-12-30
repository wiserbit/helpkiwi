<?php

namespace Tests\Feature\Admin;

use App\Jobs\CrawlSiteJob;
use App\Models\AiSetting;
use App\Models\Site;
use App\Models\User;
use App\Services\LlmProviderService;
use App\Services\SsrfUrlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_on_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/ai-settings')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/sites')->assertRedirect('/login');
        $this->get('/admin/queues')->assertRedirect('/login');
    }

    public function test_non_admin_users_receive_403_across_all_admin_endpoints(): void
    {
        $member = User::factory()->create(['is_admin' => false]);
        $site = Site::factory()->for($member)->create();

        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->actingAs($member)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($member)->get('/admin/ai-settings')->assertForbidden();
        $this->actingAs($member)->patch('/admin/ai-settings', ['model' => 'gpt-6-luna'])->assertForbidden();
        $this->actingAs($member)->postJson('/admin/ai-settings/test')->assertForbidden();
        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->actingAs($member)->get("/admin/users/{$member->id}")->assertForbidden();
        $this->actingAs($member)->patch("/admin/users/{$member->id}", ['plan' => 'pro', 'is_admin' => true])->assertForbidden();
        $this->actingAs($member)->get('/admin/sites')->assertForbidden();
        $this->actingAs($member)->patch("/admin/sites/{$site->id}/status", ['status' => 'paused'])->assertForbidden();
        $this->actingAs($member)->get('/admin/queues')->assertForbidden();
    }

    public function test_admin_can_access_all_five_admin_sections_and_never_sees_raw_api_key(): void
    {
        config([
            'helpkiwi.llm.api_key' => 'sk-super-secret-do-not-expose',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);
        Site::factory()->for($member)->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $aiResponse = $this->actingAs($admin)->get('/admin/ai-settings')->assertOk();
        $this->assertStringNotContainsString('sk-super-secret-do-not-expose', $aiResponse->getContent());

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get("/admin/users/{$member->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/sites')->assertOk();
        $this->actingAs($admin)->get('/admin/queues')->assertOk();
    }

    public function test_updating_ai_settings_immediately_changes_model_used_by_llm_provider_service(): void
    {
        config([
            'helpkiwi.llm.api_key' => 'sk-test-live-key',
            'helpkiwi.llm.base_url' => 'https://llm.test/v1',
            'helpkiwi.llm.model' => 'gpt-4o-mini',
            'helpkiwi.llm.api_mode' => 'chat_completions',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $site = Site::factory()->for($admin)->create();

        $this->actingAs($admin)
            ->patch('/admin/ai-settings', [
                'model' => 'gpt-6-luna',
                'api_mode' => 'responses',
                'base_url' => 'https://luna.test/v1',
                'prompt_caching' => true,
                'max_output_tokens' => 900,
                'temperature' => 0.15,
            ])
            ->assertRedirect(route('admin.ai-settings.index'));

        $saved = AiSetting::query()->first();
        $this->assertNotNull($saved);
        $this->assertSame('gpt-6-luna', $saved->model);
        $this->assertSame('responses', $saved->api_mode);
        $this->assertSame($admin->id, $saved->updated_by_user_id);

        Http::fake([
            'https://luna.test/v1/responses' => Http::response([
                'status' => 'completed',
                'output' => [
                    ['type' => 'reasoning', 'summary' => []],
                    [
                        'type' => 'message',
                        'content' => [
                            ['type' => 'output_text', 'text' => 'Answered by Luna 6!'],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 310,
                    'output_tokens' => 14,
                ],
            ], 200),
        ]);

        $llm = app(LlmProviderService::class);
        $result = $llm->chatForSite($site, 'Hello Luna');

        $this->assertSame('Answered by Luna 6!', $result['reply']);
        $this->assertFalse($result['unanswered']);
        $this->assertSame(310, $result['prompt_tokens']);
        $this->assertSame(14, $result['completion_tokens']);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://luna.test/v1/responses'
                && ($data['model'] ?? null) === 'gpt-6-luna'
                && ($data['max_output_tokens'] ?? null) === 900;
        });
    }

    public function test_admin_ai_settings_test_connection_endpoint(): void
    {
        config([
            'helpkiwi.llm.api_key' => 'sk-test-key',
            'helpkiwi.llm.base_url' => 'https://luna.test/v1',
            'helpkiwi.llm.model' => 'gpt-6-luna',
            'helpkiwi.llm.api_mode' => 'responses',
        ]);

        Http::fake([
            'https://luna.test/v1/responses' => Http::response([
                'status' => 'completed',
                'output_text' => 'OK',
                'usage' => ['input_tokens' => 12, 'output_tokens' => 2],
            ], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->postJson('/admin/ai-settings/test', [
                'model' => 'gpt-6-luna',
                'api_mode' => 'responses',
                'base_url' => 'https://luna.test/v1',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'model' => 'gpt-6-luna',
                'api_mode' => 'responses',
                'reply' => 'OK',
                'error' => null,
            ]);
    }

    public function test_admin_cannot_self_demote_but_can_update_other_users(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'plan' => 'starter']);
        $member = User::factory()->create(['is_admin' => false, 'plan' => 'free']);

        // Self-demotion blocked
        $this->actingAs($admin)
            ->patch("/admin/users/{$admin->id}", [
                'plan' => 'pro',
                'is_admin' => false,
            ])
            ->assertSessionHasErrors('is_admin');

        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertSame('starter', $admin->fresh()->plan);

        // Updating another user succeeds
        $this->actingAs($admin)
            ->patch("/admin/users/{$member->id}", [
                'plan' => 'pro',
                'is_admin' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('pro', $member->fresh()->plan);
        $this->assertTrue($member->fresh()->is_admin);
    }

    public function test_admin_can_toggle_site_status_and_dispatch_crawl(): void
    {
        Queue::fake();

        $this->app->singleton(SsrfUrlValidator::class, function () {
            return new SsrfUrlValidator(fn (string $host): array => ['93.184.216.34']);
        });

        $admin = User::factory()->create(['is_admin' => true]);
        $site = Site::factory()->for($admin)->create([
            'primary_url' => 'https://example.test',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/sites/{$site->id}/status", ['status' => 'paused'])
            ->assertSessionHasNoErrors();

        $this->assertSame('paused', $site->fresh()->status);

        $this->actingAs($admin)
            ->post("/admin/sites/{$site->id}/crawl")
            ->assertSessionHasNoErrors();

        Queue::assertPushed(CrawlSiteJob::class);
    }

    public function test_admin_can_delete_and_flush_failed_jobs(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $firstId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\CrawlSiteJob']),
            'exception' => 'RuntimeException: Connection timed out',
            'failed_at' => now(),
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\CrawlSiteJob']),
            'exception' => 'RuntimeException: Second error',
            'failed_at' => now(),
        ]);

        $this->assertSame(2, DB::table('failed_jobs')->count());

        $this->actingAs($admin)
            ->delete("/admin/queues/failed/{$firstId}")
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('failed_jobs')->count());

        $this->actingAs($admin)
            ->post('/admin/queues/failed/flush')
            ->assertSessionHasNoErrors();

        $this->assertSame(0, DB::table('failed_jobs')->count());
    }
}
