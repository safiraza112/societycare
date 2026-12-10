<div class="sc-card mb-3">
    <div class="sc-card-header"><h2>{{ __('app.complaints.details') }}</h2></div>
    <div class="card-body">
        <dl class="meta-list">
            <dt>{{ __('app.fields.category') }}</dt>
            <dd><i class="bi {{ $complaint->category->icon }} text-muted"></i> {{ $complaint->category->name }}
                <div class="small text-subtle">{{ __('app.complaints.sla', ['hours' => $complaint->category->sla_hours]) }}
                    @if ($complaint->isActive() && $complaint->created_at->addHours($complaint->category->sla_hours)->isPast())
                        · <span class="text-danger">{{ __('app.complaints.overdue') }}</span>
                    @endif
                </div>
            </dd>
            <dt>{{ __('app.fields.unit') }}</dt>
            <dd>{{ $complaint->unitLabel() }}</dd>
            @if ($showResident ?? false)
                <dt>{{ __('app.complaints.reported_by') }}</dt>
                <dd>
                    <div class="d-flex align-items-center gap-2">
                        <x-avatar :user="$complaint->user" size="sm" />
                        <div class="min-w-0">
                            <div class="text-truncate">{{ $complaint->user->name }}</div>
                            <div class="small text-muted ltr">{{ $complaint->user->phone }}</div>
                        </div>
                    </div>
                </dd>
            @endif
            <dt>{{ __('app.fields.assigned_to') }}</dt>
            <dd>
                @if ($complaint->assignee)
                    <div class="d-flex align-items-center gap-2">
                        <x-avatar :user="$complaint->assignee" size="sm" />
                        <div>
                            <div>{{ $complaint->assignee->name }}</div>
                            <div class="small text-muted">{{ $complaint->assignee->designation }}</div>
                        </div>
                    </div>
                @else
                    <span class="text-muted">{{ __('app.common.unassigned') }}</span>
                @endif
            </dd>
            <dt>{{ __('app.fields.submitted') }}</dt>
            <dd>{{ $complaint->created_at->translatedFormat('d M Y, h:i A') }}</dd>
            @if ($complaint->resolved_at)
                <dt>{{ __('app.status.resolved') }}</dt>
                <dd>{{ $complaint->resolved_at->translatedFormat('d M Y, h:i A') }}
                    <span class="small text-muted">({{ __('app.common.hours', ['value' => $complaint->resolutionHours()]) }})</span></dd>
            @endif
            @if ($complaint->closed_at)
                <dt>{{ __('app.status.closed') }}</dt>
                <dd>{{ $complaint->closed_at->translatedFormat('d M Y, h:i A') }}</dd>
            @endif
        </dl>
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
        <div class="sc-card-header"><h2>{{ __('app.complaints.resident_feedback') }}</h2><x-stars :rating="$complaint->feedback->rating" /></div>
        @if ($complaint->feedback->comments)
            <div class="card-body small" style="white-space: pre-line">{{ $complaint->feedback->comments }}</div>
        @endif
    </div>
@endif

@if ($complaint->duplicates->isNotEmpty())
    <div class="sc-card mb-3">
        <div class="sc-card-header">
            <h2>{{ __('app.complaints.linked_reports') }}</h2>
            <span class="pill no-dot pill-rose">{{ $complaint->duplicates->count() }}</span>
        </div>
        <ul class="list-unstyled mb-0">
            @foreach ($complaint->duplicates as $dup)
                <li class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <div class="min-w-0">
                        @if ($linkRoute ?? null)
                            <a href="{{ route($linkRoute, $dup) }}" class="tracking-id">{{ $dup->tracking_id }}</a>
                        @else
                            <span class="tracking-id">{{ $dup->tracking_id }}</span>
                        @endif
                        <div class="small text-muted text-truncate">{{ $dup->created_at->translatedFormat('d M Y') }}{{ $dup->relationLoaded('user') ? ' · '.$dup->user->name : '' }}</div>
                    </div>
                    <x-status-badge :status="$dup->status" />
                </li>
            @endforeach
        </ul>
    </div>
@endif
