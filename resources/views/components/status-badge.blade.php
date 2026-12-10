@props(['status'])
@php $status = $status instanceof \App\Enums\ComplaintStatus ? $status : \App\Enums\ComplaintStatus::from($status); @endphp
<span {{ $attributes->merge(['class' => 'pill pill-'.$status->tone()]) }}>{{ $status->label() }}</span>
