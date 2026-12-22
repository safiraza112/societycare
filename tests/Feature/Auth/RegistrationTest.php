<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->block();

        $this->get('/register')->assertOk()->assertSee('Block A');
    }

    public function test_registration_screen_explains_when_no_blocks_exist(): void
    {
        $this->get('/register')->assertOk()->assertSee(__('app.auth.no_blocks'));
    }

    public function test_new_residents_are_persisted_unapproved_and_admins_are_notified(): void
    {
        Notification::fake();
        $block = $this->block();
        $admin = $this->admin();

        $response = $this->post('/register', [
            'name' => 'Ayesha Khan',
            'email' => 'ayesha@example.com',
            'phone' => '+92 300 1234567',
            'location_id' => $block->id,
            'house_no' => 'B-7',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'terms' => '1',
        ]);

        // Not signed in: the resident must verify the email first.
        $this->assertGuest();
        $response->assertRedirect(route('login'));
        Notification::assertSentTo(User::where('email', 'ayesha@example.com')->first(), VerifyEmail::class);

        $this->assertDatabaseHas('users', [
            'email' => 'ayesha@example.com',
            'role' => UserRole::Resident->value,
            'location_id' => $block->id,
            'house_no' => 'B-7',
            'is_approved' => false,
        ]);

        Notification::assertSentTo($admin, ActivityNotification::class);
        $this->assertNull(User::where('email', 'ayesha@example.com')->first()->email_verified_at);
    }

    public function test_registration_requires_block_and_house(): void
    {
        $this->post('/register', [
            'name' => 'No Block',
            'email' => 'noblock@example.com',
            'phone' => '03001234567',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'terms' => '1',
        ])->assertSessionHasErrors(['location_id', 'house_no']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_registration_can_be_closed_by_admin_setting(): void
    {
        $block = $this->block();
        $this->setting('allow_registration', false);

        $this->post('/register', [
            'name' => 'Late', 'email' => 'late@example.com', 'phone' => '03001234567',
            'location_id' => $block->id, 'house_no' => '1', 'password' => 'password-123',
            'password_confirmation' => 'password-123', 'terms' => '1',
        ])->assertForbidden();
    }
}
