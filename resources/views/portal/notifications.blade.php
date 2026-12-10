<x-layouts.app :title="__('app.notifications.title')">
    <x-page-header :title="__('app.notifications.title')" :subtitle="__('app.notifications.subtitle')">
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                <button class="btn btn-outline-secondary"><i class="bi bi-check2-all"></i>{{ __('app.topbar.mark_all_read') }}</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="sc-card">
        <ul class="nav nav-underline">
            <li class="nav-item"><a class="nav-link {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('notifications.index') }}">{{ __('app.notifications.filter_all') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">{{ __('app.notifications.filter_unread') }}
                <span class="tab-count">{{ auth()->user()->unreadNotifications()->count() }}</span></a></li>
        </ul>
        @forelse ($notifications as $n)
            @php $p = \App\Notifications\ActivityNotification::present($n->data); @endphp
            <a href="{{ route('notifications.read', $n->id) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                <span class="notif-icon"><i class="bi {{ $p['icon'] }}"></i></span>
                <span class="min-w-0 flex-grow-1">
                    <span class="notif-title d-block">{{ $p['title'] }}</span>
                    <span class="notif-body d-block">{{ $p['body'] }}</span>
                </span>
                <span class="notif-time text-nowrap" title="{{ $n->created_at->toDayDateTimeString() }}">{{ $n->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <x-empty-state variant="bell" :title="__('app.notifications.empty')" />
        @endforelse
        <x-pager :paginator="$notifications" />
    </div>
</x-layouts.app>
