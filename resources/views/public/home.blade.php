<x-layouts.public>
    {{-- Hero + instant tracker --}}
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <div class="eyebrow mb-3">{{ __('app.home.eyebrow') }}</div>
                    <h1>{{ __('app.home.title') }}</h1>
                    <p class="lead">{{ __('app.home.subtitle') }}</p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">{{ __('app.nav.go_to_portal') }}</a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">{{ __('app.home.cta_register') }}</a>
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg">{{ __('app.home.cta_login') }}</a>
                        @endauth
                    </div>
                    <div class="hero-stats">
                        <div><div class="v">{{ number_format($stats['total']) }}</div><div class="l">{{ __('app.home.stats_total') }}</div></div>
                        <div><div class="v">{{ number_format($stats['resolved']) }}</div><div class="l">{{ __('app.home.stats_resolved') }}</div></div>
                        <div><div class="v">{{ number_format($stats['open']) }}</div><div class="l">{{ __('app.home.stats_open') }}</div></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="tracker-card">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="stat-icon"><i class="bi bi-upc-scan"></i></span>
                            <h2 class="h6 mb-0">{{ __('app.home.tracker_label') }}</h2>
                        </div>
                        <p class="small text-muted mb-3">{{ __('app.home.tracker_hint') }}</p>
                        <form method="GET" action="{{ route('track') }}" class="tracker-input">
                            <input type="text" name="id" class="form-control" placeholder="{{ __('app.track.placeholder') }}" aria-label="{{ __('app.fields.tracking_id') }}" required spellcheck="false" autocomplete="off">
                            <button class="btn btn-dark" type="submit"><i class="bi bi-search"></i><span class="d-none d-sm-inline">{{ __('app.actions.track') }}</span></button>
                        </form>
                        <div class="d-flex gap-2 flex-wrap mt-3">
                            @foreach (\App\Enums\ComplaintStatus::cases() as $s)
                                <x-status-badge :status="$s" />
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow mb-2">{{ __('app.home.how_title') }}</div>
                <h2>{{ __('app.home.how_subtitle') }}</h2>
            </div>
            <div class="row g-3">
                @foreach ([['01', 'bi-pencil-square', 'step1'], ['02', 'bi-person-gear', 'step2'], ['03', 'bi-check2-circle', 'step3']] as [$n, $icon, $key])
                    <div class="col-md-4">
                        <div class="sc-card step-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="step-num">{{ $n }}</span>
                                <i class="bi {{ $icon }} fs-5 text-subtle"></i>
                            </div>
                            <h3>{{ __('app.home.'.$key.'_title') }}</h3>
                            <p>{{ __('app.home.'.$key.'_text') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($categories->isNotEmpty())
                <div class="mt-5">
                    <h3 class="h6 text-muted mb-3">{{ __('app.home.categories_title') }}</h3>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($categories as $category)
                            <span class="cat-chip"><i class="bi {{ $category->icon }}"></i>{{ $category->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Notices + portals --}}
    <section class="section pt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="sc-card h-100">
                        <div class="sc-card-header">
                            <div>
                                <h2>{{ __('app.home.notices_title') }}</h2>
                                <p class="card-subtitle-text">{{ __('app.home.notices_subtitle') }}</p>
                            </div>
                            <a href="{{ route('notices') }}" class="btn btn-ghost btn-sm">{{ __('app.home.notices_all') }}</a>
                        </div>
                        @forelse ($announcements as $notice)
                            @include('public.partials.notice', ['notice' => $notice, 'clamp' => true])
                        @empty
                            <x-empty-state variant="bell" :title="__('app.home.notices_empty')" />
                        @endforelse
                    </div>
                </div>
                <div class="col-lg-5">
                    <h2 class="h5 mb-3">{{ __('app.home.portals_title') }}</h2>
                    <div class="d-grid gap-3">
                        @foreach ([['resident', 'bi-house-door'], ['staff', 'bi-tools'], ['admin', 'bi-shield-check']] as [$role, $icon])
                            <div class="sc-card portal-card d-flex gap-3">
                                <i class="bi {{ $icon }}"></i>
                                <div>
                                    <h3 class="mt-0">{{ __('app.roles.'.$role) }}</h3>
                                    <p>{{ __('app.home.portal_'.$role) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
