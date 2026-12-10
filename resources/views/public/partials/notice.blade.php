<article class="notice">
    <div class="d-flex align-items-start justify-content-between gap-2">
        <h3 class="notice-title" dir="auto">
            @if ($notice->is_pinned)<i class="bi bi-pin-angle-fill text-subtle me-1" title="{{ __('app.common.pinned') }}"></i>@endif
            {{ $notice->title }}
        </h3>
        @if ($notice->level !== 'general')
            <span class="pill no-dot pill-{{ $notice->levelTone() }}">{{ __('app.levels.'.$notice->level) }}</span>
        @endif
    </div>
    <p dir="auto" class="notice-body {{ ($clamp ?? false) ? 'clamp' : '' }}">{{ $notice->body }}</p>
    <div class="notice-meta mt-2">
        <span><i class="bi bi-calendar3"></i> {{ ($notice->published_at ?? $notice->created_at)->translatedFormat('d M Y') }}</span>
        @if ($notice->relationLoaded('author') && $notice->author)<span>· {{ $notice->author->name }}</span>@endif
    </div>
</article>
