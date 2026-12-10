<x-layouts.app :title="__('app.nav.users')">
    <x-page-header :title="__('app.admin.users_title')" :subtitle="__('app.admin.users_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.users.create', ['role' => 'staff']) }}" class="btn btn-primary"><i class="bi bi-person-plus"></i>{{ __('app.admin.add_user') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="sc-card">
        <ul class="nav nav-underline">
            @foreach (['pending' => 'tab_pending', 'residents' => 'tab_residents', 'staff' => 'tab_staff', 'admins' => 'tab_admins'] as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('admin.users.index', ['tab' => $key]) }}">
                        {{ __('app.admin.'.$label) }}
                        <span class="tab-count {{ $key === 'pending' && $tabCounts[$key] ? 'count-alert' : '' }}">{{ $tabCounts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <form method="GET" class="filter-bar">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="row g-2">
                <div class="col-md-5"><input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('app.fields.name') }} / {{ __('app.fields.email') }} / {{ __('app.fields.house_no') }}"></div>
                @if (in_array($tab, ['pending', 'residents']))
                    <div class="col-md-3">
                        <select name="location" class="form-select">
                            <option value="">{{ __('app.common.all_locations') }}</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected(request('location') == $loc->id)>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2"><button class="btn btn-dark w-100">{{ __('app.actions.search') }}</button></div>
            </div>
        </form>

        @if ($users->isEmpty())
            <x-empty-state variant="search" :title="$tab === 'pending' ? __('app.admin.pending_empty') : __('app.admin.users_empty')" />
        @else
            <div class="table-wrap">
                <table class="table table-hover">
                    <thead><tr>
                        <th>{{ __('app.fields.name') }}</th>
                        @if (in_array($tab, ['pending', 'residents']))<th>{{ __('app.fields.unit') }}</th>@endif
                        @if ($tab === 'staff')<th>{{ __('app.fields.designation') }}</th><th>{{ __('app.fields.open') }}</th>@endif
                        @if ($tab === 'residents')<th>{{ __('app.fields.complaints') }}</th><th>{{ __('app.admin.dup_permission') }}</th>@endif
                        <th>{{ __('app.fields.status') }}</th>
                        <th>{{ $tab === 'pending' ? __('app.fields.submitted') : __('app.fields.joined') }}</th>
                        <th class="text-end">{{ __('app.fields.actions') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <x-avatar :user="$u" size="sm" />
                                    <div class="min-w-0">
                                        <div class="text-heading fw-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="pill no-dot pill-gray">{{ __('app.common.you') }}</span>@endif</div>
                                        <div class="cell-sub ltr">{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            @if (in_array($tab, ['pending', 'residents']))<td class="small">{{ $u->unitLabel() ?? '—' }}</td>@endif
                            @if ($tab === 'staff')<td class="small">{{ $u->designation ?? '—' }}</td><td>{{ $u->open_tasks_count }}</td>@endif
                            @if ($tab === 'residents')
                                <td>{{ $u->complaints_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.users.duplicates', $u) }}">
                                        @csrf @method('PATCH')
                                        <div class="form-check form-switch m-0" title="{{ __('app.fields.can_submit_duplicates') }}">
                                            <input class="form-check-input" type="checkbox" role="switch" onchange="this.form.submit()" @checked($u->can_submit_duplicates) aria-label="{{ __('app.fields.can_submit_duplicates') }}">
                                            <span class="small {{ $u->can_submit_duplicates ? 'text-success' : 'text-muted' }}">{{ $u->can_submit_duplicates ? __('app.admin.dup_allowed') : __('app.admin.dup_default') }}</span>
                                        </div>
                                    </form>
                                </td>
                            @endif
                            <td>
                                @if (! $u->is_active)
                                    <span class="pill pill-gray">{{ __('app.common.inactive') }}</span>
                                @elseif (! $u->is_approved)
                                    <span class="pill pill-amber">{{ __('app.common.awaiting_approval') }}</span>
                                @else
                                    <span class="pill pill-emerald">{{ __('app.common.active') }}</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $u->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @if ($tab === 'pending')
                                        <form method="POST" action="{{ route('admin.users.approve', $u) }}">@csrf
                                            <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i>{{ __('app.actions.approve') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.reject', $u) }}" data-confirm="{{ __('app.admin.reject_confirm', ['name' => $u->name]) }}">@csrf @method('DELETE')
                                            <button class="btn btn-danger-soft btn-sm">{{ __('app.actions.reject') }}</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i><span class="d-none d-xl-inline">{{ __('app.actions.edit') }}</span></a>
                                        @unless ($u->is(auth()->user()))
                                            <form method="POST" action="{{ route('admin.users.active', $u) }}" data-confirm="{{ __('app.actions.confirm') }}">@csrf @method('PATCH')
                                                <button class="btn btn-sm {{ $u->is_active ? 'btn-danger-soft' : 'btn-outline-secondary' }}">{{ $u->is_active ? __('app.actions.deactivate') : __('app.actions.activate') }}</button>
                                            </form>
                                        @endunless
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :paginator="$users" />
        @endif
    </div>
</x-layouts.app>
