<?php

namespace Tests\Feature\Author;

use App\Models\Site;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BillingAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_plans_trigger_checkout_stub_and_simulate_plan_switch(): void
    {
        $user = User::factory()->plan('free')->create();

        $this->actingAs($user)
            ->get(route('author.plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Author/Plans')
                ->where('currentPlan', 'free')
                ->where('canSimulate', true)
            );

        $this->actingAs($user)
            ->post(route('author.plans.checkout'), [
                'plan' => 'starter',
                'provider' => 'stripe',
            ])
            ->assertRedirect(route('author.plans.index'))
            ->assertSessionHas('status');

        $this->actingAs($user)
            ->post(route('author.plans.simulate'), [
                'plan' => 'pro',
            ])
            ->assertRedirect(route('author.plans.index'));

        $this->assertSame('pro', $user->fresh()->plan);
    }

    public function test_billing_webhook_placeholders_accept_posts(): void
    {
        $this->postJson('/webhooks/stripe', ['type' => 'checkout.session.completed'])
            ->assertOk()
            ->assertJson(['received' => true, 'provider' => 'stripe']);

        $this->postJson('/webhooks/paypal', ['event_type' => 'BILLING.SUBSCRIPTION.ACTIVATED'])
            ->assertOk()
            ->assertJson(['received' => true, 'provider' => 'paypal']);
    }

    public function test_database_seeder_populates_realistic_demo_account_and_site(): void
    {
        $this->seed(DatabaseSeeder::class);

        $demoUser = User::where('email', 'demo@helpkiwi.com')->first();
        $this->assertNotNull($demoUser);
        $this->assertNotNull($demoUser->email_verified_at);

        $site = Site::where('user_id', $demoUser->id)->first();
        $this->assertNotNull($site);
        $this->assertSame('HelpKiwi Demo', $site->name);
        $this->assertSame(['localhost', '127.0.0.1', 'helpkiwi.com'], $site->allowed_domains);
        $this->assertSame(3, $site->knowledgePages()->count());
        $this->assertSame(3, $site->knowledgeSnippets()->count());
        $this->assertSame(2, $site->conversations()->count());
        $this->assertSame(1, $site->conversations()->where('has_unanswered', true)->count());
        $this->assertSame(1, $site->leads()->count());
        $this->assertNotNull($site->currentMonthUsage());
        $this->assertGreaterThan(0, $site->token_count);
    }
}
