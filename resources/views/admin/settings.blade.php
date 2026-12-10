<x-layouts.app :title="__('app.nav.settings')" hide-error-summary>
    <x-page-header :title="__('app.settings.title')" :subtitle="__('app.settings.subtitle')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row g-4">
            <div class="col-xl-8">
                {{-- Duplicate policy --}}
                <div class="sc-card mb-4" id="duplicates">
                    <div class="sc-card-header">
                        <div>
                            <h2>{{ __('app.settings.duplicate_policy') }}</h2>
                            <p class="card-subtitle-text">{{ __('app.settings.duplicate_policy_text') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="option-card">
                                    <div class="d-flex gap-2">
                                        <input class="form-check-input" type="radio" name="duplicate_policy" value="strict_block" @checked(old('duplicate_policy', $values['duplicate_policy']) === 'strict_block')>
                                        <div>
                                            <div class="option-title"><i class="bi bi-shield-lock"></i> {{ __('app.settings.strict_title') }}</div>
                                            <div class="option-text">{{ __('app.settings.strict_text') }}</div>
                                            <code class="mt-2 d-inline-block">strict_block</code>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="option-card">
                                    <div class="d-flex gap-2">
                                        <input class="form-check-input" type="radio" name="duplicate_policy" value="allow_with_tracking" @checked(old('duplicate_policy', $values['duplicate_policy']) === 'allow_with_tracking')>
                                        <div>
                                            <div class="option-title"><i class="bi bi-diagram-2"></i> {{ __('app.settings.allow_title') }}</div>
                                            <div class="option-text">{{ __('app.settings.allow_text') }}</div>
                                            <code class="mt-2 d-inline-block">allow_with_tracking</code>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <x-form-error name="duplicate_policy" />
                        <label class="form-label" for="duplicate_match_scope">{{ __('app.settings.match_scope') }}</label>
                        <select id="duplicate_match_scope" name="duplicate_match_scope" class="form-select" style="max-width: 420px">
                            <option value="user" @selected(old('duplicate_match_scope', $values['duplicate_match_scope']) === 'user')>{{ __('app.settings.scope_user') }}</option>
                            <option value="user_or_unit" @selected(old('duplicate_match_scope', $values['duplicate_match_scope']) === 'user_or_unit')>{{ __('app.settings.scope_unit') }}</option>
                        </select>
                        <div class="form-text">{{ __('app.settings.duplicates_recorded', ['count' => $duplicateCount]) }}</div>
                    </div>
                    <div class="card-body border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <div class="fw-semibold text-heading small">{{ __('app.settings.overrides') }}</div>
                                <div class="small text-muted">{{ __('app.settings.overrides_text') }}</div>
                            </div>
                            <a href="{{ route('admin.users.index', ['tab' => 'residents']) }}" class="btn btn-outline-secondary btn-sm">{{ __('app.nav.users') }}</a>
                        </div>
                        @forelse ($overrideUsers as $u)
                            <span class="cat-chip me-1 mb-1"><x-avatar :user="$u" size="sm" />{{ $u->name }} <span class="text-muted small">{{ $u->unitLabel() }}</span></span>
                        @empty
                            <p class="small text-muted mb-0">{{ __('app.settings.overrides_empty') }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Complaint rules --}}
                <div class="sc-card mb-4">
                    <div class="sc-card-header"><h2>{{ __('app.settings.complaints') }}</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="tracking_prefix">{{ __('app.settings.tracking_prefix') }}</label>
                                <input id="tracking_prefix" name="tracking_prefix" value="{{ old('tracking_prefix', $values['tracking_prefix']) }}" maxlength="5" class="form-control ltr @error('tracking_prefix') is-invalid @enderror" style="font-family: var(--sc-font-mono); text-transform: uppercase">
                                <div class="form-text">{{ __('app.settings.tracking_prefix_hint', ['example' => app(\App\Services\TrackingIdService::class)->prefixForYear().'000001']) }}</div>
                                <x-form-error name="tracking_prefix" />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="max_attachments">{{ __('app.settings.max_attachments') }}</label>
                                <input id="max_attachments" type="number" min="1" max="10" name="max_attachments" value="{{ old('max_attachments', $values['max_attachments']) }}" class="form-control @error('max_attachments') is-invalid @enderror">
                                <x-form-error name="max_attachments" />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="max_attachment_kb">{{ __('app.settings.max_attachment_kb') }}</label>
                                <input id="max_attachment_kb" type="number" min="256" max="20480" step="256" name="max_attachment_kb" value="{{ old('max_attachment_kb', $values['max_attachment_kb']) }}" class="form-control @error('max_attachment_kb') is-invalid @enderror">
                                <x-form-error name="max_attachment_kb" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Society profile --}}
                <div class="sc-card mb-4">
                    <div class="sc-card-header"><h2>{{ __('app.settings.general') }}</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="society_name">{{ __('app.settings.society_name') }}<span class="required-mark">*</span></label>
                                <input id="society_name" name="society_name" value="{{ old('society_name', $values['society_name']) }}" class="form-control @error('society_name') is-invalid @enderror" required>
                                <x-form-error name="society_name" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="society_address">{{ __('app.settings.society_address') }}</label>
                                <input id="society_address" name="society_address" value="{{ old('society_address', $values['society_address']) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_email">{{ __('app.settings.contact_email') }}</label>
                                <input id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', $values['contact_email']) }}" class="form-control ltr @error('contact_email') is-invalid @enderror">
                                <x-form-error name="contact_email" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_phone">{{ __('app.settings.contact_phone') }}</label>
                                <input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $values['contact_phone']) }}" class="form-control ltr">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="sc-card sticky-aside">
                    <div class="sc-card-header"><h2>{{ __('app.settings.platform') }}</h2></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="default_locale">{{ __('app.settings.default_locale') }}</label>
                            <select id="default_locale" name="default_locale" class="form-select">
                                @foreach (\App\Models\User::SUPPORTED_LOCALES as $code)
                                    <option value="{{ $code }}" @selected(old('default_locale', $values['default_locale']) === $code)>{{ __('app.languages.'.$code) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="allow_registration" value="1" id="allow_registration" @checked(old('allow_registration', $values['allow_registration']))>
                            <label class="form-check-label" for="allow_registration">{{ __('app.settings.allow_registration') }}</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" name="email_notifications" value="1" id="email_notifications" @checked(old('email_notifications', $values['email_notifications']))>
                            <label class="form-check-label" for="email_notifications">{{ __('app.settings.email_notifications') }}</label>
                        </div>
                        <div class="form-text mb-3">{{ __('app.settings.email_hint') }}</div>
                        <button class="btn btn-primary w-100"><i class="bi bi-check2"></i>{{ __('app.actions.save') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
