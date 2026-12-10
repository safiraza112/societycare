<?php

namespace Tests\Feature;

use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/resident/dashboard', '/staff/dashboard', '/admin/dashboard', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_each_role_only_reaches_its_own_portal(): void
    {
        $this->block();
        $resident = $this->resident();
        $staff = $this->staff();
        $admin = $this->admin();

        $this->actingAs($resident)->get('/resident/dashboard')->assertOk();
        $this->actingAs($resident)->get('/staff/dashboard')->assertForbidden();
        $this->actingAs($resident)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($staff)->get('/staff/dashboard')->assertOk();
        $this->actingAs($staff)->get('/resident/dashboard')->assertForbidden();
        $this->actingAs($staff)->get('/admin/complaints')->assertForbidden();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/resident/complaints/create')->assertForbidden();
    }

    public function test_dashboard_redirects_to_role_portal(): void
    {
        $this->block();

        $this->actingAs($this->resident())->get('/dashboard')->assertRedirect(route('resident.dashboard'));
        $this->actingAs($this->staff())->get('/dashboard')->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_unapproved_resident_cannot_submit_complaints(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block, 'A-1', ['is_approved' => false]);

        $this->actingAs($resident)->get('/resident/complaints/create')->assertRedirect(route('resident.dashboard'));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block))
            ->assertRedirect(route('resident.dashboard'));

        $this->assertSame(0, Complaint::count());
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $this->block();
        $resident = $this->resident();
        $this->actingAs($resident);
        $resident->forceFill(['is_active' => false])->save();

        $this->get('/resident/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_residents_cannot_view_other_residents_complaints(): void
    {
        $block = $this->block();
        $category = $this->category();
        $owner = $this->resident($block, 'A-1');
        $other = $this->resident($block, 'A-2');

        $this->actingAs($owner)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'A-1']));
        $complaint = Complaint::firstOrFail();

        $this->actingAs($other)->get(route('resident.complaints.show', $complaint))->assertForbidden();
        $this->actingAs($other)->delete(route('resident.complaints.destroy', $complaint))->assertForbidden();
        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'deleted_at' => null]);
    }

    public function test_staff_can_only_open_tasks_assigned_to_them(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $assigned = $this->staff();
        $otherStaff = $this->staff();
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $complaint = Complaint::firstOrFail();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $assigned->id]);

        $this->actingAs($assigned)->get(route('staff.tasks.show', $complaint))->assertOk();
        $this->actingAs($otherStaff)->get(route('staff.tasks.show', $complaint))->assertForbidden();
        $this->actingAs($otherStaff)->patch(route('staff.tasks.status', $complaint), ['status' => 'in_progress'])->assertForbidden();
    }
}
