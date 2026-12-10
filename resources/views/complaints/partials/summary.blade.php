{{-- Header card shared by resident / staff / admin detail pages. --}}
<div class="sc-card mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="tracking-id lg">{{ $complaint->tracking_id }}</span>
            <x-status-badge :status="$complaint->status" />
            <x-priority-badge :priority="$complaint->priority" />
            @if ($complaint->is_duplicate)<x-duplicate-badge />@endif
            @if ($complaint->reopened_count)
                <span class="pill no-dot pill-amber"><i class="bi bi-arrow-counterclockwise"></i>{{ __('app.common.reopened_times', ['count' => $complaint->reopened_count]) }}</span>
            @endif
        </div>
        <h2 class="h4 mb-3">{{ $complaint->title }}</h2>

        @if ($complaint->is_duplicate && $complaint->parent)
            <div class="alert alert-warning py-2 mb-3">
                <i class="bi bi-diagram-2"></i>
                <div class="small">
                    <strong class="ltr-id">{{ __('app.complaints.linked_parent', ['id' => $complaint->parent->tracking_id]) }}</strong>
                    — {{ __('app.complaints.linked_parent_text') }}
                    @if ($parentUrl ?? null)<a href="{{ $parentUrl }}" class="ms-1">{{ __('app.actions.view') }}</a>@endif
                </div>
            </div>
        @endif

        <p class="mb-0" style="white-space: pre-line">{{ $complaint->description }}</p>

        @include('complaints.partials.photos', ['complaint' => $complaint])

        <div class="divider my-4"></div>
        @include('complaints.partials.status-track', ['complaint' => $complaint])
    </div>
</div>
