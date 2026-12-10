<x-layouts.app :title="__('app.track.title')">
    <x-page-header :title="__('app.track.title')" :subtitle="__('app.track.subtitle')" />

    <div class="sc-card p-3 mb-4">
        <form method="GET" action="{{ route('portal.track') }}" class="tracker-input" style="max-width: 560px">
            <input type="text" name="id" value="{{ $query }}" class="form-control" placeholder="{{ __('app.track.placeholder') }}" aria-label="{{ __('app.fields.tracking_id') }}" required spellcheck="false" autocomplete="off">
            <button class="btn btn-dark" type="submit"><i class="bi bi-search"></i>{{ __('app.actions.track') }}</button>
        </form>
    </div>

    @include('complaints.partials.track-result', ['public' => false])
</x-layouts.app>
