<x-layouts.app :title="__('app.profile.title')" hide-error-summary>
    <x-page-header :title="__('app.profile.title')" :subtitle="__('app.profile.subtitle')" />

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('profile.update') }}" class="sc-card mb-4" novalidate>
                @csrf @method('PATCH')
                <div class="sc-card-header"><h2>{{ __('app.profile.details') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            <x-form-error name="name" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">{{ __('app.fields.phone') }}</label>
                            <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control ltr @error('phone') is-invalid @enderror">
                            <x-form-error name="phone" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">{{ __('app.fields.email') }}</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control ltr @error('email') is-invalid @enderror" required>
                            <x-form-error name="email" />
                        </div>
                    </div>
                </div>
                <div class="card-body border-top">
                    <h3 class="h6 mb-1">{{ __('app.profile.language_title') }}</h3>
                    <p class="small text-muted">{{ __('app.profile.language_hint') }}</p>
                    <div class="row g-2">
                        @foreach (\App\Models\User::SUPPORTED_LOCALES as $code)
                            <div class="col-6 col-md-3">
                                <label class="option-card py-2 text-center" lang="{{ $code }}">
                                    <input class="form-check-input me-1" type="radio" name="locale" value="{{ $code }}" @checked(old('locale', $user->locale) === $code)>
                                    <span class="option-title">{{ __('app.languages.'.$code) }}</span>
                                    <div class="small text-muted ltr">{{ in_array($code, \App\Models\User::RTL_LOCALES) ? 'RTL' : 'LTR' }}</div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <x-form-error name="locale" />
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-primary">{{ __('app.actions.save') }}</button>
                </div>
            </form>

            <form method="POST" action="{{ route('password.update') }}" class="sc-card" novalidate>
                @csrf @method('PUT')
                <div class="sc-card-header"><h2>{{ __('app.profile.password_title') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="current_password">{{ __('app.fields.current_password') }}</label>
                            <input id="current_password" type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" autocomplete="current-password">
                            @error('current_password', 'updatePassword')<div class="invalid-feedback d-flex"><i class="bi bi-exclamation-circle"></i>{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="new_password">{{ __('app.fields.new_password') }}</label>
                            <input id="new_password" type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" autocomplete="new-password">
                            @error('password', 'updatePassword')<div class="invalid-feedback d-flex"><i class="bi bi-exclamation-circle"></i>{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="password_confirmation">{{ __('app.fields.password_confirmation') }}</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-dark">{{ __('app.profile.password_title') }}</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <div class="sc-card">
                <div class="card-body text-center">
                    <x-avatar :user="$user" size="lg" class="mb-2" style="width:64px;height:64px;font-size:1.2rem" />
                    <div class="fw-semibold text-heading">{{ $user->name }}</div>
                    <div class="small text-muted ltr">{{ $user->email }}</div>
                    <span class="pill no-dot pill-gray mt-2">{{ $user->role->label() }}</span>
                </div>
                <div class="card-body border-top">
                    <dl class="meta-list">
                        <dt>{{ __('app.profile.account_status') }}</dt>
                        <dd>
                            @if ($user->is_approved)
                                <span class="pill pill-emerald">{{ __('app.common.approved') }}</span>
                            @else
                                <span class="pill pill-amber">{{ __('app.common.awaiting_approval') }}</span>
                            @endif
                        </dd>
                        @if ($user->isResident())
                            <dt>{{ __('app.profile.residence') }}</dt>
                            <dd>{{ $user->unitLabel() ?? '—' }}<div class="small text-muted">{{ __('app.profile.residence_hint') }}</div></dd>
                            <dt>{{ __('app.fields.can_submit_duplicates') }}</dt>
                            <dd>{{ $user->can_submit_duplicates ? __('app.actions.yes') : __('app.actions.no') }}</dd>
                        @endif
                        @if ($user->designation)
                            <dt>{{ __('app.fields.designation') }}</dt><dd>{{ $user->designation }}</dd>
                        @endif
                        <dt>{{ __('app.fields.joined') }}</dt>
                        <dd>{{ $user->created_at->translatedFormat('d M Y') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
