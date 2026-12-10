<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;

class ComplaintCommentController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    public function store(CommentRequest $request, Complaint $complaint): RedirectResponse
    {
        $this->complaints->addComment($complaint, $request->user(), $request->validated('body'));

        return back()->withFragment('discussion')->with('success', __('app.flash.comment_added'));
    }
}
