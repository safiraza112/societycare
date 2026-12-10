@props(['title' => null, 'hideErrorSummary' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body>
<a href="#main" class="skip-link">{{ __('app.common.skip_to_content') }}</a>
<div class="app-shell">
    @include('layouts.partials.sidebar')
    <div class="sidebar-backdrop"></div>

    <div class="app-main">
        @include('layouts.partials.topbar')

        <main id="main" class="page-content mx-auto">
            @include('layouts.partials.flash', ['hideErrorSummary' => $hideErrorSummary ?? false])
            {{ $slot }}
        </main>
    </div>
</div>
@include('layouts.partials.scripts')
</body>
</html>
