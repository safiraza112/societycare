<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_strict_policy_blocks_duplicate_and_returns_existing_tracking_id(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $this->setting('duplicate_policy', SettingsService::DUPLICATE_STRICT);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $original = Complaint::firstOrFail();

        $response = $this->actingAs($resident)->from(route('resident.complaints.create'))
            ->post('/resident/complaints', $this->complaintPayload($category, $block, ['title' => 'Same leak again please fix']));

        $response->assertRedirect(route('resident.complaints.create'));
        $response->assertSessionHas('duplicate_complaint.tracking_id', $original->tracking_id);
        $this->assertSame(1, Complaint::count());

        // The blocked form shows the alert card with the existing ID.
        $this->actingAs($resident)->get(route('resident.complaints.create'))
            ->assertSee(__('app.complaints.duplicate_alert_text', ['id' => $original->tracking_id]));
    }

    public function test_resolved_complaints_do_not_count_as_duplicates(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $staff = $this->staff();
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $first = Complaint::firstOrFail();

        $this->actingAs($admin)->post(route('admin.complaints.assign', $first), ['staff_id' => $staff->id]);
        $this->actingAs($staff)->patch(route('staff.tasks.status', $first), ['status' => 'resolved', 'remarks' => 'Pipe replaced.']);
        $this->assertSame(ComplaintStatus::Resolved, $first->refresh()->status);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));

        $this->assertSame(2, Complaint::count());
        $this->assertFalse(Complaint::latest('id')->first()->is_duplicate);
    }

    public function test_different_category_is_not_a_duplicate(): void
    {
        $block = $this->block();
        $resident = $this->resident($block);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category('Plumbing'), $block));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category('Electrical'), $block));

        $this->assertSame(2, Complaint::count());
        $this->assertSame(0, Complaint::where('is_duplicate', true)->count());
    }

    public function test_same_block_and_house_counts_as_duplicate_across_residents(): void
    {
        $block = $this->block();
        $category = $this->category();
        $husband = $this->resident($block, 'C-3');
        $wife = $this->resident($block, 'C-3');

        $this->actingAs($husband)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'C-3']));
        $this->actingAs($wife)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'C-3']))
            ->assertSessionHas('duplicate_complaint');

        $this->assertSame(1, Complaint::count());

        // With "same resident only" matching, the second household member may report.
        $this->setting('duplicate_match_scope', 'user');
        $this->actingAs($wife)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'C-3']));
        $this->assertSame(2, Complaint::count());
    }

    public function test_allow_with_tracking_saves_linked_duplicate_with_new_tracking_id(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $this->setting('duplicate_policy', SettingsService::DUPLICATE_ALLOW);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['title' => 'Leak is back again today']));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['title' => 'Third report of the leak']));

        [$original, $second, $third] = Complaint::orderBy('id')->get()->all();

        $this->assertNotSame($original->tracking_id, $second->tracking_id);
        $this->assertTrue($second->is_duplicate);
        $this->assertSame($original->id, $second->parent_complaint_id);
        // Repeat reports always link to the root complaint, never chain.
        $this->assertSame($original->id, $third->parent_complaint_id);
        $this->assertSame(2, $original->duplicates()->count());

        $this->actingAs($resident)->get(route('resident.complaints.show', $second))
            ->assertSee(__('app.common.duplicate_badge'));
    }

    public function test_per_user_override_allows_duplicates_under_strict_policy(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block, 'D-1');
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'D-1']));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'D-1']))
            ->assertSessionHas('duplicate_complaint');

        // Admin grants per-user permission from User Management.
        $this->actingAs($admin)->patch(route('admin.users.duplicates', $resident))->assertRedirect();
        $this->assertTrue($resident->refresh()->can_submit_duplicates);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'D-1']));
        $this->assertSame(2, Complaint::count());
        $this->assertTrue(Complaint::latest('id')->first()->is_duplicate);

        // Revoking restores the strict behaviour.
        $this->actingAs($admin)->patch(route('admin.users.duplicates', $resident));
        $this->assertFalse($resident->refresh()->can_submit_duplicates);
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'D-1']))
            ->assertSessionHas('duplicate_complaint');
        $this->assertSame(2, Complaint::count());
    }

    public function test_live_duplicate_check_endpoint_reports_existing_complaint(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);

        $this->actingAs($resident)->getJson(route('resident.complaints.duplicate-check', ['category_id' => $category->id, 'location_id' => $block->id, 'house_no' => 'A-12']))
            ->assertOk()->assertJson(['duplicate' => false]);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $original = Complaint::firstOrFail();

        $this->actingAs($resident)->getJson(route('resident.complaints.duplicate-check', ['category_id' => $category->id, 'location_id' => $block->id, 'house_no' => 'A-12']))
            ->assertOk()->assertJson(['duplicate' => true, 'allowed' => false, 'tracking_id' => $original->tracking_id]);
    }

    public function test_admin_can_toggle_global_policy_in_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'society_name' => 'Green Valley Residency',
            'tracking_prefix' => 'sc',
            'duplicate_policy' => SettingsService::DUPLICATE_ALLOW,
            'duplicate_match_scope' => 'user',
            'max_attachments' => 4,
            'max_attachment_kb' => 4096,
            'default_locale' => 'en',
            'allow_registration' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('system_settings', ['key' => 'duplicate_policy', 'value' => SettingsService::DUPLICATE_ALLOW]);
        $this->assertDatabaseHas('system_settings', ['key' => 'tracking_prefix', 'value' => 'SC']);
        $this->assertDatabaseHas('system_settings', ['key' => 'email_notifications', 'value' => '0']);
        $this->assertTrue(app(SettingsService::class)->duplicatesAllowedGlobally());
    }

    public function test_admin_can_link_and_unlink_duplicates_manually(): void
    {
        $block = $this->block();
        $resident = $this->resident($block, 'E-1');
        $neighbour = $this->resident($block, 'E-2');
        $category = $this->category();
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'E-1']));
        $this->actingAs($neighbour)->post('/resident/complaints', $this->complaintPayload($category, $block, ['house_no' => 'E-2']));
        [$a, $b] = Complaint::orderBy('id')->get()->all();

        $this->actingAs($admin)->post(route('admin.complaints.link', $b), ['parent_tracking_id' => strtolower($a->tracking_id)])
            ->assertSessionHasNoErrors();
        $this->assertTrue($b->refresh()->is_duplicate);
        $this->assertSame($a->id, $b->parent_complaint_id);

        $this->actingAs($admin)->delete(route('admin.complaints.unlink', $b));
        $this->assertFalse($b->refresh()->is_duplicate);
        $this->assertNull($b->parent_complaint_id);
    }
}
