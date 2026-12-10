@php $editing = $location->exists; @endphp
<x-layouts.app :title="__('app.nav.locations')" hide-error-summary>
    <x-page-header :title="__('app.admin.locations_title')" :subtitle="__('app.admin.locations_subtitle')" />

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="sc-card">
                @if ($locations->isEmpty())
                    <x-empty-state :title="__('app.admin.locations_empty')" />
                @else
                    <div class="table-wrap">
                        <table class="table table-hover">
                            <thead><tr>
                                <th>{{ __('app.fields.name') }}</th>
                                <th>{{ __('app.fields.type') }}</th>
                                <th class="text-end">{{ __('app.fields.residents') }}</th>
                                <th class="text-end">{{ __('app.fields.complaints') }}</th>
                                <th>{{ __('app.fields.status') }}</th>
                                <th class="text-end">{{ __('app.fields.actions') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($locations as $loc)
                                <tr class="{{ $editing && $location->is($loc) ? 'table-active' : '' }}">
                                    <td>
                                        <div class="text-heading fw-medium">{{ $loc->name }} @if ($loc->code)<span class="tracking-id text-muted ms-1">{{ $loc->code }}</span>@endif</div>
                                        <div class="cell-sub">{{ $loc->description }}</div>
                                    </td>
                                    <td class="small">{{ __('app.location_types.'.$loc->type) }}</td>
                                    <td class="text-end">{{ $loc->residents_count }}</td>
                                    <td class="text-end">{{ $loc->complaints_count }}<div class="cell-sub">{{ $loc->open_count }} {{ __('app.fields.open') }}</div></td>
                                    <td>@if ($loc->is_active)<span class="pill pill-emerald">{{ __('app.common.active') }}</span>@else<span class="pill pill-gray">{{ __('app.common.inactive') }}</span>@endif</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.locations.edit', $loc) }}" class="btn btn-outline-secondary btn-sm btn-icon" title="{{ __('app.actions.edit') }}"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="{{ route('admin.locations.destroy', $loc) }}" data-confirm="{{ __('app.actions.confirm_delete') }}">@csrf @method('DELETE')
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
                    <h2>{{ $editing ? __('app.admin.location_form_edit') : __('app.admin.location_form_new') }}</h2>
                    @if ($editing)<a href="{{ route('admin.locations.index') }}" class="btn btn-ghost btn-sm">{{ __('app.actions.cancel') }}</a>@endif
                </div>
                <form method="POST" action="{{ $editing ? route('admin.locations.update', $location) : route('admin.locations.store') }}" class="card-body" novalidate>
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label class="form-label" for="name">{{ __('app.fields.name') }}<span class="required-mark">*</span></label>
                            <input id="name" name="name" value="{{ old('name', $location->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Block A" required>
                            <x-form-error name="name" />
                        </div>
                        <div class="col-4">
                            <label class="form-label" for="code">{{ __('app.fields.code') }}</label>
                            <input id="code" name="code" value="{{ old('code', $location->code) }}" class="form-control ltr @error('code') is-invalid @enderror" placeholder="A">
                            <x-form-error name="code" />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="type">{{ __('app.fields.type') }}</label>
                        <select id="type" name="type" class="form-select">
                            @foreach (['block', 'common_area'] as $t)
                                <option value="{{ $t }}" @selected(old('type', $location->type) === $t)>{{ __('app.location_types.'.$t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                        <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $location->description) }}</textarea>
                        <x-form-error name="description" />
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $location->is_active))>
                        <label class="form-check-label" for="is_active">{{ __('app.fields.active') }}</label>
                    </div>
                    <button class="btn btn-primary w-100">{{ $editing ? __('app.actions.save') : __('app.actions.create') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
