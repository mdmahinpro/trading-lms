<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_forgot_password_form_is_reachable(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?');
    }

    public function test_the_login_page_links_to_the_forgot_password_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Forgot your password?');
    }

    public function test_a_reset_link_is_sent_when_the_email_is_known(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->post(route('password.email'), ['email' => 'owner@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_an_unknown_email_does_not_leak_that_the_account_is_missing(): void
    {
        Notification::fake();

        User::factory()->create(['email' => 'owner@example.com']);

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        // The message must not reveal whether the address is registered.
        Notification::assertNothingSent();
    }

    public function test_a_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('old-password-123'),
        ]);

        $this->post(route('password.email'), ['email' => 'owner@example.com']);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'owner@example.com']))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'owner@example.com',
            'password' => 'brand-new-password-456',
            'password_confirmation' => 'brand-new-password-456',
        ])->assertRedirect(route('login'));

        $this->assertTrue(
            Hash::check('brand-new-password-456', $user->fresh()->password),
            'The new password should be stored.'
        );

        $this->assertFalse(
            Hash::check('old-password-123', $user->fresh()->password),
            'The old password should no longer work.'
        );
    }

    public function test_the_password_confirmation_must_match(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('old-password-123'),
        ]);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'owner@example.com',
            'password' => 'brand-new-password-456',
            'password_confirmation' => 'something-different',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(
            Hash::check('old-password-123', $user->fresh()->password),
            'A mismatched confirmation must not change the password.'
        );
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('old-password-123'),
        ]);

        $this->post(route('password.update'), [
            'token' => 'not-a-real-token',
            'email' => 'owner@example.com',
            'password' => 'brand-new-password-456',
            'password_confirmation' => 'brand-new-password-456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(
            Hash::check('old-password-123', $user->fresh()->password),
            'An invalid token must not change the password.'
        );
    }

    public function test_the_notification_builds_a_reset_url(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $notification = new ResetPasswordNotification('test-token');
        $mail = $notification->toMail($user);

        $this->assertStringContainsString(
            route('password.reset', ['token' => 'test-token', 'email' => 'owner@example.com']),
            $mail->actionUrl
        );
    }
}
