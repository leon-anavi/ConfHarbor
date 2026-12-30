<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_login_with_username_or_email(): void
    {
        Notification::fake();
        $this->post('cfp/register', ['name' => 'Ann', 'username' => 'ann', 'email' => 'Ann@Example.org', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect();
        $user = User::where('email', 'ann@example.org')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        foreach (['ann', 'ann@example.org'] as $login) {
            $this->post('cfp/logout');
            $this->assertGuest();
            $this->post('cfp/login', ['login' => $login, 'password' => 'password123']);
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->user(['username' => 'bob']);
        $this->post('cfp/login', ['login' => 'bob', 'password' => 'nope-nope'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_staff_need_a_verified_email_address(): void
    {
        $this->actingAs($this->user(admin: true, verified: false))->get('cfp/admin/events')->assertRedirect(route('verification.notice'));
        $this->actingAs($this->user())->get('cfp/admin/events')->assertForbidden();
        $this->actingAs($this->user(admin: true))->get('cfp/admin/events')->assertOk();
    }

    public function test_one_account_and_session_serve_the_cfp_and_the_administration(): void
    {
        Notification::fake();
        $admin = $this->user(admin: true);
        $this->event();
        $this->post('cfp/register', ['name' => 'Olga', 'username' => 'olga', 'email' => 'olga@example.org', 'password' => 'password123', 'password_confirmation' => 'password123']);
        $olga = User::where('username', 'olga')->firstOrFail();

        $this->get('cfp/admin/events')->assertForbidden()->assertInertia(fn ($page) => $page->component('Admin/NoAccess', false)->where('email', 'olga@example.org'));

        $this->actingAs($admin)->post('cfp/admin/events/demo/members', ['name' => 'x', 'email' => 'olga@example.org', 'role' => 'organiser']);
        Notification::assertSentToTimes($olga, VerifyEmailNotification::class, 2);
        $this->assertSame(1, User::where('email', 'olga@example.org')->count());

        $this->actingAs($olga->fresh())->get('cfp/admin/events/demo/proposals')->assertRedirect(route('verification.notice'));
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $olga->id, 'hash' => sha1($olga->email)]))
            ->assertRedirect(url('cfp/admin/events/demo/proposals'));
        $this->actingAs($olga->fresh())->get('cfp/admin/events/demo/proposals')->assertOk();
        $this->get('cfp/proposals')->assertOk();
    }

    public function test_switching_account_returns_to_the_administration(): void
    {
        $this->user(['username' => 'boss'], admin: true);
        $this->actingAs($this->user())->post('cfp/logout', ['switch_to_admin' => true])->assertRedirect(route('login'));
        $this->post('cfp/login', ['login' => 'boss', 'password' => 'password123'])->assertRedirect(url('cfp/admin'));
    }

    private function fakeProvider(string $email, bool $verified): void
    {
        config(['services.google.client_id' => 'id']);
        $profile = (new SocialUser)->setRaw(['email_verified' => $verified])->map(['id' => '42', 'name' => 'Ann', 'email' => $email]);
        Socialite::shouldReceive('driver->user')->andReturn($profile);
    }

    public function test_oauth_takes_over_an_unverified_account_without_keeping_its_password(): void
    {
        $squatted = $this->user(['email' => 'ann@example.org'], verified: false);
        $this->fakeProvider('ann@example.org', true);

        $this->get('cfp/auth/google/callback')->assertRedirect();

        $this->assertAuthenticatedAs($squatted);
        $this->assertNull($squatted->fresh()->password);
        $this->assertNotNull($squatted->fresh()->email_verified_at);
    }

    public function test_oauth_refuses_unverified_provider_addresses(): void
    {
        $this->user(['email' => 'ann@example.org']);
        $this->fakeProvider('ann@example.org', false);

        $this->get('cfp/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unconfigured_providers_are_not_offered(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('cfp/auth/google')->assertNotFound();
    }
}
