<?php

namespace App\Services;

use App\Enums\AttachmentKind;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\TimelineEntryType;
use App\Exceptions\DuplicateComplaintException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Complaint;
use App\Models\ComplaintComment;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * All complaint business rules live here so controllers stay thin:
 * submission (tracking ID + duplicate policy), editing, deletion, assignment,
 * status workflow, linked-duplicate cascading, comments, feedback and reopening.
 */
class ComplaintService
{
    public function __construct(
        protected TrackingIdService $trackingIds,
        protected DuplicateDetectionService $duplicates,
        protected NotificationService $notifications,
    ) {}

    /* ============================================================ Submission */

    /**
     * @param  array{category_id:int, location_id:?int, house_no:?string, title:string, description:string, priority:string}  $data
     * @param  UploadedFile[]  $files
     *
     * @throws DuplicateComplaintException
     */
    public function submit(User $resident, array $data, array $files = []): Complaint
    {
        $attempts = 0;

        while (true) {
            try {
                $complaint = DB::transaction(fn () => $this->createInsideTransaction($resident, $data, $files));
                break;
            } catch (UniqueConstraintViolationException $e) {
                // Two submissions raced for the same tracking number — try again.
                if (++$attempts >= 3) {
                    throw $e;
                }
            }
        }

        $complaint->load(['user', 'parent.assignee']);
        $this->notifications->complaintSubmitted($complaint);

        return $complaint;
    }

    protected function createInsideTransaction(User $resident, array $data, array $files): Complaint
    {
        $evaluation = $this->duplicates->evaluate(
            $resident, (int) $data['category_id'], $data['location_id'] ?? null, $data['house_no'] ?? null
        );

        if ($evaluation['duplicate'] && ! $evaluation['allowed']) {
            throw new DuplicateComplaintException($evaluation['existing']);
        }

        /** @var Complaint|null $existing */
        $existing = $evaluation['existing'];
        $root = $existing?->rootComplaint();

        $complaint = Complaint::create([
            'tracking_id' => $this->trackingIds->next(),
            'user_id' => $resident->id,
            'category_id' => $data['category_id'],
            'location_id' => $data['location_id'] ?? null,
            'house_no' => filled($data['house_no'] ?? null) ? trim($data['house_no']) : null,
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? ComplaintPriority::Medium->value,
            'status' => ComplaintStatus::Pending,
            'parent_complaint_id' => $root?->id,
            'is_duplicate' => $root !== null,
        ]);

        $this->storeAttachments($complaint, $files, AttachmentKind::Evidence, $resident);

        $this->log($complaint, $resident, TimelineEntryType::System, 'timeline.created', null, ComplaintStatus::Pending);

        if ($root) {
            $this->log($complaint, null, TimelineEntryType::System, 'timeline.linked_as_duplicate|'.$root->tracking_id);
            $this->log($root, null, TimelineEntryType::System, 'timeline.repeat_report_received|'.$complaint->tracking_id);
        }

        return $complaint;
    }

    /* ======================================================= Edit / delete */

    public function update(Complaint $complaint, User $resident, array $data, array $files = []): Complaint
    {
        return DB::transaction(function () use ($complaint, $resident, $data, $files) {
            $complaint->fill([
                'category_id' => $data['category_id'],
                'location_id' => $data['location_id'] ?? null,
                'house_no' => filled($data['house_no'] ?? null) ? trim($data['house_no']) : null,
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
            ]);

            if ($complaint->isDirty(['category_id', 'location_id', 'house_no'])) {
                $evaluation = $this->duplicates->evaluate(
                    $resident, (int) $complaint->category_id, $complaint->location_id, $complaint->house_no, $complaint->id
                );

                if ($evaluation['duplicate'] && ! $evaluation['allowed']) {
                    throw new DuplicateComplaintException($evaluation['existing']);
                }

                $root = $evaluation['existing']?->rootComplaint();
                $complaint->parent_complaint_id = $root?->id;
                $complaint->is_duplicate = $root !== null;
            }

            $complaint->save();

            if (! empty($data['remove_attachments'])) {
                $complaint->attachments()->whereIn('id', $data['remove_attachments'])->get()
                    ->each(fn ($a) => $this->deleteAttachment($a));
            }

            $this->storeAttachments($complaint, $files, AttachmentKind::Evidence, $resident);
            $this->log($complaint, $resident, TimelineEntryType::System, 'timeline.edited');

            return $complaint->refresh();
        });
    }

    public function delete(Complaint $complaint): void
    {
        DB::transaction(function () use ($complaint) {
            $complaint->attachments->each(fn ($a) => $this->deleteAttachment($a));
            // Detach any repeat reports that pointed at this one.
            $complaint->duplicates()->update(['parent_complaint_id' => null, 'is_duplicate' => false]);
            $complaint->delete();
        });
    }

    /* ============================================================ Assignment */

    public function assign(Complaint $complaint, User $staff, User $admin, ?string $note = null, bool $cascade = false): Complaint
    {
        if (! $staff->isStaff() || ! $staff->is_active) {
            throw ValidationException::withMessages(['staff_id' => __('app.flash.invalid_staff')]);
        }

        if ($complaint->status === ComplaintStatus::Closed) {
            throw new InvalidStatusTransitionException;
        }

        $targets = collect([$complaint]);
        if ($cascade) {
            $targets = $targets->merge($complaint->duplicates()->active()->get());
        }

        DB::transaction(function () use ($targets, $staff, $admin, $note) {
            foreach ($targets as $target) {
                if ($target->assigned_to === $staff->id) {
                    continue;
                }

                $from = $target->status;
                $target->forceFill([
                    'assigned_to' => $staff->id,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                    'status' => $from === ComplaintStatus::Pending ? ComplaintStatus::Assigned : $from,
                ])->save();

                $this->log($target, $admin, TimelineEntryType::Assignment,
                    trim('timeline.assigned_to|'.$staff->name."\n".($note ?? '')), $from, $target->status);
            }
        });

        foreach ($targets->filter(fn ($t) => $t->wasChanged('assigned_to')) as $target) {
            $this->notifications->complaintAssigned($target->load(['assignee', 'user']), $admin);
        }

        return $complaint->refresh();
    }

    /* ========================================================= Status update */

    public function allowedTransitions(Complaint $complaint, User $actor): array
    {
        if ($actor->isAdmin()) {
            return $complaint->status->adminTransitions();
        }

        if ($actor->isStaff() && (int) $complaint->assigned_to === (int) $actor->id) {
            return $complaint->status->staffTransitions();
        }

        return [];
    }

    /**
     * @param  UploadedFile[]  $files  completion-proof photos
     */
    public function changeStatus(
        Complaint $complaint,
        ComplaintStatus $to,
        User $actor,
        ?string $remarks = null,
        array $files = [],
        bool $cascade = false,
    ): Complaint {
        if (! in_array($to, $this->allowedTransitions($complaint, $actor), true)) {
            throw new InvalidStatusTransitionException;
        }

        $targets = collect([$complaint]);
        if ($cascade && in_array($to, [ComplaintStatus::Resolved, ComplaintStatus::Closed], true)) {
            $targets = $targets->merge($complaint->duplicates()->active()->get());
        }

        DB::transaction(function () use ($targets, $complaint, $to, $actor, $remarks, $files) {
            foreach ($targets as $target) {
                $from = $target->status;
                $this->applyStatus($target, $to, $remarks);

                if ($target->isNot($complaint) && ! $target->assigned_to && $complaint->assigned_to) {
                    $target->assigned_to = $complaint->assigned_to;
                    $target->assigned_at = now();
                }

                $target->save();

                $body = $target->is($complaint) ? $remarks : trim('timeline.resolved_with_parent|'.$complaint->tracking_id."\n".($remarks ?? ''));
                $entry = $this->log($target, $actor, TimelineEntryType::StatusChange, $body, $from, $to);

                if ($target->is($complaint)) {
                    $this->storeAttachments($target, $files, AttachmentKind::CompletionProof, $actor, $entry);
                }
            }
        });

        foreach ($targets as $target) {
            $this->notifications->statusChanged($target->load(['user', 'assignee']), $actor);
        }

        return $complaint->refresh();
    }

    protected function applyStatus(Complaint $complaint, ComplaintStatus $to, ?string $remarks): void
    {
        $complaint->status = $to;

        match ($to) {
            ComplaintStatus::InProgress => $complaint->started_at ??= now(),
            ComplaintStatus::Resolved => [$complaint->resolved_at = now(), $complaint->resolution_remarks = $remarks],
            ComplaintStatus::Closed => $complaint->closed_at = now(),
            default => null,
        };

        if ($to === ComplaintStatus::InProgress) {
            $complaint->resolved_at = null;
        }
    }

    /* ======================================================= Resident actions */

    public function reopen(Complaint $complaint, User $resident, string $reason): Complaint
    {
        if ($complaint->status !== ComplaintStatus::Resolved) {
            throw new InvalidStatusTransitionException;
        }

        DB::transaction(function () use ($complaint, $resident, $reason) {
            $from = $complaint->status;
            $complaint->forceFill([
                'status' => $complaint->assigned_to ? ComplaintStatus::Assigned : ComplaintStatus::Pending,
                'resolved_at' => null,
                'reopened_count' => $complaint->reopened_count + 1,
            ])->save();

            $this->log($complaint, $resident, TimelineEntryType::StatusChange, 'timeline.reopened|'."\n".$reason, $from, $complaint->status);
        });

        $this->notifications->complaintReopened($complaint->load('assignee'));

        return $complaint->refresh();
    }

    public function submitFeedback(Complaint $complaint, User $resident, int $rating, ?string $comments): Feedback
    {
        if ($complaint->status !== ComplaintStatus::Resolved || $complaint->feedback()->exists()) {
            throw new InvalidStatusTransitionException;
        }

        $feedback = DB::transaction(function () use ($complaint, $resident, $rating, $comments) {
            $feedback = Feedback::create([
                'complaint_id' => $complaint->id,
                'user_id' => $resident->id,
                'staff_id' => $complaint->assigned_to,
                'rating' => $rating,
                'comments' => $comments,
            ]);

            $from = $complaint->status;
            $complaint->forceFill(['status' => ComplaintStatus::Closed, 'closed_at' => now()])->save();
            $this->log($complaint, $resident, TimelineEntryType::StatusChange, 'timeline.closed_with_rating|'.$rating, $from, ComplaintStatus::Closed);

            return $feedback;
        });

        $this->notifications->feedbackReceived($complaint->load('assignee'), $rating);

        return $feedback;
    }

    /* =============================================================== Comments */

    public function addComment(Complaint $complaint, User $author, string $body): ComplaintComment
    {
        $comment = ComplaintComment::create([
            'complaint_id' => $complaint->id,
            'user_id' => $author->id,
            'type' => TimelineEntryType::Comment,
            'body' => $body,
        ]);

        $this->notifications->commentAdded($complaint->load(['user', 'assignee']), $author);

        return $comment;
    }

    /* ============================================================ Duplicates */

    public function linkToParent(Complaint $complaint, Complaint $parent, User $admin): void
    {
        $root = $parent->rootComplaint();

        if ($root->is($complaint)) {
            throw ValidationException::withMessages(['parent_tracking_id' => __('app.flash.cannot_link_self')]);
        }

        DB::transaction(function () use ($complaint, $root, $admin) {
            // Re-point this complaint's own repeat reports to the new root as well.
            $complaint->duplicates()->update(['parent_complaint_id' => $root->id]);
            $complaint->forceFill(['parent_complaint_id' => $root->id, 'is_duplicate' => true])->save();

            $this->log($complaint, $admin, TimelineEntryType::System, 'timeline.linked_as_duplicate|'.$root->tracking_id);
            $this->log($root, $admin, TimelineEntryType::System, 'timeline.repeat_report_received|'.$complaint->tracking_id);
        });
    }

    public function unlinkFromParent(Complaint $complaint, User $admin): void
    {
        DB::transaction(function () use ($complaint, $admin) {
            $complaint->forceFill(['parent_complaint_id' => null, 'is_duplicate' => false])->save();
            $this->log($complaint, $admin, TimelineEntryType::System, 'timeline.unlinked');
        });
    }

    /* =============================================================== Helpers */

    /**
     * Timeline bodies that start with "timeline.<key>|<param>" are translation
     * keys rendered at display time (see ComplaintComment presenter in views),
     * keeping the history readable in every language.
     */
    protected function log(
        Complaint $complaint,
        ?User $user,
        TimelineEntryType $type,
        ?string $body = null,
        ?ComplaintStatus $from = null,
        ?ComplaintStatus $to = null,
    ): ComplaintComment {
        return ComplaintComment::create([
            'complaint_id' => $complaint->id,
            'user_id' => $user?->id,
            'type' => $type,
            'body' => filled($body) ? $body : null,
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }

    /**
     * @param  UploadedFile[]  $files
     */
    protected function storeAttachments(Complaint $complaint, array $files, AttachmentKind $kind, User $user, ?ComplaintComment $entry = null): void
    {
        $stored = [];

        try {
            foreach (array_filter($files) as $file) {
                $path = $file->store('complaints/'.$complaint->tracking_id, 'public');
                $stored[] = $path;

                $complaint->attachments()->create([
                    'user_id' => $user->id,
                    'comment_id' => $entry?->id,
                    'kind' => $kind,
                    'path' => $path,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize() ?: 0,
                ]);
            }
        } catch (Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }
    }

    protected function deleteAttachment($attachment): void
    {
        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();
    }
}
