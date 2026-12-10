@php
    $user = auth()->user();
    $is = fn (...$patterns) => request()->routeIs(...$patterns) ? 'active' : '';
@endphp
<aside class="sidebar" aria-label="{{ __('app.nav.menu') }}">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <x-brand-mark />
        <span class="brand-text">
            <strong>{{ __('app.app_name') }}</strong>
            <span>{{ $settings->get('society_name') }}</span>
        </span>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-section">{{ __('app.nav.overview') }}</div>

        @if ($user->isResident())
            <a href="{{ route('resident.dashboard') }}" class="sidebar-link {{ $is('resident.dashboard') }}" title="{{ __('app.nav.dashboard') }}">
                <i class="bi bi-grid-1x2"></i><span>{{ __('app.nav.dashboard') }}</span>
            </a>
            <a href="{{ route('resident.complaints.index') }}" class="sidebar-link {{ $is('resident.complaints.index', 'resident.complaints.show', 'resident.complaints.edit') }}" title="{{ __('app.nav.my_complaints') }}">
                <i class="bi bi-card-checklist"></i><span>{{ __('app.nav.my_complaints') }}</span>
                @if ($sidebarCounts['open'] ?? 0)<span class="count">{{ $sidebarCounts['open'] }}</span>@endif
            </a>
            @if ($user->is_approved)
                <a href="{{ route('resident.complaints.create') }}" class="sidebar-link {{ $is('resident.complaints.create') }}" title="{{ __('app.nav.new_complaint') }}">
                    <i class="bi bi-plus-square"></i><span>{{ __('app.nav.new_complaint') }}</span>
                </a>
            @endif
        @elseif ($user->isStaff())
            <a href="{{ route('staff.dashboard') }}" class="sidebar-link {{ $is('staff.dashboard') }}" title="{{ __('app.nav.dashboard') }}">
                <i class="bi bi-grid-1x2"></i><span>{{ __('app.nav.dashboard') }}</span>
            </a>
            <a href="{{ route('staff.tasks.index') }}" class="sidebar-link {{ $is('staff.tasks.*') }}" title="{{ __('app.nav.tasks') }}">
                <i class="bi bi-wrench-adjustable-circle"></i><span>{{ __('app.nav.tasks') }}</span>
                @if ($sidebarCounts['open'] ?? 0)<span class="count">{{ $sidebarCounts['open'] }}</span>@endif
            </a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ $is('admin.dashboard') }}" title="{{ __('app.nav.dashboard') }}">
                <i class="bi bi-bar-chart-line"></i><span>{{ __('app.nav.dashboard') }}</span>
            </a>
            <a href="{{ route('admin.complaints.index') }}" class="sidebar-link {{ $is('admin.complaints.*') }}" title="{{ __('app.nav.all_complaints') }}">
                <i class="bi bi-inboxes"></i><span>{{ __('app.nav.all_complaints') }}</span>
                @if ($sidebarCounts['unassigned'] ?? 0)<span class="count count-alert">{{ $sidebarCounts['unassigned'] }}</span>@endif
            </a>

            <div class="nav-section">{{ __('app.nav.management') }}</div>
            <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ $is('admin.users.*') }}" title="{{ __('app.nav.users') }}">
                <i class="bi bi-people"></i><span>{{ __('app.nav.users') }}</span>
                @if ($sidebarCounts['pending_users'] ?? 0)<span class="count count-alert">{{ $sidebarCounts['pending_users'] }}</span>@endif
            </a>
            <a href="{{ route('admin.announcements.index') }}" class="sidebar-link {{ $is('admin.announcements.*') }}" title="{{ __('app.nav.announcements') }}">
                <i class="bi bi-megaphone"></i><span>{{ __('app.nav.announcements') }}</span>
            </a>

            <div class="nav-section">{{ __('app.nav.configuration') }}</div>
            <a href="{{ route('admin.categories.index') }}" class="sidebar-link {{ $is('admin.categories.*') }}" title="{{ __('app.nav.categories') }}">
                <i class="bi bi-tags"></i><span>{{ __('app.nav.categories') }}</span>
            </a>
            <a href="{{ route('admin.locations.index') }}" class="sidebar-link {{ $is('admin.locations.*') }}" title="{{ __('app.nav.locations') }}">
                <i class="bi bi-buildings"></i><span>{{ __('app.nav.locations') }}</span>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="sidebar-link {{ $is('admin.settings.*') }}" title="{{ __('app.nav.settings') }}">
                <i class="bi bi-sliders"></i><span>{{ __('app.nav.settings') }}</span>
            </a>
        @endif

        <div class="nav-section">{{ __('app.nav.account') }}</div>
        <a href="{{ route('portal.track') }}" class="sidebar-link {{ $is('portal.track') }}" title="{{ __('app.nav.track') }}">
            <i class="bi bi-search"></i><span>{{ __('app.nav.track') }}</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="sidebar-link {{ $is('notifications.*') }}" title="{{ __('app.nav.notifications') }}">
            <i class="bi bi-bell"></i><span>{{ __('app.nav.notifications') }}</span>
        </a>
        <a href="{{ route('profile.edit') }}" class="sidebar-link {{ $is('profile.*') }}" title="{{ __('app.nav.profile') }}">
            <i class="bi bi-person-gear"></i><span>{{ __('app.nav.profile') }}</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="sidebar-link w-100 border-0 bg-transparent d-none d-lg-flex" data-sc-toggle="sidebar" title="{{ __('app.nav.collapse') }}">
            <i class="bi bi-layout-sidebar-inset collapse-icon"></i><span>{{ __('app.nav.collapse') }}</span>
        </button>
    </div>
</aside>
