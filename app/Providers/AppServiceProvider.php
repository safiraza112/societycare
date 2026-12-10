<?php

namespace App\Providers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\ComplaintService;
use App\Services\DuplicateDetectionService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Services\TrackingIdService;
use App\Services\UserManagementService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(TrackingIdService::class);
        $this->app->singleton(DuplicateDetectionService::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(ComplaintService::class);
        $this->app->singleton(AnalyticsService::class);
        $this->app->singleton(UserManagementService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Society branding + unread notifications for the authenticated shell.
        View::composer(['components.layouts.app', 'components.layouts.public', 'components.layouts.auth', 'layouts.partials.sidebar'], function ($view) {
            $view->with('settings', app(SettingsService::class));
        });

        View::composer('layouts.partials.sidebar', function ($view) {
            $user = auth()->user();
            $counts = [];

            if ($user?->isResident()) {
                $counts['open'] = $user->complaints()->active()->count();
            } elseif ($user?->isStaff()) {
                $counts['open'] = $user->assignedComplaints()->active()->count();
            } elseif ($user?->isAdmin()) {
                $counts['unassigned'] = Complaint::where('status', ComplaintStatus::Pending->value)->whereNull('assigned_to')->count();
                $counts['pending_users'] = User::pendingApproval()->count();
            }

            $view->with('sidebarCounts', $counts);
        });

        View::composer('layouts.partials.topbar', function ($view) {
            $user = auth()->user();
            $view->with([
                'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
                'latestNotifications' => $user ? $user->notifications()->latest()->limit(6)->get() : collect(),
            ]);
        });
    }
}
