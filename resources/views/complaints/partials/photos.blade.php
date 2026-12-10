@php $evidence = $complaint->attachments->where('kind', \App\Enums\AttachmentKind::Evidence); @endphp
@php $proofs = $complaint->attachments->where('kind', \App\Enums\AttachmentKind::CompletionProof); @endphp
@if ($evidence->isNotEmpty())
    <div class="mt-4">
        <div class="small fw-medium text-heading mb-2">{{ __('app.complaints.evidence') }}</div>
        <div class="photo-grid">
            @foreach ($evidence as $photo)
                <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="photo-tile" title="{{ $photo->original_name }} · {{ $photo->humanSize() }}">
                    <img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" loading="lazy">
                </a>
            @endforeach
        </div>
    </div>
@endif
@if ($proofs->isNotEmpty())
    <div class="mt-4">
        <div class="small fw-medium text-heading mb-2"><i class="bi bi-patch-check text-success"></i> {{ __('app.complaints.completion_proof') }}</div>
        <div class="photo-grid">
            @foreach ($proofs as $photo)
                <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="photo-tile" title="{{ $photo->original_name }}">
                    <img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" loading="lazy">
                </a>
            @endforeach
        </div>
    </div>
@endif
