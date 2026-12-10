<x-layouts.public :title="__('app.track.title')">
    <div class="container py-5" style="max-width: 920px">
        <div class="text-center mb-4">
            <div class="eyebrow mb-2">{{ __('app.nav.track') }}</div>
            <h1 class="h3">{{ __('app.track.title') }}</h1>
            <p class="text-muted">{{ __('app.track.subtitle') }}</p>
        </div>

        <div class="tracker-card mb-4 mx-auto" style="max-width: 620px">
            <form method="GET" action="{{ route('track') }}" class="tracker-input">
                <input type="text" name="id" value="{{ $query }}" class="form-control" placeholder="{{ __('app.track.placeholder') }}" aria-label="{{ __('app.fields.tracking_id') }}" required spellcheck="false" autocomplete="off" autofocus>
                <button class="btn btn-dark" type="submit"><i class="bi bi-search"></i>{{ __('app.actions.track') }}</button>
            </form>
        </div>

        @include('complaints.partials.track-result', ['public' => true])
    </div>
</x-layouts.public>
