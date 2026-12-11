<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OAuthCallbackStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sso.client_id' => 'test-client-id',
            'services.sso.client_secret' => 'test-client-secret',
            'services.sso.redirect_uri' => 'http://localhost/auth/callback',
            'services.sso.portal_url' => 'http://portal.test',
        ]);

        Role::firstOrCreate(['name' => 'Daily Worker']);
    }

    public function test_login_redirect_uses_configured_portal_url(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect();
        $this->assertStringStartsWith(
            'http://portal.test/oauth/authorize?',
            $response->headers->get('Location')
        );
    }

    public function test_login_redirect_fails_closed_when_configuration_is_missing(): void
    {
        config(['services.sso.portal_url' => null]);

        $response = $this->get('/login');

        $response->assertStatus(503);
    }

    public function test_callback_fails_closed_when_configuration_is_missing(): void
    {
        config(['services.sso.portal_url' => null]);

        Http::fake();

        $response = $this->withSession(['state' => 'valid-state'])
            ->get('/auth/callback?code=valid-code&state=valid-state');

        $response->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_logout_redirects_to_configured_portal_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('http://portal.test/logout');
        $this->assertGuest();
    }

    public function test_callback_without_session_state_is_rejected_before_token_exchange(): void
    {
        Http::fake();

        $response = $this->get('/auth/callback?code=valid-code');

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('error');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_with_mismatched_state_is_rejected_before_token_exchange(): void
    {
        Http::fake();

        $response = $this->withSession(['state' => 'expected-state'])
            ->get('/auth/callback?code=valid-code&state=wrong-state');

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('error');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_with_array_state_is_rejected_without_type_error(): void
    {
        Http::fake();

        $response = $this->withSession(['state' => 'expected-state'])
            ->get('/auth/callback?code=valid-code&state[]=wrong-state');

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('error');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_with_matching_state_authenticates_user(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/oauth/token')) {
                return Http::response(['access_token' => 'fake-access-token'], 200);
            }

            if (str_contains($request->url(), '/api/user')) {
                return Http::response([
                    'id' => 98765,
                    'name' => 'SSO User',
                    'email' => 'sso-user@example.test',
                    'password' => 'secret-password',
                    'role' => 'Daily Worker',
                ], 200);
            }

            return Http::response([], 404);
        });

        $response = $this->withSession(['state' => 'valid-state'])
            ->get('/auth/callback?code=valid-code&state=valid-state');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'sso-user@example.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('98765', (string) $user->sso_id);
        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://portal.test/api/oauth/token'));
    }
}
