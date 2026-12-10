@foreach (['success' => 'bi-check-circle', 'warning' => 'bi-exclamation-triangle', 'error' => 'bi-x-octagon', 'info' => 'bi-info-circle'] as $type => $icon)
    @if (session($type))
        <div class="alert alert-{{ $type === 'error' ? 'danger' : $type }} alert-dismissible fade show mb-3" role="{{ $type === 'error' ? 'alert' : 'status' }}" @if($type === 'success') data-autohide @endif>
            <i class="bi {{ $icon }}"></i>
            <div class="flex-grow-1">{{ session($type) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('app.actions.clear') }}"></button>
        </div>
    @endif
@endforeach

@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="alert alert-danger mb-3" role="alert">
        <i class="bi bi-exclamation-circle"></i>
        <div>
            <div class="alert-title">{{ __('app.flash.error_generic') }}</div>
            @if ($errors->count() <= 4)
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
