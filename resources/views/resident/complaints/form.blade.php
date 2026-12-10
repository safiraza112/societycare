@php $editing = $complaint->exists; @endphp
<x-layouts.app :title="$editing ? __('app.complaints.edit_title', ['id' => $complaint->tracking_id]) : __('app.complaints.create_title')" hide-error-summary>
    <x-page-header
        :title="$editing ? __('app.complaints.edit_title', ['id' => $complaint->tracking_id]) : __('app.complaints.create_title')"
        :subtitle="$editing ? __('app.complaints.edit_subtitle') : __('app.complaints.create_subtitle')"
        :crumbs="[__('app.nav.my_complaints') => route('resident.complaints.index'), ($editing ? $complaint->tracking_id : __('app.nav.new_complaint')) => null]" />

    {{-- Server-side duplicate block (strict policy) --}}
    @if (session('duplicate_complaint'))
        @php $dup = session('duplicate_complaint'); @endphp
        <div class="callout-duplicate mb-4" role="alert">
            <div class="callout-head">
                <i class="bi bi-shield-exclamation fs-5"></i>
                <div>
                    <div class="fw-semibold">{{ __('app.complaints.duplicate_alert_title') }}</div>
                    <div class="small">{{ __('app.complaints.duplicate_alert_text', ['id' => $dup['tracking_id']]) }}</div>
                </div>
            </div>
            <div class="callout-body">
                <div class="min-w-0">
                    <span class="tracking-id lg">{{ $dup['tracking_id'] }}</span>
                    <x-status-badge :status="$dup['status']" class="ms-2" />
                    <div class="small text-muted text-truncate mt-1">{{ $dup['title'] }} · {{ \Illuminate\Support\Carbon::parse($dup['created_at'])->translatedFormat('d M Y') }}</div>
                </div>
                <a href="{{ route('portal.track', ['id' => $dup['tracking_id']]) }}" class="btn btn-dark btn-sm"><i class="bi bi-search"></i>{{ __('app.nav.track') }}</a>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i><div>{{ __('app.flash.error_generic') }}</div></div>
    @endif

    <form method="POST" enctype="multipart/form-data" novalidate
          action="{{ $editing ? route('resident.complaints.update', $complaint) : route('resident.complaints.store') }}"
          data-duplicate-check="{{ route('resident.complaints.duplicate-check') }}" data-ignore="{{ $editing ? $complaint->id : '' }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="sc-card mb-4">
                    <div class="sc-card-header"><h2>{{ __('app.complaints.issue_details') }}</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="category_id" class="form-label">{{ __('app.fields.category') }}<span class="required-mark">*</span></label>
                                <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                    <option value="">—</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}" data-priority="{{ $cat->default_priority->value }}" @selected(old('category_id', $complaint->category_id) == $cat->id)>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                <x-form-error name="category_id" />
                            </div>
                            <div class="col-md-5">
                                <label for="priority" class="form-label">{{ __('app.fields.priority') }}<span class="required-mark">*</span></label>
                                <select id="priority" name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                    @foreach ($priorities as $p)
                                        <option value="{{ $p->value }}" @selected(old('priority', $complaint->priority?->value) === $p->value)>{{ $p->label() }}</option>
                                    @endforeach
                                </select>
                                <x-form-error name="priority" />
                            </div>

                            <div class="col-12" aria-live="polite">
                                <div id="duplicate-live" class="alert mb-0" hidden>
                                    <i class="bi bi-files"></i>
                                    <div><span data-message></span> <a data-link class="tracking-id ms-1" href="#"></a></div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="title" class="form-label">{{ __('app.fields.title') }}<span class="required-mark">*</span></label>
                                <input id="title" name="title" value="{{ old('title', $complaint->title) }}" maxlength="160" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('app.complaints.title_placeholder') }}" required>
                                <x-form-error name="title" />
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">{{ __('app.fields.description') }}<span class="required-mark">*</span></label>
                                <textarea id="description" name="description" rows="6" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('app.complaints.description_placeholder') }}" required>{{ old('description', $complaint->description) }}</textarea>
                                <x-form-error name="description" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sc-card mb-4">
                    <div class="sc-card-header"><h2>{{ __('app.complaints.where') }}</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="location_id" class="form-label">{{ __('app.fields.location') }}<span class="required-mark">*</span></label>
                                <select id="location_id" name="location_id" class="form-select @error('location_id') is-invalid @enderror" required>
                                    <option value="">—</option>
                                    @foreach ($locations->groupBy('type') as $type => $group)
                                        <optgroup label="{{ __('app.location_types.'.$type) }}">
                                            @foreach ($group as $loc)
                                                <option value="{{ $loc->id }}" @selected(old('location_id', $complaint->location_id) == $loc->id)>{{ $loc->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <x-form-error name="location_id" />
                            </div>
                            <div class="col-md-5">
                                <label for="house_no" class="form-label">{{ __('app.fields.house_no') }} <span class="text-subtle fw-normal">({{ __('app.common.optional') }})</span></label>
                                <input id="house_no" name="house_no" value="{{ old('house_no', $complaint->house_no) }}" maxlength="30" class="form-control @error('house_no') is-invalid @enderror">
                                <div class="form-text">{{ __('app.complaints.house_hint') }}</div>
                                <x-form-error name="house_no" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sc-card mb-4">
                    <div class="sc-card-header"><h2>{{ __('app.complaints.evidence') }}</h2><span class="small text-muted">{{ __('app.common.optional') }}</span></div>
                    <div class="card-body">
                        @if ($editing && $complaint->attachments->isNotEmpty())
                            <div class="small fw-medium text-heading mb-2">{{ __('app.complaints.existing_photos') }}</div>
                            <div class="photo-grid mb-3">
                                @foreach ($complaint->attachments as $photo)
                                    <label class="photo-tile">
                                        <img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}">
                                        <span class="photo-remove form-check m-0">
                                            <input class="form-check-input" type="checkbox" name="remove_attachments[]" value="{{ $photo->id }}">
                                            <span class="small">{{ __('app.complaints.remove_photo') }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        <label class="dropzone" data-dropzone data-preview="#photo-preview" data-max="{{ $maxAttachments }}">
                            <input type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp" multiple>
                            <i class="bi bi-cloud-arrow-up d-block mb-1"></i>
                            <div class="fw-medium text-heading small">{{ __('app.common.drop_photos') }}</div>
                            <div class="form-text mt-1">{{ __('app.common.max_files', ['count' => $maxAttachments, 'size' => round($maxAttachmentKb / 1024, 1)]) }}</div>
                            <div class="small text-primary mt-1" data-count data-template="{{ __('app.common.selected_files', ['count' => ':count']) }}"></div>
                        </label>
                        <div id="photo-preview" class="preview-grid"></div>
                        <x-form-error name="attachments" />
                        @foreach ($errors->get('attachments.*') as $messages)
                            @foreach ($messages as $m)<div class="invalid-feedback d-flex"><i class="bi bi-exclamation-circle"></i>{{ $m }}</div>@endforeach
                        @endforeach
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ $editing ? route('resident.complaints.show', $complaint) : route('resident.complaints.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i>{{ $editing ? __('app.actions.save') : __('app.actions.submit') }}</button>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="sticky-aside">
                    <div class="sc-card mb-3">
                        <div class="card-body small">
                            <div class="d-flex gap-2">
                                <i class="bi bi-info-circle text-primary"></i>
                                <div>
                                    @if ($duplicatePolicy === \App\Services\SettingsService::DUPLICATE_ALLOW)
                                        {{ __('app.complaints.policy_allow') }}
                                    @else
                                        {{ __('app.complaints.policy_strict') }}
                                        @if ($userMayDuplicate)<div class="mt-1 text-success">{{ __('app.complaints.policy_override') }}</div>@endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="sc-card">
                        <div class="sc-card-header">
                            <div>
                                <h2>{{ __('app.complaints.active_list') }}</h2>
                                <p class="card-subtitle-text">{{ __('app.complaints.active_list_hint') }}</p>
                            </div>
                        </div>
                        @forelse ($activeComplaints as $c)
                            <a href="{{ route('resident.complaints.show', $c) }}" class="d-flex justify-content-between align-items-center gap-2 px-3 py-2 border-bottom text-body">
                                <div class="min-w-0">
                                    <span class="tracking-id">{{ $c->tracking_id }}</span>
                                    <div class="small text-muted text-truncate">{{ $c->category->name }} · {{ $c->title }}</div>
                                </div>
                                <x-status-badge :status="$c->status" />
                            </a>
                        @empty
                            <p class="small text-muted px-3 py-3 mb-0">{{ __('app.common.none') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
