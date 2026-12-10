{{-- Discussion thread between resident, staff and management. --}}
@php $messages = $complaint->timeline->filter(fn ($e) => $e->isComment()); @endphp
<div class="sc-card" id="discussion">
    <div class="sc-card-header">
        <h2>{{ __('app.complaints.discussion') }}</h2>
        <span class="small text-muted">{{ $messages->count() }}</span>
    </div>
    <div class="card-body pt-1">
        @forelse ($messages as $message)
            <div class="comment">
                <x-avatar :user="$message->user" size="sm" />
                <div class="comment-bubble">
                    <div class="comment-head">
                        <strong>{{ $message->user?->name ?? __('app.common.system') }}</strong>
                        @if ($message->user)
                            <span class="role-tag {{ $message->user->role->value }}">{{ $message->user->role->label() }}</span>
                        @endif
                        <span class="text-subtle small" title="{{ $message->created_at->toDayDateTimeString() }}">{{ $message->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="comment-text">{{ $message->body }}</div>
                </div>
            </div>
        @empty
            <p class="text-muted small py-3 mb-0">{{ __('app.complaints.discussion_empty') }}</p>
        @endforelse
    </div>
    <div class="card-footer">
        @can('comment', $complaint)
            <form method="POST" action="{{ route('complaints.comments.store', $complaint) }}">
                @csrf
                <textarea name="body" rows="2" class="form-control mb-2 @error('body') is-invalid @enderror" placeholder="{{ __('app.complaints.comment_placeholder') }}" required maxlength="3000">{{ old('body') }}</textarea>
                <x-form-error name="body" />
                <div class="d-flex justify-content-end">
                    <button class="btn btn-dark btn-sm"><i class="bi bi-send"></i>{{ __('app.actions.post') }}</button>
                </div>
            </form>
        @else
            <p class="small text-muted mb-0"><i class="bi bi-lock"></i> {{ __('app.complaints.comments_closed') }}</p>
        @endcan
    </div>
</div>
