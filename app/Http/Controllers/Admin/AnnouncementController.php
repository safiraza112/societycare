<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::with('author')->orderByDesc('is_pinned')->latest()->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.form', ['announcement' => new Announcement(['level' => 'general', 'is_published' => true])]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        Announcement::create($this->payload($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('admin.announcements.index')->with('success', __('app.flash.announcement_saved'));
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->payload($request));

        return redirect()->route('admin.announcements.index')->with('success', __('app.flash.announcement_saved'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', __('app.flash.deleted'));
    }

    protected function payload(AnnouncementRequest $request): array
    {
        $data = $request->validated();

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'level' => $data['level'],
            'is_pinned' => $request->boolean('is_pinned'),
            'is_published' => $request->boolean('is_published'),
            'published_at' => $data['published_at'] ?? now(),
            'expires_at' => $data['expires_at'] ?? null,
        ];
    }
}
