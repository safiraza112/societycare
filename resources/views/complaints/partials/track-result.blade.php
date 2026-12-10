@if ($searched && ! $complaint)
    <div class="sc-card">
        <x-empty-state variant="search" :title="__('app.track.not_found_short')" :text="__('app.track.not_found', ['id' => $query])" />
    </div>
@elseif ($complaint)
    @php
        $user = auth()->user();
        $fullUrl = null;
        if ($user && $user->can('view', $complaint)) {
            $fullUrl = match (true) {
                $user->isAdmin() => route('admin.complaints.show', $complaint),
                $user->isStaff() => route('staff.tasks.show', $complaint),
                default => route('resident.complaints.show', $complaint),
            };
        }
    @endphp
    <div class="sc-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="tracking-id lg">{{ $complaint->tracking_id }}</span>
                        <x-status-badge :status="$complaint->status" />
                        <x-priority-badge :priority="$complaint->priority" />
                        @if ($complaint->is_duplicate)<x-duplicate-badge />@endif
                    </div>
                    <h2 class="h5 mb-1">{{ $complaint->title }}</h2>
                    <div class="small text-muted">
                        <i class="bi {{ $complaint->category->icon }}"></i> {{ $complaint->category->name }}
                        · <i class="bi bi-geo-alt"></i> {{ $complaint->location?->name ?? '—' }}
                        · {{ __('app.track.submitted_on', ['date' => $complaint->created_at->translatedFormat('d M Y')]) }}
                    </div>
                </div>
                @if ($fullUrl)
                    <div><a href="{{ $fullUrl }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-up-right"></i>{{ __('app.track.open_full') }}</a></div>
                @endif
            </div>

            @include('complaints.partials.status-track', ['complaint' => $complaint])
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="sc-card">
                <div class="sc-card-header"><h2>{{ __('app.track.history') }}</h2>
                    <span class="small text-muted">{{ __('app.track.last_update', ['time' => $complaint->updated_at->diffForHumans()]) }}</span>
                </div>
                <div class="card-body">
                    @include('complaints.partials.timeline', ['complaint' => $complaint, 'entries' => $complaint->timeline, 'public' => true])
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="sc-card mb-3">
                <div class="sc-card-header"><h2>{{ __('app.track.technician') }}</h2></div>
                <div class="card-body">
                    @if ($complaint->assignee)
                        <div class="d-flex align-items-center gap-2">
                            <x-avatar :user="$complaint->assignee" size="lg" />
                            <div>
                                <div class="fw-semibold text-heading">{{ $complaint->assignee->name }}</div>
                                <div class="small text-muted">{{ $complaint->assignee->designation ?: __('app.roles.staff') }}</div>
                            </div>
                        </div>
                        @if ($complaint->assigned_at)
                            <div class="small text-muted mt-2"><i class="bi bi-clock"></i> {{ $complaint->assigned_at->translatedFormat('d M Y, h:i A') }}</div>
                        @endif
                    @else
                        <p class="small text-muted mb-0">{{ __('app.track.no_technician') }}</p>
                    @endif
                </div>
            </div>
            @if ($complaint->resolution_remarks)
                <div class="sc-card mb-3">
                    <div class="sc-card-header"><h2>{{ __('app.complaints.resolution_remarks') }}</h2></div>
                    <div class="card-body small" style="white-space: pre-line">{{ $complaint->resolution_remarks }}</div>
                </div>
            @endif
            @if ($complaint->feedback)
                <div class="sc-card mb-3">
                    <div class="sc-card-header"><h2>{{ __('app.complaints.resident_feedback') }}</h2></div>
                    <div class="card-body"><x-stars :rating="$complaint->feedback->rating" /></div>
                </div>
            @endif
            @if ($public)
                <p class="small text-muted"><i class="bi bi-shield-lock"></i> {{ __('app.track.privacy_note') }}</p>
            @endif
        </div>
    </div>
@else
    <div class="sc-card">
        <x-empty-state variant="search" :title="__('app.track.title')" :text="__('app.track.prompt')" />
    </div>
@endif
