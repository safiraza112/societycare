<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function unverifiedResident(): User
    {
        return User::factory()->resident()->unverified()->create(['email' => 'new@example.com', 'password' => 'password-123']);
    }

    private function link(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_unverified_user_cannot_log_in(): void
    {
        $user = $this->unverifiedResident();

        $this->post('/login', ['email' => $user->email, 'password' => 'password-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_verification_link_verifies_and_then_login_works(): void
    {
        $user = $this->unverifiedResident();

        $this->get($this->link($user))->assertRedirect(route('login'));
        $this->assertNotNull($user->refresh()->email_verified_at);

        $this->post('/login', ['email' => $user->email, 'password' => 'password-123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_tampered_link_is_rejected(): void
    {
        $user = $this->unverifiedResident();

        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => 'wrong']))->assertForbidden();
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_wrong_hash_with_valid_signature_is_rejected(): void
    {
        $user = $this->unverifiedResident();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => 'wrong']);

        $this->get($url)->assertRedirect(route('login'));
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_resend_sends_a_new_email_only_to_unverified_accounts(): void
    {
        Notification::fake();
        $user = $this->unverifiedResident();

        $this->post(route('verification.resend'), ['email' => $user->email])->assertRedirect(route('login'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
