<x-layouts.app :title="__('app.nav.tasks')">
    <x-page-header :title="__('app.staff.tasks_title')" :subtitle="__('app.staff.tasks_subtitle')" />

    <div class="sc-card">
        <ul class="nav nav-underline">
            <li class="nav-item"><a class="nav-link {{ $scope === 'open' ? 'active' : '' }}" href="{{ route('staff.tasks.index', ['scope' => 'open']) }}">{{ __('app.staff.scope_open') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $scope === 'all' ? 'active' : '' }}" href="{{ route('staff.tasks.index', ['scope' => 'all']) }}">{{ __('app.staff.scope_all') }}</a></li>
        </ul>
        <form method="GET" class="filter-bar">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('app.complaints.search_placeholder') }}"></div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">{{ __('app.common.all_statuses') }}</option>
                        @foreach (\App\Enums\ComplaintStatus::cases() as $s)
                            <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="priority" class="form-select">
                        <option value="">{{ __('app.common.all_priorities') }}</option>
                        @foreach (\App\Enums\ComplaintPriority::cases() as $p)
                            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="category" class="form-select">
                        <option value="">{{ __('app.common.all_categories') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(($filters['category'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-dark flex-grow-1">{{ __('app.actions.filter') }}</button></div>
            </div>
        </form>

        @if ($tasks->isEmpty())
            <x-empty-state variant="tasks" :title="__('app.staff.empty_title')" :text="__('app.staff.empty_text')" />
        @else
            <div class="table-wrap">
                <table class="table table-hover">
                    <thead><tr>
                        <th>{{ __('app.fields.tracking_id') }}</th>
                        <th>{{ __('app.fields.title') }}</th>
                        <th>{{ __('app.fields.unit') }}</th>
                        <th>{{ __('app.fields.priority') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th class="d-none d-lg-table-cell">{{ __('app.fields.submitted') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($tasks as $task)
                        <tr data-href="{{ route('staff.tasks.show', $task) }}">
                            <td>
                                <a href="{{ route('staff.tasks.show', $task) }}" class="tracking-id">{{ $task->tracking_id }}</a>
                                @if ($task->is_duplicate)<div><span class="pill no-dot pill-rose mt-1" style="font-size:.66rem"><i class="bi bi-files"></i>{{ __('app.common.duplicate_badge') }}</span></div>@endif
                            </td>
                            <td><span class="cell-title">{{ $task->title }}</span><span class="cell-sub">{{ $task->category->name }}</span></td>
                            <td class="small">{{ $task->unitLabel() }}<div class="cell-sub">{{ $task->user->name }}</div></td>
                            <td><x-priority-badge :priority="$task->priority" /></td>
                            <td><x-status-badge :status="$task->status" /></td>
                            <td class="d-none d-lg-table-cell small text-muted">{{ $task->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :paginator="$tasks" />
        @endif
    </div>
</x-layouts.app>
