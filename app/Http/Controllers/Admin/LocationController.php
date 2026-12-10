<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('admin.locations.index', [
            'locations' => $this->listing(),
            'location' => new Location(['type' => 'block', 'is_active' => true]),
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.locations.index')->with('success', __('app.flash.saved'));
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.index', ['locations' => $this->listing(), 'location' => $location]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.locations.index')->with('success', __('app.flash.saved'));
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->residents()->exists() || $location->complaints()->withTrashed()->exists()) {
            $location->update(['is_active' => false]);

            return back()->with('warning', __('app.flash.in_use_deactivated'));
        }

        $location->delete();

        return back()->with('success', __('app.flash.deleted'));
    }

    protected function listing()
    {
        return Location::withCount(['residents', 'complaints', 'complaints as open_count' => fn ($q) => $q->active()])
            ->orderBy('type')->orderBy('name')->get();
    }
}
