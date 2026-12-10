<?php

namespace App\Http\Controllers\Resident;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $counts = $user->complaints()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('resident.dashboard', [
            'user' => $user->load('location'),
            'counts' => [
                'total' => (int) $counts->sum(),
                'open' => (int) collect(ComplaintStatus::activeValues())->sum(fn ($s) => $counts[$s] ?? 0),
                'resolved' => (int) ($counts[ComplaintStatus::Resolved->value] ?? 0),
                'closed' => (int) ($counts[ComplaintStatus::Closed->value] ?? 0),
            ],
            'recent' => $user->complaints()->with(['category', 'assignee'])->latest()->limit(5)->get(),
            'awaitingFeedback' => $user->complaints()->where('status', ComplaintStatus::Resolved->value)->doesntHave('feedback')->latest('resolved_at')->get(),
            'announcements' => Announcement::visible()->limit(3)->get(),
        ]);
    }
}
