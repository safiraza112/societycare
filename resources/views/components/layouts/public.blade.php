@props(['title' => null, 'hideErrorSummary' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body>
<header class="public-nav">
    <div class="container">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2">
            <x-brand-mark />
            <span class="brand-text">
                <strong>{{ __('app.app_name') }}</strong>
                <span>{{ $settings->get('society_name') }}</span>
            </span>
        </a>
        <nav class="nav-links d-none d-md-flex gap-4 ms-3">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{{ __('app.nav.home') }}</a>
            <a href="{{ route('track') }}" class="{{ request()->routeIs('track') ? 'active' : '' }}">{{ __('app.nav.track') }}</a>
            <a href="{{ route('notices') }}" class="{{ request()->routeIs('notices') ? 'active' : '' }}">{{ __('app.nav.notices') }}</a>
        </nav>
        <div class="ms-auto d-flex align-items-center gap-2">
            @include('layouts.partials.language-menu')
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">{{ __('app.nav.go_to_portal') }} <i class="bi bi-arrow-right-short {{ ($isRtl ?? false) ? 'bi-arrow-left-short' : '' }}"></i></a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm d-none d-sm-inline-flex">{{ __('app.nav.login') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('app.nav.register') }}</a>
            @endauth
        </div>
    </div>
</header>

<main>
    @if (session('success') || session('error'))
        <div class="container pt-3">@include('layouts.partials.flash', ['hideErrorSummary' => true])</div>
    @endif
    {{ $slot }}
</main>

<footer class="public-footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-3">
        <div>
            <div class="fw-semibold text-heading">{{ $settings->get('society_name') }}</div>
            @if ($settings->get('society_address'))<div>{{ $settings->get('society_address') }}</div>@endif
            <div class="d-flex gap-3 mt-1">
                @if ($settings->get('contact_email'))<span class="ltr"><i class="bi bi-envelope"></i> {{ $settings->get('contact_email') }}</span>@endif
                @if ($settings->get('contact_phone'))<span class="ltr"><i class="bi bi-telephone"></i> {{ $settings->get('contact_phone') }}</span>@endif
            </div>
        </div>
        <div class="text-md-end">
            <div>{{ __('app.app_name') }} — {{ __('app.tagline') }}</div>
            <div>&copy; {{ now()->year }} {{ $settings->get('society_name') }}. {{ __('app.home.footer_rights') }}</div>
        </div>
    </div>
</footer>
@include('layouts.partials.scripts')
</body>
</html>
