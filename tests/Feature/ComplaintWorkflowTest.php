<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Mail\ComplaintUpdateMail;
use App\Models\Complaint;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ComplaintWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function submitted(): array
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $staff = $this->staff(['name' => 'Bilal Technician']);
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));

        return [Complaint::firstOrFail(), $resident, $staff, $admin];
    }

    public function test_full_lifecycle_from_pending_to_closed_with_rating(): void
    {
        [$complaint, $resident, $staff, $admin] = $this->submitted();

        // Admin assigns
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id, 'note' => 'Please visit today'])
            ->assertSessionHasNoErrors();
        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Assigned, $complaint->status);
        $this->assertSame($staff->id, $complaint->assigned_to);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $staff->id]);
        Mail::assertSent(ComplaintUpdateMail::class);

        // Staff starts and resolves with completion proof
        $this->actingAs($staff)->patch(route('staff.tasks.status', $complaint), ['status' => 'in_progress', 'remarks' => 'On site'])
            ->assertRedirect(route('staff.tasks.show', $complaint));
        $this->assertNotNull($complaint->refresh()->started_at);

        $this->actingAs($staff)->patch(route('staff.tasks.status', $complaint), ['status' => 'resolved'])
            ->assertSessionHasErrors('remarks');

        $this->actingAs($staff)->patch(route('staff.tasks.status', $complaint), [
            'status' => 'resolved',
            'remarks' => 'Replaced the cracked pipe joint.',
            'photos' => [UploadedFile::fake()->image('done.jpg')],
        ])->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Resolved, $complaint->status);
        $this->assertSame('Replaced the cracked pipe joint.', $complaint->resolution_remarks);
        $this->assertSame(1, $complaint->completionProofs()->count());

        // Resident rates → closed
        $this->actingAs($resident)->post(route('resident.complaints.feedback', $complaint), ['rating' => 5, 'comments' => 'Quick and tidy.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ComplaintStatus::Closed, $complaint->refresh()->status);
        $this->assertDatabaseHas('feedback', ['complaint_id' => $complaint->id, 'rating' => 5, 'staff_id' => $staff->id]);

        // Cannot rate twice
        $this->actingAs($resident)->post(route('resident.complaints.feedback', $complaint), ['rating' => 1])->assertForbidden();

        // Timeline holds the full remarks history.
        $this->assertSame(5, $complaint->comments()->where('type', '!=', 'comment')->count());
    }

    public function test_staff_cannot_skip_to_an_invalid_status(): void
    {
        [$complaint, , $staff, $admin] = $this->submitted();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);

        $this->actingAs($staff)->patch(route('staff.tasks.status', $complaint), ['status' => 'closed', 'remarks' => 'x'])
            ->assertSessionHas('error');

        $this->assertSame(ComplaintStatus::Assigned, $complaint->refresh()->status);
    }

    public function test_resident_can_reopen_a_resolved_complaint(): void
    {
        [$complaint, $resident, $staff, $admin] = $this->submitted();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);
        $this->actingAs($staff)->patch(route('staff.tasks.status', $complaint), ['status' => 'resolved', 'remarks' => 'Fixed']);

        $this->actingAs($resident)->post(route('resident.complaints.reopen', $complaint), ['reason' => 'Still dripping after one day.'])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Assigned, $complaint->status);
        $this->assertSame(1, $complaint->reopened_count);
        $this->assertNull($complaint->resolved_at);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $staff->id]);
    }

    public function test_comments_thread_is_persisted_and_notifies_participants(): void
    {
        [$complaint, $resident, $staff, $admin] = $this->submitted();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);

        $this->actingAs($staff)->post(route('complaints.comments.store', $complaint), ['body' => 'Will arrive at 4pm.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($resident)->post(route('complaints.comments.store', $complaint), ['body' => 'Thanks, I will be home.']);

        $this->assertDatabaseHas('complaint_comments', ['complaint_id' => $complaint->id, 'user_id' => $staff->id, 'type' => 'comment', 'body' => 'Will arrive at 4pm.']);
        $this->assertSame(2, $complaint->comments()->where('type', 'comment')->count());
        $this->assertTrue($resident->notifications()->where('data', 'like', '%comment_added%')->exists());

        $this->actingAs($resident)->get(route('resident.complaints.show', $complaint))->assertSee('Will arrive at 4pm.');
    }

    public function test_resolving_original_can_resolve_linked_repeat_reports_together(): void
    {
        $this->setting('duplicate_policy', SettingsService::DUPLICATE_ALLOW);
        [$original, $resident, $staff, $admin] = $this->submitted();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($original->category, $original->location, ['title' => 'Repeat report of leak']));
        $repeat = Complaint::latest('id')->first();
        $this->assertSame($original->id, $repeat->parent_complaint_id);

        $this->actingAs($admin)->post(route('admin.complaints.assign', $original), ['staff_id' => $staff->id, 'apply_to_linked' => '1']);
        $this->assertSame($staff->id, $repeat->refresh()->assigned_to);

        $this->actingAs($staff)->patch(route('staff.tasks.status', $original), [
            'status' => 'resolved', 'remarks' => 'Main valve replaced', 'apply_to_linked' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(ComplaintStatus::Resolved, $repeat->refresh()->status);
    }

    public function test_public_tracker_shows_status_without_personal_details(): void
    {
        [$complaint, $resident, $staff, $admin] = $this->submitted();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);
        auth()->logout();

        $this->get('/track?id='.strtolower(str_replace('-', ' ', $complaint->tracking_id)))
            ->assertOk()
            ->assertSee($complaint->tracking_id)
            ->assertSee('Bilal Technician')
            ->assertSee(__('app.status.assigned'))
            ->assertDontSee($resident->email)
            ->assertDontSee($resident->phone);

        $this->get('/track?id=SC-1999-000999')->assertOk()->assertSee(__('app.track.not_found_short'));
    }

    public function test_notification_bell_lists_and_marks_notifications_read(): void
    {
        [$complaint, $resident, $staff, $admin] = $this->submitted();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);

        $notification = $resident->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($resident)->get('/notifications')->assertOk()->assertSee($complaint->tracking_id);
        $this->actingAs($resident)->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('resident.complaints.show', $complaint));
        $this->assertNotNull($notification->refresh()->read_at);
    }
}
