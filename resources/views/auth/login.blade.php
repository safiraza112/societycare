<x-layouts.auth :title="__('app.nav.login')">
    <h1 class="mb-1">{{ __('app.auth.login_title') }}</h1>
    <p class="text-muted mb-4">{{ __('app.auth.login_subtitle') }}</p>

    @if (session('status'))
        <div class="alert alert-success"><i class="bi bi-check-circle"></i><div>{{ session('status') }}</div></div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('app.fields.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control ltr @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            <x-form-error name="email" />
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label">{{ __('app.fields.password') }}</label>
                <a href="{{ route('password.request') }}" class="small mb-1">{{ __('app.auth.forgot_link') }}</a>
            </div>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            <x-form-error name="password" />
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
            <label class="form-check-label small" for="remember">{{ __('app.fields.remember_me') }}</label>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg">{{ __('app.nav.login') }}</button>
    </form>

    @if ($errors->first('email') === __('app.auth.verify_required'))
        <form method="POST" action="{{ route('verification.resend') }}" class="text-center mt-3">
            @csrf
            <input type="hidden" name="email" value="{{ old('email') }}">
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-envelope-arrow-up"></i> {{ __('app.auth.resend_verification') }}</button>
        </form>
    @endif

    <p class="text-center small text-muted mt-4 mb-0">
        {{ __('app.auth.no_account') }} <a href="{{ route('register') }}" class="fw-medium">{{ __('app.home.cta_register') }}</a>
    </p>
</x-layouts.auth>
