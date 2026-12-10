<x-layouts.auth :title="__('app.auth.forgot_title')">
    <div class="stat-icon mb-3" style="width:40px;height:40px"><i class="bi bi-key"></i></div>
    <h1 class="mb-1">{{ __('app.auth.forgot_title') }}</h1>
    <p class="text-muted mb-4">{{ __('app.auth.forgot_subtitle') }}</p>

    @if (session('status'))
        <div class="alert alert-success"><i class="bi bi-envelope-check"></i><div>{{ session('status') }}</div></div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">{{ __('app.fields.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control ltr @error('email') is-invalid @enderror" required autofocus>
            <x-form-error name="email" />
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg">{{ __('app.auth.send_link') }}</button>
    </form>

    <p class="text-center small mt-4 mb-0"><a href="{{ route('login') }}">{{ __('app.auth.back_to_login') }}</a></p>
</x-layouts.auth>
