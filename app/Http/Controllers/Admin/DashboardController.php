<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AnalyticsService $analytics): View
    {
        return view('admin.dashboard', [
            'summary' => $analytics->summary(),
            'charts' => [
                'category' => $analytics->byCategory(),
                'status' => $analytics->byStatus(),
                'location' => $analytics->byLocation(),
                'duplicates' => $analytics->duplicatesByCategory(),
                'trend' => $analytics->monthlyTrend(),
                'staff' => $analytics->staffPerformance(),
            ],
            'mostRepeated' => $analytics->mostRepeated(),
            'latest' => Complaint::with(['category', 'location', 'user', 'assignee'])->latest()->limit(6)->get(),
            'pendingResidents' => User::pendingApproval()->with('location')->latest()->limit(5)->get(),
        ]);
    }
}
