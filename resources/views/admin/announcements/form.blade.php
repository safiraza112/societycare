@php $editing = $announcement->exists; @endphp
<x-layouts.app :title="$editing ? __('app.admin.announcement_edit') : __('app.admin.announcement_new')" hide-error-summary>
    <x-page-header :title="$editing ? __('app.admin.announcement_edit') : __('app.admin.announcement_new')"
        :crumbs="[__('app.nav.announcements') => route('admin.announcements.index'), ($editing ? \Illuminate\Support\Str::limit($announcement->title, 30) : __('app.admin.announcement_new')) => null]" />

    <form method="POST" action="{{ $editing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="sc-card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="title">{{ __('app.fields.title') }}<span class="required-mark">*</span></label>
                            <input id="title" name="title" value="{{ old('title', $announcement->title) }}" maxlength="180" class="form-control @error('title') is-invalid @enderror" required>
                            <x-form-error name="title" />
                        </div>
                        <div>
                            <label class="form-label" for="body">{{ __('app.fields.message') }}<span class="required-mark">*</span></label>
                            <textarea id="body" name="body" rows="10" class="form-control @error('body') is-invalid @enderror" required>{{ old('body', $announcement->body) }}</textarea>
                            <x-form-error name="body" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="sc-card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="level">{{ __('app.fields.level') }}</label>
                            <select id="level" name="level" class="form-select">
                                @foreach (\App\Models\Announcement::LEVELS as $level)
                                    <option value="{{ $level }}" @selected(old('level', $announcement->level) === $level)>{{ __('app.levels.'.$level) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="published_at">{{ __('app.fields.publish_at') }}</label>
                            <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $announcement->published_at?->format('Y-m-d\TH:i')) }}" class="form-control @error('published_at') is-invalid @enderror">
                            <div class="form-text">{{ __('app.admin.publish_hint') }}</div>
                            <x-form-error name="published_at" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="expires_at">{{ __('app.fields.expires_at') }}</label>
                            <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}" class="form-control @error('expires_at') is-invalid @enderror">
                            <div class="form-text">{{ __('app.admin.expires_hint') }}</div>
                            <x-form-error name="expires_at" />
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_published" value="1" id="is_published" @checked(old('is_published', $announcement->is_published))>
                            <label class="form-check-label" for="is_published">{{ __('app.fields.published') }}</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_pinned" value="1" id="is_pinned" @checked(old('is_pinned', $announcement->is_pinned))>
                            <label class="form-check-label" for="is_pinned">{{ __('app.fields.pinned') }}</label>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary flex-grow-1">{{ __('app.actions.cancel') }}</a>
                            <button class="btn btn-primary flex-grow-1">{{ $editing ? __('app.actions.save') : __('app.actions.create') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
