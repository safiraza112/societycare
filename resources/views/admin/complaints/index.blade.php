<x-layouts.app :title="__('app.nav.all_complaints')">
    <x-page-header :title="__('app.complaints.all_title')" :subtitle="__('app.complaints.all_subtitle')" />

    <div class="sc-card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.actions.search') }}</label>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('app.complaints.search_placeholder') }}">
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('app.common.all_statuses') }}</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.category') }}</label>
                    <select name="category" class="form-select">
                        <option value="">{{ __('app.common.all_categories') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(($filters['category'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.block') }}</label>
                    <select name="location" class="form-select">
                        <option value="">{{ __('app.common.all_locations') }}</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(($filters['location'] ?? '') == $loc->id)>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.priority') }}</label>
                    <select name="priority" class="form-select">
                        <option value="">{{ __('app.common.all_priorities') }}</option>
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.assigned_to') }}</label>
                    <select name="assignee" class="form-select">
                        <option value="">{{ __('app.common.everyone') }}</option>
                        <option value="none" @selected(($filters['assignee'] ?? '') === 'none')>{{ __('app.common.unassigned') }}</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(($filters['assignee'] ?? '') == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.duplicate') }}</label>
                    <select name="duplicate" class="form-select">
                        <option value="">{{ __('app.common.any') }}</option>
                        <option value="1" @selected(($filters['duplicate'] ?? '') === '1')>{{ __('app.common.only_duplicates') }}</option>
                        <option value="0" @selected(($filters['duplicate'] ?? '') === '0')>{{ __('app.common.only_originals') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.date_from') }}</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control @error('from') is-invalid @enderror">
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('app.fields.date_to') }}</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control @error('to') is-invalid @enderror">
                </div>
                <div class="col-lg-4 col-md-6 d-flex align-items-end gap-2">
                    <button class="btn btn-dark"><i class="bi bi-funnel"></i>{{ __('app.actions.filter') }}</button>
                    @if (array_filter($filters, fn ($v) => $v !== null && $v !== ''))
                        <a href="{{ route('admin.complaints.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.reset') }}</a>
                    @endif
                    <span class="small text-muted ms-auto">{{ __('app.fields.complaints') }}: <strong class="text-heading">{{ $complaints->total() }}</strong></span>
                </div>
            </div>
        </form>

        @if ($complaints->isEmpty())
            @if (array_filter($filters, fn ($v) => $v !== null && $v !== ''))
                <x-empty-state variant="search" :title="__('app.complaints.empty_filtered')" />
            @else
                <x-empty-state :title="__('app.complaints.empty_admin')" />
            @endif
        @else
            <div class="table-wrap">
                <table class="table table-hover">
                    <thead><tr>
                        <th>{{ __('app.fields.tracking_id') }}</th>
                        <th>{{ __('app.fields.title') }}</th>
                        <th>{{ __('app.fields.unit') }}</th>
                        <th>{{ __('app.fields.priority') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th>{{ __('app.fields.assigned_to') }}</th>
                        <th class="d-none d-xl-table-cell">{{ __('app.fields.submitted') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($complaints as $c)
                        <tr data-href="{{ route('admin.complaints.show', $c) }}">
                            <td>
                                <a href="{{ route('admin.complaints.show', $c) }}" class="tracking-id">{{ $c->tracking_id }}</a>
                                @if ($c->is_duplicate)
                                    <div class="cell-sub mt-1"><span class="pill no-dot pill-rose" style="font-size:.66rem"><i class="bi bi-files"></i>{{ __('app.complaints.linked_count') }}</span> <span class="tracking-id" style="font-size:.7rem">→ {{ $c->parent?->tracking_id }}</span></div>
                                @elseif ($c->duplicates_count)
                                    <div class="mt-1"><span class="pill no-dot pill-amber" style="font-size:.66rem">{{ trans_choice('app.common.repeat_reports', $c->duplicates_count, ['count' => $c->duplicates_count]) }}</span></div>
                                @endif
                            </td>
                            <td><span class="cell-title">{{ $c->title }}</span><span class="cell-sub"><i class="bi {{ $c->category->icon }}"></i> {{ $c->category->name }}</span></td>
                            <td class="small">{{ $c->unitLabel() }}<div class="cell-sub">{{ $c->user->name }}</div></td>
                            <td><x-priority-badge :priority="$c->priority" /></td>
                            <td><x-status-badge :status="$c->status" /></td>
                            <td class="small">
                                @if ($c->assignee)
                                    <div class="d-flex align-items-center gap-2"><x-avatar :user="$c->assignee" size="sm" />{{ $c->assignee->name }}</div>
                                @else
                                    <span class="text-muted">{{ __('app.common.unassigned') }}</span>
                                @endif
                            </td>
                            <td class="d-none d-xl-table-cell small text-muted">{{ $c->created_at->translatedFormat('d M Y') }}<div class="cell-sub">{{ $c->created_at->diffForHumans() }}</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :paginator="$complaints" />
        @endif
    </div>
</x-layouts.app>
