{{-- Vertical history of status changes, assignments and system events. --}}
@php $entries = $entries ?? $complaint->timeline->reject(fn ($e) => $e->isComment()); @endphp
<ul class="timeline">
    @foreach ($entries as $entry)
        @php
            $text = $entry->present();
            $tone = $entry->to_status?->tone() ?? 'gray';
            $icon = match ($entry->type) {
                \App\Enums\TimelineEntryType::Assignment => 'bi-person-check',
                \App\Enums\TimelineEntryType::StatusChange => $entry->to_status?->icon() ?? 'bi-arrow-repeat',
                default => $entry->to_status ? $entry->to_status->icon() : 'bi-info-circle',
            };
        @endphp
        <li class="timeline-item">
            <span class="timeline-marker tone-{{ $tone }}"><i class="bi {{ $icon }}"></i></span>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="timeline-title">
                    @if ($text['system'])
                        {{ $text['system'] }}
                    @elseif ($entry->to_status)
                        {{ __('app.timeline.status_changed', ['status' => $entry->to_status->label()]) }}
                    @endif
                </span>
                @if ($entry->to_status && $entry->type !== \App\Enums\TimelineEntryType::System && $text['system'])
                    <x-status-badge :status="$entry->to_status" />
                @endif
            </div>
            <div class="timeline-meta">
                {{ $entry->created_at->translatedFormat('d M Y, h:i A') }}
                @if ($entry->user && ! ($public ?? false))
                    · {{ $entry->user->name }} <span class="role-tag {{ $entry->user->role->value }}">{{ $entry->user->role->label() }}</span>
                @elseif ($entry->user && ($public ?? false) && ! $entry->user->isResident())
                    · {{ $entry->user->role->label() }}
                @endif
            </div>
            @if ($text['note'] && (! ($public ?? false) || ! $entry->user?->isResident()))
                <div class="timeline-note">{{ $text['note'] }}</div>
            @endif
            @if (! ($public ?? false) && $entry->relationLoaded('attachments') && $entry->attachments->isNotEmpty())
                <div class="photo-grid mt-2" style="grid-template-columns: repeat(auto-fill, minmax(84px, 1fr))">
                    @foreach ($entry->attachments as $photo)
                        <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="photo-tile"><img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </li>
    @endforeach
</ul>
