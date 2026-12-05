<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback', 'mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_google_authorization_uses_state_and_only_identity_scopes(): void
    {
        $response = $this->get(route('google.redirect'))->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertSame('accounts.google.com', parse_url($location, PHP_URL_HOST));
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state']);
        $response->assertSessionHas('state', $query['state']);
        $this->assertSame('select_account', $query['prompt']);
        $this->assertStringContainsString('email', $query['scope']);
        $this->assertStringNotContainsString('gmail', $query['scope']);
    }

    public function test_new_google_user_selects_a_public_role_and_cannot_forge_identity_or_admin_access(): void
    {
        $this->googleIdentity('new-sub', 'person@gmail.com');
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('google.complete'));
        $this->assertDatabaseCount('users', 0);
        $this->get(route('google.complete'))->assertOk()->assertSee('person@gmail.com');
        $this->post(route('google.store'), ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->assertDatabaseCount('users', 0);
        $this->post(route('google.store'), ['role' => 'petani', 'email' => 'forged@example.com', 'is_active' => false])
            ->assertRedirect(route('dashboard'));
        $user = User::query()->sole();
        $this->assertSame('person@gmail.com', $user->email);
        $this->assertSame('new-sub', $user->google_id);
        $this->assertSame(Role::Petani, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    public function test_google_with_third_party_email_can_register_without_an_email_code(): void
    {
        $this->googleIdentity('third-party', 'person@example.com');
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('google.complete'));
        $this->post(route('google.store'), ['role' => 'pembeli'])->assertRedirect(route('dashboard'));
        $user = User::query()->sole();
        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get(route('pembeli.dashboard'))->assertOk();
        Notification::assertNothingSent();
    }

    public function test_matching_password_account_is_not_silently_linked_or_logged_in(): void
    {
        $user = User::factory()->create(['email' => 'person@gmail.com']);
        $this->googleIdentity('other-sub', $user->email);
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_linked_google_login_preserves_role_and_inactive_accounts_are_rejected(): void
    {
        $user = User::factory()->create(['google_id' => 'existing', 'email' => 'person@gmail.com', 'role' => Role::Petani]);
        $this->googleIdentity('existing', $user->email, times: 2);
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::Petani, $user->fresh()->role);
        $this->post(route('logout'));
        $user->is_active = false;
        $user->save();
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_invalid_state_unverified_google_identity_and_cancelled_callback_cannot_log_in(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->withSession($this->flow())->get(route('google.callback', ['error' => 'access_denied']))->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_unverified_google_email_is_not_accepted(): void
    {
        $this->googleIdentity('unverified', 'person@gmail.com', verified: false);
        $this->withSession($this->flow())->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_google_signup_and_callback_without_a_login_flow_are_rejected(): void
    {
        $this->withSession(['google.signup' => ['expires_at' => now()->subSecond()->timestamp]])
            ->get(route('google.complete'))->assertRedirect(route('login'));
        $this->post(route('google.store'), ['role' => 'pembeli'])->assertRedirect(route('login'));
        $this->get(route('google.callback'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_link_requires_recent_password_confirmation_and_matching_identity(): void
    {
        $user = User::factory()->create(['email' => 'owner@gmail.com']);
        $this->actingAs($user)->get(route('google.link'))->assertRedirect(route('password.confirm'));
        $this->googleIdentity('owner-sub', $user->email);
        $this->withSession(['google.flow' => ['mode' => 'link', 'user_id' => $user->id]])
            ->get(route('google.callback'))->assertRedirect(route('profile.edit'));
        $this->assertSame('owner-sub', $user->fresh()->google_id);
    }

    public function test_linking_a_different_google_email_does_not_modify_the_account(): void
    {
        $user = User::factory()->create(['email' => 'owner@gmail.com']);
        $this->googleIdentity('wrong-sub', 'other@gmail.com');
        $this->actingAs($user)->withSession(['google.flow' => ['mode' => 'link', 'user_id' => $user->id]])
            ->get(route('google.callback'))->assertRedirect(route('profile.edit'))->assertSessionHasErrors('google');
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_missing_google_credentials_show_an_honest_unavailable_state(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get(route('login'))->assertOk()->assertSee('Login Google belum diaktifkan.');
        $this->get(route('google.redirect'))->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    private function googleIdentity(string $id, string $email, bool $verified = true, int $times = 1): void
    {
        $identity = (new GoogleUser)->setRaw(['sub' => $id, 'email_verified' => $verified])->map([
            'id' => $id, 'email' => $email, 'name' => 'Google Farmer',
        ]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->times($times)->andReturn($identity);
        Socialite::shouldReceive('driver')->with('google')->times($times)->andReturn($provider);
    }

    /** @return array<string, mixed> */
    private function flow(): array
    {
        return ['google.flow' => ['mode' => 'login', 'user_id' => null]];
    }
}
