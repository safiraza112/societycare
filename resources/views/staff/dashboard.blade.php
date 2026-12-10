<x-layouts.app :title="__('app.nav.dashboard')">
    <x-page-header :title="__('app.dashboard.greeting', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])" :subtitle="__('app.dashboard.staff_subtitle')">
        <x-slot:actions>
            <a href="{{ route('staff.tasks.index') }}" class="btn btn-primary"><i class="bi bi-list-task"></i>{{ __('app.nav.tasks') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="sc-card stat-card">
            <div class="stat-label"><span class="stat-icon"><i class="bi bi-person-check"></i></span>{{ __('app.dashboard.assigned_now') }}</div>
            <div class="stat-value">{{ $counts['assigned'] }}</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="sc-card stat-card">
            <div class="stat-label"><span class="stat-icon"><i class="bi bi-tools"></i></span>{{ __('app.dashboard.in_progress_now') }}</div>
            <div class="stat-value">{{ $counts['in_progress'] }}</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="sc-card stat-card">
            <div class="stat-label"><span class="stat-icon"><i class="bi bi-check2-circle"></i></span>{{ __('app.dashboard.resolved_this_month') }}</div>
            <div class="stat-value">{{ $counts['resolved_month'] }}</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="sc-card stat-card">
            <div class="stat-label"><span class="stat-icon"><i class="bi bi-star"></i></span>{{ __('app.dashboard.your_rating') }}</div>
            <div class="stat-value">{{ $rating ? number_format($rating, 1) : '—' }}</div>
            <div class="stat-meta">{{ $reviews ? trans_choice('app.common.reviews', $reviews, ['count' => $reviews]) : __('app.common.no_rating') }}</div>
        </div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="sc-card">
                <div class="sc-card-header">
                    <h2>{{ __('app.dashboard.work_queue') }}</h2>
                    <a href="{{ route('staff.tasks.index') }}" class="btn btn-ghost btn-sm">{{ __('app.dashboard.view_all') }}</a>
                </div>
                @if ($queue->isEmpty())
                    <x-empty-state variant="tasks" :title="__('app.staff.empty_title')" :text="__('app.staff.empty_text')" />
                @else
                    <div class="table-wrap">
                        <table class="table table-hover">
                            <thead><tr>
                                <th>{{ __('app.fields.tracking_id') }}</th>
                                <th>{{ __('app.fields.title') }}</th>
                                <th>{{ __('app.fields.priority') }}</th>
                                <th>{{ __('app.fields.status') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($queue as $task)
                                <tr data-href="{{ route('staff.tasks.show', $task) }}">
                                    <td><a href="{{ route('staff.tasks.show', $task) }}" class="tracking-id">{{ $task->tracking_id }}</a></td>
                                    <td><span class="cell-title">{{ $task->title }}</span><span class="cell-sub">{{ $task->category->name }} · {{ $task->unitLabel() }}</span></td>
                                    <td><x-priority-badge :priority="$task->priority" /></td>
                                    <td><x-status-badge :status="$task->status" /></td>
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
                <div class="sc-card-header"><h2>{{ __('app.dashboard.recent_feedback') }}</h2></div>
                @forelse ($recentFeedback as $fb)
                    <div class="px-3 py-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('staff.tasks.show', $fb->complaint) }}" class="tracking-id">{{ $fb->complaint->tracking_id }}</a>
                            <x-stars :rating="$fb->rating" />
                        </div>
                        @if ($fb->comments)<div class="small text-muted mt-1">“{{ \Illuminate\Support\Str::limit($fb->comments, 120) }}”</div>@endif
                    </div>
                @empty
                    <p class="small text-muted px-3 py-3 mb-0">{{ __('app.common.no_rating') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
