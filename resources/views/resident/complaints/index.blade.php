<x-layouts.app :title="__('app.nav.my_complaints')">
    <x-page-header :title="__('app.complaints.my_title')" :subtitle="__('app.complaints.my_subtitle')">
        @if (auth()->user()->is_approved)
            <x-slot:actions>
                <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>{{ __('app.nav.new_complaint') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="sc-card">
        <form method="GET" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('app.complaints.search_placeholder') }}">
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">{{ __('app.common.all_statuses') }}</option>
                        @foreach (\App\Enums\ComplaintStatus::cases() as $s)
                            <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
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
                <div class="col-6 col-md-2">
                    <select name="priority" class="form-select">
                        <option value="">{{ __('app.common.all_priorities') }}</option>
                        @foreach (\App\Enums\ComplaintPriority::cases() as $p)
                            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-dark flex-grow-1">{{ __('app.actions.filter') }}</button>
                    @if (array_filter($filters))<a href="{{ route('resident.complaints.index') }}" class="btn btn-outline-secondary btn-icon" title="{{ __('app.actions.reset') }}"><i class="bi bi-x-lg"></i></a>@endif
                </div>
            </div>
        </form>

        @if ($complaints->isEmpty())
            @if (array_filter($filters))
                <x-empty-state variant="search" :title="__('app.complaints.empty_filtered')" />
            @else
                <x-empty-state :title="__('app.complaints.empty_title')" :text="__('app.complaints.empty_text')">
                    @if (auth()->user()->is_approved)
                        <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>{{ __('app.nav.new_complaint') }}</a>
                    @endif
                </x-empty-state>
            @endif
        @else
            <div class="table-wrap">
                <table class="table table-hover">
                    <thead><tr>
                        <th>{{ __('app.fields.tracking_id') }}</th>
                        <th>{{ __('app.fields.title') }}</th>
                        <th>{{ __('app.fields.priority') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th class="d-none d-lg-table-cell">{{ __('app.fields.assigned_to') }}</th>
                        <th class="d-none d-md-table-cell">{{ __('app.fields.submitted') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($complaints as $c)
                        <tr data-href="{{ route('resident.complaints.show', $c) }}">
                            <td>
                                <a href="{{ route('resident.complaints.show', $c) }}" class="tracking-id">{{ $c->tracking_id }}</a>
                                @if ($c->is_duplicate)<div><span class="pill no-dot pill-rose mt-1" style="font-size:.66rem"><i class="bi bi-files"></i>{{ __('app.common.duplicate_badge') }}</span></div>@endif
                            </td>
                            <td><span class="cell-title">{{ $c->title }}</span><span class="cell-sub"><i class="bi {{ $c->category->icon }}"></i> {{ $c->category->name }} · {{ $c->unitLabel() }}</span></td>
                            <td><x-priority-badge :priority="$c->priority" /></td>
                            <td><x-status-badge :status="$c->status" /></td>
                            <td class="d-none d-lg-table-cell small">{{ $c->assignee?->name ?? '—' }}</td>
                            <td class="d-none d-md-table-cell small text-muted">{{ $c->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :paginator="$complaints" />
        @endif
    </div>
</x-layouts.app>
