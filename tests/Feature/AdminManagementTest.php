<?php

namespace Tests\Feature;

use App\Mail\AccountApprovedMail;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\EssentialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_approves_pending_resident(): void
    {
        $admin = $this->admin();
        $resident = $this->resident(null, 'A-1', ['is_approved' => false]);

        $this->actingAs($admin)->get('/admin/users?tab=pending')->assertOk()->assertSee($resident->name);
        $this->actingAs($admin)->post(route('admin.users.approve', $resident))->assertRedirect();

        $resident->refresh();
        $this->assertTrue($resident->is_approved);
        $this->assertSame($admin->id, $resident->approved_by);
        Mail::assertSent(AccountApprovedMail::class);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $resident->id]);
    }

    public function test_admin_rejects_pending_registration(): void
    {
        $admin = $this->admin();
        $resident = $this->resident(null, 'A-1', ['is_approved' => false]);

        $this->actingAs($admin)->delete(route('admin.users.reject', $resident))->assertRedirect();
        $this->assertModelMissing($resident);
    }

    public function test_admin_creates_staff_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Usman Electrician',
            'email' => 'usman@example.com',
            'role' => 'staff',
            'designation' => 'Electrician',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])->assertRedirect(route('admin.users.index', ['tab' => 'staff']));

        $this->assertDatabaseHas('users', ['email' => 'usman@example.com', 'role' => 'staff', 'designation' => 'Electrician', 'is_approved' => true]);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.users.active', $admin))->assertSessionHasErrors('user');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_category_and_location_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.locations.store'), ['name' => 'Tower 1', 'code' => 'T1', 'type' => 'block', 'is_active' => '1'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Lift', 'icon' => 'bi-arrow-down-up', 'default_priority' => 'high', 'sla_hours' => 24, 'is_active' => '1'])->assertRedirect();

        $location = Location::where('name', 'Tower 1')->firstOrFail();
        $category = Category::where('name', 'Lift')->firstOrFail();
        $this->assertSame('lift', $category->slug);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), ['name' => 'Lift / Elevator', 'icon' => 'bi-arrow-down-up', 'default_priority' => 'urgent', 'sla_hours' => 12])->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Lift / Elevator', 'is_active' => false]);

        // A location in use is deactivated instead of deleted.
        $this->resident($location);
        $this->actingAs($admin)->delete(route('admin.locations.destroy', $location));
        $this->assertDatabaseHas('locations', ['id' => $location->id, 'is_active' => false]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));
        $this->assertModelMissing($category);
    }

    public function test_announcements_crud_and_public_visibility(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Water tank cleaning on Sunday',
            'body' => 'Supply will be off from 9am to 1pm.',
            'level' => 'important',
            'is_published' => '1',
        ])->assertRedirect(route('admin.announcements.index'));

        $notice = Announcement::firstOrFail();
        $this->get('/')->assertSee('Water tank cleaning on Sunday');

        $this->actingAs($admin)->put(route('admin.announcements.update', $notice), [
            'title' => 'Water tank cleaning postponed', 'body' => 'New date to follow.', 'level' => 'general',
        ]);
        $this->assertFalse($notice->refresh()->is_published);
        $this->get('/notices')->assertDontSee('Water tank cleaning postponed');

        $this->actingAs($admin)->delete(route('admin.announcements.destroy', $notice));
        $this->assertModelMissing($notice);
    }

    public function test_dashboard_analytics_render_from_live_data(): void
    {
        $block = $this->block('Block Z');
        $resident = $this->resident($block);
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category('Security'), $block));

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('chartCategory')
            ->assertSee('Security')
            ->assertSee('Block Z');
    }

    public function test_seeder_creates_only_essential_data(): void
    {
        $this->seed(EssentialSetupSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(User::first()->isAdmin());
        $this->assertGreaterThan(5, Category::count());
        $this->assertDatabaseHas('system_settings', ['key' => 'duplicate_policy', 'value' => 'strict_block']);
        $this->assertDatabaseCount('complaints', 0);
        $this->assertDatabaseCount('announcements', 0);

        // Idempotent
        $this->seed(EssentialSetupSeeder::class);
        $this->assertSame(1, User::count());
    }
}
