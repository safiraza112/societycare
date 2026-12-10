<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Notifications\ActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_submits_complaint_with_photo_and_gets_tracking_id(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $admin = $this->admin();

        $response = $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block, [
            'attachments' => [UploadedFile::fake()->image('leak.jpg', 800, 600)],
        ]));

        $complaint = Complaint::firstOrFail();
        $year = now()->year;

        $response->assertRedirect(route('resident.complaints.show', $complaint));
        $this->assertSame("SC-$year-000001", $complaint->tracking_id);
        $this->assertSame(ComplaintStatus::Pending, $complaint->status);
        $this->assertSame($resident->id, $complaint->user_id);

        $attachment = ComplaintAttachment::firstOrFail();
        $this->assertSame($complaint->id, $attachment->complaint_id);
        $this->assertStringStartsWith('complaints/'.$complaint->tracking_id.'/', $attachment->path);
        Storage::disk('public')->assertExists($attachment->path);

        // Timeline entry and admin notification were persisted.
        $this->assertDatabaseHas('complaint_comments', ['complaint_id' => $complaint->id, 'to_status' => 'pending']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id, 'type' => ActivityNotification::class]);
    }

    public function test_tracking_ids_increment_sequentially_and_are_never_reused(): void
    {
        $block = $this->block();
        $resident = $this->resident($block);
        $year = now()->year;

        foreach (['Plumbing', 'Electrical', 'Security'] as $name) {
            $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category($name), $block));
        }

        $this->assertSame(
            ["SC-$year-000001", "SC-$year-000002", "SC-$year-000003"],
            Complaint::orderBy('id')->pluck('tracking_id')->all()
        );

        // Deleting the latest complaint must not free its number.
        $last = Complaint::where('tracking_id', "SC-$year-000003")->first();
        $this->actingAs($resident)->delete(route('resident.complaints.destroy', $last))->assertRedirect();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category('Gas'), $block));
        $this->assertDatabaseHas('complaints', ['tracking_id' => "SC-$year-000004"]);
    }

    public function test_validation_errors_are_returned_for_missing_fields(): void
    {
        $block = $this->block();
        $resident = $this->resident($block);

        $this->actingAs($resident)->post('/resident/complaints', [])
            ->assertSessionHasErrors(['category_id', 'location_id', 'title', 'description', 'priority']);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category(), $block, [
            'attachments' => [UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')],
        ]))->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, Complaint::count());
    }

    public function test_resident_can_edit_and_delete_only_while_pending(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $admin = $this->admin();
        $staff = $this->staff();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $complaint = Complaint::firstOrFail();

        $this->actingAs($resident)->put(route('resident.complaints.update', $complaint), $this->complaintPayload($category, $block, [
            'title' => 'Updated: ceiling leak getting worse',
            'priority' => 'urgent',
        ]))->assertRedirect(route('resident.complaints.show', $complaint));

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'title' => 'Updated: ceiling leak getting worse', 'priority' => 'urgent']);

        // Once assigned, the resident can no longer edit or delete it.
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);

        $this->actingAs($resident)->get(route('resident.complaints.edit', $complaint))->assertForbidden();
        $this->actingAs($resident)->delete(route('resident.complaints.destroy', $complaint))->assertForbidden();
        $this->assertNotSoftDeleted('complaints', ['id' => $complaint->id]);
    }

    public function test_deleting_a_pending_complaint_soft_deletes_it_and_removes_photos(): void
    {
        $block = $this->block();
        $resident = $this->resident($block);

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($this->category(), $block, [
            'attachments' => [UploadedFile::fake()->image('a.png')],
        ]));
        $complaint = Complaint::firstOrFail();
        $path = $complaint->attachments()->value('path');

        $this->actingAs($resident)->delete(route('resident.complaints.destroy', $complaint))
            ->assertRedirect(route('resident.complaints.index'));

        $this->assertSoftDeleted('complaints', ['id' => $complaint->id]);
        $this->assertDatabaseMissing('complaint_attachments', ['complaint_id' => $complaint->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_listing_filters_query_the_database(): void
    {
        $block = $this->block();
        $resident = $this->resident($block);
        $plumbing = $this->category('Plumbing');
        $electric = $this->category('Electrical');

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($plumbing, $block, ['title' => 'Leaking tap in bathroom']));
        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($electric, $block, ['title' => 'Sparking socket in lounge']));

        $this->actingAs($resident)->get('/resident/complaints?category='.$electric->id)
            ->assertOk()->assertSee('Sparking socket')->assertDontSee('Leaking tap');

        $this->actingAs($this->admin())->get('/admin/complaints?q=Leaking')
            ->assertOk()->assertSee('Leaking tap')->assertDontSee('Sparking socket');
    }
}
