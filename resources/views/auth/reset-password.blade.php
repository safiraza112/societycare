<x-layouts.auth :title="__('app.auth.reset_title')">
    <h1 class="mb-1">{{ __('app.auth.reset_title') }}</h1>
    <p class="text-muted mb-4">{{ __('app.auth.forgot_subtitle') }}</p>

    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('app.fields.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" class="form-control ltr @error('email') is-invalid @enderror" required autocomplete="username">
            <x-form-error name="email" />
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">{{ __('app.fields.new_password') }}</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="new-password">
            <x-form-error name="password" />
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">{{ __('app.fields.password_confirmation') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" required autocomplete="new-password">
            <x-form-error name="password_confirmation" />
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg">{{ __('app.auth.reset_button') }}</button>
    </form>
</x-layouts.auth>
