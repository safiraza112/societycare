{{-- Status update form used by the staff Task Action page and the admin detail page. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" data-status-form novalidate>
    @csrf @method('PATCH')
    <div class="mb-3">
        <label for="status" class="form-label">{{ __('app.staff.new_status') }}</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach ($transitions as $t)
                <option value="{{ $t->value }}" @selected(old('status') === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
        <x-form-error name="status" />
    </div>
    <div class="mb-3">
        <label for="remarks" class="form-label">{{ __('app.fields.remarks') }}</label>
        <textarea id="remarks" name="remarks" rows="3" maxlength="3000" class="form-control @error('remarks') is-invalid @enderror" placeholder="{{ __('app.staff.remarks_placeholder') }}">{{ old('remarks') }}</textarea>
        <div class="form-text">{{ __('app.staff.remarks_required') }}</div>
        <x-form-error name="remarks" />
    </div>
    <div class="mb-3" data-proof>
        <label class="form-label">{{ __('app.fields.completion_photos') }}</label>
        <label class="dropzone py-3" data-dropzone data-preview="#proof-preview" data-max="{{ app(\App\Services\SettingsService::class)->get('max_attachments') }}">
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
            <i class="bi bi-camera d-block mb-1"></i>
            <div class="small fw-medium text-heading">{{ __('app.common.drop_photos') }}</div>
            <div class="small text-primary mt-1" data-count data-template="{{ __('app.common.selected_files', ['count' => ':count']) }}"></div>
        </label>
        <div id="proof-preview" class="preview-grid"></div>
        <x-form-error name="photos" />
        @foreach ($errors->get('photos.*') as $messages)
            @foreach ($messages as $m)<div class="invalid-feedback d-flex"><i class="bi bi-exclamation-circle"></i>{{ $m }}</div>@endforeach
        @endforeach
    </div>
    @php $linkedOpen = $complaint->duplicates->filter(fn ($d) => $d->isActive())->count(); @endphp
    @if ($linkedOpen)
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="apply_to_linked" value="1" id="apply_to_linked" @checked(old('apply_to_linked', true))>
            <label class="form-check-label small" for="apply_to_linked">{{ __('app.staff.apply_linked', ['count' => $linkedOpen]) }}</label>
        </div>
    @endif
    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-arrow-repeat"></i>{{ __('app.actions.update') }}</button>
</form>
