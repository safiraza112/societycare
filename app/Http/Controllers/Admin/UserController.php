<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Location;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected UserManagementService $users) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['pending', 'residents', 'staff', 'admins'], true)
            ? $request->query('tab') : 'residents';

        $query = User::query()->with('location')->withCount('complaints');

        match ($tab) {
            'pending' => $query->pendingApproval(),
            'residents' => $query->role(UserRole::Resident)->where('is_approved', true),
            'staff' => $query->role(UserRole::Staff)->withCount(['assignedComplaints as open_tasks_count' => fn ($q) => $q->active()]),
            'admins' => $query->role(UserRole::Admin),
        };

        $search = trim((string) $request->query('q'));

        $users = $query
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")
                ->orWhere('house_no', 'like', "%$search%")))
            ->when($request->query('location'), fn ($q, $loc) => $q->where('location_id', $loc))
            ->orderBy($tab === 'pending' ? 'created_at' : 'name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'tab' => $tab,
            'search' => $search,
            'locations' => Location::orderBy('name')->get(),
            'tabCounts' => [
                'pending' => User::pendingApproval()->count(),
                'residents' => User::role(UserRole::Resident)->where('is_approved', true)->count(),
                'staff' => User::role(UserRole::Staff)->count(),
                'admins' => User::role(UserRole::Admin)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => $request->query('role', UserRole::Staff->value), 'locale' => 'en']),
            'locations' => Location::active()->where('type', 'block')->orderBy('name')->get(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated(), $request->user());

        return redirect()->route('admin.users.index', ['tab' => $this->tabFor($user)])
            ->with('success', __('app.flash.user_created', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'locations' => Location::where('type', 'block')->orderBy('name')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated(), $request->user());

        return redirect()->route('admin.users.index', ['tab' => $this->tabFor($user)])
            ->with('success', __('app.flash.user_updated', ['name' => $user->name]));
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->users->approve($user, $request->user());

        return back()->with('success', __('app.flash.resident_approved', ['name' => $user->name]));
    }

    public function reject(User $user): RedirectResponse
    {
        $name = $user->name;
        $this->users->reject($user);

        return back()->with('success', __('app.flash.resident_rejected', ['name' => $name]));
    }

    public function toggleDuplicates(User $user): RedirectResponse
    {
        $this->users->toggleDuplicatePermission($user);

        return back()->with('success', __($user->can_submit_duplicates ? 'app.flash.duplicates_granted' : 'app.flash.duplicates_revoked', ['name' => $user->name]));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->users->toggleActive($user, $request->user());

        return back()->with('success', __($user->is_active ? 'app.flash.user_activated' : 'app.flash.user_deactivated', ['name' => $user->name]));
    }

    protected function tabFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Staff => 'staff',
            UserRole::Admin => 'admins',
            default => $user->is_approved ? 'residents' : 'pending',
        };
    }
}
