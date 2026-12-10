<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Complaint;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(protected SettingsService $settings) {}

    public function edit(): View
    {
        return view('admin.settings', [
            'values' => $this->settings->all(),
            'overrideUsers' => User::where('can_submit_duplicates', true)->with('location')->orderBy('name')->get(),
            'duplicateCount' => Complaint::where('is_duplicate', true)->count(),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['tracking_prefix'] = strtoupper($data['tracking_prefix']);
        $data['allow_registration'] = $request->boolean('allow_registration');
        $data['email_notifications'] = $request->boolean('email_notifications');

        $this->settings->setMany($data);

        return back()->with('success', __('app.flash.settings_saved'));
    }
}
