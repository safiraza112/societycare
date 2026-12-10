@php $user = auth()->user(); @endphp
<header class="topbar">
    <button type="button" class="topbar-btn d-lg-none" data-sc-toggle="sidebar" aria-label="{{ __('app.nav.menu') }}">
        <i class="bi bi-list"></i>
    </button>

    <form class="topbar-search" method="GET" action="{{ route('portal.track') }}" role="search">
        <i class="bi bi-search"></i>
        <input id="quick-track" type="search" name="id" class="form-control" value="{{ request()->routeIs('portal.track') ? request('id') : '' }}"
               placeholder="{{ __('app.topbar.search_placeholder') }}" aria-label="{{ __('app.nav.track') }}" autocomplete="off" spellcheck="false">
        <kbd>/</kbd>
    </form>

    <div class="topbar-actions">
        @include('layouts.partials.language-menu')

        {{-- Notification bell --}}
        <div class="dropdown">
            <button class="topbar-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="{{ __('app.topbar.notifications') }}">
                <i class="bi bi-bell"></i>
                @if ($unreadCount > 0)
                    <span class="bell-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end notif-menu">
                <div class="notif-head">
                    <strong class="text-heading small">{{ __('app.topbar.notifications') }}</strong>
                    @if ($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button class="btn btn-link btn-sm p-0 small">{{ __('app.topbar.mark_all_read') }}</button>
                        </form>
                    @endif
                </div>
                <div style="max-height: 380px; overflow-y: auto">
                    @forelse ($latestNotifications as $n)
                        @php $p = \App\Notifications\ActivityNotification::present($n->data); @endphp
                        <a href="{{ route('notifications.read', $n->id) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                            <span class="notif-icon"><i class="bi {{ $p['icon'] }}"></i></span>
                            <span class="min-w-0">
                                <span class="notif-title d-block">{{ $p['title'] }}</span>
                                <span class="notif-body d-block text-truncate">{{ $p['body'] }}</span>
                                <span class="notif-time">{{ $n->created_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    @empty
                        <div class="text-center text-muted small py-4 px-3">
                            <i class="bi bi-bell-slash d-block mb-1 fs-5 text-subtle"></i>{{ __('app.topbar.no_notifications') }}
                        </div>
                    @endforelse
                </div>
                <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2 border-top fw-medium">{{ __('app.topbar.view_all') }}</a>
            </div>
        </div>

        {{-- Profile --}}
        <div class="dropdown">
            <button class="topbar-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <x-avatar :user="$user" />
                <span class="d-none d-xl-inline text-heading">{{ \Illuminate\Support\Str::limit($user->name, 18) }}</span>
                <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" style="min-width: 240px">
                <div class="px-3 py-2">
                    <div class="small text-muted">{{ __('app.topbar.signed_in_as') }}</div>
                    <div class="fw-semibold text-heading text-truncate">{{ $user->name }}</div>
                    <div class="small text-muted text-truncate ltr">{{ $user->email }}</div>
                    <span class="pill pill-gray no-dot mt-1">{{ $user->role->label() }}</span>
                </div>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i>{{ __('app.nav.profile') }}</a>
                <a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i>{{ __('app.nav.notifications') }}</a>
                <a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-house"></i>{{ __('app.nav.home') }}</a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right text-danger"></i>{{ __('app.nav.logout') }}</button>
                </form>
            </div>
        </div>
    </div>
</header>
