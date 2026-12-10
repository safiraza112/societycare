<x-layouts.public :title="__('app.home.notices_title')">
    <div class="container py-5" style="max-width: 860px">
        <div class="mb-4">
            <div class="eyebrow mb-2">{{ __('app.nav.notices') }}</div>
            <h1 class="h3">{{ __('app.home.notices_title') }}</h1>
            <p class="text-muted">{{ __('app.home.notices_subtitle') }}</p>
        </div>
        <div class="sc-card">
            @forelse ($announcements as $notice)
                @include('public.partials.notice', ['notice' => $notice])
            @empty
                <x-empty-state variant="bell" :title="__('app.home.notices_empty')" />
            @endforelse
            <x-pager :paginator="$announcements" />
        </div>
    </div>
</x-layouts.public>
