{{-- Minimal, dependency-free error layout (works even when the session or database is unavailable). --}}
@php
    $loc = app()->getLocale();
    $rtl = in_array($loc, ['ur', 'pa', 'sd'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ $loc }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · {{ __('app.app_name') }}</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@700&family=Noto+Nastaliq+Urdu:wght@500&family=Noto+Naskh+Arabic:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap{{ $rtl ? '.rtl' : '' }}.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/societycare.css') }}">
</head>
<body>
<main class="error-page">
    <div>
        <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 mb-4">
            <span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11.5 12 4.5l8 7"/><path d="M6 10v9a1 1 0 0 0 1 1h3.5v-5h3v5H17a1 1 0 0 0 1-1v-9"/></svg></span>
            <strong class="text-heading">{{ __('app.app_name') }}</strong>
        </a>
        <div><span class="error-code">@yield('code')</span></div>
        <h1>@yield('title')</h1>
        <p class="text-muted">@yield('message')</p>
        <div class="d-flex gap-2 justify-content-center">
            <a href="javascript:history.back()" class="btn btn-outline-secondary">{{ __('app.errors.go_back') }}</a>
            <a href="{{ url('/') }}" class="btn btn-primary">{{ __('app.errors.go_home') }}</a>
        </div>
    </div>
</main>
</body>
</html>
