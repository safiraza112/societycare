<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return __('app.status.'.$this->value);
    }

    /** CSS modifier used by the <x-status-badge> component. */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Assigned => 'sky',
            self::InProgress => 'indigo',
            self::Resolved => 'emerald',
            self::Closed => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Assigned => 'bi-person-check',
            self::InProgress => 'bi-tools',
            self::Resolved => 'bi-check2-circle',
            self::Closed => 'bi-archive',
        };
    }

    /** Statuses that count as "still open" for duplicate detection. */
    public static function active(): array
    {
        return [self::Pending, self::Assigned, self::InProgress];
    }

    public static function activeValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::active());
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /** Position on the public timeline (Pending → Closed). */
    public function step(): int
    {
        return array_search($this, self::cases(), true);
    }

    /**
     * Transitions an administrator may perform from this status.
     * (Pending → Assigned happens through the dedicated assignment action.)
     */
    public function adminTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Closed],
            self::Assigned => [self::InProgress, self::Resolved, self::Closed],
            self::InProgress => [self::Resolved, self::Closed],
            self::Resolved => [self::Closed, self::InProgress],
            self::Closed => [],
        };
    }

    /** Transitions a maintenance staff member may perform. */
    public function staffTransitions(): array
    {
        return match ($this) {
            self::Assigned => [self::InProgress, self::Resolved],
            self::InProgress => [self::Resolved],
            default => [],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
