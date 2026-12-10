<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ComplaintStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StatusUpdateRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'priority', 'category']);
        $scope = $request->query('scope', 'open');

        $tasks = $request->user()->assignedComplaints()
            ->with(['category', 'location', 'user'])
            ->filter($filters)
            ->when($scope === 'open' && empty($filters['status']), fn ($q) => $q->active())
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->latest('assigned_at')
            ->paginate(15)
            ->withQueryString();

        return view('staff.tasks.index', [
            'tasks' => $tasks,
            'filters' => $filters,
            'scope' => $scope,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        $complaint->load([
            'category', 'location', 'user', 'parent', 'feedback', 'attachments',
            'duplicates.user', 'timeline.user', 'timeline.attachments',
        ]);

        return view('staff.tasks.show', [
            'complaint' => $complaint,
            'transitions' => $this->complaints->allowedTransitions($complaint, $request->user()),
        ]);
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

        return redirect()->route('staff.tasks.show', $complaint)->with('success', __('app.flash.status_updated'));
    }
}
