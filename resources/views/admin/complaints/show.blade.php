<x-layouts.app :title="$complaint->tracking_id">
    <x-page-header :title="__('app.complaints.details')" :crumbs="[__('app.nav.all_complaints') => route('admin.complaints.index'), $complaint->tracking_id => null]">
        <x-slot:actions>
            <a href="{{ route('track', ['id' => $complaint->tracking_id]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i>{{ __('app.nav.track') }}</a>
            <form method="POST" action="{{ route('admin.complaints.destroy', $complaint) }}" data-confirm="{{ __('app.complaints.delete_confirm', ['id' => $complaint->tracking_id]) }}">
                @csrf @method('DELETE')
                <button class="btn btn-danger-soft"><i class="bi bi-trash3"></i>{{ __('app.actions.delete') }}</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xl-8">
            @include('complaints.partials.summary', ['complaint' => $complaint, 'parentUrl' => $complaint->parent ? route('admin.complaints.show', $complaint->parent) : null])

            <div class="sc-card mb-4">
                <div class="sc-card-header"><h2>{{ __('app.complaints.timeline') }}</h2></div>
                <div class="card-body">@include('complaints.partials.timeline', ['complaint' => $complaint])</div>
            </div>

            @include('complaints.partials.comments', ['complaint' => $complaint])
        </div>

        <div class="col-xl-4">
            {{-- Assign --}}
            @if ($complaint->status !== \App\Enums\ComplaintStatus::Closed)
                <div class="sc-card mb-3">
                    <div class="sc-card-header">
                        <div>
                            <h2><i class="bi bi-person-gear"></i> {{ $complaint->assignee ? __('app.actions.reassign') : __('app.admin.assign_title') }}</h2>
                            <p class="card-subtitle-text">{{ __('app.admin.assign_text') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($staff->isEmpty())
                            <p class="small text-muted mb-2">{{ __('app.admin.users_empty') }}</p>
                            <a href="{{ route('admin.users.create', ['role' => 'staff']) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-plus"></i>{{ __('app.admin.add_user') }}</a>
                        @else
                            <form method="POST" action="{{ route('admin.complaints.assign', $complaint) }}">
                                @csrf
                                <select name="staff_id" class="form-select mb-2 @error('staff_id') is-invalid @enderror" required>
                                    <option value="">—</option>
                                    @foreach ($staff as $s)
                                        <option value="{{ $s->id }}" @selected(old('staff_id', $complaint->assigned_to) == $s->id)>
                                            {{ $s->name }}{{ $s->designation ? ' — '.$s->designation : '' }} ({{ trans_choice('app.common.open_tasks', $s->open_tasks_count, ['count' => $s->open_tasks_count]) }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-form-error name="staff_id" />
                                <textarea name="note" rows="2" class="form-control mb-2" placeholder="{{ __('app.fields.note') }} ({{ __('app.common.optional') }})">{{ old('note') }}</textarea>
                                @php $linkedOpen = $complaint->duplicates->filter(fn ($d) => $d->isActive())->count(); @endphp
                                @if ($linkedOpen)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="apply_to_linked" value="1" id="assign_linked" checked>
                                        <label class="form-check-label small" for="assign_linked">{{ __('app.admin.assign_linked', ['count' => $linkedOpen]) }}</label>
                                    </div>
                                @endif
                                <button class="btn btn-primary w-100"><i class="bi bi-person-check"></i>{{ $complaint->assignee ? __('app.actions.reassign') : __('app.actions.assign') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Status --}}
            @if (count($transitions))
                <div class="sc-card mb-3">
                    <div class="sc-card-header"><h2><i class="bi bi-arrow-repeat"></i> {{ __('app.admin.status_title') }}</h2></div>
                    <div class="card-body">
                        @include('complaints.partials.status-form', ['action' => route('admin.complaints.status', $complaint), 'transitions' => $transitions, 'complaint' => $complaint])
                    </div>
                </div>
            @endif

            @include('complaints.partials.meta', ['complaint' => $complaint, 'showResident' => true, 'linkRoute' => 'admin.complaints.show'])

            {{-- Duplicate linkage --}}
            <div class="sc-card mb-3">
                <div class="sc-card-header">
                    <div>
                        <h2><i class="bi bi-diagram-2"></i> {{ __('app.admin.link_title') }}</h2>
                        <p class="card-subtitle-text">{{ __('app.admin.link_text') }}</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($complaint->is_duplicate && $complaint->parent)
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="small">{{ __('app.common.linked_to') }} <a href="{{ route('admin.complaints.show', $complaint->parent) }}" class="tracking-id">{{ $complaint->parent->tracking_id }}</a></div>
                            <form method="POST" action="{{ route('admin.complaints.unlink', $complaint) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-link-45deg"></i>{{ __('app.actions.unlink') }}</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('admin.complaints.link', $complaint) }}" class="d-flex gap-2">
                            @csrf
                            <input name="parent_tracking_id" value="{{ old('parent_tracking_id') }}" class="form-control ltr @error('parent_tracking_id') is-invalid @enderror" style="font-family: var(--sc-font-mono)" placeholder="{{ __('app.admin.link_placeholder') }}" required>
                            <button class="btn btn-outline-secondary"><i class="bi bi-link"></i>{{ __('app.actions.link') }}</button>
                        </form>
                        <x-form-error name="parent_tracking_id" />
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
