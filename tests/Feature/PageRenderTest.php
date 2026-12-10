<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smoke-tests that every page renders in every supported language. */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pages_render_in_all_languages(): void
    {
        $block = $this->block();
        $category = $this->category();
        $resident = $this->resident($block);
        $staff = $this->staff();
        $admin = $this->admin();

        $this->actingAs($resident)->post('/resident/complaints', $this->complaintPayload($category, $block));
        $complaint = Complaint::firstOrFail();
        $this->actingAs($admin)->post(route('admin.complaints.assign', $complaint), ['staff_id' => $staff->id]);

        auth()->logout();

        $pages = [
            [null, ['/', '/track', '/track?id='.$complaint->tracking_id, '/notices', '/login', '/register', '/forgot-password', '/reset-password/token']],
            [$resident, ['/resident/dashboard', '/resident/complaints', '/resident/complaints/create', route('resident.complaints.show', $complaint), '/portal/track?id='.$complaint->tracking_id, '/profile', '/notifications']],
            [$staff, ['/staff/dashboard', '/staff/tasks', '/staff/tasks?scope=all', route('staff.tasks.show', $complaint)]],
            [$admin, ['/admin/dashboard', '/admin/complaints', route('admin.complaints.show', $complaint), '/admin/users', '/admin/users?tab=pending', '/admin/users?tab=staff', '/admin/users/create', route('admin.users.edit', $resident), '/admin/categories', route('admin.categories.edit', $category), '/admin/locations', '/admin/announcements', '/admin/announcements/create', '/admin/settings']],
        ];

        foreach (User::SUPPORTED_LOCALES as $locale) {
            foreach ($pages as [$user, $urls]) {
                foreach ($urls as $url) {
                    $request = $user ? $this->actingAs($user) : $this;
                    $r = $request->withSession(['locale' => $locale])->get($url);
                    $this->assertSame(200, $r->status(), "$url [$locale] -> ".$r->headers->get('Location'));
                }
                if ($user) {
                    auth()->logout();
                }
            }
        }
    }

    public function test_custom_error_pages(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee(__('app.errors.404_title'));
    }
}
