<?php

namespace App\Http\Controllers\Resident;

use App\Enums\ComplaintPriority;
use App\Exceptions\DuplicateComplaintException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\UpdateComplaintRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Location;
use App\Services\ComplaintService;
use App\Services\DuplicateDetectionService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(
        protected ComplaintService $complaints,
        protected DuplicateDetectionService $duplicates,
        protected SettingsService $settings,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'category', 'priority']);

        return view('resident.complaints.index', [
            'complaints' => $request->user()->complaints()
                ->with(['category', 'assignee', 'location'])
                ->filter($filters)
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('resident.complaints.form', $this->formData($request) + ['complaint' => new Complaint([
            'location_id' => $request->user()->location_id,
            'house_no' => $request->user()->house_no,
            'priority' => ComplaintPriority::Medium,
        ])]);
    }

    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        try {
            $complaint = $this->complaints->submit(
                $request->user(),
                $request->validated(),
                $request->file('attachments', []),
            );
        } catch (DuplicateComplaintException $e) {
            return back()->withInput()->with('duplicate_complaint', [
                'tracking_id' => $e->existing->tracking_id,
                'title' => $e->existing->title,
                'status' => $e->existing->status->value,
                'created_at' => $e->existing->created_at->toIso8601String(),
            ]);
        }

        $message = $complaint->is_duplicate
            ? __('app.flash.complaint_submitted_duplicate', ['id' => $complaint->tracking_id, 'parent' => $complaint->parent->tracking_id])
            : __('app.flash.complaint_submitted', ['id' => $complaint->tracking_id]);

        return redirect()->route('resident.complaints.show', $complaint)->with('success', $message);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        $complaint->load([
            'category', 'location', 'assignee', 'parent', 'feedback',
            'attachments', 'duplicates', 'timeline.user', 'timeline.attachments',
        ]);

        return view('resident.complaints.show', ['complaint' => $complaint]);
    }

    public function edit(Request $request, Complaint $complaint): View
    {
        $this->authorize('update', $complaint);

        return view('resident.complaints.form', $this->formData($request) + ['complaint' => $complaint->load('attachments')]);
    }

    public function update(UpdateComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        try {
            $this->complaints->update($complaint, $request->user(), $request->validated(), $request->file('attachments', []));
        } catch (DuplicateComplaintException $e) {
            return back()->withInput()->with('duplicate_complaint', [
                'tracking_id' => $e->existing->tracking_id,
                'title' => $e->existing->title,
                'status' => $e->existing->status->value,
                'created_at' => $e->existing->created_at->toIso8601String(),
            ]);
        }

        return redirect()->route('resident.complaints.show', $complaint)->with('success', __('app.flash.complaint_updated'));
    }

    public function destroy(Complaint $complaint): RedirectResponse
    {
        $this->authorize('delete', $complaint);

        $id = $complaint->tracking_id;
        $this->complaints->delete($complaint);

        return redirect()->route('resident.complaints.index')->with('success', __('app.flash.complaint_deleted', ['id' => $id]));
    }

    /** Live pre-submission check used by the complaint form. */
    public function duplicateCheck(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'house_no' => ['nullable', 'string', 'max:30'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $ignore = isset($data['ignore'])
            ? $request->user()->complaints()->whereKey($data['ignore'])->value('id')
            : null;

        $result = $this->duplicates->evaluate(
            $request->user(), (int) $data['category_id'], $data['location_id'] ?? null, $data['house_no'] ?? null, $ignore
        );

        $existing = $result['existing'];
        $ownedByUser = $existing && (int) $existing->user_id === (int) $request->user()->id;

        return response()->json([
            'duplicate' => $result['duplicate'],
            'allowed' => $result['allowed'],
            'tracking_id' => $existing?->tracking_id,
            'status' => $existing?->status->label(),
            'own' => $ownedByUser,
            'message' => ! $existing ? null : ($result['allowed']
                ? __('app.complaints.duplicate_will_link', ['id' => $existing->tracking_id])
                : __('app.flash.duplicate_blocked', ['id' => $existing->tracking_id])),
            'track_url' => $existing ? route('portal.track', ['id' => $existing->tracking_id]) : null,
        ]);
    }

    protected function formData(Request $request): array
    {
        $user = $request->user();

        return [
            'categories' => Category::active()->orderBy('name')->get(),
            'locations' => Location::active()->orderBy('type')->orderBy('name')->get(),
            'priorities' => ComplaintPriority::cases(),
            'activeComplaints' => $user->complaints()->active()->with('category')->latest()->get(),
            'duplicatePolicy' => $this->settings->get('duplicate_policy'),
            'userMayDuplicate' => $this->duplicates->userMaySubmitDuplicate($user),
            'maxAttachments' => (int) $this->settings->get('max_attachments', 4),
            'maxAttachmentKb' => (int) $this->settings->get('max_attachment_kb', 5120),
        ];
    }
}
