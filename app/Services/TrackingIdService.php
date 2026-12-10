<?php

namespace App\Services;

use App\Models\Complaint;

/**
 * Generates sequential, human-readable tracking IDs such as SC-2026-000001.
 *
 * The next number is derived from the highest tracking ID already stored for the
 * current year (soft-deleted complaints included, so IDs are never re-used).
 * Must be called inside a database transaction: the row lock taken here
 * serialises concurrent submissions on MySQL/InnoDB, and the unique index on
 * `complaints.tracking_id` is the final safety net (ComplaintService retries).
 */
class TrackingIdService
{
    public function __construct(protected SettingsService $settings) {}

    public function prefixForYear(?int $year = null): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $this->settings->get('tracking_prefix', 'SC')) ?: 'SC');

        return sprintf('%s-%d-', $prefix, $year ?? now()->year);
    }

    public function next(?int $year = null): string
    {
        $base = $this->prefixForYear($year);

        $last = Complaint::withTrashed()
            ->where('tracking_id', 'like', $base.'%')
            ->orderByDesc('tracking_id')
            ->lockForUpdate()
            ->value('tracking_id');

        $sequence = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    /** Normalise user input ("sc 2026 1", " SC-2026-000001 ") into canonical form. */
    public static function normalize(?string $input): string
    {
        $value = strtoupper(trim((string) $input));

        if (preg_match('/^([A-Z]+)[\s\-_]*(\d{4})[\s\-_]*(\d{1,6})$/', $value, $m)) {
            return sprintf('%s-%s-%s', $m[1], $m[2], str_pad($m[3], 6, '0', STR_PAD_LEFT));
        }

        return $value;
    }
}
