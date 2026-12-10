<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\AccountApprovedMail;
use App\Mail\ComplaintUpdateMail;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dispatches database notifications (stored in the `notifications` table) and
 * e-mails (Laravel Mailables over the configured SMTP/Mailtrap transport).
 * Mail failures are logged and never break the user's action.
 */
class NotificationService
{
    public function __construct(protected SettingsService $settings) {}

    /**
     * @param  User|iterable<User>  $recipients
     */
    public function send(User|iterable $recipients, string $event, array $params = [], ?string $url = null, ?User $except = null): void
    {
        $recipients = $this->normalize($recipients)
            ->filter(fn (User $u) => $u->is_active)
            ->reject(fn (User $u) => $except && $u->is($except))
            ->unique('id');

        foreach ($recipients as $user) {
            $user->notify(new ActivityNotification($event, $params, $url));

            if ($this->mailEnabled()) {
                $this->mail($user, new ComplaintUpdateMail($user->name, $event, $params, $url));
            }
        }
    }

    public function admins(): Collection
    {
        return User::role(UserRole::Admin)->active()->get();
    }

    public function complaintSubmitted(Complaint $complaint): void
    {
        $params = ['id' => $complaint->tracking_id, 'title' => $complaint->title, 'resident' => $complaint->user->name];
        $url = route('admin.complaints.show', $complaint);

        if ($complaint->is_duplicate && $complaint->parent) {
            $this->send($this->admins(), 'complaint_duplicate', $params + ['parent' => $complaint->parent->tracking_id], $url);

            if ($complaint->parent->assignee) {
                $this->send($complaint->parent->assignee, 'complaint_duplicate', $params + ['parent' => $complaint->parent->tracking_id], route('staff.tasks.show', $complaint->parent));
            }

            return;
        }

        $this->send($this->admins(), 'complaint_submitted', $params, $url);
    }

    public function complaintAssigned(Complaint $complaint, User $actor): void
    {
        $this->send($complaint->assignee, 'complaint_assigned_staff',
            ['id' => $complaint->tracking_id, 'title' => $complaint->title],
            route('staff.tasks.show', $complaint), $actor);

        $this->send($complaint->user, 'complaint_assigned_resident',
            ['id' => $complaint->tracking_id, 'staff' => $complaint->assignee->name],
            route('resident.complaints.show', $complaint), $actor);
    }

    public function statusChanged(Complaint $complaint, User $actor): void
    {
        $params = ['id' => $complaint->tracking_id, 'status' => $complaint->status->value];

        $this->send($complaint->user, 'status_changed', $params, route('resident.complaints.show', $complaint), $actor);

        if ($actor->isAdmin() && $complaint->assignee) {
            $this->send($complaint->assignee, 'status_changed', $params, route('staff.tasks.show', $complaint), $actor);
        }

        if ($actor->isStaff()) {
            $this->send($this->admins(), 'status_changed', $params, route('admin.complaints.show', $complaint), $actor);
        }
    }

    public function commentAdded(Complaint $complaint, User $author): void
    {
        $params = ['id' => $complaint->tracking_id, 'author' => $author->name];

        $this->send($complaint->user, 'comment_added', $params, route('resident.complaints.show', $complaint), $author);

        if ($complaint->assignee) {
            $this->send($complaint->assignee, 'comment_added', $params, route('staff.tasks.show', $complaint), $author);
        } elseif (! $author->isAdmin()) {
            $this->send($this->admins(), 'comment_added', $params, route('admin.complaints.show', $complaint), $author);
        }
    }

    public function feedbackReceived(Complaint $complaint, int $rating): void
    {
        $params = ['id' => $complaint->tracking_id, 'rating' => $rating];

        $this->send($this->admins(), 'feedback_received', $params, route('admin.complaints.show', $complaint));

        if ($complaint->assignee) {
            $this->send($complaint->assignee, 'feedback_received', $params, route('staff.tasks.show', $complaint));
        }
    }

    public function complaintReopened(Complaint $complaint): void
    {
        $params = ['id' => $complaint->tracking_id];

        $this->send($this->admins(), 'complaint_reopened', $params, route('admin.complaints.show', $complaint));

        if ($complaint->assignee) {
            $this->send($complaint->assignee, 'complaint_reopened', $params, route('staff.tasks.show', $complaint));
        }
    }

    public function registrationPending(User $resident): void
    {
        $this->send($this->admins(), 'registration_pending', ['name' => $resident->name], route('admin.users.index', ['tab' => 'pending']));
    }

    public function accountApproved(User $resident): void
    {
        $resident->notify(new ActivityNotification('account_approved', [], route('resident.complaints.create')));

        if ($this->mailEnabled()) {
            $this->mail($resident, new AccountApprovedMail($resident));
        }
    }

    protected function mail(User $user, $mailable): void
    {
        try {
            Mail::to($user)->locale($user->locale ?: config('app.locale'))->send($mailable);
        } catch (Throwable $e) {
            Log::warning('SocietyCare mail delivery failed', ['user' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    protected function mailEnabled(): bool
    {
        return (bool) $this->settings->get('email_notifications', true);
    }

    protected function normalize(User|iterable|null $recipients): Collection
    {
        if ($recipients === null) {
            return collect();
        }

        return $recipients instanceof User ? collect([$recipients]) : collect($recipients)->filter();
    }
}
