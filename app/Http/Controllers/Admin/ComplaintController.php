<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignComplaintRequest;
use App\Http\Requests\StatusUpdateRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Location;
use App\Models\User;
use App\Services\ComplaintService;
use App\Services\TrackingIdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'category', 'location', 'priority', 'duplicate', 'assignee', 'from', 'to']);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return view('admin.complaints.index', [
            'complaints' => Complaint::query()
                ->with(['category', 'location', 'user', 'assignee', 'parent'])
                ->withCount('duplicates')
                ->filter($filters)
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'staff' => User::activeStaff()->orderBy('name')->get(),
            'statuses' => ComplaintStatus::cases(),
            'priorities' => ComplaintPriority::cases(),
        ]);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        $complaint->load([
            'category', 'location', 'user.location', 'assignee', 'assigner', 'parent', 'feedback',
            'attachments', 'duplicates.user', 'duplicates.location', 'timeline.user', 'timeline.attachments',
        ]);

        return view('admin.complaints.show', [
            'complaint' => $complaint,
            'staff' => User::activeStaff()->withCount(['assignedComplaints as open_tasks_count' => fn ($q) => $q->active()])->orderBy('name')->get(),
            'transitions' => $this->complaints->allowedTransitions($complaint, $request->user()),
        ]);
    }

    public function assign(AssignComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        try {
            $this->complaints->assign(
                $complaint,
                User::findOrFail($request->validated('staff_id')),
                $request->user(),
                $request->validated('note'),
                $request->boolean('apply_to_linked'),
            );
        } catch (InvalidStatusTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('app.flash.assigned', ['id' => $complaint->tracking_id]));
    }

    public function updateStatus(StatusUpdateRequest $request, Complaint $complaint): RedirectResponse
    {
        try {
            $this->complaints->changeStatus(
                $complaint,
                ComplaintStatus::from($request->validated('status')),
                $request->user(),
                $request->validated('remarks'),
                $request->file('photos', []),
                $request->boolean('apply_to_linked'),
            );
        } catch (InvalidStatusTransitionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('app.flash.status_updated'));
    }

    public function link(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate(
            ['parent_tracking_id' => ['required', 'string', 'max:40']],
            [],
            ['parent_tracking_id' => __('app.fields.tracking_id')]
        );

        $parent = Complaint::where('tracking_id', TrackingIdService::normalize($data['parent_tracking_id']))->first();

        if (! $parent) {
            return back()->withErrors(['parent_tracking_id' => __('app.track.not_found_short')]);
        }

        $this->complaints->linkToParent($complaint, $parent, $request->user());

        return back()->with('success', __('app.flash.linked', ['id' => $parent->rootComplaint()->tracking_id]));
    }

    public function unlink(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->complaints->unlinkFromParent($complaint, $request->user());

        return back()->with('success', __('app.flash.unlinked'));
    }

    public function destroy(Complaint $complaint): RedirectResponse
    {
        $id = $complaint->tracking_id;
        $this->complaints->delete($complaint);

        return redirect()->route('admin.complaints.index')->with('success', __('app.flash.complaint_deleted', ['id' => $id]));
    }
}
