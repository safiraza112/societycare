@props(['title' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body>
<div class="auth-wrap">
    <aside class="auth-side">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2">
            <x-brand-mark />
            <span class="brand-text">
                <strong>{{ __('app.app_name') }}</strong>
                <span>{{ $settings->get('society_name') }}</span>
            </span>
        </a>
        <div>
            <h2>{{ __('app.auth.side_title') }}</h2>
            <ul class="auth-points">
                <li><i class="bi bi-check-circle"></i>{{ __('app.auth.side_point1') }}</li>
                <li><i class="bi bi-check-circle"></i>{{ __('app.auth.side_point2') }}</li>
                <li><i class="bi bi-check-circle"></i>{{ __('app.auth.side_point3') }}</li>
            </ul>
        </div>
        <div class="small" style="color:#64748B">&copy; {{ now()->year }} {{ $settings->get('society_name') }}</div>
    </aside>

    <main class="auth-main">
        <div class="auth-card {{ $wide ? 'wide' : '' }}">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 d-lg-none">
                    <x-brand-mark />
                    <strong class="text-heading">{{ __('app.app_name') }}</strong>
                </a>
                <a href="{{ route('home') }}" class="small text-muted d-none d-lg-inline-flex align-items-center gap-1">
                    <i class="bi {{ ($isRtl ?? false) ? 'bi-arrow-right' : 'bi-arrow-left' }}"></i>{{ __('app.nav.home') }}
                </a>
                @include('layouts.partials.language-menu')
            </div>
            @include('layouts.partials.flash', ['hideErrorSummary' => true])
            {{ $slot }}
        </div>
    </main>
</div>
@include('layouts.partials.scripts')
</body>
</html>
