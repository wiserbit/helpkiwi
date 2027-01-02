<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_local_dashboard_uses_its_own_csrf_cookie_across_localhost_ports(): void
    {
        $this->get('/login')
            ->assertCookie('HELPKIWI-XSRF-TOKEN')
            ->assertCookieMissing('XSRF-TOKEN')
            ->assertSee('name="xsrf-cookie" content="HELPKIWI-XSRF-TOKEN"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_inertia_logout_triggers_full_page_redirect_to_blade_home(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withHeader('X-Inertia', 'true')
            ->post('/logout');

        $this->assertGuest();
        $response->assertStatus(409);
        $response->assertHeader('X-Inertia-Location', '/');
    }

    public function test_expired_csrf_token_redirects_gracefully_instead_of_raw_419(): void
    {
        $user = User::factory()->create();

        // Simulate a 419 TokenMismatch on an Inertia request while still authenticated
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test-csrf-419', function () {
            throw new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.');
        });

        $authResponse = $this->actingAs($user)
            ->from('/author/dashboard')
            ->withHeader('X-Inertia', 'true')
            ->post('/_test-csrf-419');

        $authResponse->assertStatus(303);
        $authResponse->assertRedirect('/author/dashboard');
        $authResponse->assertSessionHas('status');

        // Simulate a 419 when login session also expired (guest Inertia request)
        auth()->logout();
        $guestResponse = $this->withHeader('X-Inertia', 'true')
            ->post('/_test-csrf-419');

        $guestResponse->assertStatus(409);
        $guestResponse->assertHeader('X-Inertia-Location', route('login'));
    }
}
