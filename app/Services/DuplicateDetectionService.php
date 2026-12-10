<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\User;

/**
 * Database-backed duplicate complaint detection.
 *
 * A complaint is considered a duplicate when an *active* complaint
 * (Pending / Assigned / In Progress) already exists in the same category for
 * the same resident — or, when the match scope is "user_or_unit", for the same
 * block + house/flat.
 */
class DuplicateDetectionService
{
    public function __construct(protected SettingsService $settings) {}

    public function findActiveDuplicate(
        User $user,
        int $categoryId,
        ?int $locationId,
        ?string $houseNo,
        ?int $ignoreComplaintId = null,
    ): ?Complaint {
        $matchUnit = $this->settings->get('duplicate_match_scope') === 'user_or_unit'
            && $locationId && filled($houseNo);

        return Complaint::query()
            ->active()
            ->where('category_id', $categoryId)
            ->where(function ($q) use ($user, $matchUnit, $locationId, $houseNo) {
                $q->where('user_id', $user->id);

                if ($matchUnit) {
                    $q->orWhere(fn ($q) => $q->where('location_id', $locationId)->where('house_no', trim($houseNo)));
                }
            })
            ->when($ignoreComplaintId, fn ($q) => $q->whereKeyNot($ignoreComplaintId))
            // Prefer the original (root) report, then the oldest one.
            ->orderBy('is_duplicate')
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();
    }

    /** Whether this user may file a repeat report while an earlier one is still open. */
    public function userMaySubmitDuplicate(User $user): bool
    {
        return $this->settings->duplicatesAllowedGlobally() || $user->can_submit_duplicates;
    }

    /**
     * Pre-flight check used by the submission form (AJAX) and the service layer.
     *
     * @return array{duplicate: bool, allowed: bool, existing: ?Complaint}
     */
    public function evaluate(User $user, int $categoryId, ?int $locationId, ?string $houseNo, ?int $ignoreId = null): array
    {
        $existing = $this->findActiveDuplicate($user, $categoryId, $locationId, $houseNo, $ignoreId);

        return [
            'duplicate' => $existing !== null,
            'allowed' => $existing === null || $this->userMaySubmitDuplicate($user),
            'existing' => $existing,
        ];
    }
}
