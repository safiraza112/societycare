<?php

namespace App\Http\Controllers;

use App\Enums\TimelineEntryType;
use App\Models\Complaint;
use App\Services\TrackingIdService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tracking-ID lookup. The public page shows only non-personal information
 * (status timeline, category, block, technician, official remarks); the
 * in-portal variant renders the same result inside the dashboard shell.
 */
class TrackingController extends Controller
{
    public function public(Request $request): View
    {
        return view('public.track', $this->lookup($request));
    }

    public function portal(Request $request): View
    {
        return view('portal.track', $this->lookup($request));
    }

    protected function lookup(Request $request): array
    {
        $request->validate(['id' => ['nullable', 'string', 'max:40']]);

        $query = TrackingIdService::normalize($request->query('id'));
        $complaint = null;

        if ($query !== '') {
            $complaint = Complaint::query()
                ->with([
                    'category', 'location', 'assignee', 'parent', 'feedback',
                    'timeline' => fn ($q) => $q->whereIn('type', [
                        TimelineEntryType::StatusChange->value,
                        TimelineEntryType::Assignment->value,
                        TimelineEntryType::System->value,
                    ])->with('user'),
                ])
                ->where('tracking_id', $query)
                ->first();
        }

        return ['query' => $query, 'complaint' => $complaint, 'searched' => $query !== ''];
    }
}
