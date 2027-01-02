<?php

namespace Tests\Feature\Author;

use App\Models\KnowledgePage;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SiteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_owner_can_draft_welcome_content_without_publishing_or_spending_replies(): void
    {
        config(['helpkiwi.llm.api_key' => 'test-key', 'helpkiwi.llm.api_mode' => 'responses']);
        $owner = User::factory()->create(['plan' => 'free']);
        $site = Site::factory()->for($owner)->create();
        KnowledgePage::factory()->for($site)->create(['enabled' => true, 'markdown_content' => 'Publish ZIP packages for free.']);
        $questions = ['How do I publish?', 'Is hosting free?', 'Can I upload a ZIP?'];
        Http::fakeSequence()
            ->push(['output_text' => json_encode(['starter_questions' => $questions])])
            ->push(['output_text' => '{"greeting":"Welcome! Need help publishing?"}']);

        $url = route('author.sites.designer.generate', $site);
        $this->actingAs($owner)->postJson($url, ['field' => 'starter_questions'])
            ->assertOk()->assertExactJson(['starter_questions' => $questions]);
        $this->postJson($url, ['field' => 'greeting'])
            ->assertOk()->assertExactJson(['greeting' => 'Welcome! Need help publishing?']);

        Http::assertSent(fn ($request) => str_contains($request['input'][0]['content'], 'Publish ZIP packages for free.'));
        $this->assertSame($site->widget_settings, $site->fresh()->widget_settings);
        $this->assertDatabaseCount('usage_monthly', 0);
    }

    public function test_welcome_generation_requires_ownership_and_enabled_knowledge_and_rejects_invalid_drafts(): void
    {
        config(['helpkiwi.llm.api_key' => 'test-key', 'helpkiwi.llm.api_mode' => 'responses']);
        Http::fake(['*' => Http::response(['output_text' => '{"starter_questions":["Same?","Same?","Other?"]}'])]);
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create();
        $page = KnowledgePage::factory()->for($site)->create(['enabled' => false, 'markdown_content' => 'Example']);
        $url = route('author.sites.designer.generate', $site);
        $payload = ['field' => 'starter_questions'];

        $this->actingAs(User::factory()->create())->postJson($url, $payload)->assertForbidden();
        $this->actingAs($owner)->postJson($url, $payload)->assertUnprocessable();
        Http::assertNothingSent();
        $page->update(['enabled' => true]);
        $this->postJson($url, $payload)->assertStatus(502);
        Http::assertSentCount(1);
    }

    public function test_dashboard_redirects_to_author_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('author.dashboard'));

        $this->actingAs($user)
            ->get('/author/dashboard')
            ->assertOk();
    }

    public function test_guests_cannot_access_author_sites(): void
    {
        $this->get('/author/sites')->assertRedirect('/login');
        $this->post('/author/sites', [
            'name' => 'Test',
            'primary_url' => 'https://example.com',
        ])->assertRedirect('/login');
    }

    public function test_user_can_create_view_update_and_delete_a_site(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->post('/author/sites', [
            'name' => 'Acme Docs',
            'primary_url' => 'https://Docs.Example.COM/getting-started',
        ]);

        $site = Site::first();
        $this->assertNotNull($site);
        $createResponse->assertRedirect(route('author.sites.show', $site));

        $this->assertSame($user->id, $site->user_id);
        $this->assertMatchesRegularExpression('/^hk_[a-z0-9]{24}$/', $site->site_key);
        $this->assertSame(['docs.example.com'], $site->allowed_domains);
        $this->assertSame($user->email, $site->handoff_email);
        $this->assertSame('active', $site->status);
        $this->assertSame('bottom-right', $site->widget_settings['position']);

        $this->actingAs($user)
            ->get(route('author.sites.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('author.sites.show', $site))
            ->assertOk();

        $this->actingAs($user)
            ->patch(route('author.sites.update', $site), [
                'name' => 'Acme Support',
                'primary_url' => 'https://support.example.com',
                'status' => 'paused',
                'handoff_email' => 'help@example.com',
            ])
            ->assertRedirect(route('author.sites.show', $site));

        $site->refresh();
        $this->assertSame('Acme Support', $site->name);
        $this->assertSame('https://support.example.com', $site->primary_url);
        $this->assertSame('paused', $site->status);
        $this->assertSame('help@example.com', $site->handoff_email);

        $this->actingAs($user)
            ->delete(route('author.sites.destroy', $site))
            ->assertRedirect(route('author.sites.index'));

        $this->assertDatabaseMissing('sites', ['id' => $site->id]);
    }

    public function test_user_can_regenerate_site_key(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create();
        $originalKey = $site->site_key;

        $this->actingAs($user)
            ->post(route('author.sites.regenerate-key', $site))
            ->assertRedirect(route('author.sites.show', $site));

        $site->refresh();
        $this->assertNotSame($originalKey, $site->site_key);
        $this->assertMatchesRegularExpression('/^hk_[a-z0-9]{24}$/', $site->site_key);
    }

    public function test_allowed_domains_are_normalized_deduplicated_and_validated(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create();

        $this->actingAs($user)
            ->patch(route('author.sites.allowed-domains', $site), [
                'allowed_domains' => [
                    'https://Example.COM/pricing?ref=1',
                    '  WWW.Example.com.:8443/docs  ',
                    'example.com',
                    'http://localhost:3000/app',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('author.sites.show', $site));

        $this->assertSame(
            ['example.com', 'www.example.com', 'localhost'],
            $site->refresh()->allowed_domains
        );

        $this->actingAs($user)
            ->patch(route('author.sites.allowed-domains', $site), [
                'allowed_domains' => "Blog.Example.com/post\nshop.example.com., blog.example.com",
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['blog.example.com', 'shop.example.com'],
            $site->refresh()->allowed_domains
        );

        $this->actingAs($user)
            ->from(route('author.sites.show', $site))
            ->patch(route('author.sites.allowed-domains', $site), [
                'allowed_domains' => ['not a valid domain!!!'],
            ])
            ->assertSessionHasErrors('allowed_domains');
    }

    public function test_user_can_update_widget_settings(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create();

        $this->actingAs($user)
            ->patch(route('author.sites.widget-settings', $site), [
                'position' => 'bottom-left',
                'accent_color' => '#10B981',
                'theme' => 'dark',
                'greeting' => 'Welcome to Acme!',
                'starter_questions' => ['What is your pricing?', 'How do I get started?'],
                'tone' => 'concise',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('author.sites.show', $site));

        $settings = $site->refresh()->widget_settings;
        $this->assertSame('bottom-left', $settings['position']);
        $this->assertSame('#10B981', $settings['accent_color']);
        $this->assertSame('dark', $settings['theme']);
        $this->assertSame('Welcome to Acme!', $settings['greeting']);
        $this->assertSame(['What is your pricing?', 'How do I get started?'], $settings['starter_questions']);
        $this->assertSame('concise', $settings['tone']);
    }

    public function test_user_can_update_and_validate_prechat_visitor_identity_settings(): void
    {
        $user = User::factory()->create();
        $site = Site::factory()->for($user)->create();

        $this->actingAs($user)
            ->patch(route('author.sites.widget-settings', $site), [
                'collect_visitor_name' => 'optional',
                'collect_visitor_email' => 'required',
                'prechat_intro' => 'Tell us who we are chatting with!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('author.sites.show', $site));

        $settings = $site->refresh()->widget_settings;
        $this->assertSame('optional', $settings['collect_visitor_name']);
        $this->assertSame('required', $settings['collect_visitor_email']);
        $this->assertSame('Tell us who we are chatting with!', $settings['prechat_intro']);

        $this->actingAs($user)
            ->from(route('author.sites.designer', $site))
            ->patch(route('author.sites.widget-settings', $site), [
                'collect_visitor_name' => 'invalid-mode',
                'collect_visitor_email' => 'bogus',
            ])
            ->assertSessionHasErrors(['collect_visitor_name', 'collect_visitor_email']);
    }

    public function test_users_cannot_access_or_modify_another_users_site(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        $this->actingAs($otherUser)->get(route('author.sites.show', $site))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('author.sites.update', $site), [
            'name' => 'Hijacked',
            'primary_url' => 'https://evil.example.com',
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('author.sites.destroy', $site))->assertForbidden();
        $this->actingAs($otherUser)->post(route('author.sites.regenerate-key', $site))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('author.sites.widget-settings', $site), [
            'theme' => 'dark',
        ])->assertForbidden();
        $this->actingAs($otherUser)->patch(route('author.sites.allowed-domains', $site), [
            'allowed_domains' => ['evil.example.com'],
        ])->assertForbidden();

        $this->assertDatabaseHas('sites', ['id' => $site->id, 'name' => $site->name]);
    }

    public function test_free_plan_enforces_one_site_limit(): void
    {
        $user = User::factory()->plan('free')->create();

        $this->actingAs($user)->post('/author/sites', [
            'name' => 'Site 1',
            'primary_url' => 'https://one.example.com',
        ])->assertRedirect();

        $this->actingAs($user)->post('/author/sites', [
            'name' => 'Site 2',
            'primary_url' => 'https://two.example.com',
        ])->assertForbidden();

        $this->assertSame(1, $user->sites()->count());
    }

    public function test_starter_plan_enforces_one_site_limit(): void
    {
        $user = User::factory()->starter()->create();

        $this->actingAs($user)->post('/author/sites', [
            'name' => 'Site 1',
            'primary_url' => 'https://starter1.example.com',
        ])->assertRedirect();

        $this->actingAs($user)->post('/author/sites', [
            'name' => 'Site 2',
            'primary_url' => 'https://starter2.example.com',
        ])->assertForbidden();

        $this->assertSame(1, $user->sites()->count());
    }

    public function test_pro_plan_allows_five_sites_and_blocks_sixth(): void
    {
        $user = User::factory()->pro()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($user)->post('/author/sites', [
                'name' => "Pro Site {$i}",
                'primary_url' => "https://pro{$i}.example.com",
            ])->assertRedirect();
        }

        $this->actingAs($user)->post('/author/sites', [
            'name' => 'Pro Site 6',
            'primary_url' => 'https://pro6.example.com',
        ])->assertForbidden();

        $this->assertSame(5, $user->sites()->count());
    }
}
