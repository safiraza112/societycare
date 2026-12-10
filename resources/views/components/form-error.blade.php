@props(['name'])
@error($name)
    <div class="invalid-feedback d-flex"><i class="bi bi-exclamation-circle"></i>{{ $message }}</div>
@enderror
