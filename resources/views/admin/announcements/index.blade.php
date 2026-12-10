<x-layouts.app :title="__('app.nav.announcements')">
    <x-page-header :title="__('app.admin.announcements_title')" :subtitle="__('app.admin.announcements_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>{{ __('app.admin.announcement_new') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="sc-card">
        @if ($announcements->isEmpty())
            <x-empty-state variant="bell" :title="__('app.admin.announcements_empty')">
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>{{ __('app.admin.announcement_new') }}</a>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-hover">
                    <thead><tr>
                        <th>{{ __('app.fields.title') }}</th>
                        <th>{{ __('app.fields.level') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th>{{ __('app.fields.publish_at') }}</th>
                        <th>{{ __('app.fields.author') }}</th>
                        <th class="text-end">{{ __('app.fields.actions') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($announcements as $a)
                        @php
                            $state = ! $a->is_published ? ['draft', 'gray']
                                : ($a->expires_at && $a->expires_at->isPast() ? ['expired', 'gray']
                                : ($a->published_at && $a->published_at->isFuture() ? ['scheduled', 'sky'] : ['live', 'emerald']));
                        @endphp
                        <tr>
                            <td>
                                <span class="cell-title">@if ($a->is_pinned)<i class="bi bi-pin-angle-fill text-subtle"></i> @endif{{ $a->title }}</span>
                                <span class="cell-sub d-block text-truncate" style="max-width: 380px">{{ \Illuminate\Support\Str::limit($a->body, 90) }}</span>
                            </td>
                            <td><span class="pill no-dot pill-{{ $a->levelTone() }}">{{ __('app.levels.'.$a->level) }}</span></td>
                            <td><span class="pill pill-{{ $state[1] }}">{{ __('app.common.'.$state[0]) }}</span></td>
                            <td class="small text-muted">{{ ($a->published_at ?? $a->created_at)->translatedFormat('d M Y, h:i A') }}
                                @if ($a->expires_at)<div class="cell-sub">→ {{ $a->expires_at->translatedFormat('d M Y') }}</div>@endif</td>
                            <td class="small">{{ $a->author?->name ?? '—' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.announcements.edit', $a) }}" class="btn btn-outline-secondary btn-sm btn-icon" title="{{ __('app.actions.edit') }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}" data-confirm="{{ __('app.actions.confirm_delete') }}">@csrf @method('DELETE')
                                        <button class="btn btn-danger-soft btn-sm btn-icon" title="{{ __('app.actions.delete') }}"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :paginator="$announcements" />
        @endif
    </div>
</x-layouts.app>
