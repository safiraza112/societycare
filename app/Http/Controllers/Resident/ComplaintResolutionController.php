<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedbackRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Rating/feedback and reopen actions for resolved complaints. */
class ComplaintResolutionController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    public function feedback(FeedbackRequest $request, Complaint $complaint): RedirectResponse
    {
        $this->complaints->submitFeedback(
            $complaint, $request->user(), (int) $request->validated('rating'), $request->validated('comments')
        );

        return back()->with('success', __('app.flash.feedback_thanks'));
    }

    public function reopen(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('reopen', $complaint);

        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:2000']],
            [],
            ['reason' => __('app.fields.reopen_reason')]
        );

        $this->complaints->reopen($complaint, $request->user(), $data['reason']);

        return back()->with('success', __('app.flash.complaint_reopened'));
    }
}
