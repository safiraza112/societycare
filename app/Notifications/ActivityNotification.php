<?php

namespace App\Notifications;

use App\Enums\ComplaintStatus;
use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification. The payload stores a translation key and its
 * parameters rather than rendered text, so every notification is displayed in
 * the language the reader is currently using.
 */
class ActivityNotification extends Notification
{
    public const ICONS = [
        'complaint_submitted' => 'bi-inbox',
        'complaint_duplicate' => 'bi-files',
        'complaint_assigned_staff' => 'bi-person-gear',
        'complaint_assigned_resident' => 'bi-person-check',
        'status_changed' => 'bi-arrow-repeat',
        'comment_added' => 'bi-chat-left-text',
        'feedback_received' => 'bi-star',
        'complaint_reopened' => 'bi-arrow-counterclockwise',
        'registration_pending' => 'bi-person-plus',
        'account_approved' => 'bi-patch-check',
    ];

    public function __construct(
        public string $event,
        public array $params = [],
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'params' => $this->params,
            'url' => $this->url,
            'icon' => self::ICONS[$this->event] ?? 'bi-bell',
        ];
    }

    /** Resolve translated title/body for a stored payload. */
    public static function present(array $data): array
    {
        $event = $data['event'] ?? 'generic';
        $params = $data['params'] ?? [];

        if (isset($params['status']) && $status = ComplaintStatus::tryFrom($params['status'])) {
            $params['status'] = $status->label();
        }

        return [
            'title' => __("app.notifications.events.$event.title", $params),
            'body' => __("app.notifications.events.$event.body", $params),
            'icon' => $data['icon'] ?? 'bi-bell',
            'url' => $data['url'] ?? null,
        ];
    }
}
