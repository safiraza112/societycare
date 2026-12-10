<x-layouts.app :title="__('app.nav.dashboard')">
    <x-page-header :title="__('app.dashboard.greeting', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])" :subtitle="__('app.dashboard.admin_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.complaints.index', ['status' => 'pending']) }}" class="btn btn-outline-secondary"><i class="bi bi-inbox"></i>{{ __('app.status.pending') }}</a>
            <a href="{{ route('admin.complaints.index') }}" class="btn btn-primary"><i class="bi bi-inboxes"></i>{{ __('app.nav.all_complaints') }}</a>
        </x-slot:actions>
    </x-page-header>

    @php
        $tiles = [
            ['bi-collection', __('app.dashboard.total_complaints'), number_format($summary['total']), null, route('admin.complaints.index')],
            ['bi-hourglass-split', __('app.dashboard.open_now'), number_format($summary['open']), __('app.dashboard.unassigned').': '.$summary['unassigned'], route('admin.complaints.index', ['assignee' => 'none', 'status' => 'pending'])],
            ['bi-lightning-charge', __('app.dashboard.urgent_open'), number_format($summary['urgent_open']), null, route('admin.complaints.index', ['priority' => 'urgent'])],
            ['bi-check2-circle', __('app.dashboard.resolved_this_month'), number_format($summary['resolved_month']), null, null],
            ['bi-stopwatch', __('app.dashboard.avg_resolution'), $summary['avg_resolution_hours'] !== null ? ($summary['avg_resolution_hours'] < 1 ? __('app.common.less_than_hour') : __('app.common.hours', ['value' => $summary['avg_resolution_hours']])) : '—', null, null],
            ['bi-star', __('app.dashboard.avg_rating'), $summary['avg_rating'] !== null ? number_format($summary['avg_rating'], 2).' / 5' : '—', null, null],
            ['bi-files', __('app.dashboard.duplicates'), number_format($summary['duplicates']), null, route('admin.complaints.index', ['duplicate' => '1'])],
            ['bi-person-plus', __('app.dashboard.pending_approvals'), number_format($summary['pending_approvals']), null, route('admin.users.index', ['tab' => 'pending'])],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tiles as [$icon, $label, $value, $meta, $url])
            <div class="col-6 col-lg-3">
                @if ($url)<a href="{{ $url }}" class="sc-card stat-card d-block text-body">@else<div class="sc-card stat-card">@endif
                    <div class="stat-label"><span class="stat-icon"><i class="bi {{ $icon }}"></i></span>{{ $label }}</div>
                    <div class="stat-value">{{ $value }}</div>
                    @if ($meta)<div class="stat-meta">{{ $meta }}</div>@endif
                @if ($url)</a>@else</div>@endif
            </div>
        @endforeach
    </div>

    @if ($summary['total'] === 0)
        <div class="sc-card mb-4">
            <x-empty-state variant="inbox" :title="__('app.complaints.empty_admin')" :text="__('app.dashboard.no_chart_data')" />
        </div>
    @else
        <div class="row g-4 mb-4">
            <div class="col-xl-8">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_trend') }}</h2></div>
                    <div class="card-body"><div class="chart-box tall"><canvas id="chartTrend"></canvas></div></div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_status') }}</h2></div>
                    <div class="card-body"><div class="chart-box tall"><canvas id="chartStatus"></canvas></div></div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_category') }}</h2></div>
                    <div class="card-body"><div class="chart-box"><canvas id="chartCategory"></canvas></div></div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_location') }}</h2></div>
                    <div class="card-body"><div class="chart-box">
                        @if (count($charts['location']))<canvas id="chartLocation"></canvas>@else<div class="chart-empty">—</div>@endif
                    </div></div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_duplicates') }}</h2></div>
                    <div class="card-body"><div class="chart-box">
                        @if (count($charts['duplicates']))<canvas id="chartDuplicates"></canvas>@else<div class="chart-empty">{{ __('app.common.none') }}</div>@endif
                    </div></div>
                    @if ($mostRepeated->isNotEmpty())
                        <div class="border-top">
                            <div class="px-3 pt-3 small fw-medium text-heading">{{ __('app.dashboard.most_repeated') }}</div>
                            @foreach ($mostRepeated as $c)
                                <a href="{{ route('admin.complaints.show', $c) }}" class="d-flex justify-content-between align-items-center px-3 py-2 text-body">
                                    <span class="min-w-0 text-truncate"><span class="tracking-id">{{ $c->tracking_id }}</span> <span class="small text-muted ms-1">{{ $c->category->name }} · {{ $c->location?->name }}</span></span>
                                    <span class="pill no-dot pill-rose">+{{ $c->duplicates_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-xl-7">
                <div class="sc-card h-100">
                    <div class="sc-card-header"><h2>{{ __('app.dashboard.chart_staff') }}</h2></div>
                    @if (count($charts['staff']))
                        <div class="card-body pb-0"><div class="chart-box" style="height:200px"><canvas id="chartStaff"></canvas></div></div>
                        <div class="table-wrap" style="max-height: 260px">
                            <table class="table table-sm">
                                <thead><tr>
                                    <th>{{ __('app.fields.staff') }}</th>
                                    <th class="text-end">{{ __('app.dashboard.staff_assigned') }}</th>
                                    <th class="text-end">{{ __('app.dashboard.staff_open') }}</th>
                                    <th class="text-end">{{ __('app.dashboard.staff_resolved') }}</th>
                                    <th class="text-end">{{ __('app.dashboard.staff_avg_hours') }}</th>
                                    <th class="text-end">{{ __('app.dashboard.staff_rating') }}</th>
                                </tr></thead>
                                <tbody>
                                @foreach ($charts['staff'] as $s)
                                    <tr>
                                        <td><span class="text-heading fw-medium">{{ $s['name'] }}</span><div class="cell-sub">{{ $s['designation'] }}</div></td>
                                        <td class="text-end">{{ $s['assigned'] }}</td>
                                        <td class="text-end">{{ $s['open'] }}</td>
                                        <td class="text-end">{{ $s['resolved'] }}</td>
                                        <td class="text-end">{{ $s['avg_hours'] === null ? '—' : ($s['avg_hours'] < 1 ? __('app.common.less_than_hour') : $s['avg_hours']) }}</td>
                                        <td class="text-end">{{ $s['avg_rating'] ? number_format($s['avg_rating'], 1).' ★' : '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="card-body"><div class="chart-empty py-5">{{ __('app.admin.users_empty') }}</div></div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="sc-card">
                <div class="sc-card-header">
                    <h2>{{ __('app.dashboard.latest_complaints') }}</h2>
                    <a href="{{ route('admin.complaints.index') }}" class="btn btn-ghost btn-sm">{{ __('app.dashboard.view_all') }}</a>
                </div>
                @if ($latest->isEmpty())
                    <x-empty-state :title="__('app.complaints.empty_admin')" />
                @else
                    <div class="table-wrap">
                        <table class="table table-hover">
                            <thead><tr>
                                <th>{{ __('app.fields.tracking_id') }}</th>
                                <th>{{ __('app.fields.title') }}</th>
                                <th>{{ __('app.fields.status') }}</th>
                                <th class="d-none d-md-table-cell">{{ __('app.fields.assigned_to') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($latest as $c)
                                <tr data-href="{{ route('admin.complaints.show', $c) }}">
                                    <td><a href="{{ route('admin.complaints.show', $c) }}" class="tracking-id">{{ $c->tracking_id }}</a></td>
                                    <td><span class="cell-title">{{ $c->title }}</span><span class="cell-sub">{{ $c->category->name }} · {{ $c->unitLabel() }}</span></td>
                                    <td><x-status-badge :status="$c->status" /></td>
                                    <td class="d-none d-md-table-cell small">{{ $c->assignee?->name ?? __('app.common.unassigned') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="sc-card">
                <div class="sc-card-header">
                    <h2>{{ __('app.dashboard.pending_residents') }}</h2>
                    <a href="{{ route('admin.users.index', ['tab' => 'pending']) }}" class="btn btn-ghost btn-sm">{{ __('app.dashboard.view_all') }}</a>
                </div>
                @forelse ($pendingResidents as $r)
                    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                        <x-avatar :user="$r" size="sm" />
                        <div class="min-w-0 flex-grow-1">
                            <div class="text-heading small fw-medium text-truncate">{{ $r->name }}</div>
                            <div class="cell-sub">{{ $r->unitLabel() }} · {{ $r->created_at->diffForHumans() }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.users.approve', $r) }}">@csrf
                            <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2"></i>{{ __('app.actions.approve') }}</button>
                        </form>
                    </div>
                @empty
                    <p class="small text-muted px-3 py-3 mb-0">{{ __('app.admin.pending_empty') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    @if ($summary['total'] > 0)
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.js"></script>
            <script>
                (function () {
                    const data = @json($charts);
                    const palette = ['#146C43', '#1E293B', '#0EA5E9', '#6366F1', '#F59E0B', '#94A3B8', '#10B981', '#E11D48', '#64748B', '#0F766E'];
                    const statusColors = { pending: '#F59E0B', assigned: '#0EA5E9', in_progress: '#6366F1', resolved: '#10B981', closed: '#94A3B8' };
                    const t = {
                        total: @json(__('app.dashboard.series_total')),
                        open: @json(__('app.dashboard.series_open')),
                        submitted: @json(__('app.dashboard.series_submitted')),
                        resolved: @json(__('app.dashboard.series_resolved')),
                        assigned: @json(__('app.dashboard.staff_assigned')),
                    };
                    const barOpts = (horizontal) => ({
                        indexAxis: horizontal ? 'y' : 'x',
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: !horizontal }, ticks: { precision: 0 }, beginAtZero: true, reverse: horizontal && document.documentElement.dir === 'rtl' },
                            y: { grid: { display: horizontal ? false : true }, ticks: { precision: 0 }, beginAtZero: true, position: document.documentElement.dir === 'rtl' ? 'right' : 'left' },
                        },
                    });

                    window.SocietyCareCharts([
                        { id: 'chartTrend', chart: { type: 'line', data: {
                            labels: data.trend.map(r => r.label),
                            datasets: [
                                { label: t.submitted, data: data.trend.map(r => r.submitted), borderColor: '#1E293B', backgroundColor: 'rgba(30,41,59,.06)', fill: true, tension: .35, pointRadius: 3 },
                                { label: t.resolved, data: data.trend.map(r => r.resolved), borderColor: '#146C43', backgroundColor: 'rgba(20,108,67,.08)', fill: true, tension: .35, pointRadius: 3 },
                            ] },
                            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, position: document.documentElement.dir === 'rtl' ? 'right' : 'left' }, x: { grid: { display: false }, reverse: document.documentElement.dir === 'rtl' } } } } },
                        { id: 'chartStatus', chart: { type: 'doughnut', data: {
                            labels: data.status.map(r => r.label),
                            datasets: [{ data: data.status.map(r => r.total), backgroundColor: data.status.map(r => statusColors[r.key]), borderWidth: 2, borderColor: '#fff' }] },
                            options: { cutout: '68%', plugins: { legend: { position: 'bottom' } } } } },
                        { id: 'chartCategory', chart: { type: 'bar', data: {
                            labels: data.category.map(r => r.label),
                            datasets: [{ label: t.total, data: data.category.map(r => r.total), backgroundColor: '#146C43', borderRadius: 4, maxBarThickness: 22 }] },
                            options: barOpts(true) } },
                        { id: 'chartLocation', chart: { type: 'bar', data: {
                            labels: data.location.map(r => r.label),
                            datasets: [
                                { label: t.total, data: data.location.map(r => r.total), backgroundColor: '#CBD5E1', borderRadius: 4, maxBarThickness: 26 },
                                { label: t.open, data: data.location.map(r => r.open), backgroundColor: '#1E293B', borderRadius: 4, maxBarThickness: 26 },
                            ] },
                            options: Object.assign(barOpts(false), { plugins: { legend: { display: true, position: 'bottom' } } }) } },
                        { id: 'chartDuplicates', chart: { type: 'bar', data: {
                            labels: data.duplicates.map(r => r.label),
                            datasets: [{ label: t.total, data: data.duplicates.map(r => r.total), backgroundColor: '#E11D48', borderRadius: 4, maxBarThickness: 22 }] },
                            options: barOpts(true) } },
                        { id: 'chartStaff', chart: { type: 'bar', data: {
                            labels: data.staff.map(r => r.name),
                            datasets: [
                                { label: t.assigned, data: data.staff.map(r => r.assigned), backgroundColor: '#CBD5E1', borderRadius: 4, maxBarThickness: 22 },
                                { label: t.resolved, data: data.staff.map(r => r.resolved), backgroundColor: '#146C43', borderRadius: 4, maxBarThickness: 22 },
                            ] },
                            options: Object.assign(barOpts(false), { plugins: { legend: { display: true, position: 'bottom' } } }) } },
                    ]);
                })();
            </script>
        @endpush
    @endif
</x-layouts.app>
