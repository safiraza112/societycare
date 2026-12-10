@php $editing = $category->exists; @endphp
<x-layouts.app :title="__('app.nav.categories')" hide-error-summary>
    <x-page-header :title="__('app.admin.categories_title')" :subtitle="__('app.admin.categories_subtitle')" />

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="sc-card">
                @if ($categories->isEmpty())
                    <x-empty-state :title="__('app.admin.users_empty')" />
                @else
                    <div class="table-wrap">
                        <table class="table table-hover">
                            <thead><tr>
                                <th>{{ __('app.fields.name') }}</th>
                                <th>{{ __('app.fields.default_priority') }}</th>
                                <th class="text-end">{{ __('app.fields.sla_hours') }}</th>
                                <th class="text-end">{{ __('app.fields.complaints') }}</th>
                                <th>{{ __('app.fields.status') }}</th>
                                <th class="text-end">{{ __('app.fields.actions') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($categories as $cat)
                                <tr class="{{ $editing && $category->is($cat) ? 'table-active' : '' }}">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="stat-icon"><i class="bi {{ $cat->icon }}"></i></span>
                                            <div class="min-w-0"><div class="text-heading fw-medium">{{ $cat->name }}</div><div class="cell-sub text-truncate" style="max-width: 260px">{{ $cat->description }}</div></div>
                                        </div>
                                    </td>
                                    <td><x-priority-badge :priority="$cat->default_priority" /></td>
                                    <td class="text-end">{{ $cat->sla_hours }}</td>
                                    <td class="text-end">{{ $cat->complaints_count }}<div class="cell-sub">{{ $cat->open_count }} {{ __('app.fields.open') }}</div></td>
                                    <td>@if ($cat->is_active)<span class="pill pill-emerald">{{ __('app.common.active') }}</span>@else<span class="pill pill-gray">{{ __('app.common.inactive') }}</span>@endif</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-outline-secondary btn-sm btn-icon" title="{{ __('app.actions.edit') }}"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" data-confirm="{{ __('app.actions.confirm_delete') }}">@csrf @method('DELETE')
                                                <button class="btn btn-danger-soft btn-sm btn-icon" title="{{ __('app.actions.delete') }}"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="sc-card sticky-aside">
                <div class="sc-card-header">
                    <h2>{{ $editing ? __('app.admin.category_form_edit') : __('app.admin.category_form_new') }}</h2>
                    @if ($editing)<a href="{{ route('admin.categories.index') }}" class="btn btn-ghost btn-sm">{{ __('app.actions.cancel') }}</a>@endif
                </div>
                <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card-body" novalidate>
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label" for="name">{{ __('app.fields.name') }}<span class="required-mark">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        <x-form-error name="name" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="icon">{{ __('app.fields.icon') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi {{ old('icon', $category->icon) }}"></i></span>
                            <input id="icon" name="icon" value="{{ old('icon', $category->icon) }}" class="form-control ltr @error('icon') is-invalid @enderror">
                        </div>
                        <div class="form-text">{{ __('app.admin.icon_hint') }}</div>
                        <x-form-error name="icon" />
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label" for="default_priority">{{ __('app.fields.default_priority') }}</label>
                            <select id="default_priority" name="default_priority" class="form-select">
                                @foreach ($priorities as $p)
                                    <option value="{{ $p->value }}" @selected(old('default_priority', $category->default_priority?->value) === $p->value)>{{ $p->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label" for="sla_hours">{{ __('app.fields.sla_hours') }}</label>
                            <input id="sla_hours" type="number" min="1" max="2000" name="sla_hours" value="{{ old('sla_hours', $category->sla_hours) }}" class="form-control @error('sla_hours') is-invalid @enderror">
                            <x-form-error name="sla_hours" />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                        <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                        <x-form-error name="description" />
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $category->is_active))>
                        <label class="form-check-label" for="is_active">{{ __('app.fields.active') }}</label>
                    </div>
                    <button class="btn btn-primary w-100">{{ $editing ? __('app.actions.save') : __('app.actions.create') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
