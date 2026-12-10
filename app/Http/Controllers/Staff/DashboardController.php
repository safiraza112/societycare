<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $counts = $user->assignedComplaints()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('staff.dashboard', [
            'counts' => [
                'assigned' => (int) ($counts[ComplaintStatus::Assigned->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'resolved_month' => $user->assignedComplaints()->where('resolved_at', '>=', now()->startOfMonth())->count(),
                'total' => (int) $counts->sum(),
            ],
            'rating' => Feedback::where('staff_id', $user->id)->avg('rating'),
            'reviews' => Feedback::where('staff_id', $user->id)->count(),
            'queue' => $user->assignedComplaints()->active()
                ->with(['category', 'location'])
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
                ->oldest()
                ->limit(8)
                ->get(),
            'recentFeedback' => Feedback::where('staff_id', $user->id)->with('complaint')->latest()->limit(4)->get(),
        ]);
    }
}
