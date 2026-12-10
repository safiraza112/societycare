<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Complaint;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'announcements' => Announcement::visible()->limit(4)->get(),
            'categories' => Category::active()->orderBy('name')->get(),
            'stats' => [
                'total' => Complaint::count(),
                'resolved' => Complaint::whereIn('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Closed->value])->count(),
                'open' => Complaint::active()->count(),
            ],
        ]);
    }

    public function notices(): View
    {
        return view('public.notices', [
            'announcements' => Announcement::visible()->with('author')->paginate(10),
        ]);
    }
}
