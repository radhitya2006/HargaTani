<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DirectRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_registration_immediately_opens_the_dashboard_and_can_log_in_again(): void
    {
        Notification::fake();
        foreach (['pembeli', 'petani'] as $role) {
            $email = $role.'@example.test';
            $this->post(route('register.store'), [
                'name' => 'Pengguna '.$role, 'email' => $email, 'role' => $role,
                'password' => 'testing-password', 'password_confirmation' => 'testing-password',
                'email_verification_required' => true,
            ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertAuthenticatedAs($user);
            $this->assertNull($user->email_verified_at);
            $this->get(route($role.'.dashboard'))->assertOk();
            $this->post(route('logout'));
            $this->post(route('login.store'), ['email' => $email, 'password' => 'testing-password'])
                ->assertSessionHasNoErrors()->assertRedirect('/dashboard');
            $this->get(route($role.'.dashboard'))->assertOk();
            $this->post(route('logout'));
        }
        Notification::assertNothingSent();
    }

    public function test_accounts_with_unverified_email_can_log_in_without_codes(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/dashboard');
        $this->get(route('pembeli.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->get('/email/verify')->assertNotFound();
        $this->post('/email/verify-code', ['code' => '123456'])->assertNotFound();
        Notification::assertNothingSent();
    }
}
