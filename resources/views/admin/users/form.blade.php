@php $editing = $user->exists; @endphp
<x-layouts.app :title="$editing ? __('app.admin.edit_user', ['name' => $user->name]) : __('app.admin.create_user')" hide-error-summary>
    <x-page-header :title="$editing ? __('app.admin.edit_user', ['name' => $user->name]) : __('app.admin.create_user')" :subtitle="$editing ? null : __('app.admin.user_form_text')"
        :crumbs="[__('app.nav.users') => route('admin.users.index'), ($editing ? $user->name : __('app.admin.add_user')) => null]" />

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate style="max-width: 860px">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="sc-card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">{{ __('app.fields.name') }}<span class="required-mark">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        <x-form-error name="name" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">{{ __('app.fields.email') }}<span class="required-mark">*</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control ltr @error('email') is-invalid @enderror" required>
                        <x-form-error name="email" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">{{ __('app.fields.phone') }}</label>
                        <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control ltr @error('phone') is-invalid @enderror">
                        <x-form-error name="phone" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="role">{{ __('app.fields.role') }}<span class="required-mark">*</span></label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            @foreach (\App\Enums\UserRole::cases() as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value ?? $user->role) === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-form-error name="role" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="locale">{{ __('app.fields.language') }}</label>
                        <select id="locale" name="locale" class="form-select">
                            @foreach (\App\Models\User::SUPPORTED_LOCALES as $code)
                                <option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ __('app.languages.'.$code) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="designation">{{ __('app.fields.designation') }} <span class="text-subtle fw-normal">({{ __('app.roles.staff') }})</span></label>
                        <input id="designation" name="designation" value="{{ old('designation', $user->designation) }}" class="form-control @error('designation') is-invalid @enderror" placeholder="Plumber / Electrician">
                        <x-form-error name="designation" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="location_id">{{ __('app.fields.block') }} <span class="text-subtle fw-normal">({{ __('app.roles.resident') }})</span></label>
                        <select id="location_id" name="location_id" class="form-select @error('location_id') is-invalid @enderror">
                            <option value="">—</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected(old('location_id', $user->location_id) == $loc->id)>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                        <x-form-error name="location_id" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="house_no">{{ __('app.fields.house_no') }}</label>
                        <input id="house_no" name="house_no" value="{{ old('house_no', $user->house_no) }}" class="form-control @error('house_no') is-invalid @enderror">
                        <x-form-error name="house_no" />
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="can_submit_duplicates" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="can_submit_duplicates" name="can_submit_duplicates" value="1" @checked(old('can_submit_duplicates', $user->can_submit_duplicates))>
                            <label class="form-check-label" for="can_submit_duplicates">{{ __('app.fields.can_submit_duplicates') }}</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body border-top">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="password">{{ __('app.fields.password') }}@unless($editing)<span class="required-mark">*</span>@endunless</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" @required(! $editing)>
                        @if ($editing)<div class="form-text">{{ __('app.admin.password_keep') }}</div>@endif
                        <x-form-error name="password" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">{{ __('app.fields.password_confirmation') }}</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
            <button class="btn btn-primary">{{ $editing ? __('app.actions.save') : __('app.actions.create') }}</button>
        </div>
    </form>
</x-layouts.app>
