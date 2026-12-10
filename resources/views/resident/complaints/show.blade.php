<x-layouts.app :title="$complaint->tracking_id">
    <x-page-header :title="__('app.complaints.details')" :crumbs="[__('app.nav.my_complaints') => route('resident.complaints.index'), $complaint->tracking_id => null]">
        <x-slot:actions>
            @can('update', $complaint)
                <a href="{{ route('resident.complaints.edit', $complaint) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i>{{ __('app.actions.edit') }}</a>
            @endcan
            @can('delete', $complaint)
                <form method="POST" action="{{ route('resident.complaints.destroy', $complaint) }}" data-confirm="{{ __('app.complaints.delete_confirm', ['id' => $complaint->tracking_id]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger-soft"><i class="bi bi-trash3"></i>{{ __('app.actions.delete') }}</button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xl-8">
            @include('complaints.partials.summary', ['complaint' => $complaint, 'parentUrl' => $complaint->parent && $complaint->parent->user_id == auth()->id() ? route('resident.complaints.show', $complaint->parent) : null])

            @if ($complaint->status === \App\Enums\ComplaintStatus::Resolved)
                <div class="row g-3 mb-4" id="feedback">
                    @can('rate', $complaint)
                        <div class="col-md-7">
                            <div class="sc-card h-100" style="border-color:#BBF7D0">
                                <div class="card-body">
                                    <h3 class="h6 mb-1">{{ __('app.complaints.rate_title') }}</h3>
                                    <p class="small text-muted">{{ __('app.complaints.rate_text') }}</p>
                                    <form method="POST" action="{{ route('resident.complaints.feedback', $complaint) }}">
                                        @csrf
                                        <div class="star-input mb-2" role="radiogroup" aria-label="{{ __('app.fields.rating') }}">
                                            @for ($i = 5; $i >= 1; $i--)
                                                <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked(old('rating') == $i) required>
                                                <label for="star{{ $i }}" title="{{ $i }}/5"><i class="bi bi-star-fill"></i></label>
                                            @endfor
                                        </div>
                                        <x-form-error name="rating" />
                                        <textarea name="comments" rows="2" class="form-control mb-2 @error('comments') is-invalid @enderror" placeholder="{{ __('app.fields.feedback') }} ({{ __('app.common.optional') }})">{{ old('comments') }}</textarea>
                                        <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i>{{ __('app.complaints.rate_submit') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endcan
                    @can('reopen', $complaint)
                        <div class="col-md-5">
                            <div class="sc-card h-100">
                                <div class="card-body">
                                    <h3 class="h6 mb-1">{{ __('app.complaints.reopen_title') }}</h3>
                                    <p class="small text-muted">{{ __('app.complaints.reopen_text') }}</p>
                                    <form method="POST" action="{{ route('resident.complaints.reopen', $complaint) }}">
                                        @csrf
                                        <textarea name="reason" rows="2" class="form-control mb-2 @error('reason') is-invalid @enderror" placeholder="{{ __('app.fields.reopen_reason') }}" required>{{ old('reason') }}</textarea>
                                        <x-form-error name="reason" />
                                        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i>{{ __('app.complaints.reopen_submit') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endcan
                </div>
            @endif

            <div class="sc-card mb-4">
                <div class="sc-card-header"><h2>{{ __('app.complaints.timeline') }}</h2></div>
                <div class="card-body">@include('complaints.partials.timeline', ['complaint' => $complaint])</div>
            </div>

            @include('complaints.partials.comments', ['complaint' => $complaint])
        </div>
        <div class="col-xl-4">
            @include('complaints.partials.meta', ['complaint' => $complaint, 'linkRoute' => null])
        </div>
    </div>
</x-layouts.app>
