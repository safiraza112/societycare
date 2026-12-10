@props(['priority'])
@php $priority = $priority instanceof \App\Enums\ComplaintPriority ? $priority : \App\Enums\ComplaintPriority::from($priority); @endphp
<span {{ $attributes->merge(['class' => 'pill no-dot pill-'.$priority->tone()]) }}>
    @if ($priority === \App\Enums\ComplaintPriority::Urgent)<i class="bi bi-lightning-charge-fill"></i>@endif
    {{ $priority->label() }}
</span>
