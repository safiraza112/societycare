<x-layouts.app :title="__('app.nav.dashboard')">
    <x-page-header :title="__('app.dashboard.greeting', ['name' => \Illuminate\Support\Str::before($user->name, ' ')])" :subtitle="__('app.dashboard.resident_subtitle')">
        @if ($user->is_approved)
            <x-slot:actions>
                <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>{{ __('app.dashboard.quick_submit') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @unless ($user->is_approved)
        <div class="alert alert-warning mb-4">
            <i class="bi bi-hourglass-split"></i>
            <div>
                <div class="alert-title">{{ __('app.dashboard.pending_approval_title') }}</div>
                {{ __('app.dashboard.pending_approval_text') }}
                @if ($user->unitLabel())<div class="small mt-1"><i class="bi bi-geo-alt"></i> {{ $user->unitLabel() }}</div>@endif
            </div>
        </div>
    @endunless

    <div class="row g-3 mb-4">
        @foreach ([
            ['total', 'bi-collection', __('app.dashboard.total_complaints')],
            ['open', 'bi-hourglass-split', __('app.dashboard.open_complaints')],
            ['resolved', 'bi-check2-circle', __('app.dashboard.resolved')],
            ['closed', 'bi-archive', __('app.dashboard.closed')],
        ] as [$key, $icon, $label])
            <div class="col-6 col-xl-3">
                <div class="sc-card stat-card">
                    <div class="stat-label"><span class="stat-icon"><i class="bi {{ $icon }}"></i></span>{{ $label }}</div>
                    <div class="stat-value">{{ $counts[$key] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($awaitingFeedback->isNotEmpty())
        <div class="sc-card mb-4" style="border-color:#BBF7D0">
            <div class="sc-card-header" style="background:#F0FDF4">
                <div>
                    <h2><i class="bi bi-star text-warning"></i> {{ __('app.dashboard.awaiting_feedback') }}</h2>
                    <p class="card-subtitle-text">{{ __('app.dashboard.awaiting_feedback_text') }}</p>
                </div>
            </div>
            <ul class="list-unstyled mb-0">
                @foreach ($awaitingFeedback as $c)
                    <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom">
                        <div class="min-w-0"><span class="tracking-id">{{ $c->tracking_id }}</span> <span class="text-heading ms-2">{{ $c->title }}</span></div>
                        <a href="{{ route('resident.complaints.show', $c) }}#feedback" class="btn btn-outline-secondary btn-sm">{{ __('app.dashboard.rate_now') }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="sc-card">
                <div class="sc-card-header">
                    <h2>{{ __('app.dashboard.recent_complaints') }}</h2>
                    <a href="{{ route('resident.complaints.index') }}" class="btn btn-ghost btn-sm">{{ __('app.dashboard.view_all') }}</a>
                </div>
                @if ($recent->isEmpty())
                    <x-empty-state :title="__('app.complaints.empty_title')" :text="__('app.complaints.empty_text')">
                        @if ($user->is_approved)
                            <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>{{ __('app.nav.new_complaint') }}</a>
                        @endif
                    </x-empty-state>
                @else
                    <div class="table-wrap">
                        <table class="table table-hover">
                            <thead><tr>
                                <th>{{ __('app.fields.tracking_id') }}</th>
                                <th>{{ __('app.fields.title') }}</th>
                                <th>{{ __('app.fields.status') }}</th>
                                <th class="d-none d-md-table-cell">{{ __('app.fields.updated') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($recent as $c)
                                <tr data-href="{{ route('resident.complaints.show', $c) }}">
                                    <td><a href="{{ route('resident.complaints.show', $c) }}" class="tracking-id">{{ $c->tracking_id }}</a></td>
                                    <td><span class="cell-title">{{ $c->title }}</span><span class="cell-sub">{{ $c->category->name }}</span></td>
                                    <td><x-status-badge :status="$c->status" /></td>
                                    <td class="d-none d-md-table-cell small text-muted">{{ $c->updated_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="sc-card">
                <div class="sc-card-header">
                    <h2>{{ __('app.dashboard.latest_notices') }}</h2>
                    <a href="{{ route('notices') }}" class="btn btn-ghost btn-sm">{{ __('app.dashboard.view_all') }}</a>
                </div>
                @forelse ($announcements as $notice)
                    @include('public.partials.notice', ['notice' => $notice, 'clamp' => true])
                @empty
                    <x-empty-state variant="bell" :title="__('app.home.notices_empty')" />
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
