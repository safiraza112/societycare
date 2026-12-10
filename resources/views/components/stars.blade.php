@props(['rating' => 0])
@php $r = (int) round((float) $rating); @endphp
<span {{ $attributes->merge(['class' => 'stars']) }} aria-label="{{ $rating }}/5">@for ($i = 1; $i <= 5; $i++)<i class="bi bi-star-fill {{ $i > $r ? 'off' : '' }}"></i>@endfor</span>
