<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SettingsService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
        protected NotificationService $notifications,
    ) {}

    public function create(): View
    {
        return view('auth.register', [
            'blocks' => Location::active()->where('type', 'block')->orderBy('name')->get(),
            'registrationOpen' => (bool) $this->settings->get('allow_registration', true),
        ]);
    }

    /**
     * Residents self-register with their block and house/flat. Accounts are stored
     * with is_approved = false and must be approved by management before the
     * resident can file complaints.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->settings->get('allow_registration', true), 403, __('app.auth.registration_closed'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)->where('type', 'block')],
            'house_no' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ], [], [
            'name' => __('app.fields.name'),
            'email' => __('app.fields.email'),
            'phone' => __('app.fields.phone'),
            'location_id' => __('app.fields.block'),
            'house_no' => __('app.fields.house_no'),
            'password' => __('app.fields.password'),
            'terms' => __('app.auth.terms_short'),
        ]);

        $user = DB::transaction(fn () => User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => UserRole::Resident,
            'location_id' => $validated['location_id'],
            'house_no' => trim($validated['house_no']),
            'is_approved' => false,
            'is_active' => true,
            'locale' => app()->getLocale(),
        ]));

        event(new Registered($user));
        $this->notifications->registrationPending($user);

        Auth::login($user);
        $request->session()->put('locale', $user->locale);

        return redirect()->route('resident.dashboard')->with('success', __('app.flash.registered_pending'));
    }
}
