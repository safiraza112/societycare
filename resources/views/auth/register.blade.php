<x-layouts.auth :title="__('app.nav.register')" wide>
    <h1 class="mb-1">{{ __('app.auth.register_title') }}</h1>
    <p class="text-muted mb-4">{{ __('app.auth.register_subtitle') }}</p>

    @if (! $registrationOpen)
        <div class="alert alert-warning"><i class="bi bi-lock"></i><div>{{ __('app.auth.registration_closed') }}</div></div>
    @elseif ($blocks->isEmpty())
        <div class="alert alert-info"><i class="bi bi-buildings"></i><div>{{ __('app.auth.no_blocks') }}</div></div>
    @else
        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label for="name" class="form-label">{{ __('app.fields.name') }}<span class="required-mark">*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
                    <x-form-error name="name" />
                </div>
                <div class="col-md-7">
                    <label for="email" class="form-label">{{ __('app.fields.email') }}<span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control ltr @error('email') is-invalid @enderror" required autocomplete="username">
                    <x-form-error name="email" />
                </div>
                <div class="col-md-5">
                    <label for="phone" class="form-label">{{ __('app.fields.phone') }}<span class="required-mark">*</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control ltr @error('phone') is-invalid @enderror" required autocomplete="tel" placeholder="+92 300 0000000">
                    <x-form-error name="phone" />
                </div>
                <div class="col-md-7">
                    <label for="location_id" class="form-label">{{ __('app.fields.block') }}<span class="required-mark">*</span></label>
                    <select id="location_id" name="location_id" class="form-select @error('location_id') is-invalid @enderror" required>
                        <option value="">{{ __('app.auth.select_block') }}</option>
                        @foreach ($blocks as $block)
                            <option value="{{ $block->id }}" @selected(old('location_id') == $block->id)>{{ $block->name }}{{ $block->code ? ' ('.$block->code.')' : '' }}</option>
                        @endforeach
                    </select>
                    <x-form-error name="location_id" />
                </div>
                <div class="col-md-5">
                    <label for="house_no" class="form-label">{{ __('app.fields.house_no') }}<span class="required-mark">*</span></label>
                    <input id="house_no" name="house_no" value="{{ old('house_no') }}" class="form-control @error('house_no') is-invalid @enderror" required placeholder="A-12">
                    <x-form-error name="house_no" />
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">{{ __('app.fields.password') }}<span class="required-mark">*</span></label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                    <x-form-error name="password" />
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">{{ __('app.fields.password_confirmation') }}<span class="required-mark">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1" @checked(old('terms'))>
                        <label class="form-check-label small" for="terms">{{ __('app.auth.terms') }}</label>
                        <x-form-error name="terms" />
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg mt-4">{{ __('app.nav.register') }}</button>
        </form>
    @endif

    <p class="text-center small text-muted mt-4 mb-0">
        {{ __('app.auth.have_account') }} <a href="{{ route('login') }}" class="fw-medium">{{ __('app.nav.login') }}</a>
    </p>
</x-layouts.auth>
