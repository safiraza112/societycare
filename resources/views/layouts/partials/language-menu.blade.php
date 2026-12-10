{{-- Language switcher: persisted in the session and, when signed in, on the user profile. --}}
<div class="dropdown">
    <button class="topbar-btn {{ $btnClass ?? '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('app.topbar.language') }}">
        <i class="bi bi-translate"></i>
        <span class="d-none d-md-inline">{{ __('app.languages.'.app()->getLocale()) }}</span>
        <i class="bi bi-chevron-down small" style="font-size:.7rem"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        <div class="dropdown-header">{{ __('app.topbar.language') }}</div>
        @foreach (\App\Models\User::SUPPORTED_LOCALES as $code)
            <form method="POST" action="{{ route('language.switch') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" class="dropdown-item {{ app()->getLocale() === $code ? 'active' : '' }}" lang="{{ $code }}">
                    <span class="flex-grow-1">{{ __('app.languages.'.$code) }}</span>
                    <span class="text-subtle small ltr" style="font-family: var(--sc-font-mono)">{{ strtoupper($code) }}</span>
                    @if (app()->getLocale() === $code)<i class="bi bi-check2"></i>@endif
                </button>
            </form>
        @endforeach
    </div>
</div>
