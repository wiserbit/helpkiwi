<?php

namespace Tests\Feature\Author;

use App\Models\Conversation;
use App\Models\KnowledgePage;
use App\Models\KnowledgeSnippet;
use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_access_all_site_subpages(): void
    {
        $owner = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        KnowledgePage::factory()->for($site)->create([
            'title' => 'Pricing Page',
            'enabled' => true,
        ]);

        KnowledgeSnippet::factory()->for($site)->create([
            'question' => 'Support hours?',
            'answer' => 'Mon-Fri 9am-5pm EST.',
        ]);

        $conv = Conversation::factory()->for($site)->create([
            'has_unanswered' => true,
            'has_lead' => true,
        ]);

        Lead::factory()->for($site)->for($conv)->create([
            'visitor_email' => 'lead@example.com',
        ]);

        $this->actingAs($owner)
            ->get(route('author.sites.knowledge', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Knowledge')
                ->has('pages', 1)
                ->has('snippets', 1)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.designer', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Designer')
                ->where('site.id', $site->id)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.conversations', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Conversations')
                ->has('conversations.data', 1)
                ->where('counts.all', 1)
                ->where('counts.answered', 0)
                ->where('counts.unanswered', 1)
                ->where('counts.leads', 1)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.conversations', ['site' => $site->id, 'filter' => 'unanswered']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Conversations')
                ->where('filter', 'unanswered')
                ->where('filters.category', 'unanswered')
                ->has('conversations.data', 1)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.embed', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Embed')
                ->where('site.site_key', $site->site_key)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.schedule', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Schedule')
                ->where('site.id', $site->id)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.security', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Security')
                ->where('site.site_key', $site->site_key)
            );

        $this->actingAs($owner)
            ->get(route('author.sites.advanced', $site))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Sites/Advanced')
                ->where('site.id', $site->id)
            );
    }

    public function test_other_users_cannot_access_site_subpages(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $site = Site::factory()->for($owner)->create();

        $this->actingAs($intruder)->get(route('author.sites.knowledge', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.designer', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.conversations', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.embed', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.schedule', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.security', $site))->assertForbidden();
        $this->actingAs($intruder)->get(route('author.sites.advanced', $site))->assertForbidden();
    }
}
