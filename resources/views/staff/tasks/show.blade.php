<x-layouts.app :title="__('app.staff.task_title', ['id' => $complaint->tracking_id])">
    <x-page-header :title="__('app.staff.task_title', ['id' => $complaint->tracking_id])" :crumbs="[__('app.nav.tasks') => route('staff.tasks.index'), $complaint->tracking_id => null]" />

    <div class="row g-4">
        <div class="col-xl-8">
            @include('complaints.partials.summary', ['complaint' => $complaint, 'parentUrl' => $complaint->parent && $complaint->parent->assigned_to == auth()->id() ? route('staff.tasks.show', $complaint->parent) : null])

            <div class="sc-card mb-4">
                <div class="sc-card-header"><h2>{{ __('app.complaints.timeline') }}</h2></div>
                <div class="card-body">@include('complaints.partials.timeline', ['complaint' => $complaint])</div>
            </div>

            @include('complaints.partials.comments', ['complaint' => $complaint])
        </div>

        <div class="col-xl-4">
            <div class="sc-card mb-3" style="border-color: var(--sc-primary)">
                <div class="sc-card-header" style="background: var(--sc-primary-soft)">
                    <div>
                        <h2><i class="bi bi-wrench-adjustable"></i> {{ __('app.staff.action_title') }}</h2>
                        <p class="card-subtitle-text">{{ __('app.staff.action_text') }}</p>
                    </div>
                </div>
                <div class="card-body">
                    @if (count($transitions))
                        @include('complaints.partials.status-form', ['action' => route('staff.tasks.status', $complaint), 'transitions' => $transitions, 'complaint' => $complaint])
                    @else
                        <p class="small text-muted mb-0"><i class="bi bi-info-circle"></i> {{ __('app.staff.no_actions') }}</p>
                    @endif
                </div>
            </div>

            @include('complaints.partials.meta', ['complaint' => $complaint, 'showResident' => true, 'linkRoute' => null])
        </div>
    </div>
</x-layouts.app>
