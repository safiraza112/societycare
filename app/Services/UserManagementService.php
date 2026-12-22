<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Resident approval workflow and account administration. */
class UserManagementService
{
    public function __construct(protected NotificationService $notifications) {}

    public function approve(User $resident, User $admin): User
    {
        if ($resident->is_approved) {
            return $resident;
        }

        $resident->forceFill([
            'email_verified_at' => now(),
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => $admin->id,
            'is_active' => true,
        ])->save();

        $this->notifications->accountApproved($resident);

        return $resident;
    }

    /** Reject a pending registration (removes the account; unapproved residents cannot own complaints). */
    public function reject(User $resident): void
    {
        if ($resident->is_approved || $resident->complaints()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['user' => __('app.flash.cannot_reject')]);
        }

        DB::transaction(function () use ($resident) {
            $resident->notifications()->delete();
            $resident->delete();
        });
    }

    public function toggleDuplicatePermission(User $user): User
    {
        $user->forceFill(['can_submit_duplicates' => ! $user->can_submit_duplicates])->save();

        return $user;
    }

    public function toggleActive(User $user, User $admin): User
    {
        if ($user->is($admin)) {
            throw ValidationException::withMessages(['user' => __('app.flash.cannot_deactivate_self')]);
        }

        if ($user->isAdmin() && $user->is_active && User::role(UserRole::Admin)->active()->count() <= 1) {
            throw ValidationException::withMessages(['user' => __('app.flash.last_admin')]);
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return $user;
    }

    public function create(array $data, User $admin): User
    {
        $role = UserRole::from($data['role']);

        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => $role,
            'designation' => $role === UserRole::Staff ? ($data['designation'] ?? null) : null,
            'location_id' => $role === UserRole::Resident ? ($data['location_id'] ?? null) : null,
            'house_no' => $role === UserRole::Resident ? ($data['house_no'] ?? null) : null,
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => $admin->id,
            'is_active' => true,
            'can_submit_duplicates' => (bool) ($data['can_submit_duplicates'] ?? false),
            'locale' => $data['locale'] ?? 'en',
        ]);
    }

    public function update(User $user, array $data, User $admin): User
    {
        $role = UserRole::from($data['role']);

        if ($user->is($admin) && $role !== UserRole::Admin) {
            throw ValidationException::withMessages(['role' => __('app.flash.cannot_demote_self')]);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'designation' => $role === UserRole::Staff ? ($data['designation'] ?? null) : null,
            'location_id' => $role === UserRole::Resident ? ($data['location_id'] ?? null) : null,
            'house_no' => $role === UserRole::Resident ? ($data['house_no'] ?? null) : null,
            'locale' => $data['locale'] ?? $user->locale,
        ]);
        $user->role = $role;
        $user->can_submit_duplicates = (bool) ($data['can_submit_duplicates'] ?? false);

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        if (! $user->is_approved && $role !== UserRole::Resident) {
            $user->forceFill(['is_approved' => true, 'approved_at' => now(), 'approved_by' => $admin->id]);
        }

        $user->save();

        return $user;
    }
}
